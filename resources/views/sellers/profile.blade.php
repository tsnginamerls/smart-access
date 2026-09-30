<x-layouts.app :title="$seller->business_name ?? $seller->user->name">

@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css">
<style>
    .leaflet-container { z-index: 0; }
    #seller-location-map { border-radius: 0; }
    .leaflet-control-layers { font-size: 13px; border-radius: 10px !important; box-shadow: 0 2px 10px rgba(0,0,0,0.18) !important; border: none !important; }
    .leaflet-control-layers-expanded { padding: 10px 14px !important; min-width: 110px; }
    .leaflet-control-layers label { display: flex; align-items: center; gap: 8px; padding: 4px 0; cursor: pointer; font-size: 13px; color: #1c1917; }
    .leaflet-control-layers-toggle { width: 34px !important; height: 34px !important; border-radius: 8px !important; background-color: #fff !important; box-shadow: 0 1px 5px rgba(0,0,0,0.2) !important; }
    .leaflet-control-layers-separator { border-top-color: #e7e5e4 !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>
@endpush
    <div class="max-w-5xl mx-auto px-4 py-8" x-data="sellerProfile({{ $seller->id }})">

        {{-- Header card --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden mb-6">
            {{-- Top accent strip --}}
            <div class="h-2 bg-gradient-to-r from-orange-500 to-orange-400"></div>
            <div class="p-6">
                <div class="flex flex-col sm:flex-row gap-5">
                    {{-- Avatar --}}
                    @if($seller->user->avatar)
                        <img src="{{ storage_url($seller->user->avatar) }}"
                             alt="{{ $seller->user->name }}"
                             class="w-24 h-24 rounded-2xl object-cover shrink-0 shadow-md ring-2 ring-orange-100">
                    @else
                        <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 flex items-center justify-center text-4xl shrink-0 font-bold text-white shadow-md shadow-orange-100">
                            {{ strtoupper(substr($seller->business_name ?? $seller->user->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5 mb-1.5">
                            <h1 class="text-xl font-bold text-stone-800">{{ $seller->business_name ?? $seller->user->name }}</h1>
                            @if($seller->lgu_verified)
                                <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 border border-green-200 text-xs font-semibold px-2.5 py-1 rounded-full">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                    {{ __('trust.lgu_verified') }}
                                </span>
                            @endif
                            {{-- Trust badges (panel feedback: trust/safety) — only shown when earned, never an empty state --}}
                            @if($seller->user->isIdVerified())
                                <span class="inline-flex items-center gap-1 bg-blue-100 text-blue-700 border border-blue-200 text-xs font-semibold px-2.5 py-1 rounded-full">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    {{ __('trust.id_verified') }}
                                </span>
                            @endif
                            @if($seller->trustBadges()['orders_completed'])
                                <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-700 border border-amber-200 text-xs font-semibold px-2.5 py-1 rounded-full">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    {{ __('trust.orders_completed', ['count' => $seller->trustBadges()['orders_completed']]) }}
                                </span>
                            @endif
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold
                                {{ $seller->capacity_status === 'available' ? 'bg-green-100 text-green-700 border border-green-200' : ($seller->capacity_status === 'limited' ? 'bg-yellow-100 text-yellow-700 border border-yellow-200' : 'bg-red-100 text-red-600 border border-red-200') }}">
                                {{ $seller->capacity_status === 'available' ? __('seller.open_for_orders') : ($seller->capacity_status === 'limited' ? __('seller.limited_stock') : __('seller.unavailable_label')) }}
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 text-sm text-stone-500 mb-1">
                            <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $seller->address ?? 'Surigao del Sur' }}
                        </div>
                        <div class="flex items-center gap-1.5 text-xs text-stone-400 mb-3">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            {{ __('seller.member_since', ['date' => $seller->created_at->format('F Y')]) }}
                        </div>
                        @if($seller->bio)
                            <p class="text-sm text-stone-600 leading-relaxed mb-3">{{ $seller->bio }}</p>
                        @endif
                        <div class="flex items-center gap-5 text-sm">
                            <div class="flex items-center gap-1.5 text-stone-600">
                                <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <strong x-text="data?.seller?.products?.length ?? '…'"></strong>
                                <span class="text-stone-400">{{ __('seller.products_count_suffix') }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-stone-600">
                                <svg class="w-4 h-4 text-yellow-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                <strong x-text="data?.avg_rating ?? '…'"></strong>
                                <span class="text-stone-400">/ 5</span>
                            </div>
                        </div>

                        {{-- Follow / Followers --}}
                        <livewire:follow-seller-button :seller="$seller" :key="'follow-'.$seller->id" />

                        {{-- Message Seller button --}}
                        @auth
                            @if(auth()->user()->isBuyer())
                                <div class="mt-4">
                                    <a href="{{ route('messages.start', $seller->user_id) }}"
                                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-orange-600 text-white font-semibold text-sm rounded-xl hover:bg-orange-700 active:scale-95 transition-all shadow-sm shadow-orange-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                        </svg>
                                        {{ __('seller.message_seller') }}
                                    </a>
                                </div>
                            @endif
                        @else
                            <div class="mt-4">
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center gap-2 px-5 py-2.5 border-2 border-stone-300 text-stone-600 font-medium text-sm rounded-xl hover:border-orange-400 hover:text-orange-600 transition-all">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                    </svg>
                                    {{ __('seller.login_to_message_seller') }}
                                </a>
                            </div>
                        @endauth
                    </div>

                    {{-- Growth Score --}}
                    <div class="shrink-0 text-center">
                        <div class="relative w-20 h-20 mx-auto mb-1" x-ref="growthRing"
                             x-effect="data && window.animateGrowthRing($refs.growthRing, data.growth_score)">
                            <svg class="w-20 h-20 -rotate-90" viewBox="0 0 80 80">
                                <circle cx="40" cy="40" r="34" fill="none" stroke="#e7e5e4" stroke-width="8"/>
                                <circle class="growth-ring-progress" cx="40" cy="40" r="34" fill="none" stroke="#dc2626" stroke-width="8"
                                        stroke-linecap="round" stroke-dasharray="0 213.6" style="transition: stroke .3s linear"/>
                            </svg>
                            <span class="growth-ring-value absolute inset-0 flex items-center justify-center text-lg font-bold text-stone-700">…</span>
                        </div>
                        <p class="text-xs text-stone-500 font-semibold">{{ __('seller.growth_score_label') }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Products --}}
            <div class="lg:col-span-2">
                <div class="flex items-center gap-3 mb-4">
                    <h2 class="text-lg font-bold text-stone-800">{{ __('seller.products_heading') }}</h2>
                    <div class="flex-1 h-px bg-stone-200"></div>
                    <span class="text-xs text-stone-400 bg-stone-100 px-2.5 py-1 rounded-full font-medium" x-text="(data?.seller?.products?.length ?? 0) + ' {{ __('seller.items_suffix') }}'"></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    <template x-for="product in data?.seller?.products ?? []" :key="product.id">
                        <a :href="'/products/' + product.id" class="bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md hover:border-orange-200 transition-all group">
                            <template x-if="product.thumbnail">
                                <img :src="product.thumbnail_url" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" decoding="async">
                            </template>
                            <template x-if="!product.thumbnail">
                                <div class="w-full aspect-square bg-orange-50 flex items-center justify-center text-3xl">🛒</div>
                            </template>
                            <div class="p-3">
                                <p class="text-sm font-semibold text-stone-800 truncate" x-text="product.name_en"></p>
                                <p class="text-orange-600 font-bold text-sm mt-1" x-text="'₱' + Number(product.price).toFixed(2)"></p>
                            </div>
                        </a>
                    </template>
                </div>
            </div>

            {{-- Map + Info --}}
            <div class="space-y-4">
                @if($seller->latitude && $seller->longitude)
                    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm">
                        <div class="px-4 pt-4 pb-2">
                            <h3 class="font-semibold text-stone-800 text-sm flex items-center gap-2">
                                <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                {{ __('seller.seller_location_heading') }}
                            </h3>
                            @if($seller->address)
                                <p class="text-xs text-stone-500 mt-1">{{ $seller->address }}</p>
                            @endif
                        </div>
                        <div id="seller-location-map" style="height:360px;"></div>
                        <div class="px-4 py-3 bg-green-50 border-t border-green-100 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-green-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            <p class="text-xs text-green-700 font-semibold">{{ __('seller.location_verified_lgu') }}</p>
                        </div>
                    </div>
                @endif

                <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4">
                    <h3 class="font-semibold text-stone-800 text-sm mb-4 flex items-center gap-2">
                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        {{ __('seller.growth_score_breakdown') }}
                    </h3>
                    <div class="space-y-3 text-xs text-stone-600">
                        <div class="flex justify-between items-center">
                            <span class="text-stone-500">{{ __('seller.order_completion_rate') }}</span>
                            <span class="font-semibold text-stone-700 bg-stone-100 px-2 py-0.5 rounded-lg">{{ __('seller.up_to_40_pts') }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-stone-500">{{ __('seller.average_customer_rating') }}</span>
                            <span class="font-semibold text-stone-700 bg-stone-100 px-2 py-0.5 rounded-lg">{{ __('seller.up_to_30_pts') }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-stone-500">{{ __('seller.total_revenue') }}</span>
                            <span class="font-semibold text-stone-700 bg-stone-100 px-2 py-0.5 rounded-lg">{{ __('seller.up_to_30_pts') }}</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-stone-100 flex justify-between font-semibold text-sm">
                        <span class="text-stone-700">{{ __('seller.your_score') }}</span>
                        <span class="text-orange-600 font-bold" x-text="(data?.growth_score ?? '…') + ' / 100'"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function sellerProfile(sellerId) {
        return {
            data: null,
            async init() {
                const res = await fetch(`/api/sellers/${sellerId}`);
                this.data = await res.json();

                @if($seller->latitude && $seller->longitude)
                await this.$nextTick();

                const LAT = {{ $seller->latitude }};
                const LNG = {{ $seller->longitude }};

                const map = L.map('seller-location-map', { zoomControl: true, dragging: true, scrollWheelZoom: false, tap: false })
                    .setView([LAT, LNG], 15);

                const street = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19, attribution: '© OpenStreetMap'
                }).addTo(map);

                // Satellite: Esri World Imagery — high-res tiles up to z17
                const satellite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19, maxNativeZoom: 17, attribution: '© Esri World Imagery'
                });

                // Hybrid: satellite tiles + road/label overlay
                const hybrid = L.layerGroup([
                    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, maxNativeZoom: 17 }),
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, opacity: 0.45 })
                ]);

                const terrain = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                    maxZoom: 17, attribution: '© OpenTopoMap'
                });

                const light = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                    maxZoom: 19, attribution: '© CartoDB'
                });

                const layerCtrl = L.control.layers({
                    'Street':    street,
                    'Satellite': satellite,
                    'Hybrid':    hybrid,
                    'Terrain':   terrain,
                    'Light':     light,
                }, null, { position: 'topright', collapsed: true }).addTo(map);

                map.on('baselayerchange', function (e) {
                    if (e.name === 'Satellite' || e.name === 'Hybrid') {
                        map.setZoom(16);
                    } else {
                        map.setZoom(15);
                    }
                });

                const icon = L.divIcon({
                    html: `<div style="width:34px;height:34px;background:#f4891a;border:3px solid #fff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 2px 8px rgba(0,0,0,0.35);"></div>`,
                    iconSize: [34, 34],
                    iconAnchor: [17, 34],
                    className: ''
                });
                L.marker([LAT, LNG], { icon })
                    .addTo(map)
                    .bindPopup('<strong style="font-size:13px;">{{ addslashes($seller->business_name ?? $seller->user->name) }}</strong><br><span style="font-size:12px;color:#78716c;">{{ addslashes($seller->address ?? '') }}</span>')
                    .openPopup();
                @endif
            }
        }
    }
    </script>
</x-layouts.app>
