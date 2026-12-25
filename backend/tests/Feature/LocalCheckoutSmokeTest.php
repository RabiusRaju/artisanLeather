<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmed;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LocalCheckoutSmokeTest extends TestCase
{
    public function test_synthetic_cod_order_uses_database_price_and_rejects_excess_quantity(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        (require database_path('migrations/2026_12_24_000004_create_checkout_attempts_table.php'))->up();
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::preventStrayRequests();
        Mail::fake();
        Queue::fake();
        activity()->disableLogging();
        foreach ([
            'products' => 'name name_ar price cta_type is_active',
            'product_stock' => 'product_id quantity',
            'orders' => 'order_number first_name last_name email phone governorate city address notes payment_method currency_code currency_rate subtotal_omr total_omr coupon_code discount_amount status utm_source utm_medium utm_campaign utm_term utm_content gclid fbclid',
            'order_items' => 'order_id product_id product_name product_name_ar color_name color_hex quantity is_preorder unit_price_omr total_price_omr',
            'stock_movements' => 'product_id type quantity quantity_after reference reason',
        ] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach (explode(' ', $columns) as $column) {
                    $table->string($column)->nullable();
                }
                $table->timestamps();
            });
        }
        DB::table('products')->insert(['name' => 'Fixture', 'price' => 12, 'cta_type' => 'add_to_cart', 'is_active' => 1]);
        DB::table('product_stock')->insert(['product_id' => 1, 'quantity' => 2]);
        $payload = [
            'checkout_key' => fake()->uuid(), 'checkout_context' => fake()->uuid(),
            'first_name' => 'Local', 'last_name' => 'Fixture', 'email' => 'test@example.invalid',
            'phone' => '00000000', 'governorate' => 'Muscat', 'city' => 'Test', 'address' => 'Fixture',
            'payment_method' => 'cod', 'currency_code' => 'OMR', 'currency_rate' => 1,
            'items' => [['product_id' => 1, 'quantity' => 2, 'unit_price' => 1]],
        ];
        foreach (['checkout_key', 'checkout_context'] as $missing) {
            $this->postJson('/api/v1/orders', array_diff_key($payload, [$missing => true]), ['Accept-Language' => 'ar'])
                ->assertUnprocessable()->assertJsonPath('code', 'checkout_refresh_required')
                ->assertJsonPath('message', fn ($message) => str_contains($message, 'حدّث'));
        }
        $this->postJson('/api/v1/orders', [])->assertUnprocessable()->assertJsonPath('message', fn ($message) => str_contains($message, 'Refresh checkout'));
        $this->assertDatabaseCount('orders', 0);
        $this->postJson('/api/v1/orders', ['payment_method' => 'bank'] + $payload)->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->postJson('/api/v1/orders', ['meta_tracking' => ['consent' => true, 'event_id' => '?']] + $payload)->assertUnprocessable()->assertJsonValidationErrors('meta_tracking.event_id');
        $this->postJson('/api/v1/orders', ['items' => [['product_id' => 1, 'quantity' => 0]]] + $payload)->assertUnprocessable();
        $this->postJson('/api/v1/orders', ['items' => array_merge($payload['items'], $payload['items'])] + $payload)->assertUnprocessable();
        $this->postJson('/api/v1/orders', ['items' => [['product_id' => 99, 'quantity' => 1]]] + $payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
        DB::table('products')->where('id', 1)->update(['is_active' => 0]);
        $this->postJson('/api/v1/orders', $payload)->assertUnprocessable();
        DB::table('products')->where('id', 1)->update(['is_active' => 1]);
        $this->postJson('/api/v1/orders', ['meta_tracking' => 'not-an-array'] + $payload)->assertUnprocessable();
        $this->assertDatabaseCount('checkout_attempts', 0);
        DB::statement("CREATE TRIGGER fail_once BEFORE INSERT ON order_items BEGIN SELECT RAISE(ABORT, 'fixture failure'); END");
        $this->postJson('/api/v1/orders', $payload)->assertStatus(500);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('checkout_attempts', 0);
        Mail::assertNothingQueued();
        DB::statement('DROP TRIGGER fail_once');
        $original = $this->postJson('/api/v1/orders', $payload)->assertCreated()->json();
        $this->postJson('/api/v1/orders', $payload)->assertExactJson($original);
        $this->assertSame(24.0, (float) DB::table('orders')->value('total_omr'));
        $this->postJson('/api/v1/orders', ['checkout_key' => fake()->uuid()] + $payload)->assertUnprocessable();
        $this->assertDatabaseCount('orders', 1);
        DB::table('product_stock')->update(['quantity' => 6]);
        $this->postJson('/api/v1/orders', ['utm_source' => 'retry'] + $payload)->assertExactJson($original);
        foreach (['checkout_context' => fake()->uuid(), 'city' => 'Different'] as $field => $value) {
            $this->postJson('/api/v1/orders', [$field => $value] + $payload)->assertStatus(409);
        }
        $this->actingAs((new User)->forceFill(['id' => 31]), 'sanctum');
        $this->postJson('/api/v1/orders', $payload)->assertStatus(409);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        Mail::assertQueued(OrderConfirmed::class, 2);
        foreach ([['consent' => false, 'event_id' => 'discard'], ['event_id' => 'missing'], [
            'consent' => true, 'event_id' => 'local-fixture', 'event_source_url' => 'https://artisanleatherom.com/checkout',
        ]] as $tracking) {
            $payload['checkout_key'] = fake()->uuid();
            $result = $this->postJson('/api/v1/orders', ['meta_tracking' => $tracking] + $payload)->assertCreated()->json();
            $this->postJson('/api/v1/orders', $payload)->assertExactJson($result);
        }
        $this->assertDatabaseCount('orders', 4);
        $this->assertSame('local-fixture', $result['event_id']);
        Mail::assertQueued(OrderConfirmed::class, 8);
        DB::table('products')->update(['cta_type' => 'pre_order']);
        $payload['checkout_key'] = fake()->uuid();
        $payload['payment_method'] = 'pending_confirmation';
        $reply = $this->postJson('/api/v1/orders', $payload)->assertCreated()->json();
        $this->postJson('/api/v1/orders', $payload)->assertExactJson($reply);
        $this->assertDatabaseCount('orders', 5);
        $this->assertDatabaseCount('stock_movements', 4);
        Http::assertNothingSent();
        (require glob(database_path('migrations/*_add_jacket_options.php'))[0])->up();
        $settings = fn($mode,$cta,$limits=[])=>DB::table('products')->where('id',1)->update(['jacket'=>json_encode(compact('mode','limits')),'cta_type'=>$cta]);
        $settings('ready_stock','add_to_cart');
        $variant = \App\Models\Product::first()->variants()->create(['sku'=>'TEST-S','size'=>'S','color'=>'Black','color_ar'=>'أسود','quantity'=>2,'price'=>13,'active'=>true,'available'=>true]);
        $payload['payment_method']='cod';
        unset($payload['meta_tracking']);
        $payload['checkout_key']=fake()->uuid();
        $send = fn($lines)=>$this->postJson('/api/v1/orders',['items'=>$lines]+$payload);
        $line=['product_id'=>1,'variant_id'=>$variant->id,'quoted_price'=>13,'quantity'=>2,'color_name'=>'fake'];
        $send($payload['items'])->assertUnprocessable();
        $send([['quoted_price'=>1]+$line])->assertUnprocessable();
        $send([$line,$line])->assertUnprocessable();
        $settings('enquiry_only','enquire_only');
        $send([$line])->assertUnprocessable();
        $settings('ready_stock','add_to_cart');
        $reply=$send([$line])->assertCreated()->json();
        $send([$line])->assertExactJson($reply);
        $this->assertSame(0,$variant->fresh()->quantity);
        $this->assertDatabaseHas('order_items',['variant_sku'=>'TEST-S','size'=>'S','color_name'=>'Black','unit_price_omr'=>13,'total_price_omr'=>26]);
        $payload['checkout_key']=fake()->uuid();
        $this->postJson('/api/v1/orders',['items'=>[$line]]+$payload)->assertUnprocessable();
        $settings('made_to_order','pre_order',[['field'=>'chest','min'=>80,'max'=>120,'required'=>true]]);
        $variant->update(['size'=>'Custom Size']);
        $payload['payment_method']='pending_confirmation';
        $sendCustom=fn($cm)=>$this->postJson('/api/v1/orders',['items'=>[['measurements'=>['chest'=>$cm,'unit'=>'cm','notes'=>'private-fit']]+$line]]+$payload);
        $sendCustom(70)->assertUnprocessable();
        $sendCustom(100)->assertCreated();
        $item=\App\Models\OrderItem::where('size','Custom Size')->firstOrFail();
        $this->assertSame(100,$item->measurements['chest']);
        $this->assertStringNotContainsString('private-fit',$item->getRawOriginal('measurements'));
        $this->assertArrayNotHasKey('measurements',$item->toArray());
    }
}
