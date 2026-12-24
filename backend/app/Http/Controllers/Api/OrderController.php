<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\OrderConfirmed;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use App\Services\MetaConversionsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function store(Request $request, MetaConversionsService $metaConversions)
    {
        $validated = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email',
            'phone'          => 'required|string|max:20',
            'governorate'    => 'required|string|max:100',
            'city'           => 'required|string|max:100',
            'address'        => 'required|string|max:500',
            'notes'          => 'nullable|string|max:1000',
            'payment_method' => ['required', Rule::in(['cod', 'bank', 'whatsapp', 'pending_confirmation'])],
            'currency_code'  => 'required|string|size:3',
            'currency_rate'  => 'required|numeric|min:0.01',
            'items'          => 'required|array|min:1',
            'items.*.product_id'   => 'required|integer|exists:products,id',
            'items.*.color_name'   => 'nullable|string',
            'items.*.color_hex'    => 'nullable|string',
            'items.*.quantity'     => 'required|integer|min:1|max:999',
            'items.*.is_preorder'  => 'nullable|boolean',
            // unit_price is intentionally NOT validated from client — we use DB price below
            'coupon_code'    => 'nullable|string|max:50',
            'utm_source'     => 'nullable|string|max:255',
            'utm_medium'     => 'nullable|string|max:255',
            'utm_campaign'   => 'nullable|string|max:255',
            'utm_term'       => 'nullable|string|max:255',
            'utm_content'    => 'nullable|string|max:255',
            'gclid'          => 'nullable|string|max:255',
            'fbclid'         => 'nullable|string|max:255',
            'meta_tracking' => 'nullable|array:consent,event_id,event_source_url,fbp,fbc',
            'meta_tracking.consent' => 'required_with:meta_tracking|accepted',
            'meta_tracking.event_id' => ['required_with:meta_tracking', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'meta_tracking.event_source_url' => [
                'required_with:meta_tracking', 'url:https', 'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $host = mb_strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                    $allowed = match (config('app.env')) {
                        'production' => ['artisanleatherom.com', 'www.artisanleatherom.com'],
                        'staging' => ['staging.artisanleatherom.com'],
                        default => ['artisanleatherom.com', 'www.artisanleatherom.com', 'staging.artisanleatherom.com'],
                    };
                    if (! in_array($host, $allowed, true)) {
                        $fail('The event source URL must be an Artisan Leather storefront URL.');
                    }
                },
            ],
            'meta_tracking.fbp' => 'nullable|string|max:255',
            'meta_tracking.fbc' => 'nullable|string|max:255',
        ]);

        $metaRequestContext = [
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'test_event' => $metaConversions->isControlledTestSession($request->header('X-Meta-Test-Session')),
        ];

        return DB::transaction(function () use ($validated, $metaConversions, $metaRequestContext) {
            // C-1 FIX: Load prices from DB — never trust client-submitted prices
            $products = Product::whereIn('id', collect($validated['items'])->pluck('product_id'))
                ->get()->keyBy('id');

            // Validate all products exist and have a price
            foreach ($validated['items'] as $item) {
                if (!$products->has($item['product_id'])) {
                    abort(422, 'Product not found: ' . $item['product_id']);
                }
            }

            $hasPreorder = collect($validated['items'])->contains(
                fn (array $item) => ($products[$item['product_id']]->cta_type ?? 'add_to_cart') === 'pre_order'
            );

            if (! $hasPreorder && $validated['payment_method'] === 'pending_confirmation') {
                abort(422, 'Payment confirmation is only available for orders containing made-to-order products.');
            }

            $paymentMethod = $hasPreorder ? 'pending_confirmation' : $validated['payment_method'];

            // C-6 FIX: Check stock before creating order
            foreach ($validated['items'] as $item) {
                $product = $products[$item['product_id']];
                if (($product->cta_type ?? 'add_to_cart') === 'pre_order') {
                    continue;
                }

                $stock = ProductStock::where('product_id', $item['product_id'])->first();
                if (!$stock || $stock->quantity < $item['quantity']) {
                    abort(422, 'Insufficient stock for: ' . $product->name);
                }
            }

            // Calculate subtotal using DB prices
            $subtotal = collect($validated['items'])->sum(function ($item) use ($products) {
                return (float) $products[$item['product_id']]->price * $item['quantity'];
            });

            // Validate coupon and calculate discount — never trust client-submitted discount
            $discountAmount = 0;
            $couponCode = null;

            if (! empty($validated['coupon_code'])) {
                $coupon = Coupon::where('code', strtoupper(trim($validated['coupon_code'])))
                    ->where('is_active', true)
                    ->first();

                if (! $coupon) {
                    abort(422, 'Invalid or expired coupon code.');
                }

                $discountAmount = $coupon->calculateDiscount($subtotal);
                $couponCode = $coupon->code;
            }

            // Generate unique order number (retry on collision — C-5 partial fix)
            do {
                $orderNumber = Order::generateOrderNumber();
            } while (Order::where('order_number', $orderNumber)->exists());

            $order = Order::create([
                'order_number'  => $orderNumber,
                'first_name'    => $validated['first_name'],
                'last_name'     => $validated['last_name'],
                'email'         => $validated['email'],
                'phone'         => $validated['phone'],
                'governorate'   => $validated['governorate'],
                'city'          => $validated['city'],
                'address'       => $validated['address'],
                'notes'         => $validated['notes'] ?? null,
                'payment_method'=> $paymentMethod,
                'currency_code' => $validated['currency_code'],
                'currency_rate' => $validated['currency_rate'],
                'subtotal_omr'  => round($subtotal, 3),
                'total_omr'     => round($subtotal - $discountAmount, 3),
                'coupon_code'   => $couponCode,
                'discount_amount' => round($discountAmount, 3),
                'status'        => 'pending',
                'utm_source'    => $validated['utm_source']   ?? null,
                'utm_medium'    => $validated['utm_medium']   ?? null,
                'utm_campaign'  => $validated['utm_campaign'] ?? null,
                'utm_term'      => $validated['utm_term'] ?? null,
                'utm_content'   => $validated['utm_content'] ?? null,
                'gclid'         => $validated['gclid'] ?? null,
                'fbclid'        => $validated['fbclid'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $product  = $products[$item['product_id']];
                $unitPrice = (float) $product->price; // DB price — not from client
                $isPreorder = ($product->cta_type ?? 'add_to_cart') === 'pre_order';

                OrderItem::create([
                    'order_id'        => $order->id,
                    'product_id'      => $item['product_id'],
                    'product_name'    => $product->name,
                    'product_name_ar' => $product->name_ar,
                    'color_name'      => $item['color_name'] ?? null,
                    'color_hex'       => $item['color_hex'] ?? null,
                    'quantity'        => $item['quantity'],
                    'is_preorder'     => $isPreorder,
                    'unit_price_omr'  => $unitPrice,
                    'total_price_omr' => round($unitPrice * $item['quantity'], 3),
                ]);

                // C-6 FIX: Decrement stock and record movement
                $stock = ProductStock::where('product_id', $item['product_id'])->first();
                if ($stock && ! $isPreorder) {
                    $before = $stock->quantity;
                    $stock->decrement('quantity', $item['quantity']);
                    StockMovement::create([
                        'product_id'     => $item['product_id'],
                        'type'           => 'stock_out',
                        'quantity'       => $item['quantity'],
                        'quantity_after' => $before - $item['quantity'],
                        'reference'      => $order->order_number,
                        'reason'         => 'Customer order ' . $order->order_number,
                    ]);
                }
            }

            // Queue confirmation emails (non-blocking)
            try {
                $order->load('items');
                Mail::to($order->email)->queue(new OrderConfirmed($order));
                // Alert admin
                Mail::to(config('mail.from.address'))->queue(new OrderConfirmed($order));
            } catch (\Throwable) {
                // Email failure should not fail the order
            }

            if (! empty($validated['meta_tracking'])) {
                $tracking = $validated['meta_tracking'];
                $metaItems = $order->items->map(fn (OrderItem $item) => [
                    'id' => (string) $item->product_id,
                    'quantity' => $item->quantity,
                    'item_price' => round((float) $item->unit_price_omr * (float) $order->currency_rate, 3),
                ])->all();

                DB::afterCommit(function () use ($metaConversions, $tracking, $metaRequestContext, $order, $metaItems): void {
                    try {
                        $metaConversions->queue('SubmitOrder', $tracking['event_id'], [
                            ...$metaRequestContext,
                            'event_source_url' => $tracking['event_source_url'],
                            'fbp' => $tracking['fbp'] ?? null,
                            'fbc' => $tracking['fbc'] ?? null,
                            'email' => $order->email,
                            'phone' => $order->phone,
                            'test_event' => $metaRequestContext['test_event'],
                            'custom_data' => [
                                'order_id' => $order->order_number,
                                'currency' => $order->currency_code,
                                'value' => round((float) $order->total_omr * (float) $order->currency_rate, 3),
                                'content_type' => 'product',
                                'content_ids' => array_column($metaItems, 'id'),
                                'contents' => $metaItems,
                            ],
                        ]);
                    } catch (\Throwable) {
                        // Analytics must never interrupt a successful order.
                    }
                });
            }

            return response()->json([
                'success'      => true,
                'order_number' => $order->order_number,
                'message'      => $hasPreorder
                    ? 'Order request submitted successfully'
                    : 'Order placed successfully',
            ], 201);
        });
    }
}
