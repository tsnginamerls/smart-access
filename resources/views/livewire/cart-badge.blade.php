<div class="relative" x-data="{ hover: false }" @mouseenter="hover = true" @mouseleave="hover = false">
    {{-- The icon itself is the link — clicking anywhere on it goes straight
         to the real cart/checkout page. Hovering just peeks at what's inside. --}}
    <a href="{{ route('buyer.cart') }}"
       class="relative flex p-2 rounded-lg text-stone-500 hover:text-orange-600 hover:bg-orange-50 transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
        </svg>
        @if($count > 0)
            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-orange-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">
                {{ $count > 99 ? '99+' : $count }}
            </span>
        @endif
    </a>

    {{-- Floating view-only preview — no remove/checkout controls here on
         purpose; click the icon above for that. --}}
    <div x-show="hover" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-[320px] max-w-[calc(100vw-2rem)] bg-white border border-stone-200 rounded-2xl shadow-2xl z-50 origin-top-right overflow-hidden">

        <div class="flex items-center justify-between px-4 py-3.5 border-b border-stone-100">
            <p class="text-sm font-bold text-stone-800">Your Cart</p>
            @if($count > 0)
                <span class="text-[11px] font-semibold text-orange-600 bg-orange-50 px-2 py-0.5 rounded-full">{{ $count }} {{ Str::plural('item', $count) }}</span>
            @endif
        </div>

        @if($items->isEmpty())
            <div class="px-4 py-8 text-center">
                <div class="w-11 h-11 rounded-full bg-stone-100 flex items-center justify-center mx-auto mb-2.5">
                    <svg class="w-5 h-5 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </div>
                <p class="text-sm font-medium text-stone-500">Your cart is empty</p>
            </div>
        @else
            <div class="max-h-72 overflow-y-auto divide-y divide-stone-50">
                @foreach($items as $item)
                    <div class="flex items-center gap-3 px-4 py-3">
                        <div class="w-11 h-11 rounded-lg overflow-hidden bg-stone-100 shrink-0">
                            @if($item->product?->thumbnail)
                                <img src="{{ storage_url($item->product->thumbnail) }}"
                                     class="w-full h-full object-cover" loading="lazy" decoding="async">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-base">🛍️</div>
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

            <div class="flex items-center justify-between px-4 py-3 border-t border-stone-100 bg-stone-50/60">
                <span class="text-xs font-semibold text-stone-500">Total</span>
                <span class="text-base font-bold text-orange-600">₱{{ number_format($total, 2) }}</span>
            </div>
        @endif
    </div>
</div>
