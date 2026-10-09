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
        lat: @js($lat), lng: @js($lng), geoError: false, picker: null,
        centers: @js(config('locations.centers')), fallback: @js(config('locations.default_center')),
        wireProps: @js($wireLat ? ['lat' => $wireLat, 'lng' => $wireLng] : null),
        init() {
            this.picker = window.smPinMap(this.$refs.map, {
                lat: this.lat, lng: this.lng,
                center: this.centers[@js($town)] || this.fallback,
                onChange: (la, ln) => {
                    this.lat = la; this.lng = ln; this.geoError = false;
                    if (this.wireProps) { this.$wire.$set(this.wireProps.lat, la, false); this.$wire.$set(this.wireProps.lng, ln, false); }
                },
                onError: () => { this.geoError = true; },
            });
        },
        townChanged(town) { this.picker && this.picker.ready.then(api => api.recenter(this.centers[town])); },
        locate() { this.picker && this.picker.ready.then(api => api.locate()); },
     }"
     @sm-town-changed.window="townChanged($event.detail.town)"
     {{ $attributes->merge(['class' => '']) }}>
    <div x-ref="map" class="h-64 rounded-xl border border-stone-200 overflow-hidden z-0 bg-stone-100"></div>
    <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
        <p class="text-xs">
            <span x-show="lat" class="text-green-700 font-medium">✓ {{ __('location.pinned') }}</span>
            <span x-show="!lat" class="text-stone-500">{{ __('location.pin_hint') }}</span>
            <span x-show="geoError" x-cloak class="block text-amber-700 mt-0.5">{{ __('location.geo_failed') }}</span>
        </p>
        <button type="button" @click="locate()"
                class="text-xs font-semibold text-orange-600 bg-orange-50 hover:bg-orange-200 px-3 py-1.5 rounded-full transition-colors">
            📍 {{ __('location.use_my_location') }}
        </button>
    </div>
    @if($nameLat)
        <input type="hidden" name="{{ $nameLat }}" :value="lat ?? ''">
        <input type="hidden" name="{{ $nameLng }}" :value="lng ?? ''">
    @endif
</div>
