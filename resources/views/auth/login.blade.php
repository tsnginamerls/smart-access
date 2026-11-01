<x-layouts.guest :title="__('auth.page_title_sign_in')">

    {{-- Heading (the logo and towns are in the layout's photo panel) --}}
    <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ __('auth.welcome_back') }}</h1>
    <p class="mt-1 mb-6 text-sm text-stone-500">{{ __('auth.signin_subtitle') }}</p>

    {{-- Alerts --}}
    <x-ui.flash type="error" :message="$errors->first()" class="mb-5" />
    <x-ui.flash type="success" :message="session('status')" class="mb-5" />

    <div x-data="{ tab: '{{ session()->has('otp_login') || session('otp_tab') || $errors->has('code') ? 'otp' : 'password' }}', showPass: false }">

        {{-- Password / SMS-code switch (segmented control) --}}
        <div class="mb-6 grid grid-cols-2 gap-1 rounded-xl bg-stone-100 p-1" role="tablist">
            <button type="button" role="tab" @click="tab='password'" :aria-selected="tab==='password'"
                    :class="tab==='password' ? 'bg-white text-brand-700 shadow-sm ring-1 ring-stone-200' : 'text-stone-500 hover:text-stone-700'"
                    class="flex min-h-[44px] items-center justify-center gap-2 rounded-lg text-sm font-semibold transition-colors duration-150">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                {{ __('auth.tab_password') }}
            </button>
            <button type="button" role="tab" @click="tab='otp'" :aria-selected="tab==='otp'"
                    :class="tab==='otp' ? 'bg-white text-brand-700 shadow-sm ring-1 ring-stone-200' : 'text-stone-500 hover:text-stone-700'"
                    class="flex min-h-[44px] items-center justify-center gap-2 rounded-lg text-sm font-semibold transition-colors duration-150">
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                {{ __('auth.tab_otp') }}
            </button>
        </div>

        {{-- ── Password tab ── --}}
        <div x-show="tab==='password'" x-cloak>
            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf

                <x-ui.input name="login" :label="__('auth.email_or_phone')" :value="old('login')" :error="false"
                            :placeholder="__('auth.login_identifier_placeholder')"
                            autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus />

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="password-field" class="block text-sm font-medium text-stone-700">{{ __('auth.password') }}</label>
                        <a href="{{ route('password.forgot') }}" class="sm-hit text-sm font-medium text-brand-600 hover:text-brand-700">
                            {{ __('auth.forgot_password') }}
                        </a>
                    </div>
                    <div class="relative">
                        <input id="password-field" name="password" :type="showPass ? 'text' : 'password'"
                               autocomplete="current-password" required
                               class="block w-full min-h-[44px] rounded-xl border border-stone-300 bg-white py-2.5 pl-3.5 pr-12 text-base text-stone-800 transition-colors duration-150 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200 sm:text-sm">
                        <button type="button" @click="showPass = !showPass"
                                :aria-label="showPass ? @js(__('auth.hide_password')) : @js(__('auth.show_password'))"
                                class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-stone-400 hover:text-stone-600">
                            <svg x-show="!showPass" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPass" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <label class="flex min-h-[44px] cursor-pointer select-none items-center gap-2.5">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-stone-300 accent-brand-600">
                    <span class="text-sm text-stone-600">{{ __('auth.keep_signed_in') }}</span>
                </label>

                <button type="submit"
                        class="flex w-full min-h-[48px] items-center justify-center rounded-xl bg-brand-600 text-base font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-brand-700 active:bg-brand-800">
                    {{ __('auth.sign_in_btn') }}
                </button>
            </form>
        </div>

        {{-- ── OTP tab ── --}}
        <div x-show="tab==='otp'" x-cloak
             x-data="{ sent: {{ session()->has('otp_login') ? 'true' : 'false' }} }">

            <div x-show="!sent">
                <form method="POST" action="{{ route('otp.send') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="phone" type="tel" :label="__('auth.phone_number')" :value="old('phone')" :error="false"
                                placeholder="09xxxxxxxxx" :hint="__('auth.otp_send_hint')" required />
                    <button type="submit"
                            class="flex w-full min-h-[48px] items-center justify-center rounded-xl bg-brand-600 text-base font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-brand-700 active:bg-brand-800">
                        {{ __('auth.send_otp_btn') }}
                    </button>
                </form>
            </div>

            <div x-show="sent">
                @if(session()->has('otp_login'))
                    @if(session('otp_dev_code'))
                        <div class="mb-4 rounded-xl border border-warning-200 bg-warning-50 px-4 py-3 text-sm">
                            <p class="mb-2 flex items-center gap-1.5 font-semibold text-warning-800">
                                <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                {{ __('auth.test_mode_otp') }}
                            </p>
                            <div class="whitespace-nowrap py-2 text-center font-mono text-2xl font-black tracking-widest text-warning-700 sm:text-3xl">
                                {{ session('otp_dev_code') }}
                            </div>
                        </div>
                    @else
                        <div class="mb-4 flex items-center gap-2 rounded-xl border border-info-200 bg-info-50 px-4 py-3 text-sm text-info-700">
                            <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M2 5a2 2 0 012-2h7a2 2 0 012 2v4a2 2 0 01-2 2H9l-3 3v-3H4a2 2 0 01-2-2V5z"/>
                                <path d="M15 7v2a4 4 0 01-4 4H9.828l-1.766 1.767c.28.149.599.233.938.233h2l3 3v-3h2a2 2 0 002-2V9a2 2 0 00-2-2h-1z"/>
                            </svg>
                            {{ __('auth.code_sent_to') }} <strong class="ml-1">{{ session('otp_login.phone') }}</strong>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('otp.verify') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="otp-code" class="mb-1.5 block text-sm font-medium text-stone-700">{{ __('auth.enter_code') }}</label>
                            {{-- Signs in by itself on the 6th digit (also when the phone
                                 auto-fills the code from the SMS): non-digits are dropped,
                                 and it submits only once. --}}
                            <input id="otp-code" name="code" type="text" maxlength="7" placeholder="000000" autofocus
                                   class="w-full rounded-xl border {{ $errors->has('code') ? 'border-danger-400 bg-danger-50' : 'border-stone-300' }} py-3.5 text-center font-mono text-3xl font-bold tracking-[0.6em] transition-colors duration-150 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-200"
                                   autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]*"
                                   x-data="{ submitted: false }"
                                   x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 6); if ($el.value.length === 6 && ! submitted) { submitted = true; $el.form.requestSubmit ? $el.form.requestSubmit() : $el.form.submit(); }">
                            <p class="mt-1.5 text-center text-xs text-stone-500">{{ __('auth.auto_submit_hint') }}</p>
                        </div>
                        <button type="submit"
                                class="flex w-full min-h-[48px] items-center justify-center rounded-xl bg-brand-600 text-base font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-brand-700 active:bg-brand-800">
                            {{ __('auth.verify_code_btn') }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('otp.cancel') }}" class="mt-2 text-center">
                        @csrf
                        <button type="submit" class="min-h-[44px] text-sm font-medium text-stone-500 underline-offset-2 hover:text-brand-600 hover:underline">
                            {{ __('auth.otp_change_number') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- New here? --}}
    <div class="mt-6 border-t border-stone-100 pt-6">
        <p class="mb-3 text-center text-sm text-stone-500">{{ __('auth.no_account') }}</p>
        <div class="grid grid-cols-1 gap-2">
            <a href="{{ route('register') }}"
               class="flex min-h-[44px] items-center justify-center rounded-xl border border-stone-300 bg-white px-3 text-sm font-semibold text-stone-700 transition-colors duration-150 hover:border-brand-300 hover:text-brand-700">
                {{ __('auth.register_as_buyer') }}
            </a>
            <a href="{{ route('register.seller') }}"
               class="flex min-h-[44px] items-center justify-center rounded-xl border border-stone-300 bg-white px-3 text-sm font-semibold text-stone-700 transition-colors duration-150 hover:border-brand-300 hover:text-brand-700">
                {{ __('auth.register_business') }}
            </a>
        </div>
    </div>

</x-layouts.guest>
