<?php

namespace App\Jobs\Analytics;

use App\Models\Order;
use App\Services\Analytics\Ga4MeasurementProtocolService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class SendConfirmedPurchaseToGa4Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public int $orderId) {}

    public function handle(Ga4MeasurementProtocolService $ga4): void
    {
        if (! config('services.google.ga4_measurement_enabled')) {
            return;
        }

        if (! app()->environment('production') && ! config('services.google.allow_non_production_measurement')) {
            return;
        }

        Cache::lock('ga4-purchase-order-'.$this->orderId, 120)->block(10, function () use ($ga4): void {
            $order = Order::findOrFail($this->orderId);

            if ($order->payment_status !== 'paid' || $order->purchase_tracked_at !== null) {
                return;
            }

            $ga4->sendPurchase($order);

            Order::whereKey($order->id)
                ->whereNull('purchase_tracked_at')
                ->update(['purchase_tracked_at' => now()]);
        });
    }
}
