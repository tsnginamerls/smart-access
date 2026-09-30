<x-layouts.app :title="__('buyer.my_orders_heading')">
    <div class="max-w-4xl mx-auto px-4 py-8">
        <div class="mb-8 flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-stone-800">{{ __('buyer.my_orders_heading') }}</h1>
                <p class="text-stone-500 text-sm mt-1">{{ __('buyer.my_orders_subtitle') }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('buyer.settings') }}"
                   title="{{ __('buyer.settings_page_title') }}"
                   class="w-11 h-11 flex items-center justify-center rounded-xl border border-stone-200 text-stone-500 hover:text-orange-600 hover:border-orange-300 hover:bg-orange-50 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </a>
                <a href="{{ route('catalog') }}"
                   class="bg-orange-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    {{ __('buyer.shop_now') }}
                </a>
            </div>
        </div>
        <livewire:buyer-orders />

        {{-- Logout — mobile/tablet only. The top-nav avatar dropdown (which
             normally holds this) is hidden for buyers there since the
             bottom app nav replaces it, and this "My Profile" tab is the
             one page every buyer reliably lands on, so it's the natural
             place for the one thing that dropdown took with it. --}}
        <form method="POST" action="{{ route('logout') }}" class="lg:hidden mt-6">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-2.5 px-5 py-4 bg-white border border-stone-200 rounded-2xl text-sm font-semibold text-red-600 hover:bg-red-50 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                {{ __('buyer.profile_logout') }}
            </button>
        </form>
    </div>
</x-layouts.app>
