{{-- "My account" for admins (Admin → Settings) and riders (rider dashboard). AccountDetailsForm. --}}
<x-ui.card padding="none" class="overflow-hidden" data-account-details>
    <div class="flex items-center gap-3 px-5 py-4 bg-stone-50 border-b border-stone-100">
        <span class="w-9 h-9 bg-brand-100 rounded-xl flex items-center justify-center shrink-0" aria-hidden="true">
            <svg class="w-4.5 h-4.5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
        </span>
        <div class="min-w-0">
            <h2 class="text-sm font-bold text-stone-800">{{ __('profile.title', [], $loc) }}</h2>
            <p class="text-xs text-stone-500">{{ __('profile.subtitle', [], $loc) }}</p>
        </div>
    </div>

    <form wire:submit="save" class="p-5 space-y-5">
        {{-- Photo --}}
        <div class="flex items-center gap-4">
            <div class="relative shrink-0" wire:loading.class="opacity-50" wire:target="photo">
                @if($photo && ! $errors->has('photo'))
                    <img src="{{ $photo->temporaryUrl() }}" alt="" class="w-20 h-20 rounded-full object-cover ring-2 ring-brand-400 shadow-sm">
                @elseif($currentAvatar)
                    <img src="{{ storage_url($currentAvatar) }}" alt="" class="w-20 h-20 rounded-full object-cover ring-2 ring-brand-200 shadow-sm">
                @else
                    <span class="w-20 h-20 rounded-full bg-brand-100 text-brand-700 text-2xl font-bold flex items-center justify-center ring-2 ring-brand-200">{{ mb_strtoupper(mb_substr($name ?: '?', 0, 1)) }}</span>
                @endif
                <span wire:loading wire:target="photo" class="absolute inset-0 flex items-center justify-center">
                    <span class="w-6 h-6 rounded-full border-2 border-brand-500 border-t-transparent animate-spin"></span>
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <label class="inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl border border-stone-300 text-sm font-semibold text-stone-700 hover:border-brand-400 hover:bg-brand-50 cursor-pointer transition-colors duration-150">
                    📷 {{ $currentAvatar || $photo ? __('profile.change_photo', [], $loc) : __('profile.upload_photo', [], $loc) }}
                    <input type="file" wire:model="photo" accept="image/*" class="sr-only">
                </label>
                @if($currentAvatar && ! $photo)
                    <x-ui.button variant="ghost" size="sm" wire:click="removePhoto" wire:confirm="{{ __('profile.remove_photo_confirm', [], $loc) }}">{{ __('profile.remove_photo', [], $loc) }}</x-ui.button>
                @endif
                <p class="w-full text-xs text-stone-400">{{ __('profile.photo_hint', [], $loc) }}</p>
                @error('photo')<p class="w-full text-xs font-medium text-danger-600" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>

        <x-ui.input wire:model="name" :label="__('profile.name', [], $loc)" autocomplete="name" :error="$errors->first('name')" required />
        <div class="grid sm:grid-cols-2 gap-4">
            <x-ui.input wire:model="email" type="email" :label="__('profile.email', [], $loc)" :hint="$isRider ? __('profile.email_hint_rider', [], $loc) : __('profile.email_hint_admin', [], $loc)" :error="$errors->first('email')" required />
            <x-ui.input wire:model="phone" type="tel" :label="__('profile.phone', [], $loc)" placeholder="09XX XXX XXXX" :hint="__('profile.phone_hint', [], $loc)" :error="$errors->first('phone')" required />
        </div>

        @if($isRider)
            <x-ui.input as="select" wire:model="vehicleType" :label="__('profile.vehicle', [], $loc)" :error="$errors->first('vehicleType')">
                <option value="">{{ __('profile.vehicle_choose', [], $loc) }}</option>
                @foreach(\App\Models\User::VEHICLE_TYPES as $type)
                    <option value="{{ $type }}">{{ __('profile.vehicle_' . $type, [], $loc) }}</option>
                @endforeach
            </x-ui.input>
        @endif

        {{-- Passwords change only through "Forgot password" on the log-in page (a code by email/SMS). --}}
        <p class="flex items-start gap-2 rounded-xl bg-stone-50 px-3 py-2.5 text-xs text-stone-500">
            <span aria-hidden="true">🔒</span> {{ __('profile.password_note', [], $loc) }}
        </p>

        <x-ui.button type="submit" target="save" block>{{ __('profile.save', [], $loc) }}</x-ui.button>
    </form>
</x-ui.card>
