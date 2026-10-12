// The floating cart / help buttons (.sm-fab) sit over the bottom-right of the
// page. Near the end of a page that's exactly where the last product card,
// the pagination arrows or a form's last button are — so while the page is
// scrolled to its last stretch, the buttons fade out of the way (and can't
// be tapped by accident); scrolling back up brings them back.
const END_ZONE = 220; // px from the bottom of the page

let ticking = false;
function update() {
    ticking = false;
    const doc = document.documentElement;
    const scrollable = doc.scrollHeight - window.innerHeight > END_ZONE;
    const nearEnd = scrollable && window.innerHeight + window.scrollY >= doc.scrollHeight - END_ZONE;
    doc.classList.toggle('sm-fab-hidden', nearEnd);
}
function schedule() {
    if (! ticking) { ticking = true; requestAnimationFrame(update); }
}
window.addEventListener('scroll', schedule, { passive: true });
window.addEventListener('resize', schedule);
document.addEventListener('livewire:navigated', schedule);
document.addEventListener('DOMContentLoaded', schedule);
