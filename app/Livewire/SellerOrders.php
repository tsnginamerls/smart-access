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
            $this->dispatch('toast', message: __('seller.not_delivery_order_toast'), type: 'error');
            return;
        }

        $rider = User::find($riderId);
        if (! $rider || ! $rider->isRider()) {
            $this->dispatch('toast', message: __('seller.not_active_rider_toast'), type: 'error');
            return;
        }

        $this->doAssignRider($order, $rider);
    }

    private function doAssignRider(Order $order, User $rider, bool $auto = false): void
    {
        app(RiderAssignmentService::class)->assignRider($order, $rider, $auto);

        $this->dispatch(
            'toast',
            message: $auto
                ? __('seller.order_marked_ready_auto_rider_toast', ['rider' => $rider->name])
                : __('seller.rider_assigned_toast', ['order' => $order->order_number]),
            type: 'success'
        );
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
