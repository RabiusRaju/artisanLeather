<?php

namespace App\Models;

use App\Jobs\Analytics\SendConfirmedPurchaseToGa4Job;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Order extends Model
{
    use LogsActivity;

    protected $fillable = [
        'order_number', 'first_name', 'last_name', 'email', 'phone',
        'governorate', 'city', 'address', 'notes',
        'payment_method', 'currency_code', 'currency_rate',
        'subtotal_omr', 'total_omr', 'status', 'admin_notes',
        'coupon_code', 'discount_amount',
        'utm_source', 'utm_medium', 'utm_campaign',
        'utm_term', 'utm_content', 'gclid', 'fbclid',
        'payment_status', 'revenue_confirmed_at', 'purchase_tracked_at',
    ];

    protected $casts = [
        'currency_rate'    => 'decimal:6',
        'subtotal_omr'     => 'decimal:3',
        'total_omr'        => 'decimal:3',
        'discount_amount'  => 'decimal:3',
        'revenue_confirmed_at' => 'datetime',
        'purchase_tracked_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updated(function (Order $order): void {
            if ($order->wasChanged('payment_status')
                && $order->payment_status === 'paid'
                && $order->purchase_tracked_at === null) {
                if ($order->revenue_confirmed_at === null) {
                    $order->revenue_confirmed_at = now();
                    $order->saveQuietly();
                }

                SendConfirmedPurchaseToGa4Job::dispatch($order->id)->afterCommit();
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public static function generateOrderNumber(): string
    {
        return 'AL-' . date('Y') . '-' . str_pad(random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "New order {$this->order_number} placed",
                'updated' => "Order {$this->order_number} updated",
                'deleted' => "Order {$this->order_number} deleted",
                default => "Order {$this->order_number} {$eventName}",
            });
    }
}
