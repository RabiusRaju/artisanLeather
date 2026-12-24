<?php

namespace App\Jobs;

use App\Models\MetaConversionEvent;
use App\Services\MetaCapiConfiguration;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SendMetaConversionEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public function __construct(public int $conversionEventId) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $configuration = app(MetaCapiConfiguration::class);

        if (! $configuration->deliveryEnabled()) {
            return;
        }

        $claimed = MetaConversionEvent::whereKey($this->conversionEventId)
            ->where(function ($query): void {
                $query->where('status', 'queued')
                    ->orWhere(function ($stale): void {
                        $stale->where('status', 'processing')
                            ->where('updated_at', '<=', now()->subMinutes(15));
                    });
            })
            ->update([
                'status' => 'processing',
                'attempts' => DB::raw('attempts + 1'),
                'last_error' => null,
                'updated_at' => now(),
            ]);

        if ($claimed !== 1) {
            if (MetaConversionEvent::whereKey($this->conversionEventId)->value('status') === 'processing') {
                $this->release(60);
            }

            return;
        }

        $event = MetaConversionEvent::findOrFail($this->conversionEventId);

        if ($event->event_name === 'Purchase' && ! $configuration->purchaseEnabled()) {
            $this->markPermanentlyFailed($event, 'Purchase delivery is disabled.');

            return;
        }

        $version = trim((string) config('services.meta_capi.graph_api_version'), '/');
        $pixelId = config('services.meta_capi.pixel_id');
        $payload = $event->payload;
        $isTestEvent = (bool) Arr::pull($payload, '_test_event', false);
        $request = [
            'data' => [$payload],
            'access_token' => config('services.meta_capi.access_token'),
        ];

        $testCode = config('services.meta_capi.test_event_code');
        if ($isTestEvent && filled($testCode)) {
            $request['test_event_code'] = $testCode;
        }

        try {
            $response = Http::asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post("https://graph.facebook.com/{$version}/{$pixelId}/events", $request);

            if ($response->successful() && (int) $response->json('events_received', 0) >= 1) {
                $updated = MetaConversionEvent::whereKey($event->id)
                    ->where('status', 'processing')
                    ->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                        'last_error' => null,
                        'updated_at' => now(),
                    ]);

                if ($updated !== 1) {
                    throw new RuntimeException('Meta event state changed before acknowledgement was saved.');
                }

                return;
            }

            $status = $response->status();
            if ($status >= 400 && $status < 500 && ! in_array($status, [408, 409, 429], true)) {
                $this->markPermanentlyFailed($event, "Meta API rejected the event with HTTP {$status}.");

                return;
            }

            $diagnostic = $response->successful()
                ? 'Meta API did not acknowledge the submitted event.'
                : "Meta API temporarily failed with HTTP {$status}.";

            throw new RuntimeException($diagnostic);
        } catch (Throwable $exception) {
            MetaConversionEvent::whereKey($event->id)
                ->where('status', 'processing')
                ->update([
                    'status' => 'queued',
                    'last_error' => class_basename($exception).': delivery failed.',
                ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        MetaConversionEvent::whereKey($this->conversionEventId)->update([
            'status' => 'failed',
            'last_error' => $exception ? class_basename($exception).': delivery failed.' : 'Meta delivery failed.',
        ]);
    }

    private function markPermanentlyFailed(MetaConversionEvent $event, string $diagnostic): void
    {
        MetaConversionEvent::whereKey($event->id)
            ->where('status', 'processing')
            ->update([
                'status' => 'failed',
                'last_error' => $diagnostic,
                'updated_at' => now(),
            ]);

        Log::warning('Meta CAPI event permanently rejected.', [
            'conversion_event_id' => $event->id,
            'event_name' => $event->event_name,
            'diagnostic' => $diagnostic,
        ]);
    }
}
