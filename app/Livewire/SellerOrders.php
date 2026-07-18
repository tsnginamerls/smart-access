<?php

namespace App\Livewire;

use App\Models\OrderItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SellerOrders extends Component
{
    use WithPagination;

    public string $filter = 'pending';

    public function updateStatus(int $itemId, string $status): void
    {
        OrderItem::where('id', $itemId)
            ->where('seller_id', Auth::user()->seller->id)
            ->update(['seller_status' => $status]);
    }

    public function render()
    {
        $items = OrderItem::with(['order.buyer', 'product'])
            ->where('seller_id', Auth::user()->seller->id)
            ->when($this->filter !== 'all', fn ($q) => $q->where('seller_status', $this->filter))
            ->latest()
            ->paginate(20);

        return view('livewire.seller-orders', compact('items'));
    }
}
