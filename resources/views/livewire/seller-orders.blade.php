<div @if($waitingForRider) wire:poll.15s.visible @endif>

    {{-- OTP Confirm Modal --}}
    @if($confirmingOrderId)
        @php $confirmOrder = \App\Models\Order::find($confirmingOrderId); @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div class="w-10 h-10 bg-success-100 rounded-xl flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                           type="text" maxlength="6" inputmode="numeric" pattern="[0-9]*" autocomplete="off"
                           placeholder="000000"
                           class="w-full border {{ $errors->has('otpInput') ? 'border-danger-400 bg-danger-50' : 'border-stone-300' }} rounded-xl px-4 py-3 text-2xl font-mono text-center tracking-[0.5em] focus:outline-none focus:ring-2 focus:ring-success-500 focus:border-transparent transition-all">
                    @error('otpInput')
                        <p class="mt-1.5 text-xs text-danger-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex gap-3">
                    <button wire:click="closeOtpConfirm()"
                            class="flex-1 min-h-[44px] border border-stone-200 text-stone-600 font-semibold py-2.5 rounded-xl hover:bg-stone-50 transition-colors text-sm">
                        {{ __('disputes.cancel') }}
                    </button>
                    <button wire:click="confirmDelivery()" wire:loading.attr="disabled" wire:target="confirmDelivery"
                            class="flex-1 min-h-[44px] bg-success-600 text-white font-semibold py-2.5 rounded-xl hover:bg-success-700 active:scale-95 transition-all text-sm disabled:opacity-60">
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
                    class="whitespace-nowrap inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 rounded-full text-sm font-medium border transition-all active:scale-95
                           {{ $filter === $val
                               ? 'bg-brand-600 text-white border-brand-600 shadow-sm'
                               : 'border-stone-200 text-stone-600 hover:border-brand-300 hover:text-brand-700 bg-white' }}">
                @if($val === 'pending')
                    <span class="w-1.5 h-1.5 rounded-full {{ $filter === $val ? 'bg-warning-300' : 'bg-warning-400' }}"></span>
                @elseif($val === 'confirmed')
                    <span class="w-1.5 h-1.5 rounded-full {{ $filter === $val ? 'bg-info-300' : 'bg-info-500' }}"></span>
                @elseif($val === 'ready')
                    <span class="w-1.5 h-1.5 rounded-full {{ $filter === $val ? 'bg-success-300' : 'bg-success-500' }}"></span>
                @endif
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div wire:loading.block wire:target="filter,gotoPage,nextPage,previousPage">
        <x-ui.skeleton variant="list-item" count="3" />
    </div>

    <div wire:loading.remove wire:target="filter,gotoPage,nextPage,previousPage">
    @if($groups->isEmpty())
        <x-ui.empty-state icon="📋" :title="__('seller.no_orders_here')" :body="__('seller.orders_will_appear')" />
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
                                        {{ $item->product?->localized_name ?? '—' }}
                                        @if($item->variant_label)
                                            <span class="inline-block text-xs bg-brand-100 text-brand-700 px-2 py-0.5 rounded-full font-medium">{{ $item->variant_label }}</span>
                                        @endif
                                        <span class="text-xs text-stone-400">x{{ $item->qty }}</span>
                                    </p>
                                @endforeach
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-stone-700 font-medium">{{ $group->order->buyer?->name ?? '—' }}</p>
                                @if($group->order->scheduled_pickup_at)
                                    <span class="inline-flex items-center gap-1 text-xs text-brand-600 font-medium mt-0.5">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        {{ $group->order->scheduled_pickup_at->format('M d, g:i A') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <span class="font-bold text-brand-600"><x-ui.price :amount="$group->subtotal" /></span>
                                @if($group->order->delivery_fee > 0)
                                    <p class="text-[11px] text-stone-400 mt-0.5">{{ __('seller.buyer_delivery_fee_note', ['amount' => number_format($group->order->delivery_fee, 2)]) }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                <x-ui.badge :status="$group->seller_status" class="shrink-0" />
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @if($group->seller_status === 'pending')
                                        <button wire:click="confirmOrder({{ $group->order_id }})"
                                                wire:loading.attr="disabled"
                                                class="min-h-[44px] inline-flex items-center text-xs px-3 py-1.5 bg-info-600 text-white rounded-xl hover:bg-info-700 active:scale-95 transition-all font-medium">
                                            <span wire:loading.remove wire:target="confirmOrder({{ $group->order_id }})">{{ __('seller.confirm_button') }}</span>
                                            <span wire:loading wire:target="confirmOrder({{ $group->order_id }})">…</span>
                                        </button>
                                    @endif
                                    {{-- Confirm first; Mark Ready only once confirmed. --}}
                                    @if($group->seller_status === 'confirmed')
                                        <button wire:click="markOrderReady({{ $group->order_id }})"
                                                wire:loading.attr="disabled"
                                                class="min-h-[44px] inline-flex items-center text-xs px-3 py-1.5 bg-success-600 text-white rounded-xl hover:bg-success-700 active:scale-95 transition-all font-medium">
                                            <span wire:loading.remove wire:target="markOrderReady({{ $group->order_id }})">{{ __('seller.mark_ready') }}</span>
                                            <span wire:loading wire:target="markOrderReady({{ $group->order_id }})">…</span>
                                        </button>
                                    @endif
                                    @if($group->seller_status === 'ready' && $group->order->status === 'ready' && ! $group->order->isDelivery())
                                        <button wire:click="openOtpConfirm({{ $group->order_id }})"
                                                class="min-h-[44px] inline-flex items-center text-xs px-3 py-1.5 bg-success-700 text-white rounded-xl hover:bg-success-800 active:scale-95 transition-all font-medium flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            {{ __('seller.confirm_delivery_button') }}
                                        </button>
                                    @endif
                                    @if($group->seller_status === 'ready' && $group->order->status === 'ready' && $group->order->isDelivery())
                                        @if(! $group->order->rider_id)
                                            {{-- The system picks the rider (RiderAssignmentService::assignWaitingOrders()) --}}
                                            <x-ui.badge tone="warning">{{ $riderOnline ? __('delivery.finding_rider') : __('delivery.no_rider_online') }}</x-ui.badge>
                                        @else
                                            <x-ui.badge kind="delivery" :status="$group->order->delivery_status" />
                                        @endif
                                    @endif
                                    <a href="{{ route('messages.start', $group->order->buyer_id) }}"
                                       class="min-h-[44px] inline-flex items-center text-xs px-3 py-1.5 border border-stone-200 text-stone-600 rounded-xl hover:bg-brand-50 hover:text-brand-700 hover:border-brand-200 transition-all font-medium flex items-center gap-1">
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
                        'ready'     => 'bg-success-400',
                        'confirmed' => 'bg-info-400',
                        default     => 'bg-warning-400',
                    } }}"></div>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <div>
                                <p class="font-mono text-xs text-stone-500">{{ $group->order->order_number }}</p>
                                @foreach($group->items as $item)
                                    <p class="font-semibold text-stone-800 mt-1 leading-snug">
                                        {{ $item->product?->localized_name ?? '—' }}
                                        @if($item->variant_label)
                                            <span class="inline-block text-xs bg-brand-100 text-brand-700 px-2 py-0.5 rounded-full font-medium">{{ $item->variant_label }}</span>
                                        @endif
                                        <span class="text-xs text-stone-400">x{{ $item->qty }}</span>
                                    </p>
                                @endforeach
                            </div>
                            <x-ui.badge :status="$group->seller_status" class="shrink-0" />
                        </div>
                        <div class="flex items-center justify-between text-sm mb-3">
                            <span class="text-stone-500">{{ $group->order->buyer?->name ?? '—' }}</span>
                            <span class="text-right">
                                <span class="font-bold text-brand-600"><x-ui.price :amount="$group->subtotal" /></span>
                                @if($group->order->delivery_fee > 0)
                                    <span class="block text-[11px] text-stone-400">{{ __('seller.buyer_delivery_fee_note', ['amount' => number_format($group->order->delivery_fee, 2)]) }}</span>
                                @endif
                            </span>
                        </div>
                        @if($group->order->scheduled_pickup_at)
                            <div class="flex items-center gap-1 text-xs text-brand-600 font-medium mb-3">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ __('seller.pickup_prefix', ['date' => $group->order->scheduled_pickup_at->format('M d, g:i A')]) }}
                            </div>
                        @endif
                        <div class="flex gap-2 flex-wrap pt-3 border-t border-stone-100">
                            @if($group->seller_status === 'pending')
                                <button wire:click="confirmOrder({{ $group->order_id }})" wire:loading.attr="disabled"
                                        class="text-xs px-3.5 py-2.5 min-h-[44px] bg-info-600 text-white rounded-xl hover:bg-info-700 active:scale-95 transition-all font-medium">
                                    <span wire:loading.remove wire:target="confirmOrder({{ $group->order_id }})">{{ __('seller.confirm_button') }}</span>
                                    <span wire:loading wire:target="confirmOrder({{ $group->order_id }})">…</span>
                                </button>
                            @endif
                            {{-- Confirm first; Mark Ready only once confirmed. --}}
                            @if($group->seller_status === 'confirmed')
                                <button wire:click="markOrderReady({{ $group->order_id }})" wire:loading.attr="disabled"
                                        class="text-xs px-3.5 py-2.5 min-h-[44px] bg-success-600 text-white rounded-xl hover:bg-success-700 active:scale-95 transition-all font-medium">
                                    <span wire:loading.remove wire:target="markOrderReady({{ $group->order_id }})">{{ __('seller.mark_ready') }}</span>
                                    <span wire:loading wire:target="markOrderReady({{ $group->order_id }})">…</span>
                                </button>
                            @endif
                            @if($group->seller_status === 'ready' && $group->order->status === 'ready' && ! $group->order->isDelivery())
                                <button wire:click="openOtpConfirm({{ $group->order_id }})"
                                        class="text-xs px-3.5 py-2.5 min-h-[44px] bg-success-700 text-white rounded-xl hover:bg-success-800 active:scale-95 transition-all font-medium">
                                    {{ __('seller.confirm_delivery_button') }}
                                </button>
                            @endif
                            @if($group->seller_status === 'ready' && $group->order->status === 'ready' && $group->order->isDelivery())
                                @if(! $group->order->rider_id)
                                    {{-- The system picks the rider (RiderAssignmentService::assignWaitingOrders()) --}}
                                    <x-ui.badge tone="warning">{{ $riderOnline ? __('delivery.finding_rider') : __('delivery.no_rider_online') }}</x-ui.badge>
                                @else
                                    <x-ui.badge kind="delivery" :status="$group->order->delivery_status" />
                                @endif
                            @endif
                            <a href="{{ route('messages.start', $group->order->buyer_id) }}"
                               class="text-xs px-3.5 py-2.5 min-h-[44px] flex items-center border border-stone-200 text-stone-600 rounded-xl hover:bg-brand-50 hover:text-brand-700 transition-all font-medium">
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
</div>
