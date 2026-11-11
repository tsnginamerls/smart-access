{{-- The seller's reputation (SellerReputation::summary()): strikes, progress
     toward clearing one, and the rule itself. Seller dashboard + Reviews page. --}}
@props(['seller', 'compact' => false])

@php
    $rep = \App\Services\SellerReputation::for($seller)->summary();
    $tone = ['good' => 'success', 'warning' => 'warning', 'at_risk' => 'danger', 'restricted' => 'danger'][$rep['status']];
    $ring = ['success' => 'border-success-200', 'warning' => 'border-warning-200', 'danger' => 'border-danger-200'][$tone];
    // Built here: echoing $attributes inside a component tag makes Blade treat it as an attribute bag.
    $cardClass = trim($ring . ' ' . $attributes->get('class'));
@endphp

<x-ui.card :class="$cardClass">
    <div class="flex items-start gap-4">
        <div class="shrink-0 flex gap-1" aria-hidden="true">
            @for($i = 1; $i <= $rep['limit']; $i++)
                <span class="w-3 h-8 rounded-full {{ $i <= $rep['strikes'] ? 'bg-danger-500' : 'bg-stone-200' }}"></span>
            @endfor
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ __('reputation.card_title') }}</p>
            <p class="text-sm font-bold text-stone-800 mt-0.5">{{ __('reputation.status_' . $rep['status']) }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('reputation.strikes', ['count' => $rep['strikes'], 'limit' => $rep['limit']]) }}</p>

            @if($rep['strikes'] > 0)
                <div class="mt-3">
                    <div class="h-2 rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                        <div class="h-full bg-success-500 rounded-full" style="width: {{ round($rep['progress'] / $rep['offset'] * 100) }}%"></div>
                    </div>
                    <p class="text-xs text-stone-600 mt-1.5">{{ __('reputation.progress', ['done' => $rep['progress'], 'offset' => $rep['offset']]) }}</p>
                </div>
            @endif

            @unless($compact)
                <details class="mt-3 group">
                    <summary class="text-xs font-semibold text-brand-700 cursor-pointer select-none">{{ __('reputation.how_title') }}</summary>
                    <ul class="mt-2 space-y-1 text-xs text-stone-600 list-disc pl-4">
                        <li>{{ __('reputation.how_negative', ['stars' => \App\Services\SellerReputation::negativeLabel()]) }}</li>
                        <li>{{ __('reputation.how_positive', ['offset' => $rep['offset']]) }}</li>
                        @php [$firstSanction, $repeatSanction] = \App\Services\SellerReputation::sanctionPolicy(); @endphp
                        <li>{{ __('reputation.how_limit', ['limit' => $rep['limit'], 'first' => $firstSanction, 'repeat' => $repeatSanction]) }}</li>
                        <li>{{ __('reputation.how_hidden', ['restore' => \App\Services\ProductFeedback::restoreCount(), 'stars' => \App\Services\SellerReputation::negativeLabel()]) }}</li>
                    </ul>
                    <p class="text-xs text-stone-500 mt-2">{{ __('reputation.totals', ['positive' => $rep['positives'], 'neutral' => $rep['neutral'], 'negative' => $rep['negatives'], 'cleared' => $rep['cleared']]) }}</p>
                    <a href="{{ route('terms') }}" target="_blank" class="sm-hit inline-block mt-2 text-xs font-semibold text-brand-700 underline">{{ __('reputation.read_terms') }}</a>
                </details>
            @endunless
        </div>
    </div>
</x-ui.card>
