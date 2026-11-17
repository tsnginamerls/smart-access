{{--
    The one card surface: white, rounded-2xl, hairline border, soft shadow.
    padding: none | sm | md (default) | lg. Optional `title` (and `actions`
    slot) renders a header row.

    <x-ui.card title="Order summary">…</x-ui.card>
    <x-ui.card padding="none" class="overflow-hidden">…</x-ui.card>
--}}
@props([
    'padding' => 'md',
    'title' => null,
    'as' => 'div',
])

@php
    $pad = ['none' => '', 'sm' => 'p-3 sm:p-4', 'md' => 'p-4 sm:p-5', 'lg' => 'p-5 sm:p-6'][$padding] ?? 'p-4 sm:p-5';
@endphp

<{{ $as }} {{ $attributes->class(['min-w-0 bg-white rounded-2xl border border-stone-200 shadow-sm', $pad]) }}>
    @if($title || isset($actions))
        {{-- Without card padding the header gets its own, with a divider (lists and tables below it). --}}
        <div class="flex items-center justify-between gap-3 {{ $padding === 'none' ? 'px-4 sm:px-5 py-3 border-b border-stone-100' : 'mb-3' }}">
            @if($title)
                <h2 class="text-base font-bold text-stone-800">{{ $title }}</h2>
            @endif
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    {{ $slot }}
</{{ $as }}>
