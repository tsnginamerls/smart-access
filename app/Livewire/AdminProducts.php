<?php

namespace App\Livewire;

use App\Models\AuthenticitySeal;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditService;
use Livewire\Component;
use Livewire\WithPagination;

class AdminProducts extends Component
{
    use WithPagination;

    public string $search = '';

    /** '' = all, 'pending' = seal not yet verified, 'verified'. */
    public string $sealFilter = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedSealFilter(): void { $this->resetPage(); }

    /**
     * The Authenticity Seal shown when a buyer scans a product's QR code
     * (/verify/{qr}) reads "Verified" only once an admin verifies it here —
     * before this the website had no way to do it (only the mobile API).
     * Clicking again revokes it.
     */
    public function toggleSeal(int $productId): void
    {
        $product = Product::with('authenticitySeal')->findOrFail($productId);
        $seal = $product->authenticitySeal ?? AuthenticitySeal::issueFor($product);

        if ($seal->isVerified()) {
            $seal->update(['verified_by' => null, 'verified_at' => null]);
            AuditService::log('product.seal_revoked', "Revoked the authenticity seal of: {$product->name_en}", $product);
            $this->dispatch('toast', message: "Seal revoked for \"{$product->name_en}\".", type: 'warning');

            return;
        }

        $seal->update(['verified_by' => Auth::id(), 'verified_at' => now()]);
        AuditService::log('product.seal_verified', "Verified the authenticity seal of: {$product->name_en}", $product);
        $this->dispatch('toast', message: "Seal verified for \"{$product->name_en}\" — scanning its QR now shows Authenticity Verified.", type: 'success');
    }

    /**
     * Verifies every pending seal whose seller is already LGU-verified — the
     * seller's documents were checked when they were approved, so this saves
     * the admin clicking through each of their products one by one.
     */
    public function verifyAllFromVerifiedSellers(): void
    {
        $count = AuthenticitySeal::whereNull('verified_at')
            ->whereHas('product', fn ($q) => $q->where('active', true)->whereHas('seller', fn ($s) => $s->where('lgu_verified', true)))
            ->update(['verified_by' => Auth::id(), 'verified_at' => now()]);

        AuditService::log('product.seals_bulk_verified', "Verified {$count} authenticity seal(s) of LGU-verified sellers' products");
        $this->dispatch('toast', message: $count ? "Verified {$count} seal(s)." : 'No pending seals from LGU-verified sellers.', type: $count ? 'success' : 'info');
    }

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
            // Same case-insensitive, any-language search as the storefront.
            ->when(trim($this->search) !== '', fn ($q) => $q->search($this->search))
            ->when($this->sealFilter === 'verified', fn ($q) => $q->whereHas('authenticitySeal', fn ($s) => $s->whereNotNull('verified_at')))
            ->when($this->sealFilter === 'pending', fn ($q) => $q->whereDoesntHave('authenticitySeal', fn ($s) => $s->whereNotNull('verified_at')))
            ->latest()
            ->paginate(20);

        $pendingSeals = Product::whereDoesntHave('authenticitySeal', fn ($s) => $s->whereNotNull('verified_at'))->count();
        $bulkReady = AuthenticitySeal::whereNull('verified_at')
            ->whereHas('product', fn ($q) => $q->where('active', true)->whereHas('seller', fn ($s) => $s->where('lgu_verified', true)))
            ->count();

        return view('livewire.admin-products', compact('products', 'pendingSeals', 'bulkReady'));
    }
}
