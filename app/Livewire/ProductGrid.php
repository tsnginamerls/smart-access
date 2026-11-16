<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\Seller;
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
    // One of Seller::MUNICIPALITIES, or '' for every town.
    public string $municipality = '';
    public string $title = 'Products';

    protected $queryString = ['search', 'categoryId', 'seasonal', 'inStockOnly', 'minPrice', 'maxPrice', 'sortBy', 'municipality'];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingCategoryId(): void { $this->resetPage(); }
    public function updatingInStockOnly(): void { $this->resetPage(); }
    public function updatingMinPrice(): void { $this->resetPage(); }
    public function updatingMaxPrice(): void { $this->resetPage(); }
    public function updatingSortBy(): void { $this->resetPage(); }
    public function updatingMunicipality(): void { $this->resetPage(); }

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

        $product = Product::withCount('variants')->listed()->findOrFail($productId);

        if ($product->variants_count > 0) {
            $this->redirect(route('products.show', $product));
            return;
        }

        if ($product->stock < 1) {
            $this->dispatch('toast', message: __('product.toast_out_of_stock'), type: 'error');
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

        $this->dispatch('toast', message: __('product.toast_added'), type: 'success');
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
        $this->municipality = '';
        $this->resetPage();
    }

    public function render()
    {
        // Cards show the real rating (approved reviews) and units sold
        // (completed orders) as buying signals — two sub-selects in the same query.
        $query = Product::with(['seller.user', 'category'])
            ->withCount('variants')
            ->withAvg('reviews as rating_avg', 'rating')
            ->withSum(['orderItems as sold_qty' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('status', 'completed'))], 'qty')
            ->listed()
            ->search($this->search)
            ->inMunicipality($this->municipality)
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->seasonal, fn ($q) => $q->where('seasonal', true))
            ->when($this->featured, fn ($q) => $q->where('featured', true))
            ->when($this->inStockOnly, fn ($q) => $q->where('stock', '>', 0))
            ->when($this->minPrice !== '', fn ($q) => $q->where('price', '>=', (float) $this->minPrice))
            ->when($this->maxPrice !== '', fn ($q) => $q->where('price', '<=', (float) $this->maxPrice));

        // Warn mode (ProductFeedback): a product with a recent bad review stays
        // on sale but is listed after the others, whatever the sort.
        $query->orderByRaw('CASE WHEN products.feedback_flagged_at IS NULL THEN 0 ELSE 1 END');

        $query = match ($this->sortBy) {
            'price_asc'  => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name'       => $query->orderBy('name_en'),
            'top_sales'  => $query->orderByDesc('sold_qty')->latest(),
            default      => $query->latest(),
        };

        // The homepage's Featured grid shows two rows; the catalog shows three.
        $products = $query->paginate($this->featured ? 8 : 12);
        $categories = Category::where('active', true)->ordered()->get();

        $activeFilters = array_filter([
            $this->search, $this->categoryId, $this->seasonal,
            $this->inStockOnly, $this->minPrice, $this->maxPrice, $this->municipality,
        ]);
        $municipalities = Seller::MUNICIPALITIES;

        return view('livewire.product-grid', compact('products', 'categories', 'activeFilters', 'municipalities'));
    }
}
