<div x-data="{ showPaymentModal: false, showVoucherModal: false }">
    @if($items->isEmpty())
        <x-ui.empty-state icon="🛒" :title="__('buyer.cart_empty_heading')" :body="__('buyer.cart_empty_sub')">
            <x-ui.button :href="route('catalog')">{{ __('buyer.browse_products') }}</x-ui.button>
        </x-ui.empty-state>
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
                               class="w-[18px] h-[18px] rounded border-stone-300 text-brand-600 focus:ring-brand-400 focus:ring-offset-0 shrink-0">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        <span class="text-sm font-semibold text-stone-800 truncate">{{ $group['seller']->business_name ?? $group['seller']->user->name }}</span>
                    </label>

                    {{-- Items --}}
                    <div class="divide-y divide-stone-100">
                        @foreach($group['items'] as $item)
                            <div class="flex gap-3 px-4 py-3.5">
                                <label class="-m-3 p-3 self-start shrink-0 cursor-pointer">
                                    <input type="checkbox" wire:model.live="selectedItemIds" value="{{ $item->id }}"
                                           aria-label="{{ $item->product->localized_name }}"
                                           class="block w-[18px] h-[18px] rounded border-stone-300 text-brand-600 focus:ring-brand-400 focus:ring-offset-0">
                                </label>

                                @if($item->product->thumbnail)
                                    <img src="{{ storage_url($item->product->thumbnail) }}"
                                         alt="{{ $item->product->localized_name }}"
                                         class="w-16 h-16 rounded-xl object-cover shrink-0"
                                         loading="lazy" decoding="async">
                                @else
                                    <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-brand-50 to-warning-50 flex items-center justify-center text-xl shrink-0">
                                        {{ $item->product->category->icon ?? '🛒' }}
                                    </div>
                                @endif

                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-stone-800 leading-snug truncate">{{ $item->product->localized_name }}</p>
                                    @if($item->variant)
                                        <span class="inline-block mt-1 text-[11px] bg-stone-100 text-stone-500 px-1.5 py-0.5 rounded-full font-medium">{{ $item->variant->label }}</span>
                                    @endif
                                    <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
                                        <p class="text-sm font-bold text-stone-800"><x-ui.price :amount="$item->effectivePrice()" /></p>

                                        {{-- Qty stepper --}}
                                        <div class="flex items-center bg-stone-50 border border-stone-200 rounded-xl">
                                            <button wire:click="updateQty({{ $item->id }}, {{ $item->qty - 1 }})" aria-label="{{ __('product.decrease_qty') }}"
                                                    class="w-11 h-11 rounded-xl flex items-center justify-center text-stone-600 hover:bg-white active:bg-stone-100 transition-colors text-base">−</button>
                                            <span class="min-w-[2rem] text-center font-semibold text-stone-700 text-sm tabular-nums">{{ $item->qty }}</span>
                                            <button wire:click="updateQty({{ $item->id }}, {{ $item->qty + 1 }})" aria-label="{{ __('product.increase_qty') }}"
                                                    class="w-11 h-11 rounded-xl flex items-center justify-center text-stone-600 hover:bg-white active:bg-stone-100 transition-colors text-base">+</button>
                                        </div>
                                    </div>
                                </div>

                                <button wire:click="remove({{ $item->id }})" wire:loading.attr="disabled" wire:target="remove({{ $item->id }})"
                                        title="{{ __('buyer.remove_item_tooltip') }}" aria-label="{{ __('buyer.remove_item_tooltip') }}"
                                        class="w-11 h-11 -mr-2 -mt-2 flex items-center justify-center rounded-xl text-stone-400 hover:text-danger-600 hover:bg-danger-50 transition-colors shrink-0 self-start">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <x-ui.flash type="error" :message="$message" />
        </div>

        {{-- Sticky bar: select-all + running total of selected + Check out (N).
             bottom-16 clears the fixed bottom app nav (layouts.app, mobile/
             tablet only, buyers); lg:bottom-0 flush again once that nav
             disappears at the lg breakpoint. --}}
        <div class="fixed bottom-[calc(4rem+env(safe-area-inset-bottom))] lg:bottom-0 inset-x-0 bg-white border-t border-stone-200 shadow-[0_-4px_16px_rgba(0,0,0,0.06)] z-40">
            <div class="max-w-2xl mx-auto px-4 py-3 flex items-center gap-2 sm:gap-3">
                <label class="flex items-center gap-2 min-h-[44px] cursor-pointer shrink-0">
                    <input type="checkbox" wire:click="toggleAll"
                           x-effect="$el.indeterminate = {{ $someSelected ? 'true' : 'false' }}"
                           {{ $allSelected ? 'checked' : '' }}
                           class="w-[18px] h-[18px] rounded border-stone-300 text-brand-600 focus:ring-brand-400 focus:ring-offset-0">
                    <span class="text-sm font-medium text-stone-600">{{ __('buyer.select_all') }}</span>
                </label>
                <div class="flex-1 min-w-0 text-right">
                    <p class="text-[11px] text-stone-400 uppercase tracking-wide leading-none">{{ __('buyer.total') }}</p>
                    <p class="text-base sm:text-lg font-bold text-brand-600 leading-tight tabular-nums"><x-ui.price :amount="$total" /></p>
                </div>
                <x-ui.button wire:click="proceedToCheckout" size="sm" class="shrink-0 shadow-brand-200 sm:px-6 sm:text-base" :disabled="count($selectedItemIds) === 0">
                    {{ __('buyer.checkout_button', ['count' => count($selectedItemIds)]) }}
                </x-ui.button>
            </div>
        </div>
    @else
        {{-- ================================================================ --}}
        {{-- STEP 2: CHECKOUT — pickup point, payment, place order            --}}
        {{-- ================================================================ --}}
        <div class="space-y-3">

            <button wire:click="backToCart" class="inline-flex items-center gap-1.5 min-h-[44px] text-sm text-stone-500 hover:text-brand-600 font-medium transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                @if($buyNowMode)
                    {{ __('buyer.continue_shopping') }}
                @else
                    {{ __('buyer.back_to_cart') }} ({{ trans_choice('buyer.item_count', count($selectedItemIds), ['count' => count($selectedItemIds)]) }})
                @endif
            </button>

            {{-- ============ FULFILLMENT METHOD (panel feedback items 10-11) ============ --}}
            <div class="bg-white rounded-2xl shadow-sm p-4">
                <p class="text-sm font-semibold text-stone-700 mb-3">{{ __('delivery.fulfillment_method_label') }}</p>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" wire:click="$set('fulfillmentMethod', 'pickup')"
                            class="text-left px-4 py-3 rounded-xl border-2 transition-colors {{ $fulfillmentMethod === 'pickup' ? 'border-brand-500 bg-brand-50' : 'border-stone-200' }}">
                        <p class="text-sm font-semibold text-stone-800">{{ __('delivery.fulfillment_pickup') }}</p>
                        <p class="text-xs text-stone-400 mt-0.5">{{ __('delivery.fulfillment_pickup_sub') }}</p>
                    </button>
                    <button type="button" wire:click="$set('fulfillmentMethod', 'delivery')"
                            class="text-left px-4 py-3 rounded-xl border-2 transition-colors {{ $fulfillmentMethod === 'delivery' ? 'border-brand-500 bg-brand-50' : 'border-stone-200' }}">
                        <p class="text-sm font-semibold text-stone-800">{{ __('delivery.fulfillment_delivery') }}</p>
                        <p class="text-xs text-stone-400 mt-0.5">{{ __('delivery.fulfillment_delivery_sub') }}</p>
                    </button>
                </div>
            </div>

            @if($fulfillmentMethod === 'pickup')
                {{-- ============ PICK-UP AT THE SELLER'S LOCATION ============ --}}
                {{-- Pickup happens at each seller's own location (one order per
                     seller), not a shared pickup point. --}}
                <div class="bg-white rounded-2xl shadow-sm p-4">
                    <p class="text-sm font-semibold text-stone-700">{{ __('buyer.pickup_location_heading') }}</p>
                    <p class="text-xs text-stone-400 mt-0.5 mb-3">{{ __('buyer.pickup_location_sub') }}</p>
                    <div class="space-y-4">
                        @foreach($checkoutItemsBySeller as $group)
                            <x-pickup-location :seller="$group['seller']" />
                        @endforeach
                    </div>
                </div>
            @else
                {{-- ============ DELIVERY ADDRESS (TikTok-Shop-style block) ============ --}}
                <div class="bg-white rounded-2xl shadow-sm p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-4 h-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span class="text-sm font-semibold text-stone-700">{{ __('delivery.delivery_address_label') }}</span>
                    </div>

                    {{-- Recipient — who's picking this up, not necessarily editable here --}}
                    <div class="flex items-center gap-2 text-sm text-stone-600 mb-3 pb-3 border-b border-stone-100">
                        <span class="font-semibold text-stone-800">{{ auth()->user()->name }}</span>
                        <span class="text-stone-300">·</span>
                        <span>{{ auth()->user()->phone }}</span>
                    </div>

                    {{-- Province → Municipality → Barangay (barangays follow the town; config/locations.php) --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                        <x-ui.input :label="__('location.province')" :value="config('locations.province')" disabled />
                        <x-ui.input as="select" :label="__('location.municipality')" wire:model.live="deliveryMunicipality">
                            <option value="">{{ __('location.select_municipality') }}</option>
                            @foreach(array_keys(\App\Support\Locations::all()) as $m)
                                <option value="{{ $m }}">{{ $m }}</option>
                            @endforeach
                        </x-ui.input>
                        <x-ui.input as="select" :label="__('location.barangay')" wire:model="deliveryBarangay" :disabled="$deliveryMunicipality === ''">
                            <option value="">{{ $deliveryMunicipality === '' ? __('location.select_municipality_first') : __('location.select_barangay') }}</option>
                            @foreach(\App\Support\Locations::barangays($deliveryMunicipality) as $b)
                                <option value="{{ $b }}">{{ $b }}</option>
                            @endforeach
                        </x-ui.input>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <x-ui.input :label="__('delivery.purok_label')" wire:model="deliveryPurok" :placeholder="__('delivery.purok_placeholder')" autocomplete="address-line2" />
                        <x-ui.input :label="__('delivery.street_label') . ' (' . __('delivery.optional') . ')'" wire:model="deliveryStreet" :placeholder="__('delivery.street_placeholder')" autocomplete="address-line1" />
                    </div>

                    <x-ui.input class="mt-3" :label="__('delivery.landmark_label') . ' (' . __('delivery.optional') . ')'" wire:model="deliveryLandmark" :placeholder="__('delivery.landmark_placeholder')" />

                    {{-- Optional exact drop-off pin (saved on the order; the rider navigates to it) --}}
                    <div class="mt-3">
                        <p class="text-xs font-medium text-stone-600">
                            {{ __('location.pin_title') }} <span class="text-stone-400 font-normal">{{ __('location.pin_optional') }}</span>
                        </p>
                        <x-pin-map class="mt-1.5" wire-lat="deliveryLat" wire-lng="deliveryLng"
                                   :lat="$deliveryLat" :lng="$deliveryLng" :town="$deliveryMunicipality"
                                   wire:key="delivery-pin-map" />
                    </div>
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
                                         alt="{{ $item->product->localized_name }}"
                                         class="w-12 h-12 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                                @else
                                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-brand-50 to-warning-50 flex items-center justify-center text-lg shrink-0">
                                        {{ $item->product->category->icon ?? '🛒' }}
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-stone-700 truncate">{{ $item->product->localized_name }} <span class="text-stone-400">× {{ $item->qty }}</span></p>
                                    @if($item->variant)
                                        <span class="text-[11px] text-stone-400">{{ $item->variant->label }}</span>
                                    @endif
                                </div>
                                <p class="text-sm font-semibold text-stone-700 shrink-0"><x-ui.price :amount="$item->effectivePrice() * $item->qty" /></p>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between px-4 py-2.5 bg-stone-50/70 text-xs">
                        <span class="text-stone-500 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            {{ __('buyer.ready_for_pickup_days') }}
                        </span>
                        <span class="font-semibold text-stone-600"><x-ui.price :amount="$group['total']" /></span>
                    </div>
                </div>
            @endforeach

            {{-- ============ VOUCHERS (UI stub) ============ --}}
            <div class="bg-white rounded-2xl shadow-sm">
                <button type="button" @click="showVoucherModal = true" class="w-full flex items-center gap-3 px-4 py-3.5 text-left hover:bg-stone-50 transition-colors rounded-xl">
                    <svg class="w-5 h-5 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"/></svg>
                    <span class="flex-1 text-sm font-medium text-stone-700">{{ __('buyer.vouchers') }}</span>
                    <span class="text-xs text-stone-400">{{ __('buyer.select_voucher') }}</span>
                    <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            {{-- ============ PAYMENT METHOD ============ --}}
            <div class="bg-white rounded-2xl shadow-sm">
                <button type="button" @click="showPaymentModal = true" class="w-full flex items-center gap-3 px-4 py-3.5 text-left hover:bg-stone-50 transition-colors rounded-xl">
                    @php
                        $methodMeta = [
                            'cod'           => ['label' => $fulfillmentMethod === 'delivery' ? __('buyer.payment_method_cod') : __('buyer.payment_method_cash'), 'icon' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z', 'color' => 'text-warning-600'],
                            'gcash'         => ['label' => __('buyer.payment_method_gcash'), 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', 'color' => 'text-info-600'],
                            'bank_transfer' => ['label' => __('buyer.payment_method_bank_transfer'), 'icon' => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z', 'color' => 'text-success-600'],
                        ];
                        $current = $methodMeta[$paymentMethod];
                    @endphp
                    <svg class="w-5 h-5 {{ $current['color'] }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $current['icon'] }}"/></svg>
                    <span class="flex-1 text-sm font-medium text-stone-700">{{ $current['label'] }}</span>
                    <span class="text-xs font-semibold text-brand-600">{{ __('buyer.change') }}</span>
                    <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>

            {{-- Only for pickup: a delivery order has no pickup to schedule. --}}
            @if($fulfillmentMethod === 'pickup')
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
                               class="w-full min-h-[44px] border-0 bg-stone-50 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
                        <select wire:model="scheduledSlot"
                                class="w-full min-h-[44px] border-0 bg-stone-50 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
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
                        <div class="flex items-center gap-2 bg-success-50 rounded-lg px-3 py-2">
                            <svg class="w-3.5 h-3.5 text-success-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <p class="text-xs text-success-700 font-medium">
                                {{ __('buyer.scheduled_summary', ['date' => \Carbon\Carbon::parse($scheduledDate)->format('M d, Y'), 'time' => \Carbon\Carbon::parse($scheduledSlot)->format('g:i A')]) }}
                            </p>
                        </div>
                    @endif
                </div>
            @endif

            {{-- ============ NOTES ============ --}}
            <div class="bg-white rounded-2xl shadow-sm px-4 py-4">
                <label class="block text-sm font-medium text-stone-700 mb-1.5">
                    {{ __('buyer.notes_optional') }} <span class="text-stone-400 text-xs font-normal">({{ __('delivery.optional') }})</span>
                </label>
                <textarea wire:model="notes" rows="2"
                          placeholder="{{ __('buyer.notes_placeholder') }}"
                          class="w-full border-0 bg-stone-50 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 resize-none"></textarea>
            </div>

            {{-- ============ ORDER SUMMARY ============ --}}
            <div class="bg-white rounded-2xl shadow-sm px-4 py-4">
                <p class="text-sm font-semibold text-stone-800 mb-3">{{ __('buyer.order_summary') }}</p>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-stone-600">
                        <span>{{ __('buyer.subtotal') }} ({{ trans_choice('buyer.item_count', count($selectedItemIds), ['count' => count($selectedItemIds)]) }})</span>
                        <span class="font-medium"><x-ui.price :amount="$total" /></span>
                    </div>
                    @if($fulfillmentMethod === 'delivery')
                        <div class="flex justify-between text-stone-500">
                            <span>{{ __('buyer.delivery_fee_estimated') }}</span>
                            <span class="font-medium"><x-ui.price :amount="$estimatedDeliveryFee" /></span>
                        </div>
                    @else
                        <div class="flex justify-between text-stone-500">
                            <span>{{ __('buyer.pickup_fee') }}</span>
                            <span class="text-success-600 font-medium">{{ __('buyer.free') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between text-stone-400">
                        <span>{{ __('buyer.voucher_discount') }}</span>
                        <x-ui.price :amount="0" />
                    </div>
                </div>
                <div class="border-t border-stone-100 my-3"></div>
                <div class="flex justify-between font-bold text-stone-800">
                    <span>{{ __('buyer.total') }}</span>
                    <span class="text-brand-600 text-lg"><x-ui.price :amount="$grandTotal" /></span>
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

                <x-ui.button wire:click="checkout" size="lg" block class="mt-4 shadow-brand-200">
                    <span wire:loading.remove wire:target="checkout">{{ __('buyer.place_order') }}</span>
                    <span wire:loading wire:target="checkout">{{ __('buyer.placing_order') }}</span>
                </x-ui.button>
            </div>

            <x-ui.flash type="error" :message="$message" />

            <p class="text-center text-xs text-stone-400 flex items-center justify-center gap-1.5 pt-1">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                {{ __('buyer.secure_order_note') }}
            </p>
        </div>

        {{-- ============ MODAL: Payment method bottom sheet ============ --}}
        <div x-show="showPaymentModal" x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-black/40" @click="showPaymentModal = false"></div>
            <div class="relative bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl max-h-[80vh] overflow-y-auto pb-[env(safe-area-inset-bottom)]"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-center justify-between px-5 py-4 border-b border-stone-100">
                    <p class="font-bold text-stone-800">{{ __('buyer.payment_method_heading') }}</p>
                    <button type="button" @click="showPaymentModal = false" aria-label="{{ __('ui.close') }}" class="-m-2 w-11 h-11 flex items-center justify-center rounded-xl text-stone-400 hover:text-stone-600 hover:bg-stone-100 transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="divide-y divide-stone-100">
                    <button type="button" wire:click="$set('paymentMethod','cod')" @click="showPaymentModal = false"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-warning-100 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-warning-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800">{{ $fulfillmentMethod === 'delivery' ? __('buyer.payment_method_cod') : __('buyer.payment_method_cash') }}</p>
                            <p class="text-xs text-stone-400">{{ $fulfillmentMethod === 'delivery' ? __('buyer.pay_on_delivery') : __('buyer.pay_on_pickup') }}</p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 shrink-0 {{ $paymentMethod === 'cod' ? 'border-brand-500 bg-brand-500' : 'border-stone-300' }}"></div>
                    </button>

                    <button type="button" wire:click="$set('paymentMethod','gcash')" @click="showPaymentModal = false"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-info-100 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-info-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800 flex items-center gap-1.5">
                                {{ __('buyer.payment_method_gcash') }}
                                <span class="text-[11px] font-bold bg-info-600 text-white px-1.5 py-0.5 rounded-full leading-none">PayMongo</span>
                            </p>
                            <p class="text-xs text-stone-400">{{ __('buyer.secure_online_payment') }}</p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 shrink-0 {{ $paymentMethod === 'gcash' ? 'border-info-500 bg-info-500' : 'border-stone-300' }}"></div>
                    </button>

                    <button type="button" wire:click="$set('paymentMethod','bank_transfer')" @click="showPaymentModal = false"
                            class="w-full flex items-center gap-3 px-5 py-4 text-left hover:bg-stone-50 transition-colors">
                        <span class="w-9 h-9 rounded-full bg-success-100 flex items-center justify-center shrink-0">
                            <svg class="w-[18px] h-[18px] text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-stone-800">{{ __('buyer.payment_method_bank_transfer') }}</p>
                            <p class="text-xs text-stone-400">{{ __('buyer.transfer_to_seller') }}</p>
                        </div>
                        <div class="w-4 h-4 rounded-full border-2 shrink-0 {{ $paymentMethod === 'bank_transfer' ? 'border-brand-500 bg-brand-500' : 'border-stone-300' }}"></div>
                    </button>
                </div>
                <div class="p-4">
                    <button type="button" @click="showPaymentModal = false" class="w-full min-h-[44px] py-3 rounded-xl bg-stone-100 text-stone-600 font-medium text-sm hover:bg-stone-200 transition-colors">{{ __('buyer.done') }}</button>
                </div>
            </div>
        </div>

        {{-- ============ MODAL: Vouchers (stub) ============ --}}
        <div x-show="showVoucherModal" x-cloak
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="absolute inset-0 bg-black/40" @click="showVoucherModal = false"></div>
            <div class="relative bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl max-h-[80vh] overflow-y-auto pb-[env(safe-area-inset-bottom)]"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0" x-transition:enter-end="translate-y-0 opacity-100">
                <div class="flex items-center justify-between px-5 py-4 border-b border-stone-100">
                    <p class="font-bold text-stone-800">{{ __('buyer.vouchers') }}</p>
                    <button type="button" @click="showVoucherModal = false" aria-label="{{ __('ui.close') }}" class="-m-2 w-11 h-11 flex items-center justify-center rounded-xl text-stone-400 hover:text-stone-600 hover:bg-stone-100 transition-colors">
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
