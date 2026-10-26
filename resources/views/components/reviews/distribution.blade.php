{{-- 5★…1★ horizontal bars from ReviewAnalytics::report()['distribution']. --}}
@props(['distribution'])

<ul class="space-y-2">
    @foreach($distribution as $stars => $row)
        <li class="flex items-center gap-3 text-sm">
            <span class="w-8 shrink-0 font-semibold text-stone-600 tabular-nums">{{ $stars }}★</span>
            <span class="flex-1 h-2.5 rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                <span class="block h-full rounded-full {{ $stars >= 4 ? 'bg-success-500' : ($stars === 3 ? 'bg-warning-400' : 'bg-danger-500') }}"
                      style="width: {{ $row['pct'] }}%"></span>
            </span>
            <span class="w-16 shrink-0 text-right text-xs text-stone-500 tabular-nums">{{ $row['count'] }} · {{ $row['pct'] }}%</span>
        </li>
    @endforeach
</ul>
