<a href="{{ route('buyer.cart') }}"
   class="relative p-2 rounded-lg text-stone-500 hover:text-orange-600 hover:bg-orange-50 transition-colors">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
    </svg>
    @if($count > 0)
        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-orange-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">
            {{ $count > 99 ? '99+' : $count }}
        </span>
    @endif
</a>
