// Animates a "Growth Score" ring: draws the SVG progress circle from 0 to
// the real score and counts the number up alongside it, shifting the
// stroke color from red (struggling) through amber to green (thriving).
// Reused by both the seller's own dashboard (score known at render time)
// and the public seller profile page (score arrives later via fetch).

function hexToRgb(hex) {
    const n = parseInt(hex.slice(1), 16);
    return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
}

function lerp(a, b, t) {
    return Math.round(a + (b - a) * t);
}

// Red -> amber -> green, matching how a score of "0" should read as
// alarming and "100" as clearly healthy, with amber as the midpoint.
const COLOR_STOPS = [
    [0, '#dc2626'],
    [50, '#f59e0b'],
    [100, '#16a34a'],
];

function colorForScore(score) {
    const clamped = Math.max(0, Math.min(100, score));
    let lower = COLOR_STOPS[0];
    let upper = COLOR_STOPS[COLOR_STOPS.length - 1];
    for (let i = 0; i < COLOR_STOPS.length - 1; i++) {
        if (clamped >= COLOR_STOPS[i][0] && clamped <= COLOR_STOPS[i + 1][0]) {
            lower = COLOR_STOPS[i];
            upper = COLOR_STOPS[i + 1];
            break;
        }
    }
    const span = upper[0] - lower[0];
    const t = span === 0 ? 0 : (clamped - lower[0]) / span;
    const [r1, g1, b1] = hexToRgb(lower[1]);
    const [r2, g2, b2] = hexToRgb(upper[1]);
    return `rgb(${lerp(r1, r2, t)}, ${lerp(g1, g2, t)}, ${lerp(b1, b2, t)})`;
}

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

const animated = new WeakMap();

export function animateGrowthRing(rootEl, targetScore, duration = 1200) {
    if (!rootEl || typeof targetScore !== 'number' || Number.isNaN(targetScore)) return;
    // Guard against re-animating the same ring to the same score (e.g. an
    // Alpine x-effect re-running for an unrelated reactive dependency).
    if (animated.get(rootEl) === targetScore) return;
    animated.set(rootEl, targetScore);

    const circle = rootEl.querySelector('.growth-ring-progress');
    const valueEl = rootEl.querySelector('.growth-ring-value');
    if (!circle) return;

    const radius = circle.r.baseVal.value;
    const circumference = 2 * Math.PI * radius;
    const clampedTarget = Math.max(0, Math.min(100, targetScore));

    const start = performance.now();

    function tick(now) {
        const elapsed = Math.min(1, (now - start) / duration);
        const eased = easeOutCubic(elapsed);
        const current = clampedTarget * eased;

        circle.setAttribute('stroke-dasharray', `${(current / 100) * circumference} ${circumference}`);
        circle.setAttribute('stroke', colorForScore(current));
        if (valueEl) valueEl.textContent = Math.round(current);

        if (elapsed < 1) requestAnimationFrame(tick);
    }

    circle.setAttribute('stroke-dasharray', `0 ${circumference}`);
    requestAnimationFrame(tick);
}

window.animateGrowthRing = animateGrowthRing;
