{{-- Registration face check (identity verification): compares the face on the
     ID (front) with the selfie in the browser (resources/js/face-match.js →
     window.faceCheck) and sends the result in hidden fields. Place it inside
     the same <form> as the `id_document` and `selfie` inputs. The admin
     re-runs the check on the stored files before approving. --}}
<div x-data="faceCheck()" {{ $attributes->class('rounded-xl border p-3 text-xs leading-relaxed transition-colors') }}
     :class="{
        'border-stone-200 bg-stone-50 text-stone-600': state === 'idle' || state === 'checking' || state === 'unavailable',
        'border-success-200 bg-success-50 text-success-800': state === 'match',
        'border-danger-300 bg-danger-50 text-danger-800': state === 'mismatch' || state === 'no_face_selfie',
        'border-warning-300 bg-warning-50 text-warning-800': state === 'no_face_id',
     }"
     aria-live="polite">
    <input type="hidden" name="face_match_status" :value="status">
    <input type="hidden" name="face_match_score" :value="score ?? ''">
    <input type="hidden" name="face_descriptor" :value="descriptor">

    <p class="font-semibold flex items-center gap-1.5">
        <span x-show="state === 'checking'" x-cloak class="inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin" aria-hidden="true"></span>
        <span x-show="state === 'match'" x-cloak aria-hidden="true">✅</span>
        <span x-show="state === 'mismatch' || state === 'no_face_selfie'" x-cloak aria-hidden="true">⚠️</span>
        {{ __('identity.face_title') }}
        <span x-show="state === 'match' && score !== null" x-cloak class="font-normal" x-text="'· ' + @js(__('identity.face_match_score', ['score' => '__S__'])).replace('__S__', score)"></span>
    </p>
    <p x-show="state === 'idle'">{{ __('identity.face_idle') }}</p>
    <p x-show="state === 'checking'" x-cloak>{{ __('identity.face_checking') }}</p>
    <p x-show="state === 'match'" x-cloak>{{ __('identity.face_match') }}</p>
    <p x-show="state === 'mismatch'" x-cloak>{{ __('identity.face_mismatch') }}</p>
    <p x-show="state === 'no_face_selfie'" x-cloak>{{ __('identity.face_no_face_selfie') }}</p>
    <p x-show="state === 'no_face_id'" x-cloak>{{ __('identity.face_no_face_id') }}</p>
    <p x-show="state === 'unavailable'" x-cloak>{{ __('identity.face_unavailable') }}</p>

    <label x-show="state === 'mismatch'" x-cloak class="flex items-start gap-2 mt-2 cursor-pointer">
        <input type="checkbox" name="face_override" value="1" x-model="override" class="mt-0.5 w-4 h-4 rounded border-stone-300 text-brand-600 shrink-0">
        <span>{{ __('identity.face_override') }}</span>
    </label>
    @error('face_override') <p class="mt-1 font-semibold text-danger-700" role="alert">{{ $message }}</p> @enderror

    <p class="mt-1.5 text-[11px] opacity-80">{{ __('identity.face_privacy') }}</p>
</div>
