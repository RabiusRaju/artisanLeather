<?php

namespace App\Jobs;

use App\Models\MetaConversionEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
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
        if (! config('services.meta_capi.enabled')) {
            return;
        }

        $event = MetaConversionEvent::find($this->conversionEventId);
        if (! $event || $event->status === 'sent') {
            return;
        }

        $event->forceFill([
            'status' => 'processing',
            'attempts' => $event->attempts + 1,
            'last_error' => null,
        ])->save();

        $version = trim((string) config('services.meta_capi.graph_api_version'), '/');
        $pixelId = config('services.meta_capi.pixel_id');
        $request = [
            'data' => [$event->payload],
            'access_token' => config('services.meta_capi.access_token'),
        ];

        if ($testCode = config('services.meta_capi.test_event_code')) {
            $request['test_event_code'] = $testCode;
        }

        Http::asJson()
            ->timeout(10)
            ->post("https://graph.facebook.com/{$version}/{$pixelId}/events", $request)
            ->throw();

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
