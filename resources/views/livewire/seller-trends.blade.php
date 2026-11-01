{{-- Seller Analytics. Every figure comes from App\Services\SellerAnalytics
     (see its docblock and the "How these numbers are calculated" note at the
     bottom). $r is that service's report(). --}}
@php
    $peso = fn ($v, $d = 2) => '₱' . number_format($v, $d);
    $k = $r['kpis'];
    $chartMax = max(1, collect($r['chart'])->max('revenue'));
    $chartTotal = collect($r['chart'])->sum('revenue');
    $labelEvery = match ($r['range']) { '30d' => 5, '90d' => 2, default => 1 };
    $weekMax = max(1, collect($r['weekdays'])->max('revenue'));
@endphp

<div class="space-y-5">

    {{-- Period picker --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div role="tablist" class="flex w-full sm:w-auto sm:inline-flex bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
            @foreach(\App\Services\SellerAnalytics::RANGES as $range)
                <button type="button" role="tab" wire:click="setRange('{{ $range }}')" aria-selected="{{ $r['range'] === $range ? 'true' : 'false' }}"
                        class="flex-1 sm:flex-none min-h-[44px] whitespace-nowrap px-2 sm:px-4 py-1.5 rounded-xl text-xs sm:text-sm font-semibold transition-colors {{ $r['range'] === $range ? 'bg-brand-600 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800' }}">
                    {{ __('seller.an_range_' . $range) }}
                </button>
            @endforeach
        </div>
        <p class="text-xs text-stone-400 flex items-center gap-2">
            <span wire:loading.remove wire:target="setRange">{{ $r['start']->format('M j, Y') }} – {{ $r['end']->format('M j, Y') }}</span>
            <span wire:loading wire:target="setRange" class="inline-flex items-center gap-1.5 text-brand-600">
                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            </span>
        </p>
    </div>

    <div wire:loading.class="opacity-60" wire:target="setRange" class="space-y-5 transition-opacity">

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
        @php
            $cards = [
                ['label' => __('seller.an_revenue'),   'value' => $peso($k['revenue']['value']), 'change' => $k['revenue']['change'], 'accent' => 'text-brand-600', 'wide' => true],
                ['label' => __('seller.an_orders'),    'value' => number_format($k['orders']['value']), 'change' => $k['orders']['change']],
                ['label' => __('seller.an_aov'),       'value' => $peso($k['aov']['value']), 'change' => $k['aov']['change']],
                ['label' => __('seller.an_units'),     'value' => number_format($k['units']['value']), 'change' => $k['units']['change']],
                ['label' => __('seller.an_customers'), 'value' => number_format($k['customers']['value']), 'change' => $k['customers']['change'],
                 'sub' => __('seller.an_returning', ['count' => $k['customers']['returning']])],
            ];
        @endphp
        @foreach($cards as $card)
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 min-w-0 {{ ($card['wide'] ?? false) ? 'col-span-2 lg:col-span-1' : '' }}">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400 leading-tight">{{ $card['label'] }}</p>
                <p class="mt-1.5 text-xl sm:text-2xl font-bold tabular-nums whitespace-nowrap {{ $card['accent'] ?? 'text-stone-800' }}">{{ $card['value'] }}</p>
                @isset($card['sub'])<p class="text-[11px] text-stone-500 mt-0.5">{{ $card['sub'] }}</p>@endisset
                <div class="mt-1.5"><x-seller.stat-change :change="$card['change']" /></div>
            </div>
        @endforeach

        {{-- Completion rate: compared as "previous: x%", since it's already a percentage --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 min-w-0 col-span-2 lg:col-span-1">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400 leading-tight">{{ __('seller.an_completion') }}</p>
            @if($k['completion']['value'] === null)
                <p class="mt-1.5 text-xl sm:text-2xl font-bold text-stone-300">—</p>
                <p class="text-[11px] text-stone-400 mt-1.5">{{ __('seller.an_completion_none') }}</p>
            @else
                <p class="mt-1.5 text-xl sm:text-2xl font-bold tabular-nums {{ $k['completion']['value'] >= 90 ? 'text-success-600' : ($k['completion']['value'] >= 70 ? 'text-warning-600' : 'text-danger-600') }}">{{ $k['completion']['value'] }}%</p>
                <p class="text-[11px] text-stone-400 mt-1.5">
                    {{ $k['completion']['before'] !== null ? __('seller.an_completion_before', ['rate' => $k['completion']['before']]) : __('seller.an_completion_hint') }}
                </p>
            @endif
        </div>
    </div>

    {{-- Sales over time --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm">
        <div class="flex flex-wrap items-end justify-between gap-2 px-5 pt-4">
            <div>
                <h2 class="font-bold text-stone-800">{{ __('seller.an_sales_over_time') }}</h2>
                <p class="text-xs text-stone-400 mt-0.5">{{ trans_choice('seller.an_all_time', $r['allTime']['orders'], ['amount' => $peso($r['allTime']['revenue'], 0), 'count' => number_format($r['allTime']['orders'])]) }}</p>
            </div>
            <p class="text-sm font-semibold text-stone-700 tabular-nums">{{ __('seller.an_total_period', ['amount' => $peso($chartTotal)]) }}</p>
        </div>

        @if($chartTotal <= 0)
            <div class="py-14 text-center px-5">
                <div class="w-12 h-12 bg-stone-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <p class="text-stone-500 text-sm font-medium">{{ __('seller.an_no_sales_period') }}</p>
            </div>
        @else
            {{-- Tap or hover a bar for its exact figures --}}
            <div class="px-5 pb-5 pt-4" x-data="{ active: null }" @mouseleave="active = null">
                <div class="h-6 mb-1 text-xs text-stone-600" aria-live="polite">
                    @foreach($r['chart'] as $i => $b)
                        <p x-show="active === {{ $i }}" x-cloak class="tabular-nums">
                            <span class="font-semibold text-stone-800">{{ $b['tooltip'] }}</span> ·
                            <span class="text-brand-600 font-semibold">{{ $peso($b['revenue']) }}</span> ·
                            {{ trans_choice('seller.an_orders_count', $b['orders'], ['count' => $b['orders']]) }}
                        </p>
                    @endforeach
                </div>
                <div class="flex items-end gap-[2px] sm:gap-1 h-40 border-b border-stone-200">
                    @foreach($r['chart'] as $i => $b)
                        <button type="button" class="flex-1 h-full flex items-end group focus:outline-none"
                                @mouseenter="active = {{ $i }}" @click="active = {{ $i }}" @focus="active = {{ $i }}"
                                aria-label="{{ $b['tooltip'] }}: {{ $peso($b['revenue']) }}">
                            <span class="w-full rounded-t transition-colors {{ $b['revenue'] > 0 ? 'bg-brand-500 group-hover:bg-brand-600' : 'bg-stone-100' }}"
                                  :class="active === {{ $i }} && 'bg-brand-700'"
                                  style="height: {{ $b['revenue'] > 0 ? max(3, round($b['revenue'] / $chartMax * 100, 2)) : 2 }}%"></span>
                        </button>
                    @endforeach
                </div>
                <div class="flex gap-[2px] sm:gap-1 mt-1.5">
                    @foreach($r['chart'] as $i => $b)
                        <span class="flex-1 text-center text-[11px] text-stone-400 whitespace-nowrap overflow-visible">{{ $i % $labelEvery === 0 ? $b['label'] : '' }}</span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {{-- Open orders --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="font-bold text-stone-800">{{ __('seller.an_pipeline') }}</h2>
                    <p class="text-xs text-stone-400 mt-0.5">{{ __('seller.an_pipeline_sub') }}</p>
                </div>
                <a href="{{ route('seller.orders', ['filter' => 'all']) }}" class="sm-hit text-xs font-semibold text-brand-600 hover:text-brand-700 shrink-0">{{ __('seller.an_view_orders') }} →</a>
            </div>
            <div class="grid grid-cols-3 gap-2 mt-4">
                @foreach(['pending' => 'bg-warning-50 text-warning-700', 'confirmed' => 'bg-info-50 text-info-700', 'ready' => 'bg-success-50 text-success-700'] as $status => $tone)
                    <a href="{{ route('seller.orders', ['filter' => $status]) }}" class="rounded-xl {{ $tone }} px-2 py-3 text-center hover:opacity-80 transition-opacity">
                        <p class="text-xl font-bold tabular-nums">{{ $r['pipeline'][$status] }}</p>
                        <p class="text-[11px] sm:text-[11px] font-semibold whitespace-nowrap">{{ __('seller.filter_' . $status) }}</p>
                    </a>
                @endforeach
            </div>
            <p class="text-xs text-stone-500 mt-3">{{ __('seller.an_waiting_value', ['amount' => $peso($r['pipeline']['value'])]) }}</p>
        </div>

        {{-- Pickup vs delivery --}}
        @php $fTotal = $r['fulfillment']['pickup'] + $r['fulfillment']['delivery']; @endphp
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <h2 class="font-bold text-stone-800">{{ __('seller.an_fulfillment') }}</h2>
            @if($fTotal === 0)
                <p class="text-sm text-stone-400 mt-4">{{ __('seller.an_no_sales_period') }}</p>
            @else
                @php $pickupPct = round($r['fulfillment']['pickup'] / $fTotal * 100); @endphp
                <div class="flex h-3 rounded-full overflow-hidden bg-stone-100 mt-5">
                    <div class="bg-brand-500" style="width: {{ $pickupPct }}%"></div>
                    <div class="bg-info-500" style="width: {{ 100 - $pickupPct }}%"></div>
                </div>
                <div class="flex justify-between mt-3 text-xs">
                    <span class="flex items-center gap-1.5 text-stone-600"><span class="w-2.5 h-2.5 rounded-full bg-brand-500"></span>{{ __('seller.an_pickup') }} · <b class="tabular-nums">{{ $r['fulfillment']['pickup'] }}</b> ({{ $pickupPct }}%)</span>
                    <span class="flex items-center gap-1.5 text-stone-600"><span class="w-2.5 h-2.5 rounded-full bg-info-500"></span>{{ __('seller.an_delivery') }} · <b class="tabular-nums">{{ $r['fulfillment']['delivery'] }}</b></span>
                </div>
            @endif
        </div>

        {{-- Best selling days --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <h2 class="font-bold text-stone-800">{{ __('seller.an_best_days') }}</h2>
            @if(collect($r['weekdays'])->sum('revenue') == 0)
                <p class="text-sm text-stone-400 mt-4">{{ __('seller.an_no_sales_period') }}</p>
            @else
                <div class="space-y-1.5 mt-3">
                    @foreach($r['weekdays'] as $d)
                        <div class="flex items-center gap-2 text-xs" title="{{ $peso($d['revenue']) }}">
                            <span class="w-8 text-stone-500 shrink-0">{{ $d['label'] }}</span>
                            <div class="flex-1 h-2 bg-stone-100 rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $d['revenue'] == $weekMax ? 'bg-brand-600' : 'bg-brand-300' }}" style="width: {{ round($d['revenue'] / $weekMax * 100) }}%"></div>
                            </div>
                            <span class="w-16 text-right tabular-nums text-stone-600 shrink-0">{{ $peso($d['revenue'], 0) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Top products --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100">
            <h2 class="font-bold text-stone-800">{{ __('seller.an_top_products') }}</h2>
            <p class="text-xs text-stone-400 mt-0.5">{{ __('seller.an_conversion_hint') }}</p>
        </div>
        @if(empty($r['products']))
            <p class="px-5 py-10 text-center text-sm text-stone-400">{{ __('seller.an_no_sales_period') }}</p>
        @else
            <div class="divide-y divide-stone-100">
                @foreach($r['products'] as $i => $p)
                    <div class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-6 rounded-full text-[11px] font-bold flex items-center justify-center shrink-0 {{ $i === 0 ? 'bg-brand-500 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $i + 1 }}</span>
                            <a href="{{ route('seller.products.edit', $p['id']) }}" class="flex-1 min-w-0 py-2.5 -my-2.5 font-semibold text-sm text-stone-800 truncate hover:text-brand-600">{{ $p['name'] }}</a>
                            <span class="font-bold text-sm text-brand-600 tabular-nums shrink-0">{{ $peso($p['revenue']) }}</span>
                        </div>
                        <div class="ml-9 mt-2 h-1.5 bg-stone-100 rounded-full overflow-hidden">
                            <div class="h-full bg-brand-400 rounded-full" style="width: {{ $p['share'] }}%"></div>
                        </div>
                        <div class="ml-9 mt-1.5 flex flex-wrap gap-x-4 gap-y-0.5 text-[11px] text-stone-500 tabular-nums">
                            <span>{{ __('seller.an_th_units') }}: <b class="text-stone-700">{{ number_format($p['units']) }}</b></span>
                            <span>{{ __('seller.an_th_share') }}: <b class="text-stone-700">{{ $p['share'] }}%</b></span>
                            <span>{{ __('seller.an_th_views') }}: <b class="text-stone-700">{{ number_format($p['views']) }}</b></span>
                            <span>{{ __('seller.an_th_conversion') }}: <b class="text-stone-700">{{ $p['conversion'] !== null ? $p['conversion'] . '%' : '—' }}</b></span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Restock forecast --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100">
                <h2 class="font-bold text-stone-800">{{ __('seller.an_restock') }}</h2>
                <p class="text-xs text-stone-400 mt-0.5">{{ __('seller.an_restock_sub') }}</p>
            </div>
            @if(empty($r['restock']))
                <p class="px-5 py-8 text-center text-sm text-success-600 font-medium">{{ __('seller.an_restock_none') }}</p>
            @else
                <div class="divide-y divide-stone-100">
                    @foreach($r['restock'] as $p)
                        <div class="px-5 py-3 flex items-center gap-3">
                            <div class="flex-1 min-w-0">
                                <a href="{{ route('seller.products.edit', $p['id']) }}" class="block text-sm font-medium text-stone-800 truncate hover:text-brand-600">{{ $p['name'] }}</a>
                                <p class="text-[11px] text-stone-400">{{ $p['perDay'] > 0 ? __('seller.an_per_day', ['count' => $p['perDay']]) : __('seller.an_no_recent_sales') }}</p>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="inline-block text-xs font-semibold px-2 py-0.5 rounded-full {{ $p['stock'] === 0 ? 'bg-danger-100 text-danger-700' : 'bg-warning-100 text-warning-700' }}">
                                    {{ $p['stock'] === 0 ? __('seller.out_of_stock') : __('seller.n_left', ['count' => $p['stock']]) }}
                                </span>
                                @if($p['stock'] > 0 && $p['daysLeft'] !== null)
                                    <p class="text-[11px] text-stone-500 mt-0.5">{{ __('seller.an_days_left', ['count' => $p['daysLeft']]) }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Viewed but not selling --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-100">
                <h2 class="font-bold text-stone-800">{{ __('seller.an_not_selling') }}</h2>
                <p class="text-xs text-stone-400 mt-0.5">{{ __('seller.an_not_selling_sub') }}</p>
            </div>
            @if(empty($r['notSelling']))
                <p class="px-5 py-8 text-center text-sm text-stone-400">{{ __('seller.an_not_selling_none') }}</p>
            @else
                <div class="divide-y divide-stone-100">
                    @foreach($r['notSelling'] as $p)
                        <div class="px-5 py-3 flex items-center justify-between gap-3">
                            <a href="{{ route('seller.products.edit', $p['id']) }}" class="text-sm font-medium text-stone-800 truncate hover:text-brand-600">{{ $p['name'] }}</a>
                            <span class="text-xs text-stone-500 tabular-nums shrink-0">{{ trans_choice('seller.an_views', $p['views'], ['count' => $p['views']]) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- Ratings --}}
        @php $rt = $r['ratings']; $rtMax = max(1, max($rt['distribution'])); @endphp
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <h2 class="font-bold text-stone-800">{{ __('seller.an_ratings') }}</h2>
            @if($rt['count'] === 0)
                <p class="text-sm text-stone-400 mt-4">{{ __('seller.an_no_reviews') }}</p>
            @else
                <div class="flex items-center gap-5 mt-4">
                    <div class="text-center shrink-0">
                        <p class="text-4xl font-bold text-stone-800 tabular-nums">{{ number_format($rt['average'], 1) }}</p>
                        <p class="text-warning-400 text-sm tracking-wider" aria-hidden="true">{{ str_repeat('★', (int) round($rt['average'])) }}<span class="text-stone-200">{{ str_repeat('★', 5 - (int) round($rt['average'])) }}</span></p>
                        <p class="text-[11px] text-stone-400 mt-0.5">{{ trans_choice('seller.an_reviews_count', $rt['count'], ['count' => $rt['count']]) }}</p>
                    </div>
                    <div class="flex-1 space-y-1">
                        @foreach($rt['distribution'] as $star => $count)
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="w-3 text-stone-500">{{ $star }}</span>
                                <div class="flex-1 h-2 bg-stone-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-warning-400 rounded-full" style="width: {{ round($count / $rtMax * 100) }}%"></div>
                                </div>
                                <span class="w-6 text-right tabular-nums text-stone-500">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Growth score with its real parts --}}
        @php $g = $r['growth']; @endphp
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-bold text-stone-800">{{ __('seller.an_growth') }}</h2>
                    <p class="text-xs text-stone-400 mt-0.5">{{ __('seller.an_growth_sub') }}</p>
                </div>
                <div class="relative w-16 h-16 shrink-0" x-data x-init="window.animateGrowthRing($el, {{ $g['total'] }})">
                    <svg class="w-16 h-16 -rotate-90" viewBox="0 0 80 80">
                        <circle cx="40" cy="40" r="34" fill="none" stroke="#e7e5e4" stroke-width="8"/>
                        <circle class="growth-ring-progress" cx="40" cy="40" r="34" fill="none" stroke="#dc2626" stroke-width="8"
                                stroke-linecap="round" stroke-dasharray="0 213.6" style="transition: stroke .3s linear"/>
                    </svg>
                    <span class="growth-ring-value absolute inset-0 flex items-center justify-center text-base font-bold text-stone-700">0</span>
                </div>
            </div>
            @php
                $parts = [
                    ['label' => __('seller.an_growth_completion'), 'part' => $g['completion'],
                     'detail' => $g['completion']['rate'] !== null ? __('seller.an_growth_completion_detail', ['completed' => $g['completion']['completed'], 'finished' => $g['completion']['finished']]) : __('seller.an_growth_completion_none')],
                    ['label' => __('seller.an_growth_ratings'), 'part' => $g['ratings'],
                     'detail' => $g['ratings']['average'] !== null ? __('seller.an_growth_ratings_detail', ['average' => $g['ratings']['average'], 'count' => $g['ratings']['count']]) : __('seller.an_growth_ratings_none')],
                    ['label' => __('seller.an_growth_revenue'), 'part' => $g['revenue'],
                     'detail' => __('seller.an_growth_revenue_detail', ['amount' => $peso(min($g['revenue']['amount'], $g['revenue']['target']), 0), 'target' => $peso($g['revenue']['target'], 0)])],
                ];
            @endphp
            <div class="space-y-3 mt-4">
                @foreach($parts as $p)
                    <div>
                        <div class="flex items-baseline justify-between text-xs">
                            <span class="font-semibold text-stone-700">{{ $p['label'] }}</span>
                            <span class="tabular-nums text-stone-500">{{ __('seller.an_points', ['points' => $p['part']['points'], 'max' => $p['part']['max']]) }}</span>
                        </div>
                        <div class="h-2 bg-stone-100 rounded-full overflow-hidden mt-1">
                            <div class="h-full bg-brand-500 rounded-full" style="width: {{ round($p['part']['points'] / $p['part']['max'] * 100) }}%"></div>
                        </div>
                        <p class="text-[11px] text-stone-400 mt-1">{{ $p['detail'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- How these numbers are calculated --}}
    <details class="bg-stone-50 border border-stone-200 rounded-2xl px-5 py-3 text-xs text-stone-500 group">
        <summary class="cursor-pointer font-semibold text-stone-600 select-none">{{ __('seller.an_how') }}</summary>
        <ul class="list-disc pl-5 mt-2 space-y-1">
            @foreach(['an_how_1', 'an_how_2', 'an_how_3', 'an_how_4'] as $line)
                <li>{{ __('seller.' . $line) }}</li>
            @endforeach
        </ul>
    </details>

    </div>
</div>
