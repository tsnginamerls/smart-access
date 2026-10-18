<div wire:poll.15s.visible class="divide-y divide-stone-100">
    @forelse($items as $row)
        @if($row['type'] === 'new_order')
            @php $order = $row['order']; @endphp
            <a href="{{ route('seller.orders') }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-brand-50 transition-colors">
                <div class="w-11 h-11 rounded-full bg-brand-100 flex items-center justify-center text-brand-700 shrink-0 ring-2 ring-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ __('seller.notif_new_order_title') }}</p>
                        <span class="text-[11px] text-stone-400 shrink-0 tabular-nums">{{ $row['at']?->diffForHumans(short: true) }}</span>
                    </div>
                    <p class="text-xs text-stone-600 line-clamp-2">{{ __('seller.notif_new_order_body', ['items' => $order->itemsSummary(auth()->user()->seller?->id), 'buyer' => $order->buyer?->name ?? '—']) }}</p>
                </div>
            </a>
        @elseif($row['type'] === 'message')
            @php
                $conv = $row['conversation'];
                $buyer = $conv->otherParty(auth()->user());
                $latest = $conv->latestMessage;
            @endphp
            <a href="{{ route('messages.show', $conv) }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-brand-50 transition-colors">
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-brand-100 to-brand-200 flex items-center justify-center text-brand-700 font-bold text-base ring-2 ring-white">
                        {{ strtoupper(substr($buyer->name, 0, 1)) }}
                    </div>
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-brand-600 text-white text-[11px] font-bold rounded-full flex items-center justify-center px-1 ring-2 ring-white">
                        {{ $row['unread'] > 9 ? '9+' : $row['unread'] }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ $buyer->name }}</p>
                        <span class="text-[11px] text-stone-400 shrink-0 tabular-nums">{{ $row['at']?->diffForHumans(short: true) }}</span>
                    </div>
                    <p class="text-xs text-stone-800 font-semibold truncate">
                        @if($latest?->type === 'text')
                            {{ Str::limit($latest->body, 40) }}
                        @elseif($latest?->type === 'image')
                            📷 {{ __('buyer.notif_photo') }}
                        @elseif($latest?->type === 'voice')
                            🎤 {{ __('buyer.notif_voice_message') }}
                        @elseif($latest)
                            📎 {{ $latest->file_name }}
                        @endif
                    </p>
                </div>
            </a>
        @else
            @php $product = $row['product']; @endphp
            <a href="{{ route('seller.products') }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-warning-50 transition-colors">
                <div class="w-11 h-11 rounded-full bg-warning-100 flex items-center justify-center text-warning-700 shrink-0 ring-2 ring-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ __('seller.notif_low_stock_title') }}</p>
                        <span class="text-[11px] text-stone-400 shrink-0 tabular-nums">{{ $row['at']?->diffForHumans(short: true) }}</span>
                    </div>
                    <p class="text-xs text-stone-600 truncate">{{ __('seller.notif_low_stock_body', ['product' => $product->localized_name, 'stock' => $product->stock]) }}</p>
                </div>
            </a>
        @endif
    @empty
        <x-ui.empty-state icon="🔔" class="border-0 rounded-none" :title="__('seller.notif_empty_title')" :body="__('seller.notif_empty_body')" />
    @endforelse
</div>
