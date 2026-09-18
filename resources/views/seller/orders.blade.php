<x-layouts.dashboard :title="__('seller.orders_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">{{ __('seller.orders_heading') }}</h1>
            <p class="text-sm text-stone-500 mt-0.5">{{ __('seller.orders_subtitle') }}</p>
        </div>
    </x-slot:heading>
    <livewire:seller-orders />
</x-layouts.dashboard>
