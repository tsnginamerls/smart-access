<x-layouts.guest :title="__('auth.rider_code_page_title')">

    <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ __('auth.rider_code_heading') }}</h1>
    <p class="mt-1 mb-6 text-sm text-stone-500">{{ __('auth.rider_code_intro', ['email' => $maskedEmail ?? __('auth.rider_code_your_email')]) }}</p>

    <x-ui.flash type="error" :message="$errors->first()" class="mb-5" />
    <x-ui.flash type="success" :message="session('status')" class="mb-5" />
    <x-ui.flash type="warning" :message="session('error')" class="mb-5" />

    {{-- The 6-digit code emailed to the rider (RiderSignInCode). The box keeps
         digits only and submits itself on the 6th digit, like the SMS sign-in. --}}
    <form method="POST" action="{{ route('rider-code.verify') }}" class="space-y-4"
          x-data="{ code: '' }">
        @csrf
        <div>
            <label for="rider-code" class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">{{ __('auth.rider_code_label') }}</label>
            <input id="rider-code" name="code" type="text" inputmode="numeric" placeholder="000000" maxlength="6"
                   x-model="code" @input="code = code.replace(/\D/g, '').slice(0, 6); if (code.length === 6) $nextTick(() => $el.form.requestSubmit())"
                   class="w-full border border-stone-200 rounded-xl py-3.5 text-2xl tracking-[0.3em] text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-400 transition-all"
                   autocomplete="one-time-code" required autofocus>
            <p class="text-xs text-stone-400 mt-1.5 text-center">{{ __('auth.rider_code_hint', ['minutes' => \App\Services\RiderSignInCode::CODE_TTL_MINUTES]) }}</p>
        </div>
        <button type="submit" class="w-full min-h-[48px] text-white font-semibold rounded-xl text-sm transition-all hover:opacity-90 active:scale-[0.98]"
                style="background:linear-gradient(135deg,#9a3412 0%,#ea580c 100%)">
            {{ __('auth.rider_code_verify_btn') }}
        </button>
    </form>

    {{-- Didn't get it? Resend (60 s cooldown) — email only, never SMS. --}}
    @php $cooldown = max(0, 60 - (now()->timestamp - (int) session('code_sent_at', 0))); @endphp
    <div class="mt-5 rounded-xl border border-stone-200 p-4 text-center"
         x-data="{ wait: {{ $cooldown }} }"
         x-init="if (wait > 0) { const t = setInterval(() => { if (--wait <= 0) clearInterval(t) }, 1000) }">
        <p class="text-[0.8125rem] font-semibold text-stone-700">{{ __('auth.rider_code_no_code') }}</p>
        <p class="text-xs text-stone-500 mt-1 mb-3">{{ __('auth.rider_code_spam_hint') }}</p>
        <form method="POST" action="{{ route('rider-code.resend') }}">
            @csrf
            <button type="submit" :disabled="wait > 0"
                    class="w-full min-h-[44px] text-xs font-semibold px-2 rounded-xl border border-stone-200 text-stone-700 hover:border-brand-300 hover:text-brand-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                <span x-show="wait <= 0">{{ __('auth.rider_code_resend') }}</span>
                <span x-show="wait > 0" x-cloak>{{ __('auth.twofa_resend_in') }} <span x-text="wait"></span>s</span>
            </button>
        </form>
    </div>

    <p class="mt-6 text-center text-sm">
        <a href="{{ route('login') }}" class="sm-hit font-semibold text-brand-700 hover:underline">{{ __('auth.rider_code_back') }}</a>
    </p>
</x-layouts.guest>
