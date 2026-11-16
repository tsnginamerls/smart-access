<div>
    {{-- Filter Panel. The homepage's Featured grid only filters by town, so it gets just the chip row. --}}
    <div class="{{ $featured ? 'mb-5' : 'bg-white rounded-2xl border border-stone-200 shadow-sm p-4 mb-5' }}">
    @unless($featured)

    @php
        // Filters tucked behind the phone "Filters" button (search and towns stay visible).
        $panelFilters = collect([$categoryId, $minPrice, $maxPrice, $inStockOnly, $seasonal, $sortBy !== 'latest'])->filter()->count();
    @endphp
    <div x-data="{ filtersOpen: false }">
        {{-- Row 1: search, and on phones the Filters button --}}
        <div class="flex gap-2">
            <form class="relative flex-1 min-w-0" role="search" wire:submit="$refresh" x-on:submit="$el.querySelector('input').blur()">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input wire:model.live.debounce.400ms="search" type="search" enterkeyhint="search" autocomplete="off"
                       aria-label="{{ __('product_grid.search_placeholder') }}"
                       placeholder="{{ __('product_grid.search_placeholder') }}"
                       class="w-full min-h-[44px] pl-9 pr-4 py-2.5 border border-stone-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent bg-white">
            </form>
            <button type="button" @click="filtersOpen = ! filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="grid-filters"
                    class="sm:hidden relative shrink-0 inline-flex items-center gap-1.5 min-h-[44px] px-3.5 rounded-xl border text-sm font-semibold transition-colors duration-150"
                    :class="filtersOpen ? 'border-brand-400 bg-brand-50 text-brand-700' : 'border-stone-300 bg-white text-stone-700'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M6 12h12M10 20h4"/></svg>
                {{ __('product_grid.filters') }}
                @if($panelFilters > 0)
                    <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-brand-600 text-white text-[11px] font-bold flex items-center justify-center">{{ $panelFilters }}</span>
                @endif
            </button>
        </div>

        {{-- Row 2: category, sort, price, toggles — always shown from sm:, a panel on phones --}}
        <div id="grid-filters" x-show="filtersOpen" x-transition.opacity.duration.150ms class="sm:block!">
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 sm:gap-3 mt-3">
                <select wire:model.live="categoryId" aria-label="{{ __('product_grid.all_categories') }}"
                        class="col-span-2 sm:col-span-1 min-h-[44px] border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent bg-white">
                    <option value="">{{ __('product_grid.all_categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->icon ?? '' }} {{ $cat->localized_name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="sortBy" aria-label="{{ __('product_grid.sort_newest') }}"
                        class="col-span-2 sm:col-span-1 min-h-[44px] border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent bg-white">
                    <option value="latest">{{ __('product_grid.sort_newest') }}</option>
                    <option value="top_sales">{{ __('product_grid.sort_top_sales') }}</option>
                    <option value="price_asc">{{ __('product_grid.sort_price_asc') }}</option>
                    <option value="price_desc">{{ __('product_grid.sort_price_desc') }}</option>
                    <option value="name">{{ __('product_grid.sort_name') }}</option>
                </select>

                <div class="col-span-2 sm:col-span-1 flex items-center gap-2 min-h-[44px] bg-white border border-stone-300 rounded-xl px-3">
                    <span class="text-xs text-stone-500 shrink-0">₱</span>
                    <input wire:model.live.debounce.400ms="minPrice" type="number" inputmode="numeric" min="0" placeholder="Min" aria-label="Min"
                           class="w-full sm:w-16 min-w-0 self-stretch text-sm focus:outline-none bg-transparent placeholder-stone-300">
                    <span class="text-stone-300">—</span>
                    <input wire:model.live.debounce.400ms="maxPrice" type="number" inputmode="numeric" min="0" placeholder="Max" aria-label="Max"
                           class="w-full sm:w-16 min-w-0 self-stretch text-sm focus:outline-none bg-transparent placeholder-stone-300">
                </div>

                <label class="flex items-center gap-2 min-h-[44px] text-sm cursor-pointer bg-white border rounded-xl px-3 py-2 transition-colors select-none
                              {{ $inStockOnly ? 'border-success-400 bg-success-50 text-success-700' : 'border-stone-300 text-stone-600 hover:border-brand-400' }}">
                    <input wire:model.live="inStockOnly" type="checkbox" class="accent-brand-600">
                    {{ __('product_grid.in_stock_only') }}
                </label>

                <label class="flex items-center gap-2 min-h-[44px] text-sm cursor-pointer bg-white border rounded-xl px-3 py-2 transition-colors select-none
                              {{ $seasonal ? 'border-brand-400 bg-brand-50 text-brand-700' : 'border-stone-300 text-stone-600 hover:border-brand-400' }}">
                    <input wire:model.live="seasonal" type="checkbox" class="accent-brand-600">
                    🌿 {{ __('product_grid.seasonal') }}
                </label>

                @if(count($activeFilters) > 0)
                    <button wire:click="clearFilters" class="col-span-2 min-h-[44px] px-2 text-xs text-stone-500 hover:text-danger-600 transition-colors sm:ml-auto">
                        {{ __('product_grid.clear_all_filters') }} ×
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endunless

    {{-- Filters row 3: town (seller's municipality) --}}
    <div class="flex items-center gap-2 {{ $featured ? '' : 'mt-3' }} overflow-x-auto pb-1 -mx-1 px-1" role="group" aria-label="{{ __('product_grid.filter_by_town') }}">
        <span class="text-xs font-medium text-stone-500 shrink-0">📍 {{ __('product_grid.filter_by_town') }}</span>
        @foreach(array_merge([''], $municipalities) as $town)
            <button type="button" wire:click="$set('municipality', @js($town))"
                    aria-pressed="{{ $municipality === $town ? 'true' : 'false' }}"
                    class="shrink-0 inline-flex items-center min-h-[44px] text-xs font-medium px-3.5 py-1.5 rounded-full border transition-colors
                           {{ $municipality === $town
                               ? 'bg-brand-600 border-brand-600 text-white'
                               : 'bg-white border-stone-300 text-stone-600 hover:border-brand-400 hover:text-brand-600' }}">
                {{ $town === '' ? __('product_grid.all_towns') : $town }}
            </button>
        @endforeach
    </div>
    </div>{{-- /Filter Panel --}}

    @unless($featured)
        {{-- One-tap sort tabs (Shopee/Lazada style); the dropdown in the filter panel stays in sync. --}}
        <div class="flex items-center gap-1 mb-4 overflow-x-auto scrollbar-hidden -mx-1 px-1" role="group" aria-label="{{ __('product_grid.sort_by') }}">
            @foreach(['latest' => __('product_grid.sort_tab_newest'), 'top_sales' => __('product_grid.sort_top_sales')] as $key => $label)
                <button type="button" wire:click="$set('sortBy', '{{ $key }}')" aria-pressed="{{ $sortBy === $key ? 'true' : 'false' }}"
                        class="shrink-0 min-h-[44px] px-4 rounded-full text-sm font-semibold transition-colors duration-150 {{ $sortBy === $key ? 'bg-stone-900 text-white' : 'text-stone-600 hover:bg-stone-100' }}">
                    {{ $label }}
                </button>
            @endforeach
            @php $priceSort = in_array($sortBy, ['price_asc', 'price_desc'], true); @endphp
            <button type="button" wire:click="$set('sortBy', '{{ $sortBy === 'price_asc' ? 'price_desc' : 'price_asc' }}')" aria-pressed="{{ $priceSort ? 'true' : 'false' }}"
                    class="shrink-0 inline-flex items-center gap-1 min-h-[44px] px-4 rounded-full text-sm font-semibold transition-colors duration-150 {{ $priceSort ? 'bg-stone-900 text-white' : 'text-stone-600 hover:bg-stone-100' }}">
                {{ __('product_grid.sort_tab_price') }}
                <svg class="w-3.5 h-3.5 {{ $sortBy === 'price_desc' ? 'rotate-180' : '' }} {{ $priceSort ? '' : 'opacity-40' }}" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m-6 6l6-6 6 6"/></svg>
                <span class="sr-only">{{ $sortBy === 'price_desc' ? __('product_grid.sort_price_desc') : __('product_grid.sort_price_asc') }}</span>
            </button>
        </div>
    @endunless

    {{-- Active filter chips --}}
    @if($search || $categoryId || $seasonal || $inStockOnly || $minPrice || $maxPrice || $municipality)
        <div class="flex flex-wrap gap-2 mb-4">
            @if($municipality)
                <button wire:click="$set('municipality','')" class="flex items-center gap-1.5 min-h-[44px] bg-brand-100 text-brand-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-brand-200 transition-colors">
                    📍 {{ $municipality }} ×
                </button>
            @endif
            @if($search)
                <button wire:click="$set('search','')" class="flex items-center gap-1.5 min-h-[44px] bg-brand-100 text-brand-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-brand-200 transition-colors">
                    "{{ $search }}" ×
                </button>
            @endif
            @if($categoryId)
                <button wire:click="$set('categoryId',null)" class="flex items-center gap-1.5 min-h-[44px] bg-brand-100 text-brand-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-brand-200 transition-colors">
                    {{ $categories->firstWhere('id', $categoryId)?->localized_name }} ×
                </button>
            @endif
            @if($minPrice || $maxPrice)
                <button wire:click="$set('minPrice',''); $set('maxPrice','')" class="flex items-center gap-1.5 min-h-[44px] bg-info-100 text-info-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-info-200 transition-colors">
                    ₱{{ $minPrice ?: '0' }} – {{ $maxPrice ? '₱'.$maxPrice : __('product_grid.any_price') }} ×
                </button>
            @endif
            @if($inStockOnly)
                <button wire:click="$set('inStockOnly',false)" class="flex items-center gap-1.5 min-h-[44px] bg-success-100 text-success-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-success-200 transition-colors">
                    {{ __('product_grid.in_stock_only') }} ×
                </button>
            @endif
            @if($seasonal)
                <button wire:click="$set('seasonal',false)" class="flex items-center gap-1.5 min-h-[44px] bg-success-100 text-success-700 text-xs font-medium px-3 py-1.5 rounded-full hover:bg-success-200 transition-colors">
                    {{ __('product_grid.seasonal') }} ×
                </button>
            @endif
        </div>
    @endif

    {{-- Loading skeleton (filters, search, clearing, paging) --}}
    <div wire:loading.block wire:target="search,categoryId,seasonal,inStockOnly,minPrice,maxPrice,sortBy,municipality,clearFilters,gotoPage,nextPage,previousPage">
        <x-ui.skeleton variant="product" count="8" grid="grid-cols-2 md:grid-cols-3 lg:grid-cols-4" />
    </div>

    {{-- Results --}}
    <div wire:loading.remove wire:target="search,categoryId,seasonal,inStockOnly,minPrice,maxPrice,sortBy,municipality,clearFilters,gotoPage,nextPage,previousPage">
        @if($products->isEmpty())
            <x-ui.empty-state icon="🔍"
                :title="trim($search) !== '' ? __('product_grid.no_match_for', ['term' => trim($search)]) : __('product_grid.no_products_found')"
                :body="__('product_grid.try_adjusting_filters')">
                @if(count($activeFilters) > 0)
                    <x-ui.button wire:click="clearFilters">{{ __('product_grid.clear_all_filters') }}</x-ui.button>
                @endif
            </x-ui.empty-state>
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
                                     class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200"
                                     loading="lazy" decoding="async">
                            @else
                                <div style="view-transition-name: product-image-{{ $product->id }}" class="w-full aspect-square bg-gradient-to-br from-brand-50 to-warning-50 flex items-center justify-center text-5xl">
                                    {{ $product->category->icon ?? '🛍️' }}
                                </div>
                            @endif
                            @if($product->featured)
                                <span class="absolute top-2 left-2 bg-brand-500 text-white text-[11px] font-bold px-2 py-0.5 rounded-full uppercase tracking-wide">{{ __('product_grid.badge_featured') }}</span>
                            @endif
                            @if($product->seasonal)
                                <span class="absolute bottom-2 left-2 bg-success-500 text-white text-[11px] font-bold px-2 py-0.5 rounded-full">{{ __('product_grid.badge_seasonal') }}</span>
                            @endif
                        </div>
                        <div class="p-3.5">
                            <p class="text-sm font-semibold text-stone-800 leading-snug line-clamp-2 min-h-[2.75em]">{{ $product->localized_name }}</p>
                            @if($product->alternate_name)
                                <p class="text-xs text-stone-400 truncate leading-snug mt-0.5">{{ $product->alternate_name }}</p>
                            @endif
                            <div class="flex items-center justify-between mt-2 gap-2">
                                <span class="text-brand-600 font-bold text-base truncate"><x-ui.price :amount="$product->price" /></span>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if($product->stock <= 5 && $product->stock > 0)
                                        <span class="text-[11px] bg-danger-100 text-danger-600 px-1.5 py-0.5 rounded-full font-medium">{{ __('product_grid.badge_low_stock') }}</span>
                                    @elseif($product->stock === 0)
                                        <span class="text-[11px] bg-stone-100 text-stone-500 px-1.5 py-0.5 rounded-full">{{ __('product_grid.badge_sold_out') }}</span>
                                    @endif
                                    @if($product->variants_count === 0 && $product->stock > 0 && (auth()->guest() || auth()->user()->canShop()))
                                        <button type="button"
                                                wire:click.prevent.stop="quickAdd({{ $product->id }})"
                                                onclick="window.flyToCart && window.flyToCart(this)"
                                                wire:loading.attr="disabled" wire:target="quickAdd({{ $product->id }})"
                                                aria-label="{{ __('product.add_to_cart') }}"
                                                class="relative after:content-[''] after:absolute after:-inset-2 w-8 h-8 rounded-full bg-brand-600 text-white flex items-center justify-center hover:bg-brand-700 active:scale-90 transition-all disabled:opacity-50 shrink-0">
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
                            @if($product->feedback_flagged_at)
                                <span class="inline-flex mt-1.5 rounded-full bg-warning-100 text-warning-800 text-[11px] font-semibold px-2 py-0.5">⚠ {{ __('reputation.flagged_badge') }}</span>
                            @endif
                            @if($product->rating_avg || $product->sold_qty)
                                <div class="flex items-center gap-1.5 mt-1.5 text-[11px] text-stone-500">
                                    @if($product->rating_avg)
                                        <span class="inline-flex items-center gap-0.5 font-semibold text-stone-700">
                                            <svg class="w-3 h-3 text-warning-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                            {{ number_format($product->rating_avg, 1) }}
                                        </span>
                                    @endif
                                    @if($product->rating_avg && $product->sold_qty)<span class="text-stone-300" aria-hidden="true">·</span>@endif
                                    @if($product->sold_qty)
                                        <span>{{ __('product_grid.sold', ['count' => number_format($product->sold_qty)]) }}</span>
                                    @endif
                                </div>
                            @endif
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
