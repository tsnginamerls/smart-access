<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;

class ProductGrid extends Component
{
    use WithPagination;

    public string $search = '';
    public ?int $barangayId = null;
    public ?int $categoryId = null;
    public bool $seasonal = false;
    public bool $featured = false;
    public bool $inStockOnly = false;
    public string $minPrice = '';
    public string $maxPrice = '';
    public string $sortBy = 'latest';
    public string $title = 'Products';

    protected $queryString = ['search', 'barangayId', 'categoryId', 'seasonal', 'inStockOnly', 'minPrice', 'maxPrice', 'sortBy'];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingBarangayId(): void { $this->resetPage(); }
    public function updatingCategoryId(): void { $this->resetPage(); }
    public function updatingInStockOnly(): void { $this->resetPage(); }
    public function updatingMinPrice(): void { $this->resetPage(); }
    public function updatingMaxPrice(): void { $this->resetPage(); }
    public function updatingSortBy(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryId = null;
        $this->barangayId = null;
        $this->seasonal = false;
        $this->inStockOnly = false;
        $this->minPrice = '';
        $this->maxPrice = '';
        $this->sortBy = 'latest';
        $this->resetPage();
    }

    public function render()
    {
        $query = Product::with(['seller.user', 'barangay', 'category', 'images'])
            ->where('active', true)
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name_en', 'like', "%{$this->search}%")
                  ->orWhere('name_fil', 'like', "%{$this->search}%")
                  ->orWhere('name_bisaya', 'like', "%{$this->search}%")
                  ->orWhere('description_en', 'like', "%{$this->search}%");
            }))
            ->when($this->barangayId, fn ($q) => $q->where('barangay_id', $this->barangayId))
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
