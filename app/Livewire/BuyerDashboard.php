<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\Order;
use App\Services\ProductRecommender;
use App\Services\TownFeatured;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class BuyerDashboard extends Component
{
    public function render()
    {
        $user = Auth::user();

        $recentOrders = Order::with(['items.product'])
            ->where('buyer_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        $cartCount = CartItem::withProduct()->where('user_id', $user->id)->count();

        $totalSpent = Order::where('buyer_id', $user->id)
            ->where('status', 'completed')
            ->sum('total');

        $pendingOrders = Order::where('buyer_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'ready'])
            ->count();

        // Based on what this buyer views and buys (panel feedback item 7),
        // topped up with trending/new products — see ProductRecommender.
        $recommended = app(ProductRecommender::class)->forBuyer($user);

        // The best products of each town, shown before the recommendations.
        $featuredByTown = app(TownFeatured::class)->byTown();

        return view('livewire.buyer-dashboard', compact(
            'recentOrders', 'cartCount', 'totalSpent', 'pendingOrders', 'recommended', 'featuredByTown'
        ));
    }
}
