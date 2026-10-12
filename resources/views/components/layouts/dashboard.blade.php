@php
    $site = \App\Models\SiteSetting::current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} — {{ $site->site_name }}</title>
    @include('partials.app-icons')
    <style>[x-cloak]{display:none!important}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @livewireScriptConfig
    @stack('head')
</head>
<body class="h-full bg-stone-50 font-sans antialiased">

{{-- Page-navigation loading overlay — admin pages are plain full page loads
     (not wire:navigate SPA-style), so without this a slow response just
     looks like a blank-white "glitch" between clicking a nav link and the
     next page appearing. Shown the instant a real navigation link is
     clicked; a fresh page load always starts with it hidden again. --}}
<div id="page-loading-overlay" class="fixed inset-0 bg-stone-900/30 backdrop-blur-[2px] z-[300] hidden items-center justify-center">
    <div class="bg-white rounded-2xl px-6 py-5 shadow-xl flex flex-col items-center gap-3">
        <svg class="animate-spin w-8 h-8 text-orange-600" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
        <p class="text-xs font-semibold text-stone-500">Loading…</p>
    </div>
</div>

{{-- Toast --}}
<div x-data="toastManager()" @toast.window="add($event.detail)"
     class="fixed top-4 right-4 z-[200] flex flex-col gap-2 pointer-events-none">
    <template x-for="t in toasts" :key="t.id">
        <div x-show="t.visible"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 scale-95"
             :class="{
                'bg-emerald-600': t.type==='success',
                'bg-red-600':     t.type==='error',
                'bg-blue-600':    t.type==='info',
                'bg-orange-500':  t.type==='warning'
             }"
             class="pointer-events-auto flex items-center gap-3 text-white text-sm font-medium px-4 py-3 rounded-xl shadow-xl min-w-[260px] max-w-sm">
            <span x-text="t.type==='success'?'✓':t.type==='error'?'✕':'ℹ'" class="font-bold shrink-0"></span>
            <span x-text="t.message" class="flex-1 leading-snug"></span>
            <button @click="remove(t.id)" class="shrink-0 opacity-60 hover:opacity-100 transition-opacity text-lg leading-none">×</button>
        </div>
    </template>
</div>

