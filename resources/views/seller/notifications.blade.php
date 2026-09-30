<x-layouts.dashboard :title="__('seller.notif_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">{{ __('seller.notif_page_title') }}</h1>
            <p class="text-sm text-stone-500 mt-0.5">{{ __('seller.notif_page_subtitle') }}</p>
        </div>
    </x-slot:heading>

    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <livewire:seller-notifications />
        </div>
    </div>
</x-layouts.dashboard>
