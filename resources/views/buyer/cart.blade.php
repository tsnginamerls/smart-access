<x-layouts.app :title="__('buyer.checkout_page_title')">
    <div class="max-w-2xl mx-auto px-4 py-6">
        {{-- Compact top bar, TikTok-checkout style --}}
        <div class="flex items-center justify-between mb-5">
            <a href="{{ route('catalog') }}"
               class="inline-flex items-center gap-1.5 min-h-[44px] text-sm text-stone-500 hover:text-brand-600 font-medium transition-colors group">
                <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                {{ __('buyer.continue_shopping') }}
            </a>
            <h1 class="text-base font-bold text-stone-800">{{ __('buyer.checkout_page_title') }}</h1>
        </div>

        <livewire:buyer-cart />
    </div>
</x-layouts.app>
