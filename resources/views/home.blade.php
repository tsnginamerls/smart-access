<x-layouts.app title="Home">

    {{-- Hero --}}
    <section class="relative overflow-hidden text-white" style="min-height: 90vh;">

        {{-- Background photo --}}
        <div class="absolute inset-0">
            <img src="{{ asset('images/hero-bg.png') }}"
                 alt="Smart Market — {{ __('home.hero_headline_1') }} {{ __('home.hero_headline_2') }}"
                 class="w-full h-full object-cover object-center"
                 fetchpriority="high" decoding="async">
            {{-- Dark left-side overlay for text legibility --}}
            <div class="absolute inset-0" style="background: linear-gradient(105deg, rgba(10,6,2,0.78) 0%, rgba(10,6,2,0.60) 50%, rgba(10,6,2,0.25) 100%);"></div>
        </div>

        {{-- Content — centered vertically with explicit top padding to clear the navbar --}}
        <div class="relative w-full max-w-6xl mx-auto px-5 sm:px-10"
             style="padding-top: 140px; padding-bottom: 100px;">
            <div class="max-w-lg">

                {{-- Location badge --}}
                <span class="inline-flex items-center gap-2 bg-white/15 text-white/90 text-xs font-semibold px-4 py-2 rounded-full mb-6 backdrop-blur-sm border border-white/20">
                    <span>🇵🇭</span>
                    Carrascal · Cantilan · Madrid · Carmen · Lanuza, Surigao del Sur
                </span>

                {{-- Headline --}}
                <h1 class="font-extrabold leading-tight mb-4"
                    style="font-size: clamp(2.2rem, 4.5vw, 3.5rem); text-shadow: 0 2px 20px rgba(0,0,0,0.5);">
                    {{ __('home.hero_headline_1') }}<br>
                    <span style="color: #fbbf24;">{{ __('home.hero_headline_2') }}</span>
                </h1>

                {{-- Sub-text --}}
                <p class="mb-8 leading-relaxed max-w-sm"
                   style="font-size: 1.05rem; color: rgba(255,255,255,0.82); text-shadow: 0 1px 6px rgba(0,0,0,0.4);">
                    {{ __('home.hero_subtext') }}
                </p>

                {{-- CTA buttons --}}
                <div class="flex flex-col sm:flex-row gap-4 mb-10">
                    <a href="{{ route('catalog') }}"
                       class="inline-flex items-center justify-center gap-2.5 bg-orange-500 hover:bg-orange-600 active:scale-95 text-white font-bold rounded-2xl transition-all shadow-lg"
                       style="padding: 14px 36px; font-size: 1rem; letter-spacing: 0.01em;">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        {{ __('home.browse_products') }}
                    </a>
                    <a href="{{ route('marketplace.map') }}"
                       class="inline-flex items-center justify-center gap-2.5 bg-white/15 hover:bg-white/25 active:scale-95 border border-white/35 text-white font-semibold rounded-2xl transition-all backdrop-blur-sm"
                       style="padding: 14px 36px; font-size: 1rem; letter-spacing: 0.01em;">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                        {{ __('home.view_seller_map') }}
                    </a>
                </div>

                {{-- Trust chips — clearly separated below buttons --}}
                <div class="flex flex-wrap gap-2">
                    @foreach([__('home.chip_verified_sellers'), __('home.chip_direct_from_farmers'), __('home.chip_sms_alerts')] as $chip)
                        <span class="inline-flex items-center bg-black/35 backdrop-blur-sm text-white/75 text-xs font-medium px-3 py-1.5 rounded-full border border-white/15">
                            {{ $chip }}
                        </span>
                    @endforeach
                </div>

            </div>
        </div>

        {{-- Scroll hint --}}
        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 animate-bounce opacity-50 pointer-events-none">
            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </section>

    {{-- Impact Counter --}}
    <section class="bg-stone-900 text-white py-12" x-data="impactCounter()">
        <div class="max-w-5xl mx-auto px-4">
            <p class="text-center text-stone-500 text-xs font-semibold uppercase tracking-widest mb-8">{{ __('home.impact_heading') }}</p>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-px bg-stone-700 rounded-2xl overflow-hidden">
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.families"></div>
                    <div class="text-stone-400 text-sm leading-tight">{{ __('home.impact_families') }}<br>{{ __('home.impact_supported') }}</div>
                </div>
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.earnings"></div>
                    <div class="text-stone-400 text-sm leading-tight">{{ __('home.impact_total') }}<br>{{ __('home.impact_earnings') }}</div>
                </div>
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.orders"></div>
                    <div class="text-stone-400 text-sm leading-tight">{{ __('home.impact_orders') }}<br>{{ __('home.impact_completed') }}</div>
                </div>
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.sellers"></div>
                    <div class="text-stone-400 text-sm leading-tight">{{ __('home.impact_verified') }}<br>{{ __('home.impact_sellers') }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured Products --}}
    <section class="max-w-7xl mx-auto px-4 py-12">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-stone-800">{{ __('home.featured_products') }}</h2>
                <p class="text-stone-500 text-sm mt-1">{{ __('home.featured_products_sub') }}</p>
            </div>
            <a href="{{ route('catalog') }}" class="text-sm font-medium text-orange-600 hover:text-orange-700 flex items-center gap-1">
                {{ __('home.view_all') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <livewire:product-grid :featured="true" />
    </section>

    {{-- Category Quick Links --}}
    <section class="bg-stone-50 border-y border-stone-200 py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl font-bold text-stone-800">{{ __('home.shop_by_category') }}</h2>
                    <p class="text-stone-500 text-sm mt-0.5">{{ __('home.shop_by_category_sub') }}</p>
                </div>
                <a href="{{ route('catalog') }}" class="text-sm font-semibold text-orange-600 hover:text-orange-700 flex items-center gap-1 transition-colors">
                    {{ __('home.browse_all') }}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                @foreach(\App\Models\Category::where('active', true)->withCount('products')->get() as $cat)
                    @php
                        $sample = $cat->products()->whereNotNull('thumbnail')->latest()->first();
                    @endphp
                    <a href="{{ route('catalog') }}?categoryId={{ $cat->id }}"
                       class="group relative rounded-2xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 active:scale-[0.98]"
                       style="aspect-ratio: 4/3;">
                        {{-- Background image or gradient fallback --}}
                        @if($sample?->thumbnail)
                            <img src="{{ asset('storage/' . $sample->thumbnail) }}"
                                 alt="{{ $cat->localized_name }}"
                                 class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-500 ease-out"
                                 loading="lazy" decoding="async">
                        @else
                            <div class="absolute inset-0 bg-gradient-to-br from-orange-100 to-amber-200 flex items-center justify-center">
                                <span class="text-6xl opacity-60">{{ $cat->icon }}</span>
                            </div>
                        @endif

                        {{-- Dark gradient overlay for text legibility --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-black/5 group-hover:from-black/85 transition-all duration-300"></div>

                        {{-- Top-right: product count badge --}}
                        @if($cat->products_count > 0)
                            <div class="absolute top-3 right-3 bg-white/20 backdrop-blur-sm border border-white/30 text-white text-[11px] font-bold px-2 py-1 rounded-full">
                                {{ $cat->products_count }} {{ __('home.items_label') }}
                            </div>
                        @endif

                        {{-- Bottom: name --}}
                        <div class="absolute bottom-0 left-0 right-0 p-4">
                            <p class="text-white font-bold text-sm leading-tight drop-shadow-md">{{ $cat->localized_name }}</p>
                            @if($cat->products_count === 0)
                                <p class="text-white/60 text-[11px] mt-0.5">{{ __('home.coming_soon') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Harvest Calendar Teaser --}}
    <section class="max-w-7xl mx-auto px-4 pb-12">
        <div class="bg-gradient-to-r from-green-600 to-emerald-500 rounded-2xl p-6 sm:p-8 text-white flex flex-col sm:flex-row items-center gap-6">
            <div class="text-4xl sm:text-5xl shrink-0">🌾</div>
            <div class="flex-1 text-center sm:text-left">
                <h2 class="text-xl font-bold mb-1">{{ __('home.harvest_calendar') }}</h2>
                <p class="text-green-100 text-sm">{{ __('home.harvest_teaser') }}</p>
            </div>
            <a href="{{ route('harvest.calendar') }}"
               class="shrink-0 bg-white text-green-700 font-semibold px-6 py-2.5 rounded-xl hover:bg-green-50 active:scale-95 transition-all whitespace-nowrap">
                {{ __('home.view_harvest_calendar') }} →
            </a>
        </div>
    </section>

    {{-- Seller CTA --}}
    <section class="bg-orange-50 border-t border-orange-100 py-16 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <p class="text-orange-600 text-sm font-semibold uppercase tracking-widest mb-3">{{ __('home.maker_eyebrow') }}</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-stone-800 mb-3">{{ __('home.join_smart_market') }}</h2>
            <p class="text-stone-500 mb-8 max-w-md mx-auto leading-relaxed">{{ __('home.join_subtext') }}</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-10">
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_free') }}
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_badge') }}
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_sms') }}
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_seal') }}
                </div>
            </div>
            <a href="{{ route('register.seller') }}"
               class="inline-flex items-center gap-2 bg-orange-600 text-white font-semibold px-8 py-3.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all shadow-md shadow-orange-200">
                {{ __('home.register_as_seller') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </section>

    <script>
    function impactCounter() {
        function animateCount(from, to, setter, prefix = '', suffix = '') {
            const dur = 1200, step = 16;
            let current = from, start = null;
            const tick = ts => {
                if (!start) start = ts;
                const prog = Math.min((ts - start) / dur, 1);
                const eased = 1 - Math.pow(1 - prog, 3);
                current = Math.floor(from + (to - from) * eased);
                setter(prefix + current.toLocaleString() + suffix);
                if (prog < 1) requestAnimationFrame(tick);
                else setter(prefix + to.toLocaleString() + suffix);
            };
            requestAnimationFrame(tick);
        }
        return {
            display: { families: '—', earnings: '—', orders: '—', sellers: '—' },
            init() {
                fetch('/api/impact')
                    .then(r => r.json())
                    .then(d => {
                        animateCount(0, d.families_supported, v => this.display.families = v);
                        animateCount(0, parseFloat(d.total_earnings), v => this.display.earnings = '₱' + v.toLocaleString());
                        animateCount(0, d.orders_completed, v => this.display.orders = v);
                        animateCount(0, d.active_sellers, v => this.display.sellers = v);
                    })
                    .catch(() => {
                        this.display = { families: '0', earnings: '₱0', orders: '0', sellers: '0' };
                    });
            }
        }
    }
    </script>

</x-layouts.app>
