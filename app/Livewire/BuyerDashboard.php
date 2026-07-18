<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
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

        $cartCount = CartItem::where('user_id', $user->id)->count();

        $totalSpent = Order::where('buyer_id', $user->id)
            ->where('status', 'completed')
            ->sum('total');

        $pendingOrders = Order::where('buyer_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'ready'])
            ->count();

        $recommended = Product::with(['seller.user', 'images', 'barangay', 'category'])
            ->where('active', true)
            ->inRandomOrder()
            ->take(4)
            ->get();

        return view('livewire.buyer-dashboard', compact(
            'recentOrders', 'cartCount', 'totalSpent', 'pendingOrders', 'recommended'
        ));
    }
}
