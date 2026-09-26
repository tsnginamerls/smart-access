<div x-data>
    {{-- Availability toggle --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <span class="text-sm font-semibold text-stone-700">{{ __('delivery.availability_label') }}</span>
        <div class="flex items-center gap-1.5">
            @foreach(\App\Models\User::RIDER_STATUSES as $status)
                <button wire:click="setAvailability('{{ $status }}')"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold border-2 transition-all
                               {{ auth()->user()->rider_status === $status
                                   ? match($status) { 'available' => 'border-emerald-500 bg-emerald-50 text-emerald-800', 'busy' => 'border-amber-500 bg-amber-50 text-amber-800', default => 'border-stone-400 bg-stone-100 text-stone-700' }
                                   : 'border-stone-200 text-stone-500 hover:border-stone-300 bg-white' }}">
                    {{ __('delivery.status_' . $status) }}
                </button>
            @endforeach
        </div>
    </div>

    <a href="{{ route('rider.location') }}" class="flex items-center justify-between bg-white rounded-2xl border border-stone-200 p-4 mb-5 hover:border-orange-300 hover:shadow-sm transition-all group">
        <span class="flex items-center gap-2.5 text-sm font-semibold text-stone-700 group-hover:text-orange-700">
            <svg class="w-4 h-4 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            {{ __('rider_location.view_location_link') }}
        </span>
        <svg class="w-4 h-4 text-stone-300 group-hover:text-orange-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    </a>

    {{-- Lifetime delivery stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-emerald-600">{{ $deliveredCount }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_delivered') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-red-500">{{ $failedCount }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_failed') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-stone-800">{{ $successRate !== null ? $successRate . '%' : '—' }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_success_rate') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-stone-800">{{ $avgDeliveryTime ?? '—' }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_avg_time') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-orange-600">₱{{ number_format($estimatedEarnings, 0) }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_estimated_earnings') }}</p>
        </div>
    </div>
    <p class="text-[11px] text-stone-400 -mt-3 mb-5">{{ __('delivery.earnings_disclaimer') }}</p>

    {{-- Filter tabs --}}
    <div class="flex items-center gap-2 mb-5">
        <button wire:click="$set('filter', 'active')"
                class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ $filter === 'active' ? 'bg-orange-600 text-white' : 'bg-white text-stone-600 border border-stone-200' }}">
            {{ __('delivery.filter_active') }}
        </button>
        <button wire:click="$set('filter', 'delivered')"
                class="px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ $filter === 'delivered' ? 'bg-orange-600 text-white' : 'bg-white text-stone-600 border border-stone-200' }}">
            {{ __('delivery.filter_delivered') }}
        </button>
    </div>

    {{-- Search + date range --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <div class="relative flex-1 min-w-0 max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text"
                   placeholder="{{ __('delivery.search_placeholder') }}"
                   class="w-full border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-orange-400 shadow-sm">
        </div>
        <input wire:model.live="dateFrom" type="date"
               class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 shadow-sm">
        <span class="text-xs text-stone-400">{{ __('delivery.date_to_label') }}</span>
        <input wire:model.live="dateTo" type="date"
               class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 shadow-sm">
        @if($search || $dateFrom || $dateTo)
            <button wire:click="clearFilters" class="text-xs text-stone-400 hover:text-orange-600 transition-colors px-2 py-1 rounded-lg hover:bg-orange-50">
                {{ __('delivery.clear_filters') }}
            </button>
        @endif
    </div>

    @if($orders->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 p-10 text-center text-stone-400 text-sm">
            {{ __('delivery.no_orders') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($orders as $order)
                <div class="bg-white rounded-2xl border {{ $order->delivery_status === 'failed' ? 'border-red-200' : 'border-stone-200' }} p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                        <div>
                            <p class="font-semibold text-stone-800">#{{ $order->order_number }}</p>
                            <p class="text-xs text-stone-400 mt-0.5">{{ $order->buyer->name }} · {{ $order->buyer->phone }}</p>
                            <p class="text-xs text-stone-500 mt-1">{{ $order->delivery_address }}</p>
                            @if($order->payment_method === 'cod')
                                <p class="text-xs font-semibold text-orange-600 mt-1">COD · ₱{{ number_format($order->total, 2) }}</p>
                            @endif
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full shrink-0
                            {{ $order->delivery_status === 'failed' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                            {{ __('delivery.stage_' . $order->delivery_status) }}
                        </span>
                    </div>

                    {{-- Itemized products — the actual delivery history a rider can point
                         back to, not just an order number. --}}
                    <div class="bg-stone-50 rounded-xl p-3 mb-3 space-y-1.5">
                        @foreach($order->items as $item)
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="text-stone-600 truncate">
                                    {{ $item->product?->name_bisaya ?: $item->product?->name_en ?? __('delivery.item_unavailable') }}
                                    @if($item->variant_label)
                                        <span class="text-stone-400">· {{ $item->variant_label }}</span>
                                    @endif
                                </span>
                                <span class="text-stone-500 font-medium shrink-0">×{{ $item->qty }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if($order->delivery_status === 'delivered' && $order->completed_at)
                        <p class="text-xs text-stone-400 mb-3">{{ __('delivery.delivered_on', ['date' => $order->completed_at->format('M d, Y g:i A')]) }}</p>
                    @endif

                    @if($order->delivery_status === 'failed')
                        <div class="bg-red-50 border border-red-200 rounded-xl p-3 mb-3">
                            <p class="text-xs text-red-700">{{ __('delivery.delivery_failed_message', ['reason' => $order->delivery_failed_reason]) }}</p>
                        </div>
                        <button wire:click="retryDelivery({{ $order->id }})"
                                wire:loading.attr="disabled" wire:target="retryDelivery({{ $order->id }})"
                                class="w-full bg-stone-800 text-white text-sm font-semibold py-2.5 rounded-xl hover:bg-stone-900 active:scale-[0.98] transition-all disabled:opacity-60">
                            {{ __('delivery.retry_button') }}
                        </button>
                    @else
                        {{-- Stage stepper --}}
                        <div class="flex items-center gap-1 mb-4">
                            @foreach(\App\Models\Order::DELIVERY_STAGES as $stage)
                                @php
                                    $reached = array_search($order->delivery_status, \App\Models\Order::DELIVERY_STAGES, true)
                                        >= array_search($stage, \App\Models\Order::DELIVERY_STAGES, true);
                                @endphp
                                <div class="flex-1 h-1.5 rounded-full {{ $reached ? 'bg-orange-500' : 'bg-stone-200' }}"></div>
                            @endforeach
                        </div>

                        @if($order->delivery_status !== 'delivered')
                            <div class="flex gap-2">
                                <button wire:click="advance({{ $order->id }})"
                                        wire:loading.attr="disabled" wire:target="advance({{ $order->id }})"
                                        class="flex-1 bg-orange-600 text-white text-sm font-semibold py-2.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all disabled:opacity-60">
                                    {{ __('delivery.advance_to', ['stage' => __('delivery.stage_' . $order->nextDeliveryStage())]) }}
                                </button>
                                <button wire:click="openFailModal({{ $order->id }})"
                                        wire:loading.attr="disabled" wire:target="openFailModal({{ $order->id }})"
                                        class="px-4 border border-red-200 text-red-600 text-sm font-semibold rounded-xl hover:bg-red-50 transition-all disabled:opacity-60">
                                    {{ __('delivery.mark_failed_button') }}
                                </button>
                            </div>
                        @else
                            <p class="text-center text-sm text-green-600 font-semibold py-2">{{ __('delivery.delivery_complete') }}</p>
                            @if($order->cod_collected)
                                <p class="text-center text-xs text-emerald-600 mt-1">✓ {{ __('delivery.cod_collected_badge') }}</p>
                            @endif
                            @if($order->delivery_proof_path)
                                <a href="{{ storage_url($order->delivery_proof_path) }}" target="_blank" class="block text-center text-xs text-orange-600 hover:underline mt-1">{{ __('delivery.proof_photo_view') }}</a>
                            @endif
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $orders->links() }}</div>
    @endif

    {{-- Deliver-with-proof modal --}}
    @if($deliveringOrderId)
        @php $deliveringOrder = \App\Models\Order::find($deliveringOrderId); @endphp
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full" @click.stop>
                <h3 class="text-lg font-bold text-stone-800 mb-1">{{ __('delivery.deliver_modal_title') }}</h3>
                <p class="text-sm text-stone-500 mb-4">#{{ $deliveringOrder?->order_number }}</p>

                @if($deliveringOrder?->payment_method === 'cod')
                    <div class="bg-orange-50 border border-orange-200 rounded-xl p-3 mb-4">
                        <p class="text-xs text-orange-700 mb-2">{{ __('delivery.cod_required_note') }}</p>
                        <label class="flex items-center gap-2 text-sm font-medium text-orange-800 cursor-pointer">
                            <input type="checkbox" wire:model="codCollectedInput" class="accent-orange-600 w-4 h-4">
                            {{ __('delivery.cod_collected_label') }}
                        </label>
                        @error('codCollectedInput') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                <label class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('delivery.proof_photo_label') }}</label>
                <input type="file" wire:model="proofPhoto" accept="image/*" class="w-full text-sm border border-stone-300 rounded-xl px-3 py-2 mb-1">
                @error('proofPhoto') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror
                <div wire:loading wire:target="proofPhoto" class="text-xs text-stone-400 mb-2">{{ __('delivery.uploading') }}</div>

                <div class="flex gap-3 mt-4">
                    <button wire:click="closeDeliverModal" class="flex-1 py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                        {{ __('delivery.cancel') }}
                    </button>
                    <button wire:click="deliverWithProof" wire:loading.attr="disabled" wire:target="deliverWithProof"
                            class="flex-1 py-2.5 bg-emerald-600 text-white rounded-xl text-sm font-semibold hover:bg-emerald-700 disabled:opacity-60">
                        {{ __('delivery.confirm_delivered_button') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Mark-failed modal --}}
    @if($failingOrderId)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full" @click.stop>
                <h3 class="text-lg font-bold text-stone-800 mb-3">{{ __('delivery.fail_reason_label') }}</h3>
                <textarea wire:model="failReason" rows="3" placeholder="{{ __('delivery.fail_reason_placeholder') }}"
                          class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-red-400 resize-none"></textarea>
                @error('failReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                <div class="flex gap-3 mt-4">
                    <button wire:click="closeFailModal" class="flex-1 py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                        {{ __('delivery.cancel') }}
                    </button>
                    <button wire:click="markFailed" wire:loading.attr="disabled" wire:target="markFailed"
                            class="flex-1 py-2.5 bg-red-600 text-white rounded-xl text-sm font-semibold hover:bg-red-700 disabled:opacity-60">
                        {{ __('delivery.confirm_fail_button') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
