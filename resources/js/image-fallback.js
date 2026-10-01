// Graceful fallback for any product/seller thumbnail that fails to load —
// mobile networks (data-saving modes, carrier proxies, flaky connections)
// fail image requests far more often than desktop. Instead of a broken-image
// glyph or an empty box, the card shows a placeholder icon: the image's
// data-fallback value (the product's category icon) or a shopping bag.
// Capture-phase delegation on `document` because the `error` event doesn't
// bubble, so this covers every current AND future image (including ones
// Livewire/Alpine render later) with a single listener.
document.addEventListener(
    'error',
    (event) => {
        const img = event.target;
        if (!(img instanceof HTMLImageElement) || !img.classList.contains('aspect-square')) {
            return;
        }

        // Keep the image's square footprint so the card layout doesn't jump.
        img.style.visibility = 'hidden';

        const parent = img.parentElement;
        if (!parent || parent.querySelector(':scope > .img-fallback')) return;

        if (getComputedStyle(parent).position === 'static') parent.style.position = 'relative';

        const placeholder = document.createElement('div');
        placeholder.className =
            'img-fallback absolute inset-0 flex items-center justify-center text-5xl bg-gradient-to-br from-orange-50 to-amber-50';
        placeholder.setAttribute('aria-hidden', 'true');
        placeholder.textContent = img.dataset.fallback || '🛍️';
        parent.prepend(placeholder);
    },
    true
);
