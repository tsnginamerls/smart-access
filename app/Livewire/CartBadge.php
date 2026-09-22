<?php

namespace App\Livewire;

use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The nav bar's cart icon + item-count badge, split out as its own tiny
 * component (rather than plain Blade in the shared layout) so it can
 * re-render live — without a full page reload — whenever any other
 * component on the page dispatches 'cart-updated' (ProductGrid's quick-add,
 * ProductDetail's addToCart, BuyerCart's updateQty/remove).
 */
class CartBadge extends Component
{
    protected $listeners = ['cart-updated' => '$refresh'];

    public function render()
    {
        $count = Auth::check()
            ? CartItem::where('user_id', Auth::id())->sum('qty')
            : 0;

        return view('livewire.cart-badge', ['count' => $count]);
    }
}
