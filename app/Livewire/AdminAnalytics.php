<?php

namespace App\Livewire;

use App\Models\ImpactStat;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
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

        return view('livewire.admin-analytics', [
            'stats' => [
                'total_sellers'    => Seller::count(),
                'verified_sellers' => Seller::where('lgu_verified', true)->count(),
                'total_buyers'     => User::where('role', 'buyer')->count(),
                'total_products'   => Product::where('active', true)->count(),
                'total_orders'     => Order::count(),
                'completed_orders' => Order::where('status', 'completed')->count(),
                'total_revenue'    => Order::where('status', 'completed')->sum('total'),
            ],
            'topProducts'   => $topProducts,
            'monthlyStats'  => ImpactStat::orderBy('year')->orderBy('month')->get(),
        ]);
    }
}
