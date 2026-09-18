<div class="space-y-6">

    {{-- LGU Verification Banner --}}
    @if(! $seller->lgu_verified)
        <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex items-start gap-3">
            <span class="text-xl shrink-0 mt-0.5">⏳</span>
            <div>
                <p class="font-semibold text-amber-800 text-sm">{{ __('seller.awaiting_lgu_verification') }}</p>
                <p class="text-amber-700 text-xs mt-0.5">{{ __('seller.awaiting_lgu_verification_body') }}</p>
            </div>
        </div>
    @else
        <div class="bg-green-50 border border-green-200 rounded-2xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-green-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <p class="text-green-800 text-sm font-medium">{{ __('seller.lgu_verified_banner') }}</p>
        </div>
    @endif

    {{-- Quick Actions --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <a href="{{ route('seller.products.create') }}"
           class="flex flex-col items-center gap-2 bg-orange-600 hover:bg-orange-700 text-white rounded-2xl p-4 text-center transition-all active:scale-95 group">
            <div class="w-10 h-10 bg-white/20 rounded-xl flex items-center justify-center group-hover:bg-white/30 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.add_product') }}</span>
        </a>
        <a href="{{ route('seller.orders') }}"
           class="flex flex-col items-center gap-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-700 rounded-2xl p-4 text-center transition-all active:scale-95 group relative">
            <div class="w-10 h-10 bg-blue-50 rounded-xl flex items-center justify-center group-hover:bg-blue-100 transition-colors">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.all_orders') }}</span>
            @if($inProgressCount > 0)
                <span class="absolute top-2 right-2 bg-blue-600 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">{{ $inProgressCount > 9 ? '9+' : $inProgressCount }}</span>
            @endif
        </a>
        <a href="{{ route('seller.products') }}"
           class="flex flex-col items-center gap-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-700 rounded-2xl p-4 text-center transition-all active:scale-95 group">
            <div class="w-10 h-10 bg-purple-50 rounded-xl flex items-center justify-center group-hover:bg-purple-100 transition-colors">
                <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.my_products') }}</span>
        </a>
        <a href="{{ route('seller.profile') }}"
           class="flex flex-col items-center gap-2 bg-white hover:bg-stone-50 border border-stone-200 text-stone-700 rounded-2xl p-4 text-center transition-all active:scale-95 group">
            <div class="w-10 h-10 bg-stone-100 rounded-xl flex items-center justify-center group-hover:bg-stone-200 transition-colors">
                <svg class="w-5 h-5 text-stone-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <span class="text-xs font-semibold">{{ __('seller.my_profile') }}</span>
        </a>
    </div>

    {{-- Capacity Toggle --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-stone-800">{{ __('seller.production_capacity') }}</h2>
                <p class="text-sm text-stone-500 mt-0.5">{{ __('seller.production_capacity_sub') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach(['available' => ['🟢', __('seller.capacity_available'), 'border-green-500 bg-green-50 text-green-800'], 'limited' => ['🟡', __('seller.capacity_limited'), 'border-amber-500 bg-amber-50 text-amber-800'], 'unavailable' => ['🔴', __('seller.capacity_unavailable'), 'border-red-400 bg-red-50 text-red-700']] as $value => [$icon, $label, $activeClass])
                    <button wire:click="$set('capacityStatus', '{{ $value }}')"
                            class="px-3.5 py-1.5 rounded-full text-sm font-medium border-2 transition-all active:scale-95
                                   {{ $capacityStatus === $value ? $activeClass : 'border-stone-200 text-stone-500 hover:border-stone-300 bg-white' }}">
                        {{ $icon }} {{ $label }}
                    </button>
                @endforeach
                <button wire:click="updateCapacity" wire:loading.attr="disabled" wire:loading.class="opacity-60"
                        class="px-4 py-1.5 bg-orange-600 text-white text-sm font-semibold rounded-full hover:bg-orange-700 active:scale-95 transition-all flex items-center gap-1.5">
                    <span wire:loading.remove wire:target="updateCapacity">{{ __('seller.save_button') }}</span>
                    <span wire:loading wire:target="updateCapacity" class="flex items-center gap-1.5">
                        <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        {{ __('seller.saving') }}
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Earnings --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        @foreach([
            [__('seller.earnings_today'), number_format($earnings->today, 2), 'text-orange-600', 'bg-orange-50 border-orange-100'],
            [__('seller.earnings_this_week'), number_format($earnings->this_week, 2), 'text-blue-600', 'bg-blue-50 border-blue-100'],
            [__('seller.earnings_this_month'), number_format($earnings->this_month, 2), 'text-purple-600', 'bg-purple-50 border-purple-100'],
            [__('seller.earnings_all_time'), number_format($earnings->total, 2), 'text-green-600', 'bg-green-50 border-green-100'],
        ] as [$label, $value, $valueClass, $bgClass])
            <div class="rounded-2xl border p-3 sm:p-4 hover:-translate-y-0.5 hover:shadow-md transition-all {{ $bgClass }}">
                <p class="text-[10px] sm:text-xs font-semibold text-stone-500 uppercase tracking-wide mb-1.5">{{ $label }}</p>
                <p class="text-xl sm:text-2xl lg:text-3xl font-bold {{ $valueClass }} tabular-nums break-all">₱{{ $value }}</p>
            </div>
        @endforeach
    </div>

    {{-- Product Health --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <h2 class="font-semibold text-stone-800">{{ __('seller.my_products') }}</h2>
            <a href="{{ route('seller.products') }}" class="text-sm text-orange-600 hover:underline font-medium">{{ __('seller.manage_link') }}</a>
        </div>
        @if($productStats['total'] === 0)
            <div class="px-5 py-6 text-center">
                <p class="text-stone-400 text-sm">{{ __('seller.no_products_yet') }}</p>
                <a href="{{ route('seller.products.create') }}"
                   class="mt-3 inline-flex items-center gap-1.5 text-sm text-orange-600 font-semibold hover:underline">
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
                    <p class="text-2xl font-bold text-green-600">{{ $productStats['active'] }}</p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_active') }}</p>
                </div>
                <div class="px-5 py-4 text-center">
                    <p class="text-2xl font-bold {{ $productStats['low_stock'] > 0 ? 'text-amber-500' : 'text-stone-300' }}">
                        {{ $productStats['low_stock'] }}
                    </p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_low_stock') }}</p>
                </div>
                <div class="px-5 py-4 text-center">
                    <p class="text-2xl font-bold {{ $productStats['sold_out'] > 0 ? 'text-red-500' : 'text-stone-300' }}">
                        {{ $productStats['sold_out'] }}
                    </p>
                    <p class="text-xs text-stone-500 mt-0.5">{{ __('seller.stat_sold_out') }}</p>
                </div>
            </div>
            @if($productStats['low_stock'] > 0 || $productStats['sold_out'] > 0)
                <div class="px-5 py-3 bg-amber-50 border-t border-amber-100 flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <p class="text-xs text-amber-700 font-medium">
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
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h2 class="font-semibold text-stone-800">{{ __('seller.pending_orders_heading') }}</h2>
                @if($pendingItems->isNotEmpty())
                    <span class="bg-orange-100 text-orange-700 text-xs font-bold px-2 py-0.5 rounded-full">
                        {{ $pendingItems->count() }}
                    </span>
                @endif
            </div>
            <a href="{{ route('seller.orders') }}" class="text-sm text-orange-600 hover:underline font-medium">{{ __('buyer.view_all') }}</a>
        </div>

        <div wire:loading.block wire:target="confirmOrder,markReady">
            <div class="flex items-center justify-center py-8 gap-2 text-stone-400">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span class="text-sm">{{ __('seller.updating_order') }}</span>
            </div>
        </div>

        <div wire:loading.remove wire:target="confirmOrder,markReady">
            @if($pendingItems->isEmpty())
                <div class="py-14 text-center">
                    <div class="w-12 h-12 rounded-full bg-green-50 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <p class="text-stone-500 font-medium text-sm">{{ __('seller.all_caught_up') }}</p>
                    <p class="text-stone-400 text-xs mt-1">{{ __('seller.no_pending_orders') }}</p>
                </div>
            @else
                <div class="divide-y divide-stone-100">
                    @foreach($pendingItems as $item)
                        <div class="px-4 sm:px-5 py-3 sm:py-4 flex flex-wrap items-center gap-3 hover:bg-stone-50 transition-colors">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-stone-800 text-sm truncate">{{ $item->product->name_en }}</p>
                                <p class="text-xs text-stone-500 mt-0.5">
                                    <span class="font-mono">{{ $item->order->order_number }}</span>
                                    · {{ $item->qty }} pcs
                                    · <span class="font-semibold text-stone-700">₱{{ number_format($item->subtotal, 2) }}</span>
                                </p>
                                <p class="text-xs text-stone-400 mt-0.5 flex items-center gap-1">
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    {{ $item->order->buyer->name }}
                                    · {{ $item->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <button wire:click="confirmOrder({{ $item->id }})"
                                        class="text-xs px-3 py-2 min-h-[36px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:scale-95 transition-all font-medium">
                                    {{ __('seller.confirm_button') }}
                                </button>
                                <button wire:click="markReady({{ $item->id }})"
                                        class="text-xs px-3 py-2 min-h-[36px] bg-green-600 text-white rounded-lg hover:bg-green-700 active:scale-95 transition-all font-medium">
                                    {{ __('seller.mark_ready') }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
