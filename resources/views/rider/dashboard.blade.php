<x-layouts.dashboard title="Rider Dashboard">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">{{ __('delivery.rider_dashboard') }}</h1>
            <p class="text-sm text-stone-500 mt-0.5">{{ __('delivery.rider_dashboard_sub') }}</p>
        </div>
    </x-slot:heading>
    <livewire:rider-dashboard />
</x-layouts.dashboard>
