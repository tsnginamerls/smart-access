@props([
    'lat' => null,
    'lng' => null,
    'town' => null,
    // Plain form: names of the hidden inputs to submit.
    'nameLat' => null,
    'nameLng' => null,
    // Livewire: component properties to keep in sync.
    'wireLat' => null,
    'wireLng' => null,
])

{{-- Optional map pin (window.smPinMap, partials/pin-map-script). Tap the
     map, drag the pin, or "Use my location". Recenters on the chosen town
     (the `sm-town-changed` browser event) until a pin is placed. --}}
<div wire:ignore
     x-data="{
        lat: @js($lat), lng: @js($lng), geoError: 0, locating: false, picker: null,
        centers: @js(config('locations.centers')), fallback: @js(config('locations.default_center')),
        wireProps: @js($wireLat ? ['lat' => $wireLat, 'lng' => $wireLng] : null),
        init() {
            this.picker = window.smPinMap(this.$refs.map, {
                lat: this.lat, lng: this.lng,
                center: this.centers[@js($town)] || this.fallback,
                onChange: (la, ln) => {
                    this.lat = la; this.lng = ln; this.geoError = 0;
                    if (this.wireProps) { this.$wire.$set(this.wireProps.lat, la, false); this.$wire.$set(this.wireProps.lng, ln, false); }
                },
            });
        },
        townChanged(town) { this.picker && this.picker.ready.then(api => api.recenter(this.centers[town])); },
        locate() {
            if (! this.picker || this.locating) return;
            this.locating = true; this.geoError = 0;
            this.picker.ready.then(api => api.locate(code => { this.locating = false; this.geoError = code || 0; }))
                .catch(() => { this.locating = false; this.geoError = 2; });
        },
        pinCenter() { this.picker && this.picker.ready.then(api => api.pinCenter()); },
     }"
     @sm-town-changed.window="townChanged($event.detail.town)"
     {{ $attributes->merge(['class' => '']) }}>
    <div class="relative">
        <div x-ref="map" class="h-64 rounded-xl border border-stone-200 overflow-hidden z-0 bg-stone-100"></div>
        {{-- Centre crosshair for "Pin the centre" (above Leaflet's panes, never blocks taps). --}}
        <div class="pointer-events-none absolute inset-0 flex items-center justify-center" style="z-index: 500" aria-hidden="true">
            <svg class="w-6 h-6 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M12 3v6m0 6v6M3 12h6m6 0h6"/></svg>
        </div>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
        <p class="text-xs">
            <span x-show="lat" class="text-success-700 font-medium">✓ {{ __('location.pinned') }}</span>
            <span x-show="!lat" class="text-stone-500">{{ __('location.pin_hint') }}</span>
            <span x-show="geoError === 1" x-cloak class="block text-warning-700 mt-0.5">{{ __('location.geo_denied') }}</span>
            <span x-show="geoError === 2" x-cloak class="block text-warning-700 mt-0.5">{{ __('location.geo_unavailable') }}</span>
            <span x-show="geoError === 3" x-cloak class="block text-warning-700 mt-0.5">{{ __('location.geo_timeout') }}</span>
        </p>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="pinCenter()"
                    class="text-xs font-semibold text-white bg-brand-600 hover:bg-brand-700 px-3 py-1.5 rounded-full transition-colors">
                📌 {{ __('location.pin_center') }}
            </button>
            <button type="button" @click="locate()" :disabled="locating"
                    class="text-xs font-semibold text-brand-600 bg-brand-50 hover:bg-brand-200 px-3 py-1.5 rounded-full transition-colors disabled:opacity-60">
                <span x-show="! locating">📍 {{ __('location.use_my_location') }}</span>
                <span x-show="locating" x-cloak>⏳ {{ __('location.locating') }}</span>
            </button>
        </div>
    </div>
    @if($nameLat)
        <input type="hidden" name="{{ $nameLat }}" :value="lat ?? ''">
        <input type="hidden" name="{{ $nameLng }}" :value="lng ?? ''">
    @endif
</div>
