<x-layouts.app title="My Cart">
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-8 flex items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-stone-800">My Cart</h1>
                <p class="text-stone-500 text-sm mt-1">Review items before placing your order.</p>
            </div>
            <a href="{{ route('catalog') }}"
               class="border border-stone-300 text-stone-700 rounded-xl px-4 py-2 font-medium text-sm hover:bg-stone-50 transition-colors inline-flex items-center gap-2 shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                Add More
            </a>
        </div>
        <livewire:buyer-cart />
    </div>
</x-layouts.app>
