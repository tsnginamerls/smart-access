<div wire:poll.15s.visible class="divide-y divide-stone-100">
    @forelse($conversations as $conv)
        @php
            $other    = $conv->otherParty(auth()->user());
            $latest   = $conv->latestMessage;
            $unread   = $conv->unreadCountFor(auth()->user());
            $isActive = request()->route('conversation')?->id === $conv->id;
        @endphp
        <a href="{{ route('messages.show', $conv) }}"
           class="flex items-center gap-3 px-4 py-3.5 hover:bg-brand-50 transition-colors {{ $isActive ? 'bg-brand-50 border-r-2 border-brand-500' : '' }}">

            {{-- Avatar --}}
            <div class="relative shrink-0">
                <div class="w-11 h-11 rounded-full bg-gradient-to-br from-brand-100 to-brand-200 flex items-center justify-center text-brand-700 font-bold text-base ring-2 ring-white">
                    {{ strtoupper(substr($other->name, 0, 1)) }}
                </div>
                @if($unread > 0)
                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-brand-600 text-white text-[11px] font-bold rounded-full flex items-center justify-center px-1 ring-2 ring-white">
                        {{ $unread > 9 ? '9+' : $unread }}
                    </span>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2 mb-0.5">
                    <p class="text-sm truncate {{ $unread > 0 ? 'font-bold text-stone-900' : 'font-semibold text-stone-800' }}">
                        {{ $other->name }}
                    </p>
                    @if($latest)
                        <span class="text-[11px] text-stone-400 shrink-0 tabular-nums">
                            {{ $latest->created_at->diffForHumans(short: true) }}
                        </span>
                    @endif
                </div>
                @if($latest)
                    <p class="text-xs truncate {{ $unread > 0 ? 'text-stone-800 font-semibold' : 'text-stone-500' }}">
                        @if($latest->sender_id === auth()->id())
                            <span class="text-stone-400 font-normal">You: </span>
                        @endif
                        @if($latest->type === 'text')
                            {{ Str::limit($latest->body, 40) }}
                        @elseif($latest->type === 'image')
                            📷 Photo
                        @elseif($latest->type === 'voice')
                            🎤 Voice message
                        @else
                            📎 {{ $latest->file_name }}
                        @endif
                    </p>
                @else
                    <p class="text-xs text-stone-400 italic">{{ __('chat.no_messages_yet') }}</p>
                @endif
                @if($conv->product)
                    <p class="text-[11px] text-brand-500 mt-0.5 truncate font-medium">re: {{ $conv->product->localized_name }}</p>
                @endif
            </div>

            {{-- Unread dot --}}
            @if($unread > 0)
                <div class="w-2 h-2 rounded-full bg-brand-500 shrink-0"></div>
            @endif
        </a>
    @empty
        <x-ui.empty-state icon="💬" class="border-0 rounded-none" :title="__('chat.empty_title')" :body="__('chat.empty_body')" />
    @endforelse
</div>
