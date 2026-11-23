{{-- "I'm a different person with the same name" — shown when the full name is
     already taken (registration-checks.js shows it live; the server error
     shows it too). Ticking it lets the registration through, flagged for the
     admin (DuplicateAccountDetector::registrationErrors / scan → same_name). --}}
<label data-name-different
       class="{{ $errors->has('name') || old('name_is_different') ? 'flex' : 'hidden' }} items-start gap-2 mt-2 rounded-xl border border-warning-200 bg-warning-50 px-3 py-2.5 text-xs text-warning-900 cursor-pointer">
    <input type="checkbox" name="name_is_different" value="1" @checked(old('name_is_different'))
           class="mt-0.5 w-4 h-4 rounded border-stone-300 text-brand-600 shrink-0">
    <span>{{ __('identity.name_is_different') }}</span>
</label>
