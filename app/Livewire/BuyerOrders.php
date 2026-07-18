<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class BuyerOrders extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function updatingFilter(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Order::with(['items.product', 'pickupPoint'])
            ->where('buyer_id', Auth::id());

        if ($this->filter !== 'all') {
            $query->where('status', $this->filter);
        }

        $orders = $query->latest()->paginate(10);

        $counts = [
            'all'       => Order::where('buyer_id', Auth::id())->count(),
            'pending'   => Order::where('buyer_id', Auth::id())->where('status', 'pending')->count(),
            'confirmed' => Order::where('buyer_id', Auth::id())->where('status', 'confirmed')->count(),
            'ready'     => Order::where('buyer_id', Auth::id())->where('status', 'ready')->count(),
            'completed' => Order::where('buyer_id', Auth::id())->where('status', 'completed')->count(),
            'cancelled' => Order::where('buyer_id', Auth::id())->where('status', 'cancelled')->count(),
        ];

        return view('livewire.buyer-orders', compact('orders', 'counts'));
    }
}
