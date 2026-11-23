{{-- Seller "My Profile" — the bottom app nav's 4th tab. On phones/tablets it
     opens as a profile hub mirroring buyer/settings.blade.php: header,
     order-status shortcuts (deep-link into seller.orders?filter=…), quick
     links, then the existing profile form, followers, Language and Logout.
     The hub-only blocks are lg:hidden, so desktop looks as before (the
     sidebar already covers navigation and logout there). --}}
@php
    $user   = auth()->user();
    $seller = $user->seller;

    // One checkout = one order_id per seller, so count distinct orders, the
    // same grouping SellerOrders uses — every status in one grouped query.
    $statusCounts = \App\Models\OrderItem::where('seller_id', $seller->id)
        ->whereIn('seller_status', ['pending', 'confirmed', 'ready'])
        ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))
        ->selectRaw('seller_status, COUNT(DISTINCT order_id) as c')
        ->groupBy('seller_status')
        ->pluck('c', 'seller_status');
    $orderCount = fn (string $status) => (int) ($statusCounts[$status] ?? 0);

    $orderShortcuts = [
        ['filter' => 'pending',   'label' => __('seller.filter_pending'),    'count' => $orderCount('pending'),   'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['filter' => 'confirmed', 'label' => __('seller.filter_confirmed'),  'count' => $orderCount('confirmed'), 'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['filter' => 'ready',     'label' => __('seller.filter_ready'),      'count' => $orderCount('ready'),     'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['filter' => 'all',       'label' => __('seller.filter_all_orders'), 'count' => 0,                        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
    ];

    $quickLinks = [
        ['route' => 'seller.products',        'label' => __('seller.hub_products'),    'badge' => 0,                           'bg' => 'bg-brand-50', 'fg' => 'text-brand-600', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
        ['route' => 'seller.products.create', 'label' => __('seller.hub_add_product'), 'badge' => 0,                           'bg' => 'bg-success-50',  'fg' => 'text-success-600',  'icon' => 'M12 4v16m8-8H4'],
        ['route' => 'seller.trends',          'label' => __('seller.hub_trends'),      'badge' => 0,                           'bg' => 'bg-purple-50', 'fg' => 'text-purple-600', 'icon' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'],
        ['route' => 'messages.index',         'label' => __('seller.hub_messages'),    'badge' => $user->unreadMessageCount(), 'bg' => 'bg-info-50',   'fg' => 'text-info-600',   'icon' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z'],
    ];

    $photo = $seller->profile_photo ?? $user->avatar;
@endphp

<x-layouts.dashboard :title="__('seller.profile_page_title')">
    <x-slot:sidebar><x-seller.sidebar /></x-slot:sidebar>
    <x-slot:heading>{{ __('seller.my_profile') }}</x-slot:heading>

    {{-- Breadcrumb (desktop; the hub header replaces it on phones) --}}
    <nav class="hidden lg:flex items-center gap-1.5 text-sm text-stone-400 mb-6">
        <a href="{{ route('seller.dashboard') }}" class="sm-hit hover:text-brand-600 transition-colors font-medium">{{ __('seller.breadcrumb_dashboard') }}</a>
        <svg class="w-3.5 h-3.5 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-700 font-semibold">{{ __('seller.my_profile') }}</span>
    </nav>

    {{-- ── Hub (phones/tablets) ── --}}
    <div class="lg:hidden space-y-5 mb-5">
        {{-- Profile header --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-500 to-brand-600 text-white shadow-sm">
            <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-white/10"></div>
            <div class="absolute right-16 -bottom-12 w-28 h-28 rounded-full bg-white/10"></div>
            <div class="relative p-5 flex items-center gap-4">
                @if($photo)
                    <img loading="lazy" decoding="async" src="{{ storage_url($photo) }}" alt="{{ $user->name }}"
                         class="w-16 h-16 rounded-full object-cover ring-4 ring-white/40 shrink-0">
                @else
                    <div class="w-16 h-16 rounded-full bg-white/20 ring-4 ring-white/30 flex items-center justify-center text-2xl font-bold shrink-0">
                        {{ mb_strtoupper(mb_substr($seller->business_name ?: $user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <h1 class="text-lg font-bold leading-tight truncate">{{ $seller->business_name ?: $user->name }}</h1>
                    <p class="text-sm text-brand-100 truncate">{{ $user->email ?: $user->phone }}</p>
                    <a href="#followers" class="sm-hit mt-1 inline-flex items-baseline gap-1 text-sm hover:underline underline-offset-2">
                        <span class="font-bold">{{ $seller->followersCount() }}</span>
                        <span class="text-brand-100">{{ __('seller.followers_suffix') }}</span>
                    </a>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold bg-white text-success-700 rounded-full px-2.5 py-0.5">
                            {{ $seller->lgu_verified ? __('trust.lgu_verified') : __('seller.hub_approved_seller') }}
                        </span>
                        <span class="text-[11px] text-brand-100">{{ __('seller.hub_selling_since', ['date' => $seller->created_at->format('M Y')]) }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- My Orders — status shortcuts --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm">
            <div class="flex items-center justify-between px-5 py-4 border-b border-stone-100">
                <h2 class="text-sm font-semibold text-stone-800">{{ __('seller.hub_orders_heading') }}</h2>
                <a href="{{ route('seller.orders', ['filter' => 'all']) }}" class="sm-hit text-xs font-semibold text-brand-600 hover:text-brand-700 inline-flex items-center gap-0.5">
                    {{ __('seller.hub_view_all') }}
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
            <div class="grid grid-cols-4 py-4">
                @foreach($orderShortcuts as $s)
                    <a href="{{ route('seller.orders', ['filter' => $s['filter']]) }}" class="flex flex-col items-center gap-1.5 group">
                        <span class="relative w-11 h-11 rounded-xl bg-stone-50 group-hover:bg-brand-50 flex items-center justify-center transition-colors">
                            <svg class="w-5 h-5 text-stone-600 group-hover:text-brand-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $s['icon'] }}"/></svg>
                            @if($s['count'] > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] bg-brand-600 text-white text-[11px] font-bold rounded-full flex items-center justify-center px-1">{{ $s['count'] > 99 ? '99+' : $s['count'] }}</span>
                            @endif
                        </span>
                        <span class="text-[11px] font-medium text-stone-600 group-hover:text-brand-700 text-center leading-tight">{{ $s['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Quick links --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm">
            <div class="px-5 py-4 border-b border-stone-100">
                <h2 class="text-sm font-semibold text-stone-800">{{ __('seller.hub_shortcuts') }}</h2>
            </div>
            <div class="grid grid-cols-4 py-4">
                @foreach($quickLinks as $link)
                    <a href="{{ route($link['route']) }}" class="flex flex-col items-center gap-1.5 group">
                        <span class="relative w-11 h-11 rounded-xl {{ $link['bg'] }} flex items-center justify-center group-hover:scale-105 transition-transform">
                            <svg class="w-5 h-5 {{ $link['fg'] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="{{ $link['icon'] }}"/></svg>
                            @if($link['badge'] > 0)
                                <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] bg-danger-500 text-white text-[11px] font-bold rounded-full flex items-center justify-center px-1">{{ $link['badge'] > 9 ? '9+' : $link['badge'] }}</span>
                            @endif
                        </span>
                        <span class="text-[11px] font-medium text-stone-600 text-center leading-tight px-0.5">{{ $link['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="pt-1">
            <h2 class="text-base font-bold text-stone-800">{{ __('seller.hub_settings_heading') }}</h2>
            <p class="text-stone-500 text-xs mt-0.5">{{ __('seller.hub_settings_sub') }}</p>
        </div>
    </div>

    <livewire:seller-profile-form />

    {{-- ID verification: status, what's on file, and add/replace the ID + face scan (IdVerificationCard). --}}
    <div class="mt-5 lg:max-w-3xl">
        <livewire:id-verification-card />
    </div>

    <div id="followers" class="mt-5 scroll-mt-20">
        <livewire:seller-followers-list />
    </div>

    {{-- Language lives here, not in the dashboard top bar --}}
    <x-language-card class="mt-5 lg:max-w-md" />
    <x-install-app class="mt-5 lg:max-w-md" />

    {{-- Logout (phones; the desktop sidebar has its own) --}}
    <form method="POST" action="{{ route('logout') }}" class="lg:hidden mt-5">
        @csrf
        <button type="submit" class="w-full flex items-center justify-center gap-2.5 px-5 py-3.5 bg-white border border-stone-200 rounded-xl text-sm font-semibold text-danger-600 hover:bg-danger-50 hover:border-danger-200 transition-colors shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            {{ __('seller.hub_logout') }}
        </button>
    </form>
</x-layouts.dashboard>
