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
            background: linear-gradient(150deg, #9a3412 0%, #ea580c 50%, #d97706 100%);
        }
        .dot-grid {
            background-image: radial-gradient(circle, rgba(255,255,255,0.15) 1.5px, transparent 1.5px);
            background-size: 24px 24px;
        }
        /* Organic shape divider between the two panels */
        .brand-wave {
            position: absolute;
            right: -1px;
            top: 0;
            height: 100%;
            width: 48px;
        }
    </style>
</head>
<body class="h-full font-sans antialiased">

<div class="min-h-screen flex">

    {{-- ── LEFT: Brand Panel ── --}}
    <aside class="hidden lg:flex lg:w-[44%] xl:w-[40%] brand-panel flex-col justify-between overflow-hidden sticky top-0 h-screen shrink-0 relative">

        <div class="absolute inset-0 dot-grid pointer-events-none opacity-60"></div>

        {{-- Logo --}}
        <div class="relative z-10 p-10 pb-0">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                <div class="w-10 h-10 bg-white/20 backdrop-blur rounded-xl flex items-center justify-center ring-1 ring-white/10 transition group-hover:bg-white/30">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <span class="text-xl font-bold text-white tracking-tight leading-none">
                    Smart<span class="text-orange-200/75">Market</span>
                </span>
            </a>
        </div>

        {{-- Hero copy --}}
        <div class="relative z-10 px-10 py-8">
            <p class="text-orange-200/80 text-[11px] font-bold uppercase tracking-[0.2em] mb-5">
                Carcanmadcarlan · Surigao del Sur
            </p>
            <h2 class="text-[2rem] xl:text-[2.4rem] font-bold text-white leading-[1.15] mb-4">
                Your local<br>market, online.
            </h2>
            <p class="text-white/60 text-[0.875rem] leading-relaxed mb-9 max-w-[270px]">
                Fresh produce, handcrafted goods, and authentic delicacies — straight from local farmers and artisans.
            </p>

            <ul class="space-y-3.5">
                <li class="flex items-center gap-3 text-white/80 text-[0.8125rem]">
                    <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white/15 shrink-0">
                        <svg class="w-3 h-3 text-orange-200" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </span>
                    Farm-fresh produce, harvested to order
                </li>
                <li class="flex items-center gap-3 text-white/80 text-[0.8125rem]">
                    <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white/15 shrink-0">
                        <svg class="w-3 h-3 text-orange-200" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </span>
                    Authentic handicrafts by local artisans
                </li>
                <li class="flex items-center gap-3 text-white/80 text-[0.8125rem]">
                    <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white/15 shrink-0">
                        <svg class="w-3 h-3 text-orange-200" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </span>
                    LGU-verified sellers you can trust
                </li>
                <li class="flex items-center gap-3 text-white/80 text-[0.8125rem]">
                    <span class="flex items-center justify-center w-5 h-5 rounded-full bg-white/15 shrink-0">
                        <svg class="w-3 h-3 text-orange-200" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                        </svg>
                    </span>
                    Secure GCash payments via PayMongo
                </li>
            </ul>
        </div>

        {{-- Stats --}}
        <div class="relative z-10 px-10 py-7 border-t border-white/10">
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <p class="text-[1.6rem] font-black text-white leading-none">50+</p>
                    <p class="text-white/45 text-[11px] mt-1 font-medium tracking-wide">Sellers</p>
                </div>
                <div>
                    <p class="text-[1.6rem] font-black text-white leading-none">200+</p>
                    <p class="text-white/45 text-[11px] mt-1 font-medium tracking-wide">Products</p>
                </div>
                <div>
                    <p class="text-[1.6rem] font-black text-white leading-none">10</p>
                    <p class="text-white/45 text-[11px] mt-1 font-medium tracking-wide">Barangays</p>
                </div>
            </div>
        </div>
    </aside>

    {{-- ── RIGHT: Form Panel ── --}}
    <main class="flex-1 bg-white flex flex-col min-h-screen">

        {{-- Mobile header --}}
        <div class="lg:hidden flex items-center justify-between px-5 pt-5 pb-4 border-b border-stone-100">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <span class="text-base font-bold text-stone-900">Smart<span class="text-orange-600">Market</span></span>
            </a>
        </div>

        {{-- Form content — anchored to upper-third, not true-center --}}
        <div class="flex-1 flex flex-col px-6 sm:px-10 lg:px-14 xl:px-16"
             style="padding-top: clamp(2.5rem, 8%, 5rem); padding-bottom: 2.5rem;">
            <div class="w-full max-w-[420px] mx-auto lg:mx-0">
                {{ $slot }}
            </div>
        </div>

        {{-- Footer --}}
        <div class="px-6 py-4 lg:px-14 xl:px-16 border-t border-stone-50">
            <p class="text-[11px] text-stone-400 text-center lg:text-left tracking-wide">
                &copy; {{ date('Y') }} Smart Market &middot; Surigao del Sur, Philippines
            </p>
        </div>
    </main>

</div>

@livewireScripts
</body>
</html>
