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

    /**
     * Rows whose product still exists. Deleting a product clears it from
     * every cart (Product::booted), but a row left from before that rule
     * must never reach a page: the cart badge is in every page's header, so
     * one such row used to give that buyer a 500 everywhere.
     */
    public function scopeWithProduct($query)
    {
        return $query->whereHas('product');
    }

    public function effectivePrice(): float
    {
        return (float) ($this->variant?->price ?? $this->product?->price ?? 0);
    }

    public function getSubtotalAttribute(): string
    {
        return number_format($this->effectivePrice() * $this->qty, 2);
    }
}
