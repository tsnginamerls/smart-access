import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: new URL('leaflet/dist/images/marker-icon-2x.png', import.meta.url).href,
    iconUrl:       new URL('leaflet/dist/images/marker-icon.png', import.meta.url).href,
    shadowUrl:     new URL('leaflet/dist/images/marker-shadow.png', import.meta.url).href,
});

const CENTER   = [9.23, 126.05];
const ZOOM     = 14;
const MIN_ZOOM = 10;
const MAX_ZOOM = 21;
const BOUNDS   = L.latLngBounds([8.95, 125.75], [9.50, 126.35]);

// Bisaya/English strings for the popups, set by map.blade.php before this
// module's exported initMarketplaceMap() is actually called. English
// fallbacks here only matter if that script tag is ever missing.
const T = window.mapTranslations ?? {
    isBisaya: false,
    youAreHere: 'You are here', accuracyLabel: 'Accuracy',
    outsideArea: 'Outside service area',
    outsideAreaMsg: 'You are not in the Carcanmadcarlan area, but you can still browse sellers.',
    lguVerified: '✅ LGU Verified', noRatingsYet: 'No ratings yet', viewStore: 'View Store →',
    statusOpen: '🟢 Open', statusLimited: '🟡 Limited', statusUnavailable: '🔴 Unavailable',
    wordProduct: 'product', freshHarvest: 'Fresh harvest',
    geoDenied: 'Location is blocked for this site. Allow it in your browser settings.',
    geoUnavailable: "Your phone couldn't find your location. Turn on Location (GPS).",
    geoTimeout: 'Finding your location took too long. Please try again.',
};

// English pluralizes by appending "s"; Bisaya nouns are invariant.
function pluralize(n, word) {
    return T.isBisaya ? word : word + (n === 1 ? '' : 's');
}

// ── Tile builders ─────────────────────────────────────────────────────────────

function streetTile() {
    return L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: MAX_ZOOM, maxNativeZoom: 19,
    });
}

function satelliteTile() {
    // Esri Clarity — higher resolution than standard World Imagery, free, no API key
    return L.tileLayer(
        'https://clarity.maptiles.arcgis.com/arcgis/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Imagery © Esri (Clarity)',
        maxZoom: MAX_ZOOM, maxNativeZoom: 18,
        tileSize: 256, crossOrigin: true,
    });
}

function roadOverlayTile() {
    return L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Transportation/MapServer/tile/{z}/{y}/{x}', {
        attribution: '', maxZoom: MAX_ZOOM, maxNativeZoom: 19, opacity: 0.8,
    });
}

function labelOverlayTile() {
    return L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        attribution: '', maxZoom: MAX_ZOOM, maxNativeZoom: 19, opacity: 0.9,
    });
}

// ── Seller Location Picker ────────────────────────────────────────────────────
window.initPickerMap = function (containerId, initialLat, initialLng, onPick) {
    const lat = parseFloat(initialLat) || CENTER[0];
    const lng = parseFloat(initialLng) || CENTER[1];

    const sat    = satelliteTile();
    const roads  = roadOverlayTile();
    const labels = labelOverlayTile();
    const street = streetTile();

    const map = L.map(containerId, {
        minZoom: MIN_ZOOM, maxZoom: MAX_ZOOM,
        maxBounds: BOUNDS, maxBoundsViscosity: 0.9,
        bounceAtZoomLimits: false,
    }).setView([lat, lng], 17);

    sat.addTo(map); roads.addTo(map); labels.addTo(map);

    L.control.layers(
        { '🛰 Satellite + Streets': L.layerGroup([sat, roads, labels]), '🗺 Street Map': street },
        {}, { position: 'topright', collapsed: false }
    ).addTo(map);

    const marker = L.marker([lat, lng], { draggable: true }).addTo(map);
    marker.bindPopup('📍 Drag pin or tap map to set your exact location.').openPopup();

    function update(latlng) {
        marker.setLatLng(latlng);
        onPick(latlng.lat.toFixed(7), latlng.lng.toFixed(7));
    }
    marker.on('dragend', e => update(e.target.getLatLng()));
    map.on('click', e => update(e.latlng));

    return map;
};

