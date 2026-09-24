// "Fly to cart" micro-interaction: clones the product image and animates it
// arcing into the cart icon in the nav (or the floating cart button, whichever
// is actually visible), then removes itself. Purely a client-side visual —
// the real add-to-cart request still goes through Livewire's own wire:click
// as normal; this just runs alongside it for instant feedback.

function resolveSourceImage(el) {
    if (el instanceof HTMLImageElement) return el;
    const scope = el.closest('a') || el.parentElement;
    return scope ? scope.querySelector('img') : null;
}

function resolveCartTarget() {
    const icons = Array.from(document.querySelectorAll('[data-cart-icon]'))
        .filter((el) => el.offsetParent !== null);
    return icons.find((el) => el.dataset.cartIcon === 'nav') || icons[0] || null;
}

export function flyToCart(triggerEl) {
    const sourceImg = resolveSourceImage(triggerEl);
    const target = resolveCartTarget();
    if (!sourceImg || !target || typeof sourceImg.animate !== 'function') return;

    const startRect = sourceImg.getBoundingClientRect();
    const targetRect = target.getBoundingClientRect();
    if (startRect.width === 0 || startRect.height === 0) return;

    const ghost = sourceImg.cloneNode(true);
    ghost.removeAttribute('id');
    Object.assign(ghost.style, {
        position: 'fixed',
        left: `${startRect.left}px`,
        top: `${startRect.top}px`,
        width: `${startRect.width}px`,
        height: `${startRect.height}px`,
        margin: '0',
        borderRadius: '9999px',
        objectFit: 'cover',
        zIndex: '9999',
        pointerEvents: 'none',
        boxShadow: '0 8px 24px rgba(0,0,0,0.25)',
        willChange: 'transform, opacity',
    });
    document.body.appendChild(ghost);

    const startCenterX = startRect.left + startRect.width / 2;
    const startCenterY = startRect.top + startRect.height / 2;
    const targetCenterX = targetRect.left + targetRect.width / 2;
    const targetCenterY = targetRect.top + targetRect.height / 2;
    const dx = targetCenterX - startCenterX;
    const dy = targetCenterY - startCenterY;
    const arcLift = -Math.max(60, Math.abs(dy) * 0.5);

    const animation = ghost.animate(
        [
            { transform: 'translate(0px, 0px) scale(1)', opacity: 1, offset: 0 },
            { transform: `translate(${dx * 0.55}px, ${dy * 0.55 + arcLift}px) scale(0.55)`, opacity: 1, offset: 0.55 },
            { transform: `translate(${dx}px, ${dy}px) scale(0.1)`, opacity: 0.3, offset: 1 },
        ],
        { duration: 650, easing: 'cubic-bezier(.32,0,.24,1)', fill: 'forwards' }
    );

    animation.onfinish = () => ghost.remove();
    animation.oncancel = () => ghost.remove();
}

// Runs via the Web Animations API rather than toggling a CSS class: these
// icons live inside a Livewire component that re-renders itself on the very
// same "cart-updated" event (to refresh the count), and Livewire's DOM diff
// would otherwise strip a class we'd added by hand. A running .animate()
// effect isn't reflected in the element's class/style attributes at all, so
// it survives that re-render untouched.
function bounceCartIcons() {
    document.querySelectorAll('[data-cart-icon]').forEach((el) => {
        if (typeof el.animate !== 'function') return;
        el.animate(
            [
                { transform: 'scale(1) rotate(0deg)', offset: 0 },
                { transform: 'scale(1.35) rotate(-8deg)', offset: 0.3 },
                { transform: 'scale(0.92) rotate(6deg)', offset: 0.55 },
                { transform: 'scale(1.08) rotate(-2deg)', offset: 0.75 },
                { transform: 'scale(1) rotate(0deg)', offset: 1 },
            ],
            { duration: 550, easing: 'ease' }
        );
    });
}

window.flyToCart = flyToCart;
window.addEventListener('cart-updated', bounceCartIcons);
