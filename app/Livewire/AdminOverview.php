<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class AdminOverview extends Component
{
    /**
     * The admin landing page, so it's hit constantly — a short cache keeps
     * the ~9 aggregate queries here from re-running on every single visit
     * while still refreshing often enough to feel live. Same pattern as
     * AdminAnalytics and Product::trending(). Only the plain-array stats go
     * into the cache, never the recentSellers models/collection: the
     * "database" cache store serializes through PHP's serialize()/
     * unserialize(), and caching hydrated Eloquent models there is a known
     * way to hit "incomplete object" errors on read. recentSellers is one
     * cheap query either way, so it just stays fresh on every render.
     */
    public function render()
    {
        $cached = Cache::remember('admin_overview:dashboard', now()->addMinutes(2), function () {
            // 7-day revenue trend for the hero mini-chart — one query, grouped
            // in PHP (same portable-across-Postgres/MySQL approach used by
            // AdminAnalytics, rather than a DB-specific date-format function).
            // The result is a plain array (via ->values()->all()), not
            // Eloquent models, so it's safe to cache — see AdminAnalytics'
            // note on why hydrated models can't go through this cache store.
            $since = now()->subDays(6)->startOfDay();
            $dailyRevenue = Order::where('status', 'completed')
                ->where('completed_at', '>=', $since)
                ->get(['completed_at', 'total'])
                ->groupBy(fn ($order) => $order->completed_at->format('Y-m-d'))
                ->map(fn ($orders) => (float) $orders->sum('total'));

            $revenueTrend = collect(range(6, 0))->map(function ($i) use ($dailyRevenue) {
                $date = now()->subDays($i);
                return [
                    'label'   => $date->format('D'),
                    'revenue' => (float) ($dailyRevenue[$date->format('Y-m-d')] ?? 0),
                ];
            })->values()->all();

            return [
                'stats' => [
                    'total_sellers'    => Seller::count(),
                    'verified_sellers' => Seller::where('lgu_verified', true)->count(),
                    'pending_sellers'  => Seller::where('lgu_verified', false)->whereNull('rejection_reason')->count(),
                    'total_buyers'     => User::where('role', 'buyer')->count(),
                    'total_products'   => Product::where('active', true)->count(),
                    'total_orders'     => Order::count(),
                    'completed_orders' => Order::where('status', 'completed')->count(),
                    'pending_orders'   => Order::where('status', 'pending')->count(),
                    'total_revenue'    => Order::where('status', 'completed')->sum('total'),
                ],
                'revenueTrend' => $revenueTrend,
            ];
        });

        return view('livewire.admin-overview', [
            'stats'        => $cached['stats'],
            'revenueTrend' => collect($cached['revenueTrend']),
            'recentSellers' => Seller::with('user')
                ->where('lgu_verified', false)->whereNull('rejection_reason')->latest()->take(5)->get(),
        ]);
    }
}
