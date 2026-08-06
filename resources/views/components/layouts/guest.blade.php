<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Welcome' }} — Smart Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        [x-cloak] { display: none !important; }
        body {
            background: linear-gradient(135deg, #6b1809 0%, #b83208 55%, #d97706 100%);
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased">

    <div class="min-h-screen flex items-center justify-center p-4 py-10">
        <div class="w-full max-w-[440px]">

            {{-- Card --}}
            <div class="bg-white rounded-2xl overflow-hidden"
                 style="box-shadow: 0 24px 64px rgba(0,0,0,0.35), 0 4px 16px rgba(0,0,0,0.2);">
                {{-- Accent stripe --}}
                <div style="height:3px;background:linear-gradient(90deg,#7f1d1d,#ea580c,#d97706,#0d9488)"></div>
                {{-- Content --}}
                <div class="px-8 py-8">
                    {{ $slot }}
                </div>
            </div>

            {{-- Back link --}}
            <p class="text-center mt-5">
                <a href="{{ route('home') }}"
                   class="text-white/50 hover:text-white/80 text-xs transition-colors">
                    ← Back to Smart Market
                </a>
            </p>
        </div>
    </div>

    @livewireScripts
</body>
</html>
