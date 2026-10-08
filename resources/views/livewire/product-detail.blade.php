<div class="max-w-5xl mx-auto px-4 py-8" x-data="{ activeImg: null }">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-2 text-sm text-stone-400 mb-6">
        <a href="{{ route('home') }}" class="hover:text-orange-600 transition-colors">Home</a>
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <a href="{{ route('catalog') }}" class="hover:text-orange-600 transition-colors">Products</a>
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
        <span class="text-stone-600 truncate">{{ Str::limit($product->name_en, 30) }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">

        {{-- Image Gallery --}}
        <div>
            @php
                $imgs       = $product->images;
                $firstImg   = $imgs->isNotEmpty() ? storage_url($imgs->first()->path) : null;
                $thumbUrl   = $product->thumbnail ? storage_url($product->thumbnail) : null;
                $primarySrc = $firstImg ?: $thumbUrl;
                $emoji      = $product->category->icon ?? '🛍️';
            @endphp
            <div class="relative overflow-hidden rounded-2xl bg-stone-100 aspect-square border border-stone-200 shadow-sm">
                @if($primarySrc)
                    <img src="{{ $primarySrc }}"
                         :src="activeImg || '{{ $primarySrc }}'"
                         alt="{{ $product->name_en }}"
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
                        <span class="bg-orange-500 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">⭐ Featured</span>
                    @endif
                    @if(! $product->isInStock())
                        <span class="bg-stone-700 text-white text-xs font-bold px-2.5 py-1 rounded-full shadow">Out of stock</span>
                    @endif
                </div>
            </div>

            {{-- Thumbnail strip --}}
            @if($product->images->count() > 1)
                <div class="flex gap-2 mt-3 overflow-x-auto pb-1">
                    @foreach($product->images as $img)
                        <button @click="activeImg = '{{ storage_url($img->path) }}'"
                                :class="activeImg === '{{ storage_url($img->path) }}' ? 'ring-2 ring-orange-500' : 'ring-1 ring-stone-200'"
                                class="w-16 h-16 rounded-lg overflow-hidden shrink-0 transition-all hover:ring-2 hover:ring-orange-400">
                            <img src="{{ storage_url($img->path) }}" class="w-full h-full object-cover" loading="lazy" decoding="async">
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
                    {{ $product->category->icon ?? '' }} {{ $product->category->name_en }}
                </span>
                @if($product->authenticitySeal?->isVerified())
                    <span class="flex items-center gap-1 bg-green-50 text-green-700 border border-green-200 text-xs font-medium px-2.5 py-1 rounded-full">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        LGU Verified
                    </span>
                @endif
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold text-stone-800 leading-snug mb-1">
                {{ $product->name_bisaya ?: $product->name_en }}
            </h1>
            @if($product->name_bisaya && $product->name_bisaya !== $product->name_en)
                <p class="text-stone-400 text-sm italic mb-3">"{{ $product->name_en }}" in English</p>
            @endif

            <div class="flex items-baseline gap-2 mb-3">
                <p class="text-3xl font-bold text-orange-600">₱{{ $displayPrice }}</p>
                <span class="text-sm text-stone-400">per unit</span>
            </div>

            {{-- View Map / Seasonal Products --}}
            <div class="grid grid-cols-2 gap-2 mb-5">
                <a href="{{ route('marketplace.map') }}"
                   class="flex items-center justify-center gap-1.5 px-3 py-2.5 bg-white border border-stone-200 rounded-xl text-sm font-semibold text-stone-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 active:scale-95 transition-all">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6-10l6 3m0 10l5.447 2.724A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    View Map
                </a>
                <a href="{{ route('catalog', ['seasonal' => 1]) }}"
                   class="flex items-center justify-center gap-1.5 px-3 py-2.5 bg-white border border-stone-200 rounded-xl text-sm font-semibold text-stone-700 hover:border-orange-300 hover:bg-orange-50 hover:text-orange-700 active:scale-95 transition-all">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    Seasonal Products
                </a>
            </div>

            {{-- Variant Selector --}}
            @if($product->variants->isNotEmpty())
                <div class="mb-5">
                    <p class="text-sm font-semibold text-stone-700 mb-2">Select Option</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($product->variants as $variant)
                            <button wire:click="selectVariant({{ $variant->id }})"
                                    @class([
                                        'px-4 py-2 rounded-xl text-sm font-medium border-2 transition-all active:scale-95',
                                        'border-orange-500 bg-orange-50 text-orange-700 ring-2 ring-orange-200' => $selectedVariantId === $variant->id,
                                        'border-stone-200 text-stone-600 hover:border-orange-300 hover:bg-orange-50' => $selectedVariantId !== $variant->id,
                                        'opacity-40 cursor-not-allowed' => $variant->stock === 0,
                                    ])
                                    @disabled($variant->stock === 0)>
                                {{ $variant->label }}
                                @if($variant->stock > 0 && $variant->stock <= 5)
                                    <span class="ml-1 text-xs text-red-500">({{ $variant->stock }} left)</span>
                                @elseif($variant->stock === 0)
                                    <span class="ml-1 text-xs text-stone-400">(out)</span>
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
                    <a href="{{ route('sellers.profile', $product->seller) }}" class="truncate hover:text-orange-600 transition-colors">
                        {{ $product->seller->user->name }}
                    </a>
                </div>
                <div class="flex items-center gap-2 {{ $displayStock > 5 ? 'text-green-600' : ($displayStock > 0 ? 'text-amber-600' : 'text-red-500') }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>{{ $displayStock > 0 ? $displayStock . ' available' : 'Out of stock' }}</span>
                </div>
                @if($product->min_order > 1)
                    <div class="flex items-center gap-2 text-stone-500 text-xs">
                        Min. order: {{ $product->min_order }}
                    </div>
                @endif
                @if($product->color || $product->size)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if($product->color)
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-full">
                                <span class="text-stone-400">Color:</span> {{ $product->color }}
                            </span>
                        @endif
                        @if($product->size)
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-full">
                                <span class="text-stone-400">Size:</span> {{ $product->size }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Seller Card --}}
            <a href="{{ route('sellers.profile', $product->seller) }}"
               class="flex items-center gap-3 bg-stone-50 border border-stone-200 rounded-xl px-4 py-3 mb-5 hover:border-orange-300 hover:bg-orange-50 transition-all group">
                <div class="w-10 h-10 rounded-full bg-stone-800 flex items-center justify-center text-white font-bold text-sm shrink-0">
                    {{ strtoupper(substr($product->seller->business_name ?? $product->seller->user->name, 0, 1)) }}
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs text-stone-400 mb-0.5">Sold by</p>
                    <p class="font-semibold text-stone-800 text-sm truncate group-hover:text-orange-700 transition-colors">
                        {{ $product->seller->business_name ?? $product->seller->user->name }}
                    </p>
                    @if($product->seller->lgu_verified)
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            LGU Verified
                        </span>
                    @endif
                </div>
                <svg class="w-4 h-4 text-stone-400 group-hover:text-orange-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>

            @if($product->description_en)
                <p class="text-stone-600 text-sm leading-relaxed mb-5">{{ $product->description_en }}</p>
            @endif

            @if($product->story)
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-5">
                    <p class="text-xs font-bold text-amber-700 uppercase tracking-wide mb-1.5">✍️ Maker's Story</p>
                    <p class="text-sm text-stone-700 leading-relaxed">{{ $product->story }}</p>
                </div>
            @endif

            {{-- Add to Cart / Out of stock --}}
            @if($available)
                <div class="mt-auto space-y-3">
                    <div class="flex items-center gap-3">
                        <p class="text-sm font-medium text-stone-600">Quantity</p>
                        <div class="flex items-center border border-stone-300 rounded-xl overflow-hidden">
                            <button wire:click="decrementQty"
                                    class="w-11 h-11 flex items-center justify-center text-stone-600 hover:bg-stone-100 active:bg-stone-200 transition-colors text-lg font-medium">
                                −
                            </button>
                            <span class="w-12 text-center font-semibold text-stone-800 text-sm tabular-nums">{{ $qty }}</span>
                            <button wire:click="incrementQty"
                                    class="w-11 h-11 flex items-center justify-center text-stone-600 hover:bg-stone-100 active:bg-stone-200 transition-colors text-lg font-medium">
                                +
                            </button>
                        </div>
                        <span class="text-sm text-stone-400">= ₱{{ number_format(($selectedVariant?->price ?? $product->price) * $qty, 2) }}</span>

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
                    <div class="flex flex-col sm:flex-row gap-3">
                        {{-- Buy Now — top/primary, highest-intent action --}}
                        <button wire:click="buyNow" wire:loading.attr="disabled" wire:loading.class="opacity-70 cursor-wait" wire:target="buyNow,addToCart"
                                class="w-full sm:flex-1 bg-orange-600 text-white font-bold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-sm shadow-orange-200 disabled:opacity-70">
                            <span wire:loading.remove wire:target="buyNow">
                                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Buy Now
                            </span>
                            <span wire:loading wire:target="buyNow" class="flex items-center gap-2">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                Redirecting…
                            </span>
                        </button>

                        {{-- Add to Cart — same solid fill as Buy Now --}}
                        <button wire:click="addToCart" onclick="window.flyToCart && window.flyToCart(document.getElementById('prod-main-img'))" wire:loading.attr="disabled" wire:loading.class="opacity-70 cursor-wait" wire:target="buyNow,addToCart"
                                class="w-full sm:flex-1 bg-orange-600 text-white font-bold py-3.5 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-sm shadow-orange-200 disabled:opacity-70">
                            <span wire:loading.remove wire:target="addToCart">
                                <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                Add to Cart
                            </span>
                            <span wire:loading wire:target="addToCart" class="flex items-center gap-2">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                Adding…
                            </span>
                        </button>
                    </div>
                    @endif

                    {{-- Message Seller --}}
                    @auth
                        @if(auth()->user()->isBuyer() && ! auth()->user()->isRider())
                            <a href="{{ route('messages.start', $product->seller->user_id) }}"
                               class="flex items-center justify-center gap-2 w-full border-2 border-stone-300 text-stone-600 font-semibold py-3 rounded-xl hover:border-orange-400 hover:text-orange-600 hover:bg-orange-50 active:scale-[0.98] transition-all text-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                                Message Seller
                            </a>
                        @endif
                    @else
                        <a href="{{ route('login') }}"
                           class="flex items-center justify-center gap-2 w-full border-2 border-stone-200 text-stone-500 font-medium py-3 rounded-xl hover:border-stone-300 transition-all text-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                            Login to Message Seller
                        </a>
                    @endauth
                </div>
            @else
                <div class="mt-auto">
                    <div class="bg-stone-50 border border-stone-200 rounded-xl p-4 text-center mb-3">
                        <p class="text-stone-500 text-sm font-medium">This product is currently out of stock</p>
                    </div>
                    @if($product->seasonal)
                        <button wire:click="toggleAlert"
                                class="w-full border-2 font-semibold py-3 rounded-xl text-sm transition-all active:scale-[0.98]
                                       {{ $alertSet
                                           ? 'border-green-500 text-green-700 bg-green-50 hover:bg-green-100'
                                           : 'border-stone-300 text-stone-600 hover:border-orange-400 hover:text-orange-600' }}">
                            {{ $alertSet ? '🔔 Notify me when available — click to cancel' : '🔔 Notify me when back in stock' }}
                        </button>
                    @endif

                    @auth
                        @if(auth()->user()->isBuyer())
                            <a href="{{ route('messages.start', $product->seller->user_id) }}"
                               class="flex items-center justify-center gap-2 w-full border-2 border-stone-300 text-stone-600 font-semibold py-3 rounded-xl hover:border-orange-400 hover:text-orange-600 hover:bg-orange-50 active:scale-[0.98] transition-all text-sm mt-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                                Ask Seller About Availability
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
                       class="bg-white rounded-xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all group">
                        <div class="overflow-hidden">
                            @if($item->thumbnail)
                                <img src="{{ storage_url($item->thumbnail) }}"
                                     alt="{{ $item->name_bisaya ?: $item->name_en }}"
                                     data-fallback="{{ $item->category->icon ?? '🛍️' }}"
                                     class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300"
                                     loading="lazy" decoding="async">
                            @else
                                <div class="w-full aspect-square bg-gradient-to-br from-orange-50 to-amber-50 flex items-center justify-center text-3xl">
                                    {{ $item->category->icon ?? '🛍️' }}
                                </div>
                            @endif
                        </div>
                        <div class="p-2.5">
                            <p class="text-sm font-semibold text-stone-800 truncate">{{ $item->name_bisaya ?: $item->name_en }}</p>
                            <p class="text-xs text-stone-400 truncate mt-0.5">{{ $item->seller->business_name ?? $item->seller->user->name }}</p>
                            <p class="text-orange-600 font-bold text-sm mt-1">₱{{ number_format($item->price, 2) }}</p>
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
                        <div class="bg-white rounded-xl border border-stone-200 overflow-hidden">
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
                           class="bg-white rounded-xl border border-stone-200 overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all group">
                            <template x-if="p.thumbnail">
                                <img :src="p.thumbnail_url" :style="'view-transition-name: product-image-' + p.id" class="w-full aspect-square object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" decoding="async">
                            </template>
                            <template x-if="!p.thumbnail">
                                <div :style="'view-transition-name: product-image-' + p.id" class="w-full aspect-square bg-orange-50 flex items-center justify-center text-2xl">🛍️</div>
                            </template>
                            <div class="p-2">
                                <p class="text-xs font-semibold text-stone-700 truncate" x-text="p.name_en"></p>
                                <p class="text-orange-600 font-bold text-xs mt-0.5" x-text="'₱' + Number(p.price).toFixed(2)"></p>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Reviews --}}
    <div id="reviews" class="mt-14" x-data="reviewsSection({{ $product->id }}, {{ auth()->check() ? 'true' : 'false' }})">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-xl font-bold text-stone-800">Customer Reviews</h2>
            <div class="flex items-center gap-2 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-full">
                <div class="flex">
                    @for($i=1;$i<=5;$i++)
                        <svg class="w-4 h-4 {{ $i <= round($product->averageRating()) ? 'text-amber-400' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                        </svg>
                    @endfor
                </div>
                <span class="text-sm font-semibold text-amber-700">{{ $product->averageRating() }}/5</span>
                <span class="text-xs text-stone-400">({{ $product->reviews()->count() }})</span>
            </div>
        </div>

        @auth
            <div class="bg-stone-50 border border-stone-200 rounded-2xl p-5 mb-6">
                <p class="font-semibold text-stone-800 mb-4 text-sm">Write a Review</p>
                <div class="flex gap-1.5 mb-3">
                    <template x-for="i in 5" :key="i">
                        <button type="button" @click="newRating = i"
                                class="w-10 h-10 transition-transform hover:scale-110 active:scale-95">
                            <svg :class="i <= newRating ? 'text-amber-400' : 'text-stone-200 hover:text-amber-200'"
                                 fill="currentColor" viewBox="0 0 20 20" class="w-full h-full transition-colors">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </button>
                    </template>
                    <span class="text-sm text-stone-400 self-center ml-1" x-text="newRating ? ['','Poor','Fair','Good','Great','Excellent'][newRating] : 'Select a rating'"></span>
                </div>
                <textarea x-model="newBody" rows="3" placeholder="Share your experience with this product…"
                          class="w-full border border-stone-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent mb-3 bg-white resize-none"></textarea>
                <div class="flex items-center gap-3">
                    <button @click="submitReview" :disabled="!newRating || submitting"
                            class="bg-orange-600 text-white text-sm font-semibold px-5 py-2.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                        <span x-text="submitting ? 'Submitting…' : 'Submit Review'"></span>
                    </button>
                    <p x-show="reviewMsg" x-text="reviewMsg" class="text-sm text-green-600 font-medium"></p>
                </div>
            </div>
        @else
            <div class="bg-orange-50 border border-orange-200 rounded-xl p-4 mb-6 text-sm text-center">
                <a href="{{ route('login') }}" class="text-orange-600 font-semibold hover:underline">Login</a>
                <span class="text-stone-600"> to leave a review</span>
            </div>
        @endauth

        <div class="space-y-3">
            @forelse($product->reviews as $review)
                <div class="bg-white rounded-xl border border-stone-200 p-4">
                    <div class="flex items-start justify-between mb-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-orange-100 flex items-center justify-center text-sm font-bold text-orange-600 shrink-0">
                                {{ strtoupper(substr($review->user->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="font-semibold text-stone-800 text-sm">{{ $review->user->name }}</p>
                                <p class="text-xs text-stone-400">{{ $review->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <div class="flex">
                            @for($i=1;$i<=5;$i++)
                                <svg class="w-3.5 h-3.5 {{ $i<=$review->rating ? 'text-amber-400' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20">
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
                <div class="text-center py-10 text-stone-400">
                    <div class="text-4xl mb-2">💬</div>
                    <p class="text-sm">No reviews yet. Be the first to review this product!</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Harvest Calendar --}}
    @if($product->harvestCalendar->isNotEmpty())
        <div class="mt-14">
            <h2 class="text-xl font-bold text-stone-800 mb-5">Harvest Calendar</h2>
            <div class="bg-white border border-stone-200 rounded-2xl p-5">
                <div class="grid grid-cols-6 sm:grid-cols-12 gap-2">
                    @php $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec']; @endphp
                    @foreach($months as $i => $month)
                        @php $entry = $product->harvestCalendar->firstWhere('month', $i + 1); @endphp
                        <div class="rounded-lg py-2 text-center text-xs font-medium
                            {{ $entry?->availability === 'in_season' ? 'bg-green-100 text-green-800' :
                               ($entry?->availability === 'limited' ? 'bg-amber-100 text-amber-800' : 'bg-stone-50 text-stone-300') }}">
                            {{ $month }}
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-5 mt-4 text-xs text-stone-500">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-green-100 rounded inline-block"></span> In season</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-amber-100 rounded inline-block"></span> Limited</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 bg-stone-100 rounded inline-block"></span> Off season</span>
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
                <p class="font-semibold text-stone-800 text-sm mb-1">Authenticity Seal</p>
                <p class="text-xs text-stone-500">Scan this QR code to verify the authenticity of this product.</p>
                @if($product->authenticitySeal->isVerified())
                    <span class="inline-flex items-center gap-1 mt-2 text-xs text-green-700 bg-green-50 border border-green-200 px-2.5 py-1 rounded-full font-medium">
                        ✓ Verified by LGU
                    </span>
                @endif
            </div>
        </div>
    @endif

</div>
