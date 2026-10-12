{{--
    The one button. Variants: primary (brand), secondary (outlined), ghost
    (text only), danger, success. Always at least 44px tall (a thumb-sized
    tap target on phones), rounded-xl.

    Loading: pass `target` with the Livewire action it runs (e.g. "save",
    "remove({{ $id }})"); while that request runs the button is disabled and
    shows a spinner, so a double tap can't fire it twice. A button with a
    plain wire:click works out its own target from it. Renders an <a> when
    `href` is given (no loading state — it's a normal page link).

    <x-ui.button wire:click="confirm({{ $order->id }})">Confirm</x-ui.button>
    <x-ui.button type="submit" target="save">Save</x-ui.button>
    <x-ui.button variant="secondary" size="sm" :href="route('catalog')">Shop</x-ui.button>
--}}
@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'target' => null,
    'block' => false,
])

@php
    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-sm hover:bg-brand-700 active:bg-brand-800',
        'secondary' => 'bg-white text-brand-700 border border-brand-200 hover:bg-brand-50 active:bg-brand-100',
        'neutral' => 'bg-white text-stone-700 border border-stone-200 hover:bg-stone-50 active:bg-stone-100',
        'ghost' => 'bg-transparent text-stone-600 hover:bg-stone-100 hover:text-stone-800 active:bg-stone-200',
        'danger' => 'bg-danger-600 text-white shadow-sm hover:bg-danger-700 active:bg-danger-800',
        'danger-soft' => 'bg-danger-50 text-danger-700 border border-danger-200 hover:bg-danger-100',
        'success' => 'bg-success-600 text-white shadow-sm hover:bg-success-700 active:bg-success-800',
    ];
    // Every size keeps the 44px minimum — "sm" only trims padding and text.
    $sizes = [
        'sm' => 'min-h-[44px] px-3.5 py-2 text-sm gap-1.5',
        'md' => 'min-h-[44px] px-5 py-2.5 text-sm gap-2',
        'lg' => 'min-h-[48px] px-6 py-3 text-base gap-2',
        'icon' => 'min-h-[44px] min-w-[44px] p-2.5 gap-0',
    ];

    // Derive the loading target from wire:click when none was given.
    if ($target === null && ! $href) {
        $click = collect($attributes->getAttributes())
            ->first(fn ($v, $k) => str_starts_with($k, 'wire:click'));
        if (is_string($click) && $click !== '' && ! str_starts_with($click, '$')) {
            $target = $click;
        }
    }

    $classes = 'ui-btn relative inline-flex items-center justify-center font-semibold rounded-xl select-none '
        . 'transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 '
        . 'disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md'])
        . ($block ? ' w-full' : '');
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}"
            {{ $attributes->class($classes) }}
            @if($target) wire:loading.attr="disabled" wire:target="{{ $target }}" @endif>
        @if($target)
            <svg wire:loading wire:target="{{ $target }}" class="animate-spin w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
