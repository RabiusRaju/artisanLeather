<?php

namespace Tests\Feature;

use App\Jobs\SendMetaConversionEventJob;
use App\Models\MetaConversionEvent;
use App\Services\MetaConversionsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MetaConversionsApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => config('app.key') ?: 'base64:'.base64_encode(str_repeat('a', 32))]);
        Schema::create('meta_conversion_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_name', 50);
            $table->text('payload');
            $table->string('status', 20)->default('queued')->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropAllTables();
        parent::tearDown();
    }

    public function test_disabled_mode_accepts_without_storing_or_dispatching(): void
    {
        Queue::fake();
        config(['services.meta_capi.enabled' => false]);

        $this->postJson('/api/v1/tracking/meta', $this->browserPayload())
            ->assertAccepted()
            ->assertJson(['accepted' => true, 'queued' => false]);

        $this->assertDatabaseCount('meta_conversion_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_consent_and_supported_public_event_are_required(): void
    {
        config(['services.meta_capi.enabled' => true]);

        $this->postJson('/api/v1/tracking/meta', [
            ...$this->browserPayload(),
            'consent' => false,
            'event_name' => 'Purchase',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['consent', 'event_name']);
    }

    public function test_browser_event_is_persistently_deduplicated_and_queued_once(): void
    {
        Queue::fake();
        config(['services.meta_capi.enabled' => true]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->postJson('/api/v1/tracking/meta', $this->browserPayload())->assertAccepted();
        $this->postJson('/api/v1/tracking/meta', $this->browserPayload())->assertAccepted();

        $this->assertDatabaseCount('meta_conversion_events', 1);
        Queue::assertPushed(SendMetaConversionEventJob::class, 1);

        $event = MetaConversionEvent::firstOrFail();
        $this->assertSame('AddToCart', $event->event_name);
        $this->assertSame(['15'], $event->payload['custom_data']['content_ids']);
        $this->assertSame('198.51.100.10', $event->payload['user_data']['client_ip_address']);
    }

    public function test_internal_purchase_support_hashes_customer_data_and_rejects_event_id_reuse(): void
    {
        Queue::fake();
        config(['services.meta_capi.enabled' => true]);
        $service = app(MetaConversionsService::class);

        $event = $service->queue('Purchase', 'purchase-AL-100', [
            'event_source_url' => 'https://artisanleatherom.com/order-confirmation',
            'email' => ' Owner@Example.com ',
            'phone' => '+968 9123 4567',
            'custom_data' => ['currency' => 'OMR', 'value' => 20],
        ]);

        $this->assertSame([hash('sha256', 'owner@example.com')], $event->payload['user_data']['em']);
        $this->assertSame([hash('sha256', '96891234567')], $event->payload['user_data']['ph']);

        $this->expectException(ValidationException::class);
        $service->queue('SubmitOrder', 'purchase-AL-100', []);
    }

    public function test_job_sends_meta_payload_and_marks_event_sent(): void
    {
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.pixel_id' => '1391039476332850',
            'services.meta_capi.access_token' => 'test-secret',
            'services.meta_capi.test_event_code' => 'TEST123',
            'services.meta_capi.graph_api_version' => 'v27.0',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);

        $event = MetaConversionEvent::create([
            'event_id' => 'view-content-1',
            'event_name' => 'ViewContent',
            'payload' => [
                'event_name' => 'ViewContent',
                'event_time' => now()->timestamp,
                'event_id' => 'view-content-1',
                'action_source' => 'website',
                'event_source_url' => 'https://artisanleatherom.com/product/example',
                'user_data' => ['client_user_agent' => 'Test Browser'],
            ],
        ]);

        (new SendMetaConversionEventJob($event->id))->handle();

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v27.0/1391039476332850/events'
            && $request['data'][0]['event_id'] === 'view-content-1'
            && $request['test_event_code'] === 'TEST123'
            && $request['access_token'] === 'test-secret'
        );
        $this->assertSame('sent', $event->fresh()->status);
        $this->assertNotNull($event->fresh()->sent_at);
    }

    private function browserPayload(): array
    {
        return [
            'consent' => true,
            'event_name' => 'AddToCart',
            'event_id' => 'add-to-cart-test-1',
            'event_source_url' => 'https://artisanleatherom.com/product/example',
            'custom_data' => [
                'currency' => 'OMR',
                'value' => 20,
                'content_type' => 'product',
                'content_ids' => ['15'],
                'contents' => [['id' => '15', 'quantity' => 1, 'item_price' => 20]],
            ],
        ];
    }
}
