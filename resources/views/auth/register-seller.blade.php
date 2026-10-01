@php
    $site = \App\Models\SiteSetting::current();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('auth.become_a_seller') }} — {{ $site->site_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css">
    <style>
        [x-cloak] { display: none !important; }
        /* Hide Edge/IE native password reveal button to avoid duplicate eye icon */
        input[type="password"]::-ms-reveal { display: none; }
        /* Fix Leaflet z-index inside our page */
        .leaflet-container { z-index: 0; border-radius: 12px; }
        .leaflet-control-layers { font-size: 13px; }
    </style>
</head>
<body class="bg-stone-100 font-sans antialiased min-h-screen">

{{-- Sticky top bar --}}
<header class="bg-white border-b border-stone-200 px-4 py-3 sticky top-0 z-50 shadow-sm">
    <div class="max-w-2xl mx-auto flex items-center justify-between">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
            @if($site->logo_path)
                <img src="{{ $site->logoUrl() }}" alt="{{ $site->site_name }}" class="h-8 w-8 rounded-full object-cover shrink-0"
                     onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                <div hidden class="w-8 h-8 bg-orange-600 rounded-xl flex items-center justify-center shadow-sm">
                    <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
            @else
                @if(file_exists(public_path('images/logo.png')) || file_exists(public_path('images/logo.svg')))
                    <img src="{{ asset(file_exists(public_path('images/logo.svg')) ? 'images/logo.svg' : 'images/logo.png') }}"
                         alt="{{ $site->site_name }}" class="h-8 w-auto object-contain">
                @else
                    <div class="w-8 h-8 bg-orange-600 rounded-xl flex items-center justify-center shadow-sm">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </div>
                    <span class="font-bold text-stone-800 text-base">{{ $site->site_name }}</span>
                @endif
            @endif
        </a>
        <div class="flex items-center gap-3">
            {{-- Language toggle (Bisaya / English), remembered in session --}}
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
            <a href="{{ route('login') }}"
               class="inline-flex items-center gap-1.5 text-sm font-medium text-stone-500 hover:text-orange-600 transition-colors">
                {{ __('auth.already_registered') }}
                <span class="text-orange-600 font-bold">{{ __('auth.sign_in_arrow') }}</span>
            </a>
        </div>
    </div>
</header>

<div class="max-w-2xl mx-auto px-4 pt-8 pb-20">

    {{-- Page heading --}}
    <div class="text-center mb-8">
        <span class="inline-flex items-center gap-1.5 bg-green-100 text-green-700 border border-green-200 text-xs font-semibold px-3 py-1.5 rounded-full mb-4">
            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            {{ __('auth.lgu_badge') }}
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 tracking-tight mb-2">{{ __('auth.become_a_seller') }}</h1>
        <p class="text-stone-500 text-sm max-w-sm mx-auto">
            {{ __('auth.seller_subtitle') }}
        </p>
    </div>

    {{-- Progress tracker --}}
    <div class="mb-8 select-none">
        {{-- Circles row: one full-width line behind all three circles --}}
        <div class="relative flex items-center justify-between mb-3">
            {{-- Single continuous line behind the circles --}}
            <div class="absolute inset-x-0 top-1/2 -translate-y-1/2 h-1.5 bg-orange-400 rounded-full"></div>
            {{-- Circle 1 --}}
            <div class="relative z-10 w-11 h-11 rounded-full bg-orange-600 text-white font-extrabold text-base flex items-center justify-center shadow-md shadow-orange-300 ring-4 ring-orange-100">1</div>
            {{-- Circle 2 --}}
            <div class="relative z-10 w-11 h-11 rounded-full bg-orange-600 text-white font-extrabold text-base flex items-center justify-center shadow-md shadow-orange-300 ring-4 ring-orange-100">2</div>
            {{-- Circle 3 --}}
            <div class="relative z-10 w-11 h-11 rounded-full bg-orange-600 text-white font-extrabold text-base flex items-center justify-center shadow-md shadow-orange-300 ring-4 ring-orange-100">3</div>
        </div>
        {{-- Labels row: aligned under each circle --}}
        <div class="flex items-center justify-between">
            <span class="w-11 text-center text-xs font-bold text-orange-600 uppercase tracking-wide">{{ __('auth.step_account') }}</span>
            <span class="w-11 text-center text-xs font-bold text-orange-600 uppercase tracking-wide">{{ __('auth.step_business') }}</span>
            <span class="w-11 text-center text-xs font-bold text-orange-600 uppercase tracking-wide">{{ __('auth.step_location') }}</span>
        </div>
    </div>

    {{-- Validation errors --}}
    @if($errors->any())
        <div class="bg-red-50 border border-red-300 rounded-2xl p-4 mb-6 flex gap-3">
            <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <div class="text-sm text-red-700">
                <p class="font-bold mb-1">{{ __('auth.fix_errors') }}</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════
         THE FORM — single Alpine component handles map + passwords
    ═══════════════════════════════════════════════════════════════ --}}
    <form method="POST" action="{{ route('register.seller.post') }}" enctype="multipart/form-data" x-data="sellerReg()">
        @csrf

        {{-- ─────────────────────────────────────
             SECTION 1 · Account Information
        ───────────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm mb-4 overflow-hidden">

            {{-- Section header --}}
            <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-gradient-to-r from-orange-600 to-orange-500">
                <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-white text-sm">{{ __('auth.section1_title') }}</h2>
                    <p class="text-orange-200 text-xs">{{ __('auth.section1_sub') }}</p>
                </div>
                <span class="bg-white text-orange-600 text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">{{ __('auth.step1of3') }}</span>
            </div>

            <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">

                {{-- Profile Photo --}}
                <div class="sm:col-span-2 flex flex-col items-center gap-3 pb-5 border-b border-stone-100">
                    <div style="position:relative;width:112px;height:112px;margin:0 auto;">
                        <label style="display:block;width:112px;height:112px;cursor:pointer;">
                            <div id="sav-circle"
                                 style="width:112px;height:112px;border-radius:50%;overflow:hidden;position:relative;border:2px dashed #d6d3d1;background:#fafaf9;transition:border 0.2s,box-shadow 0.2s;">
                                <img id="sav-img" alt=""
                                     style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                                <div id="sav-placeholder"
                                     style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                                    <svg style="width:44px;height:44px;color:#d6d3d1;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </div>
                                <div id="sav-overlay"
                                     style="display:none;position:absolute;inset:0;background:rgba(0,0,0,0.45);align-items:center;justify-content:center;flex-direction:column;gap:3px;">
                                    <svg style="width:18px;height:18px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span style="color:white;font-size:10px;font-weight:700;letter-spacing:0.06em;">CHANGE</span>
                                </div>
                            </div>
                            <input type="file" name="avatar" accept="image/*" class="sr-only"
                                   onchange="savPreview(this)">
                        </label>
                        <div style="position:absolute;bottom:2px;right:2px;width:30px;height:30px;background:#ea580c;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(234,88,12,0.4);border:2px solid white;pointer-events:none;z-index:1;">
                            <svg style="width:14px;height:14px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                    </div>
                    <div style="text-align:center;">
                        <p id="sav-hint" style="font-size:12px;color:#a8a29e;">{{ __('auth.profile_photo_label') }} <span style="color:#c4b5a4;">{{ __('auth.profile_photo_optional') }}</span></p>
                        <p id="sav-name" style="display:none;font-size:12px;color:#ea580c;font-weight:600;margin-top:2px;"></p>
                    </div>
                    @error('avatar') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Full Name --}}
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.full_name_label') }} <span class="text-orange-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <input name="name" type="text" value="{{ old('name') }}" required autofocus
                               placeholder="e.g. Maria Reyes Santos"
                               class="w-full border {{ $errors->has('name') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                    </div>
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Phone --}}
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.phone_number_label') }} <span class="text-orange-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        </div>
                        <input name="phone" type="tel" placeholder="09xxxxxxxxx" value="{{ old('phone') }}" required
                               class="w-full border {{ $errors->has('phone') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                    </div>
                    <p class="mt-1.5 text-xs text-stone-400">{{ __('auth.sms_alert_hint') }}</p>
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Email (optional) --}}
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.email_optional') }} <span class="text-stone-400 font-normal normal-case">{{ __('auth.optional') }}</span>
                    </label>
                    <div class="relative">
                        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <input name="email" type="email" placeholder="your@email.com" value="{{ old('email') }}"
                               class="w-full border {{ $errors->has('email') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                    </div>
                    <p class="mt-1.5 text-xs text-stone-400">{{ __('auth.registration_email_hint') }}</p>
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Password --}}
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.password_label') }} <span class="text-orange-500">*</span>
                    </label>
                    {{-- Flex wrapper owns the border — eye button always stays inside --}}
                    <div class="flex items-center rounded-xl border transition-all
                                {{ $errors->has('password') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }}
                                focus-within:ring-2 focus-within:ring-orange-400 focus-within:border-transparent">
                        <span class="pl-3.5 shrink-0 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <input id="seller-pass" name="password" type="password"
                               x-model="password" required placeholder="Minimum 8 characters, with a number and a symbol"
                               class="flex-1 min-w-0 px-3 py-3 text-base bg-transparent focus:outline-none placeholder:text-stone-300">
                        <button type="button" onclick="sellerTogglePass('seller-pass','sp-eye-open','sp-eye-slash')"
                                class="pr-3.5 pl-2 shrink-0 text-stone-400 hover:text-orange-500 transition-colors">
                            {{-- Open eye: shown by default (password hidden) --}}
                            <svg id="sp-eye-open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            {{-- Slashed eye: hidden by default, shown when password is revealed --}}
                            <svg id="sp-eye-slash" class="w-5 h-5" style="display:none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                    {{-- Strength bar --}}
                    <div x-show="password.length > 0" class="mt-2 space-y-1">
                        <div class="flex gap-1 h-1.5">
                            <div class="flex-1 rounded-full transition-colors duration-300" :class="strength >= 1 ? strengthColor : 'bg-stone-200'"></div>
                            <div class="flex-1 rounded-full transition-colors duration-300" :class="strength >= 2 ? strengthColor : 'bg-stone-200'"></div>
                            <div class="flex-1 rounded-full transition-colors duration-300" :class="strength >= 3 ? strengthColor : 'bg-stone-200'"></div>
                            <div class="flex-1 rounded-full transition-colors duration-300" :class="strength >= 4 ? strengthColor : 'bg-stone-200'"></div>
                        </div>
                        <p class="text-xs font-medium"
                           :class="{'text-red-500':strength<=1,'text-amber-500':strength===2,'text-blue-500':strength===3,'text-green-600':strength===4}"
                           x-text="strengthLabel"></p>
                    </div>
                    <p class="mt-1.5 text-xs text-stone-400">{{ __('auth.password_requirements_hint') }}</p>
                    @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Confirm Password --}}
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.confirm_password_label') }} <span class="text-orange-500">*</span>
                    </label>
                    <div class="flex items-center rounded-xl border transition-all bg-white focus-within:ring-2 focus-within:ring-orange-400 focus-within:border-transparent"
                         :class="confirm.length > 0 ? (passwordsMatch ? 'border-green-400' : 'border-red-400') : 'border-stone-300'">
                        <span class="pl-3.5 shrink-0 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </span>
                        <input id="seller-confirm" name="password_confirmation" type="password"
                               x-model="confirm" required placeholder="Repeat your password"
                               class="flex-1 min-w-0 px-3 py-3 text-base bg-transparent focus:outline-none placeholder:text-stone-300">
                        <button type="button" onclick="sellerTogglePass('seller-confirm','sc-eye-open','sc-eye-slash')"
                                class="pr-3.5 pl-2 shrink-0 text-stone-400 hover:text-orange-500 transition-colors">
                            {{-- Open eye: shown by default --}}
                            <svg id="sc-eye-open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            {{-- Slashed eye: hidden by default --}}
                            <svg id="sc-eye-slash" class="w-5 h-5" style="display:none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                    <p x-show="confirm.length > 0 && !passwordsMatch" x-cloak class="mt-1.5 text-xs text-red-500 font-medium flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        {{ __('auth.pw_mismatch') }}
                    </p>
                    <p x-show="passwordsMatch" x-cloak class="mt-1.5 text-xs text-green-600 font-medium flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        {{ __('auth.pw_match') }}
                    </p>
                </div>

            </div>
        </div>

        {{-- ─────────────────────────────────────
             SECTION 2 · Business Details
        ───────────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm mb-4 overflow-hidden">

            <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-gradient-to-r from-orange-600 to-orange-500">
                <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-white text-sm">{{ __('auth.section2_title') }}</h2>
                    <p class="text-orange-200 text-xs">{{ __('auth.section2_sub') }}</p>
                </div>
                <span class="bg-white text-orange-600 text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">{{ __('auth.step2of3') }}</span>
            </div>

            <div class="p-5 space-y-4">

                {{-- Business name --}}
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.business_name_label') }} <span class="text-orange-500">*</span>
                    </label>
                    <div class="relative">
                        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                        </div>
                        <input name="business_name" type="text" value="{{ old('business_name') }}" required
                               placeholder="e.g. Maria's Native Delicacies"
                               class="w-full border {{ $errors->has('business_name') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                    </div>
                    <p class="mt-1.5 text-xs text-stone-400">{{ __('auth.business_name_hint') }}</p>
                    @error('business_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Bio --}}
                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        {{ __('auth.about_products_label') }} <span class="text-orange-500">*</span>
                    </label>
                    <textarea name="bio" rows="3" required
                              placeholder="Describe what you sell, how it's produced, and what makes your products special…"
                              class="w-full border {{ $errors->has('bio') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all resize-none placeholder:text-stone-300">{{ old('bio') }}</textarea>
                    <p class="mt-1.5 text-xs text-stone-400">{{ __('auth.about_products_hint') }}</p>
                    @error('bio') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Product types hint --}}
                <div class="rounded-xl bg-orange-50 border border-orange-100 p-3.5">
                    <p class="text-xs font-semibold text-orange-700 mb-2">{{ __('auth.popular_products') }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(__('auth.popular_product_list') as $item)
                            <span class="text-xs bg-white border border-orange-200 text-orange-700 px-2.5 py-1 rounded-full font-medium">{{ $item }}</span>
                        @endforeach
                    </div>
                </div>

            </div>
        </div>

        {{-- ─────────────────────────────────────
             SECTION 2b · Accreditation Documents
        ───────────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm mb-4 overflow-hidden">

            <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-gradient-to-r from-emerald-700 to-emerald-600">
                <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-white text-sm">{{ __('auth.section2b_title') }}</h2>
                    <p class="text-emerald-200 text-xs">{{ __('auth.section2b_sub') }}</p>
                </div>
                <span class="bg-white text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">{{ __('auth.optional_badge') }}</span>
            </div>

            <div class="p-5 space-y-4">

                <div class="flex items-start gap-2.5 bg-emerald-50 border border-emerald-100 rounded-xl px-4 py-3">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    <p class="text-xs text-emerald-800 leading-relaxed">
                        {{ __('auth.doc_upload_hint') }}
                    </p>
                </div>

                @foreach([
                    ['name' => 'dti_cert',           'label' => __('auth.doc_dti'),      'key' => 'dti_cert'],
                    ['name' => 'sanitary_permit',    'label' => __('auth.doc_sanitary'), 'key' => 'sanitary_permit'],
                    ['name' => 'barangay_clearance', 'label' => __('auth.doc_barangay'), 'key' => 'barangay_clearance'],
                ] as $doc)
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ $doc['label'] }}
                        </label>
                        <label class="flex items-center gap-3 border-2 border-dashed border-stone-300 bg-stone-50 hover:border-emerald-400 hover:bg-emerald-50 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                            <div class="w-8 h-8 bg-white rounded-lg border border-stone-200 flex items-center justify-center shrink-0 group-hover:border-emerald-300">
                                <svg class="w-4 h-4 text-stone-400 group-hover:text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p id="doc-name-{{ $doc['name'] }}" class="text-sm text-stone-400 group-hover:text-emerald-600 truncate">
                                    {{ __('auth.click_to_upload') }}
                                </p>
                            </div>
                            <input type="file" name="{{ $doc['name'] }}" accept="image/*,application/pdf"
                                   data-compress data-name-target="doc-name-{{ $doc['name'] }}"
                                   class="sr-only"
                                   onchange="document.getElementById('doc-name-{{ $doc['name'] }}').textContent = this.files[0]?.name || '{{ __('auth.click_to_upload') }}'">
                        </label>
                        @error($doc['key']) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endforeach

            </div>
        </div>

        {{-- ─────────────────────────────────────
             SECTION 2c · Identity Verification
        ───────────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm mb-4 overflow-hidden">

            <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-gradient-to-r from-orange-700 to-orange-600">
                <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-white text-sm">Identity Verification</h2>
                    <p class="text-orange-100 text-xs">Confirms you're a real person before admin approves your shop</p>
                </div>
                <span class="bg-white text-orange-700 text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">Required</span>
            </div>

            <div class="p-5 space-y-4">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            ID Type <span class="text-orange-500">*</span>
                        </label>
                        <select name="id_type" required
                                class="w-full border {{ $errors->has('id_type') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                            <option value="">Select ID…</option>
                            @foreach(\App\Models\User::ID_TYPES as $value => $label)
                                <option value="{{ $value }}" {{ old('id_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('id_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            ID Number <span class="text-orange-500">*</span>
                        </label>
                        <input name="id_number" type="text" value="{{ old('id_number') }}" required
                               placeholder="e.g. 1234-5678-9012"
                               class="w-full border {{ $errors->has('id_number') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                        @error('id_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            Photo of your ID (front) <span class="text-orange-500">*</span>
                        </label>
                        <label class="flex items-center gap-3 border-2 border-dashed border-stone-300 bg-stone-50 hover:border-orange-400 hover:bg-orange-50 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                            <div class="w-8 h-8 bg-white rounded-lg border border-stone-200 flex items-center justify-center shrink-0 group-hover:border-orange-300">
                                <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p id="doc-name-id_document" class="text-sm text-stone-400 group-hover:text-orange-600 truncate">
                                    Click to upload file…
                                </p>
                            </div>
                            <input type="file" name="id_document" accept="image/*,application/pdf"
                                   data-compress data-name-target="doc-name-id_document" required
                                   class="sr-only"
                                   onchange="document.getElementById('doc-name-id_document').textContent = this.files[0]?.name || 'Click to upload file…'">
                        </label>
                        @error('id_document') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            Photo of your ID (back) <span class="text-orange-500">*</span>
                        </label>
                        <label class="flex items-center gap-3 border-2 border-dashed border-stone-300 bg-stone-50 hover:border-orange-400 hover:bg-orange-50 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                            <div class="w-8 h-8 bg-white rounded-lg border border-stone-200 flex items-center justify-center shrink-0 group-hover:border-orange-300">
                                <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p id="doc-name-id_document_back" class="text-sm text-stone-400 group-hover:text-orange-600 truncate">
                                    Click to upload file…
                                </p>
                            </div>
                            <input type="file" name="id_document_back" accept="image/*,application/pdf"
                                   data-compress data-name-target="doc-name-id_document_back" required
                                   class="sr-only"
                                   onchange="document.getElementById('doc-name-id_document_back').textContent = this.files[0]?.name || 'Click to upload file…'">
                        </label>
                        @error('id_document_back') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="text-[11px] text-stone-400 -mt-2">JPG, PNG, or PDF — max 5MB each. Kept private, visible only to admin.</p>

                <div>
                    <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                        Selfie (a clear photo of your face) <span class="text-orange-500">*</span>
                    </label>
                    <label class="flex items-center gap-3 border-2 border-dashed border-stone-300 bg-stone-50 hover:border-orange-400 hover:bg-orange-50 rounded-xl px-4 py-3 cursor-pointer transition-all group">
                        <div class="w-8 h-8 bg-white rounded-lg border border-stone-200 flex items-center justify-center shrink-0 group-hover:border-orange-300">
                            <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p id="doc-name-selfie" class="text-sm text-stone-400 group-hover:text-orange-600 truncate">
                                Click to upload file…
                            </p>
                        </div>
                        <input type="file" name="selfie" accept="image/*" capture="user"
                               data-compress data-name-target="doc-name-selfie" required
                               class="sr-only"
                               onchange="document.getElementById('doc-name-selfie').textContent = this.files[0]?.name || 'Click to upload file…'">
                    </label>
                    <p class="text-[11px] text-stone-400 mt-1">So admin can confirm the ID really belongs to you — not a borrowed or stolen photo.</p>
                    @error('selfie') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

            </div>
        </div>

        {{-- ─────────────────────────────────────
             SECTION 3 · Your Location
        ───────────────────────────────────── --}}
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm mb-6 overflow-hidden">

            <div class="flex items-center gap-3 px-5 py-4 border-b border-stone-100 bg-gradient-to-r from-orange-600 to-orange-500">
                <div class="w-8 h-8 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                    <svg class="w-4.5 h-4.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-white text-sm">{{ __('auth.section3_title') }}</h2>
                    <p class="text-orange-200 text-xs">{{ __('auth.section3_sub') }}</p>
                </div>
                <span class="bg-white text-orange-600 text-xs font-bold px-2.5 py-1 rounded-full shadow-sm">{{ __('auth.step3of3') }}</span>
            </div>

            <div class="p-5">

                {{-- Instruction --}}
                <div class="flex items-start gap-2.5 bg-blue-50 border border-blue-100 rounded-xl px-4 py-3 mb-4">
                    <svg class="w-4 h-4 text-blue-500 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    <p class="text-xs text-blue-800 leading-relaxed">
                        <strong>{{ __('auth.map_instruction_1') }}</strong> {{ __('auth.or') }} <strong>{{ __('auth.map_instruction_2') }}</strong> {{ __('auth.map_instruction_3') }}
                    </p>
                </div>

                {{-- Map --}}
                <div id="seller-map" style="height:360px;width:100%;border-radius:12px;border:2px solid #e7e5e4;"></div>

                {{-- Locate me button (plain onclick — no Alpine dependency) --}}
                <button type="button" id="locate-btn" onclick="sellerLocateMe()"
                        class="mt-3 w-full flex items-center justify-center gap-2 border border-stone-300 bg-stone-50 hover:bg-orange-50 hover:border-orange-300 text-stone-600 hover:text-orange-700 text-sm font-medium py-2.5 rounded-xl transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg id="locate-icon" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm8.94 3A8.994 8.994 0 0013 3.06V1h-2v2.06A8.994 8.994 0 003.06 11H1v2h2.06A8.994 8.994 0 0011 20.94V23h2v-2.06A8.994 8.994 0 0020.94 13H23v-2h-2.06z"/></svg>
                    <span id="locate-text">{{ __('auth.use_current_location') }}</span>
                </button>

                {{-- Coord readouts --}}
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-stone-600 mb-1 uppercase tracking-wide">{{ __('auth.latitude') }} <span class="text-orange-500">*</span></label>
                        <input name="latitude" x-model="lat" type="text" readonly required
                               placeholder="{{ __('auth.tap_map_short') }}"
                               class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3 py-2.5 text-sm text-stone-700 font-mono cursor-not-allowed focus:outline-none"
                               :class="lat ? 'border-green-300 text-green-700' : 'border-stone-200'">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-600 mb-1 uppercase tracking-wide">{{ __('auth.longitude') }} <span class="text-orange-500">*</span></label>
                        <input name="longitude" x-model="lng" type="text" readonly required
                               placeholder="{{ __('auth.tap_map_short') }}"
                               class="w-full border border-stone-200 bg-stone-50 rounded-xl px-3 py-2.5 text-sm text-stone-700 font-mono cursor-not-allowed focus:outline-none"
                               :class="lng ? 'border-green-300 text-green-700' : 'border-stone-200'">
                    </div>
                </div>
                <p x-show="lat && lng" x-cloak class="mt-2 text-xs text-green-600 font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    {{ __('auth.location_pinned') }}
                </p>
                <p x-show="!lat" class="mt-2 text-xs text-amber-600 font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ __('auth.please_tap_map') }}
                </p>

                {{-- Structured address --}}
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ __('auth.purok_label') }} <span class="text-orange-500">*</span>
                        </label>
                        <input name="purok" type="text" value="{{ old('purok') }}" required
                               placeholder="{{ __('auth.purok_placeholder') }}"
                               class="w-full border {{ $errors->has('purok') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-3.5 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                        @error('purok') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ __('auth.street_label') }} <span class="text-stone-400 normal-case font-normal">{{ __('auth.optional') }}</span>
                        </label>
                        <input name="street" type="text" value="{{ old('street') }}"
                               placeholder="{{ __('auth.street_placeholder') }}"
                               class="w-full border {{ $errors->has('street') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-3.5 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                        @error('street') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ __('auth.barangay_label') }} <span class="text-orange-500">*</span>
                        </label>
                        <input name="barangay" type="text" value="{{ old('barangay') }}" required
                               placeholder="{{ __('auth.barangay_placeholder') }}"
                               class="w-full border {{ $errors->has('barangay') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-3.5 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                        @error('barangay') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ __('auth.municipality_label') }} <span class="text-orange-500">*</span>
                        </label>
                        <select name="municipality" required
                                class="w-full border {{ $errors->has('municipality') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-3.5 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                            <option value="">{{ __('auth.select_municipality') }}</option>
                            @foreach(\App\Models\Seller::MUNICIPALITIES as $m)
                                <option value="{{ $m }}" @selected(old('municipality') === $m)>{{ $m }}</option>
                            @endforeach
                        </select>
                        @error('municipality') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ __('auth.province_label') }}
                        </label>
                        <input type="text" value="{{ \App\Support\AddressFormatter::PROVINCE }}" disabled
                               class="w-full border border-stone-200 bg-stone-100 text-stone-500 rounded-xl px-3.5 py-3 text-base">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1.5 uppercase tracking-wide">
                            {{ __('auth.landmark_label') }} <span class="text-stone-400 normal-case font-normal">{{ __('auth.optional') }}</span>
                        </label>
                        <input name="landmark" type="text" value="{{ old('landmark') }}"
                               placeholder="{{ __('auth.landmark_placeholder') }}"
                               class="w-full border {{ $errors->has('landmark') ? 'border-red-400 bg-red-50' : 'border-stone-300 bg-white' }} rounded-xl px-3.5 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all placeholder:text-stone-300">
                        @error('landmark') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <p class="mt-3 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5 flex items-start gap-1.5">
                    <svg class="w-3.5 h-3.5 shrink-0 mt-0.5 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    {{ __('auth.location_privacy_note') }}
                </p>
            </div>
        </div>

        {{-- What happens next --}}
        <div class="bg-stone-900 rounded-2xl p-5 mb-6">
            <h3 class="text-sm font-bold text-orange-400 mb-3 flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                {{ __('auth.whats_next') }}
            </h3>
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-orange-600 text-white text-xs font-bold flex items-center justify-center shrink-0">1</div>
                    <p class="text-sm text-stone-300">{{ __('auth.next_1') }} <span class="text-white font-semibold">{{ __('auth.next_1_bold') }}</span></p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-orange-600 text-white text-xs font-bold flex items-center justify-center shrink-0">2</div>
                    <p class="text-sm text-stone-300">{{ __('auth.next_2') }} <span class="text-white font-semibold">{{ __('auth.next_2_bold') }}</span></p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-full bg-green-600 text-white text-xs font-bold flex items-center justify-center shrink-0">✓</div>
                    <p class="text-sm text-stone-300">{{ __('auth.next_3') }} <span class="text-white font-semibold">{{ __('auth.next_3_bold') }}</span></p>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <button type="submit"
                class="w-full bg-orange-600 hover:bg-orange-700 active:scale-[0.98] text-white font-bold py-4 rounded-2xl transition-all shadow-lg shadow-orange-200 flex items-center justify-center gap-2.5 text-base">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ __('auth.submit_seller_btn') }}
        </button>

        <p class="text-center text-xs text-stone-400 mt-3">
            {{ __('auth.terms_note') }}
        </p>
        <p class="text-center text-sm text-stone-500 mt-2">
            {{ __('auth.already_have_account') }}
            <a href="{{ route('login') }}" class="text-orange-600 font-bold hover:underline">{{ __('auth.sign_in_here') }}</a>
        </p>
    </form>

</div>

<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>
<script>
/* ─── Alpine form component (password + coord display only) ─── */
function savPreview(input) {
    if (!input.files || !input.files[0]) return;
    var file = input.files[0];
    var reader = new FileReader();
    reader.onload = function(e) {
        var circle      = document.getElementById('sav-circle');
        var img         = document.getElementById('sav-img');
        var placeholder = document.getElementById('sav-placeholder');
        var overlay     = document.getElementById('sav-overlay');
        var hint        = document.getElementById('sav-hint');
        var name        = document.getElementById('sav-name');

        img.src = e.target.result;
        img.style.display = 'block';
        placeholder.style.display = 'none';
        circle.style.border = '2px solid #f97316';
        circle.style.boxShadow = '0 0 0 4px rgba(249,115,22,0.15)';

        circle.onmouseenter = function() { overlay.style.display = 'flex'; };
        circle.onmouseleave = function() { overlay.style.display = 'none'; };

        var n = file.name;
        name.textContent = '✓ ' + (n.length > 24 ? n.substring(0, 21) + '…' : n);
        name.style.display = 'block';
        hint.style.display = 'none';
    };
    reader.readAsDataURL(file);
}

function sellerReg() {
    return {
        password: '',
        confirm:  '',
        lat: '{{ old("latitude") }}',
        lng: '{{ old("longitude") }}',

        get strength() {
            let s = 0;
            if (this.password.length >= 8)           s++;
            if (/[A-Z]/.test(this.password))         s++;
            if (/[0-9]/.test(this.password))         s++;
            if (/[^A-Za-z0-9]/.test(this.password)) s++;
            return s;
        },
        get strengthLabel() {
            return ['', '{{ __('auth.pw_weak') }}', '{{ __('auth.pw_fair') }}', '{{ __('auth.pw_good') }}', '{{ __('auth.pw_strong') }}'][this.strength] ?? '';
        },
        get strengthColor() {
            return ['', 'bg-red-400', 'bg-amber-400', 'bg-blue-400', 'bg-green-500'][this.strength];
        },
        get passwordsMatch() {
            return this.confirm.length > 0 && this.password === this.confirm;
        },

    };
}

/* ─── Password eye toggle (global, no Alpine dependency) ─── */
function sellerTogglePass(inputId, openIconId, slashIconId) {
    var input     = document.getElementById(inputId);
    var openIcon  = document.getElementById(openIconId);
    var slashIcon = document.getElementById(slashIconId);
    if (!input) return;
    var revealing = input.type === 'password';
    input.type              = revealing ? 'text' : 'password';
    openIcon.style.display  = revealing ? 'none' : '';
    slashIcon.style.display = revealing ? ''     : 'none';
}

/* ─── Locate-me button (global, no Alpine dependency) ─── */
function sellerLocateMe() {
    var btn  = document.getElementById('locate-btn');
    var txt  = document.getElementById('locate-text');
    if (!btn || btn.disabled) return;

    if (!window._sellerMap) {
        alert('{{ __('auth.map_still_loading') }}');
        return;
    }

    btn.disabled  = true;
    txt.textContent = '{{ __('auth.detecting_location') }}';

    function done() {
        btn.disabled    = false;
        txt.textContent = '{{ __('auth.use_current_location') }}';
    }

    function pinAt(lat, lng, popupHtml) {
        done();
        var latlng = L.latLng(lat, lng);
        window._sellerMap.flyTo(latlng, 15, { animate: true, duration: 1.2 });
        window._placeSellerPin(latlng);
        if (popupHtml) {
            setTimeout(function () {
                window._sellerMarker
                    .bindPopup('<div style="font-size:13px;font-weight:600;text-align:center;">' + popupHtml + '</div>')
                    .openPopup();
            }, 1500);
        }
    }

    function ipFallback() {
        fetch('https://ipapi.co/json/')
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d && d.latitude && d.longitude) {
                    pinAt(d.latitude, d.longitude,
                        '📍 {{ __('auth.approx_location') }}<br><span style="font-size:11px;color:#b45309;font-weight:500;">{{ __('auth.drag_to_exact') }}</span>');
                } else {
                    done();
                    alert('{{ __('auth.could_not_detect_1') }}\n{{ __('auth.could_not_detect_2') }}');
                }
            })
            .catch(function () {
                done();
                alert('{{ __('auth.could_not_detect_1') }}\n{{ __('auth.could_not_detect_2') }}');
            });
    }

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function (pos) {
                pinAt(pos.coords.latitude, pos.coords.longitude,
                    '📍 {{ __('auth.gps_location') }}<br><span style="font-size:11px;color:#16a34a;font-weight:500;">✓ {{ __('auth.drag_to_finetune') }}</span>');
            },
            function () { ipFallback(); },
            { enableHighAccuracy: true, timeout: 8000, maximumAge: 0 }
        );
    } else {
        ipFallback();
    }
}

