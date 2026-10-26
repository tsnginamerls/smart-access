{{-- Review volume per week/month (ReviewAnalytics::report()['trend']): one bar
     per bucket, red part = negative reviews, average rating under each bar.
     Plain CSS bars like the seller Analytics chart (no chart library). --}}
@props(['trend'])

@php
    $max = max(1, collect($trend)->max('count'));
    $every = max(1, (int) ceil(count($trend) / 12));
@endphp

<div class="overflow-x-auto -mx-1 px-1">
    <div class="flex items-end gap-1.5 h-40 min-w-[18rem]" role="img"
         aria-label="{{ collect($trend)->map(fn ($b) => $b['label'] . ': ' . $b['count'])->implode(', ') }}">
        @foreach($trend as $i => $b)
            <div class="flex-1 h-full flex flex-col justify-end items-center gap-1 min-w-[1.25rem]" title="{{ $b['label'] }} — {{ $b['count'] }} ({{ $b['average'] ?? '—' }}★)">
                <span class="text-[11px] text-stone-500 tabular-nums">{{ $b['count'] ?: '' }}</span>
                <span class="w-full rounded-t-md bg-brand-400 flex flex-col justify-end overflow-hidden"
                      style="height: {{ $b['count'] ? max(4, round($b['count'] / $max * 100)) : 2 }}%">
                    @if($b['negative'])
                        <span class="block w-full bg-danger-500" style="height: {{ round($b['negative'] / $b['count'] * 100) }}%"></span>
                    @endif
                </span>
            </div>
        @endforeach
    </div>
    <div class="flex gap-1.5 mt-1.5 min-w-[18rem]">
        @foreach($trend as $i => $b)
            <div class="flex-1 min-w-[1.25rem] text-center leading-tight">
                <span class="block text-[11px] font-semibold {{ $b['average'] === null ? 'text-stone-300' : ($b['average'] >= 4 ? 'text-success-700' : ($b['average'] >= 3 ? 'text-warning-700' : 'text-danger-700')) }}">{{ $b['average'] ?? '–' }}</span>
                <span class="block text-[11px] text-stone-400 truncate">{{ $i % $every === 0 ? $b['label'] : '' }}</span>
            </div>
        @endforeach
    </div>
</div>
