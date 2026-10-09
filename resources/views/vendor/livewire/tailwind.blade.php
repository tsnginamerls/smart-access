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
$btn = 'inline-flex items-center justify-center w-11 h-11 rounded-xl border text-lg font-semibold transition-colors';
$idle = 'bg-white border-stone-200 text-stone-600 hover:border-orange-300 hover:text-orange-600';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="{{ __('pagination.label') }}" class="flex flex-col items-center gap-2">
            {{-- Just previous / next with "Page X of Y" — a full row of page
                 numbers was too busy on phones. --}}
            <div class="flex items-center justify-center gap-3">
                @if ($paginator->onFirstPage())
                    <span class="{{ $btn }} bg-stone-50 border-stone-200 text-stone-300 cursor-default" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">‹</span>
                @else
                    <button type="button" wire:click="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled"
                            class="{{ $btn }} {{ $idle }}" aria-label="{{ __('pagination.previous') }}">‹</button>
                @endif

                <span class="text-sm font-semibold text-stone-700 whitespace-nowrap" aria-current="page">
                    {{ __('pagination.page_of', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
                </span>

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
