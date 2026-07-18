<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class BuyerOrders extends Component
{
    use WithPagination;

    public function render()
    {
        $orders = Order::with(['items.product', 'pickupPoint'])
            ->where('buyer_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('livewire.buyer-orders', compact('orders'));
    }
}
