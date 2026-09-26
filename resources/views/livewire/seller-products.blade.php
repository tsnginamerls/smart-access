<div>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <div class="flex items-center gap-2">
            <span class="bg-stone-100 text-stone-700 text-xs font-bold px-2.5 py-1 rounded-full tabular-nums">{{ $products->total() }}</span>
            <p class="text-sm text-stone-500">{{ __('seller.products_listed_count', ['count' => $products->total()]) }}</p>
        </div>
        <a href="{{ route('seller.products.create') }}"
           class="inline-flex items-center justify-center gap-2 w-full sm:w-auto bg-orange-600 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-orange-700 active:scale-95 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ __('seller.add_product') }}
        </a>
    </div>

    @if($products->isEmpty())
        <div class="text-center py-20 bg-white rounded-2xl border border-stone-200">
            <div class="w-16 h-16 rounded-full bg-orange-50 flex items-center justify-center mx-auto mb-4">
                <svg class="w-8 h-8 text-orange-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
            <p class="text-stone-500 font-medium mb-1">{{ __('seller.products_empty_heading') }}</p>
            <p class="text-stone-400 text-sm mb-5">{{ __('seller.add_first_product_to_sell') }}</p>
            <a href="{{ route('seller.products.create') }}"
               class="inline-block bg-orange-600 text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-orange-700 active:scale-95 transition-all">
                {{ __('seller.add_first_product_button') }}
            </a>
        </div>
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
                                        <img src="{{ storage_url($product->thumbnail) }}" alt="{{ $product->name_en }}" class="w-10 h-10 rounded-lg object-cover shrink-0" loading="lazy" decoding="async">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-orange-50 flex items-center justify-center text-base shrink-0">
                                            {{ $product->category->icon ?? '🛒' }}
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 truncate max-w-[180px]">{{ $product->name_en }}</p>
                                        @if($product->featured)
                                            <span class="text-[10px] text-orange-600 font-medium">{{ __('seller.featured_badge') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-stone-500 text-xs">{{ $product->category->name_en }}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-orange-600">₱{{ number_format($product->price, 2) }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <span class="{{ $product->stock === 0 ? 'text-red-500 font-semibold' : ($product->stock <= 5 ? 'text-amber-600 font-semibold' : 'text-stone-600') }}">
                                    {{ $product->stock }}
                                </span>
                                @if($product->stock === 0)
                                    <span class="ml-1 text-[10px] text-red-500">{{ __('seller.sold_out_badge') }}</span>
                                @elseif($product->stock <= 5)
                                    <span class="ml-1 text-[10px] text-amber-500">{{ __('seller.low_badge') }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <button wire:click="toggleActive({{ $product->id }})"
                                        class="px-2.5 py-1 rounded-full text-xs font-semibold transition-colors
                                               {{ $product->active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-stone-100 text-stone-500 hover:bg-stone-200' }}">
                                    {{ $product->active ? __('seller.active_bullet') : __('seller.hidden_bullet') }}
                                </button>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('seller.products.edit', $product) }}"
                                       class="text-xs px-3 py-1.5 border border-stone-300 rounded-lg hover:bg-stone-50 font-medium transition-colors">
                                        {{ __('seller.edit_button') }}
                                    </a>
                                    <button wire:click="delete({{ $product->id }})" wire:confirm="{{ __('seller.delete_confirm_named', ['name' => $product->name_en]) }}"
                                            class="text-xs px-3 py-1.5 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 font-medium transition-colors">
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
                            <img src="{{ storage_url($product->thumbnail) }}" alt="{{ $product->name_en }}" class="w-12 h-12 rounded-xl object-cover shrink-0" loading="lazy" decoding="async">
                        @else
                            <div class="w-12 h-12 rounded-xl bg-orange-50 flex items-center justify-center text-xl shrink-0">
                                {{ $product->category->icon ?? '🛒' }}
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-stone-800 truncate">{{ $product->name_en }}</p>
                            <p class="text-xs text-stone-400">{{ $product->category->name_en }}</p>
                        </div>
                        <button wire:click="toggleActive({{ $product->id }})"
                                class="px-2.5 py-1 rounded-full text-xs font-semibold shrink-0
                                       {{ $product->active ? 'bg-green-100 text-green-700' : 'bg-stone-100 text-stone-500' }}">
                            {{ $product->active ? __('seller.active_label') : __('seller.hidden_label') }}
                        </button>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex gap-4 text-sm">
                            <span class="font-bold text-orange-600">₱{{ number_format($product->price, 2) }}</span>
                            <span class="{{ $product->stock <= 5 ? 'text-red-500' : 'text-stone-500' }}">
                                {{ __('seller.table_stock') }}: {{ $product->stock }}
                            </span>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('seller.products.edit', $product) }}"
                               class="text-xs px-3.5 py-2.5 min-h-[40px] flex items-center border border-stone-300 rounded-lg hover:bg-stone-50 font-medium">{{ __('seller.edit_button') }}</a>
                            <button wire:click="delete({{ $product->id }})" wire:confirm="{{ __('seller.delete_confirm_generic') }}"
                                    class="text-xs px-3.5 py-2.5 min-h-[40px] border border-red-200 text-red-600 rounded-lg hover:bg-red-50 font-medium">{{ __('seller.delete_button') }}</button>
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
