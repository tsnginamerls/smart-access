<div class="space-y-5">
    <div role="tablist" class="flex gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm overflow-x-auto">
        @foreach(\App\Services\SalesReport::TYPES as $value)
            <button type="button" role="tab" wire:click="$set('type', '{{ $value }}')" aria-selected="{{ $table['type'] === $value ? 'true' : 'false' }}"
                    class="flex-1 min-h-[44px] px-3 rounded-xl text-sm font-semibold whitespace-nowrap transition-colors {{ $table['type'] === $value ? 'bg-stone-900 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800' }}">
                {{ __('reports.type_' . $value, [], 'en') }}
            </button>
        @endforeach
    </div>

    <div class="flex flex-wrap items-end gap-3">
        <x-report-period :period="$period" locale="en" />
        <select wire:model.live="municipality" aria-label="Town"
                class="min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            <option value="">All towns</option>
            @foreach(\App\Models\Seller::MUNICIPALITIES as $town)
                <option value="{{ $town }}">{{ $town }}</option>
            @endforeach
        </select>
        <select wire:model.live="sellerId" aria-label="Seller"
                class="min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400 max-w-full">
            <option value="0">All sellers</option>
            @foreach($sellerOptions as $opt)
                <option value="{{ $opt->id }}">{{ $opt->business_name }}</option>
            @endforeach
        </select>
        @if($productOptions->isNotEmpty())
            <select wire:model.live="productId" aria-label="Product"
                    class="min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400 max-w-full">
                <option value="0">All products</option>
                @foreach($productOptions as $p)
                    <option value="{{ $p->id }}">{{ $p->name_en }}</option>
                @endforeach
            </select>
        @endif
        <select wire:model.live="status" aria-label="Order status"
                class="min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400"
                title="Applies to the Order status and Order list reports">
            <option value="">All statuses</option>
            @foreach(\App\Services\SalesReport::ORDER_STATUSES as $s)
                <option value="{{ $s }}">{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    @if($status && ! in_array($table['type'], \App\Services\SalesReport::STATUS_FILTERED, true))
        <p class="text-xs text-stone-500 -mt-2">{{ __('reports.status_filter_note', [], 'en') }}</p>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="text-base font-bold text-stone-800">{{ __('reports.title_' . $table['type'], [], 'en') }}</h2>
            <p class="text-xs text-stone-500">{{ $periodLabel }}{{ $municipality ? ' · ' . $municipality : '' }} · {{ __('reports.desc_' . $table['type'], [], 'en') }}</p>
        </div>
        <x-ui.button variant="neutral" size="sm" :href="route('admin.reports.print', $params + ['autoprint' => 1])" target="_blank">🖨️ Print</x-ui.button>
        <x-ui.button variant="neutral" size="sm" :href="route('admin.reports.export', $params)">⬇️ Download CSV (Excel)</x-ui.button>
        <x-ui.button variant="neutral" size="sm" :href="route('admin.reports.pdf', $params)">📄 Download PDF</x-ui.button>
    </div>

    <div wire:loading.class="opacity-60" wire:target="type,period,from,to,municipality,sellerId,productId,status" class="space-y-5 transition-opacity">
        @include('partials.report-summary', ['summary' => $summary, 'loc' => 'en', 'admin' => true])

        @if($table['type'] === 'orders' && $cancellationRate !== null)
            <p class="text-sm text-stone-600">Cancellation rate of orders placed in this period: <strong class="{{ $cancellationRate > 20 ? 'text-danger-700' : 'text-stone-800' }}">{{ $cancellationRate }}%</strong></p>
        @endif

        <x-ui.card padding="none" class="overflow-hidden">
            @include('partials.report-table', ['table' => $table, 'loc' => 'en', 'limit' => 50])
        </x-ui.card>
    </div>

    <details class="text-xs text-stone-500 bg-white border border-stone-200 rounded-2xl p-4">
        <summary class="font-semibold text-stone-700 cursor-pointer">How these numbers are calculated</summary>
        <p class="mt-2 leading-relaxed">{{ __('reports.rules', [], 'en') }} Delivery fees are listed separately: they are charged to the buyer for logistics and are never part of a seller's earnings. Commission settlements are on the Commission page.</p>
    </details>
</div>
