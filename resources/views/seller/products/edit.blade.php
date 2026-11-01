<x-layouts.dashboard :title="__('seller.edit_product_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>{{ __('seller.edit_product_heading') }}</x-slot:heading>

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-sm text-stone-400 mb-6 overflow-x-auto pb-0.5 flex-nowrap">
        <a href="{{ route('seller.dashboard') }}" class="sm-hit hover:text-brand-600 transition-colors font-medium whitespace-nowrap">{{ __('seller.breadcrumb_dashboard') }}</a>
        <svg class="w-3.5 h-3.5 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('seller.products') }}" class="sm-hit hover:text-brand-600 transition-colors font-medium whitespace-nowrap">{{ __('seller.my_products') }}</a>
        <svg class="w-3.5 h-3.5 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-700 font-semibold whitespace-nowrap">{{ __('seller.edit_product_heading') }}</span>
    </nav>

    <livewire:seller-product-form :product-id="request()->route('product')" />
</x-layouts.dashboard>
