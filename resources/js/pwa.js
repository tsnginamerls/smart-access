// Progressive Web App helpers (panel revision): service-worker registration on
// every layout, the "Install app" button, the offline banner, and clearing
// saved pages on log-out. See public/serviceworker.js.

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/serviceworker.js').catch(() => {});
    });
}

// "Install app" — Android/desktop Chrome fire beforeinstallprompt; iPhones
// have no prompt, so they get the Share → Add to Home Screen steps instead.
let deferredPrompt = null;
const installListeners = new Set();
const notify = () => installListeners.forEach((fn) => fn());

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    deferredPrompt = e;
    notify();
});
window.addEventListener('appinstalled', () => {
    deferredPrompt = null;
    notify();
});

const isStandalone = () => window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIos = () => /iphone|ipad|ipod/i.test(navigator.userAgent) && !window.MSStream;

window.installApp = function () {
    return {
        canPrompt: !!deferredPrompt,
        installed: isStandalone(),
        ios: isIos(),
        showIosSteps: false,
        init() {
            const update = () => { this.canPrompt = !!deferredPrompt; this.installed = isStandalone(); };
            installListeners.add(update);
        },
        get available() {
            return !this.installed && (this.canPrompt || this.ios);
        },
        async install() {
            if (this.ios) { this.showIosSteps = !this.showIosSteps; return; }
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            await deferredPrompt.userChoice.catch(() => null);
            deferredPrompt = null;
            this.canPrompt = false;
        },
    };
};

// Offline banner state, shared by the layouts.
window.connectionStatus = function () {
    return {
        online: navigator.onLine,
        init() {
            window.addEventListener('online', () => { this.online = true; });
            window.addEventListener('offline', () => { this.online = false; });
        },
    };
};

// Log-out forgets the pages saved for offline use (shared phones).
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !/\/logout$/.test(new URL(form.action, location.href).pathname)) return;
    navigator.serviceWorker?.controller?.postMessage('clear-pages');
    if ('caches' in window) caches.delete('smart-market-pages-v1').catch(() => {});
});
