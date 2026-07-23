<?php

namespace App\Livewire;

use App\Models\ImpactStat;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Component;

class AdminAnalytics extends Component
{
    public function render()
    {
        $topProducts = OrderItem::with('product')
            ->selectRaw('product_id, SUM(qty) as total_sold, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        // Revenue by month for the last 6 months
        $revenueTimeline = collect(range(5, 0))->map(function ($i) {
            $date  = now()->subMonths($i);
            $total = Order::where('status', 'completed')
                ->whereYear('completed_at', $date->year)
                ->whereMonth('completed_at', $date->month)
                ->sum('total');
            return [
                'label'   => $date->format('M Y'),
                'revenue' => (float) $total,
            ];
        });

        return view('livewire.admin-analytics', [
            'stats' => [
                'total_sellers'    => Seller::count(),
                'pending_sellers'  => Seller::where('lgu_verified', false)->count(),
                'verified_sellers' => Seller::where('lgu_verified', true)->count(),
                'total_buyers'     => User::where('role', 'buyer')->count(),
                'total_products'   => Product::where('active', true)->count(),
                'total_orders'     => Order::count(),
                'completed_orders' => Order::where('status', 'completed')->count(),
                'total_revenue'    => Order::where('status', 'completed')->sum('total'),
            ],
            'topProducts'      => $topProducts,
            'monthlyStats'     => ImpactStat::orderBy('year')->orderBy('month')->get(),
            'revenueTimeline'  => $revenueTimeline,
        ]);
    }
}
