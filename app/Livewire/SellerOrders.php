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
        $item = OrderItem::where('id', $itemId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail();

        $item->update(['seller_status' => $status]);
        $this->propagateOrderStatus($item->order_id);
    }

    private function propagateOrderStatus(int $orderId): void
    {
        $order = \App\Models\Order::find($orderId);
        if (! $order || $order->status === 'completed' || $order->status === 'cancelled') {
            return;
        }

        $statuses = OrderItem::where('order_id', $orderId)->pluck('seller_status');

        if ($statuses->every(fn ($s) => $s === 'ready')) {
            $order->update(['status' => 'ready']);
        } elseif ($statuses->every(fn ($s) => in_array($s, ['confirmed', 'ready']))) {
            $order->update(['status' => 'confirmed']);
        }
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
