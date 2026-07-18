<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'product_id', 'variant_id', 'qty'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    public function effectivePrice(): float
    {
        return (float) ($this->variant?->price ?? $this->product->price);
    }

    public function getSubtotalAttribute(): string
    {
        return number_format($this->effectivePrice() * $this->qty, 2);
    }
}
