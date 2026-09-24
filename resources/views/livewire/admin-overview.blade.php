<div>
    @php
        $hour = now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', auth()->user()->name)[0];
    @endphp

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-3xl px-6 py-7 sm:px-8 sm:py-8 mb-6"
         style="background: linear-gradient(135deg, #1c1917 0%, #292524 55%, #431407 100%);">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-orange-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-20 left-1/3 w-72 h-72 bg-orange-600/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-start lg:justify-between gap-6">
            <div>
                <p class="text-orange-300 text-[11px] font-bold uppercase tracking-[0.18em] mb-2">Smart Market Overview</p>
                <h1 class="text-2xl sm:text-[1.75rem] font-bold text-white tracking-tight leading-tight">{{ $greeting }}, {{ $firstName }}</h1>
                <p class="text-sm text-stone-400 mt-1">{{ now()->format('l, F j, Y') }}</p>

                <div class="flex gap-2 mt-5">
                    <a href="{{ route('admin.sellers') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition-colors shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Review Sellers
                    </a>
                    <a href="{{ route('admin.analytics') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 bg-white/10 hover:bg-white/15 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Analytics
                    </a>
                </div>
            </div>

            {{-- 7-day revenue trend --}}
            <div class="w-full lg:w-80 shrink-0">
                <div class="flex items-baseline justify-between mb-2">
                    <p class="text-orange-300 text-[11px] font-bold uppercase tracking-[0.18em]">Last 7 Days</p>
                    <p class="text-lg font-bold text-white tabular-nums" data-count-target="{{ $revenueTrend->sum('revenue') }}" data-count-prefix="₱">₱0</p>
                </div>
                <div style="height: 84px;">
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-5">

        {{-- Revenue --}}
        <a href="{{ route('admin.analytics') }}" wire:navigate
           class="col-span-2 xl:col-span-1 relative bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-lg hover:shadow-orange-100 hover:border-orange-200 hover:-translate-y-0.5 transition-all cursor-pointer overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 bg-orange-500"></div>
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Revenue</p>
                <div class="w-8 h-8 bg-orange-50 ring-1 ring-orange-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5" data-count-target="{{ $stats['total_revenue'] }}" data-count-prefix="₱">₱0</p>
            <p class="text-xs text-stone-400">{{ number_format($stats['completed_orders']) }} completed orders</p>
        </a>

        {{-- Orders --}}
        <a href="{{ route('admin.analytics') }}" wire:navigate
           class="relative bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-lg hover:shadow-blue-100 hover:border-blue-200 hover:-translate-y-0.5 transition-all cursor-pointer overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 bg-blue-500"></div>
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Orders</p>
                <div class="w-8 h-8 bg-blue-50 ring-1 ring-blue-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5" data-count-target="{{ $stats['total_orders'] }}">0</p>
            @if($stats['pending_orders'] > 0)
                <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-100 rounded-md px-1.5 py-0.5">{{ $stats['pending_orders'] }} pending</span>
            @else
                <p class="text-xs text-stone-400">All fulfilled</p>
            @endif
        </a>

        {{-- Sellers --}}
        <a href="{{ route('admin.sellers') }}" wire:navigate
           class="relative bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-lg hover:shadow-violet-100 hover:border-violet-200 hover:-translate-y-0.5 transition-all cursor-pointer overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 bg-violet-500"></div>
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Sellers</p>
                <div class="w-8 h-8 bg-violet-50 ring-1 ring-violet-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5" data-count-target="{{ $stats['total_sellers'] }}">0</p>
            <div class="flex flex-wrap gap-1">
                <span class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-md px-1.5 py-0.5">{{ $stats['verified_sellers'] }} verified</span>
                @if($stats['pending_sellers'] > 0)
                    <span class="text-xs font-medium text-orange-700 bg-orange-50 border border-orange-100 rounded-md px-1.5 py-0.5 animate-pulse">{{ $stats['pending_sellers'] }} pending</span>
                @endif
            </div>
        </a>

        {{-- Buyers --}}
        <a href="{{ route('admin.analytics') }}" wire:navigate
           class="relative bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-lg hover:shadow-emerald-100 hover:border-emerald-200 hover:-translate-y-0.5 transition-all cursor-pointer overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 bg-emerald-500"></div>
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Buyers</p>
                <div class="w-8 h-8 bg-emerald-50 ring-1 ring-emerald-100 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5" data-count-target="{{ $stats['total_buyers'] }}">0</p>
            <p class="text-xs text-stone-400">{{ number_format($stats['total_products']) }} products listed</p>
        </a>
    </div>

    {{-- Bottom row --}}
    <div class="grid grid-cols-1 gap-5">

        {{-- Pending Sellers --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h3 class="font-semibold text-sm text-stone-800">Awaiting Verification</h3>
                    @if(!$recentSellers->isEmpty())
                        <span class="bg-orange-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none">{{ $recentSellers->count() }}</span>
                    @endif
                </div>
                <a href="{{ route('admin.sellers') }}" wire:navigate class="text-xs font-semibold text-orange-500 hover:text-orange-600 transition-colors">View all →</a>
            </div>

            @if($recentSellers->isEmpty())
                <div class="py-12 flex flex-col items-center text-center">
                    <div class="w-11 h-11 bg-emerald-50 rounded-full flex items-center justify-center mb-3">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-700">All caught up!</p>
                    <p class="text-xs text-stone-400 mt-0.5">No sellers waiting for approval.</p>
                </div>
            @else
                <ul class="divide-y divide-stone-100">
                    @foreach($recentSellers as $seller)
                        <li class="px-5 py-3 flex items-center gap-3 hover:bg-stone-50/70 transition-colors">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-xs shrink-0">
                                {{ strtoupper(substr($seller->user->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-stone-800 truncate">{{ $seller->user->name }}</p>
                                <p class="text-xs text-stone-400 truncate">
                                    {{ $seller->business_name ?? 'No business name' }}
                                </p>
                            </div>
                            <p class="text-xs text-stone-400 shrink-0 hidden sm:block">{{ $seller->created_at->format('M d') }}</p>
                            <a href="{{ route('admin.sellers') }}" wire:navigate
                               class="shrink-0 bg-stone-900 hover:bg-stone-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                Review
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Chart.js — hero revenue trend sparkline. livewire:navigated (not
         window 'load') so this also re-initializes after a wire:navigate
         soft transition — the sidebar nav uses wire:navigate, which never
         fires a fresh 'load' event. Chart.getChart(...)?.destroy() guards
         against "canvas already in use" if morphdom ever reuses the same
         canvas element instead of creating a fresh one. --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    document.addEventListener('livewire:navigated', function () {
        const ctx = document.getElementById('revenueTrendChart');
        if (!ctx) return;
        Chart.getChart(ctx)?.destroy();
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: {!! json_encode($revenueTrend->pluck('label')->values()) !!},
                datasets: [{
                    data: {!! json_encode($revenueTrend->pluck('revenue')->values()) !!},
                    borderColor: '#fb923c',
                    backgroundColor: 'rgba(251,146,60,0.15)',
                    borderWidth: 2,
                    pointBackgroundColor: '#fb923c',
                    pointBorderColor: '#1c1917',
                    pointRadius: 3,
                    pointHoverRadius: 5,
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
                        padding: 8,
                        cornerRadius: 8,
                        displayColors: false,
                        callbacks: {
                            label: ctx => '₱' + ctx.parsed.y.toLocaleString('en-PH', {minimumFractionDigits: 2})
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#a8a29e', font: { size: 10 } } },
                    y: { display: false, beginAtZero: true }
                }
            }
        });
    });
    </script>
</div>
