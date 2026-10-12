<div>
    {{-- Search bar --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 mb-5">
        <div class="relative w-full sm:max-w-xs">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search products…"
                   class="w-full bg-white border border-stone-200 rounded-xl pl-9 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent shadow-sm transition-shadow">
            <div wire:loading wire:target="search" class="absolute right-3 top-1/2 -translate-y-1/2">
                <svg class="animate-spin w-4 h-4 text-brand-500" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                </svg>
            </div>
        </div>
        @if($search)
            <p class="text-xs text-stone-400">
                Results for <span class="font-semibold text-stone-600">"{{ $search }}"</span>
                <button wire:click="$set('search', '')" class="ml-1.5 text-brand-500 hover:text-brand-600 font-semibold transition-colors">Clear</button>
            </p>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100 transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,gotoPage,nextPage,previousPage">
            @forelse($products as $product)
                @php
                    $stock = $product->stock ?? 0;
                    $stockStyle = $stock > 10 ? 'text-success-700 bg-success-50 border-success-100'
                                : ($stock > 0  ? 'text-warning-700 bg-warning-50 border-warning-100'
                                              : 'text-danger-700 bg-danger-50 border-danger-100');
                @endphp
                <div class="p-4 flex gap-3">
                    @if($product->thumbnail)
                        <img src="{{ storage_url($product->thumbnail) }}" class="w-12 h-12 rounded-xl object-cover shrink-0 border border-stone-100" loading="lazy" decoding="async">
                    @else
                        <div class="w-12 h-12 rounded-xl bg-stone-100 flex items-center justify-center text-lg shrink-0">
                            {{ $product->category->icon ?? '📦' }}
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-semibold text-stone-800 text-sm truncate">{{ $product->name_en }}</p>
                            <p class="font-bold text-brand-600 text-sm shrink-0"><x-ui.price :amount="$product->price" /></p>
                        </div>
                        <p class="text-xs text-stone-400 mt-0.5">{{ $product->seller->user->name }}</p>
                        <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                            <span class="text-[11px] font-semibold border {{ $stockStyle }} px-1.5 py-0.5 rounded-full">{{ $stock }} in stock</span>
                            <button wire:click="toggleFeatured({{ $product->id }})"
                                    class="text-[11px] font-semibold px-1.5 py-0.5 rounded-xl border transition-all
                                           {{ $product->featured ? 'bg-warning-50 border-warning-200 text-warning-700' : 'border-stone-200 text-stone-400 hover:border-stone-300' }}">
                                ★ {{ $product->featured ? 'Featured' : 'Feature' }}
                            </button>
                            <button wire:click="delete({{ $product->id }})"
                                    wire:confirm="Remove &quot;{{ $product->name_en }}&quot; from the marketplace?"
                                    wire:loading.attr="disabled" wire:target="delete({{ $product->id }})"
                                    class="text-[11px] font-semibold px-1.5 py-0.5 rounded-xl border border-danger-200 text-danger-600 disabled:opacity-60">
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <x-ui.empty-state compact icon="📦" class="border-0 rounded-none" title="No products found" body="Try a different search term" />
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,gotoPage,nextPage,previousPage">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/60">
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Product</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Seller</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Price</th>
                        <th class="px-5 py-3 text-center text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Stock</th>
                        <th class="px-5 py-3 text-center text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Seal</th>
                        <th class="px-5 py-3 text-center text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Featured</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($products as $product)
                        @php
                            $stock = $product->stock ?? 0;
                            $stockStyle = $stock > 10 ? 'text-success-700 bg-success-50 border border-success-100'
                                        : ($stock > 0  ? 'text-warning-700 bg-warning-50 border border-warning-100'
                                                      : 'text-danger-700 bg-danger-50 border border-danger-100');
                        @endphp
                        <tr class="hover:bg-stone-50/60 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($product->thumbnail)
                                        <img src="{{ storage_url($product->thumbnail) }}"
                                             alt="{{ $product->name_en }}"
                                             class="w-9 h-9 rounded-xl object-cover shrink-0 border border-stone-100"
                                             loading="lazy" decoding="async">
                                    @else
                                        <div class="w-9 h-9 rounded-xl bg-stone-100 flex items-center justify-center text-sm shrink-0">
                                            {{ $product->category->icon ?? '📦' }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 truncate max-w-[180px] text-sm">{{ $product->name_en }}</p>
                                        @if($product->category)
                                            <p class="text-[11px] text-stone-400">{{ $product->category->name }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-stone-700 text-xs font-medium">{{ $product->seller->user->name }}</td>
                            <td class="px-5 py-3.5 text-right font-bold text-stone-900 text-sm"><x-ui.price :amount="$product->price" /></td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $stockStyle }}">{{ $stock }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($product->authenticitySeal?->isVerified())
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-success-700 bg-success-50 border border-success-100 px-2.5 py-1 rounded-full">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Sealed
                                    </span>
                                @else
                                    <span class="text-stone-300 text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <button wire:click="toggleFeatured({{ $product->id }})"
                                        class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-xl border font-medium transition-all
                                               {{ $product->featured
                                                   ? 'bg-warning-50 text-warning-700 border-warning-200 hover:bg-warning-100'
                                                   : 'border-stone-200 text-stone-400 hover:text-stone-600 hover:border-stone-300 hover:bg-stone-50' }}">
                                    <svg class="w-3 h-3" fill="{{ $product->featured ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                                    </svg>
                                    {{ $product->featured ? 'Featured' : 'Feature' }}
                                </button>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button wire:click="delete({{ $product->id }})"
                                        wire:confirm="Remove &quot;{{ $product->name_en }}&quot; from the marketplace? The seller's other listings are unaffected."
                                        wire:loading.attr="disabled" wire:target="delete({{ $product->id }})"
                                        class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-xl border border-danger-200 text-danger-600 font-medium hover:bg-danger-50 transition-all disabled:opacity-60">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span wire:loading.remove wire:target="delete({{ $product->id }})">Delete</span>
                                    <span wire:loading wire:target="delete({{ $product->id }})">…</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <x-ui.empty-state compact icon="📦" class="border-0 rounded-none" title="No products found" body="Try a different search term" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
            {{ $products->links() }}
        </div>
    </div>
</div>
