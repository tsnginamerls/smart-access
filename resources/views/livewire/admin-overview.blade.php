<div>
    @php
        $hour = now()->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $firstName = explode(' ', auth()->user()->name)[0];
    @endphp

    {{-- Page header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl font-bold text-stone-900">{{ $greeting }}, {{ $firstName }}</h2>
            <p class="text-sm text-stone-400 mt-0.5">{{ now()->format('l, F j, Y') }} · Smart Market overview</p>
        </div>
        <div class="flex gap-2 shrink-0">
            <a href="{{ route('admin.sellers') }}"
               class="inline-flex items-center gap-1.5 bg-orange-500 hover:bg-orange-600 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Review Sellers
            </a>
            <a href="{{ route('admin.analytics') }}"
               class="inline-flex items-center gap-1.5 bg-white hover:bg-stone-50 text-stone-700 text-xs font-semibold px-3.5 py-2 rounded-xl border border-stone-200 transition-colors shadow-sm">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                Analytics
            </a>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mb-5">

        {{-- Revenue --}}
        <a href="{{ route('admin.analytics') }}"
           class="col-span-2 xl:col-span-1 bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-md hover:border-orange-200 transition-all cursor-pointer">
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Revenue</p>
                <div class="w-8 h-8 bg-orange-50 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5">₱{{ number_format($stats['total_revenue'], 0) }}</p>
            <p class="text-xs text-stone-400">{{ number_format($stats['completed_orders']) }} completed orders</p>
        </a>

        {{-- Orders --}}
        <a href="{{ route('admin.analytics') }}"
           class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-md hover:border-orange-200 transition-all cursor-pointer">
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Orders</p>
                <div class="w-8 h-8 bg-blue-50 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5">{{ number_format($stats['total_orders']) }}</p>
            @if($stats['pending_orders'] > 0)
                <span class="text-xs font-medium text-amber-700 bg-amber-50 border border-amber-100 rounded-md px-1.5 py-0.5">{{ $stats['pending_orders'] }} pending</span>
            @else
                <p class="text-xs text-stone-400">All fulfilled</p>
            @endif
        </a>

        {{-- Sellers --}}
        <a href="{{ route('admin.sellers') }}"
           class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-md hover:border-orange-200 transition-all cursor-pointer">
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Sellers</p>
                <div class="w-8 h-8 bg-violet-50 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-violet-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5">{{ number_format($stats['total_sellers']) }}</p>
            <div class="flex flex-wrap gap-1">
                <span class="text-xs font-medium text-emerald-700 bg-emerald-50 border border-emerald-100 rounded-md px-1.5 py-0.5">{{ $stats['verified_sellers'] }} verified</span>
                @if($stats['pending_sellers'] > 0)
                    <span class="text-xs font-medium text-orange-700 bg-orange-50 border border-orange-100 rounded-md px-1.5 py-0.5 animate-pulse">{{ $stats['pending_sellers'] }} pending</span>
                @endif
            </div>
        </a>

        {{-- Buyers --}}
        <a href="{{ route('admin.analytics') }}"
           class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm hover:shadow-md hover:border-orange-200 transition-all cursor-pointer">
            <div class="flex items-start justify-between gap-2 mb-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-stone-400">Buyers</p>
                <div class="w-8 h-8 bg-emerald-50 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-black text-stone-900 leading-none mb-1.5">{{ number_format($stats['total_buyers']) }}</p>
            <p class="text-xs text-stone-400">{{ number_format($stats['total_products']) }} products listed</p>
        </a>
    </div>

    {{-- Bottom row --}}
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-5">

        {{-- Community Impact --}}
        <div class="lg:col-span-2 bg-stone-900 rounded-2xl p-5">
            <div class="flex items-center gap-2 mb-5">
                <svg class="w-3.5 h-3.5 text-orange-400" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
                <p class="text-xs font-bold uppercase tracking-widest text-orange-400">Community Impact</p>
            </div>
            <dl class="space-y-0">
                <div class="flex items-center justify-between py-3 border-b border-stone-800">
                    <dt class="text-sm text-stone-400">Families Supported</dt>
                    <dd class="text-lg font-black text-white">{{ number_format($impact['families']) }}</dd>
                </div>
                <div class="flex items-center justify-between py-3 border-b border-stone-800">
                    <dt class="text-sm text-stone-400">Total Earnings</dt>
                    <dd class="text-lg font-black text-orange-400">₱{{ number_format($impact['earnings'], 0) }}</dd>
                </div>
                <div class="flex items-center justify-between py-3">
                    <dt class="text-sm text-stone-400">Orders Completed</dt>
                    <dd class="text-lg font-black text-white">{{ number_format($impact['orders']) }}</dd>
                </div>
            </dl>
        </div>

        {{-- Pending Sellers --}}
        <div class="lg:col-span-3 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-stone-100 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h3 class="font-semibold text-sm text-stone-800">Awaiting Verification</h3>
                    @if(!$recentSellers->isEmpty())
                        <span class="bg-orange-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none">{{ $recentSellers->count() }}</span>
                    @endif
                </div>
                <a href="{{ route('admin.sellers') }}" class="text-xs font-semibold text-orange-500 hover:text-orange-600 transition-colors">View all →</a>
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
                            <div class="w-8 h-8 rounded-full bg-stone-100 flex items-center justify-center text-stone-700 font-bold text-xs shrink-0">
                                {{ strtoupper(substr($seller->user->name, 0, 1)) }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-stone-800 truncate">{{ $seller->user->name }}</p>
                                <p class="text-xs text-stone-400 truncate">
                                    {{ $seller->business_name ?? 'No business name' }}
                                    @if($seller->user->barangay) · {{ $seller->user->barangay->name }}@endif
                                </p>
                            </div>
                            <p class="text-xs text-stone-400 shrink-0 hidden sm:block">{{ $seller->created_at->format('M d') }}</p>
                            <a href="{{ route('admin.sellers') }}"
                               class="shrink-0 bg-stone-900 hover:bg-stone-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition-colors">
                                Review
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
