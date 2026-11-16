<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Every order-tracking message, in order of the order's life. Each one goes
 * out through UserNotifier: email first, SMS when the person has no email
 * (or the email fails). All are deferred, so no page waits on them.
 */
class OrderNotifier
{
    public function __construct(private UserNotifier $notifier) {}

    /**
     * A checkout was placed (cash/bank) or its GCash payment went through.
     * $orders is one checkout: one order per seller. Each seller hears about
     * their own order; the buyer gets one message for the whole checkout.
     *
     * @param  Collection<int, Order>  $orders
     */
    public function orderPlaced(Collection $orders, bool $paidOnline = false): void
    {
        if ($orders->isEmpty()) {
            return;
        }

        // Checkout hands over a plain collection; eager-load needs an Eloquent one.
        $orders = (new EloquentCollection($orders->all()))->loadMissing(['buyer', 'items.product', 'items.seller.user']);

        foreach ($orders as $order) {
            $sellerUser = $order->items->first()?->seller?->user;
            if (! $sellerUser) {
                continue;
            }

            $method = $order->fulfillment_method === 'delivery' ? 'method_delivery' : 'method_pickup';
            $this->notifier->notify($sellerUser, $paidOnline ? 'order_new_seller_paid' : 'order_new_seller', [
                'order'  => $order->order_number,
                'total'  => (float) $order->subtotal, // the seller's own items; the delivery fee isn't theirs
                'method' => fn ($t) => $t($method),
            ], [
                'details' => ['label_items' => $this->itemList($order), 'label_total' => (float) $order->subtotal],
                'url'     => route('seller.orders'),
                'cta'     => 'cta_open_orders',
            ]);
        }

        $buyer = $orders->first()->buyer;
        if ($buyer) {
            $numbers = $orders->map(fn ($o) => '#' . $o->order_number)->implode(', ');
            $total   = (float) $orders->sum('total');

            $this->notifier->notify($buyer, $paidOnline ? 'order_paid' : 'order_received', [
                'orders' => $numbers,
                'total'  => $total,
            ], [
                'details' => [
                    'label_order' => $numbers,
                    'label_items' => $orders->map(fn ($o) => $this->itemList($o))->implode(', '),
                    'label_total' => $total,
                ],
                'url' => route('buyer.order-detail', $orders->first()),
            ]);
        }
    }

    /** The seller confirmed the order. */
    public function orderConfirmed(Order $order): void
    {
        $order->loadMissing(['buyer', 'items.seller']);

        $this->toBuyer($order, 'order_confirmed', [
            'seller' => $order->items->first()?->seller?->business_name ?? 'The seller',
        ]);
    }

    /** Pickup order is ready; the buyer needs the code to collect it. */
    public function readyForPickup(Order $order, string $code): void
    {
        $this->toBuyer($order, 'order_ready_pickup', ['code' => $code], ['code' => $code]);
    }

    /** Delivery order is ready and a rider has it. */
    public function riderAssigned(Order $order): void
    {
        $this->toBuyer($order, 'rider_assigned');
    }

    /** Rider moved the delivery on: picked_up, out_for_delivery or delivered. */
    public function deliveryStage(Order $order, string $stage): void
    {
        if ($stage === 'out_for_delivery' && $order->delivery_otp) {
            $this->deliveryCode($order);
        } elseif (in_array($stage, ['picked_up', 'out_for_delivery', 'delivered'], true)) {
            $this->toBuyer($order, $stage);
        }
    }

    /**
     * "Out for delivery" with the handover code the rider must enter
     * (RiderDashboard). Sent by email only — the buyer's Gmail, as the paper
     * describes; the code is also on the buyer's order page.
     */
    public function deliveryCode(Order $order): void
    {
        $this->toBuyer($order, 'out_for_delivery_code', [
            'code' => $order->delivery_otp,
            'hours' => (string) \App\Livewire\RiderDashboard::HANDOVER_CODE_HOURS,
        ], ['code' => $order->delivery_otp, 'code_label' => 'label_delivery_code', 'email_only' => true]);
    }

    public function deliveryFailed(Order $order, string $reason): void
    {
        $this->toBuyer($order, 'delivery_failed', ['reason' => $reason]);
    }

    private function toBuyer(Order $order, string $event, array $params = [], array $options = []): void
    {
        $order->loadMissing('buyer');
        if (! $order->buyer) {
            return;
        }

        $this->notifier->notify($order->buyer, $event, ['order' => $order->order_number, ...$params], [
            'url' => route('buyer.order-detail', $order),
            ...$options,
        ]);
    }

    /** "Mangoes x2, Honey x1" */
    private function itemList(Order $order): string
    {
        return $order->items
            ->map(fn ($i) => ($i->product?->name_en ?? 'Item') . ($i->variant_label ? " ({$i->variant_label})" : '') . " x{$i->qty}")
            ->implode(', ');
    }
}
