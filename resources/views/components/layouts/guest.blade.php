<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Welcome' }} — Smart Market</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @livewireScriptConfig
    <style>
        [x-cloak] { display: none !important; }

        body {
            margin: 0;
            min-height: 100vh;
            background: linear-gradient(135deg, #6b1809 0%, #b83208 55%, #d97706 100%);
            font-family: ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .guest-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1rem;
        }

        .guest-col {
            width: 100%;
            max-width: 440px;
        }

        .guest-card {
            background: #ffffff;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow:
                0 24px 64px rgba(0, 0, 0, 0.40),
                0 4px 16px rgba(0, 0, 0, 0.20);
        }

        .guest-stripe {
            height: 3px;
            background: linear-gradient(90deg, #7f1d1d, #ea580c, #d97706, #0d9488);
        }

        .guest-body {
            padding: 2rem;
        }

        .guest-back {
            display: block;
            text-align: center;
            margin-top: 1.25rem;
            font-size: 0.75rem;
            color: rgba(255,255,255,0.45);
            text-decoration: none;
            transition: color 0.15s;
        }
        .guest-back:hover { color: rgba(255,255,255,0.8); }
    </style>
</head>
<body>

    <div class="guest-wrap">
        <div class="guest-col">

            <div class="guest-card">
                <div class="guest-stripe"></div>
                <div class="guest-body">
                    {{-- Language toggle (Bisaya / English), remembered in session --}}
                    <div class="flex justify-end mb-4">
                        <div class="flex items-center bg-stone-100 rounded-full p-0.5 text-xs font-semibold">
                            <a href="{{ route('locale.switch', 'bsy') }}"
                               class="px-2.5 py-1 rounded-full transition-colors {{ app()->getLocale() === 'bsy' ? 'bg-white text-orange-600 shadow-sm' : 'text-stone-500 hover:text-stone-700' }}">
                                {{ __('nav.locale_bsy') }}
                            </a>
                            <a href="{{ route('locale.switch', 'en') }}"
                               class="px-2.5 py-1 rounded-full transition-colors {{ app()->getLocale() === 'en' ? 'bg-white text-orange-600 shadow-sm' : 'text-stone-500 hover:text-stone-700' }}">
                                {{ __('nav.locale_en') }}
                            </a>
                        </div>
                    </div>

                    {{ $slot }}
                </div>
            </div>

            <a href="{{ route('home') }}" class="guest-back">{{ __('nav.back_to_site') }}</a>

        </div>
    </div>


</body>
</html>