// ── Shared location lookup ────────────────────────────────────────────────────
// A quick, normal-accuracy fix first (cell/Wi-Fi — answers in a second or two,
// works indoors); only if that fails, a precise GPS fix with a longer timeout.
// Asking for high-accuracy GPS straight away timed out on many phones indoors.
window.smLocate = window.smLocate || function (onSuccess, onError) {
    if (!navigator.geolocation) { onError({ code: 2 }); return; }
    navigator.geolocation.getCurrentPosition(onSuccess, function (first) {
        if (first && first.code === 1) { onError(first); return; } // permission: retrying won't help
        navigator.geolocation.getCurrentPosition(onSuccess, onError, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    }, { enableHighAccuracy: false, timeout: 8000, maximumAge: 300000 });
};

// ── Marketplace Map ───────────────────────────────────────────────────────────
window.initMarketplaceMap = function (containerId, sellers) {

    const map = L.map(containerId, {
        zoomControl: false,
        minZoom: MIN_ZOOM, maxZoom: MAX_ZOOM,
        maxBounds: BOUNDS, maxBoundsViscosity: 1.0,
        bounceAtZoomLimits: false,
        wheelPxPerZoomLevel: 60,
        tap: true, tapTolerance: 15,
    }).setView(CENTER, ZOOM);

    // ── Tile layers — default to street (OSM covers all zoom levels) ─────────
    let activeSat    = null;
    let activeRoads  = null;
    let activeLabels = null;
    let activeStreet = streetTile().addTo(map);
    let currentMode  = 'street';

    function switchLayer(mode) {
        if (mode === currentMode) return;
        [activeSat, activeRoads, activeLabels, activeStreet].forEach(l => {
            if (l && map.hasLayer(l)) map.removeLayer(l);
        });
        activeSat = activeRoads = activeLabels = activeStreet = null;

        if (mode === 'hybrid') {
            activeSat    = satelliteTile().addTo(map);
            activeRoads  = roadOverlayTile().addTo(map);
            activeLabels = labelOverlayTile().addTo(map);
        } else if (mode === 'satellite') {
            activeSat = satelliteTile().addTo(map);
        } else {
            activeStreet = streetTile().addTo(map);
        }
        currentMode = mode;

        ['hybrid', 'satellite', 'street'].forEach(id => {
            const btn = document.getElementById('map-layer-' + id);
            if (!btn) return;
            if (id === mode) {
                btn.style.background = '#ea580c'; btn.style.color = '#fff'; btn.style.borderColor = '#c2410c';
            } else {
                btn.style.background = 'rgba(255,255,255,0.95)'; btn.style.color = '#374151'; btn.style.borderColor = 'rgba(0,0,0,0.2)';
            }
        });
    }
    map.switchLayer = switchLayer;

    // ── Controls ──────────────────────────────────────────────────────────────
    L.control.zoom({ position: 'bottomright' }).addTo(map);

    // Reset view
    const ResetControl = L.Control.extend({
        options: { position: 'bottomright' },
        onAdd() {
            const a = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
            a.innerHTML = '<a href="#" title="Back to CARCANMADCARLAN" style="display:flex;align-items:center;justify-content:center;width:44px;height:44px;font-size:18px;text-decoration:none;">⌂</a>';
            L.DomEvent.on(a, 'click', e => { L.DomEvent.stop(e); map.flyTo(CENTER, ZOOM, { animate: true, duration: 0.8 }); });
            return a;
        },
    });
    new ResetControl().addTo(map);

    // ── "Find Me" GPS button ──────────────────────────────────────────────────
    let locationMarker = null;
    let locationCircle = null;
    let locating       = false;

    const FindMeControl = L.Control.extend({
        options: { position: 'bottomright' },
        onAdd() {
            const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
            container.id = 'find-me-btn';
            container.innerHTML = `
                <a href="#" title="Show my location"
                   style="display:flex;align-items:center;justify-content:center;width:44px;height:44px;font-size:20px;text-decoration:none;background:#fff;color:#2563eb;"
                   id="find-me-icon">📍</a>`;
            L.DomEvent.on(container, 'click', e => {
                L.DomEvent.stop(e);
                if (locating) return;
                if (!navigator.geolocation) {
                    alert('Location access is not supported on this device.');
                    return;
                }
                locating = true;
                const icon = document.getElementById('find-me-icon');
                if (icon) { icon.textContent = '⏳'; icon.style.color = '#f97316'; }

                window.smLocate(
                    pos => {
                        locating = false;
                        if (icon) { icon.textContent = '📍'; icon.style.color = '#2563eb'; }

                        const { latitude: lat, longitude: lng, accuracy } = pos.coords;

                        // Remove old markers
                        if (locationMarker) map.removeLayer(locationMarker);
                        if (locationCircle) map.removeLayer(locationCircle);

                        // Accuracy circle
                        locationCircle = L.circle([lat, lng], {
                            radius: accuracy,
                            color: '#2563eb', fillColor: '#3b82f6',
                            fillOpacity: 0.12, weight: 1.5, dashArray: '5,5',
                        }).addTo(map);

                        // Blue dot marker
                        locationMarker = L.marker([lat, lng], {
                            icon: L.divIcon({
                                className: '',
                                html: `<div style="width:18px;height:18px;background:#2563eb;border:3px solid #fff;border-radius:50%;box-shadow:0 0 0 4px rgba(37,99,235,0.25);"></div>`,
                                iconSize: [18, 18], iconAnchor: [9, 9],
                            }),
                            zIndexOffset: 1000,
                        }).addTo(map).bindPopup(
                            `<div style="font-size:13px;font-weight:600;color:#1c1917;">📍 ${T.youAreHere}</div>
                             <div style="font-size:11px;color:#78716c;margin-top:3px;">${T.accuracyLabel}: ~${Math.round(accuracy)} m</div>`
                        );

                        // Fly to location (only if within bounds, else show warning)
                        if (BOUNDS.contains([lat, lng])) {
                            map.flyTo([lat, lng], 16, { animate: true, duration: 1.0 });
                            locationMarker.openPopup();
                        } else {
                            // User is outside the service area — show dot at edge and warn
                            locationMarker.openPopup();
                            map.flyTo(CENTER, ZOOM);
                            setTimeout(() => {
                                locationMarker.setPopupContent(
                                    `<div style="font-size:13px;font-weight:600;color:#dc2626;">${T.outsideArea}</div>
                                     <div style="font-size:11px;color:#78716c;margin-top:3px;">${T.outsideAreaMsg}</div>`
                                ).openPopup();
                            }, 100);
                        }
                    },
                    err => {
                        locating = false;
                        if (icon) { icon.textContent = '📍'; icon.style.color = '#2563eb'; }
                        const msgs = { 1: T.geoDenied, 2: T.geoUnavailable, 3: T.geoTimeout };
                        alert(msgs[err && err.code] || T.geoUnavailable);
                    }
                );
            });
            return container;
        },
    });
    new FindMeControl().addTo(map);

    // ── Area label ────────────────────────────────────────────────────────────
    L.marker(CENTER, {
        icon: L.divIcon({
            className: '',
            html: `<div style="background:rgba(234,88,12,.92);color:#fff;padding:4px 12px;border-radius:999px;font-size:11px;font-weight:700;white-space:nowrap;box-shadow:0 2px 8px rgba(0,0,0,.3);">📍 Carrascal · Cantilan · Madrid · Carmen · Lanuza</div>`,
            iconAnchor: [155, 8],
        }),
        interactive: false,
        zIndexOffset: -999,
    }).addTo(map);

    // ── Seller markers with clustering ────────────────────────────────────────
    const cluster = L.markerClusterGroup({
        maxClusterRadius: 60,
        showCoverageOnHover: false,
        zoomToBoundsOnClick: true,
        spiderfyOnMaxZoom: true,
        iconCreateFunction(c) {
            const count = c.getChildCount();
            return L.divIcon({
                html: `<div style="
                    background: #ea580c;
                    color: #fff;
                    border: 3px solid #fff;
                    border-radius: 50%;
                    width: 42px; height: 42px;
                    display: flex; align-items: center; justify-content: center;
                    font-size: 13px; font-weight: 700;
                    box-shadow: 0 4px 14px rgba(234,88,12,.45);
                ">${count}</div>`,
                className: '',
                iconSize: [42, 42],
            });
        },
    });

    const markersById = {};

    sellers.forEach((seller, index) => {
        if (!seller.latitude || !seller.longitude) return;

        const capColor = { available: '#16a34a', limited: '#d97706', unavailable: '#dc2626' }[seller.capacity_status] ?? '#6b7280';
        const capLabel = { available: T.statusOpen, limited: T.statusLimited, unavailable: T.statusUnavailable }[seller.capacity_status] ?? '—';
        const rating   = seller.avg_rating ? parseFloat(seller.avg_rating).toFixed(1) : null;
        const stars    = Array.from({ length: 5 }, (_, i) =>
            `<span style="color:${i < Math.round(seller.avg_rating || 0) ? '#f59e0b' : '#d1d5db'}">★</span>`
        ).join('');

        const lat = parseFloat(seller.latitude);
        const lng = parseFloat(seller.longitude);

        // Google Maps directions URL
        const directionsUrl = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}&travelmode=driving`;
        // Waze URL (fallback for mobile)
        const wazeUrl = `https://waze.com/ul?ll=${lat},${lng}&navigate=yes`;

        const dropDelay = Math.min(index * 35, 600);
        const harvestRing = seller.has_fresh_harvest ? '<span class="marker-harvest-ring"></span>' : '';

        const icon = L.divIcon({
            className: '',
            html: `<div class="marker-pin-wrap" style="position:relative;width:42px;height:42px;animation-delay:${dropDelay}ms;">
                     ${harvestRing}
                     <div style="position:relative;z-index:1;background:#ea580c;width:42px;height:42px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:3px solid #fff;box-shadow:0 4px 12px rgba(0,0,0,.35);display:flex;align-items:center;justify-content:center;">
                       <span style="transform:rotate(45deg);font-size:19px;line-height:1;">🏪</span>
                     </div>
                   </div>`,
            iconSize: [42, 42], iconAnchor: [21, 42], popupAnchor: [0, -48],
        });

        const marker = L.marker([lat, lng], { icon });

        marker.bindPopup(`
            <div style="min-width:220px;font-family:system-ui,sans-serif;padding:2px 0;">
                <p style="font-weight:700;font-size:14px;margin:0 0 6px;color:#1c1917;">${seller.business_name || seller.user_name}</p>
                <div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:6px;">
                    <span style="font-size:11px;background:#dcfce7;color:#15803d;padding:2px 8px;border-radius:999px;font-weight:600;">${T.lguVerified}</span>
                    <span style="font-size:11px;background:${capColor}22;color:${capColor};padding:2px 8px;border-radius:999px;font-weight:600;">${capLabel}</span>
                    ${seller.has_fresh_harvest ? `<span style="font-size:11px;background:#dcfce7;color:#15803d;padding:2px 8px;border-radius:999px;font-weight:600;">🌾 ${T.freshHarvest || 'Fresh harvest'}</span>` : ''}
                </div>
                <div style="margin-bottom:5px;">${stars} <span style="font-size:11px;color:#9ca3af;">${rating ? rating + ' / 5' : T.noRatingsYet}</span></div>
                <p style="color:#78716c;font-size:12px;margin:0 0 10px;">📍 ${seller.barangay || seller.address || 'Surigao del Sur'} · ${seller.product_count} ${pluralize(seller.product_count, T.wordProduct)}</p>

                <a href="/sellers/${seller.id}"
                   style="display:block;text-align:center;background:#ea580c;color:#fff;padding:7px 0;border-radius:8px;text-decoration:none;font-size:12px;font-weight:700;margin-bottom:6px;">
                   ${T.viewStore}
                </a>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:5px;">
                    <a href="${directionsUrl}" target="_blank" rel="noopener"
                       style="display:flex;align-items:center;justify-content:center;gap:4px;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:6px 0;border-radius:8px;text-decoration:none;font-size:11px;font-weight:700;">
                        🗺 Google Maps
                    </a>
                    <a href="${wazeUrl}" target="_blank" rel="noopener"
                       style="display:flex;align-items:center;justify-content:center;gap:4px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;padding:6px 0;border-radius:8px;text-decoration:none;font-size:11px;font-weight:700;">
                        🚗 Waze
                    </a>
                </div>
            </div>
        `, { maxWidth: 270 });

        marker.on('click', function () {
            if (map.getZoom() < 15) map.setView([lat, lng], 15, { animate: true });
        });

        markersById[seller.id] = marker;
        cluster.addLayer(marker);
    });

    map.addLayer(cluster);

    // Start with every seller in view instead of one fixed spot.
    if (Object.keys(markersById).length > 0) {
        map.fitBounds(cluster.getBounds().pad(0.15), { maxZoom: 15 });
    }

    // ── focusSeller (called from the seller list) ────────────────────────────
    // zoomToShowLayer zooms just enough to take the pin out of its cluster,
    // then the popup opens — the old version opened the popup of a marker that
    // could still be hidden inside a cluster, so nothing seemed to happen.
    map.focusSeller = (lat, lng, sellerId) => {
        const marker = markersById[sellerId];
        if (marker) {
            cluster.zoomToShowLayer(marker, () => marker.openPopup());
        } else if (Number.isFinite(lat) && Number.isFinite(lng)) {
            map.setView([lat, lng], 16, { animate: true });
        }
    };

    return map;
};
