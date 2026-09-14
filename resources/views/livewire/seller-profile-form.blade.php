<div x-data="profileMap('{{ $lat }}', '{{ $lng }}')">

    @if($successMessage)
        <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 mb-5 text-sm flex items-center gap-3">
            <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            {{ $successMessage }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 lg:gap-6 items-start">

        {{-- ====== LEFT COLUMN ====== --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Personal Information --}}
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-stone-800">Personal Information</h3>
                        <p class="text-xs text-stone-400">Your name, contact details, and password</p>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Full Name <span class="text-orange-500">*</span></label>
                        <input wire:model="name" type="text" placeholder="Your full name"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1.5">Email Address</label>
                            <input wire:model="email" type="email" placeholder="you@example.com"
                                   class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                            @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-1.5">Phone Number</label>
                            <input wire:model="phone" type="text" placeholder="09xxxxxxxxx"
                                   class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                            @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Password Change --}}
                    <div class="pt-2 border-t border-stone-100">
                        <p class="text-sm font-medium text-stone-700 mb-3">Change Password <span class="text-xs font-normal text-stone-400">(leave blank to keep current)</span></p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-stone-500 mb-1.5">New Password</label>
                                <input wire:model="new_password" type="password" placeholder="Min. 8 characters"
                                       class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                @error('new_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-stone-500 mb-1.5">Confirm New Password</label>
                                <input wire:model="confirm_password" type="password" placeholder="Repeat new password"
                                       class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                                @error('confirm_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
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
                        <p class="text-xs text-stone-400">Tap the map or drag the pin to update your location</p>
                    </div>
                </div>
                <div class="p-6 space-y-4">

                    {{-- Instruction tip --}}
                    <div class="flex items-start gap-2.5 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3">
                        <svg class="w-4 h-4 text-blue-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                        <p class="text-xs text-blue-800 leading-relaxed">
                            <strong>Tap anywhere on the map</strong> or <strong>drag the orange pin</strong> to set your exact stall or farm location.
                        </p>
                    </div>

                    {{-- Map — wire:ignore keeps Livewire from destroying the Leaflet instance on re-render --}}
                    <div wire:ignore id="profile-map" style="height:340px;width:100%;border-radius:12px;border:2px solid #e7e5e4;overflow:hidden;"></div>

                    {{-- Locate-me button --}}
                    <button type="button" id="profile-locate-btn" onclick="profileLocateMe()"
                            class="w-full flex items-center justify-center gap-2 border border-stone-300 bg-stone-50 hover:bg-orange-50 hover:border-orange-300 text-stone-600 hover:text-orange-700 text-sm font-semibold py-3 rounded-xl transition-all disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06z"/></svg>
                        <span id="profile-locate-text">Use my current location</span>
                    </button>
                    <p id="profile-map-notice" style="display:none" class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2 text-center">
                        Map is still loading — please wait a moment and try again.
                    </p>

                    {{-- Coordinate readouts --}}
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

                    <div>
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Municipality</label>
                        <select wire:model="municipality"
                                class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent bg-white">
                            <option value="">Select municipality</option>
                            @foreach(\App\Models\Seller::MUNICIPALITIES as $m)
                                <option value="{{ $m }}">{{ $m }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-stone-400 mt-1.5">Helps us suggest a nearby rider when you assign a delivery.</p>
                        @error('municipality')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>

        </div>{{-- /LEFT COLUMN --}}

        {{-- ====== RIGHT COLUMN ====== --}}
        <div class="space-y-5 lg:sticky lg:top-6">

            {{-- Profile Photo --}}
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
                <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-stone-800">Profile Photo</h3>
                        <p class="text-xs text-stone-400">Shown on your store and products</p>
                    </div>
                </div>
                <div class="p-6 flex flex-col items-center gap-4">

                    {{-- Current / preview photo --}}
                    <div class="relative group">
                        @if($photo)
                            {{-- Live preview of newly selected photo --}}
                            <img src="{{ $photo->temporaryUrl() }}"
                                 alt="Preview"
                                 class="w-20 h-20 rounded-full object-cover ring-2 ring-orange-400 shadow-md">
                            <span class="absolute -bottom-1 left-1/2 -translate-x-1/2 text-[10px] bg-orange-500 text-white px-2 py-0.5 rounded-full font-semibold whitespace-nowrap">New preview</span>
                        @elseif($currentPhoto)
                            <img src="{{ asset('storage/' . $currentPhoto) }}"
                                 alt="{{ auth()->user()->name }}"
                                 class="w-20 h-20 rounded-full object-cover ring-2 ring-orange-500 shadow-md">
                        @else
                            {{-- Default silhouette --}}
                            <div class="w-20 h-20 rounded-full bg-stone-200 ring-2 ring-stone-300 flex items-center justify-center shadow-inner">
                                <svg class="w-11 h-11 text-stone-400" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                                </svg>
                            </div>
                        @endif
                    </div>

                    <p class="text-sm font-bold text-stone-800 text-center">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-stone-400 text-center -mt-2">{{ auth()->user()->email ?? auth()->user()->phone }}</p>
                    <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-md bg-orange-500/10 text-orange-500 border border-orange-500/20">Seller</span>

                    {{-- Upload button --}}
                    <div class="w-full space-y-2" wire:loading.class="opacity-50 pointer-events-none" wire:target="photo">
                        <label for="profile-photo-input"
                               class="flex items-center justify-center gap-2 w-full border-2 border-dashed border-stone-300 hover:border-orange-400 hover:bg-orange-50/40 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                            <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                            <span class="text-sm font-medium text-stone-600 group-hover:text-orange-600 transition-colors">
                                {{ $currentPhoto || $photo ? 'Change photo' : 'Upload photo' }}
                            </span>
                            <input wire:model="photo" id="profile-photo-input" type="file" accept="image/*" class="sr-only">
                        </label>

                        <div wire:loading wire:target="photo" class="flex items-center justify-center gap-2 text-orange-600 text-xs py-1">
                            <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                            Uploading…
                        </div>

                        @error('photo')<p class="text-red-500 text-xs text-center">{{ $message }}</p>@enderror

                        @if($currentPhoto && !$photo)
                            <button type="button" wire:click="removePhoto" wire:confirm="Remove your profile photo?"
                                    class="w-full text-xs text-red-500 hover:text-red-600 font-medium py-1.5 rounded-xl hover:bg-red-50 transition-colors">
                                Remove photo
                            </button>
                        @endif
                    </div>

                    <p class="text-[11px] text-stone-400 text-center">PNG or JPG · max 5 MB</p>
                </div>
            </div>

            {{-- Save Button --}}
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5 space-y-3">
                <button wire:click="save"
                        wire:loading.attr="disabled"
                        wire:loading.class="opacity-60 cursor-not-allowed"
                        class="w-full bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm flex items-center justify-center gap-2">
                    <span wire:loading.remove wire:target="save">
                        <svg class="w-4 h-4 inline -mt-0.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        Save Profile
                    </span>
                    <span wire:loading wire:target="save" class="flex items-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        Saving…
                    </span>
                </button>
                <p class="text-[11px] text-stone-400 text-center">All changes saved when you click Save Profile</p>
            </div>

        </div>{{-- /RIGHT COLUMN --}}

    </div>{{-- /grid --}}

</div>

<script>
/* ── Alpine component: manages lat/lng display + boots the map ── */
function profileMap(initLat, initLng) {
    return {
        lat: initLat || '',
        lng: initLng || '',
        _built: false,
        init() {
            var self = this;

            /* Inject Leaflet CSS once (no z-index override — let Leaflet control its own layers) */
            if (!document.getElementById('sm-leaflet-css')) {
                var css = document.createElement('link');
                css.id  = 'sm-leaflet-css';
                css.rel = 'stylesheet';
                css.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css';
                document.head.appendChild(css);

                var st = document.createElement('style');
                /* border-radius applied to the map wrapper, not leaflet-container, to avoid clipping tiles */
                st.textContent = '#profile-map .leaflet-container{border-radius:10px}';
                document.head.appendChild(st);
            }

            if (typeof L !== 'undefined') {
                /* Leaflet already loaded (e.g. register page was open) */
                setTimeout(function () { self._buildMap(); }, 50);
                return;
            }

            if (!document.getElementById('sm-leaflet-js')) {
                var js  = document.createElement('script');
                js.id   = 'sm-leaflet-js';
                js.src  = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js';
                js.onload = function () { self._buildMap(); };
                document.head.appendChild(js);
            }
        },

        _buildMap() {
            if (this._built) return;
            this._built = true;

            var self = this;
            var hasCoords = initLat && initLng && parseFloat(initLat) !== 0 && parseFloat(initLng) !== 0;
            var lat = hasCoords ? parseFloat(initLat) : 9.23;
            var lng = hasCoords ? parseFloat(initLng) : 126.05;

            var map = L.map('profile-map', {
                center: [lat, lng],
                zoom:   hasCoords ? 16 : 12,
                zoomControl: true,
                scrollWheelZoom: true,
            });

            /* Primary: OpenStreetMap (no API key, always works) */
            var osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                maxZoom: 19,
            }).addTo(map);

            /* Satellite layer toggle */
            var sat = L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                { attribution: 'Imagery © Esri', maxZoom: 18, maxNativeZoom: 17 }
            );

            L.control.layers(
                { '🗺 Street': osm, '🛰 Satellite': sat },
                {}, { collapsed: false, position: 'topright' }
            ).addTo(map);

            /* Orange teardrop pin */
            var pin = L.divIcon({
                className: '',
                html: '<div style="width:30px;height:30px;background:#ea580c;border:3px solid #fff;' +
                      'border-radius:50% 50% 50% 0;transform:rotate(-45deg);' +
                      'box-shadow:0 4px 14px rgba(0,0,0,.4);"></div>',
                iconSize: [30, 30], iconAnchor: [15, 30], popupAnchor: [0, -36],
            });

            var marker = L.marker([lat, lng], { draggable: true, icon: pin }).addTo(map);

            /* Shared pin-placement logic */
            function placePin(latlng, skipSync) {
                marker.setLatLng(latlng);
                var latVal = latlng.lat.toFixed(7);
                var lngVal = latlng.lng.toFixed(7);
                self.lat = latVal;
                self.lng = lngVal;
                if (!skipSync) {
                    /* wire:ignore on the map div keeps Livewire from destroying it on re-render */
                    @this.set('lat', latVal);
                    @this.set('lng', lngVal);
                }
                marker.bindPopup(
                    '<div style="font-size:13px;font-weight:700;text-align:center;padding:2px 4px;">' +
                    '📍 Location pinned!<br>' +
                    '<span style="font-size:11px;color:#16a34a;font-weight:500;">✓ Click Save Profile to save</span></div>'
                ).openPopup();
            }

            map.on('click', function (e) { placePin(e.latlng); });
            marker.on('dragend', function (e) { placePin(e.target.getLatLng()); });

            /* Show the right initial popup */
            if (hasCoords) {
                marker.bindPopup(
                    '<div style="font-size:13px;font-weight:700;text-align:center;padding:2px 4px;">' +
                    '📍 Your saved location<br>' +
                    '<span style="font-size:11px;color:#78716c;font-weight:400;">Drag or tap map to adjust</span></div>'
                ).openPopup();
            } else {
                marker.bindPopup(
                    '<div style="font-size:13px;font-weight:700;text-align:center;padding:2px 4px;">' +
                    'Tap the map or drag the pin<br>' +
                    '<span style="font-size:11px;color:#78716c;font-weight:400;">to set your exact location</span></div>'
                ).openPopup();
            }

            /* Force tile repaint — needed when container was hidden/zero-size during init */
            [100, 300, 700, 1500].forEach(function (ms) {
                setTimeout(function () { map.invalidateSize(true); }, ms);
            });

            /* Expose to locate-me button */
            window._profileMap      = map;
            window._profileMarker   = marker;
            window._placeProfilePin = placePin;
        }
    }
}

