<div @if(!in_array($order->status, ['completed','cancelled'])) wire:poll.15s.visible="refresh" @endif
     x-data="{
    cancelling: false,
    confirmCancel: false,
    async doCancel() {
        this.cancelling = true;
        const token = localStorage.getItem('token') || '';
        const res = await fetch('/api/orders/{{ $order->id }}/cancel', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + token,
                'X-XSRF-TOKEN': decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? ''),
            }
        });
        this.cancelling = false;
        this.confirmCancel = false;
        if (res.ok) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: {{ json_encode(__('buyer.order_cancelled_success')) }}, type: 'success' }}));
            setTimeout(() => window.location.reload(), 1200);
        } else {
            const data = await res.json();
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: data.message || {{ json_encode(__('buyer.order_cancel_failed')) }}, type: 'error' }}));
        }
    }
}">
    <x-order-eta-banner :order="$order" :eta="$eta" />

    <div class="bg-white rounded-2xl border border-stone-200 p-6 mb-4">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <div class="min-w-0">
                <h2 class="text-xl font-bold text-stone-800 truncate">{{ $order->order_number }}</h2>
                <p class="text-sm text-stone-400">{{ __('buyer.placed_on', ['date' => $order->created_at->format('F d, Y \a\t h:i A')]) }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-sm font-medium
                    {{ match($order->status) {
                        'completed' => 'bg-green-100 text-green-700',
                        'cancelled' => 'bg-red-100 text-red-600',
                        'ready'     => 'bg-blue-100 text-blue-700',
                        'confirmed' => 'bg-purple-100 text-purple-700',
                        default     => 'bg-yellow-100 text-yellow-700',
                    } }}">
                    {{ __('buyer.status_' . $order->status) }}
                </span>
                @if(in_array($order->status, ['pending', 'confirmed']))
                    <button @click="confirmCancel = true"
                            class="px-3 py-1 rounded-full text-sm font-medium border border-red-200 text-red-600 hover:bg-red-50 transition-colors">
                        {{ __('buyer.cancel_order') }}
                    </button>
                @endif
            </div>
        </div>

        {{-- Cancel confirmation modal --}}
        <div x-show="confirmCancel" x-cloak
             class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full" @click.stop>
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-stone-800 text-center mb-1">{{ __('buyer.cancel_confirm_title') }}</h3>
                <p class="text-sm text-stone-500 text-center mb-6">{{ __('buyer.cancel_confirm_body', ['order' => $order->order_number]) }}</p>
                <div class="flex gap-3">
                    <button @click="confirmCancel = false" class="flex-1 py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                        {{ __('buyer.keep_order') }}
                    </button>
                    <button @click="doCancel()" :disabled="cancelling"
                            class="flex-1 py-2.5 bg-red-600 text-white rounded-xl text-sm font-semibold hover:bg-red-700 disabled:opacity-60">
                        <span x-show="!cancelling">{{ __('buyer.yes_cancel') }}</span>
                        <span x-show="cancelling">{{ __('buyer.cancelling') }}</span>
                    </button>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-stone-400 text-xs uppercase mb-1">{{ __('buyer.payment_label') }}</p>
                <p class="font-medium text-stone-700">{{ strtoupper(str_replace('_', ' ', $order->payment_method)) }}</p>
                <span class="text-xs font-medium {{ $order->payment_status === 'paid' ? 'text-green-600' : 'text-yellow-600' }}">
                    {{ __('buyer.payment_status_' . $order->payment_status) }}
                </span>
            </div>
            @if($order->pickupPoint)
                <div>
                    <p class="text-stone-400 text-xs uppercase mb-1">{{ __('buyer.pickup_point_label') }}</p>
                    <p class="font-medium text-stone-700">{{ $order->pickupPoint->name }}</p>
                    <p class="text-xs text-stone-400">{{ $order->pickupPoint->address }}</p>
                </div>
            @endif
            @if($order->isDelivery())
                <div>
                    <p class="text-stone-400 text-xs uppercase mb-1">{{ __('delivery.delivery_address_label') }}</p>
                    <p class="font-medium text-stone-700">{{ $order->delivery_address }}</p>
                </div>
            @endif
            @if($order->scheduled_pickup_at)
                <div>
                    <p class="text-stone-400 text-xs uppercase mb-1">{{ __('buyer.scheduled_pickup_label') }}</p>
                    <p class="font-medium text-stone-700">{{ $order->scheduled_pickup_at->format('M d, Y') }}</p>
                    <p class="text-xs text-stone-400">{{ $order->scheduled_pickup_at->format('h:i A') }}</p>
                </div>
            @endif
        </div>

        {{-- Pickup code — shown here (not just SMS) so the buyer can pull up
             this page and show the seller their screen directly, instead of
             hunting through text messages. Only while it's still valid. --}}
        @if(! $order->isDelivery() && $order->status === 'ready' && $order->delivery_otp && (! $order->delivery_otp_expires_at || ! $order->delivery_otp_expires_at->isPast()))
            <div class="mt-4 pt-4 border-t border-stone-100">
                <div class="bg-orange-50 border border-orange-200 rounded-xl p-4 text-center">
                    <p class="text-xs font-semibold text-orange-700 uppercase tracking-wide mb-2">{{ __('delivery.pickup_code_label') }}</p>
                    <p class="text-3xl font-black text-orange-700 tracking-[0.35em] font-mono mb-2">{{ $order->delivery_otp }}</p>
                    <p class="text-xs text-orange-600">{{ __('delivery.pickup_code_hint') }}</p>
                </div>
            </div>
        @endif

        {{-- Delivery tracker (panel feedback items 10-11) — only for orders that chose delivery, never for pickup --}}
        @if($order->isDelivery() && $order->delivery_status === 'failed')
            <div class="mt-4 pt-4 border-t border-stone-100">
                <p class="text-stone-400 text-xs uppercase mb-2">{{ __('delivery.tracking_title') }}</p>
                <div class="bg-red-50 border border-red-200 rounded-xl p-3">
                    <p class="text-xs font-semibold text-red-700 mb-1">{{ __('delivery.stage_failed') }}</p>
                    <p class="text-xs text-red-600">{{ __('delivery.delivery_failed_message', ['reason' => $order->delivery_failed_reason]) }}</p>
                </div>
            </div>
        @elseif($order->isDelivery() && $order->delivery_status)
            <div class="mt-4 pt-4 border-t border-stone-100">
                <p class="text-stone-400 text-xs uppercase mb-3">{{ __('delivery.tracking_title') }}</p>
                @php
                    $deliveryStages = \App\Models\Order::DELIVERY_STAGES;
                    $deliveryStageIdx = array_search($order->delivery_status, $deliveryStages, true);
                    $deliveryFillPct = count($deliveryStages) > 1 ? ($deliveryStageIdx / (count($deliveryStages) - 1)) * 100 : 100;
                @endphp
                <div class="relative mb-3 py-1">
                    {{-- Track + smoothly-extending fill --}}
                    <div class="h-1.5 bg-stone-200 rounded-full overflow-hidden">
                        <div class="h-full bg-orange-500 rounded-full transition-all duration-700 ease-out" style="width: {{ $deliveryFillPct }}%"></div>
                    </div>
                    {{-- Stage dots, current one pulsing --}}
                    <div class="absolute inset-0 flex items-center justify-between">
                        @foreach($deliveryStages as $i => $stage)
                            @php $stageReached = $i <= $deliveryStageIdx; @endphp
                            <div class="relative w-3 h-3" wire:key="delivery-stage-{{ $stage }}">
                                @if($i === $deliveryStageIdx)
                                    <span class="absolute inset-0 rounded-full bg-orange-400 animate-ping opacity-75"></span>
                                @endif
                                <span class="relative block w-3 h-3 rounded-full border-2 border-white transition-colors duration-500 {{ $stageReached ? 'bg-orange-600' : 'bg-stone-300' }}"></span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="flex items-center justify-between text-xs text-stone-500">
                    <span class="font-semibold text-stone-700">{{ __('delivery.stage_' . $order->delivery_status) }}</span>
                    @if($order->rider)
                        <span>{{ __('delivery.tracking_rider') }}: {{ $order->rider->name }}</span>
                    @endif
                </div>
                @if($order->delivery_status === 'delivered')
                    <div class="flex items-center gap-3 mt-2">
                        @if($order->cod_collected)
                            <span class="text-xs text-emerald-600 font-medium">✓ {{ __('delivery.cod_collected_badge') }}</span>
                        @endif
                        @if($order->delivery_proof_path)
                            <a href="{{ storage_url($order->delivery_proof_path) }}" target="_blank" class="text-xs text-orange-600 hover:underline">{{ __('delivery.proof_photo_view') }}</a>
                        @endif
                    </div>
                @endif
            </div>
        @elseif($order->isDelivery())
            <div class="mt-4 pt-4 border-t border-stone-100">
                <p class="text-xs text-stone-400 italic">{{ __('delivery.awaiting_rider') }}</p>
            </div>
        @endif

        @if($order->payment_method === 'gcash' && $order->payment_status !== 'paid' && $order->status !== 'cancelled')
            <div class="mt-4 pt-4 border-t border-stone-100">
                <div class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                    <div class="flex items-center gap-2 mb-3">
                        <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                        <p class="text-sm font-semibold text-blue-800">{{ __('buyer.online_payment_required') }}</p>
                        <span class="ml-auto text-[10px] font-bold bg-blue-600 text-white px-2 py-0.5 rounded-full">PayMongo</span>
                    </div>
                    <p class="text-xs text-blue-700 mb-3">{{ __('buyer.complete_payment_hint') }}</p>
                    <a href="{{ route('buyer.pay', $order) }}"
                       class="flex w-full justify-center items-center gap-2 px-5 py-3 bg-blue-600 text-white font-bold text-sm rounded-xl hover:bg-blue-700 active:scale-95 transition-all shadow-sm shadow-blue-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        {{ __('buyer.pay_now_button', ['amount' => number_format($order->total, 2)]) }}
                    </a>
                    <p class="text-[11px] text-blue-500 mt-2 text-center flex items-center justify-center gap-1">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                        {{ __('buyer.secured_by_paymongo') }}
                    </p>
                </div>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden mb-4">
        <div class="px-5 py-4 border-b border-stone-100">
            <h3 class="font-semibold text-stone-800">{{ __('buyer.items_heading') }}</h3>
        </div>
        <div class="divide-y divide-stone-100">
            @foreach($order->items as $item)
                <div class="px-5 py-4 flex gap-4">
                    @if($item->product->thumbnail)
                        <img src="{{ storage_url($item->product->thumbnail) }}" class="w-14 h-14 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                    @else
                        <div class="w-14 h-14 rounded-lg bg-orange-50 flex items-center justify-center text-xl shrink-0">🛒</div>
                    @endif
                    <div class="flex-1">
                        <p class="font-medium text-stone-800">{{ $item->product->name_en }}</p>
                        @if($item->variant_label)
                            <span class="inline-block text-xs bg-orange-100 text-orange-700 px-2 py-0.5 rounded-full font-medium">{{ $item->variant_label }}</span>
                        @endif
                        <p class="text-xs text-stone-400 flex items-center flex-wrap gap-x-1">
                            {{ __('buyer.by_seller') }}
                            <a href="{{ route('messages.start', $item->seller->user_id) }}"
                               class="text-stone-600 hover:text-orange-600 font-medium hover:underline">
                                {{ $item->seller->user->name }}
                            </a>
                            <a href="{{ route('messages.start', $item->seller->user_id) }}"
                               class="inline-flex items-center gap-1 text-orange-600 hover:text-orange-700 hover:underline font-medium">
                                · {{ __('buyer.message_with_emoji') }}
                            </a>
                        </p>
                        <p class="text-xs text-stone-500 mt-1">{{ $item->qty }} × ₱{{ number_format($item->unit_price, 2) }}</p>
                        @if($unreviewedProductIds->contains($item->product_id))
                            <a href="{{ route('products.show', $item->product_id) }}#reviews"
                               class="inline-flex items-center gap-1 mt-2 text-xs font-semibold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 px-3 py-1 rounded-full transition-colors">
                                ⭐ {{ __('buyer.rate_now') }}
                            </a>
                        @endif
                    </div>
                    <p class="font-semibold text-stone-800">₱{{ number_format($item->subtotal, 2) }}</p>
                </div>
            @endforeach
        </div>
        <div class="px-5 py-4 border-t border-stone-100 space-y-1.5">
            @if($order->delivery_fee > 0)
                <div class="flex justify-between text-sm text-stone-500">
                    <span>{{ __('buyer.subtotal') }}</span>
                    <span>₱{{ number_format($order->subtotal, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm text-stone-500">
                    <span>{{ __('buyer.delivery_fee_estimated') }}</span>
                    <span>₱{{ number_format($order->delivery_fee, 2) }}</span>
                </div>
            @endif
            <div class="flex justify-between font-bold text-stone-800">
                <span>{{ __('buyer.total') }}</span>
                <span class="text-orange-600">₱{{ number_format($order->total, 2) }}</span>
            </div>
        </div>
    </div>

    @if($order->notes)
        <div class="bg-stone-50 rounded-xl p-4 text-sm text-stone-600">
            <span class="font-medium">{{ __('buyer.notes_label') }}</span> {{ $order->notes }}
        </div>
    @endif

    {{-- Order status timeline --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5 mt-4">
        <h3 class="font-semibold text-stone-800 mb-4 text-sm">{{ __('buyer.order_progress_heading') }}</h3>
        <div class="overflow-x-auto">
        <div class="flex items-center gap-0 min-w-[280px]">
            @php
                $steps = ['pending' => __('buyer.progress_placed'), 'confirmed' => __('buyer.progress_confirmed'), 'ready' => __('buyer.progress_ready'), 'completed' => __('buyer.progress_completed')];
                $statusOrder = array_keys($steps);
                $currentIndex = array_search($order->status, $statusOrder);
                $isCancelled = $order->status === 'cancelled';
            @endphp
            @if($isCancelled)
                <div class="flex items-center gap-2 text-red-500 text-sm">
                    <div class="w-8 h-8 rounded-full bg-red-100 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </div>
                    <span class="font-medium">{{ __('buyer.order_cancelled_label') }}</span>
                </div>
            @else
                @foreach($steps as $key => $label)
                    @php $idx = array_search($key, $statusOrder); @endphp
                    <div class="flex items-center {{ $loop->last ? '' : 'flex-1' }}" wire:key="step-{{ $key }}">
                        <div class="flex flex-col items-center gap-1">
                            <div class="relative w-8 h-8">
                                @if($idx === $currentIndex)
                                    <span class="absolute inset-0 rounded-full bg-orange-400 animate-ping opacity-75"></span>
                                @endif
                                <div class="relative w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-colors duration-500
                                    {{ $idx <= $currentIndex ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-400' }}">
                                    @if($idx < $currentIndex)
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @else
                                        {{ $idx + 1 }}
                                    @endif
                                </div>
                            </div>
                            <span class="text-[10px] whitespace-nowrap transition-colors duration-500 {{ $idx === $currentIndex ? 'text-orange-600 font-semibold' : 'text-stone-500' }}">{{ $label }}</span>
                        </div>
                        @if(!$loop->last)
                            <div class="flex-1 h-0.5 mx-1 mb-4 bg-stone-200 rounded-full overflow-hidden">
                                <div class="h-full bg-orange-600 rounded-full transition-all duration-700 ease-out" style="width: {{ $idx < $currentIndex ? '100%' : '0%' }}"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>
        </div>
    </div>

    {{-- Dispute / report an issue --}}
    @if($order->dispute)
        @php
            $disputeStyle = match($order->dispute->status) {
                'resolved'  => ['bg-green-50 border-green-200', 'text-green-700 bg-green-100', __('disputes.status_resolved')],
                'dismissed' => ['bg-stone-50 border-stone-200', 'text-stone-500 bg-stone-100', __('disputes.status_dismissed')],
                default     => ['bg-amber-50 border-amber-200', 'text-amber-700 bg-amber-100', __('disputes.status_open')],
            };
        @endphp
        <div class="rounded-2xl border p-5 mt-4 {{ $disputeStyle[0] }}">
            <div class="flex items-center justify-between gap-3 mb-2">
                <h3 class="font-semibold text-stone-800 text-sm flex items-center gap-2">
                    <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5"/></svg>
                    {{ __('disputes.report_issue') }}
                </h3>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $disputeStyle[1] }}">{{ $disputeStyle[2] }}</span>
            </div>
            <p class="text-sm text-stone-600">{{ $order->dispute->reason }}</p>
            <p class="text-xs text-stone-400 mt-1">{{ __('disputes.filed_on', ['date' => $order->dispute->created_at->format('M d, Y')]) }}</p>

            @if($order->dispute->status !== 'open' && $order->dispute->resolution_note)
                <div class="mt-3 pt-3 border-t border-stone-200/60">
                    <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide mb-1">{{ __('disputes.resolution_note_label') }}</p>
                    <p class="text-sm text-stone-700">{{ $order->dispute->resolution_note }}</p>
                </div>
            @endif
        </div>
    @elseif($this->canFileDispute())
        <div class="rounded-2xl border border-stone-200 bg-white p-5 mt-4 flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h3 class="font-semibold text-stone-800 text-sm">{{ __('disputes.had_a_problem') }}</h3>
                <p class="text-xs text-stone-400 mt-0.5">{{ __('disputes.had_a_problem_desc') }}</p>
            </div>
            <button wire:click="openDisputeForm"
                    class="shrink-0 px-4 py-2 rounded-xl text-sm font-medium border border-red-200 text-red-600 hover:bg-red-50 transition-colors">
                {{ __('disputes.report_issue') }}
            </button>
        </div>

        @if($showDisputeForm)
            <div x-data class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-md w-full" @click.stop>
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5"/></svg>
                    </div>
                    <h3 class="text-lg font-bold text-stone-800 text-center mb-1">{{ __('disputes.form_title') }}</h3>
                    <p class="text-sm text-stone-500 text-center mb-4">{{ __('disputes.form_desc', ['order' => $order->order_number]) }}</p>

                    <textarea wire:model="disputeReason" rows="4"
                              placeholder="{{ __('disputes.reason_placeholder') }}"
                              class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 resize-none"></textarea>
                    @error('disputeReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                    <div class="flex gap-3 mt-4">
                        <button wire:click="cancelDisputeForm" class="flex-1 py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                            {{ __('disputes.cancel') }}
                        </button>
                        <button wire:click="fileDispute" wire:loading.attr="disabled" wire:target="fileDispute"
                                class="flex-1 py-2.5 bg-red-600 text-white rounded-xl text-sm font-semibold hover:bg-red-700 disabled:opacity-60">
                            <span wire:loading.remove wire:target="fileDispute">{{ __('disputes.submit') }}</span>
                            <span wire:loading wire:target="fileDispute">{{ __('disputes.submitting') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
