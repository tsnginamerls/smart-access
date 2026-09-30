<x-layouts.app :title="__('buyer.profile_page_title')">
<div class="max-w-2xl mx-auto px-4 py-8">

    {{-- Identity header — same info the top-nav avatar dropdown showed,
         now the top of this page instead (that dropdown is hidden for
         buyers on mobile/tablet, where this page + the bottom nav's
         "My Profile" tab replace it). --}}
    <div class="flex items-center gap-4 mb-8">
        @if(auth()->user()->avatar)
            <img src="{{ storage_url(auth()->user()->avatar) }}"
                 alt="{{ auth()->user()->name }}"
                 class="w-16 h-16 rounded-full object-cover shrink-0 ring-2 ring-white shadow-sm">
        @else
            <div class="w-16 h-16 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold text-2xl shrink-0 ring-2 ring-white shadow-sm">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
        @endif
        <div class="min-w-0">
            <p class="text-xs font-bold text-orange-600 uppercase tracking-widest">{{ ucfirst(auth()->user()->roleLabel()) }}</p>
            <h1 class="text-xl font-bold text-stone-900 truncate">{{ auth()->user()->name }}</h1>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden divide-y divide-stone-100">
        <a href="{{ route('buyer.dashboard') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-orange-50 transition-colors">
            <svg class="w-5 h-5 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="flex-1 text-sm font-semibold text-stone-800">{{ __('buyer.profile_link_dashboard') }}</span>
            <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </a>
        <a href="{{ route('buyer.orders') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-orange-50 transition-colors">
            <svg class="w-5 h-5 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            <span class="flex-1 text-sm font-semibold text-stone-800">{{ __('buyer.profile_link_orders') }}</span>
            <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </a>
        <a href="{{ route('messages.index') }}" class="flex items-center gap-3 px-5 py-4 hover:bg-orange-50 transition-colors">
            <svg class="w-5 h-5 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <span class="flex-1 text-sm font-semibold text-stone-800">{{ __('buyer.profile_link_messages') }}</span>
            @php $dm = auth()->user()->unreadMessageCount(); @endphp
            @if($dm > 0)
                <span class="min-w-[20px] h-[20px] bg-red-500 text-white text-[11px] font-bold rounded-full flex items-center justify-center px-1 shrink-0">{{ $dm > 9 ? '9+' : $dm }}</span>
            @endif
            <svg class="w-4 h-4 text-stone-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>

    <form method="POST" action="{{ route('logout') }}" class="mt-4">
        @csrf
        <button type="submit" class="w-full flex items-center justify-center gap-2.5 px-5 py-4 bg-white border border-stone-200 rounded-2xl text-sm font-semibold text-red-600 hover:bg-red-50 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            {{ __('buyer.profile_logout') }}
        </button>
    </form>
</div>
</x-layouts.app>
