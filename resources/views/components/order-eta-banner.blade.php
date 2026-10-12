@props(['order', 'eta'])

{{-- TikTok-Shop-style status at the top of an order: the estimated
     arrival once the seller confirms (App\Support\OrderEta), then
     "ready now" / "on the way" / "delivered on". Hidden for cancelled. --}}
@if($order->status !== 'cancelled')
    @php
        $done = $order->status === 'completed';
        $tone = $done ? 'border-success-200 bg-success-50' : 'border-brand-200 bg-brand-50';
    @endphp
    <div {{ $attributes->merge(['class' => "rounded-2xl border p-4 mb-4 flex items-start gap-3 {$tone}"]) }}>
        <span class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ $done ? 'bg-success-100' : 'bg-white' }}">
            @if($done)
                <svg class="w-5 h-5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            @elseif($order->isDelivery())
                <svg class="w-5 h-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
            @else
                <svg class="w-5 h-5 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            @endif
        </span>

        <div class="min-w-0">
            @if($done)
                @php $doneAt = $order->delivered_at ?? $order->completed_at; @endphp
                <p class="font-semibold text-success-800">
                    @if($doneAt)
                        {{ __($order->isDelivery() ? 'buyer.eta_delivered_on' : 'buyer.eta_completed_on', ['date' => $doneAt->translatedFormat('M j, Y')]) }}
                    @else
                        {{ __('buyer.status_completed') }}
                    @endif
                </p>
            @elseif($order->status === 'ready' && ! $order->isDelivery())
                <p class="font-semibold text-stone-800">{{ __('buyer.eta_ready_pickup_now') }}</p>
            @elseif($eta)
                <p class="text-xs font-medium text-stone-500">
                    @if($eta['kind'] === 'delivery')
                        {{ __('buyer.eta_delivery') }}
                    @elseif($order->scheduled_pickup_at)
                        {{ __('buyer.eta_pickup_scheduled') }}
                    @else
                        {{ __('buyer.eta_pickup') }}
                    @endif
                </p>
                <p class="text-xl font-bold text-brand-700 leading-tight mt-0.5">
                    {{ \App\Support\OrderEta::formatRange($eta['from'], $eta['to']) }}
                </p>
                @if($eta['kind'] === 'delivery')
                    <p class="text-xs text-stone-500 mt-1">
                        @if(in_array($order->delivery_status, ['picked_up', 'out_for_delivery'], true))
                            {{ __('buyer.eta_with_rider') }} ·
                        @endif
                        {{ $eta['local'] ? __('buyer.eta_local') : __('buyer.eta_cross_town') }}
                    </p>
                @endif
            @else
                <p class="text-sm text-stone-600">{{ __('buyer.eta_waiting_confirmation') }}</p>
            @endif
        </div>
    </div>
@endif
