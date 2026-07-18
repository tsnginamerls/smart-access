<x-layouts.app title="Home">

    {{-- Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-orange-600 via-orange-600 to-amber-500 text-white py-20 sm:py-28 px-4">
        {{-- Background pattern --}}
        <div class="absolute inset-0 opacity-10" style="background-image:radial-gradient(circle at 20% 50%, white 1px, transparent 1px),radial-gradient(circle at 80% 20%, white 1px, transparent 1px); background-size: 40px 40px;"></div>

        <div class="relative max-w-5xl mx-auto text-center">
            <span class="inline-block bg-white/20 text-white text-xs font-semibold px-4 py-1.5 rounded-full mb-5 backdrop-blur-sm border border-white/30">
                🇵🇭 Carrascal · Cantilan · Madrid · Carmen · Lanuza, Surigao del Sur
            </span>
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold mb-5 leading-tight">
                Authentic Local<br>
                <span class="text-amber-200">Marketplace</span>
            </h1>
            <p class="text-orange-100 text-lg sm:text-xl mb-10 max-w-2xl mx-auto leading-relaxed">
                Fresh produce, handcrafted delicacies, and woven goods — directly from the makers of Surigao del Sur.
            </p>
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('catalog') }}"
                   class="bg-white text-orange-700 font-semibold px-8 py-3.5 rounded-xl hover:bg-orange-50 active:scale-95 transition-all shadow-lg shadow-orange-900/20 flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    Browse Products
                </a>
                <a href="{{ route('marketplace.map') }}"
                   class="border-2 border-white/50 text-white font-semibold px-8 py-3.5 rounded-xl hover:bg-white/10 active:scale-95 transition-all flex items-center justify-center gap-2 backdrop-blur-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    View Seller Map
                </a>
            </div>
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
