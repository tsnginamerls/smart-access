{{-- The buyer's home address (BuyerAddressForm) — checkout's delivery address starts from it. --}}
<x-ui.card padding="none" class="overflow-hidden" data-buyer-address>
    <div class="flex items-center gap-3 px-5 py-4 bg-stone-50 border-b border-stone-100">
        <span class="w-9 h-9 bg-brand-100 rounded-xl flex items-center justify-center shrink-0 text-base" aria-hidden="true">📍</span>
        <div class="min-w-0">
            <h3 class="text-sm font-bold text-stone-800">{{ __('profile.address_title') }}</h3>
            <p class="text-xs text-stone-500">{{ __('profile.address_subtitle') }}</p>
        </div>
    </div>

    <form wire:submit="save" class="p-5 space-y-4">
        {{-- Province → Municipality → Barangay (barangays follow the town; config/locations.php) --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <x-ui.input :label="__('location.province')" :value="config('locations.province')" disabled />
            <x-ui.input as="select" :label="__('location.municipality')" wire:model.live="municipality" :error="$errors->first('municipality')">
                <option value="">{{ __('location.select_municipality') }}</option>
                @foreach(\App\Models\Seller::MUNICIPALITIES as $m)
                    <option value="{{ $m }}">{{ $m }}</option>
                @endforeach
            </x-ui.input>
            <x-ui.input as="select" :label="__('location.barangay')" wire:model="barangay" :disabled="$municipality === ''" :error="$errors->first('barangay')">
                <option value="">{{ $municipality === '' ? __('location.select_municipality_first') : __('location.select_barangay') }}</option>
                @foreach(\App\Support\Locations::barangays($municipality) as $b)
                    <option value="{{ $b }}">{{ $b }}</option>
                @endforeach
            </x-ui.input>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <x-ui.input :label="__('delivery.purok_label') . ' (' . __('delivery.optional') . ')'" wire:model="purok" :placeholder="__('delivery.purok_placeholder')" autocomplete="address-line2" :error="$errors->first('purok')" />
            <x-ui.input :label="__('delivery.street_label') . ' (' . __('delivery.optional') . ')'" wire:model="street" :placeholder="__('delivery.street_placeholder')" autocomplete="address-line1" :error="$errors->first('street')" />
        </div>
        <x-ui.input :label="__('delivery.landmark_label') . ' (' . __('delivery.optional') . ')'" wire:model="landmark" :placeholder="__('delivery.landmark_placeholder')" :error="$errors->first('landmark')" />

        <div>
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium text-stone-600">{{ __('location.pin_title') }} <span class="text-stone-400 font-normal">{{ __('location.pin_optional') }}</span></p>
                @if($lat !== null)
                    <button type="button" wire:click="clearPin" class="sm-hit text-xs font-semibold text-danger-600 hover:underline">{{ __('profile.pin_clear') }}</button>
                @endif
            </div>
            <x-pin-map class="mt-1.5" wire-lat="lat" wire-lng="lng" :lat="$lat" :lng="$lng" :town="$municipality" wire:key="profile-pin-map-{{ $lat === null ? 'empty' : 'set' }}" />
            @if($errors->has('lat') || $errors->has('lng'))
                <p class="text-xs font-medium text-danger-600 mt-1" role="alert">{{ $errors->first('lat') ?: $errors->first('lng') }}</p>
            @endif
        </div>

        <x-ui.button type="submit" target="save" block>{{ __('profile.address_save') }}</x-ui.button>
    </form>
</x-ui.card>
