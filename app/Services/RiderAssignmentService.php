<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;

/**
 * Shared by both the seller-facing Livewire order flow (SellerOrders) and the
 * JSON API order flow (Seller\SellerOrderController), so "best available
 * rider" means the same thing regardless of which surface marked an order
 * ready.
 */
class RiderAssignmentService
{
    /**
     * Picks the best available rider for a seller's next delivery order — no
     * GPS/real distance involved, just the same municipality field every
     * seller and rider already has. Prefers riders in the seller's own
     * municipality; if none are available there (or the seller hasn't set
     * one), widens to any available rider system-wide. Among whichever pool
     * applies, the rider currently juggling the fewest other in-progress
     * deliveries wins, so the system doesn't keep stacking work on one rider
     * while others sit idle; ties break on user id for a stable, predictable
     * result. Returns null only when there is truly no available rider
     * anywhere — that's the one case a seller still has to assign manually.
     */
    public function findBestAvailableRider(?string $sellerMunicipality): ?User
    {
        $available = User::where('is_rider', true)->where('rider_status', 'available')->get();

        if ($available->isEmpty()) {
            return null;
        }

        $candidates = $sellerMunicipality
            ? $available->where('municipality', $sellerMunicipality)
            : collect();

        if ($candidates->isEmpty()) {
            $candidates = $available;
        }

        // One grouped query for the whole candidate pool instead of a
        // separate count() per rider (was N queries for N candidates).
        $activeCounts = Order::whereIn('rider_id', $candidates->pluck('id'))
            ->whereNotIn('delivery_status', ['delivered'])
            ->selectRaw('rider_id, COUNT(*) as c')
            ->groupBy('rider_id')
            ->pluck('c', 'rider_id');

        return $candidates
            ->sortBy(fn (User $rider) => ($activeCounts[$rider->id] ?? 0) * 1_000_000 + $rider->id)
            ->first();
    }

    /**
     * The system always picks the rider: delivery orders that became ready
     * while no rider was available wait here and get one automatically as
     * soon as a rider is available — called when a rider switches to
     * "available" (RiderDashboard) and every minute by the scheduler
     * (`deliveries:assign-riders`). Oldest waiting order first; each one
     * goes to findBestAvailableRider() for its seller's town.
     *
     * Each order is claimed with a conditional update (rider_id still
     * null), so two overlapping runs can never give one order two riders.
     *
     * @return int how many orders got a rider
     */
    public function assignWaitingOrders(): int
    {
        $waiting = Order::with('items.seller')
            ->where('fulfillment_method', 'delivery')
            ->where('status', 'ready')
            ->whereNull('rider_id')
            ->oldest('updated_at')
            ->get();

        $assigned = 0;

        foreach ($waiting as $order) {
            $rider = $this->findBestAvailableRider($order->items->first()?->seller?->municipality);

            if (! $rider) {
                break; // nobody available anywhere — the rest keep waiting
            }

            $claimed = Order::whereKey($order->id)->whereNull('rider_id')->update(['rider_id' => $rider->id]);

            if ($claimed === 0) {
                continue; // another run assigned it first
            }

            $this->assignRider($order->refresh(), $rider, true);
            $assigned++;
        }

        return $assigned;
    }

    public function activeDeliveryCount(int $riderId): int
    {
        return Order::where('rider_id', $riderId)
            ->whereNotIn('delivery_status', ['delivered'])
            ->count();
    }

    /**
     * Actually assigns a rider to a delivery order — order state, audit log,
     * and buyer SMS. Shared so the web (SellerOrders Livewire) and API
     * (Seller\SellerOrderController) surfaces produce identical side effects;
     * each caller is responsible for its own UI feedback (toast/JSON).
     */
    public function assignRider(Order $order, User $rider, bool $auto = false): void
    {
        // Only stamped on first assignment — a later retryDelivery() after a
        // failed attempt re-enters 'assigned' but shouldn't reset the clock,
        // since the average-delivery-time stat on the rider dashboard is
        // meant to reflect the order's whole lifetime, not just its latest
        // attempt.
        $order->update([
            'rider_id' => $rider->id,
            'delivery_status' => 'assigned',
            'assigned_at' => $order->assigned_at ?? now(),
        ]);

        AuditService::log(
            $auto ? 'order.rider_auto_assigned' : 'order.rider_assigned',
            ($auto ? "Rider {$rider->name} auto-assigned" : "Rider {$rider->name} assigned")
                . " to order {$order->order_number}.",
            $order
        );

        app(OrderNotifier::class)->riderAssigned($order);
    }
}
