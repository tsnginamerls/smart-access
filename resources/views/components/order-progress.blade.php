@props(['order'])

@php
    // Shopee/Lazada-style tracker for one order. Steps depend on how it's
    // fulfilled; dates come from the timestamps the order already records.
    $delivery = $order->isDelivery();
    $steps = [
        ['label' => __('buyer.progress_placed'), 'at' => $order->created_at],
        ['label' => __('buyer.progress_confirmed'), 'at' => $order->seller_confirmed_at],
        ['label' => $delivery ? __('buyer.progress_on_the_way') : __('buyer.progress_ready_pickup'),
         'at' => $delivery ? ($order->picked_up_at ?? $order->assigned_at) : null],
        ['label' => $delivery ? __('buyer.progress_delivered') : __('buyer.progress_picked_up'),
         'at' => $delivery ? ($order->delivered_at ?? $order->completed_at) : $order->completed_at],
    ];
    $current = match ($order->status) {
        'completed' => 3,
        'ready'     => 2,
        'confirmed' => 1,
        default     => 0,
    };
@endphp

@if($order->status === 'cancelled')
    <div class="bg-danger-50 border border-danger-200 text-danger-700 rounded-2xl px-4 py-3 mb-4 text-sm font-medium">
        {{ __('buyer.progress_cancelled') }}
    </div>
@else
    <div class="bg-white rounded-2xl border border-stone-200 px-4 py-4 mb-4" role="list" aria-label="{{ __('buyer.progress_title') }}">
        <div class="grid grid-cols-4">
            @foreach($steps as $i => $step)
                @php $done = $i < $current || ($i === $current && $order->status === 'completed'); $now = $i === $current && ! $done; @endphp
                <div class="relative flex flex-col items-center text-center" role="listitem" @if($now) aria-current="step" @endif>
                    @if($i > 0)
                        <div style="top:0.875rem;right:50%" class="absolute w-full h-0.5 {{ $i <= $current ? 'bg-brand-500' : 'bg-stone-200' }}" aria-hidden="true"></div>
                    @endif
                    <div class="relative z-10 w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold
                        {{ $done ? 'bg-brand-500 text-white' : ($now ? 'bg-white text-brand-600 ring-2 ring-brand-500' : 'bg-stone-100 text-stone-400') }}">
                        @if($done)
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </div>
                    <p class="mt-1.5 text-[11px] leading-tight px-0.5 {{ $done || $now ? 'text-stone-800 font-semibold' : 'text-stone-400' }}">{{ $step['label'] }}</p>
                    @if($step['at'] && ($done || $now))
                        <p class="text-[11px] text-stone-400 mt-0.5">{{ $step['at']->format('M j, g:i A') }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif
