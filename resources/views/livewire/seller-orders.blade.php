<div>

    {{-- OTP Confirm Modal --}}
    @if($confirmingOrderId)
        @php $confirmOrder = \App\Models\Order::find($confirmingOrderId); @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-stone-900 text-base leading-tight">{{ __('seller.confirm_delivery_modal_title') }}</h3>
                        <p class="text-xs text-stone-400 mt-0.5">{{ $confirmOrder?->order_number }}</p>
                    </div>
                </div>
                <p class="text-sm text-stone-600 mb-4">
                    {{ __('seller.confirm_delivery_body') }}
                </p>
                <div class="mb-4">
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">{{ __('seller.buyer_otp_label') }}</label>
                    <input wire:model="otpInput"
                           type="text" maxlength="6" inputmode="numeric" pattern="[0-9]*"
                           placeholder="000000"
                           class="w-full border {{ $errors->has('otpInput') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl px-4 py-3 text-2xl font-mono text-center tracking-[0.5em] focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition-all">
                    @error('otpInput')
                        <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex gap-3">
                    <button wire:click="closeOtpConfirm()"
                            class="flex-1 border border-stone-200 text-stone-600 font-semibold py-2.5 rounded-xl hover:bg-stone-50 transition-colors text-sm">
                        {{ __('disputes.cancel') }}
                    </button>
                    <button wire:click="confirmDelivery()" wire:loading.attr="disabled"
                            class="flex-1 bg-green-600 text-white font-semibold py-2.5 rounded-xl hover:bg-green-700 active:scale-95 transition-all text-sm disabled:opacity-60">
                        <span wire:loading.remove wire:target="confirmDelivery">{{ __('seller.confirm_button') }}</span>
                        <span wire:loading wire:target="confirmDelivery">{{ __('seller.verifying') }}</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Filter tabs --}}
    <div class="flex flex-nowrap gap-2 mb-5 overflow-x-auto pb-1 -mx-1 px-1">
        @foreach(['pending' => __('seller.filter_pending'), 'confirmed' => __('seller.filter_confirmed'), 'ready' => __('seller.filter_ready'), 'all' => __('seller.filter_all_orders')] as $val => $label)
            <button wire:click="$set('filter', '{{ $val }}')"
                    class="whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-medium border transition-all active:scale-95
                           {{ $filter === $val
                               ? 'bg-orange-600 text-white border-orange-600 shadow-sm'
                               : 'border-stone-200 text-stone-600 hover:border-orange-300 hover:text-orange-700 bg-white' }}">
                @if($val === 'pending')
                    <span class="w-1.5 h-1.5 rounded-full {{ $filter === $val ? 'bg-amber-300' : 'bg-amber-400' }}"></span>
                @elseif($val === 'confirmed')
                    <span class="w-1.5 h-1.5 rounded-full {{ $filter === $val ? 'bg-blue-300' : 'bg-blue-500' }}"></span>
                @elseif($val === 'ready')
                    <span class="w-1.5 h-1.5 rounded-full {{ $filter === $val ? 'bg-green-300' : 'bg-green-500' }}"></span>
                @endif
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if($groups->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 py-16 text-center">
            <div class="w-14 h-14 rounded-full bg-stone-50 border border-stone-200 flex items-center justify-center mx-auto mb-4">
                <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <p class="text-stone-600 font-semibold text-sm mb-1">{{ __('seller.no_orders_here') }}</p>
            <p class="text-stone-400 text-xs">{{ __('seller.orders_will_appear') }}</p>
        </div>
    @else
        {{-- Desktop table --}}
        <div class="hidden sm:block bg-white rounded-2xl border border-stone-200 overflow-x-auto">
            <table class="w-full text-sm min-w-[720px]">
                <thead class="bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_order') }}</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_products') }}</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_buyer') }}</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_total') }}</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_status') }}</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($groups as $group)
                        <tr class="hover:bg-stone-50 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-mono text-xs text-stone-600 font-medium">{{ $group->order->order_number }}</p>
                                <p class="text-xs text-stone-400 mt-0.5">{{ $group->order->created_at->format('M d, Y') }}</p>
                            </td>
                            <td class="px-5 py-4">
                                @foreach($group->items as $item)
                                    <p class="font-medium text-stone-800">
                                        {{ $item->product->name_en }}
                                        @if($item->variant_label)
                                            <span class="inline-block text-xs bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-medium">{{ $item->variant_label }}</span>
                                        @endif
                                        <span class="text-xs text-stone-400">x{{ $item->qty }}</span>
                                    </p>
                                @endforeach
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-stone-700 font-medium">{{ $group->order->buyer->name }}</p>
                                @if($group->order->scheduled_pickup_at)
                                    <span class="inline-flex items-center gap-1 text-xs text-orange-600 font-medium mt-0.5">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        {{ $group->order->scheduled_pickup_at->format('M d, g:i A') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <span class="font-bold text-orange-600">₱{{ number_format($group->subtotal, 2) }}</span>
                                @if($group->order->delivery_fee > 0)
                                    <p class="text-[10px] text-stone-400 mt-0.5">{{ __('seller.buyer_delivery_fee_note', ['amount' => number_format($group->order->delivery_fee, 2)]) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold
                                    {{ match($group->seller_status) {
                                        'ready'     => 'bg-green-100 text-green-700',
                                        'confirmed' => 'bg-blue-100 text-blue-700',
                                        default     => 'bg-amber-100 text-amber-700',
                                    } }}">{{ __('buyer.status_' . $group->seller_status) }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if($group->seller_status === 'pending')
                                        <button wire:click="confirmOrder({{ $group->order_id }})"
                                                wire:loading.attr="disabled"
                                                class="text-xs px-3 py-1.5 bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:scale-95 transition-all font-medium">
                                            <span wire:loading.remove wire:target="confirmOrder({{ $group->order_id }})">{{ __('seller.confirm_button') }}</span>
                                            <span wire:loading wire:target="confirmOrder({{ $group->order_id }})">…</span>
                                        </button>
                                    @endif
                                    @if($group->seller_status !== 'ready')
                                        <button wire:click="markOrderReady({{ $group->order_id }})"
                                                wire:loading.attr="disabled"
                                                class="text-xs px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 active:scale-95 transition-all font-medium">
                                            <span wire:loading.remove wire:target="markOrderReady({{ $group->order_id }})">{{ __('seller.mark_ready') }}</span>
                                            <span wire:loading wire:target="markOrderReady({{ $group->order_id }})">…</span>
                                        </button>
                                    @endif
                                    @if($group->seller_status === 'ready' && $group->order->status === 'ready' && ! $group->order->isDelivery())
                                        <button wire:click="openOtpConfirm({{ $group->order_id }})"
                                                class="text-xs px-3 py-1.5 bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 active:scale-95 transition-all font-medium flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            {{ __('seller.confirm_delivery_button') }}
                                        </button>
                                    @endif
                                    @if($group->seller_status === 'ready' && $group->order->status === 'ready' && $group->order->isDelivery())
                                        @if(! $group->order->rider_id)
                                            @if($riders->isEmpty())
                                                <span class="text-xs text-stone-400 italic">{{ __('delivery.no_riders_available') }}</span>
                                            @else
                                                <div x-data="{ riderId: '{{ $riders->first()?->id }}' }" class="flex items-center gap-1.5">
                                                    <select x-model="riderId" class="text-xs border border-stone-200 rounded-lg px-2 py-1.5">
                                                        @foreach($riders as $rider)
                                                            @php
                                                                $isSuggested = $rider->municipality && $rider->municipality === auth()->user()->seller->municipality && $rider->rider_status === 'available';
                                                            @endphp
                                                            <option value="{{ $rider->id }}">{{ $rider->name }}{{ $isSuggested ? ' ★ ' . __('delivery.suggested') : '' }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="button" @click="$wire.assignRider({{ $group->order_id }}, riderId)"
                                                            class="text-xs px-3 py-1.5 bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 active:scale-95 transition-all font-medium">
                                                        {{ __('delivery.assign_rider_button') }}
                                                    </button>
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-xs px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-medium">
                                                {{ __('delivery.stage_' . $group->order->delivery_status) }}
                                            </span>
                                        @endif
                                    @endif
                                    <a href="{{ route('messages.start', $group->order->buyer_id) }}"
                                       class="text-xs px-3 py-1.5 border border-stone-200 text-stone-600 rounded-lg hover:bg-orange-50 hover:text-orange-700 hover:border-orange-200 transition-all font-medium flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                        {{ __('buyer.message_link') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-5 py-4 border-t border-stone-100">{{ $groups->links() }}</div>
        </div>

        {{-- Mobile cards --}}
        <div class="sm:hidden space-y-3">
            @foreach($groups as $group)
                <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                    <div class="h-1 w-full {{ match($group->seller_status) {
                        'ready'     => 'bg-green-400',
                        'confirmed' => 'bg-blue-400',
                        default     => 'bg-amber-400',
                    } }}"></div>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div>
                                <p class="font-mono text-xs text-stone-500">{{ $group->order->order_number }}</p>
                                @foreach($group->items as $item)
                                    <p class="font-semibold text-stone-800 mt-1 leading-snug">
                                        {{ $item->product->name_en }}
                                        @if($item->variant_label)
                                            <span class="inline-block text-xs bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-medium">{{ $item->variant_label }}</span>
                                        @endif
                                        <span class="text-xs text-stone-400">x{{ $item->qty }}</span>
                                    </p>
                                @endforeach
                            </div>
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold
                                {{ match($group->seller_status) {
                                    'ready'     => 'bg-green-100 text-green-700',
                                    'confirmed' => 'bg-blue-100 text-blue-700',
                                    default     => 'bg-amber-100 text-amber-700',
                                } }}">{{ __('buyer.status_' . $group->seller_status) }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm mb-3">
                            <span class="text-stone-500">{{ $group->order->buyer->name }}</span>
                            <span class="text-right">
                                <span class="font-bold text-orange-600">₱{{ number_format($group->subtotal, 2) }}</span>
                                @if($group->order->delivery_fee > 0)
                                    <span class="block text-[10px] text-stone-400">{{ __('seller.buyer_delivery_fee_note', ['amount' => number_format($group->order->delivery_fee, 2)]) }}</span>
                                @endif
                            </span>
                        </div>
                        @if($group->order->scheduled_pickup_at)
                            <div class="flex items-center gap-1 text-xs text-orange-600 font-medium mb-3">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ __('seller.pickup_prefix', ['date' => $group->order->scheduled_pickup_at->format('M d, g:i A')]) }}
                            </div>
                        @endif
                        <div class="flex gap-2 flex-wrap pt-3 border-t border-stone-100">
                            @if($group->seller_status === 'pending')
                                <button wire:click="confirmOrder({{ $group->order_id }})" wire:loading.attr="disabled"
                                        class="text-xs px-3.5 py-2.5 min-h-[40px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:scale-95 transition-all font-medium">
                                    <span wire:loading.remove wire:target="confirmOrder({{ $group->order_id }})">{{ __('seller.confirm_button') }}</span>
                                    <span wire:loading wire:target="confirmOrder({{ $group->order_id }})">…</span>
                                </button>
                            @endif
                            @if($group->seller_status !== 'ready')
                                <button wire:click="markOrderReady({{ $group->order_id }})" wire:loading.attr="disabled"
                                        class="text-xs px-3.5 py-2.5 min-h-[40px] bg-green-600 text-white rounded-lg hover:bg-green-700 active:scale-95 transition-all font-medium">
                                    <span wire:loading.remove wire:target="markOrderReady({{ $group->order_id }})">{{ __('seller.mark_ready') }}</span>
                                    <span wire:loading wire:target="markOrderReady({{ $group->order_id }})">…</span>
                                </button>
                            @endif
                            @if($group->seller_status === 'ready' && $group->order->status === 'ready' && ! $group->order->isDelivery())
                                <button wire:click="openOtpConfirm({{ $group->order_id }})"
                                        class="text-xs px-3.5 py-2.5 min-h-[40px] bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 active:scale-95 transition-all font-medium">
                                    {{ __('seller.confirm_delivery_button') }}
                                </button>
                            @endif
                            @if($group->seller_status === 'ready' && $group->order->status === 'ready' && $group->order->isDelivery())
                                @if(! $group->order->rider_id)
                                    @if($riders->isEmpty())
                                        <span class="text-xs text-stone-400 italic">{{ __('delivery.no_riders_available') }}</span>
                                    @else
                                        <div x-data="{ riderId: '{{ $riders->first()?->id }}' }" class="flex items-center gap-1.5">
                                            <select x-model="riderId" class="text-xs border border-stone-200 rounded-lg px-2 py-2.5 min-h-[40px]">
                                                @foreach($riders as $rider)
                                                    <option value="{{ $rider->id }}">{{ $rider->name }}</option>
                                                @endforeach
                                            </select>
                                            <button type="button" @click="$wire.assignRider({{ $group->order_id }}, riderId)"
                                                    class="text-xs px-3.5 py-2.5 min-h-[40px] bg-emerald-700 text-white rounded-lg hover:bg-emerald-800 active:scale-95 transition-all font-medium">
                                                {{ __('delivery.assign_rider_button') }}
                                            </button>
                                        </div>
                                    @endif
                                @else
                                    <span class="text-xs px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-medium">
                                        {{ __('delivery.stage_' . $group->order->delivery_status) }}
                                    </span>
                                @endif
                            @endif
                            <a href="{{ route('messages.start', $group->order->buyer_id) }}"
                               class="text-xs px-3.5 py-2.5 min-h-[40px] flex items-center border border-stone-200 text-stone-600 rounded-lg hover:bg-orange-50 hover:text-orange-700 transition-all font-medium">
                                {{ __('buyer.message_link') }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
            <div class="mt-4">{{ $groups->links() }}</div>
        </div>
    @endif
</div>
