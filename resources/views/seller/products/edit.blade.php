<x-layouts.dashboard title="Edit Product">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>Edit Product</x-slot:heading>

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-sm text-stone-400 mb-6 overflow-x-auto pb-0.5 flex-nowrap">
        <a href="{{ route('seller.dashboard') }}" class="hover:text-orange-600 transition-colors font-medium whitespace-nowrap">Dashboard</a>
        <svg class="w-3.5 h-3.5 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('seller.products') }}" class="hover:text-orange-600 transition-colors font-medium whitespace-nowrap">My Products</a>
        <svg class="w-3.5 h-3.5 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-700 font-semibold whitespace-nowrap">Edit Product</span>
    </nav>

    <livewire:seller-product-form :product-id="request()->route('product')" />
</x-layouts.dashboard>
