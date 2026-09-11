<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class BuyerOrderDetail extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        abort_if($order->buyer_id !== Auth::id(), 403);
        $this->order = $order->load(['items.product.seller.user', 'pickupPoint', 'buyer', 'rider']);
    }

    public function refresh(): void
    {
        $this->order = $this->order->fresh(['items.product.seller.user', 'pickupPoint', 'buyer', 'rider']);
    }

    public function render()
    {
        return view('livewire.buyer-order-detail');
    }
}
