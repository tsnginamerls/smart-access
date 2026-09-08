@php
    $site = \App\Models\SiteSetting::current();
@endphp
<x-layouts.app title="Barangays">
    <div class="max-w-7xl mx-auto px-4 py-8">

        {{-- Hero header --}}
        <div class="relative bg-gradient-to-br from-orange-600 to-orange-500 rounded-2xl px-6 py-10 mb-8 overflow-hidden">
            <div class="absolute inset-0 opacity-10">
                <svg class="w-full h-full" viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" fill="none">
                    <circle cx="350" cy="20" r="80" stroke="white" stroke-width="2" opacity="0.5"/>
                    <circle cx="50" cy="180" r="60" stroke="white" stroke-width="2" opacity="0.5"/>
                    <circle cx="200" cy="100" r="120" stroke="white" stroke-width="1" opacity="0.3"/>
                </svg>
            </div>
            <div class="relative text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-full mb-4 shadow-md">
                    @if($site->logo_path)
                        <img src="{{ $site->logoUrl() }}" alt="{{ $site->site_name }}" class="w-16 h-16 rounded-full object-cover">
                    @else
                        @if(file_exists(public_path('images/logo.svg')))
                            <img src="{{ asset('images/logo.svg') }}" alt="{{ $site->site_name }}" class="w-12 h-12 object-contain">
                        @else
                            @if(file_exists(public_path('images/logo.png')))
                                <img src="{{ asset('images/logo.png') }}" alt="{{ $site->site_name }}" class="w-12 h-12 object-contain">
                            @else
                                <svg class="w-8 h-8 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                            @endif
                        @endif
                    @endif
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-white mb-2">Shop by Barangay</h1>
                <p class="text-white/90 text-sm max-w-lg mx-auto drop-shadow">
                    Discover fresh, authentic products from local farmers and artisans across Carrascal, Cantilan, Madrid, Carmen &amp; Lanuza — direct from their barangay to your door.
                </p>
            </div>
        </div>

        <livewire:barangay-map />

        <div class="mt-10">
            <div class="flex items-center gap-3 mb-6">
                <h2 class="text-xl font-bold text-stone-800">All Barangays</h2>
                <div class="flex-1 h-px bg-stone-200"></div>
                <span class="text-xs text-stone-400 bg-stone-100 px-3 py-1 rounded-full font-medium">Browse by village</span>
            </div>
            <livewire:barangay-list />
        </div>
    </div>
</x-layouts.app>
