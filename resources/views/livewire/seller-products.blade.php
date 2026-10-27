<div>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2">
            <span class="bg-stone-100 text-stone-700 text-xs font-bold px-2.5 py-1 rounded-full tabular-nums">{{ $products->total() }}</span>
            <p class="text-sm text-stone-500">{{ __('seller.products_listed_count', ['count' => $products->total()]) }}</p>
        </div>
        <a href="{{ route('seller.products.create') }}"
           class="inline-flex items-center justify-center gap-2 w-full sm:w-auto min-h-[44px] bg-brand-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-700 active:scale-95 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ __('seller.add_product') }}
        </a>
    </div>

    <div wire:loading.block wire:target="gotoPage,nextPage,previousPage">
        <x-ui.skeleton variant="list-item" count="4" />
    </div>

    <div wire:loading.remove wire:target="gotoPage,nextPage,previousPage">
    @if($products->isEmpty())
        <x-ui.empty-state icon="📦" :title="__('seller.products_empty_heading')" :body="__('seller.add_first_product_to_sell')">
            <x-ui.button :href="route('seller.products.create')">{{ __('seller.add_first_product_button') }}</x-ui.button>
        </x-ui.empty-state>
    @else
        {{-- Desktop table --}}
        <div class="hidden sm:block bg-white rounded-2xl border border-stone-200 overflow-x-auto">
            <table class="w-full text-sm min-w-[640px]">
                <thead class="bg-stone-50 border-b border-stone-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_product') }}</th>
                        <th class="px-5 py-3 text-left text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_category') }}</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_price') }}</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_stock') }}</th>
                        <th class="px-5 py-3 text-center text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_status') }}</th>
                        <th class="px-5 py-3 text-right text-xs font-semibold text-stone-500 uppercase tracking-wide">{{ __('seller.table_actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($products as $product)
                        <tr class="hover:bg-stone-50 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($product->thumbnail)
                                        <img src="{{ storage_url($product->thumbnail) }}" alt="{{ $product->localized_name }}" class="w-10 h-10 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-brand-50 flex items-center justify-center text-base shrink-0">
                                            {{ $product->category->icon ?? '🛒' }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 truncate max-w-[180px]">{{ $product->localized_name }}</p>
                                        @if($product->isHiddenByFeedback())
                                            <span class="inline-flex mt-0.5 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-danger-100 text-danger-700">{{ __('reputation.hidden_badge') }}</span>
                                            <p class="text-[11px] text-danger-700 leading-snug mt-0.5 whitespace-normal">{{ trans_choice('reputation.hidden_needs', $needed = \App\Services\ProductFeedback::summary($product)['needed'], ['count' => $needed]) }}</p>
                                        @endif
                                        @if($product->listing_status !== 'approved')
                                            <span class="inline-flex mt-0.5 text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $product->listing_status === 'rejected' ? 'bg-danger-100 text-danger-700' : 'bg-warning-100 text-warning-800' }}">{{ __('listing.status_' . $product->listing_status) }}</span>
                                            @if($product->listing_status === 'rejected' && $product->listing_note)
                                                <p class="text-[11px] text-danger-700 leading-snug mt-0.5 whitespace-normal">{{ $product->listing_note }}</p>
                                            @endif
                                        @endif
                                        @if($product->featured)
                                            <span class="text-[11px] text-brand-600 font-medium">{{ __('seller.featured_badge') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-stone-500 text-xs">{{ $product->category->localized_name }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-brand-600"><x-ui.price :amount="$product->price" /></td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="{{ $product->stock === 0 ? 'text-danger-500 font-semibold' : ($product->stock <= 5 ? 'text-warning-600 font-semibold' : 'text-stone-600') }}">
                                    {{ $product->stock }}
                                </span>
                                @if($product->stock === 0)
                                    <span class="ml-1 text-[11px] text-danger-500">{{ __('seller.sold_out_badge') }}</span>
                                @elseif($product->stock <= 5)
                                    <span class="ml-1 text-[11px] text-warning-500">{{ __('seller.low_badge') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <button wire:click="toggleActive({{ $product->id }})"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold transition-colors
                                               {{ $product->active ? 'bg-success-100 text-success-700 hover:bg-success-200' : 'bg-stone-100 text-stone-500 hover:bg-stone-200' }}">
                                    {{ $product->active ? __('seller.active_bullet') : __('seller.hidden_bullet') }}
                                </button>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('seller.products.edit', $product) }}"
                                       class="min-h-[44px] inline-flex items-center text-xs px-3 py-1.5 border border-stone-300 rounded-xl hover:bg-stone-50 font-medium transition-colors">
                                        {{ __('seller.edit_button') }}
                                    </a>
                                    <button wire:click="delete({{ $product->id }})" wire:confirm="{{ __('seller.delete_confirm_named', ['name' => $product->localized_name]) }}"
                                            class="min-h-[44px] inline-flex items-center text-xs px-3 py-1.5 border border-danger-200 text-danger-600 rounded-xl hover:bg-danger-50 font-medium transition-colors">
                                        {{ __('seller.delete_button') }}
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($products->hasPages())
                <div class="px-5 py-4 border-t border-stone-100">{{ $products->links() }}</div>
            @endif
        </div>

        {{-- Mobile cards --}}
        <div class="sm:hidden space-y-3">
            @foreach($products as $product)
                <div class="bg-white rounded-2xl border border-stone-200 p-4">
                    <div class="flex items-center gap-3 mb-3">
                        @if($product->thumbnail)
                            <img src="{{ storage_url($product->thumbnail) }}" alt="{{ $product->localized_name }}" class="w-12 h-12 rounded-xl object-cover shrink-0" loading="lazy" decoding="async">
                        @else
                            <div class="w-12 h-12 rounded-xl bg-brand-50 flex items-center justify-center text-xl shrink-0">
                                {{ $product->category->icon ?? '🛒' }}
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-stone-800 truncate">{{ $product->localized_name }}</p>
                            <p class="text-xs text-stone-400">{{ $product->category->localized_name }}</p>
                            @if($product->isHiddenByFeedback())
                                <span class="inline-flex mt-0.5 text-[11px] font-semibold px-2 py-0.5 rounded-full bg-danger-100 text-danger-700">{{ __('reputation.hidden_badge') }}</span>
                                <p class="text-[11px] text-danger-700 leading-snug mt-0.5 whitespace-normal">{{ trans_choice('reputation.hidden_needs', $needed = \App\Services\ProductFeedback::summary($product)['needed'], ['count' => $needed]) }}</p>
                            @endif
                            @if($product->listing_status !== 'approved')
                                <span class="inline-flex mt-0.5 text-[11px] font-semibold px-2 py-0.5 rounded-full {{ $product->listing_status === 'rejected' ? 'bg-danger-100 text-danger-700' : 'bg-warning-100 text-warning-800' }}">{{ __('listing.status_' . $product->listing_status) }}</span>
                                @if($product->listing_status === 'rejected' && $product->listing_note)
                                    <p class="text-[11px] text-danger-700 leading-snug mt-0.5 whitespace-normal">{{ $product->listing_note }}</p>
                                @endif
                            @endif
                        </div>
                        <button wire:click="toggleActive({{ $product->id }})"
                                class="min-h-[44px] px-3 py-1 rounded-full text-xs font-semibold shrink-0
                                       {{ $product->active ? 'bg-success-100 text-success-700' : 'bg-stone-100 text-stone-500' }}">
                            {{ $product->active ? __('seller.active_label') : __('seller.hidden_label') }}
                        </button>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex gap-4 text-sm">
                            <span class="font-bold text-brand-600"><x-ui.price :amount="$product->price" /></span>
                            <span class="{{ $product->stock <= 5 ? 'text-danger-500' : 'text-stone-500' }}">
                                {{ __('seller.table_stock') }}: {{ $product->stock }}
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('seller.products.edit', $product) }}"
                               class="text-xs px-3.5 py-2.5 min-h-[44px] flex items-center border border-stone-300 rounded-xl hover:bg-stone-50 font-medium">{{ __('seller.edit_button') }}</a>
                            <button wire:click="delete({{ $product->id }})" wire:confirm="{{ __('seller.delete_confirm_generic') }}"
                                    class="text-xs px-3.5 py-2.5 min-h-[44px] border border-danger-200 text-danger-600 rounded-xl hover:bg-danger-50 font-medium">{{ __('seller.delete_button') }}</button>
                        </div>
                    </div>
                </div>
            @endforeach
            @if($products->hasPages())
                <div class="mt-4">{{ $products->links() }}</div>
            @endif
        </div>
    @endif
    </div>
</div>
