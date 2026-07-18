<?php

namespace App\Livewire;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class SellerTrends extends Component
{
    public function render()
    {
        $seller = Auth::user()->seller;

        // ── Earnings Summary ───────────────────────────────────────────────
        $allTimeRevenue = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['completed', 'ready']))
            ->sum('subtotal');

        $thisMonthRevenue = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['completed', 'ready'])
                ->whereYear('created_at', now()->year)
                ->whereMonth('created_at', now()->month))
            ->sum('subtotal');

        $pendingRevenue = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['pending', 'confirmed']))
            ->sum('subtotal');

        $totalOrders = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled']))
            ->distinct('order_id')->count('order_id');

        $completedOrders = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
            ->distinct('order_id')->count('order_id');

        // ── Top Products ───────────────────────────────────────────────────
        $topProducts = OrderItem::with('product')
            ->where('seller_id', $seller->id)
            ->selectRaw('product_id, SUM(qty) as total_sold, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('revenue')
            ->take(5)
            ->get();

        // ── Monthly Revenue (last 6 months) ────────────────────────────────
        $monthlyRevenue = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', ['completed', 'ready']))
            ->selectRaw("substr(created_at, 1, 7) as month, SUM(subtotal) as revenue, COUNT(*) as orders")
            ->groupBy('month')
            ->orderBy('month')
            ->take(6)
            ->get();

        // ── Low Stock ──────────────────────────────────────────────────────
        $lowStock = Product::where('seller_id', $seller->id)
            ->where('active', true)
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->get(['id', 'name_en', 'stock']);

        $growthScore = $seller->growthScore();

        return view('livewire.seller-trends', compact(
            'topProducts', 'monthlyRevenue', 'lowStock', 'growthScore',
            'allTimeRevenue', 'thisMonthRevenue', 'pendingRevenue',
            'totalOrders', 'completedOrders'
        ));
    }
}
