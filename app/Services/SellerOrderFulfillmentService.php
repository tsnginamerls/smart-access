<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Seller;

/**
 * Order-level confirm/mark-ready logic, shared by every seller-facing
 * surface that offers these actions (SellerOrders on /seller/orders, and
 * SellerDashboard's pending-orders widget) so they can never drift apart
 * again. This used to be duplicated: SellerDashboard had its own, much
 * simpler copy that only updated seller_status and skipped OTP generation
 * and delivery-rider auto-assignment entirely — a seller using the
 * dashboard widget instead of the full Orders page would mark a pickup
 * order "ready" with no OTP ever generated, and confirmDelivery() would
 * then reject every code the buyer tried to give, permanently stuck.
 *
 * All the products a buyer bought from this seller in one checkout share
 * one order_id (BuyerCart::checkout() — "one order per seller"), so every
 * method here acts on the whole order at once, never a single line item.
 */
class SellerOrderFulfillmentService
{
    public function confirmOrder(int $orderId, Seller $seller): bool
    {
        $updated = OrderItem::where('order_id', $orderId)
            ->where('seller_id', $seller->id)
            ->where('seller_status', 'pending')
            ->update(['seller_status' => 'confirmed']);

        if ($updated > 0) {
            $this->propagateOrderStatus($orderId);

            if ($order = Order::find($orderId)) {
                app(OrderNotifier::class)->orderConfirmed($order);
            }
        }

        return $updated > 0;
    }

    /**
     * @return array{ok: bool, message: string, type: string}
     */
    public function markOrderReady(int $orderId, Seller $seller): array
    {
        $itemsQuery = OrderItem::where('order_id', $orderId)->where('seller_id', $seller->id);

        if (! $itemsQuery->exists()) {
            return ['ok' => false, 'message' => __('seller.order_not_found_toast'), 'type' => 'error'];
        }

        // An order is confirmed before it can be marked ready.
        if ((clone $itemsQuery)->where('seller_status', 'pending')->exists()) {
            return ['ok' => false, 'message' => __('seller.confirm_first_toast'), 'type' => 'error'];
        }

        $itemsQuery->where('seller_status', '!=', 'ready')->update(['seller_status' => 'ready']);
        $this->propagateOrderStatus($orderId);

        $order = Order::with('buyer')->find($orderId);
        if (! $order) {
            return ['ok' => false, 'message' => __('seller.order_not_found_toast'), 'type' => 'error'];
        }
        $order->refresh();

        // Delivery-simulation orders skip the pickup OTP entirely — the
        // system auto-assigns the best available rider instead.
        if ($order->status === 'ready' && $order->isDelivery()) {
            $bestRider = app(RiderAssignmentService::class)->findBestAvailableRider($seller->municipality, $seller);

            if ($bestRider) {
                app(RiderAssignmentService::class)->assignRider($order, $bestRider, true);

                return [
                    'ok' => true,
                    'message' => __('seller.order_marked_ready_auto_rider_toast', ['rider' => $bestRider->name]),
                    'type' => 'success',
                ];
            }

            return ['ok' => true, 'message' => __('seller.order_marked_ready_no_rider_toast'), 'type' => 'success'];
        }

        if ($order->status === 'ready' && ! $order->delivery_otp) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $order->update([
                'delivery_otp' => $otp,
                'delivery_otp_expires_at' => now()->addHours(24),
            ]);

            app(OrderNotifier::class)->readyForPickup($order, $otp);

            AuditService::log(
                'order.ready',
                "Order {$order->order_number} marked ready; delivery OTP sent to buyer.",
                $order
            );

            return ['ok' => true, 'message' => __('seller.order_marked_ready_otp_toast'), 'type' => 'success'];
        }

        return ['ok' => true, 'message' => __('seller.order_marked_ready_toast'), 'type' => 'success'];
    }

    public function propagateOrderStatus(int $orderId): void
    {
        $order = Order::find($orderId);
        if (! $order || $order->status === 'completed' || $order->status === 'cancelled') {
            return;
        }

        $statuses = OrderItem::where('order_id', $orderId)->pluck('seller_status');

        if ($statuses->every(fn ($s) => $s === 'ready')) {
            $order->update(['status' => 'ready']);
        } elseif ($statuses->every(fn ($s) => in_array($s, ['confirmed', 'ready']))) {
            $order->update(['status' => 'confirmed']);
        }

        // Starts the buyer's "estimated arrival" clock (App\Support\OrderEta).
        $order->recordSellerConfirmation();
    }
}
