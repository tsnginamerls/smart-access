{{-- Map pin picker used by <x-pin-map> (buyer registration, checkout).
     Defined once per page in the layouts (not inside the component) so it
     also works when Livewire adds the map later, e.g. switching checkout to
     Delivery. Leaflet is loaded from the CDN only when a map appears. --}}
<script>
window.smPinMap = window.smPinMap || (function () {
    var loading = null;

    function loadLeaflet() {
        if (window.L) return Promise.resolve(window.L);
        if (loading) return loading;
        loading = new Promise(function (resolve, reject) {
            var css = document.createElement('link');
            css.rel = 'stylesheet';
            css.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css';
            document.head.appendChild(css);
            var js = document.createElement('script');
            js.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js';
            js.onload = function () { resolve(window.L); };
            js.onerror = function () { loading = null; reject(new Error('Leaflet failed to load')); };
            document.head.appendChild(js);
        });
        return loading;
    }

    var pinHtml = '<div style="width:28px;height:28px;background:#ea580c;border:3px solid #fff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 4px 12px rgba(0,0,0,.35);"></div>';

    /**
     * opts: { lat, lng, center: [lat, lng], onChange(lat, lng) }
     * Returns { ready: Promise<api> } where api has recenter(center), locate()
     * and pinCenter() — drops the pin where the map's centre crosshair is
     * (works without the phone's location permission).
     */
    return function (el, opts) {
        var ready = loadLeaflet().then(function (L) {
            var has = opts.lat !== null && opts.lat !== undefined && opts.lat !== ''
                   && opts.lng !== null && opts.lng !== undefined && opts.lng !== '';
            var start = has ? [parseFloat(opts.lat), parseFloat(opts.lng)] : opts.center;
            var map = L.map(el, { center: start, zoom: has ? 17 : 14, scrollWheelZoom: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                maxZoom: 19,
            }).addTo(map);

            var icon = L.divIcon({ className: '', html: pinHtml, iconSize: [28, 28], iconAnchor: [14, 28] });
            var marker = null;

            function place(latlng, notify) {
                if (!marker) {
                    marker = L.marker(latlng, { draggable: true, icon: icon }).addTo(map);
                    marker.on('dragend', function () { place(marker.getLatLng(), true); });
                } else {
                    marker.setLatLng(latlng);
                }
                if (notify) opts.onChange(Number(latlng.lat.toFixed(7)), Number(latlng.lng.toFixed(7)));
            }

            if (has) place({ lat: start[0], lng: start[1] }, false);
            map.on('click', function (e) { place(e.latlng, true); });
            setTimeout(function () { map.invalidateSize(); }, 250);

            return {
                recenter: function (center) { if (!marker && center) map.setView(center, 14); },
                pinCenter: function () { place(map.getCenter(), true); },
                // A quick, normal-accuracy fix first (works indoors, answers fast);
                // only if that fails, a precise GPS fix with a longer timeout.
                // done(errorCode|null): 1 blocked, 2 unavailable, 3 timed out.
                locate: function (done) {
                    var ok = function (p) {
                        var ll = { lat: p.coords.latitude, lng: p.coords.longitude };
                        map.setView(ll, 17);
                        place(ll, true);
                        if (done) done(null);
                    };
                    var fail = function (e) { if (done) done((e && e.code) || 2); };
                    if (!navigator.geolocation) { fail({ code: 2 }); return; }
                    navigator.geolocation.getCurrentPosition(ok, function (first) {
                        if (first && first.code === 1) { fail(first); return; }
                        navigator.geolocation.getCurrentPosition(ok, fail, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
                    }, { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 });
                },
            };
        });

        return { ready: ready };
    };
})();
</script>
