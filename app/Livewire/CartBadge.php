<?php

namespace App\Livewire;

use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The nav bar's cart icon + item-count badge, with a hover-triggered,
 * view-only floating preview of what's in the cart (no remove/checkout
 * actions in the preview itself — clicking the icon goes straight to the
 * real cart page for that). Re-renders live — without a full page reload —
 * whenever any component dispatches 'cart-updated' (ProductGrid's
 * quick-add, ProductDetail's addToCart, BuyerCart's updateQty/remove).
 */
class CartBadge extends Component
{
    protected $listeners = ['cart-updated' => '$refresh'];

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
