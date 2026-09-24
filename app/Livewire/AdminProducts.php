<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\AuditService;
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

        AuditService::log(
            $product->featured ? 'product.featured' : 'product.unfeatured',
            ($product->featured ? 'Featured' : 'Unfeatured') . " product: {$product->name_en}",
            $product
        );
    }

    /**
     * Soft-deletes the listing (Product uses SoftDeletes, so this doesn't
     * touch existing order history that references it) and records who did
     * it and whose listing it was — this is an admin acting on another
     * seller's data, the same accountability bar as seller approve/reject.
     */
    public function delete(int $productId): void
    {
        $product = Product::with('seller.user')->findOrFail($productId);
        $name = $product->name_en;
        $sellerName = $product->seller?->user?->name ?? 'unknown seller';

        $product->delete();

        AuditService::log(
            'product.deleted',
            "Admin removed product listing: {$name} (seller: {$sellerName})",
            $product,
            ['product_id' => $productId, 'product_name' => $name, 'seller_name' => $sellerName]
        );

        $this->dispatch('toast', message: "\"{$name}\" has been removed.", type: 'warning');
    }

    public function render()
    {
        $products = Product::with(['seller.user', 'category', 'authenticitySeal'])
            ->when($this->search, fn ($q) => $q->where('name_en', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(20);

        return view('livewire.admin-products', compact('products'));
    }
}
