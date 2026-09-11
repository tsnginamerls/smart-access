<div>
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

    @if($orders->isEmpty())
        <div class="bg-white rounded-2xl border border-stone-200 p-10 text-center text-stone-400 text-sm">
            {{ __('delivery.no_orders') }}
        </div>
    @else
        <div class="space-y-3">
            @foreach($orders as $order)
                <div class="bg-white rounded-2xl border border-stone-200 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                        <div>
                            <p class="font-semibold text-stone-800">#{{ $order->order_number }}</p>
                            <p class="text-xs text-stone-400 mt-0.5">{{ $order->buyer->name }} · {{ $order->buyer->phone }}</p>
                            <p class="text-xs text-stone-500 mt-1">{{ $order->delivery_address }}</p>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 border border-blue-200 shrink-0">
                            {{ __('delivery.stage_' . $order->delivery_status) }}
                        </span>
                    </div>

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
                        <button wire:click="advance({{ $order->id }})"
                                class="w-full bg-orange-600 text-white text-sm font-semibold py-2.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all">
                            {{ __('delivery.advance_to', ['stage' => __('delivery.stage_' . $order->nextDeliveryStage())]) }}
                        </button>
                    @else
                        <p class="text-center text-sm text-green-600 font-semibold py-2">{{ __('delivery.delivery_complete') }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $orders->links() }}</div>
    @endif
</div>
