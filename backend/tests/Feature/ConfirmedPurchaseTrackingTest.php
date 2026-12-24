<?php

namespace Tests\Feature;

use App\Jobs\Analytics\SendConfirmedPurchaseToGa4Job;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\Analytics\Ga4MeasurementProtocolService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ConfirmedPurchaseTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        activity()->disableLogging();

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('payment_method')->default('cod');
            $table->string('payment_status')->default('unpaid');
            $table->decimal('total_omr', 10, 3)->default(0);
            $table->string('coupon_code')->nullable();
            $table->timestamp('revenue_confirmed_at')->nullable();
            $table->timestamp('purchase_tracked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id');
            $table->unsignedBigInteger('product_id');
            $table->string('product_name');
            $table->decimal('unit_price_omr', 10, 3);
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
    }

    public function test_paid_transition_queues_purchase_once(): void
    {
        Queue::fake();
        $order = Order::forceCreate([
            'order_number' => 'AL-TEST-1', 'payment_method' => 'bank',
            'payment_status' => 'unpaid', 'total_omr' => 20,
        ]);

        $order->update(['payment_status' => 'paid']);
        $order->update(['payment_status' => 'paid']);

        Queue::assertPushed(SendConfirmedPurchaseToGa4Job::class, 1);
        $this->assertNotNull($order->fresh()->revenue_confirmed_at);
    }

    public function test_measurement_protocol_purchase_contains_no_customer_pii(): void
    {
        config()->set('services.google.ga4_measurement_enabled', true);
        config()->set('services.google.allow_non_production_measurement', true);
        config()->set('services.google.ga4_measurement_id', 'G-TEST');
        config()->set('services.google.ga4_api_secret', 'secret');
        Http::fake(['www.google-analytics.com/*' => Http::response([], 204)]);

        $order = Order::forceCreate([
            'order_number' => 'AL-TEST-2', 'payment_method' => 'cod',
            'payment_status' => 'paid', 'total_omr' => 25,
        ]);
        OrderItem::create([
            'order_id' => $order->id, 'product_id' => 9, 'product_name' => 'Card Holder',
            'unit_price_omr' => 25, 'quantity' => 1,
        ]);

        app(Ga4MeasurementProtocolService::class)->sendPurchase($order);

        Http::assertSent(function ($request) {
            $payload = $request->data();
            $encoded = json_encode($payload);

            return $payload['events'][0]['name'] === 'purchase'
                && $payload['events'][0]['params']['transaction_id'] === 'AL-TEST-2'
                && ! str_contains($encoded, 'email')
                && ! str_contains($encoded, 'phone')
                && ! str_contains($encoded, 'address');
        });
    }

    public function test_job_skips_an_already_tracked_transaction(): void
    {
        config()->set('services.google.ga4_measurement_enabled', true);
        config()->set('services.google.allow_non_production_measurement', true);
        $service = $this->mock(Ga4MeasurementProtocolService::class);
        $service->shouldNotReceive('sendPurchase');
        $order = Order::forceCreate([
            'order_number' => 'AL-TEST-3', 'payment_method' => 'cod',
            'payment_status' => 'paid', 'total_omr' => 25, 'purchase_tracked_at' => now(),
        ]);

        (new SendConfirmedPurchaseToGa4Job($order->id))->handle($service);

        $this->assertNotNull($order->fresh()->purchase_tracked_at);
    }

    public function test_measurement_delivery_is_disabled_outside_production_by_default(): void
    {
        config()->set('services.google.ga4_measurement_enabled', true);
        config()->set('services.google.allow_non_production_measurement', false);
        Http::fake();

        $order = Order::forceCreate([
            'order_number' => 'AL-TEST-4', 'payment_method' => 'cod',
            'payment_status' => 'paid', 'total_omr' => 25,
        ]);

        (new SendConfirmedPurchaseToGa4Job($order->id))->handle(app(Ga4MeasurementProtocolService::class));

        Http::assertNothingSent();
        $this->assertNull($order->fresh()->purchase_tracked_at);
    }
}
