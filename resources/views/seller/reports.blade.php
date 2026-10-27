<x-layouts.dashboard :title="__('reports.page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">{{ __('reports.page_title') }}</h1>
            <p class="text-xs text-stone-400 mt-0.5">{{ __('reports.page_subtitle') }}</p>
        </div>
    </x-slot:heading>

    <x-seller.monthly-report-card :seller="auth()->user()->seller" class="mb-5" />

    <livewire:seller-reports />
</x-layouts.dashboard>
