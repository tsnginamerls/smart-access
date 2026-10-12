// Shared error state for every Livewire page: when a request can't reach
// the server (rural data drops, offline) or the server errors, show ONE
// translated toast instead of a silent no-op or a raw error page. Strings
// come from window.smUi, set by <x-ui.toasts /> in each layout.
//
// Throttled so a polling component (chat 5s, notifications 15s) can't stack
// a toast every few seconds while the connection is down.
import { Livewire } from '../../vendor/livewire/livewire/dist/livewire.esm';

let lastShown = 0;

function toast(message, type = 'error') {
    if (! message) return;
    const now = Date.now();
    if (type === 'error' && now - lastShown < 10000) return;
    if (type === 'error') lastShown = now;
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));
}

Livewire.interceptRequest(({ onFailure, onError }) => {
    onFailure(() => {
        toast(navigator.onLine === false ? window.smUi?.offline : window.smUi?.requestFailed);
    });
    onError(({ response, preventDefault }) => {
        // 419 (page expired) keeps Livewire's own "refresh the page" prompt.
        if (! response || response.status < 500) return;
        toast(window.smUi?.requestFailed);
        // In production, the toast replaces Livewire's full-screen error
        // modal; locally (APP_DEBUG) the modal with the stack trace stays.
        if (window.smUi && ! window.smUi.debug) preventDefault();
    });
});

window.addEventListener('offline', () => toast(window.smUi?.offline, 'warning'));
window.addEventListener('online', () => toast(window.smUi?.backOnline, 'success'));