<div class="flex h-full" x-data="{ sidebarOpen: false }">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-black/40 backdrop-blur-sm z-40 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside x-cloak
           :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-50 w-60 bg-stone-900 flex flex-col transition-transform duration-300 lg:relative lg:translate-x-0 lg:flex">

        {{-- Brand --}}
        <div class="h-14 px-4 flex items-center justify-between border-b border-stone-800 shrink-0">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0">
                @if($site->logo_path)
                    <img loading="lazy" decoding="async" src="{{ $site->logoUrl() }}" alt="{{ $site->site_name }}" class="h-7 w-7 rounded-full object-cover shrink-0"
                         onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                    <div hidden class="w-7 h-7 bg-orange-500 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </div>
                @elseif(file_exists(public_path('images/logo.png')))
                    <img loading="lazy" decoding="async" src="{{ asset('images/logo.png') }}" alt="{{ $site->site_name }}" class="h-8 w-8 rounded-full object-cover shrink-0 border border-orange-200 bg-white">
                @else
                    <div class="w-7 h-7 bg-orange-500 rounded-lg flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </div>
                @endif
                <div class="min-w-0">
                    <p class="text-sm font-bold text-white leading-none tracking-tight">{{ $site->site_name }}</p>
                    <p class="text-[9px] text-stone-600 leading-none mt-0.5 uppercase tracking-widest">Admin Panel</p>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden p-1.5 text-stone-500 hover:text-white transition-colors rounded-lg hover:bg-stone-800">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        {{-- Profile section --}}
        @php
            $authUser   = auth()->user();
            $sellerObj  = ($authUser->role === 'seller') ? ($authUser->seller ?? null) : null;
            $profilePhoto = $sellerObj?->profile_photo
                            ?? ($authUser->avatar ?? null);
        @endphp
        <div class="px-4 py-4 border-b border-stone-800 shrink-0">
            <div class="flex items-center gap-3">
                {{-- Avatar --}}
                @if($profilePhoto)
                    <img loading="lazy" decoding="async" src="{{ storage_url($profilePhoto) }}"
                         alt="{{ $authUser->name }}"
                         class="w-12 h-12 rounded-full object-cover ring-2 ring-orange-500 shrink-0">
                @else
                    <div class="w-12 h-12 rounded-full bg-stone-700 ring-2 ring-stone-600 flex items-center justify-center shrink-0">
                        {{-- Facebook-style default silhouette --}}
                        <svg class="w-8 h-8 text-stone-400" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                        </svg>
                    </div>
                @endif
                {{-- Name + role/business --}}
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-bold text-white leading-tight truncate">{{ $authUser->name }}</p>
                    <p class="text-xs text-stone-400 leading-tight mt-0.5 truncate">
                        {{ $sellerObj?->business_name
                            ?? $authUser->email
                            ?? $authUser->phone }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Role chip --}}
        <div class="px-4 pt-3 pb-1.5 shrink-0">
            <span class="inline-flex items-center gap-1.5 text-[9px] font-bold uppercase tracking-[0.15em] text-orange-400 bg-orange-500/10 border border-orange-500/20 rounded-md px-2 py-1">
                <svg class="w-1.5 h-1.5 fill-current" viewBox="0 0 6 6"><circle cx="3" cy="3" r="3"/></svg>
                {{ $authUser->roleLabel() }}
            </span>
        </div>

        {{-- Nav label --}}
        <div class="px-4 pb-1.5 shrink-0">
            <p class="text-[9px] font-bold uppercase tracking-[0.18em] text-stone-600">Navigation</p>
        </div>

        {{-- Nav links --}}
        <nav class="flex-1 px-3 pb-4 space-y-0.5 overflow-y-auto scrollbar-hidden">
            {{ $sidebar ?? '' }}
        </nav>

        {{-- User footer --}}
        <div class="p-3 border-t border-stone-800 shrink-0">
            <div class="flex items-center gap-2.5 p-2 rounded-xl hover:bg-stone-800 transition-colors">
                @if($profilePhoto)
                    <img loading="lazy" decoding="async" src="{{ storage_url($profilePhoto) }}"
                         alt="{{ $authUser->name }}"
                         class="w-7 h-7 rounded-lg object-cover shrink-0">
                @else
                    <div class="w-7 h-7 rounded-lg bg-stone-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-stone-400" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                        </svg>
                    </div>
                @endif
                <div class="flex-1 min-w-0">
                    <p class="text-xs font-semibold text-stone-200 truncate leading-none">{{ $authUser->name }}</p>
                    <p class="text-[10px] text-stone-500 truncate leading-none mt-0.5">{{ $authUser->email ?? $authUser->phone }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button title="Sign out" class="p-1.5 text-stone-600 hover:text-red-400 transition-colors rounded-lg hover:bg-stone-900">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>
            <a href="{{ route('home') }}" class="flex items-center gap-2 px-2 py-1.5 mt-1 text-[11px] text-stone-600 hover:text-stone-300 transition-colors rounded-lg hover:bg-stone-800">
                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                {{ __('nav.back_to_storefront') }}
            </a>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        {{-- Topbar --}}
        {{-- Language is chosen in each role's Settings (x-language-card), not
             here, so the bar stays uncluttered and the title has room. --}}
        <header class="h-14 bg-white border-b border-stone-200 px-5 flex items-center gap-4 shrink-0">
            @if($authUser->isSeller())
                {{-- Phones/tablets: same shape as the buyer's top bar — logo on
                     the left, Messages + ☰ on the right (☰ opens the sidebar
                     drawer). Desktop keeps the title bar below. --}}
                <a href="{{ route('seller.dashboard') }}" class="lg:hidden flex items-center gap-2 min-w-0 flex-1">
                    @if($site->logo_path)
                        <img loading="lazy" decoding="async" src="{{ $site->logoUrl() }}" alt="" class="h-8 w-8 rounded-full object-cover shrink-0"
                             onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                        <div hidden class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </div>
                    @elseif(file_exists(public_path('images/logo.png')))
                        <img loading="lazy" decoding="async" src="{{ asset('images/logo.png') }}" alt="" class="h-9 w-9 rounded-full object-cover shrink-0 border border-orange-200 bg-white">
                    @else
                        <div class="w-8 h-8 bg-orange-600 rounded-lg flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </div>
                    @endif
                    <span class="min-w-0 truncate text-base font-bold text-stone-800">{{ $site->site_name }}</span>
                </a>
                @php $topbarUnread = $authUser->unreadMessageCount(); @endphp
                <a href="{{ route('messages.index') }}" aria-label="{{ __('seller.hub_messages') }}" title="{{ __('seller.hub_messages') }}"
                   class="lg:hidden relative p-2 rounded-lg text-stone-500 hover:text-orange-600 hover:bg-orange-50 transition-colors shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    @if($topbarUnread > 0)
                        <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center px-1">{{ $topbarUnread > 9 ? '9+' : $topbarUnread }}</span>
                    @endif
                </a>
                <button @click="sidebarOpen = true" aria-label="{{ __('nav.toggle_menu') }}"
                        class="lg:hidden -mr-1 p-2 text-stone-500 hover:text-stone-700 rounded-lg hover:bg-stone-100 transition-colors shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            @else
                <button @click="sidebarOpen = true" aria-label="{{ __('nav.toggle_menu') }}"
                        class="lg:hidden p-1.5 text-stone-400 hover:text-stone-600 rounded-lg hover:bg-stone-100 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            @endif
            {{-- Heading takes the remaining width and stays on one line ("…"
                 when too long) — headings come from many views, so the inner
                 h1/p are truncated here rather than in each view. --}}
            @if(isset($heading))
                <div class="min-w-0 flex-1 truncate [&_h1]:truncate [&_p]:truncate {{ $authUser->isSeller() ? 'hidden lg:block' : '' }}">{{ $heading }}</div>
            @else
                <div class="flex-1 {{ $authUser->isSeller() ? 'hidden lg:block' : '' }}"></div>
            @endif
            <div class="{{ $authUser->isSeller() ? 'hidden lg:flex' : 'flex' }} items-center gap-3 shrink-0">
                <span class="hidden sm:inline text-xs text-stone-400">{{ now()->format('M d, Y') }}</span>
                <div class="hidden sm:block h-3.5 w-px bg-stone-200"></div>
                <a href="{{ route('home') }}" aria-label="{{ __('nav.storefront') }}" title="{{ __('nav.storefront') }}"
                   class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-stone-800 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="hidden sm:inline">{{ __('nav.storefront') }}</span>
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-5 sm:p-6 @if($authUser->isSeller()) pb-[calc(6rem+env(safe-area-inset-bottom))] lg:pb-6 @endif">
            {{-- Capped so stat grids/tables don't stretch into unreadably wide
                 columns on a 27"+ monitor — buyer-facing pages already do this
                 (max-w-7xl), the dashboard shell was the one place missing it. --}}
            <div class="max-w-[1600px] mx-auto">
                {{ $slot }}
            </div>
        </main>

        {{-- Bottom app nav (mobile/tablet only, sellers only) — mirrors the
             buyer bottom nav in layouts.app: Home (dashboard), Products
             (inventory), Notifications (new orders + unread buyer messages
             + low-stock alerts, see SellerNotifications), My Profile (the
             seller profile hub — seller/profile.blade.php — whose order-status
             shortcuts keep Orders one tap away, same as the buyer's hub).
             Hidden at lg: and up, where the sidebar already covers
             navigation. --}}
        @if($authUser->isSeller())
            @php
                $sellerBadge = \App\Models\OrderItem::where('seller_id', $authUser->seller->id)->where('seller_status', 'pending')->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled'))->count()
                    + $authUser->unreadMessageCount();
            @endphp
            <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-stone-200 shadow-[0_-4px_16px_rgba(0,0,0,0.06)]"
                 style="padding-bottom: env(safe-area-inset-bottom);">
                <div class="grid grid-cols-4 h-16">
                    <a href="{{ route('seller.dashboard') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('seller.dashboard') ? 'text-orange-600' : 'text-stone-400' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span class="text-[10px] font-semibold">{{ __('seller.nav_home') }}</span>
                    </a>
                    <a href="{{ route('seller.products') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('seller.products') || request()->routeIs('seller.products.*') ? 'text-orange-600' : 'text-stone-400' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span class="text-[10px] font-semibold">{{ __('seller.nav_products') }}</span>
                    </a>
                    <a href="{{ route('seller.notifications') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('seller.notifications') ? 'text-orange-600' : 'text-stone-400' }}">
                        <span class="relative">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            @if($sellerBadge > 0)
                                <span class="absolute -top-1 -right-1.5 min-w-[15px] h-[15px] bg-red-500 text-white text-[9px] font-bold rounded-full flex items-center justify-center px-0.5">
                                    {{ $sellerBadge > 9 ? '9+' : $sellerBadge }}
                                </span>
                            @endif
                        </span>
                        <span class="text-[10px] font-semibold">{{ __('seller.nav_notifications') }}</span>
                    </a>
                    <a href="{{ route('seller.profile') }}"
                       class="flex flex-col items-center justify-center gap-1 transition-colors {{ request()->routeIs('seller.profile') ? 'text-orange-600' : 'text-stone-400' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span class="text-[10px] font-semibold">{{ __('seller.nav_profile') }}</span>
                    </a>
                </div>
            </nav>
        @endif
    </div>
</div>

@stack('scripts')
<script>
function toastManager() {
    return {
        toasts: [],
        add({ message, type = 'success', duration = 3500 }) {
            const id = Date.now();
            this.toasts.push({ id, message, type, visible: true });
            setTimeout(() => this.remove(id), duration);
        },
        remove(id) {
            const t = this.toasts.find(x => x.id === id);
            if (t) t.visible = false;
            setTimeout(() => { this.toasts = this.toasts.filter(x => x.id !== id); }, 300);
        }
    }
}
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

// Show the loading overlay the instant a real navigation link is clicked —
// skip anything Livewire's own wire:navigate handles itself (sidebar links),
// new-tab clicks, and non-navigating hrefs. wire:navigate links get the same
// centered overlay via the livewire:navigate/livewire:navigated events below
// instead of Livewire's default thin top progress bar, so every navigation
// in the admin panel looks and feels the same.
(function () {
    const overlay = document.getElementById('page-loading-overlay');
    const show = () => { overlay.classList.remove('hidden'); overlay.classList.add('flex'); };
    const hide = () => { overlay.classList.add('hidden'); overlay.classList.remove('flex'); };

    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');
        if (!link) return;
        if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (link.target === '_blank' || link.hasAttribute('download')) return;
        if ([...link.attributes].some(attr => attr.name.startsWith('wire:'))) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

        show();
    });

    // Only plain (page-navigating) forms show the overlay. Livewire forms
    // (any wire: attribute) don't navigate when validation fails, so the
    // overlay would never be hidden; they have their own wire:loading states.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if ([...form.attributes].some(a => a.name.startsWith('wire:'))) return;
        show();
    });

    // wire:navigate lifecycle — fired for the sidebar links above.
    document.addEventListener('livewire:navigate', show);
    document.addEventListener('livewire:navigated', hide);

    // Back/forward-cache restores can leave it stuck showing — always reset on show.
    window.addEventListener('pageshow', hide);
})();
</script>
</body>
</html>
