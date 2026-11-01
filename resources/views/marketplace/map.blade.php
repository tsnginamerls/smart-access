<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('map.title') }} — Smart Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/map.js'])
    @livewireStyles
    @livewireScriptConfig
    <style>
        [x-cloak] { display: none !important; }
        .leaflet-popup-content-wrapper { border-radius: 12px !important; box-shadow: 0 8px 24px rgba(0,0,0,.18) !important; }
        .leaflet-popup-tip-container   { display: none !important; }
        .leaflet-container             { cursor: grab; font-family: system-ui, sans-serif; }
        .leaflet-container.leaflet-drag-target { cursor: grabbing; }
        .leaflet-control-attribution   { font-size: 10px !important; opacity: .7; }
        #marketplace-map               { height: 380px; width: 100%; }
        @media (min-width: 640px)  { #marketplace-map { height: 520px; } }
        @media (min-width: 1024px) { #marketplace-map { height: 660px; } }

        /* ── Cluster overrides ── */
        .marker-cluster-small, .marker-cluster-medium, .marker-cluster-large { background: transparent !important; }
        .marker-cluster-small div, .marker-cluster-medium div, .marker-cluster-large div { background: transparent !important; }

        /* ── Zoom controls — large, orange, clearly visible ── */
        .leaflet-control-zoom {
            border: none !important;
            box-shadow: 0 4px 16px rgba(0,0,0,.25) !important;
            border-radius: 12px !important;
            overflow: hidden;
        }
        .leaflet-control-zoom a {
            width: 44px !important;
            height: 44px !important;
            line-height: 44px !important;
            font-size: 22px !important;
            font-weight: 700 !important;
            color: #ea580c !important;
            background: #fff !important;
            border: none !important;
            border-bottom: 1px solid #f1f0ee !important;
            transition: background .15s, color .15s !important;
        }
        .leaflet-control-zoom a:last-child { border-bottom: none !important; }
        .leaflet-control-zoom a:hover {
            background: #ea580c !important;
            color: #fff !important;
        }

        /* ── Reset (home) button ── */
        .leaflet-bar a {
            width: 44px !important;
            height: 44px !important;
            line-height: 44px !important;
            font-size: 18px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            color: #ea580c !important;
            background: #fff !important;
            transition: background .15s, color .15s !important;
        }
        .leaflet-bar a:hover {
            background: #ea580c !important;
            color: #fff !important;
        }

        /* ── Seller marker entrance + fresh-harvest pulse ── */
        .marker-pin-wrap { animation: marker-drop-in .5s cubic-bezier(.34,1.56,.64,1) both; }
        @keyframes marker-drop-in {
            0%   { transform: translateY(-24px) scale(.4); opacity: 0; }
            60%  { transform: translateY(4px) scale(1.08); opacity: 1; }
            100% { transform: translateY(0) scale(1); opacity: 1; }
        }
        .marker-harvest-ring {
            position: absolute;
            inset: -7px;
            border-radius: 50%;
            background: rgba(22,163,74,.4);
            animation: marker-harvest-pulse 1.8s ease-out infinite;
            pointer-events: none;
        }
        @keyframes marker-harvest-pulse {
            0%   { transform: scale(.7); opacity: .9; }
            70%  { transform: scale(1.7); opacity: 0; }
            100% { opacity: 0; }
        }
        @media (prefers-reduced-motion: reduce) {
            .marker-pin-wrap { animation: none; }
            .marker-harvest-ring { animation: none; opacity: .55; }
        }
    </style>
</head>
<body class="h-full font-sans antialiased bg-stone-100">

    {{-- Top bar --}}
    <nav class="bg-white border-b border-stone-200 sticky top-0 z-50 h-14">
        <div class="max-w-7xl mx-auto px-4 h-full flex items-center justify-between">
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="sm-hit text-brand-600 hover:text-brand-700 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <span class="text-stone-300">|</span>
                <span class="font-semibold text-stone-800 text-sm">{{ __('map.title') }}</span>
                <span class="hidden sm:inline text-xs text-stone-400 ml-1">· Carrascal, Cantilan, Madrid, Carmen & Lanuza, Surigao del Sur</span>
            </div>
            <a href="{{ route('home') }}" class="text-sm font-medium text-brand-600 hover:text-brand-700">{{ __('map.browse_products') }} →</a>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-5" x-data="marketplaceMap()">

        {{-- Header --}}
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-xl font-bold text-stone-800">{{ __('map.community_marketplace') }}</h1>
                <p class="text-stone-500 text-sm mt-0.5">{{ __('map.find_verified_sellers') }}</p>
            </div>
            <div class="hidden sm:flex items-center gap-2 text-xs">
                <span class="bg-brand-50 text-brand-700 border border-brand-200 rounded-full px-3 py-1.5 font-medium"
                      x-text="sellers.length + ' ' + pluralize(sellers.length, '{{ __('map.word_seller') }}')"></span>
                <span class="bg-stone-50 text-stone-600 border border-stone-200 rounded-full px-3 py-1.5 font-medium"
                      x-text="sellers.reduce((a,s) => a + s.product_count, 0) + ' ' + pluralize(sellers.reduce((a,s) => a + s.product_count, 0), '{{ __('map.word_product') }}')"></span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

            {{-- ── Map ────────────────────────────────────────────────────── --}}
            <div class="lg:col-span-2">

                {{-- Layer toggle — plain HTML, always in DOM before map init --}}
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="text-xs text-stone-500 font-medium">{{ __('map.view_label') }}</span>
                    <button id="map-layer-street"
                            onclick="window._mapInstance && window._mapInstance.switchLayer('street')"
                            style="background:#ea580c;color:#fff;border-color:#c2410c;"
                            class="px-3 min-h-[44px] rounded-xl text-xs font-bold border transition-all">
                        🗺 {{ __('map.view_map') }}
                    </button>
                    <button id="map-layer-hybrid"
                            onclick="window._mapInstance && window._mapInstance.switchLayer('hybrid')"
                            style="background:rgba(255,255,255,0.95);color:#374151;border-color:rgba(0,0,0,.2);"
                            class="px-3 min-h-[44px] rounded-xl text-xs font-bold border transition-all">
                        ⊕ {{ __('map.view_hybrid') }}
                    </button>
                    <button id="map-layer-satellite"
                            onclick="window._mapInstance && window._mapInstance.switchLayer('satellite')"
                            style="background:rgba(255,255,255,0.95);color:#374151;border-color:rgba(0,0,0,.2);"
                            class="px-3 min-h-[44px] rounded-xl text-xs font-bold border transition-all">
                        🛰 {{ __('map.view_satellite') }}
                    </button>
                </div>

                {{-- Map container — fixed height in CSS, not Alpine binding --}}
                <div class="relative rounded-2xl overflow-hidden border border-stone-200 shadow-sm">
                    <div id="marketplace-map"></div>

                    {{-- Loading overlay --}}
                    <div x-show="loading" x-cloak
                         class="absolute inset-0 bg-stone-100/80 flex items-center justify-center z-[1000] rounded-2xl">
                        <div class="text-center">
                            <div class="w-10 h-10 border-4 border-brand-500 border-t-transparent rounded-full animate-spin mx-auto mb-2"></div>
                            <p class="text-sm text-stone-500 font-medium">{{ __('map.loading_map') }}</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 mt-2 px-0.5">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-stone-500">
                        <span class="flex items-center gap-1.5">
                            <span class="inline-block w-4 h-4 bg-brand-500 rounded-full border-2 border-white shadow-sm"></span>
                            {{ __('map.legend_seller') }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="inline-block w-4 h-4 bg-brand-500 rounded-full border-2 border-white shadow-sm text-white text-[11px] font-bold flex items-center justify-center">3</span>
                            {{ __('map.legend_cluster') }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="inline-block w-3.5 h-3.5 bg-info-600 rounded-full border-2 border-white shadow-sm ring-2 ring-info-300"></span>
                            {{ __('map.legend_your_location') }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <span class="relative inline-block w-4 h-4">
                                <span class="absolute inset-0 rounded-full bg-success-500/40 animate-ping"></span>
                                <span class="relative inline-block w-4 h-4 bg-brand-500 rounded-full border-2 border-white shadow-sm"></span>
                            </span>
                            {{ __('map.legend_fresh_harvest') }}
                        </span>
                    </div>
                    <p class="text-xs text-stone-400">
                        Imagery © Esri · <a href="https://openstreetmap.org/copyright" target="_blank" class="underline">OpenStreetMap</a>
                    </p>
                </div>
            </div>

            {{-- ── Seller list ─────────────────────────────────────────────── --}}
            <div class="flex flex-col gap-3">

                <div class="relative">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input x-model.debounce.200ms="search" type="search"
                           placeholder="{{ __('map.search_placeholder') }}"
                           class="w-full border border-stone-300 rounded-xl pl-9 pr-4 py-2.5 text-sm bg-white
                                  focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent">
                </div>

                <p class="text-xs text-stone-400 px-1 -mt-1"
                   x-text="filtered.length + ' ' + pluralize(filtered.length, '{{ __('map.word_verified_seller') }}') + '{{ __('map.found_suffix') }}'"></p>

                <div class="space-y-2 lg:overflow-y-auto lg:max-h-[580px]">

                    {{-- Skeleton loaders --}}
                    <template x-if="loading">
                        <div class="space-y-2">
                            <template x-for="i in 4" :key="i">
                                <div class="bg-white rounded-2xl border border-stone-200 p-4">
                                    <div class="h-4 bg-stone-200 rounded w-2/3 mb-2 shimmer"></div>
                                    <div class="h-3 bg-stone-200 rounded w-1/2 mb-3 shimmer"></div>
                                    <div class="h-3 bg-stone-200 rounded w-1/3 shimmer"></div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Seller cards --}}
                    <template x-for="seller in filtered" :key="seller.id">
                        <div class="bg-white rounded-2xl border border-stone-200 p-4 cursor-pointer group
                                    hover:border-brand-400 hover:shadow-md transition-all duration-150"
                             :class="activeSeller?.id === seller.id
                                         ? 'border-brand-500 shadow-md ring-1 ring-brand-300'
                                         : ''"
                             role="button" tabindex="0"
                             @click="focusSeller(seller)" @keydown.enter.prevent="focusSeller(seller)">

                            <div class="flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-stone-800 text-sm truncate group-hover:text-brand-700 transition-colors"
                                       x-text="seller.business_name || seller.user_name"></p>
                                    <p class="text-xs text-stone-500 mt-0.5 flex items-center gap-1">
                                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
                                        </svg>
                                        <span x-text="seller.barangay || seller.address || 'Carrascal, Cantilan, Madrid, Carmen & Lanuza'"></span>
                                    </p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <div class="flex justify-end">
                                        <template x-for="i in 5" :key="i">
                                            <svg class="w-3 h-3"
                                                 :class="i <= Math.round(seller.avg_rating || 0) ? 'text-warning-400' : 'text-stone-200'"
                                                 fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        </template>
                                    </div>
                                    <p class="text-xs text-stone-400 mt-0.5" x-text="seller.product_count + ' ' + pluralize(seller.product_count, '{{ __('map.word_product') }}')"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 mt-3">
                                <span class="text-xs px-2 py-0.5 rounded-full font-medium"
                                      :class="{
                                          'bg-success-100 text-success-700':  seller.capacity_status === 'available',
                                          'bg-warning-100 text-warning-700': seller.capacity_status === 'limited',
                                          'bg-danger-100 text-danger-600':      seller.capacity_status === 'unavailable',
                                      }"
                                      x-text="seller.capacity_status === 'available' ? '{{ __('map.status_open') }}' : seller.capacity_status === 'limited' ? '{{ __('map.status_limited') }}' : '{{ __('map.status_unavailable') }}'">
                                </span>
                                <span class="text-xs text-success-700 font-medium">{{ __('map.verified_badge') }}</span>
                            </div>

                            <p class="text-xs text-brand-500 font-medium mt-2 opacity-100 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100 transition-opacity"
                               x-show="hasPin(seller)">
                                {{ __('map.click_to_see_on_map') }}
                            </p>
                            <p class="text-xs text-stone-400 mt-2" x-show="! hasPin(seller)" x-cloak>{{ __('map.no_map_pin') }}</p>
                        </div>
                    </template>

                    <template x-if="!loading && filtered.length === 0">
                        <div class="text-center py-10 bg-white rounded-xl border border-stone-200 text-stone-400">
                            <svg class="w-10 h-10 mx-auto mb-2 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <p class="text-sm font-medium text-stone-500">{{ __('map.no_sellers_found') }}</p>
                            <p class="text-xs mt-1">{{ __('map.try_different_search') }}</p>
                        </div>
                    </template>

                </div>
            </div>
        </div>

        {{-- Stats --}}
        <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white rounded-2xl border border-stone-200 px-4 py-3 text-center">
                <p class="text-xl font-bold text-brand-600" x-text="sellers.length"></p>
                <p class="text-xs text-stone-500 mt-0.5">{{ __('map.stat_verified_sellers') }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-stone-200 px-4 py-3 text-center">
                <p class="text-xl font-bold text-brand-600" x-text="sellers.reduce((a,s) => a + s.product_count, 0)"></p>
                <p class="text-xs text-stone-500 mt-0.5">{{ __('map.stat_products_available') }}</p>
            </div>
            <div class="bg-white rounded-2xl border border-stone-200 px-4 py-3 text-center">
                <p class="text-xl font-bold text-brand-600">5</p>
                <p class="text-xs text-stone-500 mt-0.5">{{ __('map.stat_municipalities_covered') }}</p>
            </div>
        </div>

    </div>

    {{-- Strings map.js (a plain JS module, no access to Blade's __()) needs
         for the Leaflet popups. Bisaya nouns don't inflect for plural, so
         isBisaya just returns the word as-is instead of appending "s". --}}
    @php
        $mapTranslations = [
            'isBisaya'          => app()->getLocale() === 'bsy',
            'youAreHere'        => __('map.you_are_here'),
            'geoDenied'         => __('location.geo_denied'),
            'geoUnavailable'    => __('location.geo_unavailable'),
            'geoTimeout'        => __('location.geo_timeout'),
            'accuracyLabel'     => __('map.accuracy_label'),
            'outsideArea'       => __('map.outside_service_area'),
            'outsideAreaMsg'    => __('map.outside_area_message'),
            'lguVerified'       => __('map.lgu_verified'),
            'noRatingsYet'      => __('map.no_ratings_yet'),
            'viewStore'         => __('map.view_store'),
            'statusOpen'        => __('map.status_open'),
            'statusLimited'     => __('map.status_limited'),
            'statusUnavailable' => __('map.status_unavailable'),
            'wordProduct'       => __('map.word_product'),
            'freshHarvest'      => __('map.fresh_harvest'),
        ];
    @endphp
    <script>
    window.mapTranslations = @json($mapTranslations);

    function marketplaceMap() {
        return {
            sellers: [],
            search: '',
            loading: true,
            mapInstance: null,
            activeSeller: null,

            // English pluralizes by appending "s"; Bisaya nouns are invariant.
            pluralize(n, word) {
                return window.mapTranslations.isBisaya ? word : word + (n === 1 ? '' : 's');
            },

            get filtered() {
                const q = this.search.toLowerCase().trim();
                if (!q) return this.sellers;
                return this.sellers.filter(s =>
                    (s.business_name || s.user_name || '').toLowerCase().includes(q) ||
                    (s.barangay || '').toLowerCase().includes(q)
                );
            },

            async init() {
                // Abort fetch after 10 s so the spinner never hangs forever
                const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
                const tid  = setTimeout(() => ctrl && ctrl.abort(), 10000);
                try {
                    const res = await fetch('/api/marketplace/map', ctrl ? { signal: ctrl.signal } : {});
                    clearTimeout(tid);
                    this.sellers = await res.json();
                } catch (e) {
                    clearTimeout(tid);
                    this.sellers = [];
                }
                this.loading = false;
                await this.$nextTick();
                // Retry in case map.js module hasn't executed yet (module timing edge case)
                const tryInit = (attempts) => {
                    if (typeof window.initMarketplaceMap === 'function') {
                        this.mapInstance = window.initMarketplaceMap('marketplace-map', this.sellers);
                        window._mapInstance = this.mapInstance;
                    } else if (attempts > 0) {
                        setTimeout(() => tryInit(attempts - 1), 100);
                    }
                };
                tryInit(10);
            },

            hasPin(seller) {
                return Number.isFinite(parseFloat(seller.latitude)) && Number.isFinite(parseFloat(seller.longitude));
            },

            // Tapping a seller card scrolls up to the map (on phones the list is
            // below it) and opens that seller's pin. Uses the raw Leaflet map
            // (window._mapInstance), not Alpine's reactive copy of it.
            focusSeller(seller) {
                this.activeSeller = seller;
                const map = window._mapInstance;
                if (! map || ! this.hasPin(seller)) return;
                document.getElementById('marketplace-map').scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => map.focusSeller(parseFloat(seller.latitude), parseFloat(seller.longitude), seller.id), 350);
            },
        };
    }
    </script>


</body>
</html>
