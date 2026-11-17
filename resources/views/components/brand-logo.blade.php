@props(['size' => 'h-9 w-9'])

@php
    // The site logo, round like the header's: the admin-uploaded logo when
    // there is one (Admin → Settings), else the bundled images/logo.png.
    $fallback = brand_asset('images/logo.png');
    $site = \App\Models\SiteSetting::current();
    $src = $site?->logo_path ? $site->logoUrl() : $fallback;
@endphp

<img src="{{ $src }}" alt="{{ $site?->site_name ?? 'SariLikha' }}"
     onerror="this.onerror=null; this.src='{{ $fallback }}';"
     {{ $attributes->merge(['class' => "{$size} rounded-full object-cover shrink-0 border border-brand-200 bg-white"]) }}>
