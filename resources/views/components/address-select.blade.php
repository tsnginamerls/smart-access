@props([
    'municipality' => null,
    'barangay' => null,
    'labelClass' => 'block text-[0.75rem] font-medium text-stone-600 mb-1',
    'inputClass' => 'w-full border border-stone-200 bg-white rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-400 transition-all',
])

{{-- Province → Municipality → Barangay for plain (non-Livewire) forms:
     the barangay list follows the chosen municipality
     (config/locations.php via App\Support\Locations). Submits
     `municipality` and `barangay`; tells any <x-pin-map> on the page to
     recenter on the town (`sm-town-changed`). --}}
<div x-data="{ town: @js($municipality ?? ''), brgy: @js($barangay ?? ''), list: @js(\App\Support\Locations::all()) }"
     {{ $attributes->merge(['class' => 'grid grid-cols-1 sm:grid-cols-3 gap-3']) }}>
    <div>
        <label class="{{ $labelClass }}">{{ __('location.province') }}</label>
        <input type="text" value="{{ config('locations.province') }}" disabled
               class="{{ $inputClass }} bg-stone-100 text-stone-500">
    </div>
    <div>
        <label class="{{ $labelClass }}">{{ __('location.municipality') }} <span class="text-brand-500">*</span></label>
        <select name="municipality" required x-model="town"
                @change="brgy = ''; $dispatch('sm-town-changed', { town })"
                class="{{ $inputClass }} {{ $errors->has('municipality') ? 'border-danger-400 bg-danger-50' : '' }}">
            <option value="">{{ __('location.select_municipality') }}</option>
            @foreach(array_keys(\App\Support\Locations::all()) as $m)
                <option value="{{ $m }}" @selected($municipality === $m)>{{ $m }}</option>
            @endforeach
        </select>
        @error('municipality') <p class="text-[11px] text-danger-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="{{ $labelClass }}">{{ __('location.barangay') }} <span class="text-brand-500">*</span></label>
        <select name="barangay" required x-model="brgy" :disabled="! town"
                class="{{ $inputClass }} {{ $errors->has('barangay') ? 'border-danger-400 bg-danger-50' : '' }} disabled:opacity-60 disabled:cursor-not-allowed">
            <option value="" x-text="town ? @js(__('location.select_barangay')) : @js(__('location.select_municipality_first'))">{{ __('location.select_barangay') }}</option>
            <template x-for="b in (list[town] || [])" :key="b">
                <option :value="b" x-text="b" :selected="b === brgy"></option>
            </template>
        </select>
        @error('barangay') <p class="text-[11px] text-danger-600 mt-1">{{ $message }}</p> @enderror
    </div>
</div>
