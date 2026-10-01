// Reveals ".reveal" elements (fade + slide up) as they scroll into view.
// Plain IntersectionObserver + CSS, no animation library — this runs on the
// public landing pages that buyers on slow rural connections hit most often.
//
// Safety rules, because an animation must never hide content:
//  - The CSS only hides .reveal elements once this script has added
//    html.js-reveal, so with JS off/failed everything is simply visible.
//  - Once revealed, an element stays revealed: if a re-render (Livewire
//    morphing, Alpine) resets its class attribute, it's restored at once.
//  - A safety pass reveals anything already on screen shortly after load
//    and after every Livewire navigation, in case the observer never fires
//    (very short/zoomed viewports, odd WebViews).

const revealed = new WeakSet();

function reveal(el) {
    // Only touch the class when it's missing: re-adding an existing class
    // still fires a mutation, which would loop with the class observer below.
    if (!el.classList.contains('reveal-visible')) el.classList.add('reveal-visible');
    revealed.add(el);
}

// On screen OR already scrolled past: a fast flick-scroll can skip an element
// between two observer checks, and it must not stay hidden above the fold.
function isReached(el) {
    return el.getBoundingClientRect().top < window.innerHeight;
}

function initScrollReveal() {
    if (window.__scrollRevealObserver) return window.__scrollRevealObserver;
    if (!('IntersectionObserver' in window)) return null; // leave everything visible

    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                reveal(entry.target);
                io.unobserve(entry.target);
            });
        },
        { threshold: 0.01, rootMargin: '0px 0px -20px 0px' }
    );

    const watch = (el) => {
        if (revealed.has(el)) {
            reveal(el);
        } else if (!el.classList.contains('reveal-visible')) {
            io.observe(el);
        }
    };

    const scan = (root = document) => root.querySelectorAll('.reveal').forEach(watch);

    const safetyPass = () =>
        document.querySelectorAll('.reveal:not(.reveal-visible)').forEach((el) => {
            if (isReached(el)) {
                reveal(el);
                io.unobserve(el);
            }
        });

    // Cheap scroll check (once per frame at most) backing up the observer.
    let queued = false;
    window.addEventListener('scroll', () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => { queued = false; safetyPass(); });
    }, { passive: true });

    document.documentElement.classList.add('js-reveal');
    scan();

    // New elements (Livewire/Alpine renders) and class resets on existing ones.
    const mo = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.type === 'attributes') {
                const el = mutation.target;
                if (el.classList.contains('reveal')) watch(el);
                continue;
            }
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) return;
                if (node.matches?.('.reveal')) watch(node);
                scan(node);
            });
        }
    });
    mo.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });

    setTimeout(safetyPass, 1500);
    document.addEventListener('livewire:navigated', () => {
        scan();
        setTimeout(safetyPass, 300);
    });

    window.__scrollRevealObserver = io;
    return io;
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollReveal);
} else {
    initScrollReveal();
}
