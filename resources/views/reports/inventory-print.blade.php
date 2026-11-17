{{-- Printable Inventory register (Admin → Inventory → Print). --}}
@php $site = \App\Models\SiteSetting::current(); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory — Seller Records — {{ $site->site_name }}</title>
    @include('partials.app-icons')
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            table { font-size: 9.5px; }
            th, td { padding: 3px 5px !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-stone-100 text-stone-800 font-sans antialiased">
    <div class="no-print sticky top-0 z-10 bg-stone-900 text-white px-4 py-3 flex items-center gap-3">
        <span class="text-sm font-semibold flex-1">Inventory — Seller Records</span>
        <button type="button" onclick="window.print()" class="min-h-[44px] px-4 rounded-xl bg-white text-stone-900 text-sm font-bold">🖨️ Print</button>
    </div>

    <main class="max-w-7xl mx-auto bg-white p-6 my-4 print:my-0 print:p-0 rounded-2xl print:rounded-none">
        <header class="flex items-start gap-4 border-b-2 border-stone-800 pb-4 mb-4">
            <img src="{{ $site->logo_path ? $site->logoUrl() : brand_asset('images/logo.png') }}" alt="" class="w-14 h-14 rounded-full object-cover">
            <div class="flex-1">
                <p class="text-xs uppercase tracking-widest text-stone-500">{{ $site->site_name }}</p>
                <h1 class="text-xl font-bold">Inventory — Seller Verification &amp; Accreditation Records</h1>
                <p class="text-sm text-stone-600">{{ ucfirst($status) }} sellers · {{ $municipality ?? 'All towns' }} · {{ $records->count() }} record(s)</p>
            </div>
            <p class="text-xs text-stone-500 text-right">Generated {{ now()->format('M j, Y g:i A') }}<br>by {{ auth()->user()->name }}</p>
        </header>

        <div class="overflow-x-auto">
            <table class="w-full text-xs border border-stone-300">
                <thead class="bg-stone-100">
                    <tr class="text-left">
                        <th class="p-2 border border-stone-300">#</th>
                        <th class="p-2 border border-stone-300">Stall / owner</th>
                        <th class="p-2 border border-stone-300">Town</th>
                        <th class="p-2 border border-stone-300">Status</th>
                        <th class="p-2 border border-stone-300">Verified</th>
                        <th class="p-2 border border-stone-300">ID</th>
                        <th class="p-2 border border-stone-300">Face</th>
                        <th class="p-2 border border-stone-300">DTI</th>
                        <th class="p-2 border border-stone-300">Sanitary</th>
                        <th class="p-2 border border-stone-300">Brgy. clearance</th>
                        <th class="p-2 border border-stone-300">ID + selfie</th>
                        <th class="p-2 border border-stone-300 text-right">Live products</th>
                        <th class="p-2 border border-stone-300 text-right">Units</th>
                        <th class="p-2 border border-stone-300 text-right">Low / out</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $i => $r)
                        @php $d = $r['documents']; @endphp
                        <tr>
                            <td class="p-2 border border-stone-300">{{ $i + 1 }}</td>
                            <td class="p-2 border border-stone-300"><strong>{{ $r['seller']->business_name }}</strong><br>{{ $r['owner'] }}</td>
                            <td class="p-2 border border-stone-300">{{ $r['town'] }}</td>
                            <td class="p-2 border border-stone-300">{{ ucfirst($r['status']) }}{{ $r['account'] !== 'active' ? ' (' . $r['account'] . ')' : '' }}</td>
                            <td class="p-2 border border-stone-300">{{ $r['verified_at']?->format('M j, Y') ?? '—' }}{{ $r['verified_by'] ? ' · ' . $r['verified_by'] : '' }}</td>
                            <td class="p-2 border border-stone-300">{{ $r['id_type'] }}<br>{{ $r['id_number'] }}</td>
                            <td class="p-2 border border-stone-300">{{ $r['face'] ? str_replace('_', ' ', $r['face']) : '—' }}</td>
                            @foreach($r['accreditation'] as $doc)
                                <td class="p-2 border border-stone-300 text-center {{ in_array($doc['status'], ['expired', 'missing'], true) ? 'font-bold' : '' }}">
                                    {{ ['missing' => '✘ Missing', 'pending' => 'For review', 'no_expiry' => '✔', 'valid' => '✔ Valid', 'expiring' => 'Expiring', 'expired' => 'EXPIRED'][$doc['status']] }}
                                    @if($doc['expires_at'])<br><span class="text-stone-500">{{ $doc['expires_at']->format('M j, Y') }}</span>@endif
                                </td>
                            @endforeach
                            <td class="p-2 border border-stone-300 text-center">{{ $d['Government ID (front)'] && $d['Government ID (back)'] && $d['Selfie'] ? '✔' : '✘' }}</td>
                            <td class="p-2 border border-stone-300 text-right">{{ $r['live_products'] }}</td>
                            <td class="p-2 border border-stone-300 text-right">{{ number_format($r['stock_units']) }}</td>
                            <td class="p-2 border border-stone-300 text-right">{{ $r['low_stock'] }} / {{ $r['out_of_stock'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="p-4 text-center text-stone-500">No records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="grid grid-cols-2 gap-10 mt-12 text-sm">
            <div><div class="border-b border-stone-500 h-10"></div><p class="mt-1 text-stone-600">Prepared by: {{ auth()->user()->name }}</p></div>
            <div><div class="border-b border-stone-500 h-10"></div><p class="mt-1 text-stone-600">Noted by</p></div>
        </footer>
    </main>

    @if(request()->boolean('autoprint'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>
