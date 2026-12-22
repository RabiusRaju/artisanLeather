<?php

namespace App\Jobs;

use App\Models\MetaConversionEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class SendMetaConversionEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $conversionEventId) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        if (! config('services.meta_capi.enabled')
            || blank(config('services.meta_capi.pixel_id'))
            || blank(config('services.meta_capi.access_token'))) {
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
                ->timeout(10)
                ->post("https://graph.facebook.com/{$version}/{$pixelId}/events", $request)
                ->throw();

            if ((int) $response->json('events_received', 0) < 1) {
                throw new RuntimeException('Meta did not acknowledge the event.');
            }
        } catch (Throwable $exception) {
            MetaConversionEvent::whereKey($event->id)
                ->where('status', 'processing')
                ->update([
                    'status' => 'queued',
                    'last_error' => class_basename($exception).': delivery failed.',
                ]);

            throw $exception;
        }

        $event->forceFill([
            'status' => 'sent',
            'sent_at' => now(),
            'last_error' => null,
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        MetaConversionEvent::whereKey($this->conversionEventId)->update([
            'status' => 'failed',
            'last_error' => $exception ? class_basename($exception).': delivery failed.' : 'Meta delivery failed.',
        ]);
    }
}
