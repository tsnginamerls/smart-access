// Reveals ".reveal" elements (fade + slide up) as they scroll into view.
// Plain IntersectionObserver + CSS, no animation library — this runs on the
// public landing/catalog pages that buyers on slow rural connections hit
// most often, so it deliberately adds no new dependency.

function observe(el, io) {
    if (el.classList.contains('reveal-visible')) return;
    io.observe(el);
}

function initScrollReveal() {
    if (window.__scrollRevealObserver) return window.__scrollRevealObserver;

    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('reveal-visible');
                io.unobserve(entry.target);
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }
    );

    document.querySelectorAll('.reveal').forEach((el) => observe(el, io));

    // Cards can also appear after the initial scan — Livewire re-rendering a
    // filtered product grid, Alpine's x-for populating the Recently Viewed
    // rail once its own fetch resolves, etc. A single body-wide
    // MutationObserver catches all of these without hooking into each
    // mechanism individually.
    const mo = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) return;
                if (node.matches?.('.reveal')) observe(node, io);
                node.querySelectorAll?.('.reveal').forEach((el) => observe(el, io));
            });
        }
    });
    mo.observe(document.body, { childList: true, subtree: true });

    window.__scrollRevealObserver = io;
    return io;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollReveal);
} else {
    initScrollReveal();
}
