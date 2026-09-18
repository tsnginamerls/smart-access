<x-layouts.app :title="__('buyer.dashboard_page_title')">
<div class="max-w-4xl mx-auto px-4 py-8">

    <div class="mb-8 flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-stone-800">{{ __('buyer.dashboard_welcome', ['name' => auth()->user()->name]) }}</h1>
            <p class="text-stone-500 text-sm mt-1">{{ __('buyer.dashboard_subtitle') }}</p>
        </div>
        <a href="{{ route('catalog') }}"
           class="bg-orange-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all inline-flex items-center gap-2 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            {{ __('buyer.browse_products') }}
        </a>
    </div>

    <livewire:buyer-dashboard />

</div>
</x-layouts.app>
