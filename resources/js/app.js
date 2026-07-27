import './bootstrap';
import Alpine from 'alpinejs';

// Make Alpine available globally so Livewire can detect and reuse it,
// and so it's available on every page (guest + authenticated).
window.Alpine = Alpine;
Alpine.start();

window.recommendations = function (productId) {
    return {
        items: [],
        async init() {
            const res = await fetch(`/api/products/${productId}/recommendations`);
            this.items = await res.json();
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