/* ── "Use my current location" button ── */
function profileLocateMe() {
    var btn = document.getElementById('profile-locate-btn');
    var txt = document.getElementById('profile-locate-text');
    if (!btn || btn.disabled) return;

    if (!window._profileMap) {
        var notice = document.getElementById('profile-map-notice');
        if (notice) { notice.style.display = 'block'; }
        return;
    }

    btn.disabled    = true;
    txt.textContent = 'Detecting location…';

    function reset() {
        btn.disabled    = false;
        txt.textContent = 'Use my current location';
    }

    function pinAndFly(lat, lng, popup) {
        var latlng = L.latLng(lat, lng);
        /* Place pin first (syncs coordinates to Livewire) */
        window._placeProfilePin(latlng, false);
        /* Then animate the map — wire:ignore keeps the map alive through the Livewire re-render */
        window._profileMap.flyTo(latlng, 15, { animate: true, duration: 1.0 });
        if (popup) {
            setTimeout(function () {
                window._profileMarker
                    .bindPopup('<div style="font-size:13px;font-weight:700;text-align:center;padding:2px 4px;">' + popup + '</div>')
                    .openPopup();
            }, 1200);
        }
        reset();
    }

    function ipFallback() {
        fetch('https://ipapi.co/json/')
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.latitude && d.longitude) {
                    pinAndFly(d.latitude, d.longitude,
                        '📍 Approximate location<br>' +
                        '<span style="font-size:11px;color:#b45309;font-weight:500;">IP-based · drag pin to exact spot</span>');
                } else {
                    reset();
                    alert('Could not detect your location automatically.\nPlease tap the map to place your pin.');
                }
            })
            .catch(function () {
                reset();
                alert('Could not detect your location.\nPlease tap the map to place your pin.');
            });
    }

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                pinAndFly(pos.coords.latitude, pos.coords.longitude,
                    '📍 Your GPS location<br>' +
                    '<span style="font-size:11px;color:#16a34a;font-weight:500;">✓ Drag to fine-tune if needed</span>');
            },
            function () { ipFallback(); },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    } else {
        ipFallback();
    }
}
</script>
