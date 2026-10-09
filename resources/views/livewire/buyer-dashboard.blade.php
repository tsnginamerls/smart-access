<div class="space-y-8">

    {{-- Stats --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('buyer.cart') }}"
           class="relative bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 hover:border-orange-300 hover:shadow-lg hover:shadow-orange-100 hover:-translate-y-0.5 transition-all overflow-hidden group">
            <div class="absolute top-0 left-0 right-0 h-1 bg-orange-500"></div>
            <div class="w-10 h-10 rounded-xl bg-orange-50 ring-1 ring-orange-100 flex items-center justify-center mb-3 group-hover:bg-orange-100 transition-colors">
                <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-orange-600 tabular-nums leading-none whitespace-nowrap">{{ $cartCount }}</p>
            <p class="text-stone-500 text-sm mt-1.5">{{ __('buyer.items_in_cart') }}</p>
        </a>

        <a href="{{ route('buyer.orders') }}"
           class="relative bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 hover:border-blue-300 hover:shadow-lg hover:shadow-blue-100 hover:-translate-y-0.5 transition-all overflow-hidden group">
            <div class="absolute top-0 left-0 right-0 h-1 bg-blue-500"></div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 ring-1 ring-blue-100 flex items-center justify-center mb-3 group-hover:bg-blue-100 transition-colors">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-blue-600 tabular-nums leading-none whitespace-nowrap">{{ $pendingOrders }}</p>
            <p class="text-stone-500 text-sm mt-1.5">{{ __('buyer.active_orders') }}</p>
        </a>

        <div class="col-span-2 sm:col-span-1 relative bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 hover:border-emerald-300 hover:shadow-lg hover:shadow-emerald-100 hover:-translate-y-0.5 transition-all overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1 bg-emerald-500"></div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 ring-1 ring-emerald-100 flex items-center justify-center mb-3">
                <x-icons.peso class="w-5 h-5 text-emerald-600" />
            </div>
            <p class="text-2xl sm:text-3xl font-bold text-emerald-600 tabular-nums leading-none whitespace-nowrap">₱{{ number_format($totalSpent, 0) }}</p>
            <p class="text-stone-500 text-sm mt-1.5">{{ __('buyer.total_spent') }}</p>
        </div>

        <a href="{{ route('harvest.calendar') }}"
           class="col-span-2 sm:col-span-1 relative bg-white rounded-2xl border border-stone-200 p-4 sm:p-5 hover:border-stone-300 hover:shadow-lg hover:-translate-y-0.5 transition-all overflow-hidden group">
            <div class="absolute top-0 left-0 right-0 h-1 bg-stone-400"></div>
            <div class="w-10 h-10 rounded-xl bg-stone-100 ring-1 ring-stone-200 flex items-center justify-center mb-3 group-hover:bg-stone-200 transition-colors">
                <svg class="w-5 h-5 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </div>
            <p class="text-base sm:text-lg font-bold text-stone-700 leading-tight break-words">{{ __('buyer.harvest_calendar') }}</p>
            <p class="text-stone-500 text-sm mt-1.5">{{ __('buyer.see_whats_in_season') }}</p>
        </a>
    </div>

    {{-- Recent Orders --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <h2 class="font-bold text-stone-800">{{ __('buyer.recent_orders') }}</h2>
            <a href="{{ route('buyer.orders') }}" class="text-sm text-orange-600 hover:underline font-medium shrink-0">{{ __('buyer.view_all') }}</a>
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
                    @php
                        $statusIconBg = match($order->status) { 'completed' => 'bg-emerald-100', 'cancelled' => 'bg-red-100', 'ready' => 'bg-blue-100', default => 'bg-amber-100' };
                        $statusPill = match($order->status) {
                            'completed' => 'bg-emerald-100 text-emerald-700',
                            'cancelled' => 'bg-red-100 text-red-600',
                            'ready'     => 'bg-blue-100 text-blue-700',
                            'confirmed' => 'bg-purple-100 text-purple-700',
                            default     => 'bg-amber-100 text-amber-700',
                        };
                    @endphp
                    <a href="{{ route('buyer.order-detail', $order) }}"
                       class="px-5 py-4 flex items-center justify-between hover:bg-stone-50/80 transition-colors group">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 {{ $statusIconBg }} group-hover:scale-105 transition-transform">
                                @if($order->status === 'completed')
                                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @elseif($order->status === 'cancelled')
                                    <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                @else
                                    <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="font-semibold text-stone-800 text-sm">{{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }}</p>
                                <p class="text-xs text-stone-400 font-mono truncate mt-0.5">{{ $order->order_number }} · {{ $order->created_at->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="text-right shrink-0 ml-3">
                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold mb-1.5 {{ $statusPill }}">{{ __('buyer.status_' . $order->status) }}</span>
                            <p class="font-bold text-stone-900 text-sm">₱{{ number_format($order->total, 2) }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Featured by Town — the best products of each municipality (TownFeatured) --}}
    @if(! empty($featuredByTown))
        @php
            $towns = array_keys($featuredByTown);
            $startTown = in_array(auth()->user()->municipality, $towns, true) ? auth()->user()->municipality : $towns[0];
        @endphp
        <div x-data="{ town: @js($startTown) }">
            <div class="mb-3">
                <h2 class="font-bold text-stone-800">{{ __('buyer.featured_by_town') }}</h2>
                <p class="text-xs text-stone-500 mt-0.5">{{ __('buyer.featured_by_town_sub') }}</p>
            </div>

            <div class="flex gap-2 overflow-x-auto pb-2 mb-3" role="tablist">
                @foreach($towns as $t)
                    <button type="button" role="tab" @click="town = @js($t)" :aria-selected="town === @js($t)"
                            :class="town === @js($t) ? 'bg-orange-600 text-white border-orange-600' : 'bg-white text-stone-600 border-stone-200'"
                            class="shrink-0 px-3.5 py-1.5 rounded-full border text-xs font-semibold transition-colors">
                        📍 {{ $t }}
                    </button>
                @endforeach
            </div>

            @foreach($featuredByTown as $t => $rows)
                <div x-show="town === @js($t)" @if($t !== $startTown) x-cloak @endif role="tabpanel">
                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($rows as $rank => $row)
                            @php $product = $row['product']; @endphp
                            <a href="{{ route('products.show', $product) }}"
                               class="relative bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all group">
                                <div class="relative overflow-hidden">
                                    @if($product->thumbnail)
                                        <img src="{{ storage_url($product->thumbnail) }}" alt="{{ $product->localized_name }}"
                                             class="w-full aspect-square object-cover group-hover:scale-110 transition-transform duration-500"
                                             loading="lazy" decoding="async">
                                    @else
                                        <div class="w-full aspect-square bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-4xl">
                                            {{ $product->category->icon ?? '🛒' }}
                                        </div>
                                    @endif
                                    @if($rank === 0)
                                        <span class="absolute top-2 left-2 bg-white/90 backdrop-blur-sm text-orange-600 text-[9px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full shadow-sm">
                                            🏆 {{ __('buyer.featured_top_badge', ['town' => $t]) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="p-3">
                                    <p class="text-sm font-semibold text-stone-800 truncate">{{ $product->localized_name }}</p>
                                    <p class="text-xs text-stone-400 truncate mt-0.5">{{ $product->seller->business_name ?? $product->seller->user->name }}</p>
                                    <p class="text-orange-600 font-bold text-sm mt-1.5">₱{{ number_format($product->price, 2) }}</p>
                                    <p class="text-[11px] text-stone-500 truncate mt-1.5 pt-1.5 border-t border-stone-100">
                                        @if($row['rating'])<span class="text-amber-500">★</span> {{ number_format($row['rating'], 1) }} · @endif
                                        {{ $row['sold'] > 0 ? __('buyer.featured_sold', ['count' => $row['sold']]) : __('buyer.featured_new') }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <a href="{{ route('catalog', ['municipality' => $t]) }}" class="inline-block mt-3 text-sm text-orange-600 hover:underline font-medium">
                        {{ __('buyer.featured_see_town', ['town' => $t]) }}
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Recommended Products — ProductRecommender::forBuyer() --}}
    @if($recommended->isNotEmpty())
        @php
            $personalized = $recommended->contains(fn ($pick) => in_array($pick['reason'], ['viewed', 'category'], true));
        @endphp
        <div>
            <div class="flex items-end justify-between gap-3 mb-4">
                <div class="min-w-0">
                    <h2 class="font-bold text-stone-800">{{ __('buyer.recommended_for_you') }}</h2>
                    <p class="text-xs text-stone-500 mt-0.5">
                        {{ $personalized ? __('buyer.recommended_subtitle') : __('buyer.recommended_subtitle_new') }}
                    </p>
                </div>
                <a href="{{ route('catalog') }}" class="text-sm text-orange-600 hover:underline font-medium shrink-0">{{ __('buyer.browse_all') }}</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($recommended as $pick)
                    @php
                        $product = $pick['product'];
                        $reason = match ($pick['reason']) {
                            'viewed'   => ['👀', __('buyer.reason_viewed')],
                            'category' => ['🧺', __('buyer.reason_category', ['category' => $product->category?->localized_name])],
                            'popular'  => ['🔥', __('buyer.reason_popular')],
                            default    => ['✨', __('buyer.reason_new')],
                        };
                    @endphp
                    <a href="{{ route('products.show', $product) }}"
                       class="relative bg-white rounded-2xl border border-stone-200 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all group">
                        <div class="relative overflow-hidden">
                            @if($product->thumbnail)
                                <img src="{{ storage_url($product->thumbnail) }}"
                                     alt="{{ $product->name_bisaya ?: $product->name_en }}"
                                     class="w-full aspect-square object-cover group-hover:scale-110 transition-transform duration-500"
                                     loading="lazy" decoding="async">
                            @else
                                <div class="w-full aspect-square bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-4xl">
                                    {{ $product->category->icon ?? '🛒' }}
                                </div>
                            @endif
                            @if(in_array($pick['reason'], ['viewed', 'category'], true))
                                <span class="absolute top-2 left-2 bg-white/90 backdrop-blur-sm text-orange-600 text-[9px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full shadow-sm">
                                    {{ __('buyer.recommended_badge') }}
                                </span>
                            @endif
                        </div>
                        <div class="p-3">
                            <p class="text-sm font-semibold text-stone-800 truncate">{{ $product->name_bisaya ?: $product->name_en }}</p>
                            <p class="text-xs text-stone-400 truncate mt-0.5">{{ $product->seller->business_name ?? $product->seller->user->name }}</p>
                            <p class="text-orange-600 font-bold text-sm mt-1.5">₱{{ number_format($product->price, 2) }}</p>
                            <p class="text-[11px] text-stone-500 truncate mt-1.5 pt-1.5 border-t border-stone-100">
                                <span aria-hidden="true">{{ $reason[0] }}</span> {{ $reason[1] }}
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

</div>
