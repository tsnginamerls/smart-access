<div class="space-y-8">

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('buyer.cart') }}"
           class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-orange-300 hover:shadow-md hover:-translate-y-0.5 transition-all group">
            <div class="w-9 h-9 rounded-xl bg-orange-100 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <p class="text-3xl font-bold text-orange-600 tabular-nums">{{ $cartCount }}</p>
            <p class="text-stone-500 text-sm mt-1">{{ __('buyer.items_in_cart') }}</p>
        </a>

        <a href="{{ route('buyer.orders') }}"
           class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-blue-300 hover:shadow-md hover:-translate-y-0.5 transition-all group">
            <div class="w-9 h-9 rounded-xl bg-blue-100 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <p class="text-3xl font-bold text-blue-600 tabular-nums">{{ $pendingOrders }}</p>
            <p class="text-stone-500 text-sm mt-1">{{ __('buyer.active_orders') }}</p>
        </a>

        <div class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-green-300 hover:shadow-md hover:-translate-y-0.5 transition-all">
            <div class="w-9 h-9 rounded-xl bg-green-100 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <p class="text-3xl font-bold text-green-600 tabular-nums">₱{{ number_format($totalSpent, 0) }}</p>
            <p class="text-stone-500 text-sm mt-1">{{ __('buyer.total_spent') }}</p>
        </div>

        <a href="{{ route('harvest.calendar') }}"
           class="bg-white rounded-2xl border border-stone-200 p-5 hover:border-stone-300 hover:shadow-md hover:-translate-y-0.5 transition-all group">
            <div class="w-9 h-9 rounded-xl bg-stone-100 flex items-center justify-center mb-3">
                <svg class="w-5 h-5 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <p class="text-xl font-bold text-stone-600">{{ __('buyer.harvest_calendar') }}</p>
            <p class="text-stone-500 text-sm mt-1">{{ __('buyer.see_whats_in_season') }}</p>
        </a>
    </div>

    {{-- Recent Orders --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <h2 class="font-bold text-stone-800">{{ __('buyer.recent_orders') }}</h2>
            <a href="{{ route('buyer.orders') }}" class="text-sm text-orange-600 hover:underline font-medium">{{ __('buyer.view_all') }}</a>
        </div>

        @if($recentOrders->isEmpty())
            <div class="py-16 text-center">
                <div class="w-16 h-16 rounded-full bg-orange-50 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8 text-orange-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <p class="text-stone-500 font-medium mb-1">{{ __('buyer.no_orders_yet') }}</p>
                <p class="text-stone-400 text-sm mb-4">{{ __('buyer.purchase_history_hint') }}</p>
                <a href="{{ route('catalog') }}"
                   class="inline-block bg-orange-600 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all">
                    {{ __('buyer.start_shopping') }}
                </a>
            </div>
        @else
            <div class="divide-y divide-stone-100">
                @foreach($recentOrders as $order)
                    <a href="{{ route('buyer.order-detail', $order) }}"
                       class="px-5 py-4 flex items-center justify-between hover:bg-stone-50 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                                {{ match($order->status) { 'completed' => 'bg-green-100', 'cancelled' => 'bg-red-100', 'ready' => 'bg-blue-100', default => 'bg-amber-100' } }}">
                                @if($order->status === 'completed')
                                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @elseif($order->status === 'cancelled')
                                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                @else
                                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-stone-800 text-sm">{{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }}</p>
                                <p class="text-xs text-stone-400 font-mono truncate">{{ $order->order_number }} · {{ $order->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0 ml-3">
                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold mb-1
                                {{ match($order->status) {
                                    'completed' => 'bg-green-100 text-green-700',
                                    'cancelled' => 'bg-red-100 text-red-600',
                                    'ready'     => 'bg-blue-100 text-blue-700',
                                    'confirmed' => 'bg-purple-100 text-purple-700',
                                    default     => 'bg-amber-100 text-amber-700',
                                } }}">{{ __('buyer.status_' . $order->status) }}</span>
                            <p class="font-bold text-orange-600 text-sm">₱{{ number_format($order->total, 2) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Recommended Products --}}
    @if($recommended->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-stone-800">{{ __('buyer.recommended_for_you') }}</h2>
                <a href="{{ route('catalog') }}" class="text-sm text-orange-600 hover:underline font-medium">{{ __('buyer.browse_all') }}</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($recommended as $product)
                    <a href="{{ route('products.show', $product) }}"
                       class="bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-lg hover:-translate-y-0.5 transition-all group">
                        @if($product->thumbnail)
                            <img src="{{ storage_url($product->thumbnail) }}"
                                 class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300"
                                 loading="lazy" decoding="async">
                        @else
                            <div class="w-full aspect-square bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-4xl">
                                {{ $product->category->icon ?? '🛒' }}
                            </div>
                        @endif
                        <div class="p-3">
                            <p class="text-sm font-semibold text-stone-800 truncate">{{ $product->name_bisaya ?: $product->name_en }}</p>
                            <p class="text-xs text-stone-400 truncate mt-0.5">{{ $product->seller->business_name ?? $product->seller->user->name }}</p>
                            <p class="text-orange-600 font-bold text-sm mt-1.5">₱{{ number_format($product->price, 2) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>
