<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Seller;
use App\Models\User;

/**
 * Shared by both the seller-facing Livewire order flow (SellerOrders) and the
 * JSON API order flow (Seller\SellerOrderController), so "best available
 * rider" means the same thing regardless of which surface marked an order
 * ready.
 */
class RiderAssignmentService
{
    /** A rider's own GPS fix counts as "where they are" for this long. */
    public const FRESH_LOCATION_MINUTES = 30;

    /** Each delivery a rider is already carrying counts like this many extra km. */
    public const BUSY_PENALTY_KM = 3.0;

    /**
     * Picks the available rider closest to the seller, so the pick-up is
     * quick. Distance is measured from the seller's map pin (else their town
     * centre) to the rider's last location shared from the rider dashboard
     * (if from the last 30 minutes, else the centre of the rider's home
     * town). Each in-progress delivery adds BUSY_PENALTY_KM, so an idle
     * rider a little farther away beats one already carrying several orders.
     * Ties break on user id for a stable result. Riders with no known
     * position at all only win when nobody else is available. Null only when
     * no rider is available anywhere — the order then waits and
     * assignWaitingOrders() picks one up as soon as someone comes online.
     */
    public function findBestAvailableRider(?string $sellerMunicipality, ?Seller $seller = null): ?User
    {
        $available = User::where('is_rider', true)->where('rider_status', 'available')->get();

        if ($available->isEmpty()) {
            return null;
        }

        // One grouped query for the whole pool instead of a count() per rider.
        $activeCounts = Order::whereIn('rider_id', $available->pluck('id'))
            ->whereNotIn('delivery_status', ['delivered', 'failed'])
            ->selectRaw('rider_id, COUNT(*) as c')
            ->groupBy('rider_id')
            ->pluck('c', 'rider_id');

        $origin = $this->sellerPoint($seller, $sellerMunicipality ?? $seller?->municipality);

        return $available
            ->sortBy(function (User $rider) use ($origin, $activeCounts) {
                $busy = (int) ($activeCounts[$rider->id] ?? 0) * self::BUSY_PENALTY_KM;
                $point = $this->riderPoint($rider);
                $km = ($origin && $point) ? $this->km($origin, $point) : 10_000; // unknown position: last resort

                return [round($km + $busy, 3), $rider->id];
            })
            ->first();
    }

    /** @return array{0: float, 1: float}|null */
    private function sellerPoint(?Seller $seller, ?string $municipality): ?array
    {
        if ($seller && is_numeric($seller->latitude) && is_numeric($seller->longitude)) {
            return [(float) $seller->latitude, (float) $seller->longitude];
        }

        return $municipality ? config("locations.centers.{$municipality}") : null;
    }

    /** @return array{0: float, 1: float}|null */
    private function riderPoint(User $rider): ?array
    {
        if (is_numeric($rider->latitude) && is_numeric($rider->longitude)
            && $rider->location_updated_at
            && $rider->location_updated_at->gt(now()->subMinutes(self::FRESH_LOCATION_MINUTES))) {
            return [(float) $rider->latitude, (float) $rider->longitude];
        }

        return $rider->municipality ? config("locations.centers.{$rider->municipality}") : null;
    }

    /** Great-circle distance in km (haversine). */
    private function km(array $a, array $b): float
    {
        [$lat1, $lng1] = array_map('deg2rad', $a);
        [$lat2, $lng2] = array_map('deg2rad', $b);
        $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($h)));
    }

    /**
     * The system always picks the rider: delivery orders that became ready
     * while no rider was available wait here and get one automatically as
     * soon as a rider is available — called when a rider switches to
     * "available" (RiderDashboard) and every minute by the scheduler
     * (`deliveries:assign-riders`). Oldest waiting order first; each one
     * goes to findBestAvailableRider(), nearest to its seller.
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
            $seller = $order->items->first()?->seller;
            $rider = $this->findBestAvailableRider($seller?->municipality, $seller);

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
