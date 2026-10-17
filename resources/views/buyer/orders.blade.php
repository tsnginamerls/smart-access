<x-layouts.app :title="__('buyer.my_orders_heading')">
    <div class="max-w-4xl mx-auto px-4 py-5 sm:py-8">
        {{-- One clean row: title + a compact Shop button (settings live under My Profile) --}}
        <div class="mb-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold text-stone-800 leading-tight">{{ __('buyer.my_orders_heading') }}</h1>
                <p class="text-stone-500 text-xs sm:text-sm mt-0.5">{{ __('buyer.my_orders_subtitle') }}</p>
            </div>
            <a href="{{ route('catalog') }}"
               class="shrink-0 inline-flex items-center gap-1.5 min-h-[44px] bg-brand-600 text-white rounded-xl px-3.5 py-2 text-sm font-semibold hover:bg-brand-700 active:scale-95 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                {{ __('buyer.shop_now') }}
            </a>
        </div>
        <livewire:buyer-orders />
    </div>
</x-layouts.app>
