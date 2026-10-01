<x-layouts.guest title="Verify Login">

    {{-- SM badge + branding --}}
    <div class="flex items-center gap-3 mb-6">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
             style="background:linear-gradient(135deg,#9a3412,#ea580c)">
            <span class="text-white font-black text-sm tracking-tight">SM</span>
        </div>
        <div>
            <p class="text-sm font-bold text-stone-900 leading-none">Smart Market</p>
            <p class="text-[11px] text-stone-400 mt-0.5">Admin login verification</p>
        </div>
    </div>

    <h1 class="text-[1.45rem] font-bold text-stone-900 tracking-tight mb-0.5">Verify it's you</h1>
    <p class="text-stone-500 text-[0.8125rem] mb-6">Enter the code we emailed you. No email? Use your recovery or backup code instead.</p>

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

    @if(session('error'))
        <div class="flex items-start gap-2.5 bg-amber-50 border border-amber-200 text-amber-700 rounded-xl px-4 py-3 mb-5 text-sm">
            <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Two modes, one field ("code"): the 6-digit emailed code, or a
         backup/recovery code. Opens on the recovery tab when the email
         couldn't be sent, since the emailed code won't be coming. --}}
    <div x-data="{ mode: '{{ session('error') ? 'recovery' : 'email' }}' }">
        <div class="grid grid-cols-2 gap-1 p-1 bg-stone-100 rounded-xl mb-4 text-[0.8125rem] font-semibold">
            <button type="button" @click="mode = 'email'; $nextTick(() => $refs.emailInput.focus())"
                    :class="mode === 'email' ? 'bg-white text-stone-900 shadow-sm' : 'text-stone-500 hover:text-stone-700'"
                    class="rounded-lg py-2 transition-all">Email code</button>
            <button type="button" @click="mode = 'recovery'; $nextTick(() => document.getElementById('recovery-code').focus())"
                    :class="mode === 'recovery' ? 'bg-white text-stone-900 shadow-sm' : 'text-stone-500 hover:text-stone-700'"
                    class="rounded-lg py-2 transition-all">Recovery / backup code</button>
        </div>

        {{-- Email code --}}
        <form x-show="mode === 'email'" @if(session('error')) x-cloak @endif method="POST" action="{{ route('2fa.verify.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">6-digit code from your email</label>
                <input x-ref="emailInput" name="code" type="text" inputmode="numeric" placeholder="000000" maxlength="7"
                       class="w-full border border-stone-200 rounded-xl py-3.5 text-2xl tracking-[0.3em] text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all"
                       autocomplete="one-time-code" :required="mode === 'email'" :disabled="mode !== 'email'" @if(! session('error')) autofocus @endif>
                <p class="text-xs text-stone-400 mt-1.5 text-center">The code expires after 10 minutes. Use the newest email.</p>
            </div>
            <button type="submit"
                    class="w-full text-white font-semibold py-3 rounded-xl text-sm transition-all hover:opacity-90 active:scale-[0.98]"
                    style="background:linear-gradient(135deg,#9a3412 0%,#ea580c 100%)">
                Verify &amp; Sign In
            </button>
        </form>

        {{-- Recovery / backup code --}}
        <form x-show="mode === 'recovery'" x-cloak method="POST" action="{{ route('2fa.verify.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">Recovery or backup code</label>
                <input x-ref="recoveryInput" id="recovery-code" name="code" type="text" placeholder="Type your code exactly" maxlength="255"
                       class="w-full border border-stone-200 rounded-xl px-4 py-3 text-base font-mono focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all"
                       autocomplete="off" autocapitalize="off" spellcheck="false"
                       :required="mode === 'recovery'" :disabled="mode !== 'recovery'" @if(session('error')) autofocus @endif>
            </div>
            <div class="bg-stone-50 border border-stone-200 rounded-xl px-4 py-3 text-xs text-stone-600 space-y-1.5">
                <p><span class="font-semibold text-stone-700">Recovery code:</span> the exact text you saved as <code class="font-mono bg-white border border-stone-200 rounded px-1">ADMIN_RECOVERY_CODE</code> in Render → your service → Environment. Capital letters matter.</p>
                <p><span class="font-semibold text-stone-700">Backup code:</span> one of the <span class="font-mono">XXXX-XXXX</span> codes generated in Admin → Settings. Each works once.</p>
            </div>
            <button type="submit"
                    class="w-full text-white font-semibold py-3 rounded-xl text-sm transition-all hover:opacity-90 active:scale-[0.98]"
                    style="background:linear-gradient(135deg,#9a3412 0%,#ea580c 100%)">
                Verify &amp; Sign In
            </button>
        </form>

        {{-- Didn't get a code? — resend (60s cooldown), SMS, or recovery. --}}
        @php $cooldown = max(0, 60 - (now()->timestamp - (int) session('code_sent_at', 0))); @endphp
        <div x-show="mode === 'email'" class="mt-5 rounded-xl border border-stone-200 p-4"
             x-data="{ wait: {{ $cooldown }} }"
             x-init="if (wait > 0) { const t = setInterval(() => { if (--wait <= 0) clearInterval(t) }, 1000) }">
            <p class="text-[0.8125rem] font-semibold text-stone-700 mb-3 text-center">Didn't get a code?</p>
            <div class="grid gap-2 {{ $maskedPhone ? 'grid-cols-2' : 'grid-cols-1' }}">
                <form method="POST" action="{{ route('2fa.resend') }}">
                    @csrf
                    <button type="submit" :disabled="wait > 0"
                            class="w-full text-xs font-semibold py-2.5 rounded-lg border border-stone-200 text-stone-700 hover:border-orange-300 hover:text-orange-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                        <span x-show="wait <= 0">Resend email</span>
                        <span x-show="wait > 0" x-cloak>Resend in <span x-text="wait"></span>s</span>
                    </button>
                </form>
                @if($maskedPhone)
                    <form method="POST" action="{{ route('2fa.resend-sms') }}">
                        @csrf
                        <button type="submit" :disabled="wait > 0"
                                class="w-full text-xs font-semibold py-2.5 rounded-lg border border-stone-200 text-stone-700 hover:border-orange-300 hover:text-orange-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                            Text me ({{ $maskedPhone }})
                        </button>
                    </form>
                @endif
            </div>
            <button type="button" @click="mode = 'recovery'; $nextTick(() => document.getElementById('recovery-code').focus())"
                    class="w-full mt-3 text-xs font-medium text-orange-600 hover:text-orange-700">
                Use a recovery or backup code instead →
            </button>
            <p class="text-[11px] text-stone-400 mt-2 text-center">Also check your Spam folder.</p>
        </div>
    </div>

    <div class="mt-5 pt-5 border-t border-stone-100 text-sm text-center">
        <a href="{{ route('login') }}" class="text-stone-500 hover:text-stone-700">← Back to login</a>
    </div>

</x-layouts.guest>
