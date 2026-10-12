<x-layouts.app :title="__('chat.page_title')">
    <div class="max-w-5xl mx-auto px-4 py-8">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-stone-800">{{ __('chat.page_title') }}</h1>
                <p class="text-sm text-stone-500 mt-0.5">{{ auth()->user()->isBuyer() ? __('chat.subtitle_buyer') : __('chat.subtitle_seller') }}</p>
            </div>
            @if(auth()->user()->isBuyer())
                <a href="{{ route('catalog') }}"
                   class="bg-brand-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-brand-700 active:scale-95 transition-all inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    {{ __('chat.browse_products') }}
                </a>
            @endif
        </div>

        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden min-h-[400px]">
            <div class="px-5 py-3.5 border-b border-stone-100 flex items-center gap-2">
                <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                <span class="text-sm font-semibold text-stone-700">{{ __('chat.all_conversations') }}</span>
            </div>
            <livewire:conversation-list />
        </div>
    </div>
</x-layouts.app>
