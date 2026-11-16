<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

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

    /**
     * Items of completed orders, optionally completed within [$from, $to].
     * A sale is dated by its completion (completed_at, else updated_at for
     * older orders) — the rule Reports, Commission and Analytics share. The
     * range is checked by the database, so a report for one month no longer
     * loads every sale ever made.
     */
    public function scopeCompletedBetween($query, ?Carbon $from = null, ?Carbon $to = null)
    {
        // Stored times are in the app timezone; compare in that zone.
        $db = fn (Carbon $at) => $at->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');

        return $query->whereHas('order', fn ($o) => $o->where('status', 'completed')
            ->when($from, fn ($w) => $w->whereRaw('COALESCE(orders.completed_at, orders.updated_at) >= ?', [$db($from)]))
            ->when($to, fn ($w) => $w->whereRaw('COALESCE(orders.completed_at, orders.updated_at) <= ?', [$db($to)])));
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

    /**
     * What was bought — including a product the seller deleted later, so
     * order history (seller Orders, buyer orders, analytics, restocking on
     * cancel) never breaks on a missing listing.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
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
