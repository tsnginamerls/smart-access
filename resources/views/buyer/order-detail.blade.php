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

        @if(request('payment') === 'cancelled')
            <div class="flex items-start gap-3 bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 mb-6 text-sm text-amber-800">
                <svg class="w-4 h-4 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <div>
                    <p class="font-semibold">Payment wasn't completed</p>
                    <p class="text-amber-700 mt-0.5">You cancelled or closed the GCash checkout page. Your order is still saved — click "Pay with GCash" below to try again, or contact the seller about other payment options.</p>
                </div>
            </div>
        @endif

        <livewire:buyer-order-detail :order="$order" />
    </div>
</x-layouts.app>
