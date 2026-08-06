<x-layouts.guest title="Sign In">

    {{-- Brand anchor — adds visual weight so the form doesn't float --}}
    <div class="flex items-center gap-3 mb-8">
        <div class="w-10 h-10 bg-orange-600 rounded-xl flex items-center justify-center shadow-sm shadow-orange-200/80 shrink-0">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
            </svg>
        </div>
        <div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-orange-600/80">Smart Market</p>
            <p class="text-[11px] text-stone-400 leading-none mt-0.5">Carcanmadcarlan, Surigao del Sur</p>
        </div>
    </div>

    {{-- Heading --}}
    <div class="mb-7">
        <h1 class="text-[1.75rem] font-bold text-stone-900 tracking-tight leading-tight mb-1.5">Welcome back</h1>
        <p class="text-stone-500 text-sm">Sign in to your Smart Market account</p>
    </div>

    {{-- Alerts --}}
    @if($errors->any())
        <div class="flex items-start gap-2.5 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 mb-5 text-sm">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    @if(session('status'))
        <div class="flex items-start gap-2.5 bg-green-50 border border-green-200 text-green-700 rounded-xl px-4 py-3 mb-5 text-sm">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <div x-data="{ tab: '{{ session('otp_sent') ? 'otp' : 'password' }}', showPass: false }">

        {{-- Tab switcher — orange underline style --}}
        <div class="flex border-b border-stone-200 mb-6">
            <button type="button" @click="tab='password'"
                    :class="tab==='password'
                        ? 'border-orange-600 text-orange-600 font-semibold'
                        : 'border-transparent text-stone-400 hover:text-stone-600 font-medium'"
                    class="flex-1 flex items-center justify-center gap-1.5 py-2.5 text-sm border-b-2 -mb-px transition-colors duration-150">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                Password
            </button>
            <button type="button" @click="tab='otp'"
                    :class="tab==='otp'
                        ? 'border-orange-600 text-orange-600 font-semibold'
                        : 'border-transparent text-stone-400 hover:text-stone-600 font-medium'"
                    class="flex-1 flex items-center justify-center gap-1.5 py-2.5 text-sm border-b-2 -mb-px transition-colors duration-150">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                OTP (SMS)
            </button>
        </div>

        {{-- ── Password Tab ── --}}
        <div x-show="tab==='password'" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0">

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-sm font-semibold text-stone-700 mb-1.5">Email or Phone</label>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <input name="login" type="text" value="{{ old('login') }}"
                               placeholder="email@example.com or 09xxxxxxxxx"
                               autocomplete="username"
                               class="w-full border {{ $errors->has('login') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-stone-50 focus:bg-white' }} rounded-xl pl-10 pr-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all"
                               required autofocus>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-sm font-semibold text-stone-700">Password</label>
                        <a href="{{ route('password.forgot') }}" class="text-xs text-orange-600 hover:text-orange-700 font-medium">
                            Forgot password?
                        </a>
                    </div>
                    <div class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </span>
                        <input name="password"
                               :type="showPass ? 'text' : 'password'"
                               autocomplete="current-password"
                               class="w-full border border-stone-200 bg-stone-50 focus:bg-white rounded-xl pl-10 pr-11 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all"
                               required>
                        <button type="button" @click="showPass = !showPass"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors p-0.5">
                            <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-0.5">
                    <input type="checkbox" name="remember" id="remember"
                           class="w-4 h-4 accent-orange-600 rounded border-stone-300">
                    <label for="remember" class="text-sm text-stone-500 cursor-pointer select-none">Keep me signed in</label>
                </div>

                <button type="submit"
                        class="w-full bg-orange-600 text-white font-semibold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all text-sm shadow-md shadow-orange-500/20 mt-1">
                    Sign In
                </button>
            </form>
        </div>

        {{-- ── OTP Tab ── --}}
        <div x-show="tab==='otp'" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-data="{ sent: {{ session('otp_sent') ? 'true' : 'false' }} }">

            <div x-show="!sent">
                <form method="POST" action="{{ route('otp.send') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-semibold text-stone-700 mb-1.5">Phone Number</label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                            </span>
                            <input name="phone" type="tel" placeholder="09xxxxxxxxx"
                                   value="{{ old('phone', session('otp_phone')) }}"
                                   class="w-full border border-stone-200 bg-stone-50 focus:bg-white rounded-xl pl-10 pr-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all"
                                   required>
                        </div>
                        <p class="text-xs text-stone-400 mt-1.5">We'll send a 6-digit code to this number</p>
                    </div>
                    <button type="submit"
                            class="w-full bg-orange-600 text-white font-semibold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all text-sm shadow-md shadow-orange-500/20">
                        Send OTP Code
                    </button>
                </form>
            </div>

            <div x-show="sent">
                @if(session('otp_sent'))
                    @if(session('otp_dev_code'))
                        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 mb-4 text-sm">
                            <p class="text-amber-800 font-semibold mb-2 flex items-center gap-1.5">
                                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                Test mode — your OTP code
                            </p>
                            <div class="text-3xl font-black tracking-[0.4em] text-amber-700 text-center py-2 font-mono">
                                {{ session('otp_dev_code') }}
                            </div>
                        </div>
                    @else
                        <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-3 mb-4 text-sm text-blue-700 flex items-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path d="M2 5a2 2 0 012-2h7a2 2 0 012 2v4a2 2 0 01-2 2H9l-3 3v-3H4a2 2 0 01-2-2V5z"/><path d="M15 7v2a4 4 0 01-4 4H9.828l-1.766 1.767c.28.149.599.233.938.233h2l3 3v-3h2a2 2 0 002-2V9a2 2 0 00-2-2h-1z"/></svg>
                            Code sent to <strong class="ml-1">{{ session('otp_phone') }}</strong>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('otp.verify') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="phone" value="{{ session('otp_phone') }}">
                        <div>
                            <label class="block text-sm font-semibold text-stone-700 mb-1.5">Enter 6-digit code</label>
                            <input name="code" type="text" maxlength="6" placeholder="000000"
                                   class="w-full border border-stone-200 bg-stone-50 focus:bg-white rounded-xl py-3.5 text-3xl tracking-[0.6em] text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-orange-500/30 focus:border-orange-400 transition-all"
                                   autocomplete="one-time-code" inputmode="numeric"
                                   x-on:input="if ($event.target.value.length === 6) $event.target.form.submit()">
                            <p class="text-xs text-stone-400 mt-1.5 text-center">Auto-submits when all 6 digits are entered</p>
                        </div>
                        <button type="submit"
                                class="w-full bg-orange-600 text-white font-semibold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all text-sm shadow-md shadow-orange-500/20">
                            Verify Code
                        </button>
                    </form>
                @endif
            </div>
        </div>

    </div>

    {{-- Bottom links --}}
    <div class="mt-8 pt-6 border-t border-stone-100">
        <div class="flex flex-col gap-2.5 text-sm">
            <p class="text-stone-500">
                Don't have an account?
                <a href="{{ route('register') }}" class="text-orange-600 font-semibold hover:text-orange-700 ml-0.5">
                    Register as buyer
                </a>
            </p>
            <p class="text-stone-500">
                Are you a seller?
                <a href="{{ route('register.seller') }}" class="text-orange-600 font-semibold hover:text-orange-700 ml-0.5">
                    Register your business
                </a>
            </p>
        </div>
    </div>

</x-layouts.guest>
