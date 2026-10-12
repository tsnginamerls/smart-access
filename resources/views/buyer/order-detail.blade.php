<x-layouts.app :title="__('buyer.order_detail_page_title')">
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-6">
            <a href="{{ route('buyer.orders') }}"
               class="inline-flex items-center gap-1.5 min-h-[44px] text-sm text-stone-500 hover:text-brand-600 font-medium transition-colors group">
                <svg class="w-4 h-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                {{ __('buyer.back_to_orders') }}
            </a>
            <h1 class="text-2xl font-bold text-stone-800 mt-3">{{ __('buyer.order_details_heading') }}</h1>
            <p class="text-stone-500 text-sm mt-0.5">{{ __('buyer.order_details_subtitle') }}</p>
        </div>

        @if(request('payment') === 'cancelled')
            <x-ui.flash type="warning" class="mb-6">
                <p class="font-semibold">{{ __('buyer.payment_not_completed_title') }}</p>
                <p class="mt-0.5">{{ __('buyer.payment_not_completed_body') }}</p>
            </x-ui.flash>
        @endif

        <livewire:buyer-order-detail :order="$order" />
    </div>
</x-layouts.app>
