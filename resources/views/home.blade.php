<x-layouts.app title="Home">

    {{-- Page transitions are site-wide (@view-transition in app.css). A product
         card's image morphs into the product page's hero image through the
         product-image-{id} name, which only the product grid gives on this
         page: the trending and recently-viewed rails can repeat a product, and
         a duplicate name makes Chrome skip the transition. --}}
    @push('head')
    <style>
        @keyframes sm-float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        @keyframes sm-drift { 0%, 100% { transform: translate3d(0, 0, 0) scale(1); } 50% { transform: translate3d(4%, -6%, 0) scale(1.12); } }
        @keyframes sm-spin { to { transform: rotate(360deg); } }
        @keyframes sm-marquee { to { transform: translateX(-50%); } }
        @keyframes sm-ping { 0% { transform: scale(1); opacity: .7; } 80%, 100% { transform: scale(2.4); opacity: 0; } }
        .sm-float { animation: sm-float 6s ease-in-out infinite; }
        .sm-float-delay { animation-delay: -3s; }
        .sm-drift { animation: sm-drift 18s ease-in-out infinite; }
        .sm-drift-slow { animation-duration: 26s; animation-direction: reverse; }
        .sm-spin { animation: sm-spin 22s linear infinite; }
        .sm-ping { animation: sm-ping 1.8s cubic-bezier(0, 0, .2, 1) infinite; }
        .sm-marquee { animation: sm-marquee 40s linear infinite; }
        .sm-marquee-wrap:hover .sm-marquee, .sm-marquee-wrap:focus-within .sm-marquee { animation-play-state: paused; }
        .sm-fade-x { -webkit-mask-image: linear-gradient(to right, transparent, #000 8%, #000 92%, transparent); mask-image: linear-gradient(to right, transparent, #000 8%, #000 92%, transparent); }
        /* Fine grid that fades out towards the edges */
        .sm-grid-lines { background-image: linear-gradient(rgba(255,255,255,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.07) 1px, transparent 1px); background-size: 56px 56px; -webkit-mask-image: radial-gradient(70% 60% at 50% 40%, #000 30%, transparent 100%); mask-image: radial-gradient(70% 60% at 50% 40%, #000 30%, transparent 100%); }
        .sm-dots { background-image: radial-gradient(rgba(120, 113, 108, .18) 1px, transparent 1px); background-size: 18px 18px; }
        .sm-dots-light { background-image: radial-gradient(rgba(255,255,255,.22) 1px, transparent 1px); background-size: 16px 16px; }
        /* Film grain over the hero photo */
        .sm-grain { background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='.5'/%3E%3C/svg%3E"); opacity: .12; mix-blend-mode: overlay; }
        /* Gradient hairline border (search box, CTA card) */
        .sm-ring-gradient { background: linear-gradient(120deg, rgba(253, 186, 116, .9), rgba(249, 115, 22, .6) 40%, rgba(52, 211, 153, .6)); }
        /* Cursor spotlight on light cards (pointer devices only) */
        .sm-spot { background-image: radial-gradient(260px circle at var(--mx, -999px) var(--my, -999px), rgba(249, 115, 22, .10), transparent 65%); }
        /* Phones: no continuous decorative motion — on a mid-range Android these
           animations kept the main thread recalculating styles the whole time
           the page scrolled. The glows stay, just still; the category ribbon
           becomes a swipe row (better for touch anyway). */
        @media (max-width: 767px), (prefers-reduced-motion: reduce) {
            .sm-float, .sm-drift, .sm-spin, .sm-ping, .sm-marquee { animation: none; }
            .sm-marquee-wrap { overflow-x: auto; scroll-snap-type: x proximity; scrollbar-width: none; }
            .sm-marquee-wrap::-webkit-scrollbar { display: none; }
            .sm-marquee { padding-inline: 16px; }
            .sm-marquee-copy { display: none; }
        }
        /* Animations off screen are paused (data-anim-pause, see the script below). */
        .sm-anim-paused, .sm-anim-paused * { animation-play-state: paused !important; }
    </style>
    <script>
        // Pause the decorative animations of a section while it's off screen.
        document.addEventListener('DOMContentLoaded', () => {
            if (! ('IntersectionObserver' in window)) return;
            const io = new IntersectionObserver((entries) => entries.forEach((e) =>
                e.target.classList.toggle('sm-anim-paused', ! e.isIntersecting)));
            document.querySelectorAll('[data-anim-pause]').forEach((el) => io.observe(el));
        });
        function smSpot(e) {
            const el = e.currentTarget, r = el.getBoundingClientRect();
            el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        }
    </script>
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

        // Categories feed both the ribbon under the hero and the category grid.
        $categories = \App\Models\Category::where('active', true)->ordered()->withCount(['products' => fn ($q) => $q->listed()])->get();
        // One query for every category's sample photo (the newest listed
        // product with a photo), instead of one per category.
        $sampleIds = \App\Models\Product::listed()->whereNotNull('thumbnail')
            ->selectRaw('category_id, MAX(products.id) as id')->groupBy('category_id')->pluck('id');
        $samples = \App\Models\Product::whereIn('id', $sampleIds)->get(['id', 'category_id', 'thumbnail'])->keyBy('category_id');

        // Meet the makers: LGU-verified sellers with the most listed products, each
        // with the photo of their newest listed product as the card cover (cached 10 minutes).
        // Cached as plain arrays: config('cache.serializable_classes') is false, so a
        // cached model can't be unserialized (the array store in tests never serializes).
        $makers = collect(\Illuminate\Support\Facades\Cache::remember('home:makers', now()->addMinutes(10), function () {
            $sellers = \App\Models\Seller::where('lgu_verified', true)->sellingAllowed()
                ->whereHas('products', fn ($q) => $q->listed())
                ->withCount(['products as listed_count' => fn ($q) => $q->listed()])
                ->with('user:id,name,avatar')
                ->orderByDesc('listed_count')->orderBy('sellers.id')
                ->take(8)->get();
            $coverIds = \App\Models\Product::listed()->whereNotNull('thumbnail')->whereIn('seller_id', $sellers->pluck('id'))
                ->selectRaw('seller_id, MAX(products.id) as id')->groupBy('seller_id')->pluck('id');
            $covers = \App\Models\Product::whereIn('id', $coverIds)->pluck('thumbnail', 'seller_id');

            return $sellers->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->business_name ?: $s->user?->name,
                'photo' => $s->profile_photo ?: $s->user?->avatar,
                'town' => $s->municipality,
                'count' => (int) $s->listed_count,
                'cover' => $covers[$s->id] ?? null,
            ])->all();
        }));

        // Harvest strip: listed products in season (or limited) this month.
        $month = now()->month;
        $inSeason = \App\Models\Product::listed()
            ->whereHas('harvestCalendar', fn ($q) => $q->where('month', $month)->whereIn('availability', ['in_season', 'limited']))
            ->latest('id')->take(4)->get();

        // One tone per town tile (design tokens only).
        $townTones = [
            'from-brand-500 via-brand-600 to-danger-700', 'from-success-500 to-success-700', 'from-info-500 to-info-700',
            'from-warning-500 to-brand-600', 'from-danger-500 to-brand-700',
        ];
        $howSteps = [
            ['M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z', __('home.how_1_title'), __('home.how_1_body')],
            ['M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z', __('home.how_2_title'), __('home.how_2_body')],
            ['M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', __('home.how_3_title'), __('home.how_3_body')],
        ];
        $icons = [
            'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            'qr' => 'M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z',
            'id' => 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
            'truck' => 'M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0',
            'bag' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
            'pin' => 'M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z',
            'grid' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
        ];
    @endphp

    {{-- ── Hero ─────────────────────────────────────────────────────────── --}}
    <section class="relative isolate overflow-hidden bg-stone-950 text-white" data-anim-pause>
        {{-- Background: market photo, warm overlay, slow aurora glows, grid and grain --}}
        <div class="absolute inset-0 -z-10" aria-hidden="true">
            {{-- Below lg the hero stacks into a tall column (~1400px on a phone), so
                 covering it with the wide 16:9 photo blew it up ~6× and looked
                 stretched/blurry. Phones and tablets get a 4:5 crop of the same photo
                 (delicacies + craft stall) at its natural shape across the top, fading
                 into the dark background below; desktop keeps the full-bleed photo.
                 WebP (56–77 KB portrait, 84–180 KB wide) instead of the 2.7 MB PNG. --}}
            <picture>
                <source type="image/webp" media="(max-width: 1023px)" sizes="100vw"
                        srcset="{{ asset('images/hero-bg-portrait-640.webp') }} 640w, {{ asset('images/hero-bg-portrait-864.webp') }} 864w">
                <source type="image/webp" sizes="100vw"
                        srcset="{{ asset('images/hero-bg-960.webp') }} 960w, {{ asset('images/hero-bg-1920.webp') }} 1920w">
                <img loading="eager" fetchpriority="high" src="{{ asset('images/hero-bg.jpg') }}" alt=""
                     width="1920" height="1080"
                     class="w-full h-[125vw] max-h-full lg:h-full object-cover object-center opacity-70 lg:opacity-55" decoding="async">
            </picture>
            <div class="lg:hidden absolute inset-x-0 h-56 bg-gradient-to-b from-transparent to-stone-950"
                 style="top: calc(min(125vw, 100%) - 14rem);"></div>
            {{-- Desktop: text sits on the left, so the left side is darkest. Phones/tablets:
                 text spans the full width over the photo, so an even top-to-bottom tint. --}}
            <div class="hidden lg:block absolute inset-0" style="background: linear-gradient(105deg, rgba(12, 10, 9, 0.96) 0%, rgba(28, 12, 4, 0.82) 42%, rgba(28, 12, 4, 0.45) 100%);"></div>
            <div class="lg:hidden absolute inset-0" style="background: linear-gradient(180deg, rgba(12, 10, 9, 0.45) 0%, rgba(28, 12, 4, 0.62) 30%, rgba(12, 10, 9, 0.78) 100%);"></div>
            <div class="sm-drift absolute -top-40 -left-32 w-[560px] h-[560px] rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="sm-drift sm-drift-slow absolute top-1/3 -right-40 w-[520px] h-[520px] rounded-full bg-warning-400/20 blur-3xl"></div>
            <div class="sm-drift absolute -bottom-52 left-1/3 w-[480px] h-[480px] rounded-full bg-success-500/15 blur-3xl"></div>
            <div class="sm-grid-lines absolute inset-0"></div>
            <div class="sm-grain absolute inset-0"></div>
            <div class="absolute inset-x-0 bottom-0 h-48 bg-gradient-to-t from-stone-950 to-transparent"></div>
        </div>

        <div class="relative w-full max-w-6xl mx-auto px-5 sm:px-10 grid lg:grid-cols-[1.15fr_0.85fr] gap-10 items-center pt-14 pb-36 sm:pt-20 lg:pt-24 lg:pb-40">
            {{-- min-w-0: the phone swipe row below must not widen this grid column --}}
            <div class="max-w-xl min-w-0">
                <span class="reveal inline-flex items-center gap-2.5 rounded-full bg-white/[0.07] ring-1 ring-white/15 backdrop-blur-md pl-2 pr-4 py-1.5 mb-6 text-xs font-semibold text-white/90">
                    <span class="relative flex w-2.5 h-2.5 ml-1" aria-hidden="true">
                        <span class="sm-ping absolute inset-0 rounded-full bg-success-400"></span>
                        <span class="relative w-2.5 h-2.5 rounded-full bg-success-400"></span>
                    </span>
                    {{ __('home.hero_eyebrow') }}
                </span>

                <h1 class="font-extrabold tracking-tight leading-[1.02] mb-5 text-balance"
                    style="font-size: clamp(2.5rem, 5.6vw, 4.4rem);">
                    {{ __('home.hero_headline_1') }}<br>
                    <span class="bg-gradient-to-r from-warning-200 via-brand-300 to-brand-500 bg-clip-text text-transparent">{{ __('home.hero_headline_2') }}</span>
                </h1>

                <p class="mb-8 leading-relaxed max-w-md text-white/70" style="font-size: 1.05rem;">
                    {{ __('home.hero_subtext') }}
                </p>

                {{-- Search straight from the hero, inside a glowing gradient hairline --}}
                <div class="relative max-w-lg" data-fab-clear>
                    <div class="absolute -inset-2 rounded-2xl bg-brand-500/25 blur-xl" aria-hidden="true"></div>
                    <form action="{{ route('catalog') }}" method="GET" role="search"
                          class="sm-ring-gradient relative rounded-2xl p-px shadow-2xl shadow-black/40">
                        <div class="flex items-center gap-2 bg-white rounded-2xl p-1.5 pl-4">
                            <svg class="w-5 h-5 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            <label for="hero-search" class="sr-only">{{ __('home.hero_search_button') }}</label>
                            <input id="hero-search" type="search" name="search" enterkeyhint="search"
                                   placeholder="{{ __('home.hero_search_placeholder') }}"
                                   class="flex-1 min-w-0 min-h-[44px] bg-transparent border-0 text-stone-800 placeholder:text-stone-400 text-sm sm:text-base focus:ring-0 focus:outline-none">
                            <button type="submit" class="min-h-[44px] px-5 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 hover:from-brand-600 hover:to-brand-700 text-white text-sm font-bold shadow-md shadow-brand-700/30 transition duration-150 shrink-0">
                                {{ __('home.hero_search_button') }}
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Town shortcuts --}}
                <div class="mt-5 flex flex-wrap items-center gap-2" data-fab-clear>
                    <span class="text-xs text-white/55 font-medium mr-0.5">{{ __('home.hero_popular') }}</span>
                    @foreach($towns as $town)
                        <a href="{{ route('catalog') }}?municipality={{ urlencode($town) }}"
                           class="inline-flex items-center gap-1 min-h-[44px] sm:min-h-[36px] px-3.5 rounded-full bg-white/[0.06] hover:bg-white/15 ring-1 ring-white/15 hover:ring-white/30 text-xs font-semibold text-white/90 backdrop-blur-sm transition duration-150">
                            <svg class="w-3.5 h-3.5 text-brand-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['pin'] }}"/></svg>
                            {{ $town }}
                        </a>
                    @endforeach
                </div>

                <div class="mt-8 flex flex-col sm:flex-row sm:flex-wrap gap-3" data-fab-clear>
                    <a href="{{ route('catalog') }}"
                       class="group inline-flex items-center justify-center gap-2 min-h-[48px] px-6 rounded-xl bg-white text-stone-900 font-bold shadow-lg shadow-black/30 hover:bg-brand-50 transition duration-150 active:scale-95">
                        {{ __('home.browse_products') }}
                        <svg class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                    </a>
                    <a href="{{ route('harvest.calendar') }}"
                       class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 rounded-xl bg-white/[0.06] hover:bg-white/15 ring-1 ring-white/20 text-white font-semibold backdrop-blur-sm transition duration-150 active:scale-95">
                        🌾 {{ __('home.harvest_calendar') }}
                    </a>
                </div>

                {{-- Phones/tablets: the same real products as the desktop showcase, as a swipe row --}}
                @if($showcase->isNotEmpty())
                    <div class="lg:hidden mt-9">
                        <p class="text-xs font-bold uppercase tracking-wider text-white/60 mb-3">🔥 {{ __('home.showcase_label') }}</p>
                        <div class="flex gap-3 overflow-x-auto snap-x snap-mandatory -mx-5 px-5 sm:-mx-10 sm:px-10 pb-1 [scrollbar-width:none]">
                            @foreach($showcase as $i => $p)
                                <a href="{{ route('products.show', $p) }}"
                                   class="snap-start shrink-0 w-[68%] sm:w-56 flex items-center gap-3 rounded-2xl bg-white/[0.08] ring-1 ring-white/15 backdrop-blur-md p-2 pr-3 active:scale-[0.98] transition duration-150">
                                    <img src="{{ storage_url($p->thumbnail) }}" alt="" class="w-16 h-16 rounded-xl object-cover shrink-0" loading="lazy" decoding="async">
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold truncate">{{ $p->localized_name }}</span>
                                        <span class="block text-sm font-extrabold text-brand-300"><x-ui.price :amount="$p->price" /></span>
                                        @if($p->seller?->municipality)
                                            <span class="block text-[11px] text-white/55 truncate">📍 {{ $p->seller->municipality }}</span>
                                        @endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Trust row: features that really exist --}}
                <ul class="mt-9 flex flex-wrap gap-x-5 gap-y-2 text-xs sm:text-sm text-white/65">
                    @foreach([__('home.why_1_title'), __('home.why_3_title'), __('home.why_4_title')] as $point)
                        <li class="inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-success-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Showcase: real products, floating glass cards over a slow glow (desktop) --}}
            @if($showcase->count() >= 3)
                <div class="hidden lg:block relative h-[540px]" aria-label="{{ __('home.showcase_label') }}">
                    <div class="absolute inset-12 rounded-full opacity-60 blur-3xl sm-spin" aria-hidden="true"
                         style="background: conic-gradient(from 0deg, rgba(249, 115, 22, .55), rgba(251, 191, 36, .35), rgba(16, 185, 129, .35), rgba(249, 115, 22, .55));"></div>
                    <div class="absolute inset-0 rounded-full ring-1 ring-white/10 scale-90" aria-hidden="true"></div>
                    <div class="absolute inset-0 rounded-full ring-1 ring-white/5 scale-[1.15]" aria-hidden="true"></div>

                    <span class="absolute -top-2 right-6 z-30 inline-flex items-center gap-1.5 rounded-full bg-white text-stone-800 text-xs font-bold px-3 py-1.5 shadow-lg">
                        🔥 {{ __('home.showcase_label') }}
                    </span>
                    @foreach($showcase as $i => $p)
                        @php
                            $pos = [
                                // Root font is 118%, so w-48 ≈ 226 px; cards ≈ 240 px tall.
                                'top-0 right-2 w-48 rotate-[3deg] z-10',
                                'top-[150px] left-2 w-48 -rotate-[4deg] z-0 sm-float-delay',
                                // Third card from xl only: at lg the column is too narrow for three.
                                'bottom-0 right-24 w-48 rotate-[1deg] z-20 hidden xl:block',
                            ][$i];
                        @endphp
                        <a href="{{ route('products.show', $p) }}"
                           class="sm-float absolute {{ $pos }} rounded-2xl bg-white/90 backdrop-blur-xl text-stone-800 p-2.5 shadow-2xl shadow-black/50 ring-1 ring-white/60 hover:scale-[1.04] hover:rotate-0 transition-transform duration-200">
                            <div class="relative overflow-hidden rounded-xl">
                                <img src="{{ storage_url($p->thumbnail) }}" alt="{{ $p->localized_name }}"
                                     class="w-full aspect-[4/3] object-cover" loading="lazy" decoding="async">
                                <span class="absolute top-2 left-2 rounded-full bg-stone-950/75 text-white text-[11px] font-bold px-2 py-0.5 backdrop-blur-sm">#{{ $i + 1 }}</span>
                            </div>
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

                    {{-- Glass chip with a real figure --}}
                    <div class="absolute top-14 left-4 z-30 hidden xl:flex items-center gap-2.5 rounded-2xl bg-stone-950/60 backdrop-blur-xl ring-1 ring-white/15 pl-2 pr-4 py-2 shadow-xl">
                        <span class="w-9 h-9 rounded-xl bg-success-500/20 text-success-300 flex items-center justify-center" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['shield'] }}"/></svg>
                        </span>
                        <span class="leading-tight">
                            <span class="block text-base font-extrabold">{{ number_format($stats['sellers']) }}</span>
                            <span class="block text-[11px] text-white/65">{{ __('home.stat_sellers') }}</span>
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Bands: the page alternates soft grey / warm cream / dark full-width
         backgrounds so it never reads as one long white sheet; cards stay
         white for contrast. --}}
    <div class="bg-stone-200/60">

    {{-- ── Live figures, overlapping the hero ───────────────────────────── --}}
    <section class="relative z-10 -mt-20 px-4">
        <div class="max-w-5xl mx-auto rounded-2xl p-px bg-gradient-to-b from-white to-stone-200 shadow-2xl shadow-stone-900/15">
            <div class="grid grid-cols-2 md:grid-cols-4 bg-white/95 backdrop-blur-xl rounded-2xl divide-x divide-y md:divide-y-0 divide-stone-100 overflow-hidden">
                @foreach([
                    [$stats['sellers'], __('home.stat_sellers'), 'from-success-500 to-success-700', 'bg-success-50 text-success-600', $icons['shield']],
                    [$stats['products'], __('home.stat_products'), 'from-brand-500 to-brand-700', 'bg-brand-50 text-brand-600', $icons['bag']],
                    [count($towns), __('home.stat_towns'), 'from-info-500 to-info-700', 'bg-info-50 text-info-600', $icons['pin']],
                    [$stats['categories'], __('home.stat_categories'), 'from-warning-500 to-brand-600', 'bg-warning-50 text-warning-600', $icons['grid']],
                ] as [$value, $label, $gradient, $chip, $path])
                    <div class="p-4 sm:p-6 flex flex-col items-center sm:flex-row sm:items-center gap-2 sm:gap-3.5 text-center sm:text-left">
                        <span class="w-11 h-11 rounded-xl {{ $chip }} flex items-center justify-center shrink-0" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                        </span>
                        <div class="min-w-0">
                            <p class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-none bg-gradient-to-br {{ $gradient }} bg-clip-text text-transparent" data-count-target="{{ $value }}">{{ number_format($value) }}</p>
                            <p class="text-xs sm:text-sm text-stone-500 mt-1 leading-snug">{{ $label }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ── Category ribbon (pauses on hover / focus) ────────────────────── --}}
    @if($categories->isNotEmpty())
        <nav class="sm-marquee-wrap sm-fade-x overflow-hidden mt-10" data-anim-pause aria-label="{{ __('home.shop_by_category') }}">
            <div class="sm-marquee flex w-max gap-3 py-1">
                @foreach([false, true] as $copy)
                    @foreach($categories as $cat)
                        <a href="{{ route('catalog') }}?categoryId={{ $cat->id }}"
                           @if($copy) aria-hidden="true" tabindex="-1" @endif
                           class="{{ $copy ? 'sm-marquee-copy' : '' }} snap-start inline-flex items-center gap-2 min-h-[44px] px-4 rounded-full bg-white ring-1 ring-stone-200 hover:ring-brand-300 hover:bg-brand-50 text-sm font-semibold text-stone-700 whitespace-nowrap shadow-sm transition duration-150">
                            <span aria-hidden="true">{{ $cat->icon }}</span>{{ $cat->localized_name }}
                        </a>
                    @endforeach
                @endforeach
            </div>
        </nav>
    @endif

    {{-- ── Featured Products ────────────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pt-14 pb-14">
        <x-home.heading icon="⭐" :eyebrow="__('home.featured_products')" :title="__('home.featured_products_sub')"
                        :href="route('catalog')" :link-label="__('home.view_all')" />
        <livewire:product-grid :featured="true" />
    </section>

    </div>{{-- /grey band --}}

    {{-- Warm band: towns + makers --}}
    <div class="bg-brand-50 border-y border-brand-100 pt-16">

    {{-- ── Shop by Town (bento: the first town is the large tile) ───────── --}}
    <section class="max-w-7xl mx-auto px-4 pb-16">
        <x-home.heading icon="📍" :eyebrow="__('home.shop_by_town')" :title="__('home.shop_by_town_sub')" />
        <div class="flex lg:grid lg:grid-cols-4 lg:grid-rows-2 lg:h-[360px] gap-3 overflow-x-auto snap-x snap-mandatory pb-2 -mx-4 px-4 lg:mx-0 lg:px-0 lg:overflow-visible">
            @foreach($towns as $i => $town)
                @php $count = (int) ($townCounts[$town] ?? 0); $big = $i === 0; @endphp
                <a href="{{ route('catalog') }}?municipality={{ urlencode($town) }}"
                   class="reveal group snap-start shrink-0 w-52 lg:w-auto min-h-[176px] relative isolate overflow-hidden rounded-2xl p-5 flex flex-col justify-between text-white bg-gradient-to-br {{ $townTones[$i % count($townTones)] }} shadow-lg shadow-stone-900/10 hover:shadow-2xl hover:-translate-y-1 transition duration-200 {{ $big ? 'lg:col-span-2 lg:row-span-2 lg:p-8' : '' }}">
                    <span class="sm-dots-light absolute inset-0 -z-10 opacity-40" aria-hidden="true"></span>
                    <span class="absolute -right-10 -top-10 -z-10 w-40 h-40 rounded-full bg-white/15 blur-2xl transition-transform duration-200 group-hover:scale-125" aria-hidden="true"></span>
                    <span class="absolute right-3 bottom-0 -z-10 font-black leading-none text-white/10 select-none {{ $big ? 'text-[9rem]' : 'text-7xl' }}" aria-hidden="true">{{ mb_substr($town, 0, 1) }}</span>

                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/15 ring-1 ring-white/25 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['pin'] }}"/></svg>
                        Surigao del Sur
                    </span>
                    <span>
                        <span class="block font-extrabold leading-tight tracking-tight {{ $big ? 'text-2xl lg:text-4xl' : 'text-xl' }}">{{ $town }}</span>
                        <span class="mt-2 flex items-center justify-between gap-2 text-xs sm:text-sm font-semibold text-white/85">
                            {{ trans_choice('home.town_products', $count, ['count' => $count]) }}
                            <span class="w-8 h-8 rounded-full bg-white/20 group-hover:bg-white group-hover:text-stone-900 flex items-center justify-center transition duration-150" aria-hidden="true">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </span>
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ── Meet the makers (real verified sellers) ──────────────────────── --}}
    @if($makers->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 pb-16">
            <x-home.heading icon="🤝" :eyebrow="__('home.makers_eyebrow')" :title="__('home.makers_title')" />
            <div class="flex sm:grid sm:grid-cols-2 lg:grid-cols-4 gap-4 overflow-x-auto snap-x snap-mandatory pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:overflow-visible reveal-grid">
                @foreach($makers as $maker)
                    <a href="{{ route('sellers.profile', $maker['id']) }}"
                       class="reveal group snap-start shrink-0 w-64 sm:w-auto bg-white rounded-2xl ring-1 ring-brand-100 shadow-sm hover:ring-brand-300 overflow-hidden hover:shadow-xl hover:shadow-brand-900/10 hover:-translate-y-1 transition duration-200">
                        <div class="relative h-28 overflow-hidden bg-gradient-to-br from-brand-100 to-warning-100">
                            @if($maker['cover'])
                                <img src="{{ storage_url($maker['cover']) }}" alt="" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                            @endif
                            <div class="absolute inset-0 bg-gradient-to-t from-stone-950/40 to-transparent" aria-hidden="true"></div>
                        </div>
                        <div class="px-4 pb-4 -mt-7 relative">
                            @if($maker['photo'])
                                <img src="{{ storage_url($maker['photo']) }}" alt="" class="w-14 h-14 rounded-full object-cover ring-4 ring-white shadow-md bg-white" loading="lazy" decoding="async">
                            @else
                                <span class="w-14 h-14 rounded-full ring-4 ring-white shadow-md bg-gradient-to-br from-brand-500 to-brand-700 text-white text-xl font-extrabold flex items-center justify-center" aria-hidden="true">{{ mb_strtoupper(mb_substr($maker['name'], 0, 1)) }}</span>
                            @endif
                            <p class="mt-2 font-bold text-stone-900 truncate">{{ $maker['name'] }}</p>
                            <p class="text-xs text-stone-500 truncate">📍 {{ $maker['town'] ?: 'Surigao del Sur' }}</p>
                            <div class="mt-3 flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 rounded-full bg-success-50 text-success-700 ring-1 ring-success-100 px-2.5 py-1 text-[11px] font-bold">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['shield'] }}"/></svg>
                                    {{ __('home.maker_verified') }}
                                </span>
                                <span class="text-xs font-semibold text-stone-600">{{ trans_choice('home.maker_products', $maker['count'], ['count' => $maker['count']]) }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    </div>{{-- /warm band --}}

    {{-- Dark band: trending + how it works --}}
    <div class="relative isolate overflow-hidden bg-stone-950 text-white">
    <div class="absolute -top-40 left-1/4 -z-10 w-[520px] h-[520px] rounded-full bg-brand-500/15 blur-3xl" aria-hidden="true"></div>
    <div class="absolute -bottom-40 -right-20 -z-10 w-[420px] h-[420px] rounded-full bg-success-500/10 blur-3xl" aria-hidden="true"></div>
    <div class="sm-grid-lines absolute inset-0 -z-10 opacity-50" aria-hidden="true"></div>

    {{-- ── Trending Now (panel feedback item 9) ─────────────────────────── --}}
    @if($trending->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 pt-16">
            <x-home.heading dark icon="🔥" :eyebrow="__('home.trending_now')" :title="__('home.trending_subtitle')" />
            <div class="flex sm:grid sm:grid-cols-3 lg:grid-cols-6 gap-3 overflow-x-auto snap-x snap-mandatory pb-2 -mx-4 px-4 sm:mx-0 sm:px-0 sm:overflow-visible reveal-grid">
                @foreach($trending as $rank => $p)
                    <a href="{{ route('products.show', $p) }}"
                       class="reveal snap-start shrink-0 w-40 sm:w-auto bg-stone-900 rounded-2xl ring-1 ring-white/10 hover:ring-brand-400/60 overflow-hidden hover:shadow-xl hover:shadow-black/40 hover:-translate-y-1 transition duration-200 group">
                        @if($p->thumbnail)
                            {{-- Own box so image-fallback.js covers only the photo, never the name/price --}}
                            <div class="relative overflow-hidden">
                                <img src="{{ storage_url($p->thumbnail) }}" alt="{{ $p->localized_name }}" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                <span class="absolute top-2 left-2 min-w-[30px] h-7 px-2 rounded-full text-xs font-extrabold flex items-center justify-center shadow-md {{ $rank < 3 ? 'bg-gradient-to-br from-warning-300 to-brand-500 text-white' : 'bg-stone-950/75 text-white backdrop-blur-sm' }}">#{{ $rank + 1 }}</span>
                            </div>
                        @else
                            <div class="w-full aspect-square bg-stone-800 flex items-center justify-center text-2xl">🛍️</div>
                        @endif
                        <div class="p-3">
                            <p class="text-xs font-semibold text-white/90 truncate">{{ $p->localized_name }}</p>
                            <p class="text-brand-300 font-extrabold text-sm mt-0.5"><x-ui.price :amount="$p->price" /></p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ── How it works (connected steps) ───────────────────────────────── --}}
    <section class="py-16">
        <div class="max-w-6xl mx-auto px-4">
            <x-home.heading dark center :eyebrow="__('home.how_eyebrow')" :title="__('home.how_title')" />
            <ol class="relative grid md:grid-cols-3 gap-4 md:gap-6">
                <span class="hidden md:block absolute top-[52px] left-[17%] right-[17%] h-0.5 rounded-full bg-gradient-to-r from-brand-500/20 via-brand-400 to-brand-500/20" aria-hidden="true"></span>
                @foreach($howSteps as $i => [$path, $title, $body])
                    <li class="reveal relative bg-white/[0.04] backdrop-blur rounded-2xl ring-1 ring-white/10 p-6 md:text-center hover:bg-white/[0.07] transition duration-200">
                        <div class="flex md:flex-col items-center gap-4 md:gap-3 mb-3">
                            <span class="relative w-14 h-14 rounded-2xl bg-gradient-to-br from-brand-500 to-brand-700 text-white flex items-center justify-center shadow-lg shadow-brand-500/30 ring-4 ring-stone-950" aria-hidden="true">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                                <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-white text-stone-900 text-[11px] font-extrabold flex items-center justify-center ring-2 ring-stone-950">{{ $i + 1 }}</span>
                            </span>
                            <h3 class="font-bold text-white text-lg">{{ $title }}</h3>
                        </div>
                        <p class="text-sm text-white/60 leading-relaxed">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    </div>{{-- /dark band --}}

    {{-- Grey band: recently viewed + categories --}}
    <div class="bg-stone-200/60">

    {{-- ── Recently Viewed (panel feedback item 7) ──────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4" x-data="recentlyViewed()">
        <template x-if="loading">
            <div class="pt-14 pb-2">
                <h2 class="text-xl font-extrabold tracking-tight text-stone-900 mb-5">{{ __('home.recently_viewed') }}</h2>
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
            <div class="pt-14 pb-2">
                <h2 class="text-xl font-extrabold tracking-tight text-stone-900 mb-5">{{ __('home.recently_viewed') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 reveal-grid">
                    <template x-for="p in items" :key="p.id">
                        <a :href="'/products/' + p.id"
                           class="reveal bg-white rounded-2xl ring-1 ring-stone-200 hover:ring-brand-300 overflow-hidden hover:shadow-lg hover:-translate-y-0.5 transition duration-200 group">
                            <template x-if="p.thumbnail">
                                {{-- Own box so image-fallback.js covers only the photo, never the name/price --}}
                                <div class="relative overflow-hidden">
                                    <img :src="p.thumbnail_url" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                </div>
                            </template>
                            <template x-if="!p.thumbnail">
                                <div class="w-full aspect-square bg-brand-50 flex items-center justify-center text-2xl">🛍️</div>
                            </template>
                            <div class="p-2.5">
                                <p class="text-xs font-semibold text-stone-700 truncate" x-text="p.name_bisaya || p.name_en"></p>
                                <p class="text-brand-600 font-bold text-xs mt-0.5" x-text="smPeso(p.price)"></p>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </template>
    </section>

    {{-- ── Category bento (the first category is the large tile) ────────── --}}
    <section class="max-w-7xl mx-auto px-4 py-14">
        <x-home.heading icon="🧺" :eyebrow="__('home.shop_by_category')" :title="__('home.shop_by_category_sub')"
                        :href="route('catalog')" :link-label="__('home.browse_all')" />
        <div class="grid grid-cols-2 md:grid-cols-4 auto-rows-[150px] md:auto-rows-[190px] gap-3 sm:gap-4 reveal-grid">
            @foreach($categories as $ci => $cat)
                @php $sample = $samples[$cat->id] ?? null; @endphp
                <a href="{{ route('catalog') }}?categoryId={{ $cat->id }}"
                   class="reveal group relative rounded-2xl overflow-hidden ring-1 ring-stone-900/5 shadow-sm hover:shadow-2xl transition-shadow duration-200 active:scale-[0.98] {{ $ci === 0 ? 'col-span-2 row-span-2' : '' }}">
                    {{-- Background image or gradient fallback --}}
                    @if($sample?->thumbnail)
                        <img src="{{ storage_url($sample->thumbnail) }}"
                             alt="{{ $cat->localized_name }}"
                             class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-200 ease-out"
                             loading="lazy" decoding="async">
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-brand-100 via-warning-100 to-warning-200 flex items-center justify-center">
                            <span class="opacity-60 {{ $ci === 0 ? 'text-8xl' : 'text-6xl' }}">{{ $cat->icon }}</span>
                        </div>
                    @endif

                    {{-- Dark gradient overlay for text legibility --}}
                    <div class="absolute inset-0 bg-gradient-to-t from-stone-950/85 via-stone-950/25 to-transparent"></div>

                    {{-- Top-right: product count badge --}}
                    @if($cat->products_count > 0)
                        <div class="absolute top-3 right-3 bg-white/20 backdrop-blur-md ring-1 ring-white/30 text-white text-[11px] font-bold px-2.5 py-1 rounded-full">
                            {{ $cat->products_count }} {{ __('home.items_label') }}
                        </div>
                    @endif

                    {{-- Bottom: icon + name, arrow on hover --}}
                    <div class="absolute bottom-0 inset-x-0 p-4 {{ $ci === 0 ? 'sm:p-6' : '' }} flex items-end justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-white font-bold leading-tight drop-shadow-md {{ $ci === 0 ? 'text-lg sm:text-2xl' : 'text-sm' }}">{{ $cat->icon }} {{ $cat->localized_name }}</p>
                            @if($cat->products_count === 0)
                                <p class="text-white/60 text-[11px] mt-0.5">{{ __('home.coming_soon') }}</p>
                            @endif
                        </div>
                        <span class="hidden sm:flex w-8 h-8 shrink-0 rounded-full bg-white text-stone-900 items-center justify-center opacity-0 translate-y-1 group-hover:opacity-100 group-hover:translate-y-0 transition duration-200" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    </div>{{-- /grey band --}}

    {{-- Warm band: why us + harvest --}}
    <div class="bg-brand-50 border-y border-brand-100 pt-16">

    {{-- ── Why Smart Market (bento) ─────────────────────────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pb-16">
        <x-home.heading center :eyebrow="__('home.why_eyebrow')" :title="__('home.why_title')" />
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {{-- 1. LGU-verified: the large dark tile, with the real seller count --}}
            <div class="reveal sm:col-span-2 relative isolate overflow-hidden rounded-2xl bg-stone-950 text-white p-6 sm:p-8 shadow-xl">
                <div class="absolute -top-24 -right-20 -z-10 w-80 h-80 rounded-full bg-success-500/25 blur-3xl" aria-hidden="true"></div>
                <div class="sm-grid-lines absolute inset-0 -z-10 opacity-60" aria-hidden="true"></div>
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-6 h-full">
                    <div class="max-w-md">
                        <span class="w-12 h-12 rounded-2xl bg-success-500/15 ring-1 ring-success-400/30 text-success-300 flex items-center justify-center mb-4" aria-hidden="true">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['shield'] }}"/></svg>
                        </span>
                        <h3 class="text-xl sm:text-2xl font-extrabold tracking-tight">{{ __('home.why_1_title') }}</h3>
                        <p class="text-sm sm:text-base text-white/65 mt-2 leading-relaxed">{{ __('home.why_1_body') }}</p>
                    </div>
                    <div class="shrink-0 sm:text-right">
                        <p class="text-5xl sm:text-6xl font-black tracking-tight bg-gradient-to-br from-success-200 to-success-500 bg-clip-text text-transparent">{{ number_format($stats['sellers']) }}</p>
                        <p class="text-xs text-white/55 mt-1">{{ __('home.stat_sellers') }}</p>
                    </div>
                </div>
            </div>

            {{-- 2–3. Light tiles with a cursor spotlight --}}
            @foreach([['qr', 'bg-brand-50 text-brand-600', 'why_2'], ['id', 'bg-info-50 text-info-600', 'why_3']] as [$icon, $tone, $key])
                <div class="reveal sm-spot relative rounded-2xl bg-white ring-1 ring-brand-100 shadow-sm p-6 hover:ring-brand-200 hover:shadow-xl transition duration-200" onpointermove="smSpot(event)">
                    <span class="w-12 h-12 rounded-2xl {{ $tone }} flex items-center justify-center mb-4" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}"/></svg>
                    </span>
                    <h3 class="font-bold text-lg text-stone-900">{{ __("home.{$key}_title") }}</h3>
                    <p class="text-sm text-stone-500 mt-1.5 leading-relaxed">{{ __("home.{$key}_body") }}</p>
                </div>
            @endforeach

            {{-- 4. Local riders: wide tile listing the towns served --}}
            <div class="reveal sm-spot sm:col-span-2 relative rounded-2xl bg-white ring-1 ring-brand-100 shadow-sm p-6 hover:ring-brand-200 hover:shadow-xl transition duration-200 flex flex-col sm:flex-row sm:items-center gap-5" onpointermove="smSpot(event)">
                <div class="flex-1">
                    <span class="w-12 h-12 rounded-2xl bg-warning-50 text-warning-600 flex items-center justify-center mb-4" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons['truck'] }}"/></svg>
                    </span>
                    <h3 class="font-bold text-lg text-stone-900">{{ __('home.why_4_title') }}</h3>
                    <p class="text-sm text-stone-500 mt-1.5 leading-relaxed max-w-md">{{ __('home.why_4_body') }}</p>
                </div>
                <ul class="flex flex-wrap sm:flex-col gap-2 sm:w-48 shrink-0">
                    @foreach($towns as $town)
                        <li class="inline-flex items-center gap-2 rounded-full sm:rounded-xl bg-brand-50/60 ring-1 ring-brand-100 px-3 py-1.5 text-xs font-semibold text-stone-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-success-500" aria-hidden="true"></span>{{ $town }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- ── Harvest Calendar: what's in season this month ────────────────── --}}
    <section class="max-w-7xl mx-auto px-4 pb-16">
        <div class="relative isolate overflow-hidden rounded-2xl p-6 sm:p-10 text-white bg-gradient-to-br from-success-600 via-success-700 to-success-900 shadow-xl shadow-success-900/15 grid lg:grid-cols-[1fr_1.1fr] gap-8 items-center">
            <span class="sm-dots-light absolute inset-0 -z-10 opacity-25" aria-hidden="true"></span>
            <span class="absolute -right-16 -top-16 -z-10 w-72 h-72 rounded-full bg-warning-300/20 blur-3xl" aria-hidden="true"></span>
            <div>
                <p class="inline-flex items-center gap-1.5 rounded-full bg-white/15 ring-1 ring-white/25 px-3 py-1 text-xs font-bold uppercase tracking-wider mb-4">🌾 {{ __('home.harvest_calendar') }}</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight mb-2">{{ __('home.harvest_in_season', ['month' => __('harvest.months')[$month]]) }}</h2>
                <p class="text-success-50/85 text-sm sm:text-base leading-relaxed max-w-lg">{{ __('home.harvest_teaser') }}</p>
                <a href="{{ route('harvest.calendar') }}"
                   class="mt-6 inline-flex items-center gap-2 min-h-[48px] bg-white text-success-800 font-bold px-6 rounded-xl hover:bg-success-50 active:scale-95 transition duration-150">
                    {{ __('home.view_harvest_calendar') }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                </a>
            </div>
            <div>
                {{-- Month strip, this month highlighted --}}
                <ol class="grid grid-cols-6 sm:grid-cols-12 gap-1.5 mb-4" aria-label="{{ __('home.harvest_calendar') }}">
                    @foreach(__('harvest.months_short') as $m => $short)
                        <li class="text-center rounded-full py-1.5 text-[11px] font-bold {{ $m === $month ? 'bg-white text-success-800 shadow-md' : 'bg-white/10 text-white/70' }}"
                            @if($m === $month) aria-current="date" @endif>{{ $short }}</li>
                    @endforeach
                </ol>
                @if($inSeason->isNotEmpty())
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach($inSeason as $p)
                            <a href="{{ route('products.show', $p) }}"
                               class="group flex items-center gap-3 rounded-xl bg-white/10 hover:bg-white/20 ring-1 ring-white/15 p-2 pr-3 backdrop-blur-sm transition duration-150">
                                @if($p->thumbnail)
                                    <img src="{{ storage_url($p->thumbnail) }}" alt="" class="w-11 h-11 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                                @else
                                    <span class="w-11 h-11 rounded-lg bg-white/15 flex items-center justify-center shrink-0" aria-hidden="true">🌱</span>
                                @endif
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold truncate">{{ $p->localized_name }}</span>
                                    <span class="block text-xs text-success-100/80"><x-ui.price :amount="$p->price" /></span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    </div>{{-- /warm band --}}

    {{-- ── Seller CTA (the footer's top margin gives the space below) ──── --}}
    <section class="px-4 pt-16">
        <div class="sm-ring-gradient max-w-6xl mx-auto rounded-2xl p-px shadow-2xl shadow-brand-900/20">
            <div class="relative isolate overflow-hidden rounded-2xl bg-stone-950 text-white px-6 py-14 sm:px-12 sm:py-16">
                <div class="absolute inset-0 -z-10" style="background: radial-gradient(50% 80% at 85% 0%, rgba(249, 115, 22, 0.4) 0%, rgba(249, 115, 22, 0) 70%), radial-gradient(40% 60% at 5% 100%, rgba(16, 185, 129, 0.22) 0%, rgba(16, 185, 129, 0) 70%);" aria-hidden="true"></div>
                <div class="sm-grid-lines absolute inset-0 -z-10" aria-hidden="true"></div>
                <div class="grid lg:grid-cols-[1.3fr_1fr] gap-10 items-center">
                    <div class="text-center lg:text-left">
                        <p class="inline-flex items-center gap-1.5 rounded-full bg-brand-500/15 ring-1 ring-brand-400/30 text-brand-200 px-3 py-1 text-xs font-bold uppercase tracking-wider mb-4">{{ __('home.maker_eyebrow') }}</p>
                        <h2 class="text-3xl sm:text-5xl font-extrabold tracking-tight mb-4 text-balance">{{ __('home.join_smart_market') }}</h2>
                        <p class="text-white/65 max-w-md mx-auto lg:mx-0 leading-relaxed">{{ __('home.join_subtext') }}</p>
                        <div class="mt-8 flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3">
                            <a href="{{ route('register.seller') }}"
                               class="group inline-flex items-center gap-2 min-h-[48px] bg-gradient-to-br from-brand-500 to-brand-700 text-white font-bold px-7 rounded-xl hover:from-brand-600 active:scale-95 transition duration-150 shadow-lg shadow-brand-900/40">
                                {{ __('home.register_as_seller') }}
                                <svg class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                            <a href="{{ route('catalog') }}"
                               class="inline-flex items-center gap-2 min-h-[48px] bg-white/[0.06] ring-1 ring-white/20 text-white font-semibold px-7 rounded-xl hover:bg-white/15 active:scale-95 transition duration-150">
                                {{ __('home.cta_buyer') }}
                            </a>
                        </div>
                    </div>
                    <ul class="space-y-3">
                        @foreach([[__('home.perk_free'), $icons['bag']], [__('home.perk_badge'), $icons['shield']], [__('home.perk_seal'), $icons['qr']]] as [$perk, $path])
                            <li class="flex items-center gap-3.5 rounded-2xl bg-white/[0.05] ring-1 ring-white/10 backdrop-blur-sm p-4">
                                <span class="w-11 h-11 rounded-xl bg-success-500/15 text-success-300 ring-1 ring-success-400/25 flex items-center justify-center shrink-0" aria-hidden="true">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                                </span>
                                <span class="font-semibold text-white/90">{{ $perk }}</span>
                                <svg class="w-5 h-5 text-success-400 ml-auto shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

</x-layouts.app>
