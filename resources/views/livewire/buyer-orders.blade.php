<div>
    {{-- TikTok-style tabs (Order::scopeInBuyerTab) --}}
    <div class="flex flex-nowrap gap-2 mb-5 overflow-x-auto pb-1 -mx-1 px-1" role="tablist">
        @foreach(\App\Models\Order::BUYER_TABS as $tab)
            <button wire:click="$set('filter', '{{ $tab }}')" role="tab" aria-selected="{{ $filter === $tab ? 'true' : 'false' }}"
                    class="whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-medium border transition-all active:scale-95
                           {{ $filter === $tab
                               ? 'bg-orange-600 text-white border-orange-600 shadow-sm'
                               : 'border-stone-200 text-stone-600 hover:border-orange-300 hover:text-orange-700 bg-white' }}">
                {{ __('buyer.tab_' . $tab) }}
                @if($counts[$tab] > 0)
                    <span class="text-[11px] font-bold px-1.5 py-0.5 rounded-full
                        {{ $filter === $tab ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">
                        {{ $counts[$tab] }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>

    @if($orders->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 py-20 text-center">
            <div class="w-20 h-20 rounded-full bg-orange-50 flex items-center justify-center mx-auto mb-5">
                <svg class="w-10 h-10 text-orange-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <p class="text-stone-700 font-semibold text-lg mb-1">{{ $filter === 'all' ? __('buyer.no_orders_yet') : __('buyer.tab_empty') }}</p>
            <p class="text-stone-400 text-sm mb-6 max-w-xs mx-auto">{{ __('buyer.orders_empty_hint') }}</p>
            <a href="{{ route('catalog') }}"
               class="inline-flex items-center gap-2 bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm shadow-sm shadow-orange-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                {{ __('buyer.start_shopping') }}
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach($orders as $order)
                @if($filter === 'to_review')
                    {{-- TikTok-style: rate each product right here (OrderItemReview) --}}
                    @php $seller = $order->items->first()?->seller; @endphp
                    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden" wire:key="review-order-{{ $order->id }}">
                        <div class="flex items-center justify-between gap-3 px-4 pt-4">
                            <p class="text-sm font-semibold text-stone-800 truncate">🏪 {{ $seller?->business_name ?? $seller?->user?->name }}</p>
                            <span class="text-xs font-semibold text-green-700 shrink-0">{{ __('buyer.status_completed') }}</span>
                        </div>
                        <div class="px-4 mt-3">
                            <a href="{{ route('buyer.order-detail', $order) }}"
                               class="flex items-center justify-between gap-2 bg-stone-50 hover:bg-stone-100 rounded-xl px-3 py-2.5 transition-colors">
                                <span class="text-xs text-stone-600">
                                    ✓ {{ __('reviews.completed_on', ['date' => ($order->delivered_at ?? $order->completed_at ?? $order->updated_at)->translatedFormat('M j, g:i A')]) }}
                                    <span class="text-stone-400 font-mono ml-1">{{ $order->order_number }}</span>
                                </span>
                                <span class="text-xs font-semibold text-orange-600 shrink-0">{{ __('reviews.view_order') }} ›</span>
                            </a>
                        </div>
                        <div class="divide-y divide-stone-100 mt-1">
                            @foreach($order->items as $item)
                                <div class="px-4 py-3">
                                    <div class="flex gap-3">
                                        @if($item->product?->thumbnail)
                                            <img src="{{ storage_url($item->product->thumbnail) }}" alt="" class="w-14 h-14 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                                        @else
                                            <div class="w-14 h-14 rounded-lg bg-orange-50 flex items-center justify-center text-xl shrink-0">🛒</div>
                                        @endif
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm text-stone-800 truncate">{{ $item->product?->localized_name }}</p>
                                            @if($item->variant_label)
                                                <p class="text-xs text-stone-400 truncate">{{ $item->variant_label }}</p>
                                            @endif
                                            <p class="text-xs text-stone-500 mt-0.5">₱{{ number_format($item->unit_price, 2) }} × {{ $item->qty }}</p>
                                        </div>
                                    </div>
                                    <div class="mt-2.5">
                                        <livewire:order-item-review :order-id="$order->id" :product-id="$item->product_id"
                                                                    :key="'review-'.$order->id.'-'.$item->product_id" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <p class="px-4 py-3 border-t border-stone-100 text-right text-sm text-stone-600">
                            {{ __('buyer.total') }}: <span class="font-bold text-stone-800">₱{{ number_format($order->total, 2) }}</span>
                        </p>
                    </div>
                @else
                    @php
                        $first = $order->items->first();
                        $stall = $first?->seller?->business_name ?: $first?->seller?->user?->name;
                        $more = $order->items->count() - 1;
                        $units = (int) $order->items->sum('qty');
                        $statusText = match ($order->status) {
                            'completed' => 'text-green-700',
                            'cancelled' => 'text-red-600',
                            'ready'     => 'text-blue-700',
                            'confirmed' => 'text-purple-700',
                            default     => 'text-amber-700',
                        };
                        $eta = in_array($order->status, ['pending', 'confirmed', 'ready'], true) ? $order->estimatedArrival() : null;
                    @endphp
                    {{-- Shopee/Lazada-style card: stall + status, the product itself, then ETA + total --}}
                    <a href="{{ route('buyer.order-detail', $order) }}"
                       class="group block bg-white rounded-2xl border border-stone-200 hover:border-orange-200 hover:shadow-md transition-all overflow-hidden">
                        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-stone-100">
                            <p class="flex items-center gap-1.5 min-w-0 text-sm font-semibold text-stone-800">
                                <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9l1-5h16l1 5M3 9h18M3 9v11h18V9M9 20v-6h6v6"/></svg>
                                <span class="truncate">{{ $stall ?? __('buyer.my_orders_heading') }}</span>
                            </p>
                            <span class="shrink-0 text-xs font-bold uppercase tracking-wide {{ $statusText }}">{{ __('buyer.status_' . $order->status) }}</span>
                        </div>

                        <div class="flex items-center gap-3 px-4 py-3">
                            <div class="w-16 h-16 rounded-xl bg-orange-50 overflow-hidden shrink-0 flex items-center justify-center text-2xl">
                                @if($first?->product?->thumbnail)
                                    <img src="{{ storage_url($first->product->thumbnail) }}" alt="" class="w-full h-full object-cover" loading="lazy" decoding="async">
                                @else
                                    <span aria-hidden="true">🛍️</span>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-stone-800 truncate">{{ $first?->product?->localized_name ?? __('buyer.my_orders_heading') }}</p>
                                <p class="text-xs text-stone-500 mt-0.5">
                                    × {{ $first?->qty ?? 0 }}@if($more > 0) <span class="text-stone-400">· {{ trans_choice('buyer.order_more_items', $more, ['count' => $more]) }}</span>@endif
                                </p>
                                <p class="text-[11px] text-stone-400 mt-1 font-mono truncate">{{ $order->order_number }} · {{ $order->created_at->format('M d, Y') }}</p>
                            </div>
                            <svg class="w-4 h-4 text-stone-300 group-hover:text-orange-400 shrink-0 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </div>

                        <div class="flex items-center justify-between gap-3 px-4 py-3 bg-stone-50/60 border-t border-stone-100">
                            <p class="text-xs text-orange-700 font-medium truncate min-w-0">
                                @if($eta)
                                    {{ $eta['kind'] === 'delivery' ? '🚚' : '📦' }} {{ __($eta['kind'] === 'delivery' ? 'buyer.eta_short_delivery' : 'buyer.eta_short_pickup', ['range' => \App\Support\OrderEta::formatRange($eta['from'], $eta['to'])]) }}
                                @endif
                            </p>
                            <p class="shrink-0 text-sm text-stone-600">
                                {{ trans_choice('buyer.order_total_units', $units, ['count' => $units]) }}
                                <span class="font-bold text-orange-600 text-base ml-1">₱{{ number_format($order->total, 2) }}</span>
                            </p>
                        </div>
                    </a>
                @endif
            @endforeach
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</div>
