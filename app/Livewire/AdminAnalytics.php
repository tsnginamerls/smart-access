<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class AdminAnalytics extends Component
{
    /**
     * This page used to run 14+ uncached queries on every single render
     * (one count/sum per stat tile, plus a separate whereYear/whereMonth
     * query per month of the revenue chart). None of these numbers need
     * to be real-time to the second, so the stats + monthly revenue are
     * cached for a few minutes — same pattern as Product::trending() —
     * and the monthly breakdown is now one query grouped in PHP instead
     * of six. Only plain arrays/scalars go into the cache, never Eloquent
     * models/collections: the "database" cache store round-trips values
     * through PHP's serialize()/unserialize(), and caching hydrated
     * models there is a known way to hit "incomplete object" errors on
     * read. topProducts stays a single fresh query per render — it was
     * already just one query, not the part that needed caching.
     */
    public function render()
    {
        $cached = Cache::remember('admin_analytics:dashboard', now()->addMinutes(5), function () {
            // Revenue by month for the last 6 months — one query, grouped in PHP
            // (keeps this portable across Postgres/MySQL rather than relying on
            // a DB-specific date-format function).
            $since = now()->subMonths(5)->startOfMonth();
            $monthlyRevenue = Order::where('status', 'completed')
                ->where('completed_at', '>=', $since)
                ->get(['completed_at', 'total'])
                ->groupBy(fn ($order) => $order->completed_at->format('Y-m'))
                ->map(fn ($orders) => (float) $orders->sum('total'));

            $revenueTimeline = collect(range(5, 0))->map(function ($i) use ($monthlyRevenue) {
                $date = now()->subMonths($i);
                return [
                    'label'   => $date->format('M Y'),
                    'revenue' => (float) ($monthlyRevenue[$date->format('Y-m')] ?? 0),
                ];
            })->all();

            return [
                'stats' => [
                    'total_sellers'    => Seller::count(),
                    'pending_sellers'  => Seller::where('lgu_verified', false)->whereNull('rejection_reason')->count(),
                    'verified_sellers' => Seller::where('lgu_verified', true)->count(),
                    'total_buyers'     => User::where('role', 'buyer')->count(),
                    'total_products'   => Product::where('active', true)->count(),
                    'total_orders'     => Order::count(),
                    'completed_orders' => Order::where('status', 'completed')->count(),
                    'total_revenue'    => Order::where('status', 'completed')->sum('total'),
                ],
                'revenueTimeline' => $revenueTimeline,
            ];
        });

        $topProducts = OrderItem::with('product')
            ->selectRaw('product_id, SUM(qty) as total_sold, SUM(subtotal) as revenue')
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        return view('livewire.admin-analytics', [
            'stats'           => $cached['stats'],
            'revenueTimeline' => collect($cached['revenueTimeline']),
            'topProducts'     => $topProducts,
        ]);
    }
}
