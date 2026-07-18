<x-layouts.app title="Order Detail">
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-6">
            <a href="{{ route('buyer.orders') }}"
               class="inline-flex items-center gap-1.5 text-sm text-stone-500 hover:text-orange-600 font-medium transition-colors group">
                <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Back to Orders
            </a>
            <h1 class="text-2xl font-bold text-stone-800 mt-3">Order Details</h1>
            <p class="text-stone-500 text-sm mt-0.5">Full breakdown of your order.</p>
        </div>
        <livewire:buyer-order-detail :order="$order" />
    </div>
</x-layouts.app>
