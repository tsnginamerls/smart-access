<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use SoftDeletes;

    /**
     * Delivery-simulation stage order (panel feedback items 10-11). A stage
     * can only be advanced to the very next entry — see advanceDelivery()
     * callers in RiderDashboard.
     */
    public const DELIVERY_STAGES = ['assigned', 'picked_up', 'out_for_delivery', 'delivered'];

    protected $fillable = [
        'order_number', 'buyer_id', 'pickup_point_id', 'status', 'payment_method',
        'payment_status', 'paymongo_payment_intent_id', 'subtotal', 'total', 'delivery_fee',
        'notes', 'scheduled_pickup_at', 'confirmed_at', 'seller_confirmed_at', 'completed_at',
        'is_group_order', 'group_order_id',
        'delivery_otp', 'delivery_otp_expires_at',
        'fulfillment_method', 'delivery_status', 'rider_id', 'delivery_address',
        'delivery_latitude', 'delivery_longitude',
        'delivery_proof_path', 'cod_collected', 'delivery_failed_reason',
        'assigned_at', 'picked_up_at', 'out_for_delivery_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'is_group_order' => 'boolean',
            'cod_collected' => 'boolean',
            'scheduled_pickup_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'seller_confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'delivery_otp_expires_at' => 'datetime',
            'assigned_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'out_for_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->order_number = 'SM-' . strtoupper(substr(uniqid(), -8));
        });
    }

    // withTrashed(): a removed account (AccountModeration::remove) keeps
    // its order history readable for the other party and the admin.
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id')->withTrashed();
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * What was ordered, in words people recognise instead of the order code:
     * "Bibingka ×2, Puto ×1 +2 pa". Only one seller's lines when $sellerId is
     * given (a seller never sees another stall's items). Bisaya-first names,
     * like everywhere else (Product::localized_name).
     */
    public function itemsSummary(?int $sellerId = null, int $show = 2): string
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product')->get();
        $items = $items->when($sellerId !== null, fn ($c) => $c->where('seller_id', $sellerId))->values();

        $names = $items->take($show)->map(fn (OrderItem $i) => ($i->product?->localized_name ?? __('ui.item_removed')) . ' ×' . $i->qty);
        $more = $items->count() - $show;

        return $names->implode(', ') . ($more > 0 ? ' ' . __('ui.items_more', ['count' => $more]) : '');
    }

    public function groupOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'group_order_id');
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'group_order_id');
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(OrderDispute::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id')->withTrashed();
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment_method === 'delivery';
    }

    /**
     * Google Maps link to the drop-off: the buyer's exact pin when they set
     * one at checkout, otherwise a search for the delivery address.
     */
    public function deliveryMapsUrl(): ?string
    {
        $query = $this->delivery_latitude !== null && $this->delivery_longitude !== null
            ? (float) $this->delivery_latitude . ',' . (float) $this->delivery_longitude
            : $this->delivery_address;

        return $query ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query) : null;
    }

    public function hasDeliveryPin(): bool
    {
        return $this->delivery_latitude !== null && $this->delivery_longitude !== null;
    }

    /**
     * The seller this order is collected from. Checkout creates one order
     * per seller, so every item shares the same seller.
     */
    public function seller(): ?Seller
    {
        return $this->items->first()?->seller;
    }

    /**
     * Human label for payment_method. Cash is stored as 'cod' for both
     * fulfillment paths, but there's no "delivery" on a pickup order, so
     * it reads "Cash" there and "Cash on Delivery" only for delivery.
     */
    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod'           => $this->isDelivery() ? __('buyer.payment_method_cod') : __('buyer.payment_method_cash'),
            'gcash'         => __('buyer.payment_method_gcash'),
            'bank_transfer' => __('buyer.payment_method_bank_transfer'),
            default         => strtoupper(str_replace('_', ' ', (string) $this->payment_method)),
        };
    }

    /**
     * The next valid delivery_status, or null if there is no rider assigned
     * yet or the order has already reached 'delivered'. Used to both drive
     * the "advance" button and reject out-of-order stage jumps.
     */
    public function nextDeliveryStage(): ?string
    {
        $index = array_search($this->delivery_status, self::DELIVERY_STAGES, true);

        // No status yet, already terminal (delivered), or a non-progression
        // state like 'failed' — array_search returns false there, and
        // false + 1 would wrongly resolve to index 1 ('picked_up'), so this
        // has to be an explicit check, not just "not found in the array".
        if ($index === false) {
            return null;
        }

        return self::DELIVERY_STAGES[$index + 1] ?? null;
    }

    /*
    |--------------------------------------------------------------------------
    | Buyer order tabs (TikTok-style: To Pay · To Ship · To Receive · To Review)
    |--------------------------------------------------------------------------
    */

    /** Tabs on the buyer's My Orders page, in display order. */
    public const BUYER_TABS = ['all', 'to_pay', 'to_ship', 'to_receive', 'to_review', 'completed', 'cancelled', 'issues'];

    /**
     * Older links used raw statuses (?filter=pending etc.) — map them onto
     * the tab that now holds those orders.
     */
    public const LEGACY_BUYER_FILTERS = [
        'pending' => 'to_ship', 'confirmed' => 'to_ship', 'ready' => 'to_receive',
    ];

    /**
     * Orders in one buyer tab:
     * - to_pay:     GCash orders not yet paid (the only online payment the
     *               system tracks; cash and bank transfer never show here).
     * - to_ship:    the seller is preparing it (pending/confirmed), payment
     *               not outstanding.
     * - to_receive: ready for pickup, or with a rider (status 'ready').
     * - to_review:  completed, with at least one product the buyer hasn't
     *               reviewed yet (reviews are per product, from the product
     *               page — Api\ReviewController).
     * - issues:     orders the buyer reported (Report an Issue / disputes).
     */
    public function scopeInBuyerTab($query, string $tab)
    {
        $awaitingPayment = fn ($q) => $q->where('payment_method', 'gcash')->where('payment_status', '!=', 'paid');

        return match ($tab) {
            'to_pay'     => $query->whereNotIn('status', ['completed', 'cancelled'])->where($awaitingPayment),
            'to_ship'    => $query->whereIn('status', ['pending', 'confirmed'])->whereNot($awaitingPayment),
            'to_receive' => $query->where('status', 'ready'),
            'to_review'  => $query->where('status', 'completed')->whereHas('items', fn ($item) => $item->whereNotExists(
                fn ($review) => $review->selectRaw('1')->from('reviews')
                    ->whereColumn('reviews.product_id', 'order_items.product_id')
                    ->whereColumn('reviews.user_id', 'orders.buyer_id')
            )),
            'completed'  => $query->where('status', 'completed'),
            'cancelled'  => $query->where('status', 'cancelled'),
            'issues'     => $query->has('dispute'),
            default      => $query,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Estimated arrival
    |--------------------------------------------------------------------------
    */

    /**
     * Stamp seller_confirmed_at the first time every item of the order is
     * confirmed (or already ready) by the seller. Called by both seller
     * flows — SellerOrderFulfillmentService (web) and
     * Seller\SellerOrderController (API) — after they change item statuses.
     */
    public function recordSellerConfirmation(): void
    {
        if ($this->seller_confirmed_at || in_array($this->status, ['cancelled'], true)) {
            return;
        }

        $statuses = $this->items()->pluck('seller_status');

        if ($statuses->isNotEmpty() && $statuses->every(fn ($s) => in_array($s, ['confirmed', 'ready'], true))) {
            $this->forceFill(['seller_confirmed_at' => now()])->save();
        }
    }

    /**
     * Drop-off town of a delivery order: the service-area town named in the
     * delivery address (checkout always composes the chosen municipality
     * into it), else the buyer's saved municipality.
     */
    public function dropoffMunicipality(): ?string
    {
        if ($this->delivery_address) {
            $address = mb_strtolower($this->delivery_address);
            foreach (Seller::MUNICIPALITIES as $town) {
                if (str_contains($address, mb_strtolower($town))) {
                    return $town;
                }
            }
        }

        return $this->buyer?->municipality;
    }

    /** The estimated arrival / pickup window — see App\Support\OrderEta. */
    public function estimatedArrival(): ?array
    {
        return \App\Support\OrderEta::for($this);
    }
}
