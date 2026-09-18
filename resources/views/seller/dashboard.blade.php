<x-layouts.dashboard :title="__('seller.dashboard_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">{{ __('seller.dashboard_heading') }}</h1>
            <p class="text-sm text-stone-500 mt-0.5">{{ __('seller.dashboard_subtitle') }}</p>
        </div>
    </x-slot:heading>
    <livewire:seller-dashboard />
</x-layouts.dashboard>
