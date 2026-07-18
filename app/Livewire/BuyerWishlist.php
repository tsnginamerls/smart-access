<?php

namespace App\Livewire;

use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class BuyerWishlist extends Component
{
    public function remove(int $productId): void
    {
        Wishlist::where('user_id', Auth::id())->where('product_id', $productId)->delete();
        $this->dispatch('toast', message: 'Removed from wishlist.', type: 'info');
    }

    public function render()
    {
        $items = Wishlist::with(['product.category', 'product.barangay', 'product.images'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('livewire.buyer-wishlist', compact('items'));
    }
}
