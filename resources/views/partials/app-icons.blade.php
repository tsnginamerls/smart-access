{{-- Browser-tab icon: the SariLikha emblem in a circle, same as the header
     logo. Every logo/icon file is built from resources/brand/sarilikha-logo.png
     by resources/brand/build-icons.py; brand_asset() adds a version tag so a
     new logo shows up at once instead of after the 7-day static cache. --}}
<meta name="theme-color" content="#f4891a">
<link rel="manifest" href="/manifest.json">
<link rel="icon" type="image/png" sizes="32x32" href="{{ brand_asset('images/icons/favicon-32x32.png') }}">
<link rel="icon" type="image/png" sizes="96x96" href="{{ brand_asset('images/icons/favicon-96x96.png') }}">
<link rel="icon" href="{{ brand_asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
<link rel="apple-touch-icon" href="{{ brand_asset('images/icons/icon-192x192.png') }}">
