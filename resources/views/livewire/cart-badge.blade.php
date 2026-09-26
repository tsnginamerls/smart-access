@if($floating)
    {{-- Floating cart button — mirrors the FAQ Help widget exactly: a round
         button fixed to the bottom-right corner, panel sliding up from it.
         Sits beside the Help widget's button (same bottom offset, shifted
         left) rather than stacked above it — both offsets use the Tailwind
         rem spacing scale (not raw px) so the gap stays correct even when
         the text-size accessibility toggle scales the root font-size.
         Keeping both buttons in one row (instead of a tall stacked column)
         means they only ever block a slim strip near the bottom of the
         screen, not ~160px of whatever page content happens to scroll
         underneath on a shorter phone screen. On a mouse/trackpad, hovering
         the button opens the preview automatically; on touch, hover doesn't
         fire, so a tap toggles it instead. --}}
    <div x-data="{ open: false, canHover: window.matchMedia('(hover: hover) and (pointer: fine)').matches }"
         @mouseenter="if (canHover) open = true"
         @mouseleave="if (canHover) open = false"
         @click.outside="open = false" @keydown.escape.window="open = false"
         class="fixed bottom-24 right-24 z-40">
        <div x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95 translate-y-4"
             class="absolute bottom-16 right-0 w-[340px] max-w-[calc(100vw-2.5rem)] max-h-[70vh] bg-white rounded-2xl shadow-2xl border border-stone-200 flex flex-col overflow-hidden origin-bottom-right">

            <div class="shrink-0 bg-orange-600 text-white px-4 py-3.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-bold text-sm leading-tight">Your Cart</p>
                    <p class="text-orange-100 text-xs mt-0.5">
                        {{ $count > 0 ? $count . ' ' . Str::plural('item', $count) : 'Nothing added yet' }}
                    </p>
                </div>
                <button type="button" @click="open = false" class="shrink-0 text-white/80 hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto">
                @if($items->isEmpty())
                    <div class="px-4 py-10 text-center">
                        <div class="w-12 h-12 rounded-full bg-stone-100 flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <p class="text-sm font-medium text-stone-500">Your cart is empty</p>
                    </div>
                @else
                    <div class="divide-y divide-stone-50">
                        @foreach($items as $item)
                            <div class="flex items-center gap-3 px-4 py-3">
                                <div class="w-12 h-12 rounded-lg overflow-hidden bg-stone-100 shrink-0">
                                    @if($item->product?->thumbnail)
                                        <img src="{{ storage_url($item->product->thumbnail) }}"
                                             alt="{{ $item->product?->name_en }}"
                                             class="w-full h-full object-cover" loading="lazy" decoding="async">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-lg">🛍️</div>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-semibold text-stone-800 truncate">
                                        {{ $item->product?->name_bisaya ?: $item->product?->name_en ?? 'Product' }}
                                    </p>
                                    @if($item->variant)
                                        <p class="text-[11px] text-stone-400 truncate">{{ $item->variant->label }}</p>
                                    @endif
                                    <p class="text-[11px] text-stone-400 mt-0.5">{{ $item->qty }} × ₱{{ number_format($item->effectivePrice(), 2) }}</p>
                                </div>
                                <span class="text-xs font-bold text-orange-600 shrink-0">₱{{ $item->subtotal }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Footer — this is the one, explicit place to actually go place the order --}}
            @if($items->isNotEmpty())
                <div class="shrink-0 px-4 py-3.5 border-t border-stone-100 bg-stone-50/60">
                    <div class="flex items-center justify-between mb-3">
                        <span class="text-xs font-semibold text-stone-500">Total</span>
                        <span class="text-base font-bold text-orange-600">₱{{ number_format($total, 2) }}</span>
                    </div>
                    <a href="{{ route('buyer.cart') }}"
                       class="block w-full text-center bg-orange-600 text-white text-sm font-semibold py-2.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all shadow-sm shadow-orange-200">
                        View Cart &amp; Checkout
                    </a>
                </div>
            @endif
        </div>

        <button type="button" @click="open = !open" data-cart-icon="floating"
                class="relative w-14 h-14 rounded-full bg-orange-600 text-white shadow-lg shadow-orange-600/30 flex items-center justify-center hover:bg-orange-700 active:scale-95 transition-all"
                title="Your Cart" aria-label="Your Cart" :aria-expanded="open.toString()">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            @if($count > 0)
                <span class="absolute -top-1 -right-1 min-w-[20px] h-[20px] bg-white text-orange-600 text-[11px] font-bold rounded-full flex items-center justify-center px-1 border-2 border-orange-600">
                    {{ $count > 99 ? '99+' : $count }}
                </span>
            @endif
        </button>
    </div>
@else
    {{-- Plain nav icon + count badge — a quick link straight to the cart page;
         the floating button above is where the preview lives. --}}
    <a href="{{ route('buyer.cart') }}" data-cart-icon="nav"
       class="relative p-2 rounded-lg text-stone-500 hover:text-orange-600 hover:bg-orange-50 transition-colors"
       title="Your Cart">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        @if($count > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-orange-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">
                {{ $count > 99 ? '99+' : $count }}
            </span>
        @endif
    </a>
@endif
