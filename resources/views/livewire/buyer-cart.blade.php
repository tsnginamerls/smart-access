<div x-data="{ showPickupModal: false, showPaymentModal: false, showVoucherModal: false }">
    @if($items->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 py-20 text-center">
            <div class="w-20 h-20 rounded-full bg-orange-50 flex items-center justify-center mx-auto mb-5">
                <svg class="w-10 h-10 text-orange-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <p class="text-stone-700 font-semibold text-lg mb-1">{{ __('buyer.cart_empty_heading') }}</p>
            <p class="text-stone-400 text-sm mb-6 max-w-xs mx-auto">{{ __('buyer.cart_empty_sub') }}</p>
            <a href="{{ route('catalog') }}"
               class="inline-flex items-center gap-2 bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm shadow-sm shadow-orange-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                {{ __('buyer.browse_products') }}
            </a>
        </div>
    @elseif($step === 'cart')
        {{-- ================================================================ --}}
        {{-- STEP 1: SELECTABLE CART, GROUPED BY SELLER                       --}}
        {{-- ================================================================ --}}
        {{-- pb-40 clears both the sticky checkout bar AND the bottom app nav
             it now stacks above on mobile/tablet (layouts.app); lg:pb-24
             matches the checkout bar's own lg:bottom-0 reset. --}}
        <div class="space-y-3 pb-40 lg:pb-24">
            @foreach($itemsBySeller as $sellerId => $group)
                <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                    {{-- Seller header with select-all-from-this-seller checkbox --}}
                    <label class="flex items-center gap-3 px-4 py-3 bg-stone-50/70 cursor-pointer">
                        <input type="checkbox"
                               wire:click="toggleSeller([{{ implode(',', $group['itemIds']) }}])"
                               x-effect="$el.indeterminate = {{ $group['someSelected'] ? 'true' : 'false' }}"
                               {{ $group['allSelected'] ? 'checked' : '' }}
                               class="w-[18px] h-[18px] rounded border-stone-300 text-orange-600 focus:ring-orange-400 focus:ring-offset-0 shrink-0">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span class="text-sm font-semibold text-stone-800 truncate">{{ $group['seller']->business_name ?? $group['seller']->user->name }}</span>
                    </label>

                    {{-- Items --}}
                    <div class="divide-y divide-stone-100">
                        @foreach($group['items'] as $item)
                            <div class="flex gap-3 px-4 py-3.5">
                                <input type="checkbox" wire:model.live="selectedItemIds" value="{{ $item->id }}"
                                       class="w-[18px] h-[18px] mt-1 rounded border-stone-300 text-orange-600 focus:ring-orange-400 focus:ring-offset-0 shrink-0 self-start">

                                @if($item->product->thumbnail)
                                    <img src="{{ storage_url($item->product->thumbnail) }}"
                                         alt="{{ $item->product->name_en }}"
                                         class="w-16 h-16 rounded-xl object-cover shrink-0"
                                         loading="lazy" decoding="async">
                                @else
                                    <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-xl shrink-0">
                                        {{ $item->product->category->icon ?? '🛒' }}
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-stone-800 leading-snug truncate">{{ $item->product->name_en }}</p>
                                    @if($item->variant)
                                        <span class="inline-block mt-1 text-[11px] bg-stone-100 text-stone-500 px-1.5 py-0.5 rounded font-medium">{{ $item->variant->label }}</span>
                                    @endif
                                    <div class="flex items-center justify-between mt-2">
                                        <p class="text-sm font-bold text-stone-800">₱{{ number_format($item->effectivePrice(), 2) }}</p>

                                        {{-- Qty stepper --}}
                                        <div class="flex items-center gap-1 bg-stone-50 rounded-lg p-0.5">
                                            <button wire:click="updateQty({{ $item->id }}, {{ $item->qty - 1 }})"
                                                    class="w-7 h-7 rounded-md flex items-center justify-center text-stone-500 hover:bg-white hover:shadow-sm transition-all text-sm">−</button>
                                            <span class="w-6 text-center font-semibold text-stone-700 text-xs tabular-nums">{{ $item->qty }}</span>
                                            <button wire:click="updateQty({{ $item->id }}, {{ $item->qty + 1 }})"
                                                    class="w-7 h-7 rounded-md flex items-center justify-center text-stone-500 hover:bg-white hover:shadow-sm transition-all text-sm">+</button>
                                        </div>
                                    </div>
                                </div>

                                <button wire:click="remove({{ $item->id }})" wire:loading.attr="disabled" title="{{ __('buyer.remove_item_tooltip') }}"
                                        class="text-stone-300 hover:text-red-500 transition-colors shrink-0 self-start p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            @if($message)
                <div class="flex items-start gap-2 bg-red-50 rounded-xl px-4 py-3 text-sm text-red-600">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $message }}
                </div>
            @endif
        </div>

        {{-- Sticky bar: select-all + running total of selected + Check out (N).
             bottom-16 clears the fixed bottom app nav (layouts.app, mobile/
             tablet only, buyers); lg:bottom-0 flush again once that nav
             disappears at the lg breakpoint. --}}
        <div class="fixed bottom-16 lg:bottom-0 inset-x-0 bg-white border-t border-stone-200 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] z-40">
            <div class="max-w-2xl mx-auto px-4 py-3 flex items-center gap-3">
                <label class="flex items-center gap-2 cursor-pointer shrink-0">
                    <input type="checkbox" wire:click="toggleAll"
                           x-effect="$el.indeterminate = {{ $someSelected ? 'true' : 'false' }}"
                           {{ $allSelected ? 'checked' : '' }}
                           class="w-[18px] h-[18px] rounded border-stone-300 text-orange-600 focus:ring-orange-400 focus:ring-offset-0">
                    <span class="text-sm font-medium text-stone-600">All</span>
                </label>
                <div class="flex-1 min-w-0 text-right">
                    <p class="text-[10px] text-stone-400 uppercase tracking-wide leading-none">{{ __('buyer.total') }}</p>
                    <p class="text-lg font-bold text-orange-600 leading-tight tabular-nums">₱{{ number_format($total, 2) }}</p>
                </div>
                <button wire:click="proceedToCheckout" wire:loading.attr="disabled" wire:target="proceedToCheckout"
                        {{ count($selectedItemIds) === 0 ? 'disabled' : '' }}
                        class="bg-orange-600 text-white font-semibold px-6 py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all disabled:opacity-40 disabled:pointer-events-none shadow-sm shadow-orange-200 shrink-0">
                    {{ __('buyer.checkout_button', ['count' => count($selectedItemIds)]) }}
                </button>
            </div>
        </div>
    @else
        {{-- ================================================================ --}}
        {{-- STEP 2: CHECKOUT — pickup point, payment, place order            --}}
        {{-- ================================================================ --}}
        <div class="space-y-3">

            <button wire:click="backToCart" class="inline-flex items-center gap-1.5 text-sm text-stone-500 hover:text-orange-600 font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                @if($buyNowMode)
                    {{ __('buyer.continue_shopping') }}
                @else
                    {{ __('buyer.back_to_cart') }} ({{ count($selectedItemIds) }} {{ Str::plural('item', count($selectedItemIds)) }})
                @endif
            </button>

            {{-- ============ FULFILLMENT METHOD (panel feedback items 10-11) ============ --}}
            <div class="bg-white rounded-2xl shadow-sm p-4">
                <p class="text-sm font-semibold text-stone-700 mb-3">{{ __('delivery.fulfillment_method_label') }}</p>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" wire:click="$set('fulfillmentMethod', 'pickup')"
                            class="text-left px-4 py-3 rounded-xl border-2 transition-colors {{ $fulfillmentMethod === 'pickup' ? 'border-orange-500 bg-orange-50' : 'border-stone-200' }}">
                        <p class="text-sm font-semibold text-stone-800">{{ __('delivery.fulfillment_pickup') }}</p>
                        <p class="text-xs text-stone-400 mt-0.5">{{ __('delivery.fulfillment_pickup_sub') }}</p>
                    </button>
                    <button type="button" wire:click="$set('fulfillmentMethod', 'delivery')"
                            class="text-left px-4 py-3 rounded-xl border-2 transition-colors {{ $fulfillmentMethod === 'delivery' ? 'border-orange-500 bg-orange-50' : 'border-stone-200' }}">
                        <p class="text-sm font-semibold text-stone-800">{{ __('delivery.fulfillment_delivery') }}</p>
                        <p class="text-xs text-stone-400 mt-0.5">{{ __('delivery.fulfillment_delivery_sub') }}</p>
                    </button>
                </div>
            </div>

            @if($fulfillmentMethod === 'pickup')
                {{-- ============ PICK-UP POINT (shipping-address equivalent) ============ --}}
                <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                    <button type="button" @click="showPickupModal = true" class="w-full flex items-center gap-3 px-4 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-orange-50 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            @if($selectedPickupPoint)
                                <p class="text-sm font-semibold text-stone-800">{{ $selectedPickupPoint->name }}</p>
                                <p class="text-xs text-stone-400 mt-0.5 truncate">{{ $selectedPickupPoint->address }}</p>
                                @if($selectedPickupPoint->contact_phone)
                                    <p class="text-xs text-stone-400">{{ $selectedPickupPoint->contact_person }} · {{ $selectedPickupPoint->contact_phone }}</p>
                                @endif
                            @else
                                <p class="text-sm font-semibold text-orange-600">{{ __('buyer.select_pickup_point') }}</p>
                                <p class="text-xs text-stone-400 mt-0.5">{{ __('buyer.select_pickup_point_sub') }}</p>
                            @endif
                        </div>
                        <span class="text-xs font-semibold text-orange-600 shrink-0">{{ $selectedPickupPoint ? __('buyer.change') : __('buyer.select') }}</span>
                        <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            @else
                {{-- ============ DELIVERY ADDRESS (TikTok-Shop-style block) ============ --}}
                <div class="bg-white rounded-2xl shadow-sm p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="text-sm font-semibold text-stone-700">{{ __('delivery.delivery_address_label') }}</span>
                    </div>

                    {{-- Recipient — who's picking this up, not necessarily editable here --}}
                    <div class="flex items-center gap-2 text-sm text-stone-600 mb-3 pb-3 border-b border-stone-100">
                        <span class="font-semibold text-stone-800">{{ auth()->user()->name }}</span>
                        <span class="text-stone-300">·</span>
                        <span>{{ auth()->user()->phone }}</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-medium text-stone-500 mb-1">{{ __('delivery.purok_label') }}</label>
                            <input wire:model="deliveryPurok" type="text" placeholder="{{ __('delivery.purok_placeholder') }}"
                                   class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-stone-500 mb-1">{{ __('delivery.street_label') }} <span class="text-stone-400">({{ __('delivery.optional') }})</span></label>
                            <input wire:model="deliveryStreet" type="text" placeholder="{{ __('delivery.street_placeholder') }}"
                                   class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-stone-500 mb-1">{{ __('delivery.barangay_label') }}</label>
                            <input wire:model="deliveryBarangay" type="text" placeholder="{{ __('delivery.barangay_placeholder') }}"
                                   class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-stone-500 mb-1">{{ __('delivery.municipality_label') }}</label>
                            <select wire:model="deliveryMunicipality"
                                    class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all bg-white">
                                <option value="">{{ __('delivery.select_municipality') }}</option>
                                @foreach(\App\Models\Seller::MUNICIPALITIES as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mt-2.5">
                        <label class="block text-xs font-medium text-stone-500 mb-1">{{ __('delivery.landmark_label') }} <span class="text-stone-400">({{ __('delivery.optional') }})</span></label>
                        <input wire:model="deliveryLandmark" type="text" placeholder="{{ __('delivery.landmark_placeholder') }}"
                               class="w-full border border-stone-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                    </div>
                    <p class="text-[11px] text-stone-400 mt-2">{{ __('delivery.province_label') }}: {{ \App\Support\AddressFormatter::PROVINCE }}</p>
                </div>
            @endif

            {{-- ============ SELECTED ITEMS, GROUPED BY SELLER (read-only summary) ============ --}}
            @foreach($checkoutItemsBySeller as $sellerId => $group)
                <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                    <div class="flex items-center gap-2 px-4 py-3 bg-stone-50/70">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <p class="text-sm font-semibold text-stone-800 truncate">{{ $group['seller']->business_name ?? $group['seller']->user->name }}</p>
                    </div>
                    <div class="divide-y divide-stone-100">
                        @foreach($group['items'] as $item)
                            <div class="flex gap-3 px-4 py-3">
                                @if($item->product->thumbnail)
                                    <img src="{{ storage_url($item->product->thumbnail) }}"
                                         alt="{{ $item->product->name_en }}"
                                         class="w-12 h-12 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                                @else
                                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-lg shrink-0">
                                        {{ $item->product->category->icon ?? '🛒' }}
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-stone-700 truncate">{{ $item->product->name_en }} <span class="text-stone-400">× {{ $item->qty }}</span></p>
                                    @if($item->variant)
                                        <span class="text-[11px] text-stone-400">{{ $item->variant->label }}</span>
                                    @endif
                                </div>
                                <p class="text-sm font-semibold text-stone-700 shrink-0">₱{{ number_format($item->effectivePrice() * $item->qty, 2) }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 bg-stone-50/70 text-xs">
                        <span class="text-stone-500 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ __('buyer.ready_for_pickup_days') }}
                        </span>
                        <span class="font-semibold text-stone-600">₱{{ number_format($group['total'], 2) }}</span>
                    </div>
                </div>
            @endforeach

            {{-- ============ VOUCHERS (UI stub) ============ --}}
            <div class="bg-white rounded-2xl shadow-sm">
                <button type="button" @click="showVoucherModal = true" class="w-full flex items-center gap-3 px-4 py-3.5 text-left hover:bg-stone-50 transition-colors rounded-2xl">
                    <svg class="w-5 h-5 text-orange-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                    <span class="flex-1 text-sm font-medium text-stone-700">{{ __('buyer.vouchers') }}</span>
                    <span class="text-xs text-stone-400">{{ __('buyer.select_voucher') }}</span>
                    <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            {{-- ============ PAYMENT METHOD ============ --}}
            <div class="bg-white rounded-2xl shadow-sm">
                <button type="button" @click="showPaymentModal = true" class="w-full flex items-center gap-3 px-4 py-3.5 text-left hover:bg-stone-50 transition-colors rounded-2xl">
                    @php
                        $methodMeta = [
                            'cod'           => ['label' => __('buyer.payment_method_cod'), 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', 'color' => 'text-amber-600'],
                            'gcash'         => ['label' => __('buyer.payment_method_gcash'), 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'color' => 'text-blue-600'],
                            'bank_transfer' => ['label' => __('buyer.payment_method_bank_transfer'), 'icon' => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z', 'color' => 'text-green-600'],
                        ];
                        $current = $methodMeta[$paymentMethod];
                    @endphp
                    <svg class="w-5 h-5 {{ $current['color'] }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $current['icon'] }}"/></svg>
                    <span class="flex-1 text-sm font-medium text-stone-700">{{ $current['label'] }}</span>
                    <span class="text-xs font-semibold text-orange-600">{{ __('buyer.change') }}</span>
                    <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            {{-- ============ SCHEDULE PICK-UP (optional) ============ --}}
            <div class="bg-white rounded-2xl shadow-sm px-4 py-4 space-y-3">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <p class="text-sm font-semibold text-stone-700">{{ __('buyer.schedule_pickup') }} <span class="text-stone-400 font-normal text-xs">({{ __('delivery.optional') }})</span></p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input wire:model="scheduledDate" type="date"
                           min="{{ now()->addDay()->toDateString() }}"
                           max="{{ now()->addDays(14)->toDateString() }}"
                           class="w-full border-0 bg-stone-50 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                    <select wire:model="scheduledSlot"
                            class="w-full border-0 bg-stone-50 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400">
                        <option value="">{{ __('buyer.choose_a_time') }}</option>
                        <option value="07:00:00">7:00 – 8:00 AM</option>
                        <option value="08:00:00">8:00 – 9:00 AM</option>
                        <option value="09:00:00">9:00 – 10:00 AM</option>
                        <option value="10:00:00">10:00 – 11:00 AM</option>
                        <option value="11:00:00">11:00 AM – 12:00 PM</option>
                        <option value="13:00:00">1:00 – 2:00 PM</option>
                        <option value="14:00:00">2:00 – 3:00 PM</option>
                        <option value="15:00:00">3:00 – 4:00 PM</option>
                        <option value="16:00:00">4:00 – 5:00 PM</option>
                    </select>
                </div>
                @if($scheduledDate && $scheduledSlot)
                    <div class="flex items-center gap-2 bg-green-50 rounded-lg px-3 py-2">
                        <svg class="w-3.5 h-3.5 text-green-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <p class="text-xs text-green-700 font-medium">
                            {{ __('buyer.scheduled_summary', ['date' => \Carbon\Carbon::parse($scheduledDate)->format('M d, Y'), 'time' => \Carbon\Carbon::parse($scheduledSlot)->format('g:i A')]) }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- ============ NOTES ============ --}}
            <div class="bg-white rounded-2xl shadow-sm px-4 py-4">
                <label class="block text-sm font-medium text-stone-700 mb-1.5">
                    {{ __('buyer.notes_optional') }} <span class="text-stone-400 text-xs font-normal">({{ __('delivery.optional') }})</span>
                </label>
                <textarea wire:model="notes" rows="2"
                          placeholder="{{ __('buyer.notes_placeholder') }}"
                          class="w-full border-0 bg-stone-50 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 resize-none"></textarea>
            </div>

            {{-- ============ ORDER SUMMARY ============ --}}
            <div class="bg-white rounded-2xl shadow-sm px-4 py-4">
                <p class="text-sm font-semibold text-stone-800 mb-3">{{ __('buyer.order_summary') }}</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-stone-600">
                        <span>{{ __('buyer.subtotal') }} ({{ count($selectedItemIds) }} {{ Str::plural('item', count($selectedItemIds)) }})</span>
                        <span class="font-medium">₱{{ number_format($total, 2) }}</span>
                    </div>
                    @if($fulfillmentMethod === 'delivery')
                        <div class="flex justify-between text-stone-500">
                            <span>{{ __('buyer.delivery_fee_estimated') }}</span>
                            <span class="font-medium">₱{{ number_format($estimatedDeliveryFee, 2) }}</span>
                        </div>
                    @else
                        <div class="flex justify-between text-stone-500">
                            <span>{{ __('buyer.pickup_fee') }}</span>
                            <span class="text-green-600 font-medium">{{ __('buyer.free') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-stone-400">
                        <span>{{ __('buyer.voucher_discount') }}</span>
                        <span>₱0.00</span>
                    </div>
                </div>
                <div class="border-t border-stone-100 my-3"></div>
                <div class="flex justify-between font-bold text-stone-800">
                    <span>{{ __('buyer.total') }}</span>
                    <span class="text-orange-600 text-lg">₱{{ number_format($grandTotal, 2) }}</span>
                </div>
                @if($fulfillmentMethod === 'delivery')
                    <p class="text-[11px] text-stone-400 mt-2">{{ __('buyer.delivery_fee_note') }}</p>
                @endif
                @if($checkoutItemsBySeller->count() > 1)
                    <p class="text-xs text-stone-400 mt-3 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ __('buyer.multi_seller_note', ['count' => $checkoutItemsBySeller->count()]) }}
                    </p>
                @endif

                <button wire:click="checkout" wire:loading.attr="disabled" wire:target="checkout"
                        class="w-full mt-4 bg-orange-600 text-white font-semibold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all disabled:opacity-50 disabled:pointer-events-none shadow-sm shadow-orange-200">
                    <span wire:loading.remove wire:target="checkout">{{ __('buyer.place_order') }}</span>
                    <span wire:loading wire:target="checkout" class="flex items-center justify-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        {{ __('buyer.placing_order') }}
                    </span>
                </button>
            </div>

            @if($message)
                <div class="flex items-start gap-2 bg-red-50 rounded-xl px-4 py-3 text-sm text-red-600">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ $message }}
                </div>
            @endif

            <p class="text-center text-xs text-stone-400 flex items-center justify-center gap-1.5 pt-1">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                {{ __('buyer.secure_order_note') }}
            </p>
        </div>

        {{-- ============ MODAL: Pick-up point picker ============ --}}
        <div x-show="showPickupModal" x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-black/40" @click="showPickupModal = false"></div>
            <div class="relative bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl max-h-[80vh] overflow-y-auto"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="sticky top-0 bg-white flex items-center justify-between px-5 py-4 border-b border-stone-100">
                    <p class="font-bold text-stone-800">{{ __('buyer.select_pickup_point_modal_title') }}</p>
                    <button @click="showPickupModal = false" class="text-stone-400 hover:text-stone-600 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="divide-y divide-stone-100">
                    @forelse($pickupPoints as $point)
                        <button type="button" wire:click="$set('pickupPointId', {{ $point->id }})" @click="showPickupModal = false"
                                class="w-full flex items-start gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                            <div class="w-5 h-5 rounded-full border-2 shrink-0 mt-0.5 flex items-center justify-center {{ $pickupPointId === $point->id ? 'border-orange-500' : 'border-stone-300' }}">
                                @if($pickupPointId === $point->id)
                                    <div class="w-2.5 h-2.5 rounded-full bg-orange-500"></div>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-stone-800">{{ $point->name }}</p>
                                <p class="text-xs text-stone-400 mt-0.5">{{ $point->address }}</p>
                                @if($point->contact_person)
                                    <p class="text-xs text-stone-400">{{ $point->contact_person }} · {{ $point->contact_phone }}</p>
                                @endif
                            </div>
                        </button>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-stone-400">{{ __('buyer.no_pickup_points') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ============ MODAL: Payment method bottom sheet ============ --}}
        <div x-show="showPaymentModal" x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-black/40" @click="showPaymentModal = false"></div>
            <div class="relative bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl max-h-[80vh] overflow-y-auto"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-center justify-between px-5 py-4 border-b border-stone-100">
                    <p class="font-bold text-stone-800">{{ __('buyer.payment_method_heading') }}</p>
                    <button @click="showPaymentModal = false" class="text-stone-400 hover:text-stone-600 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="divide-y divide-stone-100">
                    <button type="button" wire:click="$set('paymentMethod','cod')" @click="showPaymentModal = false"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-amber-100 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800">{{ __('buyer.payment_method_cod') }}</p>
                            <p class="text-xs text-stone-400">{{ __('buyer.pay_on_pickup') }}</p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 shrink-0 {{ $paymentMethod === 'cod' ? 'border-orange-500 bg-orange-500' : 'border-stone-300' }}"></div>
                    </button>

                    <button type="button" wire:click="$set('paymentMethod','gcash')" @click="showPaymentModal = false"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800 flex items-center gap-1.5">
                                GCash / Card
                                <span class="text-[10px] font-bold bg-blue-600 text-white px-1.5 py-0.5 rounded-full leading-none">PayMongo</span>
                            </p>
                            <p class="text-xs text-stone-400">{{ __('buyer.secure_online_payment') }}</p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 shrink-0 {{ $paymentMethod === 'gcash' ? 'border-blue-500 bg-blue-500' : 'border-stone-300' }}"></div>
                    </button>

                    <button type="button" wire:click="$set('paymentMethod','bank_transfer')" @click="showPaymentModal = false"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800">{{ __('buyer.payment_method_bank_transfer') }}</p>
                            <p class="text-xs text-stone-400">{{ __('buyer.transfer_to_seller') }}</p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 shrink-0 {{ $paymentMethod === 'bank_transfer' ? 'border-orange-500 bg-orange-500' : 'border-stone-300' }}"></div>
                    </button>
                </div>
                <div class="p-4">
                    <button @click="showPaymentModal = false" class="w-full py-3 rounded-xl bg-stone-100 text-stone-600 font-medium text-sm hover:bg-stone-200 transition-colors">{{ __('buyer.done') }}</button>
                </div>
            </div>
        </div>

        {{-- ============ MODAL: Vouchers (stub) ============ --}}
        <div x-show="showVoucherModal" x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-black/40" @click="showVoucherModal = false"></div>
            <div class="relative bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl max-h-[80vh] overflow-y-auto"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-center justify-between px-5 py-4 border-b border-stone-100">
                    <p class="font-bold text-stone-800">{{ __('buyer.vouchers') }}</p>
                    <button @click="showVoucherModal = false" class="text-stone-400 hover:text-stone-600 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="px-5 py-12 text-center">
                    <div class="w-14 h-14 rounded-full bg-stone-100 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-600">{{ __('buyer.no_vouchers_yet') }}</p>
                    <p class="text-xs text-stone-400 mt-1">{{ __('buyer.vouchers_check_back') }}</p>
                </div>
            </div>
        </div>
    @endif
</div>
