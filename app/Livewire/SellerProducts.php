<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SellerProducts extends Component
{
    use WithPagination;

    public function toggleActive(int $productId): void
    {
        $product = Product::where('id', $productId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail();
        $product->update(['active' => ! $product->active]);
    }

    public function delete(int $productId): void
    {
        Product::where('id', $productId)
            ->where('seller_id', Auth::user()->seller->id)
            ->firstOrFail()
            ->delete();
    }

    public function render()
    {
        $products = Product::with(['category', 'images'])
            ->where('seller_id', Auth::user()->seller->id)
            ->latest()
            ->paginate(15);

        return view('livewire.seller-products', compact('products'));
    }
}
