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
        'notes', 'scheduled_pickup_at', 'confirmed_at', 'completed_at',
        'is_group_order', 'group_order_id',
        'delivery_otp', 'delivery_otp_expires_at',
        'fulfillment_method', 'delivery_status', 'rider_id', 'delivery_address',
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

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function pickupPoint(): BelongsTo
    {
        return $this->belongsTo(PickupPoint::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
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
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment_method === 'delivery';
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
}
