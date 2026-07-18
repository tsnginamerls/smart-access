<?php

namespace App\Livewire;

use App\Models\CartItem;
use App\Models\HarvestAlert;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;
    public int $qty = 1;
    public bool $alertSet = false;
    public ?int $selectedVariantId = null;

    public function mount(): void
    {
        $this->product = Product::with([
            'seller.user', 'barangay', 'category', 'images',
            'authenticitySeal.verifier', 'harvestCalendar', 'variants',
        ])->findOrFail(request()->route('product'));

        if (Auth::check()) {
            $this->alertSet = HarvestAlert::where('product_id', $this->product->id)
                ->where('user_id', Auth::id())
                ->exists();
        }

        // Pre-select the first active variant if variants exist
        if ($this->product->variants->isNotEmpty()) {
            $this->selectedVariantId = $this->product->variants->first()->id;
        }
    }

    public function selectVariant(int $variantId): void
    {
        $this->selectedVariantId = $variantId;
    }

    public function incrementQty(): void
    {
        $this->qty++;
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

        if ($this->product->variants->isNotEmpty() && ! $this->selectedVariantId) {
            $this->dispatch('toast', message: 'Please select a variant first.', type: 'error');
            return;
        }

        $query = CartItem::where('user_id', Auth::id())->where('product_id', $this->product->id);
        if ($this->selectedVariantId) {
            $query->where('variant_id', $this->selectedVariantId);
        } else {
            $query->whereNull('variant_id');
        }
        $existing = $query->first();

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

        $this->dispatch('toast', message: 'Added to cart!', type: 'success');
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