/* ─── Map init: runs after ALL resources are fully loaded ─── */
window.addEventListener('load', function () {
    var mapEl = document.getElementById('seller-map');
    if (!mapEl) return;

    if (typeof L === 'undefined') {
        mapEl.innerHTML = '<div style="height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#92400e;padding:24px;text-align:center;background:#fef3c7;border-radius:12px;">'
            + '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>'
            + '<p style="font-weight:700;font-size:14px;">{{ __('auth.map_could_not_load') }}</p>'
            + '<p style="font-size:12px;opacity:.75;">{{ __('auth.map_check_connection') }}</p>'
            + '</div>';
        return;
    }

    var oldLat = '{{ old("latitude") }}';
    var oldLng = '{{ old("longitude") }}';
    var hasPin = oldLat !== '' && oldLng !== '';
    var initLat = hasPin ? parseFloat(oldLat) : 9.23;
    var initLng = hasPin ? parseFloat(oldLng) : 126.05;

    var map = L.map('seller-map', {
        center:           [initLat, initLng],
        zoom:             hasPin ? 16 : 12,
        zoomControl:      true,
        scrollWheelZoom:  true,
    });

    /* OpenStreetMap — always reliable, no account required */
    var osm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        maxZoom: 19,
    });
    osm.addTo(map);

    /* Satellite (Esri) — bonus layer */
    var sat = L.tileLayer(
        'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        { attribution: 'Imagery © Esri', maxZoom: 18, maxNativeZoom: 17 }
    );

    L.control.layers(
        { '🗺 {{ __('auth.street_map_layer') }}': osm, '🛰 {{ __('auth.satellite_layer') }}': sat },
        {},
        { collapsed: false, position: 'topright' }
    ).addTo(map);

    /* Orange teardrop pin */
    var orangeIcon = L.divIcon({
        className: '',
        html: '<div style="width:30px;height:30px;background:#ea580c;border:3px solid #fff;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 4px 12px rgba(0,0,0,.35);"></div>',
        iconSize:    [30, 30],
        iconAnchor:  [15, 30],
        popupAnchor: [0, -34],
    });

    var marker = L.marker([initLat, initLng], { draggable: true, icon: orangeIcon }).addTo(map);

    function placePin(latlng) {
        marker.setLatLng(latlng);
        var latEl = document.querySelector('input[name="latitude"]');
        var lngEl = document.querySelector('input[name="longitude"]');
        if (latEl) { latEl.value = latlng.lat.toFixed(7); latEl.dispatchEvent(new Event('input')); }
        if (lngEl) { lngEl.value = latlng.lng.toFixed(7); lngEl.dispatchEvent(new Event('input')); }
        marker.bindPopup('<div style="font-size:13px;font-weight:600;text-align:center;">📍 {{ __('auth.location_set') }}<br><span style="font-size:11px;color:#16a34a;">✓ {{ __('auth.coords_saved') }}</span></div>').openPopup();
    }

    map.on('click', function (e) { placePin(e.latlng); });
    marker.on('dragend', function (e) { placePin(e.target.getLatLng()); });

    window._sellerMap      = map;
    window._sellerMarker   = marker;
    window._placeSellerPin = placePin;

    if (hasPin) {
        marker.bindPopup('<div style="font-size:13px;font-weight:600;text-align:center;">📍 {{ __('auth.saved_location') }}<br><span style="font-size:11px;color:#78716c;">{{ __('auth.drag_to_adjust') }}</span></div>').openPopup();
    } else {
        marker.bindPopup('<div style="font-size:13px;font-weight:600;text-align:center;">{{ __('auth.tap_or_drag') }}<br><span style="font-size:11px;color:#78716c;font-weight:400;">{{ __('auth.to_set_location') }}</span></div>').openPopup();
    }

    /* Ensure tiles render after container is painted */
    setTimeout(function () { map.invalidateSize(); }, 200);
    setTimeout(function () { map.invalidateSize(); }, 800);
});
</script>
</body>
</html>
