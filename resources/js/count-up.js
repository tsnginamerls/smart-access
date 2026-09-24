// Counts admin dashboard stat cards up from 0 to their real value on load.
// Marked declaratively in Blade via data-count-target (and optional
// data-count-prefix/-suffix) rather than requiring a matching JS call per
// page — any element with data-count-target gets animated automatically.

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

function animateCountUp(el, duration = 900) {
    const target = parseFloat(el.dataset.countTarget);
    if (Number.isNaN(target)) return;

    const prefix = el.dataset.countPrefix || '';
    const suffix = el.dataset.countSuffix || '';
    const start = performance.now();

    function tick(now) {
        const elapsed = Math.min(1, (now - start) / duration);
        const eased = easeOutCubic(elapsed);
        const current = Math.round(target * eased);
        el.textContent = `${prefix}${current.toLocaleString('en-US')}${suffix}`;
        if (elapsed < 1) requestAnimationFrame(tick);
    }

    requestAnimationFrame(tick);
}

function initCountUps() {
    document.querySelectorAll('[data-count-target]').forEach((el) => animateCountUp(el));
}

// livewire:navigated (not 'load') so these also replay after a wire:navigate
// soft transition between admin pages, matching this app's existing
// Chart.js re-init convention — and it fires on the initial hard load too.
document.addEventListener('livewire:navigated', initCountUps);
