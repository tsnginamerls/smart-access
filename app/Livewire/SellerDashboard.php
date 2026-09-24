<?php

namespace App\Livewire;

use App\Models\OrderItem;
use App\Services\SellerOrderFulfillmentService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SellerDashboard extends Component
{
    public string $capacityStatus = 'available';

    public function mount(): void
    {
        $this->capacityStatus = Auth::user()->seller->capacity_status;
    }

    public function updateCapacity(): void
    {
        Auth::user()->seller->update(['capacity_status' => $this->capacityStatus]);
        $this->dispatch('toast', message: 'Capacity status updated!', type: 'success');
    }

    /**
     * This widget lists individual order items, but every action here acts
     * on the item's WHOLE order (SellerOrderFulfillmentService — shared with
     * the full Orders page at /seller/orders, see that service's docblock
     * for why: a multi-product checkout from this seller shares one
     * order_id, and confirming/readying only one line here used to leave
     * its sibling lines behind at 'pending', and skipped OTP generation and
     * rider auto-assignment entirely).
     */
    public function confirmOrder(int $itemId): void
    {
        $item = OrderItem::where('id', $itemId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail();

        app(SellerOrderFulfillmentService::class)->confirmOrder($item->order_id, Auth::user()->seller);
        $this->dispatch('toast', message: 'Order confirmed.', type: 'success');
    }

    public function markReady(int $itemId): void
    {
        $item = OrderItem::where('id', $itemId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail();

        $result = app(SellerOrderFulfillmentService::class)->markOrderReady($item->order_id, Auth::user()->seller);
        $this->dispatch('toast', message: $result['message'], type: $result['type']);
    }

    public function render()
    {
        $seller = Auth::user()->seller;

        $today      = now()->toDateString();
        $weekStart  = now()->startOfWeek()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $earnings = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
            ->selectRaw("
                COALESCE(SUM(subtotal), 0) as total,
                COALESCE(SUM(CASE WHEN DATE(created_at) = ? THEN subtotal ELSE 0 END), 0) as today,
                COALESCE(SUM(CASE WHEN DATE(created_at) >= ? THEN subtotal ELSE 0 END), 0) as this_week,
                COALESCE(SUM(CASE WHEN DATE(created_at) >= ? THEN subtotal ELSE 0 END), 0) as this_month
            ", [$today, $weekStart, $monthStart])
            ->first();

        // whereHas('order') excludes items whose parent order no longer exists
        // (e.g. soft-deleted) — without it, $item->order is null and the view's
        // $item->order->order_number / ->buyer->name crash the whole page.
        $pendingItems = OrderItem::with(['order.buyer', 'product'])
            ->where('seller_id', $seller->id)
            ->where('seller_status', 'pending')
            ->whereHas('order')
            ->latest()
            ->take(15)
            ->get();

        // Product health stats
        $products = \App\Models\Product::where('seller_id', $seller->id)->withTrashed(false)->get();
        $productStats = [
            'total'     => $products->count(),
            'active'    => $products->where('active', true)->count(),
            'hidden'    => $products->where('active', false)->count(),
            'low_stock' => $products->where('active', true)->where('stock', '>', 0)->where('stock', '<=', 5)->count(),
            'sold_out'  => $products->where('active', true)->where('stock', 0)->count(),
        ];

        // Orders in progress (confirmed or ready but not completed)
        $inProgressCount = OrderItem::where('seller_id', $seller->id)
            ->whereIn('seller_status', ['confirmed', 'ready'])
            ->count();

        return view('livewire.seller-dashboard', compact(
            'seller', 'earnings', 'pendingItems', 'productStats', 'inProgressCount'
        ));
    }
}
