{{-- "Install the app" card (PWA) — shown only where the browser can install
     it (Android/desktop Chrome) or on iPhone (with the Add-to-Home steps).
     resources/js/pwa.js → window.installApp. --}}
<div x-data="installApp()" x-show="available" x-cloak {{ $attributes->class('rounded-2xl border border-brand-200 bg-brand-50 p-4') }}>
    <div class="flex items-start gap-3">
        <span class="text-2xl leading-none" aria-hidden="true">📲</span>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-stone-800">{{ __('pwa.install_title') }}</p>
            <p class="text-xs text-stone-600 mt-0.5 leading-relaxed">{{ __('pwa.install_body') }}</p>
            <p x-show="showIosSteps" x-cloak class="text-xs text-stone-700 mt-2 font-medium">{{ __('pwa.install_ios_steps') }}</p>
        </div>
    </div>
    <button type="button" @click="install()"
            class="mt-3 w-full min-h-[44px] rounded-xl bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700 active:scale-[0.98] transition">
        {{ __('pwa.install_button') }}
    </button>
</div>
