{{-- Live face scan (identity verification), like a bank or e-wallet app's
     face check: intro with tips + Data Privacy consent → full-screen camera
     in a circle with a lit tick ring and the tracked face points → quality
     hints → 2 random steps (blink / turn left / turn right / smile), each
     with an animated instruction icon → the selfie is taken → Retake or Use
     this photo (resources/js/face-scan.js + liveness.js).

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
    $ticks = 60;
    // Tip icons (24×24 outline paths).
    $tips = [
        ['M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z', __('identity.scan_tip_light')],
        ['M3 3l18 18M10.6 10.6a2 2 0 102.8 2.8M9.9 4.24A9.1 9.1 0 0112 4c4.48 0 8.27 2.94 9.54 7a9.97 9.97 0 01-1.56 3.03M6.23 6.23A9.97 9.97 0 002.46 11c1.27 4.06 5.06 7 9.54 7 1.8 0 3.5-.48 4.96-1.31', __('identity.scan_tip_cover')],
        ['M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z', __('identity.scan_tip_face')],
    ];
@endphp

@once
    {{-- The face models come from jsDelivr: open the connection early. --}}
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <style>
        @keyframes sm-scan-sweep { 0% { transform: translateY(-110%); } 100% { transform: translateY(110%); } }
        @keyframes sm-nudge-left { 0%, 100% { transform: translateX(0); } 50% { transform: translateX(-6px); } }
        @keyframes sm-nudge-right { 0%, 100% { transform: translateX(0); } 50% { transform: translateX(6px); } }
        @keyframes sm-blink { 0%, 70%, 100% { transform: scaleY(1); } 80%, 90% { transform: scaleY(0.1); } }
        @keyframes sm-pulse-ring { 0% { transform: scale(0.92); opacity: 0.7; } 100% { transform: scale(1.12); opacity: 0; } }
        @keyframes sm-draw { to { stroke-dashoffset: 0; } }
        @keyframes sm-pop { 0% { transform: scale(0.6); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
        .sm-scan-sweep { animation: sm-scan-sweep 2.4s ease-in-out infinite alternate; }
        .sm-nudge-left { animation: sm-nudge-left 1.1s ease-in-out infinite; }
        .sm-nudge-right { animation: sm-nudge-right 1.1s ease-in-out infinite; }
        .sm-blink { animation: sm-blink 2s ease-in-out infinite; transform-origin: center; transform-box: fill-box; }
        .sm-pulse-ring { animation: sm-pulse-ring 1.6s ease-out infinite; }
        .sm-draw { stroke-dasharray: 40; stroke-dashoffset: 40; animation: sm-draw 0.45s ease-out 0.1s forwards; }
        .sm-pop { animation: sm-pop 0.2s ease-out both; }
        @media (prefers-reduced-motion: reduce) {
            .sm-scan-sweep, .sm-nudge-left, .sm-nudge-right, .sm-blink, .sm-pulse-ring { animation: none; }
            .sm-draw { animation: none; stroke-dashoffset: 0; }
        }
    </style>
@endonce

<div x-data="Object.assign(faceScan({ required: @js((bool) $required), wire: @js($wire) }), { msgs: @js($messages), errs: @js($errorTexts), labels: @js($stepLabels) })"
     {{ $attributes->class('rounded-2xl border p-3.5') }}
     :class="status === 'passed' ? 'border-success-200 bg-success-50' : 'border-brand-200 bg-gradient-to-br from-brand-50 to-white'">
    @unless($wire)
        <input type="hidden" name="liveness_status" :value="status">
        <input type="hidden" name="liveness_result" x-ref="result">
        <input type="hidden" name="face_scan_consent" :value="status === 'passed' && consent ? '1' : ''">
        <input type="file" name="liveness_frames[]" multiple accept="image/jpeg" class="hidden" x-ref="frames" tabindex="-1" aria-hidden="true">
    @endunless

    {{-- Card on the form --}}
    <div class="flex items-center gap-3">
        <div class="relative w-14 h-14 shrink-0">
            <template x-if="preview">
                <img :src="preview" alt="" class="w-14 h-14 rounded-full object-cover -scale-x-100 ring-2 ring-success-500 ring-offset-2">
            </template>
            <template x-if="!preview">
                <span class="w-14 h-14 rounded-full bg-brand-600 text-white flex items-center justify-center shadow-md shadow-brand-200" aria-hidden="true">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M7 21H5a2 2 0 01-2-2v-2m14 4h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/></svg>
                </span>
            </template>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-bold text-stone-800">{{ __('identity.scan_title') }}</p>
            <p x-show="status !== 'passed'" class="text-xs text-stone-500 mt-0.5 leading-relaxed">{{ __('identity.scan_card_hint') }}</p>
            <p x-show="status === 'passed'" x-cloak class="text-xs font-semibold text-success-700 mt-0.5">✓ {{ __('identity.scan_passed') }}</p>
        </div>
    </div>
    <p x-show="status !== 'passed'" class="text-xs text-stone-600 mt-2.5 leading-relaxed">{{ __('identity.scan_intro') }}</p>
    <button type="button" @click="begin()"
            class="mt-3 w-full min-h-[44px] rounded-xl text-sm font-semibold transition duration-150 active:scale-[0.98]"
            :class="status === 'passed' ? 'bg-white border border-stone-200 text-stone-700 hover:bg-stone-50' : 'bg-brand-600 text-white hover:bg-brand-700 shadow-sm shadow-brand-200'">
        <span x-text="status === 'passed' ? @js(__('identity.scan_again')) : @js(__('identity.scan_button'))"></span>
    </button>
    <p x-show="missing && status !== 'passed'" x-cloak class="mt-2 text-xs font-semibold text-danger-700" role="alert">{{ __('identity.scan_required') }}</p>
    @foreach(['liveness_status', 'liveness_frames', 'liveness_frames.*', 'liveness_result', 'face_scan_consent'] as $field)
        @error($field) <p x-show="status !== 'passed'" class="mt-2 text-xs font-semibold text-danger-700" role="alert">{{ $message }}</p> @enderror
    @endforeach

    <template x-teleport="body">
        <div x-show="open" x-cloak @keydown.escape.window="open && close()"
             class="fixed inset-0 z-[400] flex flex-col overflow-y-auto text-white pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)]"
             style="background: radial-gradient(120% 70% at 50% 0%, rgba(234, 88, 12, 0.22) 0%, rgba(12, 10, 9, 0) 60%), #0c0a09;"
             role="dialog" aria-modal="true" aria-label="{{ __('identity.scan_header') }}">

            {{-- Top bar --}}
            <div x-show="phase !== 'success'" class="flex items-center gap-2 px-3 pt-2 w-full max-w-md mx-auto">
                <button type="button" @click="close()" class="min-h-[44px] min-w-[44px] rounded-full flex items-center justify-center text-white/80 hover:bg-white/10 transition duration-150" aria-label="{{ __('identity.scan_cancel') }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <p class="flex-1 text-center text-sm font-semibold text-white/90">{{ __('identity.scan_header') }}</p>
                <span class="min-w-[44px] text-right text-[11px] font-semibold text-white/60"
                      x-show="['scanning', 'starting'].includes(phase)"
                      x-text="@js(__('identity.scan_step_of', ['n' => '__N__', 'total' => '__T__'])).replace('__N__', stepNumber()).replace('__T__', steps.length + 2)"></span>
                <span x-show="!['scanning', 'starting'].includes(phase)" class="min-w-[44px]"></span>
            </div>

            {{-- 1. Intro: tips + Data Privacy consent --}}
            <div x-show="phase === 'intro'" class="flex-1 flex flex-col w-full max-w-md mx-auto px-4 pb-4">
                <div class="text-center pt-2">
                    {{-- Illustration: the circle and tick ring the scan uses --}}
                    <div class="relative mx-auto w-36 h-36" aria-hidden="true">
                        <span class="absolute inset-3 rounded-full border-2 border-brand-400/50 sm-pulse-ring"></span>
                        <svg class="absolute inset-0 w-full h-full" viewBox="0 0 144 144">
                            @for($i = 0; $i < 48; $i++)
                                <line x1="72" y1="4" x2="72" y2="13" stroke-width="2.5" stroke-linecap="round"
                                      stroke="{{ $i < 30 ? '#34d399' : 'rgba(255,255,255,0.2)' }}" transform="rotate({{ $i * 7.5 }} 72 72)"/>
                            @endfor
                        </svg>
                        <span class="absolute inset-6 rounded-full bg-white/5 border border-white/10 flex items-center justify-center">
                            <svg class="w-14 h-14 text-white/85" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M7 21H5a2 2 0 01-2-2v-2m14 4h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/></svg>
                        </span>
                    </div>
                    <h2 class="mt-4 text-2xl font-extrabold tracking-tight">{{ __('identity.scan_verify_title') }}</h2>
                    <p class="mt-1.5 text-sm text-white/65 leading-relaxed">{{ __('identity.scan_verify_sub') }}</p>
                </div>

                <ul class="mt-5 space-y-2">
                    @foreach($tips as [$path, $tip])
                        <li class="flex items-center gap-3 rounded-2xl bg-white/[0.06] border border-white/10 px-3 py-2.5 text-sm text-white/90">
                            <span class="w-9 h-9 rounded-full bg-brand-500/20 text-brand-300 flex items-center justify-center shrink-0" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                            </span>
                            {{ $tip }}
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 rounded-2xl bg-white text-stone-700 p-4">
                    <p class="flex items-center gap-2 text-sm font-bold text-stone-800">
                        <svg class="w-4 h-4 text-success-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        {{ __('identity.scan_privacy_title') }}
                    </p>
                    <p class="mt-1.5 text-xs leading-relaxed text-stone-600">{{ __('identity.scan_privacy_summary') }}</p>
                    <details class="mt-1.5 group">
                        <summary class="min-h-[44px] flex items-center text-xs font-semibold text-brand-700 cursor-pointer select-none list-none">
                            <span>{{ __('identity.scan_privacy_more') }}</span>
                            <svg class="w-4 h-4 ml-1 transition-transform duration-150 group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </summary>
                        <div class="space-y-1.5 text-xs leading-relaxed text-stone-600 pb-1">
                            <p>{{ __('identity.scan_privacy_what') }}</p>
                            <p>{{ __('identity.scan_privacy_why') }}</p>
                            <p>{{ __('identity.scan_privacy_who') }}</p>
                            <p>{{ __('identity.scan_privacy_keep') }}</p>
                            <p>{{ __('identity.scan_privacy_where') }}</p>
                            <p class="text-stone-500">{{ __('identity.scan_privacy_rights') }}</p>
                        </div>
                    </details>
                    <label class="flex items-start gap-2.5 pt-3 mt-1 border-t border-stone-100 cursor-pointer min-h-[44px]">
                        <input type="checkbox" x-model="consent" class="mt-0.5 w-5 h-5 rounded border-stone-300 text-brand-600 focus:ring-brand-500 shrink-0">
                        <span class="text-sm font-semibold text-stone-800">{{ __('identity.scan_consent') }}</span>
                    </label>
                </div>

                <div class="mt-auto pt-4">
                    <button type="button" @click="start()" :disabled="!consent"
                            class="w-full min-h-[52px] rounded-2xl bg-gradient-to-r from-brand-500 to-brand-600 text-white text-base font-bold shadow-lg shadow-brand-900/40 hover:from-brand-600 hover:to-brand-700 transition duration-150 disabled:opacity-40 disabled:cursor-not-allowed disabled:shadow-none">{{ __('identity.scan_start') }}</button>
                    <p class="mt-2.5 flex items-center justify-center gap-1.5 text-[11px] text-white/55 text-center">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        {{ __('identity.scan_on_device') }}
                    </p>
                </div>
            </div>

            {{-- 2. Camera: circle + tick ring + tracked points + instruction --}}
            <div x-show="['starting', 'scanning', 'error'].includes(phase)" class="flex-1 flex flex-col w-full max-w-md mx-auto px-4 pb-4">
                {{-- The steps asked this time --}}
                <ol class="flex items-center justify-center gap-1.5 pt-1 pb-4" aria-hidden="true">
                    <template x-for="(s, i) in [...steps, 'photo']" :key="s + i">
                        <li class="flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold transition-colors duration-150"
                            :class="passedSteps.includes(s) || (s === 'photo' && step === 'done') ? 'bg-success-500/20 text-success-300'
                                : (step === s || (s === 'photo' && step === 'center') ? 'bg-white text-stone-900' : 'bg-white/10 text-white/55')">
                            <span x-show="passedSteps.includes(s)">✓</span>
                            <span x-text="labels[s]"></span>
                        </li>
                    </template>
                </ol>

                <div class="relative mx-auto w-[min(78vw,340px)] aspect-square">
                    {{-- Tick ring: lights up as the scan progresses --}}
                    <svg class="absolute inset-0 w-full h-full" viewBox="0 0 200 200" aria-hidden="true">
                        @for($i = 0; $i < $ticks; $i++)
                            <line x1="100" y1="3" x2="100" y2="12" stroke-width="2.6" stroke-linecap="round"
                                  transform="rotate({{ $i * (360 / $ticks) }} 100 100)"
                                  :stroke="{{ $i }} < litTicks({{ $ticks }}) ? (phase === 'error' ? '#f87171' : '#34d399') : 'rgba(255,255,255,0.18)'"
                                  style="transition: stroke 150ms ease-out"/>
                        @endfor
                    </svg>
                    <div class="absolute inset-[9%] rounded-full overflow-hidden bg-black ring-1 ring-white/10">
                        <video id="face-scan-video" playsinline muted autoplay class="absolute inset-0 w-full h-full object-cover -scale-x-100"></video>
                        <canvas id="face-scan-mesh" class="absolute inset-0 w-full h-full object-cover -scale-x-100 pointer-events-none" aria-hidden="true"></canvas>
                        {{-- Scan sweep while looking for the face --}}
                        <div x-show="phase === 'scanning' && step === 'position'" class="absolute inset-0 pointer-events-none overflow-hidden" aria-hidden="true">
                            <div class="sm-scan-sweep absolute inset-x-0 h-1/3" style="background: linear-gradient(180deg, rgba(52, 211, 153, 0) 0%, rgba(52, 211, 153, 0.28) 85%, rgba(52, 211, 153, 0.7) 100%);"></div>
                        </div>
                        {{-- ✓ when a step passes --}}
                        <div x-show="tick" class="absolute inset-0 flex items-center justify-center bg-success-500/25 pointer-events-none">
                            <span class="sm-pop w-20 h-20 rounded-full bg-success-500 text-white flex items-center justify-center shadow-xl">
                                <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path class="sm-draw" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                        </div>
                        <div x-show="phase === 'starting'" class="absolute inset-0 flex items-center justify-center">
                            <span class="w-10 h-10 border-4 border-white/25 border-t-white rounded-full animate-spin"></span>
                        </div>
                    </div>
                </div>

                {{-- Instruction: animated icon + text; quality hint as its own pill --}}
                <div class="mt-5 flex flex-col items-center text-center" aria-live="assertive">
                    <span class="w-14 h-14 rounded-full flex items-center justify-center transition-colors duration-150"
                          :class="phase === 'error' ? 'bg-danger-500/20 text-danger-300' : (tick ? 'bg-success-500/20 text-success-300' : 'bg-white/10 text-white')" aria-hidden="true">
                        <svg x-show="icon() === 'face'" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M7 21H5a2 2 0 01-2-2v-2m14 4h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/></svg>
                        <svg x-show="icon() === 'blink'" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><g class="sm-blink"><path stroke-linecap="round" stroke-linejoin="round" d="M2.46 12C3.73 7.94 7.52 5 12 5s8.27 2.94 9.54 7c-1.27 4.06-5.06 7-9.54 7S3.73 16.06 2.46 12z"/><circle cx="12" cy="12" r="3"/></g></svg>
                        <svg x-show="icon() === 'left'" class="w-8 h-8 sm-nudge-left" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        <svg x-show="icon() === 'right'" class="w-8 h-8 sm-nudge-right" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        <svg x-show="icon() === 'smile'" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9 10h.01M15 10h.01"/><path class="sm-draw" stroke-linecap="round" d="M8 14.5c1 1.5 2.4 2.2 4 2.2s3-.7 4-2.2"/></svg>
                        <svg x-show="icon() === 'photo'" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.66-.9l.82-1.2A2 2 0 0110.07 4h3.86a2 2 0 011.66.9l.82 1.2a2 2 0 001.66.9H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/></svg>
                        <svg x-show="icon() === 'ok'" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <svg x-show="icon() === 'error'" class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <p class="mt-3 min-h-[3.5rem] max-w-xs font-bold leading-snug"
                       :class="phase === 'error' ? 'text-base text-danger-200' : 'text-xl text-white'"
                       x-text="instruction(msgs, errs)"></p>
                    <p class="min-h-[2rem]">
                        <span x-show="phase === 'scanning' && hint && !tick" x-cloak
                              class="inline-flex items-center gap-1.5 rounded-full bg-warning-400/15 border border-warning-400/30 px-3 py-1 text-xs font-semibold text-warning-200"
                              role="status" x-text="msgs[hint]"></span>
                    </p>
                </div>

                <div class="mt-auto pt-3 flex gap-2">
                    <button type="button" @click="close()" class="flex-1 min-h-[48px] rounded-2xl bg-white/10 text-white text-sm font-semibold hover:bg-white/15 transition duration-150">{{ __('identity.scan_cancel') }}</button>
                    <button type="button" x-show="phase === 'error'" @click="start()" class="flex-1 min-h-[48px] rounded-2xl bg-gradient-to-r from-brand-500 to-brand-600 text-white text-sm font-bold hover:from-brand-600 hover:to-brand-700 transition duration-150">{{ __('identity.scan_try_again') }}</button>
                </div>
            </div>

            {{-- 3. Review --}}
            <div x-show="phase === 'review'" class="flex-1 flex flex-col w-full max-w-md mx-auto px-4 pb-4">
                <h2 class="text-center text-xl font-extrabold pt-3">{{ __('identity.scan_review_title') }}</h2>
                <p class="mt-1 text-center text-sm text-white/65">{{ __('identity.scan_review_hint') }}</p>
                <div class="relative mx-auto mt-6 w-[min(72vw,300px)] aspect-square">
                    <span class="absolute inset-0 rounded-full ring-4 ring-success-400/80"></span>
                    <img :src="reviewUrl" alt="" class="absolute inset-[5%] w-[90%] h-[90%] rounded-full object-cover -scale-x-100">
                    <span class="absolute bottom-[4%] right-[8%] w-11 h-11 rounded-full bg-success-500 text-white flex items-center justify-center shadow-lg ring-4 ring-stone-950" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                </div>
                <div class="mt-auto pt-6 flex gap-2">
                    <button type="button" @click="retake()" :disabled="uploading" class="flex-1 min-h-[52px] rounded-2xl bg-white/10 text-white text-sm font-semibold hover:bg-white/15 transition duration-150 disabled:opacity-40">{{ __('identity.scan_retake') }}</button>
                    <button type="button" @click="usePhoto()" :disabled="uploading" class="flex-1 min-h-[52px] rounded-2xl bg-success-500 text-white text-sm font-bold hover:bg-success-600 transition duration-150 disabled:opacity-60">
                        <span x-text="uploading ? @js(__('identity.scan_uploading')) : @js(__('identity.scan_use_photo'))"></span>
                    </button>
                </div>
            </div>

            {{-- 4. Success --}}
            <div x-show="phase === 'success'" class="flex-1 flex flex-col items-center justify-center gap-5 p-6 text-center">
                <span class="relative w-28 h-28" aria-hidden="true">
                    <span class="absolute inset-0 rounded-full bg-success-500/30 sm-pulse-ring"></span>
                    <span class="absolute inset-0 rounded-full bg-success-500 text-white flex items-center justify-center shadow-2xl">
                        <svg class="w-14 h-14" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path class="sm-draw" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                </span>
                <p class="text-2xl font-extrabold" role="status">{{ __('identity.scan_success') }}</p>
            </div>
        </div>
    </template>
</div>
