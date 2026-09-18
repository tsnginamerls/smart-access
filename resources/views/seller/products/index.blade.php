<x-layouts.dashboard :title="__('seller.products_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>{{ __('seller.my_products') }}</x-slot:heading>
    <livewire:seller-products />
</x-layouts.dashboard>
