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
        .brand-panel {
            background: linear-gradient(150deg, #9a3412 0%, #ea580c 45%, #d97706 100%);
        }
        .dot-grid {
            background-image: radial-gradient(circle, rgba(255,255,255,0.18) 1.5px, transparent 1.5px);
            background-size: 22px 22px;
        }
    </style>
</head>
<body class="h-full font-sans antialiased">

<div class="min-h-screen flex">

    {{-- ── LEFT: Brand Panel (lg+) ── --}}
    <aside class="hidden lg:flex lg:w-[42%] xl:w-[38%] brand-panel flex-col justify-between overflow-hidden sticky top-0 h-screen shrink-0 relative">

        {{-- Dot grid texture --}}
        <div class="absolute inset-0 dot-grid pointer-events-none"></div>

        {{-- Top: Wordmark --}}
        <div class="relative z-10 p-10 pb-0">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                <div class="w-10 h-10 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center transition group-hover:bg-white/30">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <span class="text-xl font-bold text-white tracking-tight leading-none">
                    Smart<span class="text-orange-200/80">Market</span>
                </span>
            </a>
        </div>

        {{-- Middle: Hero --}}
        <div class="relative z-10 px-10 py-6">
            <p class="text-orange-200 text-[11px] font-bold uppercase tracking-[0.18em] mb-4">
                Carcanmadcarlan · Surigao del Sur
            </p>
            <h2 class="text-3xl xl:text-[2.25rem] font-bold text-white leading-[1.2] mb-5">
                Your local market,<br>online.
            </h2>
            <p class="text-white/65 text-sm leading-relaxed mb-8 max-w-[280px]">
                Fresh produce, handcrafted goods, and authentic delicacies — straight from local farmers and artisans.
            </p>

            <ul class="space-y-3">
                <li class="flex items-start gap-2.5 text-white/85 text-sm">
                    <svg class="w-4 h-4 text-orange-200 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Farm-fresh produce, harvested to order
                </li>
                <li class="flex items-start gap-2.5 text-white/85 text-sm">
                    <svg class="w-4 h-4 text-orange-200 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Authentic handicrafts by local artisans
                </li>
                <li class="flex items-start gap-2.5 text-white/85 text-sm">
                    <svg class="w-4 h-4 text-orange-200 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    LGU-verified sellers you can trust
                </li>
                <li class="flex items-start gap-2.5 text-white/85 text-sm">
                    <svg class="w-4 h-4 text-orange-200 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Secure GCash payments via PayMongo
                </li>
            </ul>
        </div>

        {{-- Bottom: Stats --}}
        <div class="relative z-10 px-10 py-8 border-t border-white/15">
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <p class="text-2xl font-bold text-white">50+</p>
                    <p class="text-white/50 text-[11px] mt-0.5 font-medium">Sellers</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-white">200+</p>
                    <p class="text-white/50 text-[11px] mt-0.5 font-medium">Products</p>
                </div>
                <div>
                    <p class="text-2xl font-bold text-white">10</p>
                    <p class="text-white/50 text-[11px] mt-0.5 font-medium">Barangays</p>
                </div>
            </div>
        </div>
    </aside>

    {{-- ── RIGHT: Form Panel ── --}}
    <main class="flex-1 bg-white flex flex-col min-h-screen">

        {{-- Mobile logo --}}
        <div class="lg:hidden px-6 pt-7 pb-3 border-b border-stone-100">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2">
                <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center shadow-sm">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <span class="text-lg font-bold text-stone-800">Smart<span class="text-orange-600">Market</span></span>
            </a>
        </div>

        {{-- Form content --}}
        <div class="flex-1 flex flex-col justify-center px-6 py-10 sm:px-10 lg:px-14 xl:px-20">
            <div class="w-full max-w-[440px] mx-auto lg:mx-0">
                {{ $slot }}
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-5 lg:px-14 xl:px-20">
            <p class="text-xs text-stone-400 text-center lg:text-left">
                &copy; {{ date('Y') }} Smart Market &middot; Surigao del Sur
            </p>
        </div>
    </main>

</div>

@livewireScripts
</body>
</html>
