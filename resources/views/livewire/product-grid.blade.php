<div>
    {{-- Filter Panel --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 mb-5">

    {{-- Filters row 1: Search + Category --}}
    <div class="flex flex-col sm:flex-row gap-3 mb-3">
        <form class="relative flex-1" role="search" wire:submit="$refresh" x-on:submit="$el.querySelector('input').blur()">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.400ms="search" type="search" enterkeyhint="search" autocomplete="off"
                   placeholder="{{ __('product_grid.search_placeholder') }}"
                   class="w-full pl-9 pr-4 py-2.5 border border-stone-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
        </form>

        <select wire:model.live="categoryId"
                class="border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
            <option value="">{{ __('product_grid.all_categories') }}</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->icon ?? '' }} {{ $cat->localized_name }}</option>
            @endforeach
        </select>

        <select wire:model.live="sortBy"
                class="border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
            <option value="latest">{{ __('product_grid.sort_newest') }}</option>
            <option value="price_asc">{{ __('product_grid.sort_price_asc') }}</option>
            <option value="price_desc">{{ __('product_grid.sort_price_desc') }}</option>
            <option value="name">{{ __('product_grid.sort_name') }}</option>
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
            {{ __('product_grid.in_stock_only') }}
        </label>

        <label class="flex items-center gap-2 text-sm cursor-pointer bg-white border rounded-xl px-3 py-2 transition-colors select-none
                      {{ $seasonal ? 'border-orange-400 bg-orange-50 text-orange-700' : 'border-stone-300 text-stone-600 hover:border-orange-400' }}">
            <input wire:model.live="seasonal" type="checkbox" class="accent-orange-600">
            🌿 {{ __('product_grid.seasonal') }}
        </label>

        @if(count($activeFilters) > 0)
            <button wire:click="clearFilters" class="text-xs text-stone-400 hover:text-red-500 transition-colors ml-auto">
                {{ __('product_grid.clear_all_filters') }} ×
            </button>
        @endif
    </div>

    {{-- Filters row 3: town (seller's municipality) --}}
    <div class="flex items-center gap-2 mt-3 overflow-x-auto pb-1 -mx-1 px-1" role="group" aria-label="{{ __('product_grid.filter_by_town') }}">
        <span class="text-xs font-medium text-stone-500 shrink-0">📍 {{ __('product_grid.filter_by_town') }}</span>
        @foreach(array_merge([''], $municipalities) as $town)
            <button type="button" wire:click="$set('municipality', @js($town))"
                    aria-pressed="{{ $municipality === $town ? 'true' : 'false' }}"
                    class="shrink-0 text-xs font-medium px-3 py-1.5 rounded-full border transition-colors
                           {{ $municipality === $town
                               ? 'bg-orange-600 border-orange-600 text-white'
                               : 'bg-white border-stone-300 text-stone-600 hover:border-orange-400 hover:text-orange-600' }}">
                {{ $town === '' ? __('product_grid.all_towns') : $town }}
            </button>
        @endforeach
    </div>
    </div>{{-- /Filter Panel --}}

    {{-- Active filter chips --}}
    @if($search || $categoryId || $seasonal || $inStockOnly || $minPrice || $maxPrice || $municipality)
        <div class="flex flex-wrap gap-2 mb-4">
            @if($municipality)
                <button wire:click="$set('municipality','')" class="flex items-center gap-1.5 bg-orange-100 text-orange-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-orange-200 transition-colors">
                    📍 {{ $municipality }} ×
                </button>
            @endif
            @if($search)
                <button wire:click="$set('search','')" class="flex items-center gap-1.5 bg-orange-100 text-orange-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-orange-200 transition-colors">
                    "{{ $search }}" ×
                </button>
            @endif
            @if($categoryId)
                <button wire:click="$set('categoryId',null)" class="flex items-center gap-1.5 bg-orange-100 text-orange-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-orange-200 transition-colors">
                    {{ $categories->firstWhere('id', $categoryId)?->localized_name }} ×
                </button>
            @endif
            @if($minPrice || $maxPrice)
                <button wire:click="$set('minPrice',''); $set('maxPrice','')" class="flex items-center gap-1.5 bg-blue-100 text-blue-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-blue-200 transition-colors">
                    ₱{{ $minPrice ?: '0' }} – {{ $maxPrice ? '₱'.$maxPrice : __('product_grid.any_price') }} ×
                </button>
            @endif
            @if($inStockOnly)
                <button wire:click="$set('inStockOnly',false)" class="flex items-center gap-1.5 bg-green-100 text-green-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-green-200 transition-colors">
                    {{ __('product_grid.in_stock_only') }} ×
                </button>
            @endif
            @if($seasonal)
                <button wire:click="$set('seasonal',false)" class="flex items-center gap-1.5 bg-green-100 text-green-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-green-200 transition-colors">
                    {{ __('product_grid.seasonal') }} ×
                </button>
            @endif
        </div>
    @endif

    {{-- Loading skeleton --}}
    <div wire:loading.block wire:target="search,categoryId,seasonal,inStockOnly,minPrice,maxPrice,sortBy,municipality">
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @for($i = 0; $i < 8; $i++)
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                    <div class="w-full aspect-square bg-stone-100 shimmer"></div>
                    <div class="p-3 space-y-2">
                        <div class="h-4 bg-stone-100 rounded w-4/5 shimmer"></div>
                        <div class="h-3 bg-stone-100 rounded w-2/5 shimmer"></div>
                        <div class="h-4 bg-stone-100 rounded w-1/3 mt-1 shimmer"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>

    {{-- Results --}}
    <div wire:loading.remove wire:target="search,categoryId,seasonal,inStockOnly,minPrice,maxPrice,sortBy,municipality">
        @if($products->isEmpty())
            <div class="text-center py-20 px-4">
                <div class="w-20 h-20 rounded-2xl bg-stone-100 flex items-center justify-center mx-auto mb-5">
                    <svg class="w-10 h-10 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <p class="text-stone-700 font-semibold text-lg mb-1">
                    {{ trim($search) !== '' ? __('product_grid.no_match_for', ['term' => trim($search)]) : __('product_grid.no_products_found') }}
                </p>
                <p class="text-stone-400 text-sm mb-6">{{ __('product_grid.try_adjusting_filters') }}</p>
                @if(count($activeFilters) > 0)
                    <button wire:click="clearFilters"
                            class="bg-orange-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all">
                        {{ __('product_grid.clear_all_filters') }}
                    </button>
                @endif
            </div>
        @else
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach($products as $product)
                    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 group relative">
                        <a href="{{ route('products.show', $product) }}" class="block">
                        <div class="relative overflow-hidden">
                            @if($product->thumbnail)
                                <img src="{{ storage_url($product->thumbnail) }}"
                                     alt="{{ $product->localized_name }}"
                                     data-fallback="{{ $product->category->icon ?? '🛍️' }}"
                                     style="view-transition-name: product-image-{{ $product->id }}"
                                     class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy" decoding="async">
                            @else
                                <div style="view-transition-name: product-image-{{ $product->id }}" class="w-full aspect-square bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-5xl">
                                    {{ $product->category->icon ?? '🛍️' }}
                                </div>
                            @endif
                            @if($product->featured)
                                <span class="absolute top-2 left-2 bg-orange-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide">{{ __('product_grid.badge_featured') }}</span>
                            @endif
                            @if($product->seasonal)
                                <span class="absolute bottom-2 left-2 bg-green-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">{{ __('product_grid.badge_seasonal') }}</span>
                            @endif
                        </div>
                        <div class="p-3.5">
                            <p class="text-sm font-semibold text-stone-800 truncate leading-snug">{{ $product->localized_name }}</p>
                            @if($product->alternate_name)
                                <p class="text-xs text-stone-400 truncate leading-snug italic">"{{ $product->alternate_name }}"</p>
                            @endif
                            <div class="flex items-center justify-between mt-2 gap-2">
                                <span class="text-orange-600 font-bold text-base truncate">₱{{ number_format($product->price, 2) }}</span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if($product->stock <= 5 && $product->stock > 0)
                                        <span class="text-[10px] bg-red-100 text-red-600 px-1.5 py-0.5 rounded-full font-medium">{{ __('product_grid.badge_low_stock') }}</span>
                                    @elseif($product->stock === 0)
                                        <span class="text-[10px] bg-stone-100 text-stone-500 px-1.5 py-0.5 rounded-full">{{ __('product_grid.badge_sold_out') }}</span>
                                    @endif
                                    @if($product->variants_count === 0 && $product->stock > 0 && (auth()->guest() || auth()->user()->canShop()))
                                        <button type="button"
                                                wire:click.prevent.stop="quickAdd({{ $product->id }})"
                                                onclick="window.flyToCart && window.flyToCart(this)"
                                                wire:loading.attr="disabled" wire:target="quickAdd({{ $product->id }})"
                                                title="Add to cart"
                                                class="w-7 h-7 rounded-full bg-orange-600 text-white flex items-center justify-center hover:bg-orange-700 active:scale-90 transition-all disabled:opacity-50 shrink-0">
                                            <span wire:loading.remove wire:target="quickAdd({{ $product->id }})">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                            </span>
                                            <span wire:loading wire:target="quickAdd({{ $product->id }})">
                                                <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                            </span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-1 mt-1.5">
                                <svg class="w-3 h-3 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/></svg>
                                <p class="text-xs text-stone-400 truncate">
                                    {{ $product->seller->business_name ?? $product->seller->user->name }}@if($product->seller->municipality)<span class="text-stone-300"> · {{ $product->seller->municipality }}</span>@endif
                                </p>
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
