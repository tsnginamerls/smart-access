<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class ProductGrid extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $categoryId = null;
    public bool $seasonal = false;
    public bool $featured = false;
    public bool $inStockOnly = false;
    public string $minPrice = '';
    public string $maxPrice = '';
    public string $sortBy = 'latest';
    public string $title = 'Products';

    protected $queryString = ['search', 'categoryId', 'seasonal', 'inStockOnly', 'minPrice', 'maxPrice', 'sortBy'];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingCategoryId(): void { $this->resetPage(); }
    public function updatingInStockOnly(): void { $this->resetPage(); }
    public function updatingMinPrice(): void { $this->resetPage(); }
    public function updatingMaxPrice(): void { $this->resetPage(); }
    public function updatingSortBy(): void { $this->resetPage(); }

    /**
     * Quick-add straight from the card grid — only shown/allowed for
     * products with no variants (a variant must be picked on the product
     * page itself, so those always link through instead).
     */
    public function quickAdd(int $productId): void
    {
        if (! Auth::check()) {
            $this->redirect(route('login'));
            return;
        }

        // Only buyer accounts shop — admins, sellers and riders use a
        // separate buyer account (User::canShop()).
        if (! Auth::user()->canShop()) {
            $this->dispatch('toast', message: Auth::user()->cannotShopMessage(), type: 'error');
            return;
        }

        $product = Product::withCount('variants')->findOrFail($productId);

        if ($product->variants_count > 0) {
            $this->redirect(route('products.show', $product));
            return;
        }

        if ($product->stock < 1) {
            $this->dispatch('toast', message: 'This product is out of stock.', type: 'error');
            return;
        }

        $qty = max(1, $product->min_order ?? 1);

        $existing = CartItem::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->whereNull('variant_id')
            ->first();

        if ($existing) {
            $existing->increment('qty', $qty);
        } else {
            CartItem::create([
                'user_id'    => Auth::id(),
                'product_id' => $product->id,
                'qty'        => $qty,
            ]);
        }

        $this->dispatch('toast', message: 'Added to cart!', type: 'success');
        $this->dispatch('cart-updated');
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryId = null;
        $this->seasonal = false;
        $this->inStockOnly = false;
        $this->minPrice = '';
        $this->maxPrice = '';
        $this->sortBy = 'latest';
        $this->resetPage();
    }

    public function render()
    {
        $query = Product::with(['seller.user', 'category', 'images'])
            ->withCount('variants')
            ->where('active', true)
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name_en', 'like', "%{$this->search}%")
                  ->orWhere('name_fil', 'like', "%{$this->search}%")
                  ->orWhere('name_bisaya', 'like', "%{$this->search}%")
                  ->orWhere('description_en', 'like', "%{$this->search}%");
            }))
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->seasonal, fn ($q) => $q->where('seasonal', true))
            ->when($this->featured, fn ($q) => $q->where('featured', true))
            ->when($this->inStockOnly, fn ($q) => $q->where('stock', '>', 0))
            ->when($this->minPrice !== '', fn ($q) => $q->where('price', '>=', (float) $this->minPrice))
            ->when($this->maxPrice !== '', fn ($q) => $q->where('price', '<=', (float) $this->maxPrice));

        $query = match ($this->sortBy) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name'       => $query->orderBy('name_en'),
            default      => $query->latest(),
        };

        $products = $query->paginate(12);
        $categories = Category::where('active', true)->orderBy('name_en')->get();

        $activeFilters = array_filter([
            $this->search, $this->categoryId, $this->seasonal,
            $this->inStockOnly, $this->minPrice, $this->maxPrice,
        ]);

        return view('livewire.product-grid', compact('products', 'categories', 'activeFilters'));
    }
}
