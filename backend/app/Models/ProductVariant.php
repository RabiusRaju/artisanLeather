<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['sort_order', 'sku', 'size', 'color', 'color_ar', 'price', 'quantity', 'active', 'available', 'image'];

    protected $casts = ['active' => 'boolean', 'available' => 'boolean', 'price' => 'decimal:3', 'quantity' => 'integer'];

    public function selectable(Product $product): bool
    {
        return $this->active && $this->available && match ($product->jacket['mode']) {
            'ready_stock' => $this->quantity > 0 && ($this->price ?? $product->price) > 0,
            'enquiry_only' => true,
            default => ($this->price ?? $product->price) > 0,
        };
    }
}
