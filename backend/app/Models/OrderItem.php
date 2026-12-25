<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $hidden = ['measurements'];

    protected $fillable = [
        'variant_id','variant_sku','size','color_ar','measurements',
        'order_id', 'product_id', 'product_name', 'product_name_ar',
        'color_name', 'color_hex', 'quantity', 'is_preorder',
        'unit_price_omr', 'total_price_omr',
    ];

    protected $casts = [
        'measurements'=>'encrypted:array',
        'unit_price_omr'  => 'decimal:3',
        'total_price_omr' => 'decimal:3',
        'is_preorder'     => 'boolean',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
