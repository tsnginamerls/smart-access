import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Deliberately separate from map.js (the seller marketplace map, which
// handles many sellers + clustering + a location *picker*). This module
// does one thing: track a single device's live position with a single
// marker that moves, via the browser's own Geolocation API — no backend
// round-trip yet, this is still a single-browser view (see the rider
// delivery simulation notes in CLAUDE.md for the next step: broadcasting
// this to the buyer's screen).
//
// Geolocation requires a secure context — HTTPS or localhost. Herd serves
// local dev over HTTPS already, and Render is HTTPS-only in production, so
// this works in both without extra setup, but it will silently fail (or
// the browser will refuse to even prompt) on plain HTTP.

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: new URL('leaflet/dist/images/marker-icon-2x.png', import.meta.url).href,
    iconUrl:       new URL('leaflet/dist/images/marker-icon.png', import.meta.url).href,
    shadowUrl:     new URL('leaflet/dist/images/marker-shadow.png', import.meta.url).href,
});

// Cantilan, Surigao del Sur — used only as a starting view when geolocation
// is denied/unavailable, so the map isn't just a blank grey rectangle.
const FALLBACK_CENTER = [9.3167, 125.4833];
const FALLBACK_ZOOM = 13;
const LIVE_ZOOM = 17; // once we have a real fix, zoom in close enough to be useful

window.initRiderLocationMap = function (containerId, strings) {
    const T = strings ?? {
        waitingForFix: 'Waiting for your location…',
        permissionDenied: 'Location access was denied. Enable location for this site in your browser settings, then reload this page.',
        unavailable: "Your device couldn't determine a location. Move somewhere with a clearer GPS/network signal and try again.",
        timeout: 'Getting your location is taking longer than expected — still trying…',
        unsupported: "This browser doesn't support location tracking.",
        accuracyLabel: 'Accuracy',
        liveBadge: 'Live',
    };

    const statusEl = document.getElementById(containerId + '-status');
    const setStatus = (message, isError) => {
        if (!statusEl) return;
        statusEl.textContent = message;
        statusEl.hidden = !message;
        statusEl.classList.toggle('rider-location-status--error', !!isError);
    };

    const map = L.map(containerId, { zoomControl: true }).setView(FALLBACK_CENTER, FALLBACK_ZOOM);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19,
    }).addTo(map);

    if (!('geolocation' in navigator)) {
        setStatus(T.unsupported, true);
        return;
    }

    setStatus(T.waitingForFix, false);

    // A single marker + accuracy circle, moved in place on every update
    // rather than recreated — recreating would flash/flicker and leak the
    // old marker instances.
    let marker = null;
    let accuracyCircle = null;
    let hasCenteredOnFirstFix = false;

    navigator.geolocation.watchPosition(
        (position) => {
            const { latitude, longitude, accuracy } = position.coords;
            const latLng = [latitude, longitude];

            if (!marker) {
                marker = L.marker(latLng).addTo(map).bindPopup(T.liveBadge);
                accuracyCircle = L.circle(latLng, { radius: accuracy, weight: 1, color: '#ea580c', fillOpacity: 0.08 }).addTo(map);
            } else {
                marker.setLatLng(latLng);
                accuracyCircle.setLatLng(latLng).setRadius(accuracy);
            }

            if (!hasCenteredOnFirstFix) {
                map.setView(latLng, LIVE_ZOOM);
                hasCenteredOnFirstFix = true;
            }

            setStatus(`${T.accuracyLabel}: ±${Math.round(accuracy)}m`, false);
        },
        (error) => {
            // PERMISSION_DENIED = 1, POSITION_UNAVAILABLE = 2, TIMEOUT = 3
            if (error.code === error.PERMISSION_DENIED) {
                setStatus(T.permissionDenied, true);
            } else if (error.code === error.POSITION_UNAVAILABLE) {
                setStatus(T.unavailable, true);
            } else {
                setStatus(T.timeout, true);
            }
        },
        {
            enableHighAccuracy: true,
            maximumAge: 5000,
            timeout: 20000,
        }
    );
};
