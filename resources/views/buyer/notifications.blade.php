<x-layouts.app :title="__('buyer.notif_page_title')">
<div class="max-w-2xl mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold text-stone-800 mb-1">{{ __('buyer.notif_page_title') }}</h1>
    <p class="text-stone-500 text-sm mb-6">{{ __('buyer.notif_page_subtitle') }}</p>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        <livewire:buyer-notifications />
    </div>
</div>
</x-layouts.app>
