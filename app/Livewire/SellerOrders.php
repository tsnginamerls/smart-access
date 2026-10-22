<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditService;
use App\Services\RiderAssignmentService;
use App\Services\SellerOrderFulfillmentService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class SellerOrders extends Component
{
    use WithPagination;

    // URL-bound so the profile hub's order shortcuts can deep-link (?filter=ready).
    #[Url(except: 'pending')]
    public string $filter = 'pending';

    public ?int   $confirmingOrderId = null;
    public string $otpInput          = '';

    /**
     * All the products a buyer bought from this seller in one checkout share
     * one order_id (see BuyerCart::checkout() — "one order per seller"). The
     * Orders page groups by that shared id, so these two actions confirm /
     * ready-up every line under an order_id at once instead of one product
     * at a time. The actual logic lives in SellerOrderFulfillmentService,
     * shared with SellerDashboard's pending-orders widget so the two
     * surfaces can't drift apart again (see that service's docblock).
     */
    public function confirmOrder(int $orderId): void
    {
        app(SellerOrderFulfillmentService::class)->confirmOrder($orderId, Auth::user()->seller);
    }

    public function markOrderReady(int $orderId): void
    {
        $result = app(SellerOrderFulfillmentService::class)->markOrderReady($orderId, Auth::user()->seller);
        $this->dispatch('toast', message: $result['message'], type: $result['type']);
    }

    public function openOtpConfirm(int $orderId): void
    {
        if (! $this->ownsOrder($orderId)) {
            $this->dispatch('toast', message: __('seller.order_not_found_toast'), type: 'error');
            return;
        }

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

        // confirmingOrderId is a public property, settable directly by the
        // client between renders — re-check ownership here even though
        // openOtpConfirm() already checked it, rather than trusting that
        // this method can only be reached after that one ran.
        if (! $this->confirmingOrderId || ! $this->ownsOrder($this->confirmingOrderId)) {
            $this->addError('otpInput', __('seller.order_not_found_toast'));
            return;
        }

        $order = Order::findOrFail($this->confirmingOrderId);

        if (
            $order->delivery_otp !== $this->otpInput ||
            ($order->delivery_otp_expires_at && $order->delivery_otp_expires_at->isPast())
        ) {
            $this->addError('otpInput', __('seller.otp_incorrect'));
            return;
        }

        $order->update([
            'status'                  => 'completed',
            'completed_at'            => now(),
            'delivery_otp'            => null,
            'delivery_otp_expires_at' => null,
            // Cash is handed over at pickup, so the order is paid now.
            ...($order->payment_method === 'cod' ? ['payment_status' => 'paid'] : []),
        ]);

        AuditService::log('order.completed', "Order {$order->order_number} completed via OTP.", $order);

        $this->closeOtpConfirm();
        $this->dispatch('toast', message: __('seller.order_completed_toast', ['order' => $order->order_number]), type: 'success');
    }

    private function ownsOrder(int $orderId): bool
    {
        return OrderItem::where('order_id', $orderId)
            ->where('seller_id', Auth::user()->seller->id)
            ->exists();
    }

    public function render()
    {
        // A delivery order marked ready while no rider was online waits for
        // one. Assign it here too (not only when a rider goes online or the
        // scheduler ticks), so it can't sit waiting while a rider is free —
        // the page polls while anything waits, so this also updates live.
        $waitingForRider = $this->waitingForRider()->exists();

        if ($waitingForRider && User::where('is_rider', true)->where('rider_status', 'available')->exists()) {
            app(RiderAssignmentService::class)->assignWaitingOrders();
            $waitingForRider = $this->waitingForRider()->exists();
        }

        $riderOnline = $waitingForRider
            && User::where('is_rider', true)->where('rider_status', 'available')->exists();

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

        return view('livewire.seller-orders', compact('groups', 'waitingForRider', 'riderOnline'));
    }

    /** This seller's delivery orders that are ready but have no rider yet. */
    private function waitingForRider()
    {
        return Order::where('fulfillment_method', 'delivery')
            ->where('status', 'ready')
            ->whereNull('rider_id')
            ->whereHas('items', fn ($q) => $q->where('seller_id', Auth::user()->seller->id));
    }
}
