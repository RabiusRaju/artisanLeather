<?php

namespace App\Services;

use App\Jobs\SendMetaConversionEventJob;
use App\Models\MetaConversionEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MetaConversionsService
{
    public function __construct(private readonly MetaCapiConfiguration $configuration) {}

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
        if (! $this->configuration->deliveryEnabled()) {
            if (config('services.meta_capi.enabled')) {
                Log::warning('Meta CAPI delivery is disabled by invalid configuration.', [
                    'issues' => $this->configuration->issues(),
                ]);
            }

            return null;
        }

        if (! in_array($eventName, self::EVENTS, true)) {
            throw ValidationException::withMessages(['event_name' => 'Unsupported Meta conversion event.']);
        }

        $transactionId = $this->validatePurchase($eventName, $context);

        try {
            $event = MetaConversionEvent::create([
                'event_id' => $eventId,
                'event_name' => $eventName,
                'transaction_id' => $transactionId,
                'payload' => $this->payload($eventName, $eventId, $context),
            ]);
        } catch (UniqueConstraintViolationException) {
            $event = MetaConversionEvent::query()
                ->where('event_id', $eventId)
                ->when($transactionId !== null, fn ($query) => $query->orWhere('transaction_id', $transactionId))
                ->firstOrFail();
        }

        if (! $event->wasRecentlyCreated) {
            if ($event->event_name !== $eventName) {
                throw ValidationException::withMessages([
                    'event_id' => 'This event ID is already associated with a different event.',
                ]);
            }

            if ($transactionId !== null && $event->transaction_id !== $transactionId) {
                throw ValidationException::withMessages([
                    'transaction_id' => 'This transaction is already associated with a different Meta event.',
                ]);
            }

            if ($transactionId !== null && $event->event_id !== $eventId) {
                throw ValidationException::withMessages([
                    'transaction_id' => 'This confirmed transaction already has a different Meta event ID.',
                ]);
            }

            return $event;
        }

        SendMetaConversionEventJob::dispatch($event->id)->afterCommit();

        return $event;
    }

    public function isControlledTestSession(?string $providedToken): bool
    {
        $expectedToken = (string) config('services.meta_capi.test_session_token');

        return $this->configuration->controlledTestingEnabled()
            && $providedToken !== null
            && $providedToken !== ''
            && $expectedToken !== ''
            && hash_equals($expectedToken, $providedToken);
    }

    private function validatePurchase(string $eventName, array $context): ?string
    {
        if ($eventName !== 'Purchase') {
            return null;
        }

        if (! $this->configuration->purchaseEnabled()) {
            throw ValidationException::withMessages([
                'event_name' => 'Purchase delivery is disabled until confirmed revenue is available.',
            ]);
        }

        $transactionId = trim((string) Arr::get($context, 'transaction_id'));
        $currency = (string) Arr::get($context, 'custom_data.currency');
        $value = Arr::get($context, 'custom_data.value');

        if ($transactionId === '' || mb_strlen($transactionId) > 100) {
            throw ValidationException::withMessages(['transaction_id' => 'A valid confirmed transaction ID is required.']);
        }

        if (! preg_match('/^[A-Z]{3}$/', $currency) || ! is_numeric($value) || (float) $value <= 0) {
            throw ValidationException::withMessages([
                'custom_data' => 'Confirmed Purchase currency and value are required.',
            ]);
        }

        return $transactionId;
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
            '_test_event' => (bool) Arr::get($context, 'test_event', false),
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
