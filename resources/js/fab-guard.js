// The floating cart / help buttons (.sm-fab) sit over the bottom-right of the
// page. Near the end of a page that's exactly where the last product card,
// the pagination arrows or a form's last button are — so while the page is
// scrolled to its last stretch, the buttons fade out of the way (and can't
// be tapped by accident); scrolling back up brings them back.
// The same happens while an element marked [data-fab-clear] (e.g. the
// homepage hero's search box) passes under the buttons' corner.
const END_ZONE = 220; // px from the bottom of the page
const FAB_ZONE = { right: 96, bottom: 200 }; // the corner the buttons occupy, px

let ticking = false;
function underFabs(el) {
    const r = el.getBoundingClientRect();
    return r.width > 0
        && r.right > window.innerWidth - FAB_ZONE.right
        && r.bottom > window.innerHeight - FAB_ZONE.bottom
        && r.top < window.innerHeight;
}
function update() {
    ticking = false;
    const doc = document.documentElement;
    const scrollable = doc.scrollHeight - window.innerHeight > END_ZONE;
    const nearEnd = scrollable && window.innerHeight + window.scrollY >= doc.scrollHeight - END_ZONE;
    const covering = [...document.querySelectorAll('[data-fab-clear]')].some(underFabs);
    doc.classList.toggle('sm-fab-hidden', nearEnd || covering);
}
function schedule() {
    if (! ticking) { ticking = true; requestAnimationFrame(update); }
}
window.addEventListener('scroll', schedule, { passive: true });
window.addEventListener('resize', schedule);
document.addEventListener('livewire:navigated', schedule);
document.addEventListener('DOMContentLoaded', schedule);
