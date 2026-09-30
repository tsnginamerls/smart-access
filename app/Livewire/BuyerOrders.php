<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BuyerOrders extends Component
{
    use WithPagination;

    // URL-bound so the My Profile page's status shortcuts can deep-link
    // straight to a filtered list (e.g. /orders?filter=ready).
    #[Url(except: 'all')]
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

        // One grouped query instead of six separate counts.
        $statusCounts = Order::where('buyer_id', Auth::id())
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $counts = [
            'all'       => $statusCounts->sum(),
            'pending'   => $statusCounts['pending'] ?? 0,
            'confirmed' => $statusCounts['confirmed'] ?? 0,
            'ready'     => $statusCounts['ready'] ?? 0,
            'completed' => $statusCounts['completed'] ?? 0,
            'cancelled' => $statusCounts['cancelled'] ?? 0,
        ];

        return view('livewire.buyer-orders', compact('orders', 'counts'));
    }
}
