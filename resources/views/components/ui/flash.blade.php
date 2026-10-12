{{--
    The one inline message banner (success / error / warning / info) — for
    a message that belongs to a spot on the page (a saved form, a sign-in
    error). Short-lived "it worked" feedback after an action goes through the
    toast stack instead (<x-ui.toasts />, fired with
    $this->dispatch('toast', message: …, type: …)) — same colors and icons.

    `message` (or the slot); renders nothing when both are empty, so it can
    sit in a template unconditionally:
    <x-ui.flash type="success" :message="$successMessage" dismissible />
    <x-ui.flash type="error" :message="session('error')" />
--}}
@props([
    'type' => 'success',
    'message' => null,
    'dismissible' => false,
])

@php
    $styles = [
        'success' => ['bg-success-50 border-success-200 text-success-800', 'text-success-600', 'M5 13l4 4L19 7'],
        'error' => ['bg-danger-50 border-danger-200 text-danger-800', 'text-danger-600', 'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
        'warning' => ['bg-warning-50 border-warning-200 text-warning-800', 'text-warning-600', 'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
        'info' => ['bg-info-50 border-info-200 text-info-800', 'text-info-600', 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
    [$box, $iconColor, $path] = $styles[$type] ?? $styles['info'];
    $content = filled($message) ? e($message) : trim($slot);
@endphp

@if($content !== '')
    <div x-data="{ show: true }" x-show="show"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
         role="{{ $type === 'error' ? 'alert' : 'status' }}"
         {{ $attributes->class(['flex items-start gap-2.5 border rounded-xl px-4 py-3 text-sm', $box]) }}>
        <svg class="w-5 h-5 shrink-0 {{ $iconColor }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}"/>
        </svg>
        <div class="flex-1 min-w-0 leading-snug">{!! $content !!}</div>
        @if($dismissible)
            <button type="button" @click="show = false" class="-m-2 p-2 shrink-0 opacity-60 hover:opacity-100 transition-opacity" aria-label="{{ __('ui.dismiss') }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        @endif
    </div>
@endif
