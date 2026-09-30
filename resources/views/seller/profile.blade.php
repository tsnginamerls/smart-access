<x-layouts.dashboard :title="__('seller.profile_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>{{ __('seller.my_profile') }}</x-slot:heading>

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-sm text-stone-400 mb-6">
        <a href="{{ route('seller.dashboard') }}" class="hover:text-orange-600 transition-colors font-medium">{{ __('seller.breadcrumb_dashboard') }}</a>
        <svg class="w-3.5 h-3.5 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-700 font-semibold">{{ __('seller.my_profile') }}</span>
    </nav>

    <livewire:seller-profile-form />

    <div class="mt-5">
        <livewire:seller-followers-list />
    </div>
</x-layouts.dashboard>
