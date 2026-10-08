<x-layouts.guest :title="__('auth.page_title_reset_password')">

    <div class="text-center mb-7">
        <div class="w-14 h-14 bg-green-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-stone-800 mb-1">{{ __('auth.reset_heading') }}</h2>
        <p class="text-stone-400 text-sm max-w-xs mx-auto">{{ __('auth.reset_subtitle_pre') }} <strong class="text-stone-600">{{ session('reset_identifier') }}</strong> {{ __('auth.reset_subtitle_post') }}</p>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 mb-5 text-sm flex items-start gap-2">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            {{ $errors->first() }}
        </div>
    @endif

    @if(session('otp_sent'))
        <div class="bg-blue-50 border border-blue-200 text-blue-700 rounded-xl px-4 py-3 mb-5 text-sm flex items-center gap-2">
            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path d="M2 5a2 2 0 012-2h7a2 2 0 012 2v4a2 2 0 01-2 2H9l-3 3v-3H4a2 2 0 01-2-2V5z"/></svg>
            @if(session('reset_sms_fallback_to'))
                {{ __('auth.reset_code_sent_sms_fallback', ['phone' => session('reset_sms_fallback_to')]) }}
            @else
                {{ session('reset_channel') === 'email' ? __('auth.reset_code_sent_email') : __('auth.reset_code_sent_sms') }}
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('password.reset') }}" class="space-y-5" x-data="{ showPw: false, showPwC: false }">
        @csrf

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">{{ __('auth.otp_code_label') }}</label>
            <input name="code" type="text" maxlength="6" placeholder="000000"
                   class="w-full border {{ $errors->has('code') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl py-3 text-2xl tracking-[0.5em] text-center font-bold focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all"
                   autocomplete="one-time-code" inputmode="numeric" required autofocus>
            <p class="text-xs text-stone-400 mt-1.5 text-center">{{ session('reset_channel') === 'email' && ! session('reset_sms_fallback_to') ? __('auth.otp_code_hint_email') : __('auth.otp_code_hint_sms') }}</p>
        </div>

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">{{ __('auth.new_password_label') }}</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
                <input name="password" :type="showPw ? 'text' : 'password'"
                       class="w-full border {{ $errors->has('password') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl pl-10 pr-11 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all"
                       placeholder="{{ __('auth.new_password_placeholder') }}" required>
                <button type="button" @click="showPw = !showPw" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors">
                    <svg x-show="!showPw" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-show="showPw" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>
            <p class="text-[11px] text-stone-400 mt-1.5">{{ __('auth.password_requirements_hint') }}</p>
            @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">{{ __('auth.confirm_new_password_label') }}</label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
                <input name="password_confirmation" :type="showPwC ? 'text' : 'password'"
                       class="w-full border border-stone-300 rounded-xl pl-10 pr-11 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all"
                       placeholder="{{ __('auth.confirm_new_password_placeholder') }}" required>
                <button type="button" @click="showPwC = !showPwC" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors">
                    <svg x-show="!showPwC" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-show="showPwC" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>
        </div>

        <button type="submit"
                class="w-full bg-orange-600 text-white font-semibold py-3 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all shadow-sm shadow-orange-200">
            {{ __('auth.reset_btn') }}
        </button>
    </form>

    <div class="mt-7 pt-5 border-t border-stone-100 text-center text-sm">
        <a href="{{ route('password.forgot') }}" class="text-stone-500 hover:text-orange-600 transition-colors inline-flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            {{ __('auth.try_different_identifier') }}
        </a>
    </div>

</x-layouts.guest>
