{{-- Seller's printable monthly report (ReportController::sellerMonthly).
     $r = SellerMonthlyReport::build(). Opened in a new tab; ?autoprint=1
     opens the print dialog. Colours are kept when printing (bars, badges). --}}
@php
    $site = \App\Models\SiteSetting::current();
    $s = $r['summary'];
    $peso = fn ($v) => '₱' . number_format((float) $v, 2);
    $change = function (?int $c) {
        if ($c === null) {
            return __('reports.monthly_no_compare');
        }

        return ($c > 0 ? '▲ +' : ($c < 0 ? '▼ ' : '')) . $c . '% ' . __('reports.monthly_vs_last');
    };
    $dailyMax = max(1, $r['daily']->max('gross') ?? 0);
    $statusTone = [
        'live' => 'bg-success-100 text-success-800', 'inactive' => 'bg-stone-100 text-stone-600',
        'pending' => 'bg-warning-100 text-warning-800', 'rejected' => 'bg-danger-100 text-danger-700',
        'hidden_feedback' => 'bg-danger-100 text-danger-700',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('reports.monthly_title') }} · {{ $r['month'] }} — {{ $r['seller']->business_name }}</title>
    @include('partials.app-icons')
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            section, .avoid-break, tr { break-inside: avoid; }
            thead { display: table-header-group; }
            table { font-size: 10px; }
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-800 font-sans antialiased">
    <div class="no-print sticky top-0 z-10 bg-stone-900 text-white px-4 py-3 flex flex-wrap items-center gap-3">
        <span class="text-sm font-semibold flex-1 truncate">{{ __('reports.monthly_title') }} · {{ $r['month'] }}</span>
        <form method="GET" action="{{ route('seller.reports.monthly') }}" class="flex items-center gap-2">
            <label for="month" class="sr-only">{{ __('reports.monthly_month') }}</label>
            <select id="month" name="month" onchange="this.form.submit()" class="min-h-[44px] rounded-xl bg-stone-800 border border-stone-700 px-3 text-sm">
                @foreach(\App\Services\SellerMonthlyReport::availableMonths($r['seller']) as $value => $label)
                    <option value="{{ $value }}" @selected($value === $r['start']->format('Y-m'))>{{ $label }}</option>
                @endforeach
            </select>
        </form>
        <button type="button" onclick="window.print()" class="min-h-[44px] px-4 rounded-xl bg-white text-stone-900 text-sm font-bold">🖨️ {{ __('reports.print') }}</button>
    </div>

    <main class="max-w-4xl mx-auto bg-white p-6 sm:p-8 my-4 print:my-0 print:p-0 rounded-2xl print:rounded-none shadow-sm print:shadow-none space-y-6">
        {{-- Header --}}
        <header class="flex items-start gap-4 border-b-2 border-stone-800 pb-4">
            <img src="{{ $site->logo_path ? $site->logoUrl() : brand_asset('images/logo.png') }}" alt="" class="w-14 h-14 rounded-full object-cover">
            <div class="flex-1 min-w-0">
                <p class="text-xs uppercase tracking-widest text-stone-500">{{ $site->site_name }}</p>
                <h1 class="text-xl font-bold text-stone-900">{{ __('reports.monthly_title') }} — {{ $r['month'] }}</h1>
                <p class="text-sm text-stone-700 font-semibold">{{ $r['seller']->business_name }}</p>
                <p class="text-xs text-stone-500">{{ $r['seller']->user?->name }}{{ $r['seller']->municipality ? ' · ' . $r['seller']->municipality : '' }} · {{ $r['start']->translatedFormat('M j') }} – {{ $r['end']->translatedFormat('M j, Y') }}</p>
            </div>
            <p class="text-[11px] text-stone-500 text-right">{{ __('reports.generated', ['date' => now()->translatedFormat('M j, Y g:i A'), 'name' => auth()->user()->name]) }}</p>
        </header>

        {{-- Summary --}}
        <section>
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500 mb-2">{{ __('reports.monthly_summary') }}</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach([
                    [__('reports.kpi_gross'), $peso($s['gross']), $change($r['changes']['gross'])],
                    [__('reports.kpi_commission'), $peso($s['commission']), null],
                    [__('reports.kpi_net'), $peso($s['net']), null],
                    [__('reports.kpi_orders'), number_format($s['orders']), $change($r['changes']['orders'])],
                    [__('reports.kpi_units'), number_format($s['units']), $change($r['changes']['units'])],
                    [__('reports.kpi_average'), $peso($s['average_order']), null],
                    [__('reports.monthly_customers'), number_format($r['customers']), null],
                    [__('reports.monthly_completion'), $r['completion_rate'] !== null ? $r['completion_rate'] . '%' : '—', __('reports.monthly_completion_hint')],
                ] as [$label, $value, $sub])
                    <div class="avoid-break border border-stone-200 rounded-xl p-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400 leading-tight">{{ $label }}</p>
                        <p class="text-base font-bold tabular-nums text-stone-900 mt-0.5">{{ $value }}</p>
                        @if($sub)<p class="text-[11px] text-stone-500 leading-tight mt-0.5">{{ $sub }}</p>@endif
                    </div>
                @endforeach
            </div>
            @if($s['orders'])
                <p class="text-xs text-stone-600 mt-2">
                    {{ __('reports.by_payment') }}:
                    @foreach($s['by_payment'] as $method => $row){{ __('reports.payment_' . $method) }} {{ $row['orders'] }} ({{ $peso($row['gross']) }})@if(! $loop->last), @endif @endforeach
                    · {{ __('reports.by_fulfillment') }}:
                    @foreach($s['by_fulfillment'] as $method => $row){{ __('reports.fulfillment_' . $method) }} {{ $row['orders'] }}@if(! $loop->last), @endif @endforeach
                </p>
            @endif
        </section>

        {{-- Daily sales --}}
        <section>
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500 mb-2">{{ __('reports.monthly_daily') }}</h2>
            @if($r['daily']->isEmpty())
                <p class="text-sm text-stone-400">{{ __('reports.monthly_no_sales') }}</p>
            @else
                <div class="overflow-x-auto print:overflow-visible">
                <table class="w-full text-xs border border-stone-200">
                    <thead class="bg-stone-50 text-left">
                        <tr>
                            <th class="p-1.5">{{ __('reports.col_date') }}</th>
                            <th class="p-1.5 text-right">{{ __('reports.col_orders') }}</th>
                            <th class="p-1.5 text-right">{{ __('reports.col_units') }}</th>
                            <th class="p-1.5 text-right">{{ __('reports.col_gross') }}</th>
                            <th class="p-1.5 text-right">{{ __('reports.col_net') }}</th>
                            <th class="p-1.5 w-1/3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($r['daily'] as $day)
                            <tr>
                                <td class="p-1.5 whitespace-nowrap">{{ $day['date']->translatedFormat('D, M j') }}</td>
                                <td class="p-1.5 text-right tabular-nums">{{ $day['orders'] }}</td>
                                <td class="p-1.5 text-right tabular-nums">{{ $day['units'] }}</td>
                                <td class="p-1.5 text-right tabular-nums">{{ $peso($day['gross']) }}</td>
                                <td class="p-1.5 text-right tabular-nums">{{ $peso($day['net']) }}</td>
                                <td class="p-1.5"><span class="block h-2 rounded-full bg-brand-500" style="width: {{ max(2, round($day['gross'] / $dailyMax * 100)) }}%"></span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </section>

        {{-- Products --}}
        <section>
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500">{{ __('reports.monthly_products') }}</h2>
            <p class="text-[11px] text-stone-500 mb-2">{{ __('reports.monthly_products_hint') }}</p>
            <div class="overflow-x-auto print:overflow-visible">
            <table class="w-full text-xs border border-stone-200">
                <thead class="bg-stone-50 text-left">
                    <tr>
                        <th class="p-1.5">{{ __('reports.col_product') }}</th>
                        <th class="p-1.5">{{ __('reports.col_status') }}</th>
                        <th class="p-1.5 text-right">{{ __('reports.col_price') }}</th>
                        <th class="p-1.5 text-right">{{ __('reports.col_stock') }}</th>
                        <th class="p-1.5 text-right">{{ __('reports.col_units') }}</th>
                        <th class="p-1.5 text-right">{{ __('reports.col_gross') }}</th>
                        <th class="p-1.5 text-right">{{ __('reports.col_views') }}</th>
                        <th class="p-1.5 text-right">{{ __('reports.col_rating') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($r['products'] as $row)
                        <tr>
                            <td class="p-1.5">
                                <span class="font-semibold text-stone-800">{{ $row['product']->localized_name }}</span>
                                <span class="block text-[11px] text-stone-400">{{ $row['product']->category?->localized_name }}</span>
                            </td>
                            <td class="p-1.5"><span class="inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $statusTone[$row['status']] }}">{{ __('reports.product_status_' . $row['status']) }}</span></td>
                            <td class="p-1.5 text-right tabular-nums whitespace-nowrap">{{ $peso($row['product']->price) }}</td>
                            <td class="p-1.5 text-right tabular-nums {{ $row['product']->stock <= 0 ? 'text-danger-700 font-bold' : ($row['product']->stock <= \App\Services\Inventory::LOW_STOCK ? 'text-warning-700 font-semibold' : '') }}">{{ $row['product']->stock }}</td>
                            <td class="p-1.5 text-right tabular-nums">{{ $row['units'] }}</td>
                            <td class="p-1.5 text-right tabular-nums whitespace-nowrap">{{ $peso($row['gross']) }}</td>
                            <td class="p-1.5 text-right tabular-nums">{{ $row['views'] }}</td>
                            <td class="p-1.5 text-right tabular-nums whitespace-nowrap">{{ $row['rating'] !== null ? $row['rating'] . '★ (' . $row['reviews'] . ')' : '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-3 text-center text-stone-400">—</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-stone-300 font-bold">
                        <td class="p-1.5" colspan="4">{{ __('reports.total') }}</td>
                        <td class="p-1.5 text-right tabular-nums">{{ $r['products']->sum('units') }}</td>
                        <td class="p-1.5 text-right tabular-nums whitespace-nowrap">{{ $peso($r['products']->sum('gross')) }}</td>
                        <td class="p-1.5 text-right tabular-nums">{{ $r['products']->sum('views') }}</td>
                        <td class="p-1.5"></td>
                    </tr>
                </tfoot>
            </table>
            </div>
        </section>

        <div class="grid sm:grid-cols-2 gap-6">
            {{-- Orders by status --}}
            <section>
                <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500 mb-2">{{ __('reports.monthly_orders') }}</h2>
                <div class="overflow-x-auto print:overflow-visible">
                <table class="w-full text-xs border border-stone-200">
                    <thead class="bg-stone-50 text-left">
                        <tr><th class="p-1.5">{{ __('reports.col_status') }}</th><th class="p-1.5 text-right">{{ __('reports.col_orders') }}</th><th class="p-1.5 text-right">{{ __('reports.col_value') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($r['status'] as $row)
                            <tr>
                                <td class="p-1.5">{{ __('buyer.status_' . $row['status']) }}</td>
                                <td class="p-1.5 text-right tabular-nums">{{ $row['orders'] }}</td>
                                <td class="p-1.5 text-right tabular-nums">{{ $peso($row['value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </section>

            {{-- Commission + reputation --}}
            <section class="space-y-3">
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500 mb-2">{{ __('reports.monthly_commission') }}</h2>
                    <dl class="text-xs space-y-1">
                        <div class="flex justify-between"><dt>{{ __('reports.commission_rate', ['rate' => rtrim(rtrim(number_format($r['commission']['rate'], 2), '0'), '.')]) }}</dt></div>
                        <div class="flex justify-between"><dt>{{ __('reports.monthly_commission_month') }}</dt><dd class="font-bold tabular-nums">{{ $peso($r['commission']['month']) }}</dd></div>
                        <div class="flex justify-between"><dt>{{ __('reports.monthly_balance') }}</dt><dd class="font-bold tabular-nums">{{ $peso($r['commission']['balance']) }}</dd></div>
                    </dl>
                </div>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500 mb-2">{{ __('reports.monthly_reputation') }}</h2>
                    <p class="text-xs font-semibold">{{ __('reputation.status_' . $r['reputation']['status']) }}</p>
                    <p class="text-xs text-stone-600">{{ __('reputation.strikes', ['count' => $r['reputation']['strikes'], 'limit' => $r['reputation']['limit']]) }}</p>
                </div>
            </section>
        </div>

        {{-- Reviews this month --}}
        <section>
            <h2 class="text-sm font-bold uppercase tracking-wider text-stone-500 mb-2">
                {{ __('reports.monthly_reviews') }}
                @if($r['reviews']['count'])
                    <span class="normal-case font-semibold text-stone-700">· {{ $r['reviews']['average'] }}★ · {{ trans_choice('reputation.reviews_count', $r['reviews']['count'], ['count' => $r['reviews']['count']]) }}</span>
                @endif
            </h2>
            @if($r['reviews']['count'] === 0)
                <p class="text-sm text-stone-400">{{ __('reports.monthly_no_reviews') }}</p>
            @else
                <p class="text-xs text-stone-600 mb-2">
                    @foreach($r['reviews']['distribution'] as $stars => $n){{ $stars }}★ {{ $n }}@if(! $loop->last) · @endif @endforeach
                </p>
                <div class="overflow-x-auto print:overflow-visible">
                <table class="w-full text-xs border border-stone-200">
                    <thead class="bg-stone-50 text-left">
                        <tr><th class="p-1.5">{{ __('reports.col_date') }}</th><th class="p-1.5">{{ __('reports.col_product') }}</th><th class="p-1.5">{{ __('reports.col_rating') }}</th><th class="p-1.5">{{ __('reports.col_comment') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($r['reviews']['list'] as $review)
                            <tr class="{{ $review->isNegative() ? 'bg-danger-50' : '' }}">
                                <td class="p-1.5 whitespace-nowrap">{{ $review->created_at->translatedFormat('M j') }}</td>
                                <td class="p-1.5">{{ $review->product?->localized_name }}</td>
                                <td class="p-1.5 whitespace-nowrap">{{ str_repeat('★', $review->rating) }}</td>
                                <td class="p-1.5">{{ $review->body ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            @endif
        </section>

        <p class="text-[11px] text-stone-500 leading-relaxed">{{ __('reports.rules') }}</p>

        <footer class="grid grid-cols-2 gap-10 pt-8 text-sm">
            <div><div class="border-b border-stone-500 h-10"></div><p class="mt-1 text-stone-600">{{ __('reports.prepared_by') }}: {{ auth()->user()->name }}</p></div>
            <div><div class="border-b border-stone-500 h-10"></div><p class="mt-1 text-stone-600">{{ __('reports.noted_by') }}</p></div>
        </footer>
    </main>

    @if(request()->boolean('autoprint'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
