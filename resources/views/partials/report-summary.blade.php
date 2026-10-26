{{-- Headline figures of a report (SalesReport::summary()): $summary, $loc, $admin. --}}
@php
    $t = fn (string $key, array $replace = []) => __('reports.' . $key, $replace, $loc);
    $peso = fn ($v) => '₱' . number_format((float) $v, 2);
    $tiles = [
        ['kpi_gross', $peso($summary['gross']), 'text-stone-900'],
        ['kpi_commission', $peso($summary['commission']), 'text-stone-700'],
        ['kpi_net', $peso($summary['net']), 'text-success-700'],
        ['kpi_orders', number_format($summary['orders']), 'text-stone-900'],
        ['kpi_units', number_format($summary['units']), 'text-stone-900'],
        ['kpi_average', $peso($summary['average_order']), 'text-stone-900'],
    ];
    if ($admin) {
        $tiles[] = ['kpi_delivery_fees', $peso($summary['delivery_fees']), 'text-stone-700'];
    }
@endphp

<div class="report-kpis grid grid-cols-2 sm:grid-cols-3 {{ $admin ? 'lg:grid-cols-7' : 'lg:grid-cols-6' }} gap-3">
    @foreach($tiles as [$label, $value, $color])
        <div class="report-kpi bg-white rounded-2xl border border-stone-200 p-3 min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400 leading-tight">{{ $t($label) }}</p>
            <p class="mt-1 text-lg font-bold tabular-nums whitespace-nowrap {{ $color }}">{{ $value }}</p>
        </div>
    @endforeach
</div>

@if($summary['orders'] > 0)
    <div class="report-splits grid sm:grid-cols-2 gap-3 mt-3">
        @foreach(['by_payment' => 'payment_', 'by_fulfillment' => 'fulfillment_'] as $key => $prefix)
            <div class="bg-white rounded-2xl border border-stone-200 p-3">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400 mb-2">{{ $t($key) }}</p>
                <dl class="space-y-1 text-sm">
                    @foreach($summary[$key] as $name => $row)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-stone-600">{{ $t($prefix . $name) }}</dt>
                            <dd class="tabular-nums text-stone-800">{{ $row['orders'] }} · {{ $peso($row['gross']) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @endforeach
    </div>
@endif
