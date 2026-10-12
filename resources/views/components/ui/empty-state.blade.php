{{--
    The one empty-list message: icon (emoji or slot), title, short body and
    an optional action (slot). Text defaults to the generic ui.empty_* lines;
    pass page-specific, translated text wherever there is a better hint.

    <x-ui.empty-state icon="📦" :title="__('buyer.tab_empty')">
        <x-ui.button :href="route('catalog')">{{ __('buyer.start_shopping') }}</x-ui.button>
    </x-ui.empty-state>
--}}
@props([
    'icon' => '📭',
    'title' => null,
    'body' => null,
    'compact' => false,
])

<div {{ $attributes->class([
        'text-center bg-white rounded-2xl border border-dashed border-stone-300',
        'px-4 py-8' => $compact,
        'px-6 py-12 sm:py-16' => ! $compact,
    ]) }}>
    <div @class(['mx-auto mb-3 flex items-center justify-center rounded-full bg-stone-100', 'w-12 h-12 text-2xl' => $compact, 'w-16 h-16 text-3xl' => ! $compact]) aria-hidden="true">
        {{ $icon }}
    </div>
    <p @class(['font-semibold text-stone-800 max-w-sm mx-auto', 'text-sm' => $compact])>{{ $title ?? __('ui.empty_title') }}</p>
    @if($body !== false)
        <p class="text-sm text-stone-500 mt-1 max-w-sm mx-auto">{{ $body ?? __('ui.empty_body') }}</p>
    @endif
    @if(trim($slot) !== '')
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
