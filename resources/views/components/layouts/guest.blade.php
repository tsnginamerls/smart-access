<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Welcome' }} — Smart Market</title>
    @include('partials.app-icons')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @livewireScriptConfig
    <style>[x-cloak] { display: none !important; }</style>
</head>
<body class="min-h-full bg-stone-50 text-stone-900 antialiased">
<x-offline-banner />

    {{-- Sign in / register / password / 2FA pages. Phones: the market photo is
         a banner with the logo and the form slides up over it like an app
         sheet. Desktop: a split screen — the photo panel (headline, trust
         points, towns) stays put on the left while the form scrolls on the
         right. No language toggle here: the language is picked from the
         storefront's ☰ menu (or Settings) and follows the visitor via SetLocale. --}}
    <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">

        <aside class="relative overflow-hidden h-56 sm:h-64 lg:h-screen lg:sticky lg:top-0">
            {{-- WebP (84 KB on phones) instead of the 2.7 MB PNG; JPEG for old browsers. --}}
            <picture>
                <source type="image/webp" sizes="(min-width: 1024px) 50vw, 100vw"
                        srcset="{{ asset('images/hero-bg-960.webp') }} 960w, {{ asset('images/hero-bg-1920.webp') }} 1920w">
                <img src="{{ asset('images/hero-bg.jpg') }}" alt="" aria-hidden="true" width="1920" height="1080"
                     class="absolute inset-0 h-full w-full object-cover" fetchpriority="high" decoding="async">
            </picture>
            <div class="absolute inset-0" aria-hidden="true"
                 style="background: linear-gradient(160deg, rgba(67,20,7,.55) 0%, rgba(67,20,7,.72) 45%, rgba(40,10,3,.92) 100%);"></div>

            <div class="relative flex h-full flex-col justify-between p-5 sm:p-8 lg:p-12 text-white">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3 self-start rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70">
                    <x-brand-logo size="h-11 w-11 lg:h-12 lg:w-12" class="ring-2 ring-white/70" />
                    <span>
                        <span class="block text-lg font-bold leading-tight">Smart Market</span>
                        <span class="block text-xs text-white/75">Carcanmadcarlan · Surigao del Sur</span>
                    </span>
                </a>

                {{-- Phones: one short line over the photo --}}
                <p class="lg:hidden pb-6 text-sm font-medium leading-snug text-white/90 max-w-xs">{{ __('auth.hero_title') }}</p>

                {{-- Desktop: headline, why trust us, the five towns --}}
                <div class="hidden lg:block max-w-lg">
                    <h2 class="text-4xl font-bold leading-tight tracking-tight">{{ __('auth.hero_title') }}</h2>
                    <p class="mt-4 text-base leading-relaxed text-white/80">{{ __('auth.hero_sub') }}</p>

                    <ul class="mt-8 space-y-3">
                        @foreach(['hero_point_verified', 'hero_point_towns', 'hero_point_secure'] as $point)
                            <li class="flex items-center gap-3 text-sm font-medium">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white/15 ring-1 ring-white/30" aria-hidden="true">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                {{ __('auth.' . $point) }}
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-10 flex flex-wrap gap-2">
                        @foreach(\App\Models\Seller::MUNICIPALITIES as $town)
                            <span class="rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/90 ring-1 ring-white/25">📍 {{ $town }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </aside>

        <main class="relative -mt-6 rounded-t-3xl bg-stone-50 px-4 pt-6 pb-10 sm:px-6 lg:mt-0 lg:flex lg:items-center lg:justify-center lg:rounded-none lg:px-12 lg:py-12"
              style="padding-bottom: max(2.5rem, env(safe-area-inset-bottom));">
            <div class="mx-auto w-full max-w-md">
                <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
                    {{ $slot }}
                </div>

                <a href="{{ route('home') }}" class="mt-5 flex min-h-[44px] items-center justify-center text-sm font-medium text-stone-500 transition-colors hover:text-brand-600">
                    {{ __('nav.back_to_site') }}
                </a>
                <p class="mt-1 text-center text-[11px] text-stone-400">© {{ date('Y') }} Smart Market · Carcanmadcarlan, Surigao del Sur</p>
            </div>
        </main>
    </div>

    @include('partials.pin-map-script')
</body>
</html>
