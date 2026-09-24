import './bootstrap';
import './image-compress';
import './fly-to-cart';
import './growth-ring';
import './count-up';
import './scroll-reveal';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

window.Alpine = Alpine;

window.recommendations = function (productId) {
    return {
        items: [], loading: true,
        async init() {
            const res = await fetch(`/api/products/${productId}/recommendations`);
            this.items = await res.json();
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
            const res = await fetch('/api/products/recently-viewed');
            this.items = await res.json();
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
            this.reviewMsg = res.ok ? 'Review submitted! Thank you.' : 'Could not submit. Make sure you purchased this product.';
            if (res.ok) { this.newRating = 0; this.newBody = ''; }
        }
    };
};

Livewire.start();
