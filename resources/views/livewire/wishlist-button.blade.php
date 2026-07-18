<button wire:click="toggle"
        wire:loading.attr="disabled"
        title="{{ $wishlisted ? 'Remove from wishlist' : 'Save to wishlist' }}"
        class="group relative p-3 rounded-full transition-all active:scale-90 min-h-[44px] min-w-[44px] flex items-center justify-center
               {{ $wishlisted
                   ? 'bg-red-50 text-red-500 hover:bg-red-100'
                   : 'bg-white/80 text-stone-400 hover:bg-red-50 hover:text-red-500 backdrop-blur-sm' }}">
    <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="{{ $wishlisted ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
    </svg>
    <div wire:loading class="absolute inset-0 flex items-center justify-center">
        <svg class="animate-spin w-4 h-4 text-red-400" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
        </svg>
    </div>
</button>
