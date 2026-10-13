// v8: re-fetches the offline page, which now shows the real logo instead of "SM".
// v7: re-fetches the precached manifest.json so phones get the real app icons.
// v6: drops v5's cached pages (some were saved while the site still ran on
// Render) and stops showing the cached homepage in place of a page that
// failed to load — that made "Log In" look broken on phones.
// v5: dropped v4, which could hold failed/404 image responses forever.
const CACHE_NAME = 'smart-market-v8';
const OFFLINE_URL = '/offline';

const PRECACHE = [
    '/',
    '/products',
    '/manifest.json',
    OFFLINE_URL,
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => cache.addAll(PRECACHE))
    );
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(keys =>
            Promise.all(keys.filter(k => k !== CACHE_NAME).map(k => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET') return;

    const url = new URL(event.request.url);

    // Only successful, same-origin (or CORS) responses are ever cached — a
    // failed or 404 image must never be stored and replayed on a device.
    const cacheIfOk = res => {
        if (res && res.ok) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
        }
        return res;
    };

    // Build assets have content-hashed filenames, so cache-first is safe.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(event.request).then(cached => cached || fetch(event.request).then(cacheIfOk))
        );
        return;
    }

    // Images: stale-while-revalidate — show the cached copy instantly, but
    // always refresh it in the background so a fixed or changed image shows
    // up on the next visit instead of being stuck forever.
    if (url.pathname.startsWith('/images/') || url.pathname.startsWith('/storage/')) {
        event.respondWith(
            caches.match(event.request).then(cached => {
                const network = fetch(event.request).then(cacheIfOk).catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // Network-first for pages: try the network, then this exact page from
    // cache, then the offline page. Never another page in its place: a
    // failed /login used to come back as the cached homepage, so tapping
    // "Log In" seemed to do nothing.
    event.respondWith(
        fetch(event.request).catch(() =>
            caches.match(event.request)
                .then(cached => cached || caches.match(OFFLINE_URL))
        )
    );
});
