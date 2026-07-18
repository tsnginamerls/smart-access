<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImpactStat;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAnalyticsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $period = $request->input('period', 'month');

        $revenueQuery = Order::where('status', 'completed');
        $topProducts = OrderItem::with('product')
            ->selectRaw('product_id, SUM(qty) as total_sold, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        return response()->json([
            'overview' => [
                'total_sellers'         => Seller::count(),
                'verified_sellers'      => Seller::where('lgu_verified', true)->count(),
                'total_buyers'          => User::where('role', 'buyer')->count(),
                'total_products'        => Product::where('active', true)->count(),
                'total_orders'          => Order::count(),
                'completed_orders'      => Order::where('status', 'completed')->count(),
                'total_revenue'         => number_format(Order::where('status', 'completed')->sum('total'), 2),
            ],
            'top_products'   => $topProducts,
            'impact'         => ImpactStat::totals(),
            'monthly_stats'  => ImpactStat::orderBy('year')->orderBy('month')->get(),
        ]);
    }
}
