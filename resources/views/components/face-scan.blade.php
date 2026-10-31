{{-- Live face scan (identity verification), like a bank or e-wallet app's
     face check: intro with tips + Data Privacy consent → full-screen camera
     with an oval guide and progress ring → quality checks → 2 random steps
     (blink / turn left / turn right / smile) → the selfie is taken → Retake
     or Use this photo (resources/js/face-scan.js + liveness.js).

     Plain form (registration): place it in the same <form> as the hidden
     `selfie` file input. It posts liveness_status, liveness_result (JSON),
     face_scan_consent and liveness_frames[] (one photo per step); with
     :required="true" (default) the form can't be sent until the scan passed.
     Livewire form: pass :wire="['selfie' => …, 'frames' => …, 'result' => …,
     'consent' => …]" (property names) and the photos are uploaded via $wire. --}}
@props(['required' => true, 'wire' => null])

@php
    $messages = collect([
        'starting', 'position', 'no_face', 'closer', 'farther', 'center_face', 'too_dark', 'hold_still', 'look_straight',
        'hold', 'one_face', 'lost', 'blink', 'left', 'right', 'smile', 'wrong_side_left', 'wrong_side_right', 'done', 'step_ok',
    ])->mapWithKeys(fn ($k) => [$k => __('identity.scan_msg_' . $k)]);
    $errorTexts = collect(['denied', 'no_camera', 'insecure', 'slow', 'timeout', 'step_timeout', 'interrupted', 'upload'])
        ->mapWithKeys(fn ($k) => [$k => __('identity.scan_error_' . $k)]);
    $stepLabels = collect(['blink', 'left', 'right', 'smile', 'photo'])->mapWithKeys(fn ($k) => [$k => __('identity.scan_step_' . $k)]);
    $tips = [['💡', __('identity.scan_tip_light')], ['🕶️', __('identity.scan_tip_cover')], ['🙂', __('identity.scan_tip_face')]];
@endphp

@once
    {{-- The face models come from jsDelivr: open the connection early. --}}
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
@endonce
<div x-data="Object.assign(faceScan({ required: @js((bool) $required), wire: @js($wire) }), { msgs: @js($messages), errs: @js($errorTexts), labels: @js($stepLabels) })"
     {{ $attributes->class('rounded-xl border p-3') }}
     :class="status === 'passed' ? 'border-success-200 bg-success-50' : 'border-brand-200 bg-brand-50'">
    @unless($wire)
        <input type="hidden" name="liveness_status" :value="status">
        <input type="hidden" name="liveness_result" x-ref="result">
        <input type="hidden" name="face_scan_consent" :value="status === 'passed' && consent ? '1' : ''">
        <input type="file" name="liveness_frames[]" multiple accept="image/jpeg" class="hidden" x-ref="frames" tabindex="-1" aria-hidden="true">
    @endunless

    {{-- Card on the form --}}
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
    <button type="button" @click="begin()"
            class="mt-3 w-full min-h-[44px] rounded-xl text-sm font-semibold transition duration-150 active:scale-[0.98]"
            :class="status === 'passed' ? 'bg-white border border-stone-200 text-stone-700' : 'bg-brand-600 text-white hover:bg-brand-700'">
        <span x-text="status === 'passed' ? @js(__('identity.scan_again')) : @js(__('identity.scan_button'))"></span>
    </button>
    <p x-show="missing && status !== 'passed'" x-cloak class="mt-2 text-xs font-semibold text-danger-700" role="alert">{{ __('identity.scan_required') }}</p>
    @foreach(['liveness_status', 'liveness_frames', 'liveness_frames.*', 'liveness_result', 'face_scan_consent'] as $field)
        @error($field) <p x-show="status !== 'passed'" class="mt-2 text-xs font-semibold text-danger-700" role="alert">{{ $message }}</p> @enderror
    @endforeach

    <template x-teleport="body">
        <div x-show="open" x-cloak @keydown.escape.window="open && close()"
             class="fixed inset-0 z-[400] bg-stone-950 flex flex-col overflow-y-auto pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)]"
             role="dialog" aria-modal="true" aria-label="{{ __('identity.scan_title') }}">

            {{-- 1. Intro: tips + Data Privacy consent --}}
            <div x-show="phase === 'intro'" class="flex-1 flex flex-col w-full max-w-md mx-auto p-4 sm:p-6">
                <div class="flex justify-end">
                    <button type="button" @click="close()" class="min-h-[44px] min-w-[44px] rounded-xl text-white/80 hover:bg-white/10 text-sm font-semibold" aria-label="{{ __('identity.scan_cancel') }}">✕</button>
                </div>
                <div class="text-center text-white">
                    <div class="mx-auto w-16 h-16 rounded-full bg-brand-600/20 border border-brand-400/40 flex items-center justify-center text-3xl" aria-hidden="true">🙂</div>
                    <h2 class="mt-3 text-xl font-bold">{{ __('identity.scan_verify_title') }}</h2>
                    <p class="mt-1 text-sm text-white/70 leading-relaxed">{{ __('identity.scan_verify_sub') }}</p>
                </div>
                <ul class="mt-5 space-y-2">
                    @foreach($tips as [$icon, $tip])
                        <li class="flex items-center gap-3 rounded-xl bg-white/5 border border-white/10 px-3 py-2.5 text-sm text-white">
                            <span class="w-9 h-9 rounded-full bg-white/10 flex items-center justify-center text-lg shrink-0" aria-hidden="true">{{ $icon }}</span>
                            {{ $tip }}
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4 rounded-2xl bg-white p-4 text-xs text-stone-600 leading-relaxed space-y-1.5">
                    <p class="text-sm font-bold text-stone-800">🔒 {{ __('identity.scan_privacy_title') }}</p>
                    <p>{{ __('identity.scan_privacy_what') }}</p>
                    <p>{{ __('identity.scan_privacy_why') }}</p>
                    <p>{{ __('identity.scan_privacy_who') }}</p>
                    <p>{{ __('identity.scan_privacy_keep') }}</p>
                    <p>{{ __('identity.scan_privacy_where') }}</p>
                    <p class="text-stone-500">{{ __('identity.scan_privacy_rights') }}</p>
                    <label class="flex items-start gap-2.5 pt-2 mt-1 border-t border-stone-100 cursor-pointer min-h-[44px]">
                        <input type="checkbox" x-model="consent" class="mt-0.5 w-5 h-5 rounded border-stone-300 text-brand-600 focus:ring-brand-500 shrink-0">
                        <span class="text-sm font-semibold text-stone-800">{{ __('identity.scan_consent') }}</span>
                    </label>
                </div>
                <div class="mt-auto pt-4 space-y-2">
                    <button type="button" @click="start()" :disabled="!consent"
                            class="w-full min-h-[48px] rounded-xl bg-brand-600 text-white text-sm font-bold hover:bg-brand-700 transition duration-150 disabled:opacity-40 disabled:cursor-not-allowed">{{ __('identity.scan_start') }}</button>
                    <button type="button" @click="close()" class="w-full min-h-[44px] rounded-xl text-white/80 text-sm font-semibold hover:bg-white/10">{{ __('identity.scan_cancel') }}</button>
                </div>
            </div>

            {{-- 2. Camera: oval guide + progress ring + live instruction --}}
            <div x-show="['starting', 'scanning', 'error'].includes(phase)" class="flex-1 flex flex-col w-full max-w-md mx-auto p-4">
                {{-- Steps asked this time --}}
                <ol class="flex items-center justify-center gap-2 py-2" aria-hidden="true">
                    <template x-for="(s, i) in [...steps, 'photo']" :key="s + i">
                        <li class="px-3 py-1 rounded-full text-[11px] font-semibold transition-colors duration-150"
                            :class="passedSteps.includes(s) || (s === 'photo' && step === 'done') ? 'bg-success-500 text-white'
                                : (step === s || (s === 'photo' && step === 'center') ? 'bg-brand-500 text-white' : 'bg-white/10 text-white/60')"
                            x-text="labels[s]"></li>
                    </template>
                </ol>

                <div class="relative w-full aspect-[3/4] max-h-[62vh] mx-auto rounded-2xl overflow-hidden bg-black">
                    <video id="face-scan-video" playsinline muted autoplay class="absolute inset-0 w-full h-full object-cover -scale-x-100"></video>
                    <svg class="absolute inset-0 w-full h-full pointer-events-none" viewBox="0 0 300 400" preserveAspectRatio="none" aria-hidden="true">
                        <defs><mask id="face-oval-mask"><rect width="300" height="400" fill="white"/><ellipse cx="150" cy="185" rx="95" ry="130" fill="black"/></mask></defs>
                        <rect width="300" height="400" fill="rgba(12,10,9,0.72)" mask="url(#face-oval-mask)"/>
                        <ellipse cx="150" cy="185" rx="95" ry="130" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="5"/>
                        {{-- Progress ring: starts at the top, fills clockwise --}}
                        <ellipse cx="150" cy="185" rx="130" ry="95" fill="none" stroke-width="5" stroke-linecap="round"
                                 transform="rotate(-90 150 185)" pathLength="100" stroke-dasharray="100"
                                 :stroke-dashoffset="100 - progress * 100"
                                 :stroke="phase === 'error' ? '#ef4444' : '#10b981'"
                                 style="transition: stroke-dashoffset 200ms ease-out"/>
                    </svg>
                    {{-- ✓ when a step passes --}}
                    <div x-show="tick" x-transition.opacity.duration.150ms class="absolute inset-0 flex items-center justify-center pointer-events-none">
                        <span class="w-20 h-20 rounded-full bg-success-500/90 text-white text-4xl flex items-center justify-center shadow-lg">✓</span>
                    </div>
                    <div x-show="phase === 'starting'" class="absolute inset-0 flex items-center justify-center">
                        <span class="w-10 h-10 border-4 border-white/30 border-t-white rounded-full animate-spin"></span>
                    </div>
                </div>

                <p class="mt-4 min-h-[3.5rem] text-center text-lg font-bold leading-snug"
                   :class="phase === 'error' ? 'text-danger-300 text-base' : 'text-white'"
                   aria-live="assertive" x-text="instruction(msgs, errs)"></p>

                <div class="mt-auto pt-3 flex gap-2">
                    <button type="button" @click="close()" class="flex-1 min-h-[48px] rounded-xl bg-white/10 text-white text-sm font-semibold hover:bg-white/15">{{ __('identity.scan_cancel') }}</button>
                    <button type="button" x-show="phase === 'error'" @click="start()" class="flex-1 min-h-[48px] rounded-xl bg-brand-600 text-white text-sm font-semibold hover:bg-brand-700">{{ __('identity.scan_try_again') }}</button>
                </div>
            </div>

            {{-- 3. Review --}}
            <div x-show="phase === 'review'" class="flex-1 flex flex-col w-full max-w-md mx-auto p-4">
                <h2 class="text-center text-lg font-bold text-white py-2">{{ __('identity.scan_review_title') }}</h2>
                <div class="relative w-full aspect-[3/4] max-h-[62vh] mx-auto rounded-2xl overflow-hidden bg-black">
                    <img :src="reviewUrl" alt="" class="absolute inset-0 w-full h-full object-cover -scale-x-100">
                </div>
                <p class="mt-3 text-center text-sm text-white/70">{{ __('identity.scan_review_hint') }}</p>
                <div class="mt-auto pt-3 flex gap-2">
                    <button type="button" @click="retake()" :disabled="uploading" class="flex-1 min-h-[48px] rounded-xl bg-white/10 text-white text-sm font-semibold hover:bg-white/15 disabled:opacity-40">{{ __('identity.scan_retake') }}</button>
                    <button type="button" @click="usePhoto()" :disabled="uploading" class="flex-1 min-h-[48px] rounded-xl bg-success-600 text-white text-sm font-bold hover:bg-success-700 disabled:opacity-60">
                        <span x-text="uploading ? @js(__('identity.scan_uploading')) : @js(__('identity.scan_use_photo'))"></span>
                    </button>
                </div>
            </div>

            {{-- 4. Success --}}
            <div x-show="phase === 'success'" class="flex-1 flex flex-col items-center justify-center gap-4 p-6 text-center">
                <span class="w-24 h-24 rounded-full bg-success-500 text-white text-5xl flex items-center justify-center shadow-lg" aria-hidden="true">✓</span>
                <p class="text-xl font-bold text-white" role="status">{{ __('identity.scan_success') }}</p>
            </div>
        </div>
    </template>
</div>
