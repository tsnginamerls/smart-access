<?php

namespace App\Livewire;

use App\Models\ImpactStat;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\User;
use Livewire\Component;

class AdminOverview extends Component
{
    public function render()
    {
        return view('livewire.admin-overview', [
            'stats' => [
                'total_sellers'    => Seller::count(),
                'verified_sellers' => Seller::where('lgu_verified', true)->count(),
                'pending_sellers'  => Seller::where('lgu_verified', false)->count(),
                'total_buyers'     => User::where('role', 'buyer')->count(),
                'total_products'   => Product::where('active', true)->count(),
                'total_orders'     => Order::count(),
                'completed_orders' => Order::where('status', 'completed')->count(),
                'pending_orders'   => Order::where('status', 'pending')->count(),
                'total_revenue'    => Order::where('status', 'completed')->sum('total'),
            ],
            'impact' => ImpactStat::totals(),
            'recentSellers' => Seller::with('user.barangay')
                ->where('lgu_verified', false)->latest()->take(5)->get(),
        ]);
    }
}
