<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SmsService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SellerOrders extends Component
{
    use WithPagination;

    public string $filter = 'pending';

    public ?int   $confirmingOrderId = null;
    public string $otpInput          = '';

    /**
     * All the products a buyer bought from this seller in one checkout share
     * one order_id (see BuyerCart::checkout() — "one order per seller"). The
     * Orders page groups by that shared id, so these two actions confirm /
     * ready-up every line under an order_id at once instead of one product
     * at a time.
     */
    public function confirmOrder(int $orderId): void
    {
        $sellerId = Auth::user()->seller->id;

        $updated = OrderItem::where('order_id', $orderId)
            ->where('seller_id', $sellerId)
            ->where('seller_status', 'pending')
            ->update(['seller_status' => 'confirmed']);

        if ($updated > 0) {
            $this->propagateOrderStatus($orderId);
        }
    }

    public function markOrderReady(int $orderId): void
    {
        $sellerId = Auth::user()->seller->id;

        $itemsQuery = OrderItem::where('order_id', $orderId)->where('seller_id', $sellerId);
        if (! $itemsQuery->exists()) {
            $this->dispatch('toast', message: 'That order no longer exists.', type: 'error');
            return;
        }

        $itemsQuery->where('seller_status', '!=', 'ready')->update(['seller_status' => 'ready']);
        $this->propagateOrderStatus($orderId);

        $order = Order::with('buyer')->find($orderId);
        if (! $order) {
            $this->dispatch('toast', message: 'That order no longer exists.', type: 'error');
            return;
        }
        $order->refresh();

        // Delivery-simulation orders skip the pickup OTP entirely — the
        // system auto-assigns the best available rider instead (see
        // findBestAvailableRider() below); a seller only has to pick
        // manually when literally no rider is available right now.
        if ($order->status === 'ready' && $order->isDelivery()) {
            $bestRider = $this->findBestAvailableRider();

            if ($bestRider) {
                $this->doAssignRider($order, $bestRider, auto: true);
                return;
            }

            $this->dispatch('toast', message: 'Order marked ready — no riders are available right now; assign one manually.', type: 'success');
            return;
        }

        if ($order->status === 'ready' && ! $order->delivery_otp) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $order->update([
                'delivery_otp'            => $otp,
                'delivery_otp_expires_at' => now()->addHours(24),
            ]);

            $buyer = $order->buyer;
            if ($buyer?->phone) {
                $msg = "Smart Market: Your order {$order->order_number} is READY for pickup. "
                     . "Your pickup OTP is: {$otp}. Show this to the seller to confirm delivery. "
                     . "Valid for 24 hours.";
                app(SmsService::class)->send($buyer->phone, $msg);
            }

            AuditService::log(
                'order.ready',
                "Order {$order->order_number} marked ready; delivery OTP sent to buyer.",
                $order
            );

            $this->dispatch('toast', message: "Order ready — OTP sent to buyer's phone.", type: 'success');
            return;
        }

        $this->dispatch('toast', message: "Order marked ready.", type: 'success');
    }

    /**
     * Assign a rider to a delivery-simulation order (panel feedback items
     * 10-11). Only relevant when fulfillment_method === 'delivery' — the
     * pickup+OTP flow above is completely separate and untouched.
     */
    public function assignRider(int $orderId, int $riderId): void
    {
        $order = OrderItem::where('order_id', $orderId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail()
            ->order;

        if (! $order || ! $order->isDelivery()) {
            $this->dispatch('toast', message: 'This order is not a delivery order.', type: 'error');
            return;
        }

        $rider = User::find($riderId);
        if (! $rider || ! $rider->isRider()) {
            $this->dispatch('toast', message: 'That account is not an active rider.', type: 'error');
            return;
        }

        $this->doAssignRider($order, $rider);
    }

    private function doAssignRider(Order $order, User $rider, bool $auto = false): void
    {
        $order->update(['rider_id' => $rider->id, 'delivery_status' => 'assigned']);

        AuditService::log(
            $auto ? 'order.rider_auto_assigned' : 'order.rider_assigned',
            ($auto ? "Rider {$rider->name} auto-assigned" : "Rider {$rider->name} assigned")
                . " to order {$order->order_number}.",
            $order
        );

        $buyer = $order->buyer;
        if ($buyer?->phone) {
            app(SmsService::class)->send(
                $buyer->phone,
                "Your Smart Market order #{$order->order_number} is ready and has been assigned to a rider for delivery."
            );
        }

        $this->dispatch(
            'toast',
            message: $auto
                ? "Order marked ready — {$rider->name} was assigned automatically."
                : "Rider assigned to order #{$order->order_number}.",
            type: 'success'
        );
    }

    /**
     * Picks the best available rider for the seller's next delivery order —
     * no GPS/real distance involved, just the same municipality field every
     * seller and rider already has. Prefers riders in the seller's own
     * municipality; if none are available there (or the seller hasn't set
     * one), widens to any available rider system-wide. Among whichever pool
     * applies, the rider currently juggling the fewest other in-progress
     * deliveries wins, so the system doesn't keep stacking work on one
     * rider while others sit idle; ties break on user id for a stable,
     * predictable result. Returns null only when there is truly no
     * available rider anywhere — that's the one case a seller still has to
     * assign manually.
     */
    private function findBestAvailableRider(): ?User
    {
        $available = User::where('is_rider', true)->where('rider_status', 'available')->get();

        if ($available->isEmpty()) {
            return null;
        }

        $sellerMunicipality = Auth::user()->seller->municipality;
        $candidates = $sellerMunicipality
            ? $available->where('municipality', $sellerMunicipality)
            : collect();

        if ($candidates->isEmpty()) {
            $candidates = $available;
        }

        return $candidates
            ->sortBy(fn (User $rider) => $this->activeDeliveryCount($rider->id) * 1_000_000 + $rider->id)
            ->first();
    }

    private function activeDeliveryCount(int $riderId): int
    {
        return Order::where('rider_id', $riderId)
            ->whereNotIn('delivery_status', ['delivered'])
            ->count();
    }

    public function openOtpConfirm(int $orderId): void
    {
        $this->confirmingOrderId = $orderId;
        $this->otpInput          = '';
        $this->resetErrorBag();
    }

    public function closeOtpConfirm(): void
    {
        $this->confirmingOrderId = null;
        $this->otpInput          = '';
    }

    public function confirmDelivery(): void
    {
        $this->validate(['otpInput' => 'required|string|size:6']);

        $order = Order::findOrFail($this->confirmingOrderId);

        if (
            $order->delivery_otp !== $this->otpInput ||
            ($order->delivery_otp_expires_at && $order->delivery_otp_expires_at->isPast())
        ) {
            $this->addError('otpInput', 'Incorrect or expired OTP. Ask the buyer to check their SMS.');
            return;
        }

        $order->update([
            'status'                  => 'completed',
            'completed_at'            => now(),
            'delivery_otp'            => null,
            'delivery_otp_expires_at' => null,
        ]);

        AuditService::log('order.completed', "Order {$order->order_number} completed via OTP.", $order);

        $this->closeOtpConfirm();
        $this->dispatch('toast', message: "Order {$order->order_number} completed!", type: 'success');
    }

    private function propagateOrderStatus(int $orderId): void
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
    }

    public function render()
    {
        // whereHas('order') excludes items whose parent order no longer exists
        // (e.g. soft-deleted) — the view accesses $group->order->... directly
        // and would crash on a null relation otherwise.
        $allItems = OrderItem::with(['order.buyer', 'product'])
            ->where('seller_id', Auth::user()->seller->id)
            ->whereHas('order')
            ->latest()
            ->get();

        // Every product a buyer bought from this seller in one checkout
        // shares one order_id (BuyerCart::checkout() creates one order per
        // seller). Group by that so multi-product checkouts show as a
        // single row with one status and one set of actions, instead of one
        // row per product line.
        $groups = $allItems->groupBy('order_id')->map(function ($groupItems) {
            $statuses = $groupItems->pluck('seller_status')->unique();

            // Normally every line in a group shares one status, since the
            // group actions below (confirmOrder/markOrderReady) update them
            // together. A mix can only happen on orders created before this
            // grouping existed — fall back to the least-advanced status so
            // nothing gets hidden from the seller.
            $effectiveStatus = match (true) {
                $statuses->count() === 1 => $statuses->first(),
                $statuses->contains('pending') => 'pending',
                $statuses->contains('confirmed') => 'confirmed',
                default => 'ready',
            };

            return (object) [
                'order_id'      => $groupItems->first()->order_id,
                'order'         => $groupItems->first()->order,
                'items'         => $groupItems->values(),
                'seller_status' => $effectiveStatus,
                'subtotal'      => $groupItems->sum('subtotal'),
            ];
        })->values();

        $filtered = $this->filter !== 'all'
            ? $groups->where('seller_status', $this->filter)->values()
            : $groups;

        $perPage = 20;
        $page    = $this->getPage();
        $groups  = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        // For the "assign a rider" dropdown on ready delivery orders.
        // Auto-suggest: riders whose municipality matches the seller's own
        // and who are marked available surface first — but every rider
        // stays in the list, since a seller can always override manually.
        $sellerMunicipality = Auth::user()->seller->municipality;
        $riders = User::where('is_rider', true)
            ->orderByRaw('CASE WHEN municipality = ? AND rider_status = ? THEN 0 ELSE 1 END', [$sellerMunicipality, 'available'])
            ->orderBy('name')
            ->get();

        return view('livewire.seller-orders', compact('groups', 'riders'));
    }
}
