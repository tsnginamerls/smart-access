{{-- My Profile hub — the bottom app nav's "My Profile" tab. A profile header,
     order-status shortcuts (deep-link into buyer.orders?filter=…), quick
     links, then the existing Settings cards (BuyerProfileForm +
     BuyerFollowedSellers) and Logout. The route stays buyer.settings so
     existing links keep working. --}}
@php
    $user = auth()->user();

    // Same counts as the My Orders tabs (App\Livewire\BuyerOrders::tabCounts).
    $statusCounts = \App\Livewire\BuyerOrders::tabCounts($user->id);

    // TikTok-Shop-style order shortcuts.
    $orderShortcuts = [
        ['tab' => 'to_pay',     'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
        ['tab' => 'to_ship',    'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['tab' => 'to_receive', 'icon' => 'M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0'],
        ['tab' => 'to_review',  'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z'],
        ['tab' => 'issues',     'icon' => 'M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z'],
    ];

    $unread    = $user->unreadMessageCount();
    $cartCount = $user->cartItems()->count();

    $quickLinks = [
        ['route' => 'messages.index',    'label' => __('buyer.profile_messages'), 'badge' => $unread,    'bg' => 'bg-blue-50',   'fg' => 'text-blue-600',   'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
        ['route' => 'buyer.cart',        'label' => __('buyer.profile_cart'),     'badge' => $cartCount, 'bg' => 'bg-orange-50', 'fg' => 'text-orange-600', 'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z'],
        ['route' => 'harvest.calendar',  'label' => __('buyer.profile_harvest'),  'badge' => 0,          'bg' => 'bg-green-50',  'fg' => 'text-green-600',  'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
        ['route' => 'marketplace.map',   'label' => __('buyer.profile_map'),      'badge' => 0,          'bg' => 'bg-purple-50', 'fg' => 'text-purple-600', 'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0zM15 11a3 3 0 11-6 0 3 3 0 016 0z'],
    ];

    $idStatus = $user->id_verification_status;
    $followingCount = $user->followedSellers()->count();
@endphp

<x-layouts.app :title="__('buyer.nav_profile')">
    <div class="max-w-2xl mx-auto px-4 py-6 sm:py-8 space-y-5">

        {{-- Profile header --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 text-white shadow-sm">
            <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/10"></div>
            <div class="absolute right-16 -bottom-12 w-28 h-28 rounded-full bg-white/10"></div>
            <div class="relative p-5 sm:p-6 flex items-center gap-4">
                @if($user->avatar)
                    <img src="{{ storage_url($user->avatar) }}" alt="{{ $user->name }}"
                         class="w-16 h-16 sm:w-20 sm:h-20 rounded-full object-cover ring-4 ring-white/40 shrink-0">
                @else
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-white/20 ring-4 ring-white/30 flex items-center justify-center text-2xl sm:text-3xl font-bold shrink-0">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <h1 class="text-lg sm:text-xl font-bold leading-tight truncate">{{ $user->name }}</h1>
                    <p class="text-sm text-orange-100 truncate">{{ $user->email ?: $user->phone }}</p>
                    {{-- Following count (buyers follow sellers; only sellers can be followed,
                         so there's no buyer "Followers" count). Jumps to the Following card. --}}
                    <a href="#following" class="mt-1 inline-flex items-baseline gap-1 text-sm hover:underline underline-offset-2">
                        <span class="font-bold">{{ $followingCount }}</span>
                        <span class="text-orange-100">{{ __('buyer.profile_following') }}</span>
                    </a>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        @if($idStatus === 'verified')
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold bg-white text-green-700 rounded-full px-2.5 py-0.5">{{ __('buyer.settings_id_verified') }}</span>
                        @elseif($idStatus === 'rejected')
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold bg-white text-red-600 rounded-full px-2.5 py-0.5">ID {{ __('buyer.settings_id_rejected') }}</span>
                        @else
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold bg-white/20 text-white rounded-full px-2.5 py-0.5">ID {{ __('buyer.settings_id_pending') }}</span>
                        @endif
                        <span class="text-[11px] text-orange-100">{{ __('buyer.profile_member_since', ['date' => $user->created_at->format('M Y')]) }}</span>
                    </div>
                </div>
                <a href="#account-settings" title="{{ __('buyer.settings_page_title') }}"
                   class="w-10 h-10 shrink-0 flex items-center justify-center rounded-full bg-white/15 hover:bg-white/25 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </a>
            </div>
        </div>

        {{-- My Orders — status shortcuts --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm">
            <div class="flex items-center justify-between px-5 py-4 border-b border-stone-100">
                <h2 class="text-sm font-semibold text-stone-800">{{ __('buyer.my_orders_heading') }}</h2>
                <a href="{{ route('buyer.orders') }}" class="text-xs font-semibold text-orange-600 hover:text-orange-700 inline-flex items-center gap-0.5">
                    {{ __('buyer.profile_view_all') }}
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
            <div class="flex py-4">
                @foreach($orderShortcuts as $s)
                    @php $count = $statusCounts[$s['tab']] ?? 0; @endphp
                    <a href="{{ route('buyer.orders', ['filter' => $s['tab']]) }}"
                       class="flex-1 min-w-0 flex flex-col items-center gap-1.5 group">
                        <span class="relative w-11 h-11 rounded-xl bg-stone-50 group-hover:bg-orange-50 flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5 text-stone-600 group-hover:text-orange-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $s['icon'] }}"/></svg>
                            @if($count > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] bg-orange-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">{{ $count > 99 ? '99+' : $count }}</span>
                            @endif
                        </span>
                        <span class="text-[11px] sm:text-xs font-medium text-stone-600 group-hover:text-orange-700 text-center leading-tight px-0.5">{{ __('buyer.tab_' . $s['tab']) }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Quick links --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm">
            <div class="px-5 py-4 border-b border-stone-100">
                <h2 class="text-sm font-semibold text-stone-800">{{ __('buyer.profile_shortcuts') }}</h2>
            </div>
            <div class="grid grid-cols-4 py-4">
                @foreach($quickLinks as $link)
                    <a href="{{ route($link['route']) }}" class="flex flex-col items-center gap-1.5 group">
                        <span class="relative w-11 h-11 rounded-xl {{ $link['bg'] }} flex items-center justify-center group-hover:scale-105 transition-transform">
                            <svg class="w-5 h-5 {{ $link['fg'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $link['icon'] }}"/></svg>
                            @if($link['badge'] > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">{{ $link['badge'] > 9 ? '9+' : $link['badge'] }}</span>
                            @endif
                        </span>
                        <span class="text-[11px] sm:text-xs font-medium text-stone-600 text-center leading-tight">{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Account settings (existing Settings cards) --}}
        <div id="account-settings" class="scroll-mt-24 pt-1">
            <h2 class="text-base font-bold text-stone-800">{{ __('buyer.settings_page_title') }}</h2>
            <p class="text-stone-500 text-xs mt-0.5 mb-3">{{ __('buyer.settings_page_subtitle') }}</p>
            <livewire:buyer-profile-form />
        </div>

        <div id="following" class="scroll-mt-24">
            <livewire:buyer-followed-sellers />
        </div>

        {{-- Logout --}}
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-2.5 px-5 py-3.5 bg-white border border-stone-200 rounded-2xl text-sm font-semibold text-red-600 hover:bg-red-50 hover:border-red-200 transition-colors shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                {{ __('buyer.profile_logout') }}
            </button>
        </form>
    </div>
</x-layouts.app>
