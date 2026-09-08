<div>
    @if($items->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 py-20 text-center">
            <div class="w-20 h-20 rounded-full bg-orange-50 flex items-center justify-center mx-auto mb-5">
                <svg class="w-10 h-10 text-orange-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <p class="text-stone-700 font-semibold text-lg mb-1">Your cart is empty</p>
            <p class="text-stone-400 text-sm mb-6 max-w-xs mx-auto">Add items from the catalog and they will appear here</p>
            <a href="{{ route('catalog') }}"
               class="inline-flex items-center gap-2 bg-orange-600 text-white font-semibold px-6 py-3 rounded-xl hover:bg-orange-700 active:scale-95 transition-all text-sm shadow-sm shadow-orange-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                Browse Products
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Cart Items --}}
            <div class="lg:col-span-2">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-stone-800">
                        Cart
                        <span class="text-stone-400 font-normal text-sm ml-1">({{ $items->count() }} {{ Str::plural('item', $items->count()) }})</span>
                    </h2>
                </div>

                <div class="space-y-3">
                    @foreach($items as $item)
                        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex flex-col sm:flex-row gap-3 sm:gap-4 hover:border-orange-200 hover:shadow transition-all group">

                            {{-- Top row: image + info --}}
                            <div class="flex gap-3 flex-1 min-w-0">
                                {{-- Product image --}}
                                @if($item->product->thumbnail)
                                    <img src="{{ asset('storage/' . $item->product->thumbnail) }}"
                                         class="w-20 h-20 rounded-xl object-cover shrink-0 border border-stone-100"
                                         loading="lazy" decoding="async">
                                @else
                                    <div class="w-20 h-20 rounded-xl bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-2xl shrink-0 border border-orange-100">
                                        {{ $item->product->category->icon ?? '🛒' }}
                                    </div>
                                @endif

                                {{-- Product info --}}
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-stone-800 leading-snug">{{ $item->product->name_en }}</p>
                                    @if($item->variant)
                                        <span class="inline-block mt-1 text-xs bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-medium">{{ $item->variant->label }}</span>
                                    @endif
                                    <p class="text-xs text-stone-400 mt-1">by {{ $item->product->seller->user->name }}</p>
                                    <p class="text-orange-600 font-bold mt-1.5 text-sm">₱{{ number_format($item->effectivePrice(), 2) }} <span class="text-stone-400 font-normal">each</span></p>
                                </div>
                            </div>

                            {{-- Bottom on mobile / side on sm+: Qty controls + remove --}}
                            <div class="flex items-center sm:flex-col sm:items-end justify-between shrink-0 gap-3 pt-3 sm:pt-0 border-t sm:border-t-0 border-stone-100">
                                {{-- Remove button --}}
                                <button wire:click="remove({{ $item->id }})"
                                        wire:loading.attr="disabled"
                                        title="Remove item"
                                        class="text-stone-300 hover:text-red-500 transition-colors p-2 rounded-lg hover:bg-red-50 active:scale-90 min-h-[44px] min-w-[44px] flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>

                                {{-- Qty stepper --}}
                                <div class="flex items-center gap-1 bg-stone-50 rounded-xl border border-stone-200 p-0.5">
                                    <button wire:click="updateQty({{ $item->id }}, {{ $item->qty - 1 }})"
                                            class="w-11 h-11 rounded-lg flex items-center justify-center text-stone-500 hover:bg-white hover:text-stone-800 hover:shadow-sm transition-all font-medium text-base">
                                        −
                                    </button>
                                    <span class="w-8 text-center font-semibold text-stone-700 text-sm tabular-nums">{{ $item->qty }}</span>
                                    <button wire:click="updateQty({{ $item->id }}, {{ $item->qty + 1 }})"
                                            class="w-11 h-11 rounded-lg flex items-center justify-center text-stone-500 hover:bg-white hover:text-stone-800 hover:shadow-sm transition-all font-medium text-base">
                                        +
                                    </button>
                                </div>

                                {{-- Line total --}}
                                <div class="text-right sm:text-right">
                                    <p class="text-[10px] text-stone-400 uppercase tracking-wide leading-none mb-1">Item total</p>
                                    <p class="text-sm font-bold text-stone-800 tabular-nums">
                                        ₱{{ number_format($item->effectivePrice() * $item->qty, 2) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Order Summary --}}
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5 h-fit sticky top-20">
                <h2 class="font-bold text-stone-800 mb-4 flex items-center gap-2 pb-4 border-b border-stone-100">
                    <span class="w-7 h-7 rounded-lg bg-orange-50 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    </span>
                    Order Summary
                </h2>

                <div class="space-y-2 mb-3">
                    <div class="flex justify-between text-sm text-stone-600">
                        <span>Subtotal ({{ $items->count() }} {{ Str::plural('item', $items->count()) }})</span>
                        <span class="font-semibold">₱{{ number_format($total, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm text-stone-500">
                        <span>Pickup fee</span>
                        <span class="text-green-600 font-semibold">Free</span>
                    </div>
                </div>

                <div class="border-t border-stone-100 my-3"></div>

                <div class="flex justify-between font-bold text-stone-800 mb-5">
                    <span>Total</span>
                    <span class="text-orange-600 text-lg">₱{{ number_format($total, 2) }}</span>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-stone-700 mb-2">Payment Method</label>
                    <div class="grid grid-cols-1 gap-2">

                        {{-- Cash on Delivery --}}
                        <button type="button" wire:click="$set('paymentMethod','cod')"
                                class="flex items-center gap-3 w-full px-3 py-3 rounded-xl border text-left transition-all
                                       {{ $paymentMethod === 'cod' ? 'border-orange-500 bg-orange-50 ring-1 ring-orange-400' : 'border-stone-200 hover:border-stone-300 bg-white' }}">
                            <span class="w-9 h-9 rounded-lg bg-amber-100 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-stone-800">Cash on Delivery</p>
                                <p class="text-xs text-stone-400">Pay when you pick up your order</p>
                            </div>
                            <div class="w-4 h-4 rounded-full border-2 shrink-0 flex items-center justify-center
                                        {{ $paymentMethod === 'cod' ? 'border-orange-500' : 'border-stone-300' }}">
                                @if($paymentMethod === 'cod')
                                    <div class="w-2 h-2 rounded-full bg-orange-500"></div>
                                @endif
                            </div>
                        </button>

                        {{-- GCash / Card via PayMongo --}}
                        <button type="button" wire:click="$set('paymentMethod','gcash')"
                                class="flex items-center gap-3 w-full px-3 py-3 rounded-xl border text-left transition-all
                                       {{ $paymentMethod === 'gcash' ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-400' : 'border-stone-200 hover:border-stone-300 bg-white' }}">
                            <span class="w-9 h-9 rounded-lg bg-blue-100 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-stone-800 flex items-center gap-1.5">
                                    GCash / Card
                                    <span class="text-[10px] font-bold bg-blue-600 text-white px-1.5 py-0.5 rounded-full leading-none">PayMongo</span>
                                </p>
                                <p class="text-xs text-stone-400">Secure online payment — GCash or debit/credit card</p>
                            </div>
                            <div class="w-4 h-4 rounded-full border-2 shrink-0 flex items-center justify-center
                                        {{ $paymentMethod === 'gcash' ? 'border-blue-500' : 'border-stone-300' }}">
                                @if($paymentMethod === 'gcash')
                                    <div class="w-2 h-2 rounded-full bg-blue-500"></div>
                                @endif
                            </div>
                        </button>

                        {{-- Bank Transfer --}}
                        <button type="button" wire:click="$set('paymentMethod','bank_transfer')"
                                class="flex items-center gap-3 w-full px-3 py-3 rounded-xl border text-left transition-all
                                       {{ $paymentMethod === 'bank_transfer' ? 'border-orange-500 bg-orange-50 ring-1 ring-orange-400' : 'border-stone-200 hover:border-stone-300 bg-white' }}">
                            <span class="w-9 h-9 rounded-lg bg-green-100 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                                </svg>
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-stone-800">Bank Transfer</p>
                                <p class="text-xs text-stone-400">Transfer to seller's bank account</p>
                            </div>
                            <div class="w-4 h-4 rounded-full border-2 shrink-0 flex items-center justify-center
                                        {{ $paymentMethod === 'bank_transfer' ? 'border-orange-500' : 'border-stone-300' }}">
                                @if($paymentMethod === 'bank_transfer')
                                    <div class="w-2 h-2 rounded-full bg-orange-500"></div>
                                @endif
                            </div>
                        </button>
                    </div>

                    {{-- GCash notice --}}
                    @if($paymentMethod === 'gcash')
                        <div class="mt-2 flex items-start gap-2 bg-blue-50 border border-blue-200 rounded-xl px-3 py-2.5 text-xs text-blue-700">
                            <svg class="w-3.5 h-3.5 mt-0.5 shrink-0 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/>
                            </svg>
                            After placing your order you'll be redirected to PayMongo's secure page to complete payment via GCash or card.
                        </div>
                    @endif
                </div>

                @if($pickupPoints->isNotEmpty())
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-stone-700 mb-1.5">Pick-up Point</label>
                        <select wire:model="pickupPointId" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 bg-white">
                            <option value="">Select pick-up point</option>
                            @foreach($pickupPoints as $point)
                                <option value="{{ $point->id }}">{{ $point->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                {{-- Pickup Time Slot --}}
                <div class="mb-4 bg-stone-50 border border-stone-200 rounded-xl p-4 space-y-3">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-sm font-semibold text-stone-700">Schedule Pick-up <span class="text-stone-400 font-normal text-xs">(optional)</span></p>
                    </div>
                    <div>
                        <label class="block text-xs text-stone-500 mb-1.5">Preferred Date</label>
                        <input wire:model="scheduledDate" type="date"
                               min="{{ now()->addDay()->toDateString() }}"
                               max="{{ now()->addDays(14)->toDateString() }}"
                               class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 bg-white">
                    </div>
                    <div>
                        <label class="block text-xs text-stone-500 mb-1.5">Preferred Time Slot</label>
                        <select wire:model="scheduledSlot"
                                class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 bg-white">
                            <option value="">Choose a time…</option>
                            <option value="07:00:00">7:00 AM – 8:00 AM</option>
                            <option value="08:00:00">8:00 AM – 9:00 AM</option>
                            <option value="09:00:00">9:00 AM – 10:00 AM</option>
                            <option value="10:00:00">10:00 AM – 11:00 AM</option>
                            <option value="11:00:00">11:00 AM – 12:00 PM</option>
                            <option value="13:00:00">1:00 PM – 2:00 PM</option>
                            <option value="14:00:00">2:00 PM – 3:00 PM</option>
                            <option value="15:00:00">3:00 PM – 4:00 PM</option>
                            <option value="16:00:00">4:00 PM – 5:00 PM</option>
                        </select>
                    </div>
                    @if($scheduledDate && $scheduledSlot)
                        <div class="flex items-center gap-2 bg-green-50 border border-green-200 rounded-lg px-3 py-2">
                            <svg class="w-3.5 h-3.5 text-green-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                            <p class="text-xs text-green-700 font-medium">
                                Scheduled: {{ \Carbon\Carbon::parse($scheduledDate)->format('M d, Y') }}
                                at {{ \Carbon\Carbon::parse($scheduledSlot)->format('g:i A') }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-stone-700 mb-1.5">
                        Notes
                        <span class="text-stone-400 text-xs font-normal">(optional)</span>
                    </label>
                    <textarea wire:model="notes" rows="2"
                              placeholder="Any special instructions for the seller…"
                              class="w-full border border-stone-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 resize-none"></textarea>
                </div>

                @if($message)
                    <div class="flex items-start gap-2 bg-red-50 border border-red-200 rounded-xl px-3 py-2.5 mb-3 text-sm text-red-600">
                        <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        {{ $message }}
                    </div>
                @endif

                <button wire:click="checkout" wire:loading.attr="disabled"
                        class="w-full bg-orange-600 text-white font-semibold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all disabled:opacity-50 shadow-sm shadow-orange-200">
                    <span wire:loading.remove wire:target="checkout" class="flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        Place Order
                    </span>
                    <span wire:loading wire:target="checkout" class="flex items-center justify-center gap-2">
                        <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        Processing…
                    </span>
                </button>

                <p class="text-center text-xs text-stone-400 mt-3 flex items-center justify-center gap-1.5">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    Secure order · LGU-verified sellers
                </p>
            </div>
        </div>
    @endif
</div>
