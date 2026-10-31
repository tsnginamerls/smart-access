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
    </style>
    @endpush

    @php
        // Panel feedback item 9: data-driven "Trending" products, additive
        // to (not a replacement for) the admin-curated Featured section
        // above. See Product::trending().
        $trending = \App\Models\Product::trending();
    @endphp

    {{-- Hero --}}
    <section class="relative overflow-hidden text-white" style="min-height: 90vh;">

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
            {{-- Dark left-side overlay for text legibility --}}
            <div class="absolute inset-0" style="background: linear-gradient(105deg, rgba(10,6,2,0.78) 0%, rgba(10,6,2,0.60) 50%, rgba(10,6,2,0.25) 100%);"></div>
        </div>

        {{-- Content — centered vertically with explicit top padding to clear the navbar --}}
        <div class="relative w-full max-w-6xl mx-auto px-5 sm:px-10"
             style="padding-top: 140px; padding-bottom: 100px;">
            <div class="max-w-lg">

                {{-- Location badge --}}
                <span class="reveal inline-flex items-center gap-2 bg-white/15 text-white/90 text-xs font-semibold px-4 py-2 rounded-full mb-6 backdrop-blur-sm border border-white/20">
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
                       class="inline-flex items-center justify-center gap-2.5 bg-brand-500 hover:bg-brand-600 active:scale-95 text-white font-bold rounded-2xl transition-all shadow-lg"
                       style="padding: 14px 36px; font-size: 1rem; letter-spacing: 0.01em;">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        {{ __('home.browse_products') }}
                    </a>
                    <a href="{{ route('harvest.calendar') }}"
                       class="inline-flex items-center justify-center gap-2.5 bg-white/15 hover:bg-white/25 active:scale-95 border border-white/35 text-white font-semibold rounded-2xl transition-all backdrop-blur-sm"
                       style="padding: 14px 36px; font-size: 1rem; letter-spacing: 0.01em;">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        {{ __('home.harvest_calendar') }}
                    </a>
                </div>

                {{-- Trust chips — clearly separated below buttons --}}
                <div class="flex flex-wrap gap-2">
                    @foreach([__('home.chip_verified_sellers'), __('home.chip_direct_from_farmers')] as $chip)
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

    {{-- Featured Products --}}
    <section class="max-w-7xl mx-auto px-4 py-12">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-stone-800">{{ __('home.featured_products') }}</h2>
                <p class="text-stone-500 text-sm mt-1">{{ __('home.featured_products_sub') }}</p>
            </div>
            <a href="{{ route('catalog') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700 flex items-center gap-1">
                {{ __('home.view_all') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <livewire:product-grid :featured="true" />
    </section>

    {{-- Trending Now (panel feedback item 9) --}}
    @if($trending->isNotEmpty())
        <section class="max-w-7xl mx-auto px-4 pb-12">
            <div class="mb-5">
                <h2 class="text-xl font-bold text-stone-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    {{ __('home.trending_now') }}
                </h2>
                <p class="text-stone-500 text-sm mt-1">{{ __('home.trending_subtitle') }}</p>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 reveal-grid">
                @foreach($trending as $p)
                    <a href="{{ route('products.show', $p) }}"
                       class="reveal bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all group">
                        @if($p->thumbnail)
                            {{-- Own box so image-fallback.js covers only the photo, never the name/price --}}
                            <div class="relative overflow-hidden">
                                <img src="{{ storage_url($p->thumbnail) }}" alt="{{ $p->localized_name }}" style="view-transition-name: product-image-{{ $p->id }}" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                            </div>
                        @else
                            <div style="view-transition-name: product-image-{{ $p->id }}" class="w-full aspect-square bg-brand-50 flex items-center justify-center text-2xl">🛍️</div>
                        @endif
                        <div class="p-2">
                            <p class="text-xs font-semibold text-stone-700 truncate">{{ $p->localized_name }}</p>
                            <p class="text-brand-600 font-bold text-xs mt-0.5"><x-ui.price :amount="$p->price" /></p>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Recently Viewed (panel feedback item 7) --}}
    <section class="max-w-7xl mx-auto px-4" x-data="recentlyViewed()">
        <template x-if="loading">
            <div class="pb-12">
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
            <div class="pb-12">
                <h2 class="text-xl font-bold text-stone-800 mb-5">{{ __('home.recently_viewed') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 reveal-grid">
                    <template x-for="p in items" :key="p.id">
                        <a :href="'/products/' + p.id"
                           class="reveal bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all group">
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

    {{-- Category Quick Links --}}
    <section class="bg-stone-50 border-y border-stone-200 py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl font-bold text-stone-800">{{ __('home.shop_by_category') }}</h2>
                    <p class="text-stone-500 text-sm mt-0.5">{{ __('home.shop_by_category_sub') }}</p>
                </div>
                <a href="{{ route('catalog') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700 flex items-center gap-1 transition-colors">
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
        <div class="bg-gradient-to-r from-success-600 to-success-500 rounded-2xl p-6 sm:p-8 text-white flex flex-col sm:flex-row items-center gap-6">
            <div class="text-4xl sm:text-5xl shrink-0">🌾</div>
            <div class="flex-1 text-center sm:text-left">
                <h2 class="text-xl font-bold mb-1">{{ __('home.harvest_calendar') }}</h2>
                <p class="text-success-100 text-sm">{{ __('home.harvest_teaser') }}</p>
            </div>
            <a href="{{ route('harvest.calendar') }}"
               class="shrink-0 bg-white text-success-700 font-semibold px-6 py-2.5 rounded-xl hover:bg-success-50 active:scale-95 transition-all whitespace-nowrap">
                {{ __('home.view_harvest_calendar') }} →
            </a>
        </div>
    </section>

    {{-- Seller CTA --}}
    <section class="bg-brand-50 border-t border-brand-100 py-16 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <p class="text-brand-600 text-sm font-semibold uppercase tracking-widest mb-3">{{ __('home.maker_eyebrow') }}</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-stone-800 mb-3">{{ __('home.join_smart_market') }}</h2>
            <p class="text-stone-500 mb-8 max-w-md mx-auto leading-relaxed">{{ __('home.join_subtext') }}</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-10">
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-success-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_free') }}
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-success-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_badge') }}
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-success-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    {{ __('home.perk_seal') }}
                </div>
            </div>
            <a href="{{ route('register.seller') }}"
               class="inline-flex items-center gap-2 bg-brand-600 text-white font-semibold px-8 py-3.5 rounded-xl hover:bg-brand-700 active:scale-95 transition-all shadow-md shadow-brand-200">
                {{ __('home.register_as_seller') }}
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </section>

</x-layouts.app>
