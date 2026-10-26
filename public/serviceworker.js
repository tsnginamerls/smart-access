// v9 (PWA panel revision): pages you visit are kept for offline use — the
// storefront, product and seller pages, your orders, the seller dashboard and
// orders, the rider's deliveries — in their own "pages" cache, which the site
// clears on log-out (resources/js/pwa.js) so a shared phone never shows the
// last person's orders. The offline page lists what's saved.
// v8: re-fetches the offline page, which now shows the real logo instead of "SM".
// v7: re-fetches the precached manifest.json so phones get the real app icons.
// v6: drops v5's cached pages (some were saved while the site still ran on
// Render) and stops showing the cached homepage in place of a page that
// failed to load — that made "Log In" look broken on phones.
// v5: dropped v4, which could hold failed/404 image responses forever.
const CACHE_NAME = 'smart-market-v9';
const PAGES_CACHE = 'smart-market-pages-v1';
const OFFLINE_URL = '/offline';
const MAX_PAGES = 60;

const PRECACHE = [
    '/',
    '/products',
    '/manifest.json',
    OFFLINE_URL,
];

// Pages worth keeping for offline reading. Never auth forms, admin pages,
// payment steps or anything that changes data.
const OFFLINE_PAGES = [
    /^\/$/,
    /^\/products(\/\d+)?$/,
    /^\/sellers\/\d+$/,
    /^\/harvest-calendar$/,
    /^\/marketplace\/map$/,
    /^\/terms$/,
    /^\/help$/,
    /^\/(dashboard|orders|notifications|settings|cart)$/,
    /^\/orders\/\d+$/,
    /^\/seller\/(dashboard|orders|products|notifications|reports|reviews|profile)$/,
    /^\/rider\/dashboard$/,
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
            Promise.all(keys.filter(k => k !== CACHE_NAME && k !== PAGES_CACHE).map(k => caches.delete(k)))
        )
    );
    self.clients.claim();
});

// The page asks to forget saved pages (log-out) — resources/js/pwa.js.
self.addEventListener('message', event => {
    if (event.data === 'clear-pages') {
        event.waitUntil(caches.delete(PAGES_CACHE));
    }
});

async function trimPages() {
    const cache = await caches.open(PAGES_CACHE);
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - MAX_PAGES)).map(k => cache.delete(k)));
}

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
    // "Log In" seemed to do nothing. Visited pages from OFFLINE_PAGES are
    // saved (only real HTML pages, not redirects) for reading offline.
    const savable = event.request.mode === 'navigate'
        && url.origin === self.location.origin
        && OFFLINE_PAGES.some(re => re.test(url.pathname));

    event.respondWith(
        fetch(event.request)
            .then(res => {
                if (savable && res.ok && !res.redirected && (res.headers.get('content-type') || '').includes('text/html')) {
                    const clone = res.clone();
                    caches.open(PAGES_CACHE).then(cache => cache.put(event.request, clone)).then(trimPages);
                }
                return res;
            })
            .catch(() =>
                caches.match(event.request)
                    .then(cached => cached || caches.match(OFFLINE_URL))
            )
    );
});
