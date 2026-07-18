<x-layouts.dashboard title="Market Trends">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>Trends & Growth Score</x-slot:heading>

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-sm text-stone-400 mb-6">
        <a href="{{ route('seller.dashboard') }}" class="hover:text-orange-600 transition-colors font-medium">Dashboard</a>
        <svg class="w-3.5 h-3.5 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-700 font-semibold">Trends & Growth Score</span>
    </nav>

    <livewire:seller-trends />
</x-layouts.dashboard>
