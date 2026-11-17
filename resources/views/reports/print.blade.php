{{-- Printable report (ReportController). A plain page with print styles —
     opened in a new tab; ?autoprint=1 opens the browser's print dialog. --}}
@php
    $site = \App\Models\SiteSetting::current();
    $t = fn (string $key, array $replace = []) => __('reports.' . $key, $replace, $loc);
@endphp
<!DOCTYPE html>
<html lang="{{ $loc ?? app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ $site->site_name }}</title>
    @include('partials.app-icons')
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .report-kpi, .report-splits > div { break-inside: avoid; border-color: #d6d3d1 !important; }
            .report-table { font-size: 10px; }
            .report-table th, .report-table td { padding: 3px 6px !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-800 font-sans antialiased">
    <div class="no-print sticky top-0 z-10 bg-stone-900 text-white px-4 py-3 flex items-center gap-3">
        <span class="text-sm font-semibold flex-1 truncate">{{ $title }}</span>
        <button type="button" onclick="window.print()" class="min-h-[44px] px-4 rounded-xl bg-white text-stone-900 text-sm font-bold">🖨️ {{ $t('print') }}</button>
    </div>

    <main class="max-w-6xl mx-auto bg-white p-6 sm:p-8 my-4 print:my-0 print:p-0 shadow-sm print:shadow-none rounded-2xl print:rounded-none">
        <header class="flex items-start gap-4 border-b-2 border-stone-800 pb-4 mb-5">
            <img src="{{ $site->logo_path ? $site->logoUrl() : brand_asset('images/logo.png') }}" alt="" class="w-14 h-14 rounded-full object-cover">
            <div class="flex-1 min-w-0">
                <p class="text-xs uppercase tracking-widest text-stone-500">{{ $site->site_name }} · {{ $site->tagline ?? 'Surigao del Sur' }}</p>
                <h1 class="text-xl font-bold text-stone-900">{{ $title }}</h1>
                <p class="text-sm text-stone-600">{{ $t('period') }}: {{ $periodLabel }}</p>
                @if($meta)<p class="text-sm text-stone-600">{{ $meta }}</p>@endif
            </div>
            <p class="text-xs text-stone-500 text-right">{{ $t('generated', ['date' => now()->translatedFormat('M j, Y g:i A'), 'name' => auth()->user()->name]) }}</p>
        </header>

        @include('partials.report-summary', ['summary' => $summary, 'loc' => $loc, 'admin' => $admin])

        <section class="mt-5 border border-stone-200 rounded-2xl overflow-hidden">
            @include('partials.report-table', ['table' => $table, 'loc' => $loc, 'limit' => null])
        </section>

        <p class="text-[11px] text-stone-500 mt-4 leading-relaxed">{{ $t('rules') }}</p>

        <footer class="grid grid-cols-2 gap-10 mt-12 text-sm">
            <div>
                <div class="border-b border-stone-500 h-10"></div>
                <p class="mt-1 text-stone-600">{{ $t('prepared_by') }}: {{ auth()->user()->name }}</p>
            </div>
            <div>
                <div class="border-b border-stone-500 h-10"></div>
                <p class="mt-1 text-stone-600">{{ $t('noted_by') }}</p>
            </div>
        </footer>
    </main>

    @if(request()->boolean('autoprint'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
