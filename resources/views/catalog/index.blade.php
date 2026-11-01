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
    <div class="bg-gradient-to-b from-brand-50 to-stone-50 border-b border-stone-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <nav class="flex items-center gap-1.5 text-xs text-stone-400 mb-4">
                <a href="{{ route('home') }}" class="sm-hit hover:text-brand-600 transition-colors">{{ __('catalog.breadcrumb_home') }}</a>
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-stone-600 font-medium">{{ __('catalog.breadcrumb_products') }}</span>
            </nav>
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-stone-800 leading-tight">
                    {{ __('catalog.heading') }}
                </h1>
                <p class="text-stone-500 text-sm mt-1.5">{{ __('catalog.subtitle') }}</p>
            </div>
        </div>
    </div>

    {{-- Product Grid --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <livewire:product-grid />
    </div>
</x-layouts.app>
