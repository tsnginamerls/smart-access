{{--
    The one form field: label, control, hint and error message together.
    44px+ tall, rounded-xl, 16px text on phones (iOS won't zoom on focus).
    The error comes from the validation bag automatically (by `name`, else
    the wire:model property); pass `error` to override.

    type="tel" | "email" | "otp" | "number" | "password" | "search" | … also
    sets the right phone keyboard (inputmode) and autocomplete hint; pass
    your own inputmode/autocomplete attributes to override them.
    as="textarea" | "select" (options go in the slot).

    <x-ui.input name="phone" type="tel" :label="__('auth.phone')" wire:model="phone" />
    <x-ui.input as="select" name="municipality" :label="…">…options…</x-ui.input>
--}}
@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'as' => 'input',
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
])

@php
    $model = collect($attributes->getAttributes())->first(fn ($v, $k) => str_starts_with($k, 'wire:model'));
    $field = $name ?? $model;
    $id = $id ?? ($field ? 'f-' . \Illuminate\Support\Str::slug(str_replace(['.', '[', ']'], '-', $field)) : 'f-' . uniqid());
    $message = $error ?? ($field ? $errors->first($field) : null);

    $keyboard = [
        'tel' => ['inputmode' => 'tel', 'autocomplete' => 'tel'],
        'email' => ['inputmode' => 'email', 'autocomplete' => 'email', 'autocapitalize' => 'none', 'spellcheck' => 'false'],
        'otp' => ['inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'pattern' => '[0-9]*', 'maxlength' => '6'],
        'number' => ['inputmode' => 'decimal'],
        'search' => ['inputmode' => 'search', 'enterkeyhint' => 'search'],
        'password' => ['autocomplete' => 'current-password'],
    ][$type] ?? [];
    $htmlType = $type === 'otp' ? 'text' : $type;
    $extra = collect($keyboard)->reject(fn ($v, $k) => $attributes->has($k))->all();

    $control = 'block w-full min-h-[44px] rounded-xl border bg-white px-3.5 py-2.5 text-base sm:text-sm text-stone-800 placeholder-stone-400 '
        . 'transition-colors duration-150 focus:outline-none focus:ring-2 disabled:bg-stone-100 disabled:text-stone-500 '
        . ($message
            ? 'border-danger-400 focus:border-danger-500 focus:ring-danger-200'
            : 'border-stone-300 focus:border-brand-500 focus:ring-brand-200');
    $describedBy = trim(($hint && ! $message ? $id . '-hint ' : '') . ($message ? $id . '-error' : ''));
@endphp

<div {{ $attributes->only('class')->class('space-y-1.5') }}>
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-stone-700">
            {{ $label }}
            @if($required)<span class="text-danger-600" aria-hidden="true">*</span>@endif
        </label>
    @endif

    @if($as === 'textarea')
        <textarea id="{{ $id }}" @if($name) name="{{ $name }}" @endif
                  @if($required) required @endif
                  @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
                  @if($message) aria-invalid="true" @endif
                  {{ $attributes->except('class')->merge(['rows' => 3])->class($control) }}>{{ $slot }}</textarea>
    @elseif($as === 'select')
        <select id="{{ $id }}" @if($name) name="{{ $name }}" @endif
                @if($required) required @endif
                @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
                @if($message) aria-invalid="true" @endif
                {{ $attributes->except('class')->class($control . ' pr-9') }}>
            {{ $slot }}
        </select>
    @else
        <input id="{{ $id }}" type="{{ $htmlType }}" @if($name) name="{{ $name }}" @endif
               @if($required) required @endif
               @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
               @if($message) aria-invalid="true" @endif
               {{ $attributes->except('class')->merge($extra)->class($control . ($type === 'otp' ? ' text-center tracking-[0.4em] font-mono text-lg' : '')) }}>
    @endif

    @if($hint && ! $message)
        <p id="{{ $id }}-hint" class="text-xs text-stone-500">{{ $hint }}</p>
    @endif
    @if($message)
        <p id="{{ $id }}-error" class="text-xs font-medium text-danger-600" role="alert">{{ $message }}</p>
    @endif
</div>
