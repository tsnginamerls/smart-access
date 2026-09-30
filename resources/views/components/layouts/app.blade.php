@php
    $site = \App\Models\SiteSetting::current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name') }} — {{ $site->site_name }}</title>
    <meta name="description" content="Local delicacies and handicrafts from Surigao del Sur">
    <meta name="theme-color" content="#f4891a">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/icons/icon-192x192.png">
    <style>[x-cloak]{display:none!important}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @livewireScriptConfig
    @stack('head')
</head>
<body class="h-full bg-stone-50 font-sans antialiased">

    {{-- Global Toast --}}
    <div x-data="toastManager()" @toast.window="add($event.detail)"
         class="fixed top-4 right-4 z-[200] flex flex-col gap-2 pointer-events-none">
        <template x-for="t in toasts" :key="t.id">
            <div x-show="t.visible"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-x-8"
                 x-transition:enter-end="opacity-100 translate-x-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0 translate-x-8"
                 :class="{
                    'bg-green-600': t.type==='success',
                    'bg-red-600':   t.type==='error',
                    'bg-blue-600':  t.type==='info',
                    'bg-orange-600':t.type==='warning'
                 }"
                 class="pointer-events-auto flex items-center gap-3 text-white text-sm font-medium px-4 py-3 rounded-xl shadow-lg min-w-[220px] max-w-xs">
                <template x-if="t.icon === 'bell'">
                    <svg class="w-5 h-5 shrink-0 toast-bell-shake" fill="currentColor" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                </template>
                <span x-text="t.icon !== 'bell' ? (t.type==='success'?'✓':t.type==='error'?'✕':'ℹ') : ''" class="text-base leading-none"></span>
                <span x-text="t.message" class="flex-1"></span>
                <button @click="remove(t.id)" class="opacity-70 hover:opacity-100 text-lg leading-none">×</button>
            </div>
        </template>
    </div>

    {{-- Navbar --}}
    <nav x-data="{ mobileOpen: false }" class="bg-white shadow-sm border-b border-stone-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">

                {{-- Logo --}}
                <a href="{{ route('home') }}" class="flex items-center gap-2 shrink-0">
                    @if($site->logo_path)
                        <img src="{{ $site->logoUrl() }}"
                             alt="{{ $site->site_name }}"
                             class="h-9 w-9 rounded-full object-cover shrink-0"
                             onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                        {{-- Falls back here if the uploaded logo file is missing (e.g. lost storage) rather than showing a broken image --}}
                        <div hidden class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            </div>
                            <span class="text-lg font-bold text-stone-800">{{ $site->site_name }}</span>
                        </div>
                    @else
                        @if(file_exists(public_path('images/logo.png')) || file_exists(public_path('images/logo.svg')))
                            <img src="{{ asset(file_exists(public_path('images/logo.svg')) ? 'images/logo.svg' : 'images/logo.png') }}"
                                 alt="{{ $site->site_name }}"
                                 class="h-9 w-auto max-w-[180px] object-contain">
                        @else
                            <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            </div>
                            <span class="text-lg font-bold text-stone-800">{{ $site->site_name }}</span>
                        @endif
                    @endif
                    @if($site->tagline)
                        <span class="hidden sm:inline text-xs text-stone-400 font-normal">{{ $site->tagline }}</span>
                    @endif
                </a>

                {{-- Desktop Nav --}}
                <div class="hidden md:flex items-center gap-1 text-sm">
                    <a href="{{ route('catalog') }}"
                       class="px-4 py-2 rounded-full font-medium transition-all {{ request()->routeIs('catalog') ? 'bg-orange-600 text-white font-semibold shadow-sm' : 'text-stone-600 hover:text-orange-600 hover:bg-orange-50' }}">
                        {{ __('nav.products') }}
                    </a>
                    <a href="{{ route('marketplace.map') }}"
                       class="px-4 py-2 rounded-full font-medium transition-all {{ request()->routeIs('marketplace.map') ? 'bg-orange-600 text-white font-semibold shadow-sm' : 'text-stone-600 hover:text-orange-600 hover:bg-orange-50' }}">
                        {{ __('nav.map') }}
                    </a>
                    <a href="{{ route('harvest.calendar') }}"
                       class="px-4 py-2 rounded-full font-medium transition-all {{ request()->routeIs('harvest.calendar') ? 'bg-orange-600 text-white font-semibold shadow-sm' : 'text-stone-600 hover:text-orange-600 hover:bg-orange-50' }}">
                        {{ __('nav.footer_harvest_calendar') }}
                    </a>
                </div>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2">
                    @auth
                        {{-- Messages badge (buyers + sellers) --}}
                        @if(auth()->user()->isBuyer() || auth()->user()->isSeller())
                            @php $unread = auth()->user()->unreadMessageCount(); @endphp
                            <a href="{{ route('messages.index') }}"
                               class="relative p-2 rounded-lg text-stone-500 hover:text-orange-600 hover:bg-orange-50 transition-colors {{ request()->routeIs('messages.*') ? 'text-orange-600 bg-orange-50' : '' }}"
                               title="Messages">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                                @if($unread > 0)
                                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">
                                        {{ $unread > 9 ? '9+' : $unread }}
                                    </span>
                                @endif
                            </a>
                        @endif

                        {{-- Cart badge (buyers only — rider accounts are delivery-only) --}}
                        @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
                            <livewire:cart-badge />
                        @endif

                        {{-- User dropdown — hidden for buyers on mobile/tablet, where the
                             bottom app nav's "My Profile" tab (buyer.profile) now covers
                             everything this held (dashboard/orders/messages/logout);
                             still shown for buyers on desktop and for every other role
                             (sellers/admins/riders have no bottom nav of their own). --}}
                        <div x-data="{ open: false }"
                             class="relative {{ (auth()->user()->isBuyer() && ! auth()->user()->isRider()) ? 'hidden lg:block' : '' }}">
                            <button @click="open = !open"
                                    class="flex items-center gap-2 pl-2 pr-3 py-1.5 rounded-lg text-sm font-medium text-stone-700 hover:bg-stone-100 transition-colors">
                                @if(auth()->user()->avatar)
                                    <img src="{{ storage_url(auth()->user()->avatar) }}"
                                         alt="{{ auth()->user()->name }}"
                                         class="w-7 h-7 rounded-full object-cover shrink-0">
                                @else
                                    <div class="w-7 h-7 rounded-full bg-orange-100 flex items-center justify-center text-orange-600 font-bold text-xs shrink-0">
                                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                                    </div>
                                @endif
                                <span class="hidden sm:inline">{{ Str::limit(auth()->user()->name, 14) }}</span>
                                <svg class="w-3.5 h-3.5 text-stone-400 transition-transform duration-200"
                                     :class="open ? 'rotate-180' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                            <div x-show="open" @click.outside="open = false" x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 scale-100"
                                 x-transition:leave-end="opacity-0 scale-95"
                                 class="absolute right-0 mt-1.5 w-52 bg-white border border-stone-200 rounded-xl shadow-xl py-1.5 z-50 origin-top-right">
                                <div class="px-4 py-2 border-b border-stone-100 mb-1">
                                    <p class="text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ ucfirst(auth()->user()->roleLabel()) }}</p>
                                    <p class="text-sm font-medium text-stone-800 truncate">{{ auth()->user()->name }}</p>
                                </div>
                                @if(auth()->user()->isSeller())
                                    <a href="{{ route('seller.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                        Seller Dashboard
                                    </a>
                                @endif
                                @if(auth()->user()->isAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Admin Panel
                                    </a>
                                @endif
                                @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
                                    <a href="{{ route('buyer.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                                        My Dashboard
                                    </a>
                                    <a href="{{ route('buyer.orders') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        My Orders
                                    </a>
                                @endif
                                @if(auth()->user()->isRider())
                                    <a href="{{ route('rider.dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10h1m0 0a2 2 0 104 0m-4 0h9m0 0a2 2 0 104 0m0 0h1a1 1 0 001-1v-3.5a1 1 0 00-.293-.707l-2.5-2.5A1 1 0 0016.5 8H13"/></svg>
                                        {{ __('delivery.rider_dashboard') }}
                                    </a>
                                @endif
                                @if(auth()->user()->isBuyer() || auth()->user()->isSeller())
                                    <a href="{{ route('messages.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-stone-700 hover:bg-orange-50 hover:text-orange-700 transition-colors">
                                        <svg class="w-4 h-4 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                        Messages
                                        @php $dm = auth()->user()->unreadMessageCount(); @endphp
                                        @if($dm > 0)
                                            <span class="ml-auto min-w-[18px] h-[18px] bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">{{ $dm }}</span>
                                        @endif
                                    </a>
                                @endif
                                <hr class="my-1 border-stone-100">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex items-center gap-2.5 w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        Logout
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-medium text-stone-600 hover:text-orange-600 px-3 py-2.5 rounded-lg hover:bg-stone-100 transition-colors min-h-[44px] inline-flex items-center">
                            {{ __('nav.login') }}
                        </a>
                        <a href="{{ route('register') }}" class="bg-orange-600 text-white rounded-xl px-5 py-2.5 font-semibold text-sm hover:bg-orange-700 active:scale-95 transition-all">
                            {{ __('nav.register') }}
                        </a>
                    @endauth

                    {{-- Language toggle (Bisaya / English), remembered in session --}}
                    <div class="hidden sm:flex items-center bg-stone-100 rounded-full p-0.5 text-xs font-semibold shrink-0">
                        <a href="{{ route('locale.switch', 'bsy') }}"
                           class="px-2.5 py-1 rounded-full transition-colors {{ app()->getLocale() === 'bsy' ? 'bg-white text-orange-600 shadow-sm' : 'text-stone-500 hover:text-stone-700' }}">
                            {{ __('nav.locale_bsy') }}
                        </a>
                        <a href="{{ route('locale.switch', 'en') }}"
                           class="px-2.5 py-1 rounded-full transition-colors {{ app()->getLocale() === 'en' ? 'bg-white text-orange-600 shadow-sm' : 'text-stone-500 hover:text-stone-700' }}">
                            {{ __('nav.locale_en') }}
                        </a>
                    </div>

                    {{-- Mobile menu toggle --}}
                    <button @click="mobileOpen = !mobileOpen"
                            aria-label="{{ __('nav.toggle_menu') }}"
                            :aria-expanded="mobileOpen.toString()"
                            class="md:hidden p-2 rounded-lg text-stone-500 hover:bg-stone-100 transition-colors">
                        <svg x-show="!mobileOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg x-show="mobileOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Menu --}}
        <div x-show="mobileOpen" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="md:hidden border-t border-stone-100 bg-white px-4 py-3 space-y-1">
            <a href="{{ route('catalog') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('catalog') ? 'bg-orange-50 text-orange-700 font-semibold' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                {{ __('nav.products') }}
            </a>
            <a href="{{ route('marketplace.map') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('marketplace.map') ? 'bg-orange-50 text-orange-700 font-semibold' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ __('nav.map') }}
            </a>
            <a href="{{ route('harvest.calendar') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->routeIs('harvest.calendar') ? 'bg-orange-50 text-orange-700 font-semibold' : 'text-stone-700 hover:bg-orange-50 hover:text-orange-700' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {{ __('nav.footer_harvest_calendar') }}
            </a>

            {{-- Language toggle --}}
            <div class="flex items-center gap-2 px-3 pt-2">
                <a href="{{ route('locale.switch', 'bsy') }}"
                   class="flex-1 text-center py-2 rounded-xl text-sm font-semibold transition-colors {{ app()->getLocale() === 'bsy' ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-600' }}">
                    {{ __('nav.locale_bsy') }}
                </a>
                <a href="{{ route('locale.switch', 'en') }}"
                   class="flex-1 text-center py-2 rounded-xl text-sm font-semibold transition-colors {{ app()->getLocale() === 'en' ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-600' }}">
                    {{ __('nav.locale_en') }}
                </a>
            </div>
        </div>
    </nav>

    {{-- Extra bottom padding only for buyers, who get the fixed bottom app
         nav below (mobile/tablet only — matches its lg:hidden) — otherwise
         that bar would sit on top of the last bit of page content. --}}
    <main class="min-h-screen @auth @if(auth()->user()->isBuyer() && ! auth()->user()->isRider()) pb-20 lg:pb-0 @endif @endauth">
        {{ $slot }}
    </main>

    <footer class="bg-stone-900 text-stone-400 pt-14 pb-8 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-10 mb-12">

                {{-- Brand --}}
                <div class="sm:col-span-2 lg:col-span-1">
                    <div class="flex items-center gap-2.5 mb-3">
                        @if($site->logo_path)
                            <img src="{{ $site->logoUrl() }}" alt="{{ $site->site_name }}" class="h-8 w-8 rounded-full object-cover shrink-0" loading="lazy" decoding="async"
                                 onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                            <div hidden class="flex items-center gap-2.5">
                                <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                </div>
                                <p class="text-base font-bold text-white">{{ $site->site_name }}</p>
                            </div>
                        @else
                            <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            </div>
                            <p class="text-base font-bold text-white">{{ $site->site_name }}</p>
                        @endif
                    </div>
                    <p class="text-sm text-stone-500 leading-relaxed">{{ __('nav.footer_tagline') }}</p>
                </div>

                {{-- Marketplace --}}
                <div>
                    <p class="text-stone-300 text-xs uppercase font-bold tracking-widest mb-4">{{ __('nav.footer_marketplace') }}</p>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ route('catalog') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_browse_products') }}</a></li>
                        <li><a href="{{ route('marketplace.map') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_barangay_map') }}</a></li>
                        <li><a href="{{ route('harvest.calendar') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_harvest_calendar') }}</a></li>
                    </ul>
                </div>

                {{-- For Sellers --}}
                <div>
                    <p class="text-stone-300 text-xs uppercase font-bold tracking-widest mb-4">{{ __('nav.footer_for_sellers') }}</p>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ route('register.seller') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_join_as_seller') }}</a></li>
                    </ul>
                </div>

                {{-- Account --}}
                <div>
                    <p class="text-stone-300 text-xs uppercase font-bold tracking-widest mb-4">{{ __('nav.footer_account') }}</p>
                    <ul class="space-y-2.5 text-sm">
                        @auth
                            @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
                                <li><a href="{{ route('buyer.dashboard') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_my_dashboard') }}</a></li>
                                <li><a href="{{ route('buyer.orders') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_my_orders') }}</a></li>
                            @endif
                            @if(auth()->user()->isSeller())
                                <li><a href="{{ route('seller.dashboard') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_seller_dashboard') }}</a></li>
                            @endif
                            @if(auth()->user()->isRider())
                                <li><a href="{{ route('rider.dashboard') }}" class="hover:text-orange-400 transition-colors">{{ __('delivery.rider_dashboard') }}</a></li>
                            @endif
                        @else
                            <li><a href="{{ route('login') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_login') }}</a></li>
                            <li><a href="{{ route('register') }}" class="hover:text-orange-400 transition-colors">{{ __('nav.footer_create_account') }}</a></li>
                        @endauth
                    </ul>
                </div>

            </div>
            <div class="border-t border-stone-800 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-stone-600">
                <p>&copy; {{ date('Y') }} {{ $site->site_name }}. {{ __('nav.footer_rights') }}</p>
                <p>
                    {{ $site->footer_text ?: 'Carrascal · Cantilan · Madrid · Carmen · Lanuza, Surigao del Sur' }}
                    @if($site->show_version)
                        <span class="text-stone-700">&middot; v{{ config('app.version') }}</span>
                    @endif
                </p>
            </div>
        </div>
    </footer>

    {{-- Bottom app nav (mobile/tablet only, buyers only) — a Shopee/Lazada-
         style fixed tab bar: Home (dashboard), Products (catalog),
         Notifications (unread seller messages + seller-confirmed orders,
         see BuyerNotifications), My Profile (order tracking). Hidden at
         lg: and up, where the top nav + footer already cover navigation.
         The floating cart/chat buttons below sit at bottom-40/bottom-24
         (160px/96px) — both comfortably above this bar's own 64px height,
         so they don't need repositioning. buyer-cart.blade.php's sticky
         checkout bar is the one thing that DOES need to shift up to clear
         it (its own bottom-16 lg:bottom-0). --}}
    @auth
        @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
            @php $unreadCount = auth()->user()->unreadMessageCount(); @endphp
            <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-stone-200 shadow-[0_-4px_16px_rgba(0,0,0,0.06)]"
                 style="padding-bottom: env(safe-area-inset-bottom);">
                <div class="grid grid-cols-4 h-16">
                    <a href="{{ route('buyer.dashboard') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('buyer.dashboard') ? 'text-orange-600' : 'text-stone-400' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span class="text-[10px] font-semibold">{{ __('buyer.nav_home') }}</span>
                    </a>
                    <a href="{{ route('catalog') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('catalog') || request()->routeIs('products.show') ? 'text-orange-600' : 'text-stone-400' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span class="text-[10px] font-semibold">{{ __('buyer.nav_products') }}</span>
                    </a>
                    <a href="{{ route('buyer.notifications') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('buyer.notifications') || request()->routeIs('messages.*') ? 'text-orange-600' : 'text-stone-400' }}">
                        <span class="relative">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            @if($unreadCount > 0)
                                <span class="absolute -top-1 -right-1.5 min-w-[15px] h-[15px] bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center px-0.5">
                                    {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                                </span>
                            @endif
                        </span>
                        <span class="text-[10px] font-semibold">{{ __('buyer.nav_notifications') }}</span>
                    </a>
                    <a href="{{ route('buyer.orders') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('buyer.orders') || request()->routeIs('buyer.order-detail') ? 'text-orange-600' : 'text-stone-400' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span class="text-[10px] font-semibold">{{ __('buyer.nav_profile') }}</span>
                    </a>
                </div>
            </nav>
        @endif
    @endauth

    {{-- Floating cart button (buyers only) — stacked directly above the FAQ
         Help widget below, same size/shadow/panel style. --}}
    @auth
        @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
            <livewire:cart-badge :floating="true" />
        @endif
    @endauth

    {{-- FAQ Help Widget — rule-based only, no live agent/admin behind it.
         Bottom offset clears the fixed "Proceed to Checkout" bar on the
         buyer cart page; z-40 matches that bar (later in the DOM so it
         paints on top) and stays below modals (z-50) and toasts (z-[200]).
         Same open/close behavior as the floating cart button beside it: on
         a mouse/trackpad, hovering opens the panel automatically; on
         touch, hover doesn't fire, so a tap toggles it instead. --}}
    <div x-data="{ open: false, selected: null, canHover: window.matchMedia('(hover: hover) and (pointer: fine)').matches }"
         @mouseenter="if (canHover) open = true"
         @mouseleave="if (canHover) open = false"
         @click.outside="open = false" @keydown.escape.window="open = false"
         class="fixed bottom-24 right-5 z-40">
        <div x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-4"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95 translate-y-4"
             class="absolute bottom-16 right-0 w-[340px] max-w-[calc(100vw-2.5rem)] max-h-[70vh] bg-white rounded-2xl shadow-2xl border border-stone-200 flex flex-col overflow-hidden origin-bottom-right">

            <div class="shrink-0 bg-orange-600 text-white px-4 py-3.5 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-bold text-sm leading-tight">{{ __('chatbot.panel_title') }}</p>
                    <p class="text-orange-100 text-xs mt-0.5" x-show="!selected">{{ __('chatbot.panel_subtitle') }}</p>
                </div>
                <button @click="open = false" class="shrink-0 text-white/80 hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <div x-show="!selected" class="space-y-3">
                    <p class="text-sm text-stone-500 leading-relaxed">{{ __('chatbot.intro') }}</p>
                    <div class="space-y-1.5">
                        @foreach(__('chatbot.questions') as $key => $question)
                            <button @click="selected = '{{ $key }}'"
                                    class="w-full text-left px-3.5 py-2.5 rounded-xl bg-stone-50 hover:bg-orange-50 hover:text-orange-700 text-sm text-stone-700 font-medium transition-colors">
                                {{ $question }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach(__('chatbot.questions') as $key => $question)
                    <div x-show="selected === '{{ $key }}'" x-cloak class="space-y-3">
                        <div class="bg-orange-600 text-white rounded-2xl rounded-br-sm px-3.5 py-2.5 text-sm ml-auto max-w-[85%] w-fit">
                            {{ $question }}
                        </div>
                        <div class="bg-stone-100 text-stone-700 rounded-2xl rounded-bl-sm px-3.5 py-2.5 text-sm max-w-[90%] leading-relaxed">
                            {{ __('chatbot.answers')[$key] ?? '' }}
                        </div>
                        <button @click="selected = null" class="text-xs font-semibold text-orange-600 hover:text-orange-700 transition-colors">
                            {{ __('chatbot.back_to_questions') }}
                        </button>
                    </div>
                @endforeach
            </div>
        </div>

        <button @click="open = !open"
                class="w-14 h-14 rounded-full bg-orange-600 text-white shadow-lg shadow-orange-600/30 flex items-center justify-center hover:bg-orange-700 active:scale-95 transition-all"
                title="{{ __('chatbot.button_label') }}"
                aria-label="{{ __('chatbot.button_label') }}"
                :aria-expanded="open.toString()">
            <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            <svg x-show="open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    @stack('scripts')
    <script>
        function toastManager() {
            return {
                toasts: [],
                add({ message, type = 'success', icon = null, duration = 3500 }) {
                    const id = Date.now();
                    this.toasts.push({ id, message, type, icon, visible: true });
                    setTimeout(() => this.remove(id), duration);
                },
                remove(id) {
                    const t = this.toasts.find(x => x.id === id);
                    if (t) t.visible = false;
                    setTimeout(() => { this.toasts = this.toasts.filter(x => x.id !== id); }, 300);
                }
            }
        }
        // Fire session flash messages as toasts
        @if(session('status'))
        document.addEventListener('DOMContentLoaded', () => {
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: @json(session('status')), type: 'success' } }));
        });
        @endif
        @if(session('error'))
        document.addEventListener('DOMContentLoaded', () => {
            window.dispatchEvent(new CustomEvent('toast', { detail: { message: @json(session('error')), type: 'error' } }));
        });
        @endif

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/serviceworker.js');
        }
    </script>
</body>
</html>
