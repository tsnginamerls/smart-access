<div class="space-y-6">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-3xl px-6 py-8 sm:px-8 sm:py-9"
         style="background: linear-gradient(135deg, #1c1917 0%, #292524 55%, #431407 100%);">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-brand-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-16 left-1/4 w-64 h-64 bg-brand-600/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
            <div>
                <p class="text-brand-300 text-[11px] font-bold uppercase tracking-[0.18em] mb-2">{{ __('seller.dashboard_subtitle') }}</p>
                <h1 class="text-2xl sm:text-[1.75rem] font-bold text-white tracking-tight leading-tight">{{ $seller->business_name ?? auth()->user()->name }}</h1>
                <div class="flex items-center gap-2 mt-3">
                    @php
                        $capacityDot = ['available' => 'bg-success-400', 'limited' => 'bg-warning-400', 'unavailable' => 'bg-danger-400'][$capacityStatus] ?? 'bg-stone-400';
                    @endphp
                    <span class="inline-flex items-center gap-1.5 bg-white/10 text-white text-xs font-medium px-2.5 py-1 rounded-full">
                        <span class="w-1.5 h-1.5 rounded-full {{ $capacityDot }}"></span>
                        {{ __('seller.capacity_' . $capacityStatus) }}
                    </span>
                    @if($seller->lgu_verified)
                        <span class="inline-flex items-center gap-1 bg-success-500/15 text-success-300 text-xs font-medium px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            {{ __('seller.lgu_verified_badge') }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="text-left sm:text-right shrink-0">
                <p class="text-brand-300 text-[11px] font-bold uppercase tracking-[0.18em] mb-1">{{ __('seller.earnings_today') }}</p>
                <p class="text-3xl font-bold text-white tabular-nums"><x-ui.price :amount="$earnings['today']['amount']" /></p>
            </div>
        </div>
    </div>

    {{-- LGU Verification Banner --}}
    @if(! $seller->lgu_verified)
        <div class="bg-warning-50 border border-warning-300 rounded-2xl p-4 flex items-start gap-3">
            <span class="text-xl shrink-0 mt-0.5">⏳</span>
            <div>
                <p class="font-semibold text-warning-800 text-sm">{{ __('seller.awaiting_lgu_verification') }}</p>
                <p class="text-warning-700 text-xs mt-0.5">{{ __('seller.awaiting_lgu_verification_body') }}</p>
            </div>
        </div>
    @endif

    {{-- Quick Actions --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('seller.products.create') }}"
           class="flex flex-col items-center gap-2 bg-brand-600 hover:bg-brand-700 text-white rounded-2xl p-4 text-center transition-all active:scale-95 group shadow-sm shadow-brand-200">
            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center group-hover:bg-white/30 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.add_product') }}</span>
        </a>
        <a href="{{ route('seller.orders') }}"
           class="flex flex-col items-center gap-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-700 rounded-2xl p-4 text-center transition-all active:scale-95 group relative shadow-sm">
            <div class="w-10 h-10 bg-info-50 rounded-xl flex items-center justify-center group-hover:bg-info-100 transition-colors">
                <svg class="w-5 h-5 text-info-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.all_orders') }}</span>
            @if($inProgressCount > 0)
                <span class="absolute top-2 right-2 bg-info-600 text-white text-[11px] font-bold w-4 h-4 rounded-full flex items-center justify-center">{{ $inProgressCount > 9 ? '9+' : $inProgressCount }}</span>
            @endif
        </a>
        <a href="{{ route('seller.products') }}"
           class="flex flex-col items-center gap-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-700 rounded-2xl p-4 text-center transition-all active:scale-95 group shadow-sm">
            <div class="w-10 h-10 bg-purple-50 rounded-xl flex items-center justify-center group-hover:bg-purple-100 transition-colors">
                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.my_products') }}</span>
        </a>
        <a href="{{ route('seller.profile') }}"
           class="flex flex-col items-center gap-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-700 rounded-2xl p-4 text-center transition-all active:scale-95 group shadow-sm">
            <div class="w-10 h-10 bg-stone-100 rounded-xl flex items-center justify-center group-hover:bg-stone-200 transition-colors">
                <svg class="w-5 h-5 text-stone-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.my_profile') }}</span>
        </a>
    </div>

    {{-- Capacity Toggle --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-stone-800">{{ __('seller.production_capacity') }}</h2>
                <p class="text-sm text-stone-500 mt-0.5">{{ __('seller.production_capacity_sub') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach(['available' => ['🟢', __('seller.capacity_available'), 'border-success-500 bg-success-50 text-success-800'], 'limited' => ['🟡', __('seller.capacity_limited'), 'border-warning-500 bg-warning-50 text-warning-800'], 'unavailable' => ['🔴', __('seller.capacity_unavailable'), 'border-danger-400 bg-danger-50 text-danger-700']] as $value => [$icon, $label, $activeClass])
                    <button wire:click="$set('capacityStatus', '{{ $value }}')"
                            class="min-h-[44px] px-3.5 py-1.5 rounded-full text-sm font-medium border-2 transition-all active:scale-95
                                   {{ $capacityStatus === $value ? $activeClass : 'border-stone-200 text-stone-500 hover:border-stone-300 bg-white' }}">
                        {{ $icon }} {{ $label }}
                    </button>
                @endforeach
                <button wire:click="updateCapacity" wire:loading.attr="disabled" wire:loading.class="opacity-60"
                        class="min-h-[44px] px-4 py-1.5 bg-brand-600 text-white text-sm font-semibold rounded-full hover:bg-brand-700 active:scale-95 transition-all flex items-center gap-1.5">
                    <span wire:loading.remove wire:target="updateCapacity">{{ __('seller.save_button') }}</span>
                    <span wire:loading wire:target="updateCapacity" class="flex items-center gap-1.5">
                        <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        {{ __('seller.saving') }}
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Seller reputation (negative-review strikes) — details on /seller/reviews --}}
    <a href="{{ route('seller.reviews') }}" class="block rounded-2xl focus:outline-none focus:ring-2 focus:ring-brand-400">
        <x-seller.reputation-card :seller="$seller" compact />
    </a>

    {{-- Printable monthly report (SellerMonthlyReport) --}}
    <x-seller.monthly-report-card :seller="$seller" />

    {{-- Earnings — SellerAnalytics::earningsSummary(): completed orders only,
         dated by completion, no delivery fee (same rules as /seller/trends). --}}
    <div>
        <div class="flex items-end justify-between gap-3 mb-3">
            <h2 class="font-semibold text-stone-800">{{ __('seller.earnings_heading') }}</h2>
            <a href="{{ route('seller.trends') }}" class="sm-hit text-sm text-brand-600 hover:underline font-medium shrink-0">{{ __('seller.earnings_view_analytics') }}</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            @foreach([
                'today' => [__('seller.earnings_today'), 'bg-brand-500'],
                'week'  => [__('seller.earnings_this_week'), 'bg-info-500'],
                'month' => [__('seller.earnings_this_month'), 'bg-purple-500'],
                'all'   => [__('seller.earnings_all_time'), 'bg-success-500'],
            ] as $key => [$label, $dot])
                @php
                    $row = $earnings[$key];
                    $shown = '₱' . number_format($row['amount'], 2);
                    // Long figures step down a size so they never wrap on a phone.
                    $size = mb_strlen($shown) > 10 ? 'text-lg sm:text-2xl' : 'text-xl sm:text-2xl';
                    $range = match ($key) {
                        'today' => $row['to']->translatedFormat('M j'),
                        'week'  => $row['from']->isSameDay($row['to'])
                                        ? $row['to']->translatedFormat('M j')
                                        : $row['from']->translatedFormat('M j') . ' – ' . $row['to']->translatedFormat('M j'),
                        'month' => $row['to']->translatedFormat('F Y'),
                        'all'   => $row['from'] ? __('seller.earnings_since', ['date' => $row['from']->translatedFormat('M Y')]) : '',
                    };
                @endphp
                <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex flex-col min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full shrink-0 {{ $dot }}" aria-hidden="true"></span>
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-wide text-stone-500 truncate">{{ $label }}</p>
                    </div>
                    <p class="mt-2 {{ $size }} font-bold text-stone-900 leading-none whitespace-nowrap tabular-nums" title="{{ $shown }}">{{ $shown }}</p>
                    <p class="mt-auto pt-2 text-[11px] text-stone-500 truncate">
                        {{ trans_choice('seller.earnings_orders', $row['orders'], ['count' => $row['orders']]) . ($range ? ' · ' . $range : '') }}
                    </p>
                </div>
            @endforeach
        </div>
        <p class="text-[11px] text-stone-400 mt-2">{{ __('seller.earnings_note') }}</p>
    </div>

    {{-- Product Health --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <h2 class="font-semibold text-stone-800">{{ __('seller.my_products') }}</h2>
            <a href="{{ route('seller.products') }}" class="sm-hit text-sm text-brand-600 hover:underline font-medium">{{ __('seller.manage_link') }}</a>
        </div>
        @if($productStats['total'] === 0)
            <div class="px-5 py-6 text-center">
                <p class="text-stone-400 text-sm">{{ __('seller.no_products_yet') }}</p>
                <a href="{{ route('seller.products.create') }}"
                   class="mt-3 inline-flex items-center gap-1.5 text-sm text-brand-600 font-semibold hover:underline">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('seller.add_first_product_link') }}
                </a>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-stone-100">
                <div class="px-5 py-4 text-center">
                    <p class="text-2xl font-bold text-stone-800">{{ $productStats['total'] }}</p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_total') }}</p>
                </div>
                <div class="px-5 py-4 text-center">
                    <p class="text-2xl font-bold text-success-600">{{ $productStats['active'] }}</p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_active') }}</p>
                </div>
                <div class="px-5 py-4 text-center">
                    <p class="text-2xl font-bold {{ $productStats['low_stock'] > 0 ? 'text-warning-500' : 'text-stone-300' }}">
                        {{ $productStats['low_stock'] }}
                    </p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_low_stock') }}</p>
                </div>
                <div class="px-5 py-4 text-center">
                    <p class="text-2xl font-bold {{ $productStats['sold_out'] > 0 ? 'text-danger-500' : 'text-stone-300' }}">
                        {{ $productStats['sold_out'] }}
                    </p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_sold_out') }}</p>
                </div>
            </div>
            @if($productStats['low_stock'] > 0 || $productStats['sold_out'] > 0)
                <div class="px-5 py-3 bg-warning-50 border-t border-warning-100 flex items-center gap-2">
                    <svg class="w-4 h-4 text-warning-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <p class="text-xs text-warning-700 font-medium">
                        @if($productStats['sold_out'] > 0)
                            {{ __('seller.products_sold_out', ['count' => $productStats['sold_out']]) }}
                        @endif
                        @if($productStats['low_stock'] > 0)
                            {{ __('seller.products_low_stock', ['count' => $productStats['low_stock']]) }}
                        @endif
                        <a href="{{ route('seller.products') }}" class="underline ml-1">{{ __('seller.update_stock') }}</a>
                    </p>
                </div>
            @endif
        @endif
    </div>

    {{-- Pending Orders --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h2 class="font-semibold text-stone-800">{{ __('seller.pending_orders_heading') }}</h2>
                @if($pendingItems->isNotEmpty())
                    <span class="bg-brand-100 text-brand-700 text-xs font-bold px-2 py-0.5 rounded-full">
                        {{ $pendingItems->count() }}
                    </span>
                @endif
            </div>
            <a href="{{ route('seller.orders') }}" class="sm-hit text-sm text-brand-600 hover:underline font-medium">{{ __('buyer.view_all') }}</a>
        </div>

        <div wire:loading.block wire:target="confirmOrder,markReady">
            <div class="flex items-center justify-center py-8 gap-2 text-stone-400">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span class="text-sm">{{ __('seller.updating_order') }}</span>
            </div>
        </div>

        <div wire:loading.remove wire:target="confirmOrder,markReady">
            @if($pendingItems->isEmpty())
                <div class="p-4">
                    <x-ui.empty-state compact icon="✅" class="border-0" :title="__('seller.all_caught_up')" :body="__('seller.no_pending_orders')" />
                </div>
            @else
                <div class="divide-y divide-stone-100">
                    @foreach($pendingItems as $item)
                        <div class="px-4 sm:px-5 py-3 sm:py-4 flex flex-wrap items-center gap-3 hover:bg-stone-50/80 transition-colors">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-stone-800 text-sm truncate">{{ $item->product->localized_name }}</p>
                                <p class="text-xs text-stone-500 mt-0.5">
                                    <span class="font-mono">{{ $item->order->order_number }}</span>
                                    · {{ $item->qty }} pcs
                                    · <span class="font-semibold text-stone-700"><x-ui.price :amount="$item->subtotal" /></span>
                                </p>
                                <p class="text-xs text-stone-400 mt-0.5 flex items-center gap-1">
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    {{ $item->order->buyer->name }}
                                    · {{ $item->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <button wire:click="confirmOrder({{ $item->id }})"
                                        class="text-xs px-4 py-2 min-h-[44px] bg-info-600 text-white rounded-xl hover:bg-info-700 active:scale-95 transition-all font-medium">
                                    {{ __('seller.confirm_button') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
