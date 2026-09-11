<x-layouts.app title="Product Authenticity Verification">

    <div class="max-w-lg mx-auto px-4 py-12">

        {{-- Hero status banner --}}
        @if($seal->isVerified())
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg shadow-green-100">
                    <svg class="w-10 h-10 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-green-700 mb-2">Authenticity Verified</h1>
                <p class="text-stone-500 text-sm max-w-sm mx-auto">This product has been registered and verified in the Smart Market system.</p>
                <div class="inline-flex items-center gap-1.5 mt-3 bg-green-100 text-green-700 border border-green-200 text-xs font-semibold px-3 py-1.5 rounded-full">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    LGU-Certified Genuine Product
                </div>
            </div>
        @else
            <div class="text-center mb-8">
                <div class="w-20 h-20 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg shadow-amber-100">
                    <svg class="w-10 h-10 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <h1 class="text-3xl font-bold text-amber-700 mb-2">Verification Pending</h1>
                <p class="text-stone-500 text-sm max-w-sm mx-auto">This product is registered in Smart Market but is awaiting LGU verification.</p>
                <div class="inline-flex items-center gap-1.5 mt-3 bg-amber-100 text-amber-700 border border-amber-200 text-xs font-semibold px-3 py-1.5 rounded-full">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Awaiting LGU Review
                </div>
            </div>
        @endif

        {{-- Product card --}}
        <div class="bg-white border {{ $seal->isVerified() ? 'border-green-200' : 'border-amber-200' }} rounded-2xl overflow-hidden shadow-sm">

            {{-- Top border accent --}}
            <div class="h-1 {{ $seal->isVerified() ? 'bg-gradient-to-r from-green-500 to-green-400' : 'bg-gradient-to-r from-amber-500 to-amber-400' }}"></div>

            {{-- Product header --}}
            <div class="px-6 py-5 flex items-center gap-4 border-b {{ $seal->isVerified() ? 'bg-green-50 border-green-100' : 'bg-amber-50 border-amber-100' }}">
                @if($seal->product->thumbnail)
                    <img src="{{ asset('storage/' . $seal->product->thumbnail) }}"
                         class="w-16 h-16 rounded-xl object-cover border {{ $seal->isVerified() ? 'border-green-200' : 'border-amber-200' }} shrink-0"
                         alt="{{ $seal->product->name_en }}"
                         loading="lazy" decoding="async">
                @else
                    <div class="w-16 h-16 rounded-xl {{ $seal->isVerified() ? 'bg-green-100' : 'bg-amber-100' }} flex items-center justify-center text-3xl shrink-0">
                        {{ $seal->product->category->icon ?? '🛍️' }}
                    </div>
                @endif
                <div class="min-w-0">
                    <h2 class="text-xl font-bold text-stone-800 truncate">{{ $seal->product->name_bisaya ?: $seal->product->name_en }}</h2>
                    @if($seal->product->name_bisaya && $seal->product->name_bisaya !== $seal->product->name_en)
                        <p class="text-sm text-stone-400 italic">"{{ $seal->product->name_en }}"</p>
                    @endif
                </div>
            </div>

            {{-- Details --}}
            <div class="px-6 py-5 space-y-5">

                <div class="flex items-center gap-4">
                    <div class="w-9 h-9 rounded-xl bg-stone-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-stone-400 font-semibold uppercase tracking-wider mb-0.5">Seller</p>
                        <p class="text-sm font-semibold text-stone-700">{{ $seal->product->seller->user->name }}</p>
                        @if($seal->product->seller->business_name)
                            <p class="text-xs text-stone-500">{{ $seal->product->seller->business_name }}</p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="w-9 h-9 rounded-xl bg-stone-100 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-stone-400 font-semibold uppercase tracking-wider mb-0.5">Origin</p>
                        <p class="text-sm font-semibold text-stone-700">{{ $seal->product->barangay->name }}</p>
                        <p class="text-xs text-stone-500">{{ $seal->product->barangay->municipality }}, {{ $seal->product->barangay->province }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <div class="w-9 h-9 rounded-xl {{ $seal->isVerified() ? 'bg-green-100' : 'bg-amber-100' }} flex items-center justify-center shrink-0">
                        @if($seal->isVerified())
                            <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                            </svg>
                        @else
                            <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs text-stone-400 font-semibold uppercase tracking-wider mb-0.5">LGU Verification</p>
                        @if($seal->isVerified())
                            <p class="text-sm font-semibold text-green-700">Verified by LGU</p>
                            <p class="text-xs text-stone-500">
                                Verified by {{ $seal->verifier->name }} on {{ $seal->verified_at->format('M d, Y') }}
                            </p>
                        @else
                            <p class="text-sm font-semibold text-amber-700">Pending LGU Verification</p>
                            <p class="text-xs text-stone-500">This product is registered but not yet verified by the LGU.</p>
                        @endif
                    </div>
                </div>

            </div>

            {{-- CTA --}}
            <div class="px-6 pb-6">
                <a href="{{ route('products.show', $seal->product) }}"
                   class="flex items-center justify-center gap-2 w-full text-center bg-orange-600 text-white font-semibold py-3 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all shadow-sm shadow-orange-200">
                    View Product Page
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <p class="text-center text-xs text-stone-400 mt-6">
            Scanned on {{ now()->format('F d, Y \a\t h:i A') }} &middot; Smart Market Philippines
        </p>
    </div>

</x-layouts.app>
