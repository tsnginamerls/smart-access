// Graceful fallback for any product/seller thumbnail that fails to load —
// mobile networks (data-saving modes, carrier proxies, flaky connections)
// fail image requests far more often than desktop, and a raw browser
// "broken image" glyph looks unpolished and can visually distort a card's
// layout. Uses capture-phase delegation on `document` because the `error`
// event doesn't bubble, so this covers every current AND future image
// (including ones Livewire/Alpine render later) with a single listener —
// no per-template wiring needed.
document.addEventListener(
    'error',
    (event) => {
        const img = event.target;
        if (!(img instanceof HTMLImageElement) || !img.classList.contains('aspect-square')) {
            return;
        }

        img.style.visibility = 'hidden';
        img.parentElement?.classList.add('bg-stone-100');
    },
    true
);
