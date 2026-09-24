const CACHE_NAME = 'smart-market-v4';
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

    // Cache-first for static assets
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/') || url.pathname.startsWith('/storage/')) {
        event.respondWith(
            caches.match(event.request).then(cached => cached || fetch(event.request).then(res => {
                const clone = res.clone();
                caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
                return res;
            }))
        );
        return;
    }

    // Network-first for pages: try the network, then this exact page from
    // cache, then fall back to the cached homepage (still useful — real
    // cached content beats a generic message), and only show the offline
    // fallback page as the last resort (e.g. first-ever visit with nothing
    // cached yet).
    event.respondWith(
        fetch(event.request).catch(() =>
            caches.match(event.request)
                .then(cached => cached || caches.match('/'))
                .then(cached => cached || caches.match(OFFLINE_URL))
        )
    );
});
