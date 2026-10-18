<div wire:poll.15s.visible class="divide-y divide-stone-100">
    @forelse($items as $row)
        @if($row['type'] === 'message')
            @php
                $conv = $row['conversation'];
                $other = $conv->otherParty(auth()->user());
                $latest = $conv->latestMessage;
            @endphp
            <a href="{{ route('messages.show', $conv) }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-brand-50 transition-colors">
                <div class="relative shrink-0">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-brand-100 to-brand-200 flex items-center justify-center text-brand-700 font-bold text-base ring-2 ring-white">
                        {{ strtoupper(substr($other->name, 0, 1)) }}
                    </div>
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-brand-600 text-white text-[11px] font-bold rounded-full flex items-center justify-center px-1 ring-2 ring-white">
                        {{ $row['unread'] > 9 ? '9+' : $row['unread'] }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ $other->name }}</p>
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
            @php $order = $row['order']; @endphp
            <a href="{{ route('buyer.order-detail', $order) }}"
               class="flex items-center gap-3 px-4 py-3.5 hover:bg-success-50 transition-colors">
                <div class="w-11 h-11 rounded-full bg-success-100 flex items-center justify-center text-success-700 shrink-0 ring-2 ring-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2 mb-0.5">
                        <p class="text-sm font-bold text-stone-900 truncate">{{ __('buyer.notif_order_confirmed_title') }}</p>
                        <span class="text-[11px] text-stone-400 shrink-0 tabular-nums">{{ $row['at']?->diffForHumans(short: true) }}</span>
                    </div>
                    <p class="text-xs text-stone-600 line-clamp-2">{{ __('buyer.notif_order_confirmed_body', ['items' => $order->itemsSummary()]) }}</p>
                </div>
            </a>
        @endif
    @empty
        <x-ui.empty-state icon="🔔" class="border-0 rounded-none" :title="__('buyer.notif_empty_title')" :body="__('buyer.notif_empty_body')" />
    @endforelse
</div>
