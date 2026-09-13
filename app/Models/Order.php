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
        'payment_status', 'paymongo_payment_intent_id', 'subtotal', 'total',
        'notes', 'scheduled_pickup_at', 'confirmed_at', 'completed_at',
        'is_group_order', 'group_order_id',
        'delivery_otp', 'delivery_otp_expires_at',
        'fulfillment_method', 'delivery_status', 'rider_id', 'delivery_address',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'is_group_order' => 'boolean',
            'scheduled_pickup_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'completed_at' => 'datetime',
            'delivery_otp_expires_at' => 'datetime',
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
     * The next valid delivery_status, or null if there is no rider assigned
     * yet or the order has already reached 'delivered'. Used to both drive
     * the "advance" button and reject out-of-order stage jumps.
     */
    public function nextDeliveryStage(): ?string
    {
        if (! $this->delivery_status) {
            return null;
        }
        $index = array_search($this->delivery_status, self::DELIVERY_STAGES, true);
        return self::DELIVERY_STAGES[$index + 1] ?? null;
    }
}
