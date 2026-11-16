<div class="max-w-5xl mx-auto px-4 py-8" x-data="{ activeImg: null }">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-stone-400 mb-6 min-w-0">
        <a href="{{ route('home') }}" class="sm-hit shrink-0 whitespace-nowrap hover:text-brand-600 transition-colors">{{ __('product.breadcrumb_home') }}</a>
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('catalog') }}" class="sm-hit shrink-0 whitespace-nowrap hover:text-brand-600 transition-colors">{{ __('product.breadcrumb_products') }}</a>
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-600 truncate min-w-0">{{ $product->localized_name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">

        {{-- Image Gallery: one photo = a plain frame; several = a swipe carousel
             (scroll-snap) with a "1 / N" counter, the thumbnails scroll it. --}}
        <div @if($product->images->count() > 1) x-data="{ slide: 0, go(n) { const t = this.$refs.track; t.scrollTo({ left: n * t.clientWidth, behavior: 'smooth' }); } }" @endif>
            @php
                $imgs       = $product->images;
                $firstImg   = $imgs->isNotEmpty() ? storage_url($imgs->first()->path) : null;
                $thumbUrl   = $product->thumbnail ? storage_url($product->thumbnail) : null;
                $primarySrc = $firstImg ?: $thumbUrl;
                $emoji      = $product->category->icon ?? '🛍️';
            @endphp
            <div class="relative overflow-hidden rounded-2xl bg-stone-100 aspect-square border border-stone-200 shadow-sm">
                @if($imgs->count() > 1)
                    <div x-ref="track" @scroll.debounce.60ms="slide = Math.round($el.scrollLeft / $el.clientWidth)"
                         class="flex h-full overflow-x-auto snap-x snap-mandatory scrollbar-hidden" style="scroll-behavior: smooth;">
                        @foreach($imgs as $img)
                            <img src="{{ storage_url($img->path) }}" alt="{{ $product->localized_name }} {{ $loop->iteration }}"
                                 data-fallback="{{ $emoji }}"
                                 @if($loop->first) id="prod-main-img" style="view-transition-name: product-image-{{ $product->id }}" loading="eager" fetchpriority="high" @else loading="lazy" @endif
                                 class="w-full h-full shrink-0 snap-center object-cover" decoding="async">
                        @endforeach
                    </div>
                    <span class="absolute bottom-3 right-3 rounded-full bg-stone-900/70 text-white text-xs font-semibold px-2.5 py-1 tabular-nums"
                          x-text="(slide + 1) + ' / {{ $imgs->count() }}'" aria-hidden="true">1 / {{ $imgs->count() }}</span>
                @elseif($primarySrc)
                    <img loading="eager" fetchpriority="high" src="{{ $primarySrc }}"
                         :src="activeImg || '{{ $primarySrc }}'"
                         alt="{{ $product->localized_name }}"
                         style="view-transition-name: product-image-{{ $product->id }}"
                         class="w-full h-full object-cover"
                         id="prod-main-img"
                         fetchpriority="high" decoding="async"
                         onerror="(function(img){
                             var t='{{ $thumbUrl }}';
                             var fb=document.getElementById('prod-img-fb');
                             img.onerror=null;
                             if(t&&img.src!==t){img.src=t;img.onerror=function(){img.onerror=null;img.style.display='none';if(fb)fb.style.display='flex';};}
                             else{img.style.display='none';if(fb)fb.style.display='flex';}
                         })(this)">
                    <div id="prod-img-fb" class="w-full h-full items-center justify-center text-7xl" style="display:none">
                        {{ $emoji }}
                    </div>
                @else
                    <div style="view-transition-name: product-image-{{ $product->id }}" class="w-full h-full flex items-center justify-center text-7xl">
                        {{ $emoji }}
                    </div>
                @endif

                {{-- Badges on image --}}
                <div class="absolute top-3 left-3 flex flex-col gap-1.5">
                    @if($product->featured)
                        <span class="bg-brand-500 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">{{ __('product.featured') }}</span>
                    @endif
                    @if(! $product->isInStock())
                        <span class="bg-stone-700 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">{{ __('product.out_of_stock') }}</span>
                    @endif
                </div>
            </div>

            {{-- Thumbnail strip --}}
            @if($product->images->count() > 1)
                <div class="flex gap-2 mt-3 overflow-x-auto pb-1">
                    @foreach($product->images as $img)
                        <button type="button" @click="go({{ $loop->index }})" aria-label="{{ $product->localized_name }} {{ $loop->iteration }}"
                                :class="slide === {{ $loop->index }} ? 'ring-2 ring-brand-500' : 'ring-1 ring-stone-200'"
                                class="w-16 h-16 rounded-xl overflow-hidden shrink-0 transition-all hover:ring-2 hover:ring-brand-400">
                            <img src="{{ storage_url($img->path) }}" alt="" class="w-full h-full object-cover" loading="lazy" decoding="async">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Product Info --}}
        <div class="flex flex-col">
            {{-- Category + verified badge --}}
            <div class="flex items-center gap-2 mb-2">
                <span class="text-xs font-medium text-stone-400 bg-stone-100 px-2.5 py-1 rounded-full">
                    {{ $product->category->icon ?? '' }} {{ $product->category->localized_name }}
                </span>
                @if($product->authenticitySeal?->isVerified())
                    <span class="flex items-center gap-1 bg-success-50 text-success-700 border border-success-200 text-xs font-medium px-2.5 py-1 rounded-full">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        {{ __('trust.lgu_verified') }}
                    </span>
                @endif
            </div>

            @if($product->feedback_flagged_at)
                <p class="mb-3 rounded-xl bg-warning-50 border border-warning-200 px-3 py-2 text-sm text-warning-800" data-flagged-note>⚠ {{ __('reputation.flagged_buyer_note') }}</p>
            @endif
            <h1 class="text-2xl sm:text-3xl font-bold text-stone-800 leading-snug mb-1">
                {{ $product->localized_name }}
            </h1>
            @if($product->alternate_name)
                <p class="text-stone-400 text-sm italic mb-3">"{{ $product->alternate_name }}"</p>
            @endif

            <div class="flex items-baseline gap-2 mb-3">
                <p class="text-3xl font-bold text-brand-600"><x-ui.price :amount="$selectedVariant?->price ?? $product->price" /></p>
                <span class="text-sm text-stone-400">{{ __('product.per_unit') }}</span>
            </div>

            {{-- View Map / Seasonal Products --}}
            <div class="grid grid-cols-2 gap-2 mb-5">
                <a href="{{ route('marketplace.map') }}"
                   class="flex items-center justify-center gap-1.5 px-3 py-2.5 bg-white border border-stone-200 rounded-xl text-sm font-semibold text-stone-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 active:scale-95 transition-all">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6-10l6 3m0 10l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    {{ __('product.view_map') }}
                </a>
                <a href="{{ route('catalog', ['seasonal' => 1]) }}"
                   class="flex items-center justify-center gap-1.5 px-3 py-2.5 bg-white border border-stone-200 rounded-xl text-sm font-semibold text-stone-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 active:scale-95 transition-all">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    {{ __('product.seasonal_products') }}
                </a>
            </div>

            {{-- Variant Selector --}}
            @if($product->variants->isNotEmpty())
                <div class="mb-5">
                    <p class="text-sm font-semibold text-stone-700 mb-2">{{ __('product.select_option') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($product->variants as $variant)
                            <button wire:click="selectVariant({{ $variant->id }})"
                                    @class([
                                        'min-h-[44px] px-4 py-2 rounded-xl text-sm font-medium border-2 transition-all active:scale-95',
                                        'border-brand-500 bg-brand-50 text-brand-700 ring-2 ring-brand-200' => $selectedVariantId === $variant->id,
                                        'border-stone-200 text-stone-600 hover:border-brand-300 hover:bg-brand-50' => $selectedVariantId !== $variant->id,
                                        'opacity-40 cursor-not-allowed' => $variant->stock === 0,
                                    ])
                                    @disabled($variant->stock === 0)>
                                {{ $variant->label }}
                                @if($variant->stock > 0 && $variant->stock <= 5)
                                    <span class="ml-1 text-xs text-danger-500">({{ __('product.variant_left', ['count' => $variant->stock]) }})</span>
                                @elseif($variant->stock === 0)
                                    <span class="ml-1 text-xs text-stone-400">({{ __('product.variant_out') }})</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Meta --}}
            <div class="grid grid-cols-2 gap-3 mb-5 text-sm bg-stone-50 rounded-xl p-3 border border-stone-100">
                <div class="flex items-center gap-2 text-stone-600">
                    <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    <span class="truncate">{{ $product->seller->address ?? 'Surigao del Sur' }}</span>
                </div>
                <div class="flex items-center gap-2 text-stone-600">
                    <svg class="w-4 h-4 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <a href="{{ route('sellers.profile', $product->seller) }}" class="truncate py-2.5 -my-2.5 hover:text-brand-600 transition-colors">
                        {{ $product->seller->user->name }}
                    </a>
                </div>
                <div class="flex items-center gap-2 {{ $displayStock > 5 ? 'text-success-600' : ($displayStock > 0 ? 'text-warning-600' : 'text-danger-500') }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>{{ $displayStock > 0 ? __('product.available_count', ['count' => $displayStock]) : __('product.out_of_stock') }}</span>
                </div>
                @if($product->min_order > 1)
                    <div class="flex items-center gap-2 text-stone-500 text-xs">
                        {{ __('product.min_order', ['count' => $product->min_order]) }}
                    </div>
                @endif
                @if($product->color || $product->size)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if($product->color)
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-full">
                                <span class="text-stone-400">{{ __('product.color') }}</span> {{ $product->color }}
                            </span>
                        @endif
                        @if($product->size)
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-full">
                                <span class="text-stone-400">{{ __('product.size') }}</span> {{ $product->size }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Seller Card --}}
            <a href="{{ route('sellers.profile', $product->seller) }}"
               class="flex items-center gap-3 bg-stone-50 border border-stone-200 rounded-xl px-4 py-3 mb-5 hover:border-brand-300 hover:bg-brand-50 transition-all group">
                <div class="w-10 h-10 rounded-full bg-stone-800 flex items-center justify-center text-white font-bold text-sm shrink-0">
                    {{ strtoupper(substr($product->seller->business_name ?? $product->seller->user->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs text-stone-400 mb-0.5">{{ __('product.sold_by') }}</p>
                    <p class="font-semibold text-stone-800 text-sm truncate group-hover:text-brand-700 transition-colors">
                        {{ $product->seller->business_name ?? $product->seller->user->name }}
                    </p>
                    @if($product->seller->lgu_verified)
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-success-700">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            {{ __('trust.lgu_verified') }}
                        </span>
                    @endif
                </div>
                <svg class="w-4 h-4 text-stone-400 group-hover:text-brand-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            @if($product->description_en)
                <p class="text-stone-600 text-sm leading-relaxed mb-5">{{ $product->description_en }}</p>
            @endif

            @if($product->story)
                <div class="bg-warning-50 border border-warning-200 rounded-xl p-4 mb-5">
                    <p class="text-xs font-bold text-warning-700 uppercase tracking-wide mb-1.5">{{ __('product.makers_story') }}</p>
                    <p class="text-sm text-stone-700 leading-relaxed">{{ $product->story }}</p>
                </div>
            @endif

            {{-- Add to Cart / Out of stock --}}
            @if($available)
                <div class="mt-auto space-y-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <p class="text-sm font-medium text-stone-600 whitespace-nowrap">{{ __('product.quantity') }}</p>
                        <div class="flex items-center border border-stone-300 rounded-xl overflow-hidden">
                            <button wire:click="decrementQty" aria-label="{{ __('product.decrease_qty') }}"
                                    class="w-11 h-11 flex items-center justify-center text-stone-600 hover:bg-stone-100 active:bg-stone-200 transition-colors text-lg font-medium">
                                −
                            </button>
                            <span class="w-12 text-center font-semibold text-stone-800 text-sm tabular-nums">{{ $qty }}</span>
                            <button wire:click="incrementQty" aria-label="{{ __('product.increase_qty') }}"
                                    class="w-11 h-11 flex items-center justify-center text-stone-600 hover:bg-stone-100 active:bg-stone-200 transition-colors text-lg font-medium">
                                +
                            </button>
                        </div>
                        <span class="text-sm text-stone-400">= <x-ui.price :amount="($selectedVariant?->price ?? $product->price) * $qty" /></span>

                    </div>

                    @if(auth()->check() && ! auth()->user()->canShop())
                        {{-- Only buyer accounts shop; admins, sellers and riders see why
                             instead of buttons (User::canShop()). Guests still see the
                             buttons, which send them to log in. --}}
                        <div class="flex items-start gap-2.5 bg-stone-50 border border-stone-200 rounded-xl px-4 py-3 text-sm text-stone-600">
                            <svg class="w-4 h-4 mt-0.5 shrink-0 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ auth()->user()->cannotShopMessage() }}</span>
                        </div>
                    @else
                    <div class="hidden lg:flex gap-3">
                        {{-- Buy Now — top/primary, highest-intent action. Both buttons
                             are disabled while either action runs (no double orders). --}}
                        <x-ui.button wire:click="buyNow" target="buyNow,addToCart" size="lg" class="w-full sm:flex-1 font-bold shadow-brand-200">
                            <svg wire:loading.remove wire:target="buyNow,addToCart" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            <span wire:loading.remove wire:target="buyNow">{{ __('product.buy_now') }}</span>
                            <span wire:loading wire:target="buyNow">{{ __('product.redirecting') }}</span>
                        </x-ui.button>

                        {{-- Add to Cart — same solid fill as Buy Now --}}
                        <x-ui.button wire:click="addToCart" target="buyNow,addToCart" size="lg" class="w-full sm:flex-1 font-bold shadow-brand-200"
                                     onclick="window.flyToCart && window.flyToCart(document.getElementById('prod-main-img'))">
                            <svg wire:loading.remove wire:target="buyNow,addToCart" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span wire:loading.remove wire:target="addToCart">{{ __('product.add_to_cart') }}</span>
                            <span wire:loading wire:target="addToCart">{{ __('product.adding') }}</span>
                        </x-ui.button>
                    </div>

                    {{-- Phones/tablets: Shopee/Lazada-style action bar fixed to the bottom
                         (the tab bar is hidden on this page), always within thumb reach.
                         data-fab-clear moves the floating help button out of its way; m-0!
                         because this wrapper is space-y-3, whose child margin would lift it. --}}
                    <div data-fab-clear class="lg:hidden fixed inset-x-0 bottom-0 m-0! z-40 bg-white border-t border-stone-200 shadow-[0_-4px_16px_rgba(0,0,0,0.08)] px-3 pt-2.5"
                         style="padding-bottom: calc(0.625rem + env(safe-area-inset-bottom));">
                        <div class="max-w-5xl mx-auto flex items-stretch gap-2">
                            <a href="{{ auth()->check() ? route('messages.start', $product->seller->user_id) : route('login') }}"
                               aria-label="{{ auth()->check() ? __('product.message_seller') : __('product.login_to_message') }}"
                               class="w-14 shrink-0 flex flex-col items-center justify-center gap-0.5 min-h-[48px] rounded-xl text-stone-600 hover:bg-stone-50 active:bg-stone-100 text-[11px] font-semibold transition-colors duration-150">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                {{ __('product.chat') }}
                            </a>
                            <x-ui.button wire:click="addToCart" target="buyNow,addToCart" variant="secondary" size="sm" class="flex-1 min-w-0 font-bold whitespace-nowrap border-2 border-brand-400"
                                         onclick="window.flyToCart && window.flyToCart(document.getElementById('prod-main-img'))">
                                <span wire:loading.remove wire:target="addToCart">{{ __('product.add_to_cart') }}</span>
                                <span wire:loading wire:target="addToCart">{{ __('product.adding') }}</span>
                            </x-ui.button>
                            <x-ui.button wire:click="buyNow" target="buyNow,addToCart" size="sm" class="flex-1 min-w-0 font-bold whitespace-nowrap">
                                <span wire:loading.remove wire:target="buyNow">{{ __('product.buy_now') }}</span>
                                <span wire:loading wire:target="buyNow">{{ __('product.redirecting') }}</span>
                            </x-ui.button>
                        </div>
                    </div>
                    {{-- Room under the page's last content for the bar --}}
                    <div class="h-24 lg:hidden" aria-hidden="true"></div>
                    @endif

                    {{-- Message Seller --}}
                    @auth
                        @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
                            <a href="{{ route('messages.start', $product->seller->user_id) }}"
                               class="hidden lg:flex items-center justify-center gap-2 w-full border-2 border-stone-300 text-stone-600 font-semibold py-3 rounded-xl hover:border-brand-400 hover:text-brand-600 hover:bg-brand-50 active:scale-[0.98] transition-all text-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                                {{ __('product.message_seller') }}
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}"
                           class="hidden lg:flex items-center justify-center gap-2 w-full border-2 border-stone-200 text-stone-500 font-medium py-3 rounded-xl hover:border-stone-300 transition-all text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                            {{ __('product.login_to_message') }}
                        </a>
                    @endauth
                </div>
            @else
                <div class="mt-auto">
                    <div class="bg-stone-50 border border-stone-200 rounded-xl p-4 text-center mb-3">
                        <p class="text-stone-500 text-sm font-medium">{{ __('product.currently_out_of_stock') }}</p>
                    </div>
                    @if($product->seasonal)
                        <button wire:click="toggleAlert"
                                class="w-full border-2 font-semibold py-3 rounded-xl text-sm transition-all active:scale-[0.98]
                                       {{ $alertSet
                                           ? 'border-success-500 text-success-700 bg-success-50 hover:bg-success-100'
                                           : 'border-stone-300 text-stone-600 hover:border-brand-400 hover:text-brand-600' }}">
                            {{ $alertSet ? __('product.alert_on') : __('product.alert_off') }}
                        </button>
                    @endif

                    @auth
                        @if(auth()->user()->isBuyer())
                            <a href="{{ route('messages.start', $product->seller->user_id) }}"
                               class="flex items-center justify-center gap-2 w-full border-2 border-stone-300 text-stone-600 font-semibold py-3 rounded-xl hover:border-brand-400 hover:text-brand-600 hover:bg-brand-50 active:scale-[0.98] transition-all text-sm mt-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                                {{ __('product.ask_availability') }}
                            </a>
                        @endif
                    @endauth
                </div>
            @endif
        </div>
    </div>

    {{-- Frequently Bought Together — ProductRecommender::boughtTogether() --}}
    @if($this->boughtTogether->isNotEmpty())
        <div class="mt-14">
            <h2 class="text-xl font-bold text-stone-800">{{ __('product.bought_together') }}</h2>
            <p class="text-sm text-stone-500 mt-1 mb-5">{{ __('product.bought_together_sub') }}</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                @foreach($this->boughtTogether as $item)
                    <a href="{{ route('products.show', $item) }}" wire:key="bought-together-{{ $item->id }}"
                       class="bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all group">
                        <div class="overflow-hidden">
                            @if($item->thumbnail)
                                <img src="{{ storage_url($item->thumbnail) }}"
                                     alt="{{ $item->localized_name }}"
                                     data-fallback="{{ $item->category->icon ?? '🛍️' }}"
                                     class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200"
                                     loading="lazy" decoding="async">
                            @else
                                <div class="w-full aspect-square bg-gradient-to-br from-brand-50 to-warning-50 flex items-center justify-center text-3xl">
                                    {{ $item->category->icon ?? '🛍️' }}
                                </div>
                            @endif
                        </div>
                        <div class="p-2.5">
                            <p class="text-sm font-semibold text-stone-800 truncate">{{ $item->localized_name }}</p>
                            <p class="text-xs text-stone-400 truncate mt-0.5">{{ $item->seller->business_name ?? $item->seller->user->name }}</p>
                            <p class="text-brand-600 font-bold text-sm mt-1"><x-ui.price :amount="$item->price" /></p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Recommendations — skips anything already shown in Frequently Bought Together --}}
    <div class="mt-14" x-data="recommendations({{ $product->id }}, @js($this->boughtTogether->pluck('id')))">
        <template x-if="loading">
            <div>
                <h2 class="text-xl font-bold text-stone-800 mb-5">{{ __('product.might_also_like') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <template x-for="i in 6" :key="i">
                        <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                            <div class="w-full aspect-square bg-stone-100 shimmer"></div>
                            <div class="p-2 space-y-1.5">
                                <div class="h-3 bg-stone-100 rounded w-4/5 shimmer"></div>
                                <div class="h-3 bg-stone-100 rounded w-2/5 shimmer"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
        <template x-if="!loading && items.length > 0">
            <div>
                <h2 class="text-xl font-bold text-stone-800 mb-5">{{ __('product.might_also_like') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    <template x-for="p in items" :key="p.id">
                        <a :href="'/products/' + p.id"
                           class="bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all group">
                            <template x-if="p.thumbnail">
                                {{-- Own box so image-fallback.js covers only the photo, never the name/price --}}
                                <div class="relative overflow-hidden">
                                    <img :src="p.thumbnail_url" :alt="p.name_bisaya || p.name_en" :style="'view-transition-name: product-image-' + p.id" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                </div>
                            </template>
                            <template x-if="!p.thumbnail">
                                <div :style="'view-transition-name: product-image-' + p.id" class="w-full aspect-square bg-brand-50 flex items-center justify-center text-2xl">🛍️</div>
                            </template>
                            <div class="p-2">
                                <p class="text-xs font-semibold text-stone-700 truncate" x-text="p.name_bisaya || p.name_en"></p>
                                <p class="text-brand-600 font-bold text-xs mt-0.5" x-text="smPeso(p.price)"></p>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Reviews --}}
    <div id="reviews" class="mt-14">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <h2 class="text-xl font-bold text-stone-800">{{ __('product.reviews_heading') }}</h2>
            @php $avgRating = $product->averageRating(); @endphp
            <div class="flex items-center gap-2 bg-warning-50 border border-warning-200 px-3 py-1.5 rounded-full">
                <div class="flex">
                    @for($i=1;$i<=5;$i++)
                        <svg class="w-4 h-4 {{ $i <= round($avgRating) ? 'text-warning-400' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    @endfor
                </div>
                <span class="text-sm font-semibold text-warning-700">{{ $avgRating }}/5</span>
                <span class="text-xs text-stone-400">({{ $product->reviews()->count() }})</span>
            </div>
        </div>

        {{-- Only a buyer whose order with this product is completed can review
             it — the same component as My Orders → To Review. --}}
        @if($this->reviewableOrderId)
            <div class="bg-brand-50/60 border border-brand-200 rounded-2xl p-4 mb-6">
                <p class="font-semibold text-stone-800 text-sm mb-2">{{ __('product.review_yours') }}</p>
                <livewire:order-item-review :order-id="$this->reviewableOrderId" :product-id="$product->id"
                                            :wire:key="'pd-review-'.$product->id" />
            </div>
        @elseif(auth()->user()?->isBuyer())
            <p class="bg-stone-50 border border-stone-200 rounded-xl p-4 mb-6 text-sm text-stone-600 text-center">{{ __('product.review_only_buyers') }}</p>
        @elseif(! auth()->check())
            <p class="bg-stone-50 border border-stone-200 rounded-xl p-4 mb-6 text-sm text-stone-600 text-center">
                <a href="{{ route('login') }}" class="text-brand-600 font-semibold hover:underline">{{ __('product.review_login') }}</a>
                · {{ __('product.review_only_buyers') }}
            </p>
        @endif

        <div class="space-y-3">
            @forelse($product->reviews as $review)
                <div class="bg-white rounded-2xl border border-stone-200 p-4">
                    <div class="flex items-start justify-between mb-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-brand-100 flex items-center justify-center text-sm font-bold text-brand-600 shrink-0">
                                {{ strtoupper(substr($review->user->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-stone-800 text-sm">{{ $review->user->name }}</p>
                                <p class="text-xs text-stone-400">{{ $review->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="flex">
                            @for($i=1;$i<=5;$i++)
                                <svg class="w-3.5 h-3.5 {{ $i<=$review->rating ? 'text-warning-400' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            @endfor
                        </div>
                    </div>
                    @if($review->body)
                        <p class="text-sm text-stone-600 leading-relaxed">{{ $review->body }}</p>
                    @endif
                </div>
            @empty
                <x-ui.empty-state compact icon="💬" :title="__('product.no_reviews')" :body="false" />
            @endforelse
        </div>
    </div>

    {{-- Harvest Calendar --}}
    @if($product->harvestCalendar->isNotEmpty())
        <div class="mt-14">
            <h2 class="text-xl font-bold text-stone-800 mb-5">{{ __('product.harvest_calendar') }}</h2>
            <div class="bg-white border border-stone-200 rounded-2xl p-5">
                <div class="grid grid-cols-6 sm:grid-cols-12 gap-2">
                    @php $months = array_values(__('harvest.months_short')); @endphp
                    @foreach($months as $i => $month)
                        @php $entry = $product->harvestCalendar->firstWhere('month', $i + 1); @endphp
                        <div class="rounded-lg py-2 text-center text-xs font-medium
                            {{ $entry?->availability === 'in_season' ? 'bg-success-100 text-success-800' :
                               ($entry?->availability === 'limited' ? 'bg-warning-100 text-warning-800' : 'bg-stone-50 text-stone-300') }}">
                            {{ $month }}
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-5 mt-4 text-xs text-stone-500">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-success-100 rounded inline-block"></span> {{ __('product.in_season') }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-warning-100 rounded inline-block"></span> {{ __('product.limited') }}</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-stone-100 rounded inline-block"></span> {{ __('product.off_season') }}</span>
                </div>
            </div>
        </div>
    @endif

    {{-- QR Seal --}}
    @if($product->authenticitySeal)
        <div id="qr-seal-section" class="mt-10 bg-white border border-stone-200 rounded-2xl p-5 flex items-center gap-5">
            <img src="{{ storage_url('qrcodes/' . $product->authenticitySeal->qr_code . '.svg') }}"
                 class="w-20 h-20 rounded-lg" alt="QR Code"
                 loading="lazy" decoding="async"
                 onerror="document.getElementById('qr-seal-section').style.display='none'">
            <div>
                <p class="font-semibold text-stone-800 text-sm mb-1">{{ __('product.authenticity_seal') }}</p>
                <p class="text-xs text-stone-500">{{ __('product.authenticity_hint') }}</p>
                @if($product->authenticitySeal->isVerified())
                    <span class="inline-flex items-center gap-1 mt-2 text-xs text-success-700 bg-success-50 border border-success-200 px-2.5 py-1 rounded-full font-medium">
                        ✓ {{ __('trust.lgu_verified') }}
                    </span>
                @endif
            </div>
        </div>
    @endif

</div>
