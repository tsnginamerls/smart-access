{{-- A report as PDF (ReportController::pdf, rendered by dompdf). dompdf
     understands plain CSS 2 only, so this is a simple standalone page with
     inline styles — same figures and table as the screen and print views. --}}
@php
    $site = \App\Models\SiteSetting::current();
    $t = fn (string $key, array $replace = []) => __('reports.' . $key, $replace, $loc);
    $peso = fn ($v) => '₱' . number_format((float) $v, 2);
    $labelKey = ['order_number' => 'col_order'];
    $format = fn ($kind, $value) => match ($kind) {
        'money' => $peso($value),
        'int' => number_format((int) $value),
        'date' => $value?->translatedFormat('M j, Y'),
        'datetime' => $value?->timezone(config('app.timezone'))->translatedFormat('M j, Y g:i A'),
        'payment' => $t('payment_' . $value),
        'fulfillment' => $t('fulfillment_' . $value),
        'status' => __('buyer.status_' . $value, [], $loc),
        default => $value,
    };
    $tiles = [
        ['kpi_gross', $peso($summary['gross'])],
        ['kpi_commission', $peso($summary['commission'])],
        ['kpi_net', $peso($summary['net'])],
        ['kpi_orders', number_format($summary['orders'])],
        ['kpi_units', number_format($summary['units'])],
        ['kpi_average', $peso($summary['average_order'])],
    ];
    if ($admin) {
        $tiles[] = ['kpi_delivery_fees', $peso($summary['delivery_fees'])];
    }
    $logo = public_path('images/logo.png');
    $logoData = is_file($logo) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logo)) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ $loc ?? app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} — {{ $site->site_name }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #292524; }
        .head { width: 100%; border-bottom: 2px solid #292524; padding-bottom: 8px; margin-bottom: 10px; }
        .head td { vertical-align: top; }
        .site { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #78716c; }
        h1 { font-size: 16px; margin: 2px 0; }
        .muted { color: #57534e; }
        .kpis { width: 100%; border-collapse: separate; border-spacing: 4px; margin: 0 -4px 8px; }
        .kpis td { border: 1px solid #d6d3d1; border-radius: 6px; padding: 5px 7px; }
        .kpi-label { font-size: 7px; text-transform: uppercase; color: #78716c; }
        .kpi-value { font-size: 12px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f5f5f4; text-align: left; font-size: 7.5px; text-transform: uppercase; color: #57534e; }
        table.data th, table.data td { border: 1px solid #d6d3d1; padding: 3px 5px; vertical-align: top; }
        table.data .num { text-align: right; white-space: nowrap; }
        table.data tfoot td { font-weight: bold; border-top: 2px solid #78716c; }
        .rules { font-size: 7.5px; color: #78716c; margin-top: 8px; }
        .sign { width: 100%; margin-top: 28px; }
        .sign td { width: 50%; padding-right: 30px; }
        .line { border-bottom: 1px solid #78716c; height: 24px; }
        .empty { text-align: center; padding: 20px; color: #78716c; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            @if($logoData)<td style="width: 48px;"><img src="{{ $logoData }}" alt="" style="width: 42px; height: 42px;"></td>@endif
            <td>
                <div class="site">{{ $site->site_name }} · {{ $site->tagline ?? 'Surigao del Sur' }}</div>
                <h1>{{ $title }}</h1>
                <div class="muted">{{ $t('period') }}: {{ $periodLabel }}</div>
                @if($meta)<div class="muted">{{ $meta }}</div>@endif
            </td>
            <td style="text-align: right; width: 180px;" class="muted">{{ $t('generated', ['date' => now()->translatedFormat('M j, Y g:i A'), 'name' => auth()->user()->name]) }}</td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            @foreach($tiles as [$label, $value])
                <td><div class="kpi-label">{{ $t($label) }}</div><div class="kpi-value">{{ $value }}</div></td>
            @endforeach
        </tr>
    </table>

    @if($table['rows']->isEmpty())
        <p class="empty">{{ in_array($table['type'], ['orders', 'order_list'], true) ? $t('no_orders') : $t('no_data') }}</p>
    @else
        <table class="data">
            <thead>
                <tr>
                    @foreach($table['columns'] as $key => $kind)
                        <th class="{{ in_array($kind, ['int', 'money'], true) ? 'num' : '' }}">{{ $t($labelKey[$key] ?? 'col_' . $key) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($table['rows'] as $row)
                    <tr>
                        @foreach($table['columns'] as $key => $kind)
                            <td class="{{ in_array($kind, ['int', 'money'], true) ? 'num' : '' }}">{{ $format($kind, $row[$key]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    @foreach($table['columns'] as $key => $kind)
                        <td class="{{ isset($table['totals'][$key]) ? 'num' : '' }}">
                            @if($loop->first){{ $t('total') }}@elseif(isset($table['totals'][$key])){{ $format($kind, $table['totals'][$key]) }}@endif
                        </td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    @endif

    <p class="rules">{{ $t('rules') }}</p>

    <table class="sign">
        <tr>
            <td><div class="line"></div>{{ $t('prepared_by') }}: {{ auth()->user()->name }}</td>
            <td><div class="line"></div>{{ $t('noted_by') }}</td>
        </tr>
    </table>
</body>
</html>
