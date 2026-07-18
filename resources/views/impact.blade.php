<x-layouts.app title="Community Impact">
    <div class="max-w-4xl mx-auto px-4 py-10">

        {{-- Hero --}}
        <div class="text-center mb-12">
            <div class="inline-flex items-center justify-center w-14 h-14 bg-orange-100 rounded-2xl mb-5">
                <svg class="w-7 h-7 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
            </div>
            <h1 class="text-3xl sm:text-4xl font-bold text-stone-800 mb-3">Community Impact</h1>
            <p class="text-stone-500 text-base max-w-2xl mx-auto leading-relaxed">
                Real numbers. Real families. Real change.<br>
                How Smart Market is lifting smallholder entrepreneurs in Carrascal, Cantilan, Madrid, Carmen &amp; Lanuza, Surigao del Sur.
            </p>
        </div>

        {{-- Stats grid --}}
        <div x-data="impactData()" class="grid grid-cols-2 md:grid-cols-4 gap-5 mb-14">
            <div class="bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-2xl p-6 text-center group hover:shadow-md transition-shadow">
                <div class="w-10 h-10 bg-orange-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-5 h-5 text-orange-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <p class="text-3xl sm:text-4xl font-bold text-orange-600 mb-1" x-text="families">—</p>
                <p class="text-stone-600 text-xs font-semibold uppercase tracking-wide">Families Supported</p>
            </div>
            <div class="bg-gradient-to-br from-green-50 to-green-100 border border-green-200 rounded-2xl p-6 text-center group hover:shadow-md transition-shadow">
                <div class="w-10 h-10 bg-green-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-5 h-5 text-green-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <p class="text-3xl sm:text-4xl font-bold text-green-600 mb-1" x-text="'₱' + earnings">—</p>
                <p class="text-stone-600 text-xs font-semibold uppercase tracking-wide">Total Earnings</p>
            </div>
            <div class="bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-2xl p-6 text-center group hover:shadow-md transition-shadow">
                <div class="w-10 h-10 bg-blue-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-5 h-5 text-blue-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                </div>
                <p class="text-3xl sm:text-4xl font-bold text-blue-600 mb-1" x-text="orders">—</p>
                <p class="text-stone-600 text-xs font-semibold uppercase tracking-wide">Orders Completed</p>
            </div>
            <div class="bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200 rounded-2xl p-6 text-center group hover:shadow-md transition-shadow">
                <div class="w-10 h-10 bg-purple-200 rounded-xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-5 h-5 text-purple-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                </div>
                <p class="text-3xl sm:text-4xl font-bold text-purple-600 mb-1" x-text="sellers">—</p>
                <p class="text-stone-600 text-xs font-semibold uppercase tracking-wide">Verified Sellers</p>
            </div>
        </div>

        {{-- Three pillars --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-10">
            <div class="bg-white border border-stone-200 rounded-2xl p-6 text-center hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-orange-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="font-bold text-stone-800 mb-2">Local Economy</h3>
                <p class="text-stone-500 text-sm leading-relaxed">Money stays in the community. Every peso spent goes directly to local families.</p>
            </div>
            <div class="bg-white border border-stone-200 rounded-2xl p-6 text-center hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-green-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <h3 class="font-bold text-stone-800 mb-2">Verified Authenticity</h3>
                <p class="text-stone-500 text-sm leading-relaxed">LGU-backed authenticity seals protect buyers and honor genuine local craftsmanship.</p>
            </div>
            <div class="bg-white border border-stone-200 rounded-2xl p-6 text-center hover:shadow-md transition-shadow">
                <div class="w-12 h-12 bg-purple-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </div>
                <h3 class="font-bold text-stone-800 mb-2">Cultural Heritage</h3>
                <p class="text-stone-500 text-sm leading-relaxed">Preserving Bisaya food traditions and indigenous crafts for future generations.</p>
            </div>
        </div>

        {{-- Mission section --}}
        <div class="bg-stone-800 text-white rounded-2xl p-8 md:p-10 relative overflow-hidden">
            <div class="absolute top-0 right-0 w-40 h-40 bg-orange-600 opacity-10 rounded-full translate-x-16 -translate-y-16"></div>
            <div class="absolute bottom-0 left-0 w-32 h-32 bg-orange-400 opacity-10 rounded-full -translate-x-10 translate-y-10"></div>
            <div class="relative">
                <div class="flex items-center gap-2 mb-4">
                    <div class="w-8 h-0.5 bg-orange-400"></div>
                    <h2 class="text-sm font-bold text-orange-400 uppercase tracking-widest">Our Mission</h2>
                </div>
                <p class="text-xl font-bold text-white mb-4 leading-snug">
                    Empowering smallholder entrepreneurs, one sale at a time.
                </p>
                <p class="text-stone-300 leading-relaxed text-sm">
                    Smart Market connects local farmers, fishers, and artisans in Carrascal, Cantilan, Madrid, Carmen &amp; Lanuza with buyers across Surigao del Sur.
                    Every purchase supports a local family, preserves cultural heritage, and strengthens the community economy.
                    Together, we build a future where no talent goes unrecognized and no harvest goes unsold.
                </p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('catalog') }}" class="inline-flex items-center gap-1.5 bg-orange-600 text-white text-sm font-semibold px-4 py-2 rounded-xl hover:bg-orange-500 transition-colors">
                        Shop Local Products
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                    <a href="{{ route('register.seller') }}" class="inline-flex items-center gap-1.5 border border-stone-600 text-stone-300 hover:text-white hover:border-stone-400 text-sm font-medium px-4 py-2 rounded-xl transition-colors">
                        Become a Seller
                    </a>
                </div>
            </div>
        </div>

        <script>
        function impactData() {
            return {
                families: '—', earnings: '—', orders: '—', sellers: '—',
                init() {
                    fetch('/api/impact').then(r => r.json()).then(d => {
                        this.families = Number(d.families_supported).toLocaleString();
                        this.earnings  = Number(d.total_earnings).toLocaleString();
                        this.orders    = Number(d.orders_completed).toLocaleString();
                        this.sellers   = Number(d.active_sellers).toLocaleString();
                    });
                }
            }
        }
        </script>
    </div>
</x-layouts.app>
