<?php

namespace App\Services;

use App\Jobs\SendMetaConversionEventJob;
use App\Models\MetaConversionEvent;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class MetaConversionsService
{
    public const EVENTS = [
        'PageView',
        'ViewContent',
        'AddToCart',
        'AddToWishlist',
        'InitiateCheckout',
        'AddPaymentInfo',
        'Contact',
        'SubmitOrder',
        'Purchase',
    ];

    public function queue(string $eventName, string $eventId, array $context): ?MetaConversionEvent
    {
        if (! config('services.meta_capi.enabled')) {
            return null;
        }

        if (! in_array($eventName, self::EVENTS, true)) {
            throw ValidationException::withMessages(['event_name' => 'Unsupported Meta conversion event.']);
        }

        $event = MetaConversionEvent::firstOrCreate(
            ['event_id' => $eventId],
            [
                'event_name' => $eventName,
                'payload' => $this->payload($eventName, $eventId, $context),
            ],
        );

        if (! $event->wasRecentlyCreated) {
            if ($event->event_name !== $eventName) {
                throw ValidationException::withMessages([
                    'event_id' => 'This event ID is already associated with a different event.',
                ]);
            }

            return $event;
        }

        SendMetaConversionEventJob::dispatch($event->id);

        return $event;
    }

    private function payload(string $eventName, string $eventId, array $context): array
    {
        $userData = array_filter([
            'client_ip_address' => Arr::get($context, 'client_ip_address'),
            'client_user_agent' => Arr::get($context, 'client_user_agent'),
            'fbp' => Arr::get($context, 'fbp'),
            'fbc' => Arr::get($context, 'fbc'),
            'em' => $this->hashEmail(Arr::get($context, 'email')),
            'ph' => $this->hashPhone(Arr::get($context, 'phone')),
        ], fn ($value) => $value !== null && $value !== '');

        return array_filter([
            'event_name' => $eventName,
            'event_time' => now()->timestamp,
            'event_id' => $eventId,
            'action_source' => 'website',
            'event_source_url' => Arr::get($context, 'event_source_url'),
            'user_data' => $userData,
            'custom_data' => Arr::get($context, 'custom_data'),
        ], fn ($value) => $value !== null && $value !== []);
    }

    private function hashEmail(?string $email): ?array
    {
        $normalized = mb_strtolower(trim((string) $email));

        return $normalized === '' ? null : [hash('sha256', $normalized)];
    }

    private function hashPhone(?string $phone): ?array
    {
        $normalized = preg_replace('/\D+/', '', (string) $phone);
        $normalized = str_starts_with($normalized, '00') ? substr($normalized, 2) : $normalized;
        $normalized = strlen($normalized) === 8 ? '968'.$normalized : $normalized;

        return $normalized === '' ? null : [hash('sha256', $normalized)];
    }
}
