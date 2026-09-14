<x-layouts.dashboard title="My Live Location">
    @vite(['resources/js/rider-location.js'])
    <style>
        [x-cloak] { display: none !important; }
        .leaflet-container { cursor: grab; font-family: system-ui, sans-serif; }
        .leaflet-container.leaflet-drag-target { cursor: grabbing; }
        .leaflet-control-attribution { font-size: 10px !important; opacity: .7; }
        #rider-location-map { height: 380px; width: 100%; }
        @media (min-width: 640px) { #rider-location-map { height: 480px; } }
        .rider-location-status {
            font-size: .8125rem; padding: .625rem .875rem; border-radius: .75rem;
            background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; margin-bottom: 1rem;
        }
        .rider-location-status--error {
            background: #fef2f2; color: #b91c1c; border-color: #fecaca;
        }
    </style>

    <x-slot:heading>
        <div>
            <h1 class="text-xl font-bold text-stone-800 leading-tight">{{ __('rider_location.page_title') }}</h1>
            <p class="text-sm text-stone-500 mt-0.5">{{ __('rider_location.page_sub') }}</p>
        </div>
    </x-slot:heading>

    <a href="{{ route('rider.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm text-orange-600 hover:text-orange-700 font-medium mb-4">
        {{ __('rider_location.back_to_dashboard') }}
    </a>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4">
        <div id="rider-location-map-status" class="rider-location-status" hidden></div>
        <div id="rider-location-map" class="rounded-xl overflow-hidden"></div>
    </div>

    {{-- rider-location.js has no access to Blade's __() — same pattern as
         marketplace/map.blade.php's window.mapTranslations. --}}
    @php
        $riderLocationStrings = [
            'waitingForFix'     => __('rider_location.waiting_for_fix'),
            'permissionDenied'  => __('rider_location.permission_denied'),
            'unavailable'       => __('rider_location.unavailable'),
            'timeout'           => __('rider_location.timeout'),
            'unsupported'       => __('rider_location.unsupported'),
            'accuracyLabel'     => __('rider_location.accuracy_label'),
            'liveBadge'         => __('rider_location.live_badge'),
        ];
    @endphp
    <script>
        (function tryInit(attempts) {
            if (typeof window.initRiderLocationMap === 'function') {
                window.initRiderLocationMap('rider-location-map', @json($riderLocationStrings));
            } else if (attempts > 0) {
                // rider-location.js is a module script — it may not have
                // finished executing yet when this inline script runs.
                setTimeout(() => tryInit(attempts - 1), 100);
            }
        })(20);
    </script>
</x-layouts.dashboard>
