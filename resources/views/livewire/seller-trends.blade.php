<div class="space-y-6">

    {{-- Earnings Summary Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 bg-orange-100 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-xs text-stone-400 uppercase font-semibold tracking-wide mb-1">{{ __('seller.all_time_revenue') }}</p>
            <p class="text-2xl font-bold text-orange-600">₱{{ number_format($allTimeRevenue, 2) }}</p>
            <p class="text-xs text-stone-400 mt-1.5">{{ __('seller.completed_orders_count', ['count' => $completedOrders]) }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 bg-green-100 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </div>
            </div>
            <p class="text-xs text-stone-400 uppercase font-semibold tracking-wide mb-1">{{ __('seller.this_month') }}</p>
            <p class="text-2xl font-bold text-green-600">₱{{ number_format($thisMonthRevenue, 2) }}</p>
            <p class="text-xs text-stone-400 mt-1.5">{{ now()->format('F Y') }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 bg-yellow-100 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="text-xs text-stone-400 uppercase font-semibold tracking-wide mb-1">{{ __('seller.pending_earnings') }}</p>
            <p class="text-2xl font-bold text-yellow-600">₱{{ number_format($pendingRevenue, 2) }}</p>
            <p class="text-xs text-stone-400 mt-1.5">{{ __('seller.from_active_orders') }}</p>
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
            <div class="flex items-start justify-between mb-3">
                <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-stone-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
            </div>
            <p class="text-xs text-stone-400 uppercase font-semibold tracking-wide mb-1">{{ __('seller.total_orders') }}</p>
            <p class="text-2xl font-bold text-stone-800">{{ $totalOrders }}</p>
            @php $rate = $totalOrders > 0 ? round($completedOrders / $totalOrders * 100) : 0; @endphp
            <p class="text-xs text-stone-400 mt-1.5">{{ __('seller.completion_rate', ['rate' => $rate]) }}</p>
        </div>

    </div>

    {{-- Growth Score --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 bg-stone-50 border-b border-stone-100">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-orange-100 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <h2 class="font-bold text-stone-800">{{ __('seller.growth_score_heading') }}</h2>
            </div>
            <div class="relative w-16 h-16 shrink-0" x-data x-init="window.animateGrowthRing($el, {{ $growthScore }})">
                <svg class="w-16 h-16 -rotate-90" viewBox="0 0 80 80">
                    <circle cx="40" cy="40" r="34" fill="none" stroke="#e7e5e4" stroke-width="8"/>
                    <circle class="growth-ring-progress" cx="40" cy="40" r="34" fill="none" stroke="#dc2626" stroke-width="8"
                            stroke-linecap="round" stroke-dasharray="0 213.6" style="transition: stroke .3s linear"/>
                </svg>
                <span class="growth-ring-value absolute inset-0 flex items-center justify-center text-base font-bold text-stone-700">0</span>
            </div>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-stone-50 border border-stone-100 rounded-xl p-4 text-center">
                    <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                        <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-sm font-bold text-stone-800 mb-1">{{ __('seller.growth_completion_label') }}</p>
                    <p class="text-xs text-stone-500">{{ __('seller.growth_completion_desc') }}</p>
                </div>
                <div class="bg-stone-50 border border-stone-100 rounded-xl p-4 text-center">
                    <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                        <svg class="w-4 h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    </div>
                    <p class="text-sm font-bold text-stone-800 mb-1">{{ __('seller.growth_ratings_label') }}</p>
                    <p class="text-xs text-stone-500">{{ __('seller.growth_ratings_desc') }}</p>
                </div>
                <div class="bg-stone-50 border border-stone-100 rounded-xl p-4 text-center">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center mx-auto mb-2">
                        <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <p class="text-sm font-bold text-stone-800 mb-1">{{ __('seller.growth_revenue_label') }}</p>
                    <p class="text-xs text-stone-500">{{ __('seller.growth_revenue_desc') }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Top Products --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-stone-50">
            <div class="w-8 h-8 bg-orange-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
            </div>
            <h2 class="font-bold text-stone-800">{{ __('seller.best_selling_products') }}</h2>
        </div>
        @if($topProducts->isEmpty())
            <div class="py-12 text-center">
                <div class="w-12 h-12 bg-stone-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
                <p class="text-stone-400 text-sm font-medium">{{ __('seller.no_sales_data') }}</p>
                <p class="text-stone-300 text-xs mt-1">{{ __('seller.sales_will_appear') }}</p>
            </div>
        @else
            <div class="divide-y divide-stone-100">
                @foreach($topProducts as $i => $item)
                    <div class="px-5 py-3.5 flex items-center gap-4">
                        <span class="w-7 h-7 rounded-full {{ $i === 0 ? 'bg-orange-500 text-white' : ($i === 1 ? 'bg-stone-300 text-stone-700' : ($i === 2 ? 'bg-orange-200 text-orange-700' : 'bg-stone-100 text-stone-500')) }} text-xs font-bold flex items-center justify-center shrink-0">{{ $i+1 }}</span>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-stone-800 text-sm truncate">{{ $item->product?->name_en ?? '—' }}</p>
                            <p class="text-xs text-stone-400">{{ __('seller.units_sold', ['count' => number_format($item->total_sold)]) }}</p>
                        </div>
                        <span class="font-bold text-orange-600 text-sm shrink-0">₱{{ number_format($item->revenue, 2) }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Monthly Revenue Chart --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-stone-50">
            <div class="w-8 h-8 bg-orange-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <h2 class="font-bold text-stone-800">{{ __('seller.monthly_revenue_trend') }}</h2>
        </div>
        @if($monthlyRevenue->isEmpty())
            <div class="py-12 text-center">
                <div class="w-12 h-12 bg-stone-100 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
                <p class="text-stone-400 text-sm font-medium">{{ __('seller.no_completed_orders') }}</p>
                <p class="text-stone-300 text-xs mt-1">{{ __('seller.revenue_chart_hint') }}</p>
            </div>
        @else
            <div class="px-6 pt-5 pb-6 overflow-x-auto">
                @php $maxRevenue = $monthlyRevenue->max('revenue') ?: 1; @endphp
                <div class="flex items-end gap-2 h-36 min-w-[300px]">
                    @foreach($monthlyRevenue as $row)
                        <div class="flex-1 flex flex-col items-center gap-1.5 group min-w-[24px]">
                            <span class="text-[10px] text-stone-400 font-medium opacity-100 [@media(hover:hover)]:opacity-0 [@media(hover:hover)]:group-hover:opacity-100 transition-opacity whitespace-nowrap">₱{{ number_format($row->revenue/1000, 1) }}k</span>
                            <div class="w-full bg-gradient-to-t from-orange-600 to-orange-400 rounded-t-lg transition-all hover:from-orange-700 hover:to-orange-500"
                                 style="height: {{ max(4, ($row->revenue / $maxRevenue) * 100) }}px"></div>
                            <span class="text-[10px] text-stone-400 font-medium">{{ \Carbon\Carbon::parse($row->month . '-01')->format('M') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Low Stock Alert --}}
    @if($lowStock->isNotEmpty())
        <div class="bg-red-50 border border-red-200 rounded-2xl overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-4 border-b border-red-100 bg-red-100/50">
                <div class="w-8 h-8 bg-red-200 rounded-xl flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <h2 class="font-bold text-red-700">{{ __('seller.low_stock_alert') }}</h2>
            </div>
            <div class="divide-y divide-red-100">
                @foreach($lowStock as $product)
                    <div class="flex items-center justify-between px-5 py-3.5 text-sm">
                        <a href="{{ route('seller.products.edit', $product) }}" class="text-stone-700 hover:text-orange-600 font-medium hover:underline transition-colors">{{ $product->name_en }}</a>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-xs px-2.5 py-1 rounded-lg {{ $product->stock === 0 ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-700' }}">
                            {{ $product->stock === 0 ? __('seller.out_of_stock') : __('seller.n_left', ['count' => $product->stock]) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
