<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;

class AdminProducts extends Component
{
    use WithPagination;

    public string $search = '';

    public function toggleFeatured(int $productId): void
    {
        $product = Product::findOrFail($productId);
        $product->update(['featured' => ! $product->featured]);
    }

    public function render()
    {
        $products = Product::with(['seller.user', 'category', 'barangay', 'authenticitySeal'])
            ->when($this->search, fn ($q) => $q->where('name_en', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(20);

        return view('livewire.admin-products', compact('products'));
    }
}
