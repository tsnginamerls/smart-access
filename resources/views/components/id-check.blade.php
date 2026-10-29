{{-- ID details check (GCash/bank-style e-KYC): reads the uploaded front of
     the ID in the browser and checks the typed ID number and name against
     it (resources/js/id-check.js + id-match.js). The ID number field itself
     turns red on a mismatch, and the form won't submit until it's fixed.
     Place it in the same <form> as the id_document, id_number and name inputs.
     Posts id_ocr_status / id_name_status (+ id_ocr_override). --}}
@once
    {{-- The OCR and face models come from jsDelivr: open the connection early. --}}
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
@endonce
<div x-data="idCheck()" {{ $attributes->class('rounded-xl border p-3 text-xs leading-relaxed transition-colors') }}
     :class="{
        'border-stone-200 bg-stone-50 text-stone-600': phase !== 'done' || number.status === 'too_short',
        'border-success-200 bg-success-50 text-success-800': phase === 'done' && number.status === 'match' && name.status !== 'mismatch',
        'border-danger-300 bg-danger-50 text-danger-800': phase === 'done' && (number.status === 'mismatch' || number.status === 'unreadable' || name.status === 'mismatch'),
     }"
     aria-live="polite">
    <input type="hidden" name="id_ocr_status" :value="numberStatus">
    <input type="hidden" name="id_name_status" :value="nameStatus">

    <p class="font-semibold flex items-center gap-1.5">
        <span x-show="phase === 'reading'" x-cloak class="inline-block w-3.5 h-3.5 border-2 border-current border-t-transparent rounded-full animate-spin" aria-hidden="true"></span>
        🪪 {{ __('identity.idc_title') }}
    </p>

    <p x-show="phase === 'idle'">{{ __('identity.idc_idle') }}</p>
    <p x-show="phase === 'reading'" x-cloak>{{ __('identity.idc_reading') }}</p>
    <p x-show="phase === 'failed'" x-cloak>{{ __('identity.idc_failed') }}</p>

    <template x-if="phase === 'done'">
        <ul class="mt-1 space-y-1">
            {{-- ID number --}}
            <li x-show="number.status === 'too_short'">{{ __('identity.idc_type_number') }}</li>
            <li x-show="number.status === 'match'" class="font-semibold">✅ {{ __('identity.idc_number_match') }}</li>
            <li x-show="number.status === 'mismatch'" class="font-semibold">❌ {{ __('identity.idc_number_mismatch') }}</li>
            <li x-show="number.status === 'unreadable'" class="font-semibold">⚠️ {{ __('identity.idc_unreadable') }}</li>
            <li x-show="number.status === 'mismatch' && number.candidates.length"
                x-text="@js(__('identity.idc_number_seen', ['numbers' => '__N__'])).replace('__N__', number.candidates.join(' / '))"></li>

            {{-- Name --}}
            <li x-show="name.status === 'match'">✅ {{ __('identity.idc_name_match') }}</li>
            <li x-show="name.status === 'mismatch'" class="font-semibold text-danger-800"
                x-text="'❌ ' + @js(__('identity.idc_name_mismatch', ['missing' => '__M__'])).replace('__M__', name.missing.join(', '))"></li>
            <li x-show="name.status === 'unreadable'">{{ __('identity.idc_name_unreadable') }}</li>
        </ul>
    </template>

    <label x-show="phase === 'done' && number.status === 'unreadable'" x-cloak class="flex items-start gap-2 mt-2 cursor-pointer">
        <input type="checkbox" name="id_ocr_override" value="1" x-model="override" class="mt-0.5 w-4 h-4 rounded border-stone-300 text-brand-600 shrink-0">
        <span>{{ __('identity.idc_override') }}</span>
    </label>

    <p x-show="blocked && phase === 'reading'" x-cloak class="mt-1.5 font-semibold text-danger-700" role="alert">{{ __('identity.idc_wait') }}</p>
    @error('id_ocr_status') <p class="mt-1.5 font-semibold text-danger-700" role="alert">{{ $message }}</p> @enderror
</div>
