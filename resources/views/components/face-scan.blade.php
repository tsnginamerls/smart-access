{{-- Live face scan (identity verification): the camera opens in the page,
     the person blinks and turns their head both ways, and the selfie is
     taken automatically into the form's (hidden) `selfie` input — the only
     way to give a selfie (resources/js/face-scan.js + liveness.js). Place it
     in the same <form>. Posts liveness_status; the form can't be sent until
     the scan has passed. --}}
@php
    $messages = collect(['position', 'no_face', 'closer', 'center_face', 'hold', 'one_face', 'lost', 'blink', 'turn', 'turn_other', 'look_straight', 'done'])
        ->mapWithKeys(fn ($k) => [$k => __('identity.scan_msg_' . $k)]);
    $errorTexts = collect(['denied', 'no_camera', 'timeout'])->mapWithKeys(fn ($k) => [$k => __('identity.scan_error_' . $k)]);
    $steps = ['position', 'blink', 'turn', 'center'];
@endphp

@once
    {{-- The OCR and face models come from jsDelivr: open the connection early. --}}
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
@endonce
<div x-data="Object.assign(faceScan(), { msgs: @js($messages), errs: @js($errorTexts) })" {{ $attributes->class('rounded-xl border p-3') }}
     :class="status === 'passed' ? 'border-success-200 bg-success-50' : 'border-brand-200 bg-brand-50'">
    <input type="hidden" name="liveness_status" :value="status">

    <div class="flex items-start gap-3">
        <template x-if="preview">
            <img :src="preview" alt="" class="w-14 h-14 rounded-xl object-cover shrink-0 -scale-x-100">
        </template>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-stone-800">📷 {{ __('identity.scan_title') }}</p>
            <p x-show="status !== 'passed'" class="text-xs text-stone-600 mt-0.5 leading-relaxed">{{ __('identity.scan_intro') }}</p>
            <p x-show="status === 'passed'" x-cloak class="text-xs font-semibold text-success-800 mt-0.5">✅ {{ __('identity.scan_passed') }}</p>
        </div>
    </div>
    <button type="button" @click="start()"
            class="mt-3 w-full min-h-[44px] rounded-xl text-sm font-semibold transition active:scale-[0.98]"
            :class="status === 'passed' ? 'bg-white border border-stone-200 text-stone-700' : 'bg-brand-600 text-white hover:bg-brand-700'">
        <span x-text="status === 'passed' ? @js(__('identity.scan_again')) : @js(__('identity.scan_button'))"></span>
    </button>
    <p x-show="missing && status !== 'passed'" x-cloak class="mt-2 text-xs font-semibold text-danger-700" role="alert">{{ __('identity.scan_required') }}</p>
    @error('liveness_status') <p x-show="status !== 'passed'" class="mt-2 text-xs font-semibold text-danger-700" role="alert">{{ $message }}</p> @enderror

    {{-- Full-screen camera --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak @keydown.escape.window="close()"
             class="fixed inset-0 z-[400] bg-stone-950/95 flex flex-col items-center justify-center p-4 pt-[calc(1rem+env(safe-area-inset-top))] pb-[calc(1rem+env(safe-area-inset-bottom))]"
             role="dialog" aria-modal="true" aria-label="{{ __('identity.scan_title') }}">
            <div class="w-full max-w-sm">
                {{-- Steps --}}
                <ol class="flex items-center justify-between gap-1 mb-3" aria-hidden="true">
                    @foreach($steps as $i => $s)
                        <li class="flex-1 text-center">
                            <span class="block h-1.5 rounded-full transition-colors"
                                  :class="stepIndex() > {{ $i }} ? 'bg-success-500' : (stepIndex() === {{ $i }} ? 'bg-brand-400' : 'bg-white/20')"></span>
                            <span class="block mt-1 text-[11px] text-white/70">{{ __('identity.scan_step_' . $s) }}</span>
                        </li>
                    @endforeach
                </ol>

                {{-- Camera with oval guide (shown mirrored, like a mirror) --}}
                <div class="relative w-full aspect-[3/4] rounded-2xl overflow-hidden bg-black">
                    <video id="face-scan-video" playsinline muted autoplay class="absolute inset-0 w-full h-full object-cover -scale-x-100"></video>
                    <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 300 400" preserveAspectRatio="none" aria-hidden="true">
                        <defs><mask id="face-oval-mask"><rect width="300" height="400" fill="white"/><ellipse cx="150" cy="185" rx="95" ry="130" fill="black"/></mask></defs>
                        <rect width="300" height="400" fill="rgba(0,0,0,0.45)" mask="url(#face-oval-mask)"/>
                        <ellipse cx="150" cy="185" rx="95" ry="130" fill="none" stroke-width="4"
                                 :stroke="phase === 'done' ? '#10b981' : (step === 'position' ? '#ffffff' : '#fb923c')"/>
                    </svg>
                    <div x-show="phase === 'starting'" class="absolute inset-0 flex flex-col items-center justify-center gap-3 text-white text-sm">
                        <span class="w-8 h-8 border-4 border-white/30 border-t-white rounded-full animate-spin"></span>
                        {{ __('identity.scan_starting') }}
                    </div>
                </div>

                {{-- Instruction --}}
                <p class="mt-4 min-h-[3rem] text-center text-lg font-bold text-white" aria-live="assertive"
                   x-text="phase === 'error' ? errs[error] : (phase === 'scanning' || phase === 'done' ? msgs[message] : '')"></p>

                <div class="mt-3 flex gap-2">
                    <button type="button" @click="close()" class="flex-1 min-h-[48px] rounded-xl bg-white/10 text-white text-sm font-semibold">{{ __('identity.scan_cancel') }}</button>
                    <button type="button" x-show="phase === 'error'" @click="start()" class="flex-1 min-h-[48px] rounded-xl bg-brand-600 text-white text-sm font-semibold">{{ __('identity.scan_again') }}</button>
                </div>
            </div>
        </div>
    </template>
</div>
