<div>
    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
        @foreach([
            ['Verified Sellers', $stats['verified_sellers'], '', 'bg-emerald-50', 'text-emerald-500', '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>'],
            ['Total Buyers',     $stats['total_buyers'],     '', 'bg-blue-50',    'text-blue-500',    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>'],
            ['Completed Orders', $stats['completed_orders'], '', 'bg-violet-50',  'text-violet-500',  '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>'],
            ['Total Revenue',    $stats['total_revenue'],    '₱', 'bg-orange-50',  'text-orange-500',  'peso'],
        ] as [$label, $value, $prefix, $iconBg, $iconColor, $iconPath])
            @php
                $shown = $prefix . number_format((float) $value, 0);
                // Longer figures (e.g. ₱1,234,567) step down a size so they
                // never wrap inside a half-width phone card.
                $valueSize = mb_strlen($shown) > 8 ? 'text-lg sm:text-2xl' : 'text-xl sm:text-2xl';
            @endphp
            <div class="bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 shadow-sm flex flex-col min-w-0">
                {{-- Icon on its own row: a long label can wrap without pushing it out of the card. --}}
                <div class="w-8 h-8 {{ $iconBg }} rounded-lg flex items-center justify-center shrink-0 mb-3">
                    @if($iconPath === 'peso')
                        <x-icons.peso class="w-4 h-4 {{ $iconColor }}" />
                    @else
                        <svg class="w-4 h-4 {{ $iconColor }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $iconPath !!}</svg>
                    @endif
                </div>
                <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-stone-400 leading-tight">{{ $label }}</p>
                {{-- mt-auto lines the values up across a row even when one label takes two lines. --}}
                <p class="mt-auto pt-2 {{ $valueSize }} font-black text-stone-900 leading-none whitespace-nowrap tabular-nums"
                   title="{{ $shown }}"
                   data-count-target="{{ $value }}" data-count-prefix="{{ $prefix }}">{{ $shown }}</p>
            </div>
        @endforeach
    </div>

    {{-- Revenue Timeline Chart --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5 mb-4">
        <div class="flex flex-col sm:flex-row sm:justify-between gap-2 sm:gap-4 mb-5">
            <div class="min-w-0">
                <h2 class="font-semibold text-stone-800 text-sm">Revenue Timeline</h2>
                <p class="text-xs text-stone-400 mt-0.5">Monthly revenue from completed orders (last 6 months)</p>
            </div>
            <div class="sm:text-right shrink-0">
                <p class="text-lg font-black text-orange-600 whitespace-nowrap tabular-nums">₱{{ number_format($stats['total_revenue'], 0) }}</p>
                <p class="text-xs text-stone-400">All-time revenue</p>
            </div>
        </div>
        <div class="h-48">
            <canvas id="revenueChart"></canvas>
        </div>
    </div>

    {{-- Charts row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">

        {{-- Top Products bar chart --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="mb-5">
                <h2 class="font-semibold text-stone-800 text-sm">Top Products by Units Sold</h2>
                <p class="text-xs text-stone-400 mt-0.5">Best-performing products this period</p>
            </div>
            @if($topProducts->isEmpty())
                <div class="h-48 flex flex-col items-center justify-center text-center">
                    <div class="w-10 h-10 bg-stone-100 rounded-full flex items-center justify-center mb-3">
                        <svg class="w-5 h-5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    </div>
                    <p class="text-sm font-medium text-stone-500">No sales data yet</p>
                    <p class="text-xs text-stone-400 mt-0.5">Charts will appear once orders come in</p>
                </div>
            @else
                <div class="h-52">
                    <canvas id="topProductsChart"></canvas>
                </div>
            @endif
        </div>

        {{-- Seller status doughnut --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="mb-5">
                <h2 class="font-semibold text-stone-800 text-sm">Seller Breakdown</h2>
                <p class="text-xs text-stone-400 mt-0.5">Verification status</p>
            </div>
            <div class="h-36 flex items-center justify-center">
                <canvas id="sellerStatusChart"></canvas>
            </div>
            <div class="flex items-center justify-center gap-5 mt-5">
                <div class="flex items-center gap-1.5">
                    <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                    <span class="text-xs text-stone-600">Verified <span class="font-bold">({{ $stats['verified_sellers'] ?? 0 }})</span></span>
                </div>
                <div class="flex items-center gap-1.5">
                    <div class="w-2 h-2 rounded-full bg-orange-400"></div>
                    <span class="text-xs text-stone-600">Pending <span class="font-bold">({{ $stats['pending_sellers'] ?? 0 }})</span></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Products Ranking table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100">
            <h2 class="font-semibold text-stone-800 text-sm">Top 10 Products Ranking</h2>
            <p class="text-xs text-stone-400 mt-0.5">Ranked by total units sold</p>
        </div>
        @if($topProducts->isEmpty())
            <div class="py-12 text-center">
                <p class="text-sm text-stone-400">No product sales data available yet.</p>
            </div>
        @else
            @php $maxSold = $topProducts->first()->total_sold ?? 1; @endphp
            <div class="divide-y divide-stone-100">
                @foreach($topProducts as $i => $item)
                    <div class="px-5 py-3.5 flex items-center gap-4 hover:bg-stone-50/60 transition-colors">
                        <div class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black shrink-0
                            {{ $i === 0 ? 'bg-amber-100 text-amber-700'
                             : ($i === 1 ? 'bg-stone-100 text-stone-600'
                             : ($i === 2 ? 'bg-orange-100 text-orange-600'
                                         : 'bg-stone-50 text-stone-400')) }}">
                            {{ $i + 1 }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-stone-800 text-sm truncate">{{ $item->product?->name_en ?? '—' }}</p>
                            <div class="mt-1.5 h-1 bg-stone-100 rounded-full overflow-hidden">
                                <div class="h-full bg-orange-500 rounded-full transition-all"
                                     style="width: {{ $maxSold > 0 ? round(($item->total_sold / $maxSold) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-sm font-bold text-stone-800">{{ number_format($item->total_sold) }} <span class="text-xs font-normal text-stone-400">sold</span></p>
                            <p class="text-xs font-semibold text-orange-600">₱{{ number_format($item->revenue, 2) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Chart.js --}}
    @if(!$topProducts->isEmpty() || $revenueTimeline->sum('revenue') > 0)
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
        <script>
        // livewire:navigated (not window 'load') so these charts also
        // re-initialize after a wire:navigate soft transition, not just a
        // hard page load — the sidebar nav uses wire:navigate, which never
        // fires a fresh 'load' event. Chart.getChart(...)?.destroy() guards
        // against "canvas already in use" if morphdom ever reuses the same
        // canvas element instead of creating a fresh one.
        document.addEventListener('livewire:navigated', function () {
            // Charts are staggered (0ms / 180ms / 360ms) purely for a nicer
            // "entering one after another" reveal on first load — each still
            // uses Chart.js's own default draw-in animation individually.
            const revCtx = document.getElementById('revenueChart');
            if (revCtx) {
                Chart.getChart(revCtx)?.destroy();
                setTimeout(() => new Chart(revCtx, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($revenueTimeline->pluck('label')->values()) !!},
                        datasets: [{
                            label: 'Revenue (₱)',
                            data: {!! json_encode($revenueTimeline->pluck('revenue')->values()) !!},
                            borderColor: '#f97316',
                            backgroundColor: 'rgba(249,115,22,0.08)',
                            borderWidth: 2.5,
                            pointBackgroundColor: '#f97316',
                            pointRadius: 4,
                            pointHoverRadius: 6,
                            fill: true,
                            tension: 0.4,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0c0a09',
                                padding: 10,
                                cornerRadius: 8,
                                titleColor: '#a8a29e',
                                bodyColor: '#fff',
                                callbacks: {
                                    label: ctx => '₱' + ctx.parsed.y.toLocaleString('en-PH', {minimumFractionDigits: 2})
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: '#a8a29e', font: { size: 11 } } },
                            y: {
                                grid: { color: '#f5f5f4' },
                                ticks: {
                                    color: '#a8a29e',
                                    font: { size: 11 },
                                    callback: v => '₱' + v.toLocaleString()
                                },
                                beginAtZero: true
                            }
                        }
                    }
                }), 0);
            }

            const barCtx = document.getElementById('topProductsChart');
            if (barCtx) {
                Chart.getChart(barCtx)?.destroy();
                setTimeout(() => new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($topProducts->take(7)->pluck('product.name_en')->map(fn($n) => strlen($n ?? '') > 18 ? substr($n, 0, 18).'…' : ($n ?? 'Unknown'))->values()) !!},
                        datasets: [{
                            label: 'Units Sold',
                            data: {!! json_encode($topProducts->take(7)->pluck('total_sold')->values()) !!},
                            backgroundColor: 'rgba(249,115,22,0.85)',
                            borderRadius: 6,
                            borderSkipped: false,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0c0a09',
                                padding: 10,
                                cornerRadius: 8,
                                titleColor: '#a8a29e',
                                bodyColor: '#fff',
                                bodyFont: { weight: '700' },
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: '#a8a29e', font: { size: 11 } } },
                            y: { grid: { color: '#f5f5f4' }, ticks: { color: '#a8a29e', font: { size: 11 } }, beginAtZero: true }
                        }
                    }
                }), 180);
            }

            const dCtx = document.getElementById('sellerStatusChart');
            if (dCtx) {
                const v = {{ $stats['verified_sellers'] ?? 0 }};
                const p = {{ $stats['pending_sellers'] ?? 0 }};
                Chart.getChart(dCtx)?.destroy();
                setTimeout(() => new Chart(dCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Verified', 'Pending'],
                        datasets: [{
                            data: [v, p || (v === 0 ? 1 : 0)],
                            backgroundColor: ['#10b981', '#f97316'],
                            borderColor: '#fff',
                            borderWidth: 3,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0c0a09',
                                padding: 10,
                                cornerRadius: 8,
                                titleColor: '#a8a29e',
                                bodyColor: '#fff',
                            }
                        }
                    }
                }), 360);
            }
        });
        </script>
    @endif
</div>
