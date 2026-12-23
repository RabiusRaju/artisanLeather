<?php

namespace App\Console\Commands;

use App\Jobs\SendMetaConversionEventJob;
use App\Models\MetaConversionEvent;
use App\Services\MetaCapiConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RetryMetaConversionEvent extends Command
{
    protected $signature = 'meta-capi:retry {eventId : Stored Meta conversion event ID}';

    protected $description = 'Safely requeue one failed or stale Meta CAPI event';

    public function handle(MetaCapiConfiguration $configuration): int
    {
        if (! $configuration->deliveryEnabled()) {
            $this->error('Meta CAPI delivery is disabled or its configuration is invalid.');

            return self::FAILURE;
        }

        $eventId = (int) $this->argument('eventId');
        $queued = DB::transaction(function () use ($eventId): bool {
            $event = MetaConversionEvent::query()->lockForUpdate()->find($eventId);

            if (! $event || $event->status === 'sent') {
                return false;
            }

            $eligible = $event->status === 'failed'
                || ($event->status === 'processing' && $event->updated_at?->lte(now()->subMinutes(15)));

            if (! $eligible) {
                return false;
            }

            $event->forceFill([
                'status' => 'queued',
                'last_error' => null,
            ])->save();

            SendMetaConversionEventJob::dispatch($event->id)->afterCommit();

            return true;
        });

        if (! $queued) {
            $this->error('Event is missing, already sent, or not eligible for recovery.');

            return self::FAILURE;
        }

        $this->info('Meta CAPI event queued for controlled retry.');

        return self::SUCCESS;
    }
}
