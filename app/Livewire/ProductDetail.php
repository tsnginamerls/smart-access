<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\HarvestAlert;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductView;
use App\Services\ProductRecommender;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;
    public int $qty = 1;
    public bool $alertSet = false;
    public ?int $selectedVariantId = null;

    public function mount(?Product $product = null): void
    {
        $this->product = Product::with([
            'seller.user', 'category', 'images',
            'authenticitySeal.verifier', 'harvestCalendar', 'variants',
        ])->findOrFail($product?->id ?? request()->route('product'));

        // A listing waiting for review, rejected, or from a suspended /
        // restricted seller is hidden from buyers (Product::scopeListed()).
        abort_unless($this->product->isViewableBy(Auth::user()), 404);

        if (Auth::check()) {
            $this->alertSet = HarvestAlert::where('product_id', $this->product->id)
                ->where('user_id', Auth::id())
                ->exists();
        }

        // Pre-select the first active variant if variants exist
        if ($this->product->variants->isNotEmpty()) {
            $this->selectedVariantId = $this->product->variants->first()->id;
        }

        // Start at the seller's stated minimum order, not always 1.
        $this->qty = max(1, $this->product->min_order ?? 1);

        // Recently Viewed / Trending (panel feedback items 7 & 9)
        ProductView::record($this->product->id, Auth::id(), session()->getId());
    }

    public function selectVariant(int $variantId): void
    {
        $this->selectedVariantId = $variantId;
    }

    public function incrementQty(): void
    {
        if ($this->displayStock() > 0) {
            $this->qty = min($this->qty + 1, $this->displayStock());
        }
    }

    public function decrementQty(): void
    {
        $min = $this->product->min_order ?? 1;
        $this->qty = max($min, $this->qty - 1);
    }

    public function selectedVariant(): ?ProductVariant
    {
        if (! $this->selectedVariantId) {
            return null;
        }
        return $this->product->variants->firstWhere('id', $this->selectedVariantId);
    }

    public function displayPrice(): string
    {
        $price = $this->selectedVariant()?->price ?? $this->product->price;
        return number_format($price, 2);
    }

    public function displayStock(): int
    {
        return $this->selectedVariant()?->stock ?? $this->product->stock;
    }

    public function isAvailable(): bool
    {
        if (! $this->product->isListed()) {
            return false;
        }
        if ($this->product->variants->isNotEmpty()) {
            return ($this->selectedVariant()?->stock ?? 0) > 0;
        }
        return $this->product->isInStock();
    }

    public function addToCart(): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));
            return;
        }

        if (! $this->product->isListed()) {
            $this->dispatch('toast', message: __('account.product_unavailable', ['product' => $this->product->localized_name]), type: 'error');
            return;
        }

        // Only buyer accounts shop — admins, sellers and riders use a
        // separate buyer account (User::canShop()).
        if (! Auth::user()->canShop()) {
            $this->dispatch('toast', message: Auth::user()->cannotShopMessage(), type: 'error');
            return;
        }

        if ($this->product->variants->isNotEmpty() && ! $this->selectedVariantId) {
            $this->dispatch('toast', message: __('product.toast_select_variant'), type: 'error');
            return;
        }

        $minOrder = $this->product->min_order ?? 1;
        if ($this->qty < $minOrder) {
            $this->dispatch('toast', message: __('product.toast_min_order', ['min' => $minOrder]), type: 'error');
            return;
        }

        $query = CartItem::where('user_id', Auth::id())->where('product_id', $this->product->id);
        if ($this->selectedVariantId) {
            $query->where('variant_id', $this->selectedVariantId);
        } else {
            $query->whereNull('variant_id');
        }
        $existing = $query->first();

        // Cap against the TOTAL the cart would hold (whatever's already in
        // there plus this add), not just this add in isolation — otherwise
        // adding 2 more of something you already have 2 of, with only 3 in
        // stock, would silently succeed and only get caught much later at
        // checkout (BuyerCart::checkout()'s stock lock).
        $stock = $this->displayStock();
        $alreadyInCart = $existing?->qty ?? 0;
        if ($alreadyInCart + $this->qty > $stock) {
            $room = max(0, $stock - $alreadyInCart);
            $this->dispatch('toast', message: $room > 0
                ? __('product.toast_only_more', ['room' => $room, 'in_cart' => $alreadyInCart])
                : __('product.toast_all_in_cart', ['stock' => $stock]), type: 'error');
            return;
        }

        if ($existing) {
            $existing->increment('qty', $this->qty);
        } else {
            CartItem::create([
                'user_id'    => Auth::id(),
                'product_id' => $this->product->id,
                'variant_id' => $this->selectedVariantId ?: null,
                'qty'        => $this->qty,
            ]);
        }

        $this->dispatch('toast', message: __('product.toast_added'), type: 'success');
        $this->dispatch('cart-updated');
    }

    /**
     * Skip the saved cart entirely — stash just this product/variant/qty in
     * the session and send the buyer straight to checkout. Nothing is
     * written to cart_items, so the buyer's actual cart is untouched.
     */
    public function buyNow(): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));
            return;
        }

        if (! $this->product->isListed()) {
            $this->dispatch('toast', message: __('account.product_unavailable', ['product' => $this->product->localized_name]), type: 'error');
            return;
        }

        // Only buyer accounts shop — admins, sellers and riders use a
        // separate buyer account (User::canShop()).
        if (! Auth::user()->canShop()) {
            $this->dispatch('toast', message: Auth::user()->cannotShopMessage(), type: 'error');
            return;
        }

        if ($this->product->variants->isNotEmpty() && ! $this->selectedVariantId) {
            $this->dispatch('toast', message: __('product.toast_select_variant'), type: 'error');
            return;
        }

        $minOrder = $this->product->min_order ?? 1;
        if ($this->qty < $minOrder) {
            $this->dispatch('toast', message: __('product.toast_min_order', ['min' => $minOrder]), type: 'error');
            return;
        }

        if (! $this->isAvailable()) {
            $this->dispatch('toast', message: __('product.toast_out_of_stock'), type: 'error');
            return;
        }

        if ($this->qty > $this->displayStock()) {
            $this->dispatch('toast', message: __('product.toast_only_available', ['count' => $this->displayStock()]), type: 'error');
            return;
        }

        session(['buy_now' => [
            'product_id' => $this->product->id,
            'variant_id' => $this->selectedVariantId,
            'qty'        => $this->qty,
        ]]);

        $this->redirect(route('buyer.cart'));
    }

    public function toggleAlert(): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));
            return;
        }

        if ($this->alertSet) {
            HarvestAlert::where('product_id', $this->product->id)->where('user_id', Auth::id())->delete();
            $this->alertSet = false;
        } else {
            HarvestAlert::firstOrCreate(['product_id' => $this->product->id, 'user_id' => Auth::id()]);
            $this->alertSet = true;
        }
    }

    /**
     * "Frequently Bought Together" — products other buyers got in the same
     * checkout as this one (ProductRecommender::boughtTogether()). Empty
     * until someone has, in which case the section isn't shown at all.
     */
    /**
     * The buyer's latest completed order containing this product — the only
     * thing that lets them review it (same rule as OrderItemReview and the
     * API). Null for guests, non-buyers and buyers who haven't received it.
     */
    #[Computed]
    public function reviewableOrderId(): ?int
    {
        $user = Auth::user();
        if (! $user?->isBuyer()) {
            return null;
        }

        return Order::where('buyer_id', $user->id)
            ->where('status', 'completed')
            ->whereHas('items', fn ($q) => $q->where('product_id', $this->product->id))
            ->latest('completed_at')
            ->value('id');
    }

    /** A review was saved from this page: show it in the list and the rating. */
    #[On('review-saved')]
    public function refreshReviews(): void
    {
        $this->product->unsetRelation('reviews');
    }

    #[Computed]
    public function boughtTogether(): Collection
    {
        return app(ProductRecommender::class)->boughtTogether($this->product);
    }

    public function render()
    {
        $selectedVariant = $this->selectedVariant();

        return view('livewire.product-detail', [
            'selectedVariant' => $selectedVariant,
            'displayPrice'    => $this->displayPrice(),
            'displayStock'    => $this->displayStock(),
            'available'       => $this->isAvailable(),
        ]);
    }
}
