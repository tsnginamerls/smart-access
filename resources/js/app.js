import './image-compress';
import './image-fallback';
import './fly-to-cart';
import './growth-ring';
import './count-up';
import './scroll-reveal';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import './request-feedback';
import './fab-guard';
import './face-match';
import './face-scan';
import './id-check';
import './registration-restore';
import './registration-checks';
import './registration-submit';
import './pwa';

window.Alpine = Alpine;

// Peso amounts rendered by Alpine (x-text) — same output as the Blade
// <x-ui.price> component: "₱1,234.50", always 2 decimals.
window.smPeso = (amount) => '₱' + Number(amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// "You Might Also Like" on the product page. `exclude` = product ids the
// page already shows in "Frequently Bought Together", so none repeat.
window.recommendations = function (productId, exclude = []) {
    return {
        items: [], loading: true,
        async init() {
            const query = exclude.length ? `?exclude=${exclude.join(',')}` : '';
            // A failed request just hides the section (never an endless skeleton).
            try {
                const res = await fetch(`/api/products/${productId}/recommendations${query}`);
                this.items = res.ok ? await res.json() : [];
            } catch (e) { this.items = []; }
            this.loading = false;
        }
    };
};

// "Recently Viewed" rail (panel feedback item 7) — same shape/response as
// recommendations() above, fed by ProductController::recentlyViewed().
window.recentlyViewed = function () {
    return {
        items: [], loading: true,
        async init() {
            try {
                const res = await fetch('/api/products/recently-viewed');
                this.items = res.ok ? await res.json() : [];
            } catch (e) { this.items = []; }
            this.loading = false;
        }
    };
};

window.reviewsSection = function (productId, loggedIn) {
    return {
        newRating: 0, newBody: '', submitting: false, reviewMsg: '',
        async submitReview() {
            if (!loggedIn) { window.location.href = '/login'; return; }
            this.submitting = true;
            const token = localStorage.getItem('token') || '';
            const res = await fetch(`/api/products/${productId}/reviews`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`,
                    'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? ''),
                },
                body: JSON.stringify({ rating: this.newRating, body: this.newBody }),
            });
            this.submitting = false;

            if (res.ok) {
                this.reviewMsg = 'Review submitted! Thank you.';
                this.newRating = 0;
                this.newBody = '';
                // The review list/average-rating badge below are rendered
                // server-side by the ProductDetail Livewire component, not
                // by this Alpine fetch — without this, a submitted review
                // never actually appeared until the buyer manually reloaded.
                this.$wire.$refresh();
            } else {
                const data = await res.json().catch(() => ({}));
                this.reviewMsg = data.message || 'Could not submit your review. Please try again.';
            }
        }
    };
};

Livewire.start();
