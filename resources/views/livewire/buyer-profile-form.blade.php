<div class="space-y-5">

    @if($successMessage)
        <div class="bg-green-50 border border-green-200 text-green-700 rounded-xl p-4 text-sm flex items-center gap-3">
            <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            {{ $successMessage }}
        </div>
    @endif

    {{-- Account & Security --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">{{ __('buyer.settings_account_heading') }}</h3>
                <p class="text-xs text-stone-400">{{ __('buyer.settings_account_sub') }}</p>
            </div>
        </div>
        <div class="p-6 space-y-4">

            {{-- Avatar --}}
            <div class="flex items-center gap-4" wire:loading.class="opacity-50 pointer-events-none" wire:target="photo">
                @if($photo)
                    <img src="{{ $photo->temporaryUrl() }}" alt="Preview" class="w-16 h-16 rounded-full object-cover ring-2 ring-orange-400 shadow-md shrink-0">
                @elseif($currentAvatar)
                    <img src="{{ storage_url($currentAvatar) }}" alt="{{ $name }}" class="w-16 h-16 rounded-full object-cover ring-2 ring-orange-500 shadow-md shrink-0">
                @else
                    <div class="w-16 h-16 rounded-full bg-stone-200 ring-2 ring-stone-300 flex items-center justify-center shadow-inner shrink-0">
                        <svg class="w-9 h-9 text-stone-400" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                        </svg>
                    </div>
                @endif
                <div class="flex-1 space-y-1.5">
                    <label for="buyer-photo-input"
                           class="inline-flex items-center gap-2 border border-stone-300 hover:border-orange-400 hover:bg-orange-50 rounded-xl px-3.5 py-2 cursor-pointer transition-all text-xs font-semibold text-stone-600 hover:text-orange-700">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        {{ $currentAvatar || $photo ? __('buyer.settings_change_photo') : __('buyer.settings_upload_photo') }}
                        <input wire:model="photo" id="buyer-photo-input" type="file" accept="image/*" class="sr-only">
                    </label>
                    @if($currentAvatar && !$photo)
                        <button type="button" wire:click="removePhoto"
                                class="block text-xs text-red-500 hover:text-red-600 font-medium">
                            {{ __('buyer.settings_remove_photo') }}
                        </button>
                    @endif
                    @error('photo')<p class="text-red-500 text-xs">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('buyer.settings_full_name_label') }} <span class="text-orange-500">*</span></label>
                <input wire:model="name" type="text"
                       class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('buyer.settings_email_label') }}</label>
                    <input wire:model="email" type="email"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('email')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('buyer.settings_phone_label') }}</label>
                    <input wire:model="phone" type="text"
                           class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                    @error('phone')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>

            {{-- Password Change --}}
            <div class="pt-2 border-t border-stone-100">
                <p class="text-sm font-medium text-stone-700 mb-3">
                    {{ __('buyer.settings_change_password_label') }}
                    <span class="text-xs font-normal text-stone-400">{{ __('buyer.settings_change_password_hint') }}</span>
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-stone-500 mb-1.5">{{ __('buyer.settings_new_password_label') }}</label>
                        <input wire:model="new_password" type="password"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @error('new_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-stone-500 mb-1.5">{{ __('buyer.settings_confirm_password_label') }}</label>
                        <input wire:model="confirm_password" type="password"
                               class="w-full border border-stone-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent">
                        @error('confirm_password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <p class="text-[11px] text-stone-400">{{ __('auth.password_requirements_hint') }}</p>
            </div>

            <button wire:click="save"
                    wire:loading.attr="disabled"
                    wire:loading.class="opacity-60 cursor-not-allowed"
                    class="w-full bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm flex items-center justify-center gap-2">
                <span wire:loading.remove wire:target="save">{{ __('buyer.settings_save_button') }}</span>
                <span wire:loading wire:target="save" class="flex items-center gap-2">
                    <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    {{ __('buyer.settings_saving') }}
                </span>
            </button>
        </div>
    </div>

    {{-- ID Verification status --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">{{ __('buyer.settings_id_heading') }}</h3>
                <p class="text-xs text-stone-400">{{ __('buyer.settings_id_sub') }}</p>
            </div>
        </div>
        <div class="p-6">
            @php $status = auth()->user()->id_verification_status; @endphp
            @if($status === 'verified')
                <span class="inline-flex items-center gap-1.5 bg-green-50 text-green-700 border border-green-200 text-sm font-medium px-3 py-1.5 rounded-full">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    {{ __('buyer.settings_id_verified') }}
                </span>
            @elseif($status === 'rejected')
                <span class="inline-flex items-center gap-1.5 bg-red-50 text-red-700 border border-red-200 text-sm font-medium px-3 py-1.5 rounded-full">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                    {{ __('buyer.settings_id_rejected') }}
                </span>
                @if(auth()->user()->id_rejection_reason)
                    <p class="text-sm text-stone-600 mt-2.5">{{ auth()->user()->id_rejection_reason }}</p>
                @endif
            @else
                <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 border border-amber-200 text-sm font-medium px-3 py-1.5 rounded-full">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ __('buyer.settings_id_pending') }}
                </span>
            @endif
        </div>
    </div>

    {{-- Language --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.5 7c-1.3 4.5-3.3 8-6.5 10"/></svg>
            </div>
            <div>
                <h3 class="text-sm font-semibold text-stone-800">{{ __('buyer.settings_language_heading') }}</h3>
                <p class="text-xs text-stone-400">{{ __('buyer.settings_language_sub') }}</p>
            </div>
        </div>
        <div class="p-6 flex items-center gap-2">
            <a href="{{ route('locale.switch', 'bsy') }}"
               class="flex-1 text-center py-2.5 rounded-xl text-sm font-semibold transition-colors {{ app()->getLocale() === 'bsy' ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                {{ __('nav.locale_bsy') }}
            </a>
            <a href="{{ route('locale.switch', 'en') }}"
               class="flex-1 text-center py-2.5 rounded-xl text-sm font-semibold transition-colors {{ app()->getLocale() === 'en' ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                {{ __('nav.locale_en') }}
            </a>
        </div>
    </div>

</div>
