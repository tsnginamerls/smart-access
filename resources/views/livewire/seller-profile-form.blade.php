<div class="max-w-xl space-y-5" x-data="profileMap('{{ $lat }}', '{{ $lng }}')">

    @if($successMessage)
        <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 text-sm flex items-center gap-3">
            <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            {{ $successMessage }}
        </div>
    @endif

    {{-- Seller identity banner --}}
    <div class="bg-gradient-to-r from-stone-900 to-stone-800 rounded-2xl p-5 flex flex-col sm:flex-row items-center sm:items-start gap-4 text-center sm:text-left">
        <div class="w-16 h-16 sm:w-14 sm:h-14 rounded-xl bg-gradient-to-br from-orange-500 to-orange-700 flex items-center justify-center text-white font-bold text-xl shrink-0 shadow-lg">
            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
        </div>
        <div class="min-w-0">
            <p class="text-white font-bold text-base truncate">{{ auth()->user()->name }}</p>
            <p class="text-stone-400 text-xs mt-0.5 truncate">{{ auth()->user()->email ?? auth()->user()->phone }}</p>
            <span class="inline-flex items-center justify-center sm:justify-start mt-1.5 text-[10px] font-semibold uppercase tracking-wide px-2 py-0.5 rounded-md bg-orange-600/20 text-orange-400 border border-orange-600/30">Seller</span>
        </div>
    </div>

    {{-- Business Details --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">Business Details</h3>
                <p class="text-xs text-stone-400">Your business name, story, and payment info</p>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1.5">Business Name</label>
                <input wire:model="business_name" type="text" placeholder="e.g. Dela Cruz Farm Products"
                       class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1.5">About / Story</label>
                <textarea wire:model="bio" rows="4" placeholder="Tell customers about your business, products, and mission…"
                          class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent resize-none"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1.5">GCash Number</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    </div>
                    <input wire:model="gcash_number" type="text" placeholder="09xxxxxxxxx"
                           class="w-full border border-stone-300 rounded-xl pl-11 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                </div>
            </div>
        </div>
    </div>

    {{-- Location --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">Location</h3>
                <p class="text-xs text-stone-400">Click the map or drag the pin to update your location</p>
            </div>
        </div>
        <div class="p-6 space-y-4">
            <div id="profile-map" class="w-full rounded-xl border border-stone-200 overflow-hidden" style="height:280px;"></div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-medium text-stone-500 mb-1.5">Latitude</label>
                    <input wire:model="lat" x-model="lat" type="text" readonly
                           class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-sm bg-stone-50 font-mono text-stone-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-stone-500 mb-1.5">Longitude</label>
                    <input wire:model="lng" x-model="lng" type="text" readonly
                           class="w-full border border-stone-200 rounded-xl px-4 py-2.5 text-sm bg-stone-50 font-mono text-stone-500">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1.5">Street / Sitio Address</label>
                <input wire:model="address" type="text" placeholder="e.g. Sitio Maharlika, Poblacion"
                       class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
            </div>
        </div>
    </div>

    {{-- Save Button --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center gap-3">
        <button wire:click="save"
                class="w-full sm:w-auto bg-orange-600 text-white font-semibold px-6 py-3 sm:py-2.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            Save Profile
        </button>
        <p class="text-xs text-stone-400">Changes are saved immediately</p>
    </div>

</div>

<script>
function profileMap(initLat, initLng) {
    return {
        lat: initLat, lng: initLng,
        init() {
            this.$nextTick(() => {
                if (window.initPickerMap) {
                    window.initPickerMap('profile-map', initLat || null, initLng || null, (lat, lng) => {
                        this.lat = lat;
                        this.lng = lng;
                        @this.set('lat', lat);
                        @this.set('lng', lng);
                    });
                }
            });
        }
    }
}
</script>
