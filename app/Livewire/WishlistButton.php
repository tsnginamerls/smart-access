<?php

namespace App\Livewire;

use App\Models\Wishlist;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class WishlistButton extends Component
{
    public int $productId;
    public bool $wishlisted = false;

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        if (Auth::check()) {
            $this->wishlisted = Wishlist::where('user_id', Auth::id())
                ->where('product_id', $productId)
                ->exists();
        }
    }

    public function toggle(): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));
            return;
        }

        if ($this->wishlisted) {
            Wishlist::where('user_id', Auth::id())->where('product_id', $this->productId)->delete();
            $this->wishlisted = false;
            $this->dispatch('toast', message: 'Removed from wishlist.', type: 'info');
        } else {
            Wishlist::firstOrCreate(['user_id' => Auth::id(), 'product_id' => $this->productId]);
            $this->wishlisted = true;
            $this->dispatch('toast', message: 'Saved to wishlist!', type: 'success');
        }
    }

    public function render()
    {
        return view('livewire.wishlist-button');
    }
}
