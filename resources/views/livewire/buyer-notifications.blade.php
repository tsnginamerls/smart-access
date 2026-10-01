<div wire:poll.15s.visible class="divide-y divide-stone-100">
    @forelse($items as $row)
        @if($row['type'] === 'message')
            @php
                $conv = $row['conversation'];
                $other = $conv->otherParty(auth()->user());
                $latest = $conv->latestMessage;
            @endphp
            <a href="{{ route('messages.show', $conv) }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-orange-50 transition-colors">
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-orange-100 to-orange-200 flex items-center justify-center text-orange-700 font-bold text-base ring-2 ring-white">
                        {{ strtoupper(substr($other->name, 0, 1)) }}
                    </div>
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-orange-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1 ring-2 ring-white">
                        {{ $row['unread'] > 9 ? '9+' : $row['unread'] }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ $other->name }}</p>
                        <span class="text-[10px] text-stone-400 shrink-0 tabular-nums">{{ $row['at']?->diffForHumans(short: true) }}</span>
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
            @php $order = $row['order']; @endphp
            <a href="{{ route('buyer.order-detail', $order) }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-emerald-50 transition-colors">
                <div class="w-11 h-11 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 shrink-0 ring-2 ring-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ __('buyer.notif_order_confirmed_title') }}</p>
                        <span class="text-[10px] text-stone-400 shrink-0 tabular-nums">{{ $row['at']?->diffForHumans(short: true) }}</span>
                    </div>
                    <p class="text-xs text-stone-600 truncate">{{ __('buyer.notif_order_confirmed_body', ['order' => $order->order_number]) }}</p>
                </div>
            </a>
        @endif
    @empty
        <div class="px-6 py-16 text-center">
            <div class="w-14 h-14 bg-orange-50 rounded-full flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <p class="text-sm font-semibold text-stone-700">{{ __('buyer.notif_empty_title') }}</p>
            <p class="text-xs text-stone-400 mt-1">{{ __('buyer.notif_empty_body') }}</p>
        </div>
    @endforelse
</div>
