{{-- "▲ 12% vs previous period" badge for an analytics figure.
     $change: % change (float) or null when there's nothing to compare with. --}}
@props(['change' => null])

@if($change === null)
    <span class="text-[11px] text-stone-400">{{ __('seller.an_no_compare') }}</span>
@else
    @php $up = $change >= 0; @endphp
    <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold {{ $change == 0 ? 'text-stone-500' : ($up ? 'text-success-600' : 'text-danger-600') }}"
          title="{{ __('seller.an_vs_prev') }}">
        @if($change != 0)
            <svg class="w-3 h-3 {{ $up ? '' : 'rotate-180' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
        @endif
        {{ ($up && $change != 0 ? '+' : '') . rtrim(rtrim(number_format($change, 1), '0'), '.') }}%
        <span class="font-normal text-stone-400">{{ __('seller.an_vs_prev') }}</span>
    </span>
@endif
