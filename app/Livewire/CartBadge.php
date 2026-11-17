<?php

namespace App\Livewire;

use App\Models\CartItem;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Two renderings of the same cart data, picked via the $floating prop:
 *  - floating=false (default): the plain icon + count badge in the nav bar,
 *    linking straight to the real cart page.
 *  - floating=true: a standalone round floating button (bottom-right,
 *    stacked above the FAQ Help widget) whose panel opens in the same
 *    style/position as that widget — a view-only preview (no remove/
 *    checkout actions inside it; the single "View Cart & Checkout" button
 *    is the one explicit path to actually check out).
 * Both re-render live — without a full page reload — whenever any
 * component dispatches 'cart-updated' (ProductGrid's quick-add,
 * ProductDetail's addToCart, BuyerCart's updateQty/remove).
 */
class CartBadge extends Component
{
    public bool $floating = false;

    protected $listeners = ['cart-updated' => '$refresh'];

    public function render()
    {
        $items = collect();
        $count = 0;
        $total = 0.0;

        if (Auth::check()) {
            // Both badges (nav icon + floating button) render in the same
            // request — load the cart once and share it via the request.
            $key = 'cart-badge.items.' . Auth::id();
            $items = request()->attributes->get($key) ?? CartItem::with(['product', 'variant'])
                ->withProduct()
                ->where('user_id', Auth::id())
                ->latest()
                ->get();
            request()->attributes->set($key, $items);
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
