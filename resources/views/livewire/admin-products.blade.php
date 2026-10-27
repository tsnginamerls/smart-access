<div>
    {{-- Listing review (ListingReview): realistic, valid, relevant products --}}
    <div class="bg-white rounded-2xl border {{ $pendingListings ? 'border-warning-300' : 'border-stone-200' }} shadow-sm p-4 mb-5 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-stone-800">Listing review</p>
            <p class="text-xs text-stone-500">
                @if($reviewEnabled)
                    New listings wait for your approval before buyers can see them.
                @else
                    New listings go live right away — turn review on to check them first.
                @endif
                @if($pendingListings) <strong class="text-warning-700">{{ $pendingListings }} waiting.</strong> @endif
                Use <em>Needs attention</em> to find listings that break the listing rules (no photo, no description, unrealistic price…).
            </p>
        </div>
        <div class="flex flex-wrap gap-2 shrink-0">
            @if($pendingListings)
                <button type="button" wire:click="$set('listing', 'pending')" class="min-h-[44px] px-4 rounded-xl bg-warning-500 text-white text-sm font-semibold hover:bg-warning-600">Review {{ $pendingListings }}</button>
            @endif
            <button type="button" wire:click="toggleListingReview" role="switch" aria-checked="{{ $reviewEnabled ? 'true' : 'false' }}"
                    class="min-h-[44px] px-4 rounded-xl border text-sm font-semibold {{ $reviewEnabled ? 'border-success-200 bg-success-50 text-success-700' : 'border-stone-200 text-stone-600' }}">
                Review new listings: {{ $reviewEnabled ? 'On' : 'Off' }}
            </button>
        </div>
    </div>

    {{-- Authenticity seals: what buyers see when they scan a product's QR code --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 mb-5 flex flex-col sm:flex-row sm:items-center gap-3">
        <div class="flex items-start gap-3 flex-1 min-w-0">
            <div class="w-9 h-9 rounded-xl bg-success-50 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-semibold text-stone-800">Authenticity seals</p>
                <p class="text-xs text-stone-500">
                    @if($pendingSeals > 0)
                        {{ $pendingSeals }} {{ Str::plural('product', $pendingSeals) }} still show <strong>Verification Pending</strong> when their QR code is scanned.
                    @else
                        Every product's QR code shows <strong>Authenticity Verified</strong>.
                    @endif
                </p>
            </div>
        </div>
        @if($bulkReady > 0)
            <button wire:click="verifyAllFromVerifiedSellers"
                    wire:confirm="Verify the authenticity seal of {{ $bulkReady }} {{ Str::plural('product', $bulkReady) }} from LGU-verified sellers?"
                    wire:loading.attr="disabled" wire:target="verifyAllFromVerifiedSellers"
                    class="shrink-0 inline-flex items-center justify-center gap-1.5 min-h-[44px] px-4 rounded-xl bg-success-600 text-white text-sm font-semibold hover:bg-success-700 transition-colors disabled:opacity-60">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                Verify all from LGU-verified sellers ({{ $bulkReady }})
            </button>
        @endif
    </div>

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
        <select wire:model.live="sealFilter" aria-label="Filter by seal"
                class="bg-white border border-stone-200 rounded-xl px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            <option value="">All seals</option>
            <option value="pending">Seal pending</option>
            <option value="verified">Seal verified</option>
        </select>
        <select wire:model.live="listing" aria-label="Filter by listing review"
                class="bg-white border border-stone-200 rounded-xl px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            <option value="">All listings</option>
            <option value="pending">Waiting for review</option>
            <option value="rejected">Not approved</option>
            <option value="flagged">Needs attention</option>
            <option value="feedback">Hidden by a bad review</option>
        </select>
        <select wire:model.live="stock" aria-label="Filter by stock"
                class="bg-white border border-stone-200 rounded-xl px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            <option value="">All stock levels</option>
            <option value="low">Low stock (1–{{ \App\Services\Inventory::LOW_STOCK }})</option>
            <option value="out">Out of stock</option>
        </select>
        @if($search)
            <p class="text-xs text-stone-400">
                Results for <span class="font-semibold text-stone-600">"{{ $search }}"</span>
                <button wire:click="$set('search', '')" class="ml-1.5 text-brand-500 hover:text-brand-600 font-semibold transition-colors">Clear</button>
            </p>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100 transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,listing,stock,sealFilter,gotoPage,nextPage,previousPage">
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
                        <p class="text-xs text-stone-400 mt-0.5">{{ $product->seller->business_name ?? $product->seller->user->name }}</p>
                        <x-admin.listing-controls :product="$product" :duplicates="$duplicates" :rejecting-id="$rejectingId" />
                        <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                            <span class="text-[11px] font-semibold border {{ $stockStyle }} px-1.5 py-0.5 rounded-full">{{ $stock }} in stock</span>
                            <button wire:click="toggleFeatured({{ $product->id }})"
                                    class="text-[11px] font-semibold px-1.5 py-0.5 rounded-xl border transition-all
                                           {{ $product->featured ? 'bg-warning-50 border-warning-200 text-warning-700' : 'border-stone-200 text-stone-400 hover:border-stone-300' }}">
                                ★ {{ $product->featured ? 'Featured' : 'Feature' }}
                            </button>
                            @php $sealed = $product->authenticitySeal?->isVerified(); @endphp
                            <button wire:click="toggleSeal({{ $product->id }})"
                                    @if($sealed) wire:confirm="Revoke the authenticity seal of &quot;{{ $product->name_en }}&quot;?" @endif
                                    wire:loading.attr="disabled" wire:target="toggleSeal({{ $product->id }})"
                                    class="text-[11px] font-semibold px-1.5 py-0.5 rounded-xl border transition-all disabled:opacity-60
                                           {{ $sealed ? 'bg-success-50 border-success-200 text-success-700' : 'border-stone-200 text-stone-500 hover:border-success-300 hover:text-success-700' }}">
                                {{ $sealed ? '✓ Seal verified' : 'Verify seal' }}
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
        <div class="hidden md:block overflow-x-auto transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,listing,stock,sealFilter,gotoPage,nextPage,previousPage">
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
                                            <p class="text-[11px] text-stone-400">{{ $product->category->name_en }}</p>
                                        @endif
                                        <x-admin.listing-controls :product="$product" :duplicates="$duplicates" :rejecting-id="$rejectingId" />
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-stone-700 text-xs font-medium">{{ $product->seller->business_name ?? $product->seller->user->name }}<br><span class="text-stone-400 font-normal">{{ $product->seller->user->name }}</span></td>
                            <td class="px-5 py-3.5 text-right font-bold text-stone-900 text-sm"><x-ui.price :amount="$product->price" /></td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $stockStyle }}">{{ $stock }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @php $sealed = $product->authenticitySeal?->isVerified(); @endphp
                                <button wire:click="toggleSeal({{ $product->id }})"
                                        @if($sealed) wire:confirm="Revoke the authenticity seal of &quot;{{ $product->name_en }}&quot;? Scanning its QR code will show Verification Pending again." @endif
                                        wire:loading.attr="disabled" wire:target="toggleSeal({{ $product->id }})"
                                        title="{{ $sealed ? 'Verified ' . $product->authenticitySeal->verified_at->format('M d, Y') . ' — click to revoke' : 'Not verified yet — scanning the QR shows Verification Pending' }}"
                                        class="inline-flex items-center gap-1 text-xs px-3 py-1.5 rounded-xl border font-medium transition-all disabled:opacity-60
                                               {{ $sealed
                                                   ? 'bg-success-50 text-success-700 border-success-200 hover:bg-success-100'
                                                   : 'border-stone-200 text-stone-500 hover:text-success-700 hover:border-success-300 hover:bg-success-50' }}">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    {{ $sealed ? 'Verified' : 'Verify' }}
                                </button>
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
