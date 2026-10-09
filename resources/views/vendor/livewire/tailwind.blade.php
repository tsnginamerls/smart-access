@php
// Site-styled replacement for Livewire's default pagination (used by every
// paginated list). Same wire:click actions as the original; no dark-mode
// classes, so it looks the same on phones set to dark mode.
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';

$pageName = $paginator->getPageName();
$btn = 'inline-flex items-center justify-center min-w-[40px] h-10 px-3 rounded-xl border text-sm font-semibold transition-colors';
$idle = 'bg-white border-stone-200 text-stone-600 hover:border-orange-300 hover:text-orange-600';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="{{ __('pagination.label') }}" class="flex flex-col items-center gap-2">
            <div class="flex flex-wrap items-center justify-center gap-1.5">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <span class="{{ $btn }} bg-stone-50 border-stone-200 text-stone-300 cursor-default" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">‹</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="{{ $btn }} {{ $idle }}" aria-label="{{ __('pagination.previous') }}">‹</button>
                @endif

                {{-- Pages --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex items-center justify-center px-1 h-10 text-sm text-stone-400" aria-hidden="true">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <span wire:key="paginator-{{ $pageName }}-page{{ $page }}">
                                @if ($page == $paginator->currentPage())
                                    <span class="{{ $btn }} bg-orange-600 border-orange-600 text-white" aria-current="page">{{ $page }}</span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                            class="{{ $btn }} {{ $idle }}" aria-label="{{ __('pagination.goto', ['page' => $page]) }}">{{ $page }}</button>
                                @endif
                            </span>
                        @endforeach
                    @endif
                @endforeach

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <button type="button" wire:click="nextPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="{{ $btn }} {{ $idle }}" aria-label="{{ __('pagination.next') }}">›</button>
                @else
                    <span class="{{ $btn }} bg-stone-50 border-stone-200 text-stone-300 cursor-default" aria-disabled="true" aria-label="{{ __('pagination.next') }}">›</span>
                @endif
            </div>

            <p class="text-xs text-stone-500">
                {{ __('pagination.summary', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}
            </p>
        </nav>
    @endif
</div>
