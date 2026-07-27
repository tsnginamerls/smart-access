<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Welcome' }} — Smart Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="h-full bg-gradient-to-br from-orange-50 via-amber-50/40 to-stone-100 font-sans antialiased">
    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">

        {{-- Brand / Logo --}}
        <div class="sm:mx-auto sm:w-full sm:max-w-md text-center mb-8">
            @if(file_exists(public_path('images/logo.png')) || file_exists(public_path('images/logo.svg')))
                <a href="{{ route('home') }}" class="inline-block">
                    <img src="{{ asset(file_exists(public_path('images/logo.svg')) ? 'images/logo.svg' : 'images/logo.png') }}"
                         alt="Smart Market"
                         class="h-14 w-auto mx-auto object-contain">
                </a>
            @else
                <a href="{{ route('home') }}" class="inline-flex flex-col items-center gap-2">
                    <div class="w-12 h-12 bg-orange-600 rounded-2xl flex items-center justify-center shadow-lg">
                        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                    <span class="text-2xl font-bold text-stone-800">Smart<span class="text-orange-600">Market</span></span>
                </a>
                <p class="text-stone-500 text-sm mt-1.5">Surigao del Sur</p>
            @endif
        </div>

        {{-- Auth Card --}}
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white rounded-2xl border border-stone-200 shadow-xl overflow-hidden">
                <div class="h-1 bg-gradient-to-r from-orange-500 to-amber-400"></div>
                <div class="py-9 px-8">
                    {{ $slot }}
                </div>
            </div>
            <p class="text-center text-xs text-stone-400 mt-6">
                &copy; {{ date('Y') }} Smart Market &middot; Surigao del Sur
            </p>
        </div>

    </div>
    @livewireScripts
</body>
</html>
