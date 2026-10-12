// Graceful fallback for product/seller images that fail to load — mobile
// networks (data-saving modes, carrier proxies, flaky connections) fail image
// requests far more often than desktop. A broken image never shows a
// broken-image glyph, alt text spilling out, or an empty box:
//  - grid cards (.aspect-square) show a placeholder with the image's
//    data-fallback value (the product's category icon) or a shopping bag;
//  - small fixed-size thumbnails (.object-cover: cart, orders, seller lists)
//    swap to an inline shopping-bag placeholder.
// Covers future images too (capture-phase listener — `error` doesn't bubble),
// AND images that already failed before this script loaded (startup scan).

const PLACEHOLDER =
    'data:image/svg+xml,' +
    encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48"><rect width="48" height="48" fill="#fff7ed"/>' +
        '<path d="M31 21v-4a7 7 0 0 0-14 0v4m-5-3h24l2 18H10z" fill="none" stroke="#fb923c" stroke-width="2.5" stroke-linejoin="round"/></svg>'
    );

function applyFallback(img) {
    if (img.dataset.fallbackApplied) return;

    if (img.classList.contains('aspect-square')) {
        img.dataset.fallbackApplied = '1';
        // Keep the image's square footprint so the card layout doesn't jump.
        img.style.visibility = 'hidden';

        const parent = img.parentElement;
        if (!parent || parent.querySelector(':scope > .img-fallback')) return;
        if (getComputedStyle(parent).position === 'static') parent.style.position = 'relative';

        const placeholder = document.createElement('div');
        placeholder.className =
            'img-fallback absolute inset-0 flex items-center justify-center text-5xl bg-gradient-to-br from-brand-50 to-warning-50';
        placeholder.setAttribute('aria-hidden', 'true');
        placeholder.textContent = img.dataset.fallback || '🛍️';
        parent.prepend(placeholder);
    } else if (img.classList.contains('object-cover')) {
        img.dataset.fallbackApplied = '1';
        img.alt = '';
        img.src = PLACEHOLDER;
    }
}

document.addEventListener(
    'error',
    (event) => {
        if (event.target instanceof HTMLImageElement) applyFallback(event.target);
    },
    true
);

// Images that failed before this script ran (a fast 404 can beat the bundle).
function scanFailedImages() {
    document.querySelectorAll('img').forEach((img) => {
        if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) applyFallback(img);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scanFailedImages);
} else {
    scanFailedImages();
}
window.addEventListener('load', scanFailedImages);
