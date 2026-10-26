<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'variant_label', 'seller_id',
        'qty', 'unit_price', 'subtotal', 'seller_status',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // Commission management: the rate in force when the order is placed
        // is copied onto the item, so later rate changes never rewrite it.
        static::creating(fn (OrderItem $item) => \App\Services\Commission::snapshot($item));
    }

    /** What the seller keeps from this line (item price minus commission). */
    public function netAmount(): float
    {
        return round((float) $this->subtotal - (float) $this->commission_amount, 2);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
