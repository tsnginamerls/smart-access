<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SellerDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $seller = $request->user()->seller;

        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        $earnings = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
            ->selectRaw('
                COALESCE(SUM(subtotal), 0) as total,
                COALESCE(SUM(CASE WHEN DATE(created_at) = ? THEN subtotal ELSE 0 END), 0) as today,
                COALESCE(SUM(CASE WHEN DATE(created_at) >= ? THEN subtotal ELSE 0 END), 0) as this_week,
                COALESCE(SUM(CASE WHEN DATE(created_at) >= ? THEN subtotal ELSE 0 END), 0) as this_month
            ', [$today, $weekStart, $monthStart])
            ->first();

        $pendingOrders = OrderItem::with(['order.buyer', 'product'])
            ->where('seller_id', $seller->id)
            ->where('seller_status', 'pending')
            ->latest()
            ->take(10)
            ->get();

        return response()->json([
            'seller'         => $seller->load('user'),
            'earnings'       => $earnings,
            'pending_orders' => $pendingOrders,
            'product_count'  => $seller->products()->where('active', true)->count(),
        ]);
    }

    public function updateCapacity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'capacity_status' => 'required|in:available,limited,unavailable',
        ]);

        $request->user()->seller->update($data);

        return response()->json(['message' => 'Capacity updated.']);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'business_name' => 'nullable|string|max:255',
            'bio'           => 'nullable|string',
            'latitude'      => 'nullable|numeric|between:-90,90',
            'longitude'     => 'nullable|numeric|between:-180,180',
            'address'       => 'nullable|string|max:500',
        ]);

        $request->user()->seller->update($data);

        return response()->json(['message' => 'Profile updated.']);
    }

    public function trends(Request $request): JsonResponse
    {
        $seller = $request->user()->seller;

        $topProducts = OrderItem::with('product')
            ->where('seller_id', $seller->id)
            ->selectRaw('product_id, SUM(qty) as total_sold, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // Grouped in PHP rather than SQL — substr(created_at, 1, 7) works on
        // SQLite (dates stored as text) but PostgreSQL doesn't implicitly
        // cast a timestamp column to text for substr().
        $monthlyRevenue = OrderItem::where('seller_id', $seller->id)
            ->whereHas('order', fn ($q) => $q->where('status', 'completed'))
            ->get(['subtotal', 'created_at'])
            ->groupBy(fn ($item) => $item->created_at->format('Y-m'))
            ->map(fn ($group, $month) => [
                'month'   => $month,
                'revenue' => $group->sum('subtotal'),
                'orders'  => $group->count(),
            ])
            ->sortByDesc('month')
            ->take(6)
            ->sortBy('month')
            ->values();

        $lowStock = Product::where('seller_id', $seller->id)
            ->where('active', true)
            ->where('stock', '<=', 5)
            ->get(['id', 'name_en', 'stock']);

        return response()->json([
            'top_products'    => $topProducts,
            'monthly_revenue' => $monthlyRevenue,
            'low_stock'       => $lowStock,
        ]);
    }
}
