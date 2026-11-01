<x-layouts.dashboard :title="__('seller.trends_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>{{ __('seller.trends_breadcrumb_heading') }}</x-slot:heading>

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-sm text-stone-400 mb-6">
        <a href="{{ route('seller.dashboard') }}" class="sm-hit hover:text-brand-600 transition-colors font-medium">{{ __('seller.breadcrumb_dashboard') }}</a>
        <svg class="w-3.5 h-3.5 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-700 font-semibold">{{ __('seller.trends_breadcrumb_heading') }}</span>
    </nav>

    <x-seller.monthly-report-card :seller="auth()->user()->seller" class="mb-5" />

    <livewire:seller-trends />
</x-layouts.dashboard>
