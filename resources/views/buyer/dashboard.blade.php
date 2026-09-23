<x-layouts.app :title="__('buyer.dashboard_page_title')">
<div class="max-w-6xl mx-auto px-4 py-8">

    {{-- Hero --}}
    <div class="relative overflow-hidden rounded-3xl mb-8 px-6 py-9 sm:px-10 sm:py-11"
         style="background: linear-gradient(135deg, #1c1917 0%, #292524 55%, #431407 100%);">
        <div class="absolute -top-12 -right-12 w-64 h-64 bg-orange-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-20 left-1/4 w-72 h-72 bg-orange-600/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
            <div>
                <p class="text-orange-300 text-[11px] font-bold uppercase tracking-[0.18em] mb-2">{{ __('buyer.dashboard_subtitle') }}</p>
                <h1 class="text-2xl sm:text-[1.75rem] font-bold text-white tracking-tight leading-tight">{{ __('buyer.dashboard_welcome', ['name' => auth()->user()->name]) }}</h1>
            </div>
            <a href="{{ route('catalog') }}"
               class="inline-flex items-center gap-2 bg-white text-stone-900 rounded-xl px-5 py-3 font-semibold text-sm hover:bg-orange-50 active:scale-95 transition-all shrink-0 shadow-lg shadow-black/20">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                {{ __('buyer.browse_products') }}
            </a>
        </div>
    </div>

    <livewire:buyer-dashboard />

</div>
</x-layouts.app>
