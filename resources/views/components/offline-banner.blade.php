{{-- Fixed banner while the device is offline (PWA) — pages visited before
     still open from the service worker's cache. resources/js/pwa.js. --}}
<div x-data="connectionStatus()" x-show="!online" x-cloak role="status" aria-live="polite"
     class="fixed top-0 inset-x-0 z-[250] bg-stone-900 text-white text-xs sm:text-sm text-center px-4 py-2 pt-[calc(0.5rem+env(safe-area-inset-top))] shadow-lg">
    📡 {{ __('pwa.offline_banner') }}
</div>
