<x-layouts.app :title="__('chat.page_title')">
    <div class="max-w-5xl mx-auto px-4 py-4 sm:py-8">
        <div class="flex gap-4 h-[calc(100dvh-10rem)]">

            {{-- Conversation sidebar (hidden on mobile) --}}
            <div class="hidden md:flex flex-col w-72 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden shrink-0">
                <div class="px-4 py-3.5 border-b border-stone-100">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                            <p class="font-semibold text-stone-800 text-sm">{{ __('chat.conversations') }}</p>
                        </div>
                        <a href="{{ route('messages.index') }}"
                           class="text-xs text-brand-600 hover:text-brand-700 font-medium transition-colors flex items-center gap-1">
                            {{ __('chat.all') }}
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
                <div class="flex-1 overflow-y-auto">
                    <livewire:conversation-list />
                </div>
            </div>

            {{-- Active chat --}}
            <div class="flex-1 bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden flex flex-col min-w-0">
                <livewire:chat-box :conversation="$conversation" />
            </div>

        </div>
    </div>

    <script>
        // Auto-scroll on initial load
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.getElementById('chat-messages');
            if (el) el.scrollTop = el.scrollHeight;
        });
    </script>
</x-layouts.app>
