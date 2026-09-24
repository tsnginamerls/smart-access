<x-layouts.app title="Products">
    {{-- Idea #9: see home.blade.php for the full explanation — this opts
         the catalog page into the same cross-document view transition as
         the homepage and product detail page. --}}
    @push('head')
    <style>
        @view-transition { navigation: auto; }
    </style>
    @endpush

    {{-- Page Header --}}
    <div class="bg-gradient-to-b from-orange-50 to-stone-50 border-b border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <nav class="flex items-center gap-1.5 text-xs text-stone-400 mb-4">
                <a href="{{ route('home') }}" class="hover:text-orange-600 transition-colors">{{ __('catalog.breadcrumb_home') }}</a>
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-stone-600 font-medium">{{ __('catalog.breadcrumb_products') }}</span>
            </nav>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-stone-800 leading-tight">
                        {{ __('catalog.heading') }}
                    </h1>
                    <p class="text-stone-500 text-sm mt-1.5">{{ __('catalog.subtitle') }}</p>
                </div>
                @auth
                    @if(auth()->user()->isBuyer())
                        <a href="{{ route('buyer.cart') }}" class="inline-flex items-center gap-2 bg-orange-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            {{ __('catalog.view_cart') }}
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </div>

    {{-- Product Grid --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <livewire:product-grid />
    </div>
</x-layouts.app>
