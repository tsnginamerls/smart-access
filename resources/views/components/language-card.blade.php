{{-- Language (Bisaya / English) card, shared by every role's Settings page
     (buyer, seller, admin) and the rider dashboard, so they look and work
     the same. Uses the locale.switch route: the choice is saved to the
     session, a long-lived cookie, and the user's account (LocaleController). --}}
<div {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden']) }}>
    <div class="flex items-center gap-3 px-4 sm:px-6 py-4 bg-stone-50 border-b border-stone-100">
        <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
            <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.5 7c-1.3 4.5-3.3 8-6.5 10"/></svg>
        </div>
        <div class="min-w-0">
            <h3 class="text-sm font-semibold text-stone-800">{{ __('nav.settings_language_heading') }}</h3>
            <p class="text-xs text-stone-400">{{ __('nav.settings_language_sub') }}</p>
        </div>
    </div>
    <div class="p-4 sm:p-6 flex items-center gap-2">
        @foreach(['bsy' => __('nav.locale_bsy'), 'en' => __('nav.locale_en')] as $code => $label)
            <a href="{{ route('locale.switch', $code) }}"
               @if(app()->getLocale() === $code) aria-current="true" @endif
               class="flex-1 text-center py-2.5 rounded-xl text-sm font-semibold transition-colors {{ app()->getLocale() === $code ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>
</div>
