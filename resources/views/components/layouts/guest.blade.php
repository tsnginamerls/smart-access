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
                    {{-- No language toggle here: the language is picked from the
                         storefront's ☰ menu (or Settings) and follows the visitor
                         onto these pages via SetLocale. --}}
                    {{ $slot }}
                </div>
            </div>

            <a href="{{ route('home') }}" class="guest-back">{{ __('nav.back_to_site') }}</a>

        </div>
    </div>


    @include('partials.pin-map-script')
</body>
</html>
