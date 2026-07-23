<x-layouts.app title="Home">

    {{-- Hero --}}
    <section class="relative overflow-hidden text-white" style="min-height: 88vh; display: flex; align-items: center;">

        {{-- Background photo --}}
        <div class="absolute inset-0">
            <img src="{{ asset('images/hero-bg.png') }}"
                 alt="Smart Market — Authentic Local Marketplace"
                 class="w-full h-full object-cover object-center">
            {{-- Gradient overlay: dark on left for readability, subtle tint overall --}}
            <div class="absolute inset-0" style="background: linear-gradient(105deg, rgba(15,10,5,0.72) 0%, rgba(15,10,5,0.55) 45%, rgba(15,10,5,0.30) 100%);"></div>
            {{-- Subtle vignette --}}
            <div class="absolute inset-0" style="background: radial-gradient(ellipse at 60% 50%, transparent 30%, rgba(0,0,0,0.35) 100%);"></div>
        </div>

        {{-- Content --}}
        <div class="relative w-full max-w-6xl mx-auto px-5 sm:px-8 py-24 sm:py-32">
            <div class="max-w-xl">

                {{-- Location badge --}}
                <span class="inline-flex items-center gap-2 bg-white/15 text-white/90 text-xs font-semibold px-4 py-2 rounded-full mb-6 backdrop-blur-sm border border-white/20 shadow-sm">
                    <span class="text-base leading-none">🇵🇭</span>
                    Carrascal · Cantilan · Madrid · Carmen · Lanuza, Surigao del Sur
                </span>

                {{-- Headline --}}
                <h1 class="font-extrabold leading-tight mb-5"
                    style="font-size: clamp(2.4rem, 5vw, 3.75rem); text-shadow: 0 2px 24px rgba(0,0,0,0.45);">
                    Authentic Local<br>
                    <span style="color: #fbbf24; text-shadow: 0 2px 24px rgba(0,0,0,0.5);">Marketplace</span>
                </h1>

                {{-- Sub-text --}}
                <p class="text-white/85 text-lg sm:text-xl mb-10 leading-relaxed max-w-md"
                   style="text-shadow: 0 1px 8px rgba(0,0,0,0.5);">
                    Fresh produce, handcrafted delicacies, and woven goods — directly from the makers of Surigao del Sur.
                </p>

                {{-- CTA buttons --}}
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('catalog') }}"
                       class="inline-flex items-center justify-center gap-2.5 bg-orange-500 hover:bg-orange-600 active:scale-95 text-white font-bold px-8 py-4 rounded-2xl transition-all shadow-xl shadow-orange-900/30 text-base">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        Browse Products
                    </a>
                    <a href="{{ route('marketplace.map') }}"
                       class="inline-flex items-center justify-center gap-2.5 bg-white/15 hover:bg-white/25 active:scale-95 border border-white/30 text-white font-semibold px-8 py-4 rounded-2xl transition-all backdrop-blur-sm text-base">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                        View Seller Map
                    </a>
                </div>

                {{-- Trust chips --}}
                <div class="flex flex-wrap gap-3 mt-9">
                    @foreach(['🛡️ LGU-Verified Sellers', '📦 Direct from Farmers', '📲 SMS Order Alerts'] as $chip)
                        <span class="inline-flex items-center gap-1.5 bg-black/30 backdrop-blur-sm text-white/80 text-xs font-medium px-3.5 py-1.5 rounded-full border border-white/15">
                            {{ $chip }}
                        </span>
                    @endforeach
                </div>

            </div>
        </div>

        {{-- Scroll hint --}}
        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 flex flex-col items-center gap-1 animate-bounce opacity-60">
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </div>
    </section>

    {{-- Impact Counter --}}
    <section class="bg-stone-900 text-white py-12" x-data="impactCounter()">
        <div class="max-w-5xl mx-auto px-4">
            <p class="text-center text-stone-500 text-xs font-semibold uppercase tracking-widest mb-8">Real Impact in Surigao del Sur</p>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-px bg-stone-700 rounded-2xl overflow-hidden">
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.families"></div>
                    <div class="text-stone-400 text-sm leading-tight">Families<br>Supported</div>
                </div>
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.earnings"></div>
                    <div class="text-stone-400 text-sm leading-tight">Total<br>Earnings</div>
                </div>
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.orders"></div>
                    <div class="text-stone-400 text-sm leading-tight">Orders<br>Completed</div>
                </div>
                <div class="bg-stone-900 px-6 py-8 text-center">
                    <div class="text-3xl sm:text-4xl font-bold text-orange-400 tabular-nums mb-2" x-text="display.sellers"></div>
                    <div class="text-stone-400 text-sm leading-tight">LGU-Verified<br>Sellers</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured Products --}}
    <section class="max-w-7xl mx-auto px-4 py-12">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold text-stone-800">Featured Products</h2>
                <p class="text-stone-500 text-sm mt-1">Handpicked from local makers</p>
            </div>
            <a href="{{ route('catalog') }}" class="text-sm font-medium text-orange-600 hover:text-orange-700 flex items-center gap-1">
                View all
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
        <livewire:product-grid :featured="true" />
    </section>

    {{-- Category Quick Links --}}
    <section class="bg-white border-y border-stone-200 py-10">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-bold text-stone-800">Shop by Category</h2>
                <a href="{{ route('catalog') }}" class="text-sm text-orange-600 hover:underline font-medium">Browse all →</a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
                @foreach(\App\Models\Category::where('active', true)->get() as $cat)
                    <a href="{{ route('catalog') }}?categoryId={{ $cat->id }}"
                       class="flex flex-col items-center gap-2 p-3 rounded-xl border border-transparent hover:bg-orange-50 hover:text-orange-700 hover:border-orange-200 hover:shadow-sm transition-all text-stone-600 group active:scale-95">
                        <span class="text-2xl sm:text-3xl leading-none">{{ $cat->icon }}</span>
                        <span class="text-xs font-medium text-center leading-tight">{{ $cat->name_en }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Harvest Calendar Teaser --}}
    <section class="max-w-7xl mx-auto px-4 pb-12">
        <div class="bg-gradient-to-r from-green-600 to-emerald-500 rounded-2xl p-6 sm:p-8 text-white flex flex-col sm:flex-row items-center gap-6">
            <div class="text-4xl sm:text-5xl shrink-0">🌾</div>
            <div class="flex-1 text-center sm:text-left">
                <h2 class="text-xl font-bold mb-1">Harvest Calendar</h2>
                <p class="text-green-100 text-sm">Some products are only available in season. Subscribe to get notified when your favorite item is back.</p>
            </div>
            <a href="{{ route('harvest.calendar') }}"
               class="shrink-0 bg-white text-green-700 font-semibold px-6 py-2.5 rounded-xl hover:bg-green-50 active:scale-95 transition-all whitespace-nowrap">
                View Harvest Calendar →
            </a>
        </div>
    </section>

    {{-- Seller CTA --}}
    <section class="bg-orange-50 border-t border-orange-100 py-16 px-4">
        <div class="max-w-4xl mx-auto text-center">
            <p class="text-orange-600 text-sm font-semibold uppercase tracking-widest mb-3">Are you a local maker?</p>
            <h2 class="text-3xl sm:text-4xl font-bold text-stone-800 mb-3">Join Smart Market</h2>
            <p class="text-stone-500 mb-8 max-w-md mx-auto leading-relaxed">Sell your products to buyers across the region. LGU-verified for buyer trust and greater reach.</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-10">
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    Free to register
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    LGU-verified badge
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    SMS order alerts
                </div>
                <div class="flex items-center gap-2 text-stone-600 text-sm">
                    <div class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    Authenticity seal &amp; QR
                </div>
            </div>
            <a href="{{ route('register.seller') }}"
               class="inline-flex items-center gap-2 bg-orange-600 text-white font-semibold px-8 py-3.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all shadow-md shadow-orange-200">
                Register as Seller
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </section>

    <script>
    function impactCounter() {
        function animateCount(from, to, setter, prefix = '', suffix = '') {
            const dur = 1200, step = 16;
            let current = from, start = null;
            const tick = ts => {
                if (!start) start = ts;
                const prog = Math.min((ts - start) / dur, 1);
                const eased = 1 - Math.pow(1 - prog, 3);
                current = Math.floor(from + (to - from) * eased);
                setter(prefix + current.toLocaleString() + suffix);
                if (prog < 1) requestAnimationFrame(tick);
                else setter(prefix + to.toLocaleString() + suffix);
            };
            requestAnimationFrame(tick);
        }
        return {
            display: { families: '—', earnings: '—', orders: '—', sellers: '—' },
            init() {
                fetch('/api/impact')
                    .then(r => r.json())
                    .then(d => {
                        animateCount(0, d.families_supported, v => this.display.families = v);
                        animateCount(0, parseFloat(d.total_earnings), v => this.display.earnings = '₱' + v.toLocaleString());
                        animateCount(0, d.orders_completed, v => this.display.orders = v);
                        animateCount(0, d.active_sellers, v => this.display.sellers = v);
                    })
                    .catch(() => {
                        this.display = { families: '0', earnings: '₱0', orders: '0', sellers: '0' };
                    });
            }
        }
    }
    </script>

</x-layouts.app>
