<?php

namespace App\Livewire;

use App\Models\AuthenticitySeal;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\Inventory;
use App\Services\ListingReview;
use Illuminate\Support\Facades\Auth;
use App\Services\AuditService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class AdminProducts extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** '' = all, 'pending' = seal not yet verified, 'verified'. */
    public string $sealFilter = '';

    /** Listing review: '' = all, 'pending', 'rejected', 'flagged' (breaks a listing rule), 'feedback' (hidden by a bad review). */
    #[Url(except: '')]
    public string $listing = '';

    /** Stock: '' = all, 'low' (1–5), 'out' (0). */
    #[Url(except: '')]
    public string $stock = '';

    public ?int $rejectingId = null;
    public string $rejectNote = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedSealFilter(): void { $this->resetPage(); }
    public function updatedListing(): void { $this->resetPage(); }
    public function updatedStock(): void { $this->resetPage(); }

    /** "Review new listings before they go live" on/off. */
    public function toggleListingReview(): void
    {
        $on = ! ListingReview::reviewEnabled();
        SiteSetting::current()->update(['listing_review_enabled' => $on]);

        AuditService::log('settings.listing_review', 'New-listing review turned ' . ($on ? 'on' : 'off'));
        $this->dispatch('toast', message: $on ? 'New listings now wait for your approval.' : 'New listings now go live right away.', type: 'success');
    }

    public function approveListing(int $productId): void
    {
        $product = Product::with('seller.user')->findOrFail($productId);
        ListingReview::approve($product, Auth::user());
        $this->dispatch('toast', message: "\"{$product->name_en}\" approved — buyers can see it now.", type: 'success');
    }

    public function startReject(int $productId): void
    {
        $this->rejectingId = $productId;
        $this->rejectNote = '';
        $this->resetErrorBag('rejectNote');
    }

    public function rejectListing(): void
    {
        $this->validate(['rejectNote' => 'required|string|min:10|max:500'], [
            'rejectNote.required' => 'Tell the seller what to fix.',
            'rejectNote.min' => 'Tell the seller what to fix (at least 10 characters).',
        ]);

        $product = Product::with('seller.user')->findOrFail($this->rejectingId);
        ListingReview::reject($product, trim($this->rejectNote), Auth::user());

        $this->rejectingId = null;
        $this->dispatch('toast', message: "\"{$product->name_en}\" was not approved; the seller was told why.", type: 'warning');
    }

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
        $duplicates = ListingReview::duplicateNames();
        $flaggedIds = $this->listing === 'flagged'
            ? Product::get(['id', 'seller_id', 'name_en', 'description_en', 'description_bisaya', 'price', 'stock', 'thumbnail'])
                ->filter(fn ($p) => ListingReview::qualityIssues($p, $duplicates) !== [])->pluck('id')
            : null;

        $products = Product::with(['seller.user', 'category', 'authenticitySeal'])
            // Same case-insensitive, any-language search as the storefront.
            ->when(trim($this->search) !== '', fn ($q) => $q->search($this->search))
            ->when(in_array($this->listing, ['pending', 'rejected'], true), fn ($q) => $q->where('listing_status', $this->listing))
            ->when($this->listing === 'feedback', fn ($q) => $q->whereNotNull('feedback_hidden_at'))
            ->when($flaggedIds !== null, fn ($q) => $q->whereIn('id', $flaggedIds))
            ->when($this->stock === 'low', fn ($q) => $q->whereBetween('stock', [1, Inventory::LOW_STOCK]))
            ->when($this->stock === 'out', fn ($q) => $q->where('stock', '<=', 0))
            ->when($this->sealFilter === 'verified', fn ($q) => $q->whereHas('authenticitySeal', fn ($s) => $s->whereNotNull('verified_at')))
            ->when($this->sealFilter === 'pending', fn ($q) => $q->whereDoesntHave('authenticitySeal', fn ($s) => $s->whereNotNull('verified_at')))
            ->latest()
            ->paginate(20);

        $pendingSeals = Product::whereDoesntHave('authenticitySeal', fn ($s) => $s->whereNotNull('verified_at'))->count();
        $bulkReady = AuthenticitySeal::whereNull('verified_at')
            ->whereHas('product', fn ($q) => $q->where('active', true)->whereHas('seller', fn ($s) => $s->where('lgu_verified', true)))
            ->count();

        $pendingListings = Product::where('listing_status', 'pending')->count();
        $reviewEnabled = ListingReview::reviewEnabled();

        return view('livewire.admin-products', compact('products', 'pendingSeals', 'bulkReady', 'duplicates', 'pendingListings', 'reviewEnabled'));
    }
}
