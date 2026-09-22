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
        $stats = Cache::remember('admin_overview:dashboard', now()->addMinutes(2), function () {
            return [
                'total_sellers'    => Seller::count(),
                'verified_sellers' => Seller::where('lgu_verified', true)->count(),
                'pending_sellers'  => Seller::where('lgu_verified', false)->count(),
                'total_buyers'     => User::where('role', 'buyer')->count(),
                'total_products'   => Product::where('active', true)->count(),
                'total_orders'     => Order::count(),
                'completed_orders' => Order::where('status', 'completed')->count(),
                'pending_orders'   => Order::where('status', 'pending')->count(),
                'total_revenue'    => Order::where('status', 'completed')->sum('total'),
            ];
        });

        return view('livewire.admin-overview', [
            'stats' => $stats,
            'recentSellers' => Seller::with('user')
                ->where('lgu_verified', false)->latest()->take(5)->get(),
        ]);
    }
}
