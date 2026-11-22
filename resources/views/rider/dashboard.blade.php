<x-layouts.dashboard title="Rider Dashboard">
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">{{ __('delivery.rider_dashboard') }}</h1>
            <p class="text-sm text-stone-500 mt-0.5">{{ __('delivery.rider_dashboard_sub') }}</p>
        </div>
    </x-slot:heading>
    <livewire:rider-dashboard />

    {{-- Riders have no Settings page, so their own details and Language
         choice live here (below the deliveries, which matter more day to day). --}}
    <div id="my-account" class="mt-6 lg:max-w-2xl scroll-mt-24">
        <livewire:account-details-form />
    </div>
    <x-language-card class="mt-6 lg:max-w-md" />
    <x-install-app class="mt-5 lg:max-w-md" />
</x-layouts.dashboard>
