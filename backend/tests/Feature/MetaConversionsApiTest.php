<?php

namespace Tests\Feature;

use App\Jobs\SendMetaConversionEventJob;
use App\Models\MetaConversionEvent;
use App\Services\MetaConversionsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class MetaConversionsApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => config('app.key') ?: 'base64:'.base64_encode(str_repeat('a', 32))]);
        config([
            'services.meta_capi.pixel_id' => '1391039476332850',
            'services.meta_capi.access_token' => 'test-secret',
            'services.meta_capi.purchase_enabled' => false,
            'services.meta_capi.graph_api_version' => 'v27.0',
            'services.meta_capi.test_event_code' => null,
            'services.meta_capi.test_session_token' => null,
        ]);
        Schema::create('meta_conversion_events', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_name', 50);
            $table->string('transaction_id', 100)->nullable()->unique();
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

    public function test_incomplete_configuration_accepts_without_storing_or_dispatching(): void
    {
        Queue::fake();
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.access_token' => null,
        ]);

        $this->postJson('/api/v1/tracking/meta', $this->browserPayload())
            ->assertAccepted()
            ->assertJson(['accepted' => true, 'queued' => false]);

        $this->assertDatabaseCount('meta_conversion_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_invalid_graph_version_fails_closed_without_breaking_the_request(): void
    {
        Queue::fake();
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.graph_api_version' => 'latest',
        ]);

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

    public function test_catalog_content_ids_must_match_contents_exactly(): void
    {
        config(['services.meta_capi.enabled' => true]);
        $payload = $this->browserPayload();
        $payload['custom_data']['contents'][0]['id'] = '16';

        $this->postJson('/api/v1/tracking/meta', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['custom_data.contents']);
    }

    public function test_production_rejects_staging_event_source_urls(): void
    {
        Queue::fake();
        config(['services.meta_capi.enabled' => true, 'app.env' => 'production']);
        $payload = $this->browserPayload();
        $payload['event_source_url'] = 'https://staging.artisanleatherom.com/product/example';

        $this->postJson('/api/v1/tracking/meta', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['event_source_url']);
    }

    public function test_test_event_requires_matching_non_production_session_token(): void
    {
        Queue::fake();
        config([
            'app.env' => 'staging',
            'services.meta_capi.enabled' => true,
            'services.meta_capi.test_event_code' => 'TEST8085',
            'services.meta_capi.test_session_token' => 'staging-session-secret',
        ]);
        $payload = $this->browserPayload();
        $payload['event_source_url'] = 'https://staging.artisanleatherom.com/product/example';

        $this->postJson('/api/v1/tracking/meta', $payload)->assertAccepted();
        $this->assertFalse(MetaConversionEvent::firstOrFail()->payload['_test_event']);

        $payload['event_id'] = 'add-to-cart-test-2';
        $this->withHeader('X-Meta-Test-Session', 'staging-session-secret')
            ->postJson('/api/v1/tracking/meta', $payload)
            ->assertAccepted();
        $this->assertTrue(MetaConversionEvent::where('event_id', 'add-to-cart-test-2')->firstOrFail()->payload['_test_event']);

        config(['app.env' => 'production']);
        $this->assertFalse(app(MetaConversionsService::class)->isControlledTestSession('staging-session-secret'));
    }

    public function test_purchase_is_disabled_without_confirmed_revenue_configuration(): void
    {
        Queue::fake();
        config(['services.meta_capi.enabled' => true]);

        $this->expectException(ValidationException::class);

        app(MetaConversionsService::class)->queue('Purchase', 'purchase-AL-100', [
            'transaction_id' => 'AL-100',
            'custom_data' => ['currency' => 'OMR', 'value' => 20],
        ]);
    }

    public function test_confirmed_purchase_is_transactionally_idempotent_and_hashes_customer_data(): void
    {
        Queue::fake();
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.purchase_enabled' => true,
        ]);
        $service = app(MetaConversionsService::class);

        $event = $service->queue('Purchase', 'purchase-AL-100', [
            'transaction_id' => 'AL-100',
            'event_source_url' => 'https://artisanleatherom.com/order-confirmation',
            'email' => ' Owner@Example.com ',
            'phone' => '+968 9123 4567',
            'custom_data' => ['currency' => 'OMR', 'value' => 20],
        ]);

        $this->assertSame([hash('sha256', 'owner@example.com')], $event->payload['user_data']['em']);
        $this->assertSame([hash('sha256', '96891234567')], $event->payload['user_data']['ph']);

        $duplicate = $service->queue('Purchase', 'purchase-AL-100', [
            'transaction_id' => 'AL-100',
            'event_source_url' => 'https://artisanleatherom.com/order-confirmation',
            'custom_data' => ['currency' => 'OMR', 'value' => 20],
        ]);

        $this->assertSame($event->id, $duplicate->id);
        $this->assertDatabaseCount('meta_conversion_events', 1);
        Queue::assertPushed(SendMetaConversionEventJob::class, 1);

        $this->expectException(ValidationException::class);
        $service->queue('SubmitOrder', 'purchase-AL-100', []);
    }

    public function test_confirmed_transaction_rejects_a_different_event_id(): void
    {
        Queue::fake();
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.purchase_enabled' => true,
        ]);
        $service = app(MetaConversionsService::class);
        $context = [
            'transaction_id' => 'AL-200',
            'custom_data' => ['currency' => 'OMR', 'value' => 25],
        ];

        $service->queue('Purchase', 'purchase-AL-200', $context);

        $this->expectException(ValidationException::class);
        $service->queue('Purchase', 'purchase-conflict', $context);
    }

    public function test_job_sends_meta_payload_once_and_does_not_attach_test_code_to_ordinary_events(): void
    {
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.pixel_id' => '1391039476332850',
            'services.meta_capi.access_token' => 'test-secret',
            'services.meta_capi.test_event_code' => 'TEST8085',
            'services.meta_capi.test_session_token' => 'staging-session-secret',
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
        (new SendMetaConversionEventJob($event->id))->handle();

        Http::assertSent(fn ($request) => $request->url() === 'https://graph.facebook.com/v27.0/1391039476332850/events'
            && $request['data'][0]['event_id'] === 'view-content-1'
            && ! isset($request['test_event_code'])
            && $request['access_token'] === 'test-secret'
        );
        Http::assertSentCount(1);
        $this->assertSame('sent', $event->fresh()->status);
        $this->assertNotNull($event->fresh()->sent_at);
    }

    public function test_controlled_event_attaches_test_code_without_sending_internal_marker(): void
    {
        config([
            'services.meta_capi.enabled' => true,
            'services.meta_capi.test_event_code' => 'TEST8085',
            'services.meta_capi.test_session_token' => 'staging-session-secret',
        ]);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $event = MetaConversionEvent::create([
            'event_id' => 'test-page-view-1',
            'event_name' => 'PageView',
            'payload' => [
                'event_name' => 'PageView',
                'event_time' => now()->timestamp,
                'event_id' => 'test-page-view-1',
                'action_source' => 'website',
                '_test_event' => true,
            ],
        ]);

        (new SendMetaConversionEventJob($event->id))->handle();

        Http::assertSent(fn ($request) => $request['test_event_code'] === 'TEST8085'
            && ! array_key_exists('_test_event', $request['data'][0]));
    }

    public function test_failed_delivery_returns_event_to_queue_for_retry_with_same_event_id(): void
    {
        config(['services.meta_capi.enabled' => true]);
        Http::fakeSequence()
            ->push(['message' => 'temporary failure'], 500)
            ->push(['events_received' => 1], 200);
        $event = MetaConversionEvent::create([
            'event_id' => 'retry-add-to-cart-1',
            'event_name' => 'AddToCart',
            'payload' => [
                'event_name' => 'AddToCart',
                'event_time' => now()->timestamp,
                'event_id' => 'retry-add-to-cart-1',
                'action_source' => 'website',
            ],
        ]);
        $job = new SendMetaConversionEventJob($event->id);

        try {
            $job->handle();
            $this->fail('Expected the first Meta delivery to fail.');
        } catch (Throwable) {
            $this->assertSame('queued', $event->fresh()->status);
        }

        $job->handle();

        $this->assertSame('sent', $event->fresh()->status);
        $this->assertSame(2, $event->fresh()->attempts);
        Http::assertSent(fn ($request) => $request['data'][0]['event_id'] === 'retry-add-to-cart-1');
    }

    public function test_meta_success_without_acknowledged_event_is_retried(): void
    {
        config(['services.meta_capi.enabled' => true]);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 0])]);
        $event = MetaConversionEvent::create([
            'event_id' => 'unacknowledged-1',
            'event_name' => 'PageView',
            'payload' => [
                'event_name' => 'PageView',
                'event_time' => now()->timestamp,
                'event_id' => 'unacknowledged-1',
                'action_source' => 'website',
            ],
        ]);

        $this->expectException(RuntimeException::class);

        try {
            (new SendMetaConversionEventJob($event->id))->handle();
        } finally {
            $this->assertSame('queued', $event->fresh()->status);
        }
    }

    public function test_permanent_meta_rejection_is_not_retried(): void
    {
        config(['services.meta_capi.enabled' => true]);
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token']], 401)]);
        $event = MetaConversionEvent::create([
            'event_id' => 'permanent-failure-1',
            'event_name' => 'PageView',
            'payload' => [
                'event_name' => 'PageView',
                'event_time' => now()->timestamp,
                'event_id' => 'permanent-failure-1',
                'action_source' => 'website',
            ],
        ]);

        (new SendMetaConversionEventJob($event->id))->handle();

        $this->assertSame('failed', $event->fresh()->status);
        $this->assertSame(1, $event->fresh()->attempts);
        $this->assertStringContainsString('HTTP 401', $event->fresh()->last_error);
        $this->assertStringNotContainsString('Invalid token', $event->fresh()->last_error);
    }

    public function test_stale_processing_event_is_reclaimed_with_original_event_id(): void
    {
        config(['services.meta_capi.enabled' => true]);
        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $event = MetaConversionEvent::create([
            'event_id' => 'stale-event-1',
            'event_name' => 'ViewContent',
            'payload' => [
                'event_name' => 'ViewContent',
                'event_time' => now()->subHour()->timestamp,
                'event_id' => 'stale-event-1',
                'action_source' => 'website',
            ],
            'status' => 'processing',
            'attempts' => 1,
        ]);
        MetaConversionEvent::whereKey($event->id)->update(['updated_at' => now()->subMinutes(16)]);

        (new SendMetaConversionEventJob($event->id))->handle();

        $this->assertSame('sent', $event->fresh()->status);
        $this->assertSame(2, $event->fresh()->attempts);
        Http::assertSent(fn ($request) => $request['data'][0]['event_id'] === 'stale-event-1'
            && $request['data'][0]['event_time'] === $event->payload['event_time']);
    }

    public function test_sent_event_cannot_be_claimed_again(): void
    {
        config(['services.meta_capi.enabled' => true]);
        Http::fake();
        $event = MetaConversionEvent::create([
            'event_id' => 'already-sent-1',
            'event_name' => 'AddToCart',
            'payload' => [
                'event_name' => 'AddToCart',
                'event_time' => now()->timestamp,
                'event_id' => 'already-sent-1',
                'action_source' => 'website',
            ],
            'status' => 'sent',
            'attempts' => 1,
            'sent_at' => now(),
        ]);

        (new SendMetaConversionEventJob($event->id))->handle();

        Http::assertNothingSent();
        $this->assertSame(1, $event->fresh()->attempts);
    }

    public function test_active_processing_event_cannot_be_claimed_by_another_worker(): void
    {
        config(['services.meta_capi.enabled' => true]);
        Http::fake();
        $event = MetaConversionEvent::create([
            'event_id' => 'active-worker-1',
            'event_name' => 'AddToCart',
            'payload' => [
                'event_name' => 'AddToCart',
                'event_time' => now()->timestamp,
                'event_id' => 'active-worker-1',
                'action_source' => 'website',
            ],
            'status' => 'processing',
            'attempts' => 1,
        ]);

        (new SendMetaConversionEventJob($event->id))->handle();

        Http::assertNothingSent();
        $this->assertSame('processing', $event->fresh()->status);
        $this->assertSame(1, $event->fresh()->attempts);
    }

    public function test_failed_event_can_be_recovered_once_without_changing_event_id(): void
    {
        Queue::fake();
        config(['services.meta_capi.enabled' => true]);
        $event = MetaConversionEvent::create([
            'event_id' => 'recover-failed-1',
            'event_name' => 'ViewContent',
            'payload' => [
                'event_name' => 'ViewContent',
                'event_time' => now()->subHour()->timestamp,
                'event_id' => 'recover-failed-1',
                'action_source' => 'website',
            ],
            'status' => 'failed',
            'attempts' => 3,
            'last_error' => 'Sanitized previous failure.',
        ]);

        $this->assertSame(0, Artisan::call('meta-capi:retry', ['eventId' => $event->id]));

        $this->assertSame('queued', $event->fresh()->status);
        $this->assertSame('recover-failed-1', $event->fresh()->event_id);
        $this->assertSame(3, $event->fresh()->attempts);
        Queue::assertPushed(SendMetaConversionEventJob::class, 1);
        $this->assertSame(1, Artisan::call('meta-capi:retry', ['eventId' => $event->id]));
        Queue::assertPushed(SendMetaConversionEventJob::class, 1);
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
