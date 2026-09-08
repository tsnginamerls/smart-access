<div>
    {{-- Filter Panel --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 mb-5">

    {{-- Filters row 1: Search + Category --}}
    <div class="flex flex-col sm:flex-row gap-3 mb-3">
        <div class="relative flex-1">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="search"
                   placeholder="Search products, local names…"
                   class="w-full pl-9 pr-4 py-2.5 border border-stone-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
        </div>

        <select wire:model.live="categoryId"
                class="border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->icon ?? '' }} {{ $cat->name_en }}</option>
            @endforeach
        </select>

        <select wire:model.live="sortBy"
                class="border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
            <option value="latest">Newest First</option>
            <option value="price_asc">Price: Low to High</option>
            <option value="price_desc">Price: High to Low</option>
            <option value="name">Name A–Z</option>
        </select>
    </div>

    {{-- Filters row 2: Price range + toggles --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2 bg-white border border-stone-300 rounded-xl px-3 py-2">
            <span class="text-xs text-stone-500 shrink-0">₱</span>
            <input wire:model.live.debounce.400ms="minPrice" type="number" min="0" placeholder="Min"
                   class="w-16 text-sm focus:outline-none bg-transparent placeholder-stone-300">
            <span class="text-stone-300">—</span>
            <input wire:model.live.debounce.400ms="maxPrice" type="number" min="0" placeholder="Max"
                   class="w-16 text-sm focus:outline-none bg-transparent placeholder-stone-300">
        </div>

        <label class="flex items-center gap-2 text-sm cursor-pointer bg-white border rounded-xl px-3 py-2 transition-colors select-none
                      {{ $inStockOnly ? 'border-green-400 bg-green-50 text-green-700' : 'border-stone-300 text-stone-600 hover:border-orange-400' }}">
            <input wire:model.live="inStockOnly" type="checkbox" class="accent-orange-600">
            In Stock Only
        </label>

        <label class="flex items-center gap-2 text-sm cursor-pointer bg-white border rounded-xl px-3 py-2 transition-colors select-none
                      {{ $seasonal ? 'border-orange-400 bg-orange-50 text-orange-700' : 'border-stone-300 text-stone-600 hover:border-orange-400' }}">
            <input wire:model.live="seasonal" type="checkbox" class="accent-orange-600">
            🌿 Seasonal
        </label>

        @if(count($activeFilters) > 0)
            <button wire:click="clearFilters" class="text-xs text-stone-400 hover:text-red-500 transition-colors ml-auto">
                Clear all filters ×
            </button>
        @endif
    </div>
    </div>{{-- /Filter Panel --}}

    {{-- Active filter chips --}}
    @if($search || $categoryId || $seasonal || $inStockOnly || $minPrice || $maxPrice)
        <div class="flex flex-wrap gap-2 mb-4">
            @if($search)
                <button wire:click="$set('search','')" class="flex items-center gap-1.5 bg-orange-100 text-orange-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-orange-200 transition-colors">
                    "{{ $search }}" ×
                </button>
            @endif
            @if($categoryId)
                <button wire:click="$set('categoryId',null)" class="flex items-center gap-1.5 bg-orange-100 text-orange-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-orange-200 transition-colors">
                    {{ $categories->firstWhere('id', $categoryId)?->name_en }} ×
                </button>
            @endif
            @if($minPrice || $maxPrice)
                <button wire:click="$set('minPrice',''); $set('maxPrice','')" class="flex items-center gap-1.5 bg-blue-100 text-blue-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-blue-200 transition-colors">
                    ₱{{ $minPrice ?: '0' }} – {{ $maxPrice ? '₱'.$maxPrice : 'any' }} ×
                </button>
            @endif
            @if($inStockOnly)
                <button wire:click="$set('inStockOnly',false)" class="flex items-center gap-1.5 bg-green-100 text-green-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-green-200 transition-colors">
                    In stock only ×
                </button>
            @endif
            @if($seasonal)
                <button wire:click="$set('seasonal',false)" class="flex items-center gap-1.5 bg-green-100 text-green-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-green-200 transition-colors">
                    Seasonal only ×
                </button>
            @endif
        </div>
    @endif

    {{-- Loading skeleton --}}
    <div wire:loading.block wire:target="search,categoryId,seasonal,inStockOnly,minPrice,maxPrice,sortBy">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @for($i = 0; $i < 8; $i++)
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden animate-pulse">
                    <div class="w-full aspect-square bg-stone-100"></div>
                    <div class="p-3 space-y-2">
                        <div class="h-4 bg-stone-100 rounded w-4/5"></div>
                        <div class="h-3 bg-stone-100 rounded w-2/5"></div>
                        <div class="h-4 bg-stone-100 rounded w-1/3 mt-1"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    {{-- Results --}}
    <div wire:loading.remove wire:target="search,categoryId,seasonal">
        @if($products->isEmpty())
            <div class="text-center py-20 px-4">
                <div class="w-20 h-20 rounded-2xl bg-stone-100 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-10 h-10 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <p class="text-stone-700 font-semibold text-lg mb-1">No products found</p>
                <p class="text-stone-400 text-sm mb-6">Try adjusting your search or filters</p>
                @if($search || $categoryId || $seasonal)
                    <button wire:click="$set('search',''); $set('categoryId', null); $set('seasonal', false)"
                            class="bg-orange-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all">
                        Clear all filters
                    </button>
                @endif
            </div>
        @else
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($products as $product)
                    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 group relative">
                        {{-- Wishlist heart --}}
                        <div class="absolute top-2 right-2 z-10" @click.stop>
                            <livewire:wishlist-button :product-id="$product->id" :key="'wl-'.$product->id" />
                        </div>
                        <a href="{{ route('products.show', $product) }}" class="block">
                        <div class="relative overflow-hidden">
                            @if($product->thumbnail)
                                <img src="{{ asset('storage/' . $product->thumbnail) }}"
                                     alt="{{ $product->name_en }}"
                                     class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy" decoding="async">
                            @else
                                <div class="w-full aspect-square bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-5xl">
                                    {{ $product->category->icon ?? '🛍️' }}
                                </div>
                            @endif
                            @if($product->featured)
                                <span class="absolute top-2 left-2 bg-orange-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide">Featured</span>
                            @endif
                            @if($product->seasonal)
                                <span class="absolute bottom-2 left-2 bg-green-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">Seasonal</span>
                            @endif
                        </div>
                        <div class="p-3.5">
                            <p class="text-sm font-semibold text-stone-800 truncate leading-snug">{{ $product->name_en }}</p>
                            @if($product->name_bisaya && $product->name_bisaya !== $product->name_en)
                                <p class="text-xs text-stone-400 truncate leading-snug italic">"{{ $product->name_bisaya }}"</p>
                            @endif
                            <div class="flex items-center justify-between mt-2">
                                <span class="text-orange-600 font-bold text-base">₱{{ number_format($product->price, 2) }}</span>
                                @if($product->stock <= 5 && $product->stock > 0)
                                    <span class="text-[10px] bg-red-100 text-red-600 px-1.5 py-0.5 rounded-full font-medium">Low stock</span>
                                @elseif($product->stock === 0)
                                    <span class="text-[10px] bg-stone-100 text-stone-500 px-1.5 py-0.5 rounded-full">Sold out</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-1 mt-1.5">
                                <svg class="w-3 h-3 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                <p class="text-xs text-stone-400 truncate">{{ $product->barangay->name }}</p>
                            </div>
                        </div>
                        </a>
                    </div>
                @endforeach
            </div>

            @if($products->hasPages())
                <div class="mt-8 flex justify-center">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
