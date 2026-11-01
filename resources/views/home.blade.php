<x-layouts.app title="Home">

    {{-- Idea #9: cross-document View Transitions — clicking a product card
         morphs its image straight into the product page's hero image
         instead of a hard page-load flash. This is a same-origin
         full-page navigation (this layout never uses wire:navigate), so
         it needs the newer cross-document View Transitions API, not
         document.startViewTransition(). Chrome/Edge only; every other
         browser just ignores this at-rule and navigates normally — true
         no-JS graceful degradation, matching product-grid.blade.php's and
         catalog/show.blade.php's matching view-transition-name values. --}}
    @push('head')
    <style>
        @view-transition { navigation: auto; }
        @keyframes sm-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        .sm-float { animation: sm-float 6s ease-in-out infinite; }
        .sm-float-delay { animation-delay: -3s; }
        @media (prefers-reduced-motion: reduce) { .sm-float { animation: none; } }
    </style>
    @endpush

    @php
        // Panel feedback item 9: data-driven "Trending" products, additive
        // to (not a replacement for) the admin-curated Featured section
        // below. See Product::trending().
        $trending = \App\Models\Product::trending();

        // Real figures only (cached 10 minutes): no made-up numbers on the landing page.
        $towns = \App\Models\Seller::MUNICIPALITIES;
        $stats = \Illuminate\Support\Facades\Cache::remember('home:stats', now()->addMinutes(10), fn () => [
            'sellers' => \App\Models\Seller::where('lgu_verified', true)->whereHas('user')->count(),
            'products' => \App\Models\Product::listed()->count(),
            'categories' => \App\Models\Category::where('active', true)->count(),
        ]);
        $townCounts = \Illuminate\Support\Facades\Cache::remember('home:town-counts', now()->addMinutes(10), fn () => \App\Models\Product::listed()
            ->join('sellers', 'sellers.id', '=', 'products.seller_id')
            ->whereIn('sellers.municipality', $towns)
            ->groupBy('sellers.municipality')
            ->selectRaw('sellers.municipality as town, COUNT(*) as c')
            ->pluck('c', 'town')
            ->all());

        // Hero showcase (desktop): products buyers are looking at now, else featured ones with a photo.
        $showcase = $trending->filter(fn ($p) => $p->thumbnail)->take(3)->values();
        if ($showcase->count() < 3) {
            $showcase = \App\Models\Product::listed()->whereNotNull('thumbnail')
                ->orderByDesc('featured')->latest('id')->take(3)->get();
        }
        $showcase->loadMissing('seller');

        // One tone per town tile (design tokens only).
        $townTones = [
            'from-brand-500 to-brand-700', 'from-success-500 to-success-700', 'from-info-500 to-info-700',
            'from-warning-500 to-brand-600', 'from-danger-500 to-brand-700',
        ];
        $howSteps = [
            ['M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z', __('home.how_1_title'), __('home.how_1_body')],
            ['M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', __('home.how_2_title'), __('home.how_2_body')],
            ['M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', __('home.how_3_title'), __('home.how_3_body')],
        ];
        $whyCards = [
            ['M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'bg-success-50 text-success-600', __('home.why_1_title'), __('home.why_1_body')],
            ['M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z', 'bg-brand-50 text-brand-600', __('home.why_2_title'), __('home.why_2_body')],
            ['M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2', 'bg-info-50 text-info-600', __('home.why_3_title'), __('home.why_3_body')],
            ['M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0', 'bg-warning-50 text-warning-600', __('home.why_4_title'), __('home.why_4_body')],
        ];
    @endphp

    {{-- ── Hero ─────────────────────────────────────────────────────────── --}}
    <section class="relative overflow-hidden text-white" style="min-height: 92vh;">
        {{-- Background photo --}}
        <div class="absolute inset-0">
            {{-- WebP (84 KB on phones, 180 KB on desktop) instead of the 2.7 MB PNG; JPEG for old browsers. --}}
            <picture>
                <source type="image/webp" sizes="100vw"
                        srcset="{{ asset('images/hero-bg-960.webp') }} 960w, {{ asset('images/hero-bg-1920.webp') }} 1920w">
                <img loading="eager" fetchpriority="high" src="{{ asset('images/hero-bg.jpg') }}"
                     alt="Smart Market — {{ __('home.hero_headline_1') }} {{ __('home.hero_headline_2') }}"
                     width="1920" height="1080"
                     class="w-full h-full object-cover object-center" decoding="async">
            </picture>
            {{-- Warm, dark overlay for legible text, fading into the page below --}}
            <div class="absolute inset-0" style="background: linear-gradient(110deg, rgba(28, 12, 4, 0.9) 0%, rgba(28, 12, 4, 0.72) 45%, rgba(28, 12, 4, 0.35) 100%);"></div>
            <div class="absolute inset-0" style="background: radial-gradient(60% 50% at 15% 20%, rgba(249, 115, 22, 0.35) 0%, rgba(249, 115, 22, 0) 70%);"></div>
            <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-stone-950/60 to-transparent"></div>
        </div>

        <div class="relative w-full max-w-6xl mx-auto px-5 sm:px-10 grid lg:grid-cols-[1.15fr_0.85fr] gap-10 items-center"
             style="padding-top: 128px; padding-bottom: 120px;">
            <div class="max-w-xl">
                <span class="reveal inline-flex items-center gap-2 bg-white/10 text-white/90 text-xs font-semibold px-3.5 py-1.5 rounded-full mb-5 backdrop-blur-md border border-white/20">
                    <span class="w-2 h-2 rounded-full bg-success-400 shadow-[0_0_0_3px_rgba(52,211,153,0.25)]" aria-hidden="true"></span>
                    {{ __('home.hero_eyebrow') }}
                </span>

                <h1 class="font-extrabold tracking-tight leading-[1.05] mb-5"
                    style="font-size: clamp(2.4rem, 5.2vw, 4rem); text-shadow: 0 2px 24px rgba(0,0,0,0.35);">
                    {{ __('home.hero_headline_1') }}<br>
                    <span class="bg-gradient-to-r from-warning-300 via-brand-300 to-brand-400 bg-clip-text text-transparent">{{ __('home.hero_headline_2') }}</span>
                </h1>

                <p class="mb-7 leading-relaxed max-w-md text-white/80" style="font-size: 1.05rem;">
                    {{ __('home.hero_subtext') }}
                </p>

                {{-- Search straight from the hero --}}
                <form action="{{ route('catalog') }}" method="GET" role="search"
                      class="flex items-center gap-2 bg-white rounded-2xl p-1.5 pl-4 shadow-2xl shadow-black/30 max-w-lg">
                    <svg class="w-5 h-5 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <label for="hero-search" class="sr-only">{{ __('home.hero_search_button') }}</label>
                    <input id="hero-search" type="search" name="search" enterkeyhint="search"
                           placeholder="{{ __('home.hero_search_placeholder') }}"
                           class="flex-1 min-w-0 min-h-[44px] bg-transparent border-0 text-stone-800 placeholder:text-stone-400 text-sm sm:text-base focus:ring-0 focus:outline-none">
                    <button type="submit" class="min-h-[44px] px-5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-bold transition duration-150 shrink-0">
                        {{ __('home.hero_search_button') }}
                    </button>
                </form>

                {{-- Town shortcuts --}}
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="text-xs text-white/60 font-medium mr-0.5">{{ __('home.hero_popular') }}</span>
                    @foreach($towns as $town)
                        <a href="{{ route('catalog') }}?municipality={{ urlencode($town) }}"
                           class="inline-flex items-center min-h-[32px] px-3 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-xs font-semibold text-white backdrop-blur-sm transition duration-150">
                            📍 {{ $town }}
                        </a>
                    @endforeach
                </div>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="{{ route('catalog') }}"
                       class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 rounded-2xl bg-brand-500 hover:bg-brand-600 text-white font-bold shadow-lg shadow-brand-900/30 transition duration-150 active:scale-95">
                        {{ __('home.browse_products') }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                    <a href="{{ route('harvest.calendar') }}"
                       class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 rounded-2xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-semibold backdrop-blur-sm transition duration-150 active:scale-95">
                        🌾 {{ __('home.harvest_calendar') }}
                    </a>
                </div>
            </div>

            {{-- Showcase: real products, floating glass cards (desktop) --}}
            @if($showcase->count() >= 3)
                <div class="hidden lg:block relative h-[540px]" aria-label="{{ __('home.showcase_label') }}">
                    <span class="absolute -top-2 right-6 z-20 inline-flex items-center gap-1.5 rounded-full bg-white text-stone-800 text-xs font-bold px-3 py-1.5 shadow-lg">
                        🔥 {{ __('home.showcase_label') }}
                    </span>
                    @foreach($showcase as $i => $p)
                        @php
                            $pos = [
                                // Root font is 118%, so w-48 ≈ 226 px; cards ≈ 240 px tall.
                                'top-0 right-2 w-48 rotate-[3deg] z-10',
                                'top-[150px] left-2 w-48 -rotate-[4deg] z-0 sm-float-delay',
                                'bottom-0 right-24 w-48 rotate-[1deg] z-20',
                            ][$i];
                        @endphp
                        <a href="{{ route('products.show', $p) }}"
                           class="sm-float absolute {{ $pos }} block rounded-2xl bg-white/95 text-stone-800 p-2.5 shadow-2xl shadow-black/40 ring-1 ring-white/40 hover:scale-[1.03] transition-transform duration-200">
                            <img src="{{ storage_url($p->thumbnail) }}" alt="{{ $p->localized_name }}"
                                 class="w-full aspect-[4/3] object-cover rounded-xl" loading="lazy" decoding="async">
                            <div class="px-1 pt-2 pb-0.5">
                                <p class="text-sm font-bold truncate">{{ $p->localized_name }}</p>
                                <div class="flex items-center justify-between gap-2 mt-0.5">
                                    <span class="text-brand-600 font-extrabold text-sm"><x-ui.price :amount="$p->price" /></span>
                                    @if($p->seller?->municipality)
                                        <span class="text-[11px] text-stone-500 truncate">📍 {{ $p->seller->municipality }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- ── Live figures, overlapping the hero ───────────────────────────── --}}
    <section class="relative z-10 -mt-16 px-4">
        <div class="max-w-5xl mx-auto grid grid-cols-2 md:grid-cols-4 bg-white rounded-2xl shadow-xl shadow-stone-900/10 border border-stone-100 divide-x divide-y md:divide-y-0 divide-stone-100 overflow-hidden">
            @foreach([
                [$stats['sellers'], __('home.stat_sellers'), 'text-success-600'],
                [$stats['products'], __('home.stat_products'), 'text-brand-600'],
                [count($towns), __('home.stat_towns'), 'text-info-600'],
                [$stats['categories'], __('home.stat_categories'), 'text-warning-600'],
            ] as [$value, $label, $tone])
                <div class="p-4 sm:p-5 text-center">
                    <p class="text-2xl sm:text-3xl font-extrabold tracking-tight {{ $tone }}" data-count-target="{{ $value }}">{{ number_format($value) }}</p>
                    <p class="text-xs sm:text-sm text-stone-500 mt-0.5 leading-snug">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ── Featured Products ────────────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pt-14 pb-12">
        <div class="flex items-end justify-between gap-4 mb-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">⭐ {{ __('home.featured_products') }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-800">{{ __('home.featured_products_sub') }}</h2>
            </div>
            <a href="{{ route('catalog') }}" class="shrink-0 inline-flex items-center gap-1 min-h-[44px] text-sm font-semibold text-brand-600 hover:text-brand-700">
                {{ __('home.view_all') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <livewire:product-grid :featured="true" />
    </section>

    {{-- ── Shop by Town ─────────────────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pb-14">
        <div class="mb-6">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">📍 {{ __('home.shop_by_town') }}</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-800">{{ __('home.shop_by_town_sub') }}</h2>
        </div>
        <div class="flex lg:grid lg:grid-cols-5 gap-3 overflow-x-auto snap-x snap-mandatory pb-2 -mx-4 px-4 lg:mx-0 lg:px-0 lg:overflow-visible">
            @foreach($towns as $i => $town)
                @php $count = (int) ($townCounts[$town] ?? 0); @endphp
                <a href="{{ route('catalog') }}?municipality={{ urlencode($town) }}"
                   class="reveal group snap-start shrink-0 w-44 lg:w-auto relative overflow-hidden rounded-2xl p-4 min-h-[132px] flex flex-col justify-between text-white bg-gradient-to-br {{ $townTones[$i % count($townTones)] }} shadow-md hover:shadow-xl hover:-translate-y-0.5 transition duration-200">
                    <span class="absolute -right-6 -top-6 w-24 h-24 rounded-full bg-white/10" aria-hidden="true"></span>
                    <span class="absolute -right-2 bottom-2 text-5xl opacity-20 select-none" aria-hidden="true">📍</span>
                    <span class="relative text-lg font-extrabold leading-tight">{{ $town }}</span>
                    <span class="relative flex items-center justify-between text-xs font-semibold text-white/85">
                        {{ trans_choice('home.town_products', $count, ['count' => $count]) }}
                        <svg class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ── Trending Now (panel feedback item 9) ─────────────────────────── --}}
    @if($trending->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 pb-14">
            <div class="mb-5">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">🔥 {{ __('home.trending_now') }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-800">{{ __('home.trending_subtitle') }}</h2>
            </div>
            <div class="flex sm:grid sm:grid-cols-3 lg:grid-cols-6 gap-3 overflow-x-auto snap-x snap-mandatory pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:overflow-visible reveal-grid">
                @foreach($trending as $rank => $p)
                    <a href="{{ route('products.show', $p) }}"
                       class="reveal snap-start shrink-0 w-40 sm:w-auto bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-lg hover:-translate-y-0.5 transition duration-200 group">
                        @if($p->thumbnail)
                            {{-- Own box so image-fallback.js covers only the photo, never the name/price --}}
                            <div class="relative overflow-hidden">
                                <img src="{{ storage_url($p->thumbnail) }}" alt="{{ $p->localized_name }}" style="view-transition-name: product-image-{{ $p->id }}" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                <span class="absolute top-2 left-2 min-w-[28px] h-7 px-2 rounded-full bg-stone-900/80 text-white text-xs font-extrabold flex items-center justify-center backdrop-blur-sm">#{{ $rank + 1 }}</span>
                            </div>
                        @else
                            <div style="view-transition-name: product-image-{{ $p->id }}" class="w-full aspect-square bg-brand-50 flex items-center justify-center text-2xl">🛍️</div>
                        @endif
                        <div class="p-2.5">
                            <p class="text-xs font-semibold text-stone-700 truncate">{{ $p->localized_name }}</p>
                            <p class="text-brand-600 font-bold text-sm mt-0.5"><x-ui.price :amount="$p->price" /></p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ── How it works ─────────────────────────────────────────────────── --}}
    <section class="bg-gradient-to-b from-stone-50 to-white border-y border-stone-200 py-14">
        <div class="max-w-6xl mx-auto px-4">
            <div class="text-center max-w-2xl mx-auto mb-9">
                <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">{{ __('home.how_eyebrow') }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-800">{{ __('home.how_title') }}</h2>
            </div>
            <ol class="grid md:grid-cols-3 gap-4">
                @foreach($howSteps as $i => [$path, $title, $body])
                    <li class="reveal relative bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
                        <div class="flex items-center gap-3 mb-3">
                            <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-600 text-white flex items-center justify-center shadow-md shadow-brand-200" aria-hidden="true">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                            </span>
                            <span class="text-4xl font-extrabold text-stone-100 ml-auto select-none" aria-hidden="true">0{{ $i + 1 }}</span>
                        </div>
                        <h3 class="font-bold text-stone-800">{{ $title }}</h3>
                        <p class="text-sm text-stone-500 mt-1 leading-relaxed">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ── Recently Viewed (panel feedback item 7) ──────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pt-12" x-data="recentlyViewed()">
        <template x-if="loading">
            <div class="pb-2">
                <h2 class="text-xl font-bold text-stone-800 mb-5">{{ __('home.recently_viewed') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <template x-for="i in 6" :key="i">
                        <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                            <div class="w-full aspect-square bg-stone-100 shimmer"></div>
                            <div class="p-2 space-y-1.5">
                                <div class="h-3 bg-stone-100 rounded w-4/5 shimmer"></div>
                                <div class="h-3 bg-stone-100 rounded w-2/5 shimmer"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
        <template x-if="!loading && items.length > 0">
            <div class="pb-2">
                <h2 class="text-xl font-bold text-stone-800 mb-5">{{ __('home.recently_viewed') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 reveal-grid">
                    <template x-for="p in items" :key="p.id">
                        <a :href="'/products/' + p.id"
                           class="reveal bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition duration-200 group">
                            <template x-if="p.thumbnail">
                                {{-- Own box so image-fallback.js covers only the photo, never the name/price --}}
                                <div class="relative overflow-hidden">
                                    <img :src="p.thumbnail_url" :style="'view-transition-name: product-image-' + p.id" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                </div>
                            </template>
                            <template x-if="!p.thumbnail">
                                <div :style="'view-transition-name: product-image-' + p.id" class="w-full aspect-square bg-brand-50 flex items-center justify-center text-2xl">🛍️</div>
                            </template>
                            <div class="p-2">
                                <p class="text-xs font-semibold text-stone-700 truncate" x-text="p.name_bisaya || p.name_en"></p>
                                <p class="text-brand-600 font-bold text-xs mt-0.5" x-text="smPeso(p.price)"></p>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </template>
    </section>

    {{-- ── Category Quick Links ─────────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 py-12">
        <div class="flex items-end justify-between gap-4 mb-6">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">🧺 {{ __('home.shop_by_category') }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-800">{{ __('home.shop_by_category_sub') }}</h2>
            </div>
            <a href="{{ route('catalog') }}" class="shrink-0 inline-flex items-center gap-1 min-h-[44px] text-sm font-semibold text-brand-600 hover:text-brand-700 transition-colors">
                {{ __('home.browse_all') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 reveal-grid">
            @php
                // One query for every category's sample photo (the newest
                // listed product with a photo), instead of one per category.
                $sampleIds = \App\Models\Product::listed()->whereNotNull('thumbnail')
                    ->selectRaw('category_id, MAX(products.id) as id')->groupBy('category_id')->pluck('id');
                $samples = \App\Models\Product::whereIn('id', $sampleIds)->get(['id', 'category_id', 'thumbnail'])->keyBy('category_id');
            @endphp
            @foreach(\App\Models\Category::where('active', true)->ordered()->withCount('products')->get() as $cat)
                @php $sample = $samples[$cat->id] ?? null; @endphp
                <a href="{{ route('catalog') }}?categoryId={{ $cat->id }}"
                   class="reveal group relative rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-200 active:scale-[0.98]"
                   style="aspect-ratio: 4/3;">
                    {{-- Background image or gradient fallback --}}
                    @if($sample?->thumbnail)
                        <img src="{{ storage_url($sample->thumbnail) }}"
                             alt="{{ $cat->localized_name }}"
                             class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-200 ease-out"
                             loading="lazy" decoding="async">
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-brand-100 to-warning-200 flex items-center justify-center">
                            <span class="text-6xl opacity-60">{{ $cat->icon }}</span>
                        </div>
                    @endif

                    {{-- Dark gradient overlay for text legibility --}}
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-black/5 group-hover:from-black/85 transition-all duration-200"></div>

                    {{-- Top-right: product count badge --}}
                    @if($cat->products_count > 0)
                        <div class="absolute top-3 right-3 bg-white/20 backdrop-blur-sm border border-white/30 text-white text-[11px] font-bold px-2 py-1 rounded-full">
                            {{ $cat->products_count }} {{ __('home.items_label') }}
                        </div>
                    @endif

                    {{-- Bottom: icon + name --}}
                    <div class="absolute bottom-0 left-0 right-0 p-4">
                        <p class="text-white font-bold text-sm leading-tight drop-shadow-md">{{ $cat->icon }} {{ $cat->localized_name }}</p>
                        @if($cat->products_count === 0)
                            <p class="text-white/60 text-[11px] mt-0.5">{{ __('home.coming_soon') }}</p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ── Why Smart Market ─────────────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pb-14">
        <div class="text-center max-w-2xl mx-auto mb-8">
            <p class="text-xs font-bold uppercase tracking-widest text-brand-600 mb-1">{{ __('home.why_eyebrow') }}</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-800">{{ __('home.why_title') }}</h2>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($whyCards as [$path, $tone, $title, $body])
                <div class="reveal bg-white rounded-2xl border border-stone-200 p-5 hover:shadow-lg hover:-translate-y-0.5 transition duration-200">
                    <span class="w-12 h-12 rounded-2xl {{ $tone }} flex items-center justify-center mb-3" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                    </span>
                    <h3 class="font-bold text-stone-800">{{ $title }}</h3>
                    <p class="text-sm text-stone-500 mt-1 leading-relaxed">{{ $body }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ── Harvest Calendar Teaser ──────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pb-14">
        <div class="relative overflow-hidden rounded-2xl p-6 sm:p-9 text-white bg-gradient-to-br from-success-600 via-success-600 to-success-800 flex flex-col sm:flex-row items-center gap-6 shadow-lg shadow-success-900/10">
            <span class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-white/10" aria-hidden="true"></span>
            <span class="absolute right-24 -bottom-16 w-40 h-40 rounded-full bg-white/5" aria-hidden="true"></span>
            <div class="relative w-16 h-16 rounded-2xl bg-white/15 backdrop-blur-sm flex items-center justify-center text-4xl shrink-0">🌾</div>
            <div class="relative flex-1 text-center sm:text-left">
                <h2 class="text-xl sm:text-2xl font-extrabold mb-1">{{ __('home.harvest_calendar') }}</h2>
                <p class="text-success-50/90 text-sm leading-relaxed max-w-xl">{{ __('home.harvest_teaser') }}</p>
            </div>
            <a href="{{ route('harvest.calendar') }}"
               class="relative shrink-0 inline-flex items-center gap-2 min-h-[48px] bg-white text-success-700 font-bold px-6 rounded-xl hover:bg-success-50 active:scale-95 transition duration-150 whitespace-nowrap">
                {{ __('home.view_harvest_calendar') }} →
            </a>
        </div>
    </section>

    {{-- ── Seller CTA ───────────────────────────────────────────────────── --}}
    <section class="relative overflow-hidden bg-stone-950 text-white py-16 px-4">
        <div class="absolute inset-0" style="background: radial-gradient(50% 80% at 85% 10%, rgba(249, 115, 22, 0.35) 0%, rgba(249, 115, 22, 0) 70%), radial-gradient(40% 60% at 10% 100%, rgba(16, 185, 129, 0.2) 0%, rgba(16, 185, 129, 0) 70%);" aria-hidden="true"></div>
        <div class="relative max-w-4xl mx-auto text-center">
            <p class="text-brand-300 text-xs font-bold uppercase tracking-widest mb-3">{{ __('home.maker_eyebrow') }}</p>
            <h2 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-3">{{ __('home.join_smart_market') }}</h2>
            <p class="text-white/70 mb-8 max-w-md mx-auto leading-relaxed">{{ __('home.join_subtext') }}</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-6 mb-9">
                @foreach([__('home.perk_free'), __('home.perk_badge'), __('home.perk_seal')] as $perk)
                    <div class="flex items-center gap-2 text-white/85 text-sm">
                        <span class="w-6 h-6 rounded-full bg-success-500/20 text-success-300 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </span>
                        {{ $perk }}
                    </div>
                @endforeach
            </div>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('register.seller') }}"
                   class="inline-flex items-center gap-2 min-h-[48px] bg-brand-500 text-white font-bold px-7 rounded-2xl hover:bg-brand-600 active:scale-95 transition duration-150 shadow-lg shadow-brand-900/40">
                    {{ __('home.register_as_seller') }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
                <a href="{{ route('catalog') }}"
                   class="inline-flex items-center gap-2 min-h-[48px] bg-white/10 border border-white/20 text-white font-semibold px-7 rounded-2xl hover:bg-white/15 active:scale-95 transition duration-150">
                    {{ __('home.cta_buyer') }}
                </a>
            </div>
        </div>
    </section>

</x-layouts.app>
