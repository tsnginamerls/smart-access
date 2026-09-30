<x-layouts.app :title="__('buyer.settings_page_title')">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="mb-6 flex items-center gap-3">
            <a href="{{ route('buyer.orders') }}"
               class="w-9 h-9 shrink-0 flex items-center justify-center rounded-full border border-stone-200 text-stone-500 hover:text-orange-600 hover:border-orange-300 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-stone-800">{{ __('buyer.settings_page_title') }}</h1>
                <p class="text-stone-500 text-sm mt-0.5">{{ __('buyer.settings_page_subtitle') }}</p>
            </div>
        </div>

        <livewire:buyer-profile-form />

        <div class="mt-5">
            <livewire:buyer-followed-sellers />
        </div>
    </div>
</x-layouts.app>
