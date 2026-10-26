<x-layouts.dashboard :title="__('reputation.page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-sm font-bold text-stone-800 leading-none">{{ __('reputation.page_title') }}</h1>
            <p class="text-xs text-stone-400 mt-0.5">{{ __('reputation.page_subtitle') }}</p>
        </div>
    </x-slot:heading>

    <livewire:seller-reviews />
</x-layouts.dashboard>
