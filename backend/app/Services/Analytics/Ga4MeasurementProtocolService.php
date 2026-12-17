<?php

namespace App\Services\Analytics;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Ga4MeasurementProtocolService
{
    public function sendPurchase(Order $order): void
    {
        if (! config('services.google.ga4_measurement_enabled')) {
            throw new RuntimeException('GA4 Measurement Protocol delivery is disabled.');
        }

        if (! app()->environment('production') && ! config('services.google.allow_non_production_measurement')) {
            throw new RuntimeException('GA4 Measurement Protocol delivery is disabled outside production.');
        }

        $measurementId = config('services.google.ga4_measurement_id');
        $apiSecret = config('services.google.ga4_api_secret');

        if (! $measurementId || ! $apiSecret) {
            throw new RuntimeException('GA4 Measurement Protocol is not configured.');
        }

        $order->loadMissing('items');

        Http::asJson()->post('https://www.google-analytics.com/mp/collect', [
            'client_id' => 'order.'.$order->id,
            'events' => [[
                'name' => 'purchase',
                'params' => [
                    'transaction_id' => $order->order_number,
                    'currency' => 'OMR',
                    'value' => (float) $order->total_omr,
                    'coupon' => $order->coupon_code,
                    'items' => $order->items->map(fn ($item) => [
                        'item_id' => (string) $item->product_id,
                        'item_name' => $item->product_name,
                        'price' => (float) $item->unit_price_omr,
                        'quantity' => $item->quantity,
                    ])->values()->all(),
                ],
            ]],
        ])->throw();
    }
}
