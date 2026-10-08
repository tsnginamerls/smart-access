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
                                            <p class="text-sm text-stone-800 truncate">{{ $item->product?->name_bisaya ?: $item->product?->name_en }}</p>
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
                    <a href="{{ route('buyer.order-detail', $order) }}"
                       class="group block bg-white rounded-2xl border border-stone-200 hover:border-orange-200 hover:shadow-md transition-all overflow-hidden">

                        {{-- Status accent bar --}}
                        <div class="h-1 w-full {{ match($order->status) {
                            'completed' => 'bg-green-400',
                            'cancelled' => 'bg-red-400',
                            'ready'     => 'bg-blue-400',
                            'confirmed' => 'bg-purple-400',
                            default     => 'bg-amber-400',
                        } }}"></div>

                        <div class="p-5">
                            {{-- Top row: icon + order number + status badge --}}
                            <div class="flex items-start justify-between gap-3 mb-4">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0
                                        {{ match($order->status) {
                                            'completed' => 'bg-green-100',
                                            'cancelled' => 'bg-red-100',
                                            'ready'     => 'bg-blue-100',
                                            'confirmed' => 'bg-purple-100',
                                            default     => 'bg-amber-100',
                                        } }}">
                                        @if($order->status === 'completed')
                                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        @elseif($order->status === 'cancelled')
                                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        @elseif($order->status === 'ready')
                                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                        @elseif($order->status === 'confirmed')
                                            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @else
                                            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-stone-800 text-sm font-mono tracking-tight truncate">{{ $order->order_number }}</p>
                                        <p class="text-xs text-stone-400 mt-0.5">{{ $order->created_at->format('M d, Y · g:i A') }}</p>
                                        @php $eta = in_array($order->status, ['pending', 'confirmed', 'ready'], true) ? $order->estimatedArrival() : null; @endphp
                                        @if($eta)
                                            <p class="text-xs font-medium text-orange-700 mt-1">
                                                {{ $eta['kind'] === 'delivery' ? '🚚' : '📦' }} {{ __($eta['kind'] === 'delivery' ? 'buyer.eta_short_delivery' : 'buyer.eta_short_pickup', ['range' => \App\Support\OrderEta::formatRange($eta['from'], $eta['to'])]) }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <span class="shrink-0 px-3 py-1 rounded-full text-xs font-semibold
                                    {{ match($order->status) {
                                        'completed' => 'bg-green-100 text-green-700',
                                        'cancelled' => 'bg-red-100 text-red-600',
                                        'ready'     => 'bg-blue-100 text-blue-700',
                                        'confirmed' => 'bg-purple-100 text-purple-700',
                                        default     => 'bg-amber-100 text-amber-700',
                                    } }}">
                                    {{ __('buyer.status_' . $order->status) }}
                                </span>
                            </div>

                            {{-- Bottom row: items count + total + arrow --}}
                            <div class="flex items-center justify-between pt-3 border-t border-stone-100">
                                <span class="text-sm text-stone-500 flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                    {{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }}
                                </span>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-orange-600 text-base">₱{{ number_format($order->total, 2) }}</span>
                                    <svg class="w-4 h-4 text-stone-300 group-hover:text-orange-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </div>
                            </div>
                        </div>
                    </a>
                @endif
            @endforeach
        </div>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</div>
