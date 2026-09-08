<div>
    @if($items->isEmpty())
        <div class="text-center py-20">
            <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg class="w-10 h-10 text-red-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </div>
            <p class="text-stone-600 font-semibold text-lg mb-1">Your wishlist is empty</p>
            <p class="text-stone-400 text-sm mb-6">Save products you love by tapping the heart icon</p>
            <a href="{{ route('catalog') }}"
               class="inline-flex items-center gap-2 bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 transition-colors text-sm">
                Browse Products
            </a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($items as $item)
                @php $product = $item->product; @endphp
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md transition-all group flex flex-col">
                    <a href="{{ route('products.show', $product) }}" class="relative block">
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
                        @if($product->stock <= 0)
                            <div class="absolute inset-0 bg-stone-900/40 flex items-center justify-center">
                                <span class="bg-white/90 text-stone-700 text-xs font-bold px-3 py-1.5 rounded-full">Out of Stock</span>
                            </div>
                        @endif
                    </a>

                    <div class="p-3 sm:p-4 flex-1 flex flex-col">
                        <div class="flex-1">
                            <p class="text-xs text-stone-400 mb-0.5">
                                {{ $product->category->icon ?? '' }} {{ $product->category->name_en }}
                                · {{ $product->barangay->name }}
                            </p>
                            <a href="{{ route('products.show', $product) }}"
                               class="font-semibold text-stone-800 hover:text-orange-600 transition-colors leading-snug block mb-1">
                                {{ $product->name_en }}
                            </a>
                            @if($product->name_bisaya && $product->name_bisaya !== $product->name_en)
                                <p class="text-xs text-stone-400 italic mb-1">"{{ $product->name_bisaya }}"</p>
                            @endif
                            <p class="text-lg sm:text-xl font-bold text-orange-600">₱{{ number_format($product->price, 2) }}</p>
                        </div>

                        <div class="flex items-center gap-2 mt-4">
                            <a href="{{ route('products.show', $product) }}"
                               class="flex-1 text-center bg-orange-600 text-white font-semibold text-sm py-2.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all">
                                View Product
                            </a>
                            <button wire:click="remove({{ $product->id }})"
                                    wire:loading.attr="disabled"
                                    title="Remove from wishlist"
                                    class="p-2.5 rounded-xl border border-stone-200 text-stone-400 hover:text-red-500 hover:border-red-200 hover:bg-red-50 transition-all active:scale-95">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="text-center text-xs text-stone-400 mt-8">{{ $items->count() }} saved {{ Str::plural('item', $items->count()) }}</p>
    @endif
</div>
