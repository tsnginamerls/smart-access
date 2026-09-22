<?php

namespace App\Livewire;

use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The nav bar's cart icon + item-count badge, plus a hover/click mini-cart
 * dropdown previewing what's actually in it. Re-renders live — without a
 * full page reload — whenever any component dispatches 'cart-updated'
 * (ProductGrid's quick-add, ProductDetail's addToCart, BuyerCart's
 * updateQty/remove, and this component's own removeItem below).
 */
class CartBadge extends Component
{
    protected $listeners = ['cart-updated' => '$refresh'];

    public function removeItem(int $itemId): void
    {
        CartItem::where('id', $itemId)->where('user_id', Auth::id())->delete();
        $this->dispatch('cart-updated');
    }

    public function render()
    {
        $items = collect();
        $count = 0;
        $total = 0.0;

        if (Auth::check()) {
            $items = CartItem::with(['product', 'variant'])
                ->where('user_id', Auth::id())
                ->latest()
                ->get();
            $count = $items->sum('qty');
            $total = $items->sum(fn ($item) => $item->effectivePrice() * $item->qty);
        }

        return view('livewire.cart-badge', [
            'items' => $items,
            'count' => $count,
            'total' => $total,
        ]);
    }
}
