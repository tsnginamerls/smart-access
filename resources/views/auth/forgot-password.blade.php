<x-layouts.guest :title="__('auth.page_title_forgot_password')">

    <div class="text-center mb-7">
        <div class="w-14 h-14 bg-orange-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-stone-800 mb-1">{{ __('auth.forgot_heading') }}</h2>
        <p class="text-stone-400 text-sm max-w-xs mx-auto">{{ __('auth.forgot_subtitle') }}</p>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 mb-5 text-sm flex items-start gap-2">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.forgot.send') }}" class="space-y-5">
        @csrf
        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">{{ __('auth.forgot_identifier_field') }}</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </span>
                <input name="identifier" type="text" value="{{ old('identifier') }}"
                       placeholder="09xxxxxxxxx {{ __('auth.or') }} you@email.com"
                       class="w-full border {{ $errors->has('identifier') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all"
                       required autofocus>
            </div>
            <p class="text-xs text-stone-400 mt-1.5">{{ __('auth.forgot_identifier_hint') }}</p>
        </div>
        <button type="submit"
                class="w-full bg-orange-600 text-white font-semibold py-3 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all shadow-sm shadow-orange-200 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
            </svg>
            {{ __('auth.send_reset_btn') }}
        </button>
    </form>

    <div class="mt-7 pt-5 border-t border-stone-100 text-center text-sm">
        <a href="{{ route('login') }}" class="text-orange-600 hover:text-orange-700 font-semibold hover:underline transition-colors inline-flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            {{ __('auth.back_to_login') }}
        </a>
    </div>

</x-layouts.guest>
