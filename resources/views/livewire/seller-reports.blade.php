<div class="space-y-5">
    {{-- Report type --}}
    <div role="tablist" class="flex gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm overflow-x-auto">
        @foreach(\App\Services\SalesReport::SELLER_TYPES as $value)
            <button type="button" role="tab" wire:click="$set('type', '{{ $value }}')" aria-selected="{{ $table['type'] === $value ? 'true' : 'false' }}"
                    class="flex-1 min-h-[44px] px-3 rounded-xl text-sm font-semibold whitespace-nowrap transition-colors {{ $table['type'] === $value ? 'bg-brand-600 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800' }}">
                {{ __('reports.type_' . $value) }}
            </button>
        @endforeach
    </div>

    <x-report-period :period="$period" dark="bg-brand-600" />

    <div class="grid sm:grid-cols-2 gap-3">
        <x-ui.input as="select" wire:model.live="productId" :label="__('reports.filter_product')">
            <option value="0">{{ __('reports.all_products') }}</option>
            @foreach($productOptions as $p)
                <option value="{{ $p->id }}">{{ $p->localized_name }}</option>
            @endforeach
        </x-ui.input>
        <x-ui.input as="select" wire:model.live="status" :label="__('reports.filter_status')" :hint="in_array($table['type'], \App\Services\SalesReport::STATUS_FILTERED, true) ? null : __('reports.status_filter_note')">
            <option value="">{{ __('reports.all_statuses') }}</option>
            @foreach(\App\Services\SalesReport::ORDER_STATUSES as $s)
                <option value="{{ $s }}">{{ __('buyer.status_' . $s) }}</option>
            @endforeach
        </x-ui.input>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <div class="min-w-0 flex-1">
            <h2 class="text-base font-bold text-stone-800">{{ __('reports.title_' . $table['type']) }}</h2>
            <p class="text-xs text-stone-500">{{ $periodLabel }} · {{ __('reports.desc_' . $table['type']) }}</p>
        </div>
        <x-ui.button variant="neutral" size="sm" :href="route('seller.reports.print', $params + ['autoprint' => 1])" target="_blank">
            🖨️ {{ __('reports.print') }}
        </x-ui.button>
        <x-ui.button variant="neutral" size="sm" :href="route('seller.reports.export', $params)">
            ⬇️ {{ __('reports.export_csv') }}
        </x-ui.button>
        <x-ui.button variant="neutral" size="sm" :href="route('seller.reports.pdf', $params)">
            📄 {{ __('reports.export_pdf') }}
        </x-ui.button>
    </div>

    <div wire:loading.class="opacity-60" wire:target="type,period,from,to,productId,status" class="space-y-5 transition-opacity">
        @include('partials.report-summary', ['summary' => $summary, 'loc' => null, 'admin' => false])

        <x-ui.card padding="none" class="overflow-hidden">
            @include('partials.report-table', ['table' => $table, 'loc' => null, 'limit' => 50])
        </x-ui.card>
    </div>

    {{-- Commission owed --}}
    <x-ui.card :title="__('reports.commission_title')">
        <p class="text-sm text-stone-600">{{ __('reports.commission_rate', ['rate' => rtrim(rtrim(number_format($commission['rate'], 2), '0'), '.')]) }}</p>
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3">
            <div class="bg-stone-50 rounded-xl p-3">
                <dt class="text-[11px] text-stone-500">{{ __('reports.commission_earned_all') }}</dt>
                <dd class="text-lg font-bold tabular-nums text-stone-800"><x-ui.price :amount="$commission['earned_all']" /></dd>
            </div>
            <div class="bg-stone-50 rounded-xl p-3">
                <dt class="text-[11px] text-stone-500">{{ __('reports.commission_settled') }}</dt>
                <dd class="text-lg font-bold tabular-nums text-stone-800"><x-ui.price :amount="$commission['settled_all']" /></dd>
            </div>
            <div class="rounded-xl p-3 {{ $commission['balance'] > 0 ? 'bg-warning-50' : 'bg-success-50' }}">
                <dt class="text-[11px] text-stone-500">{{ __('reports.commission_balance') }}</dt>
                <dd class="text-lg font-bold tabular-nums {{ $commission['balance'] > 0 ? 'text-warning-800' : 'text-success-800' }}"><x-ui.price :amount="$commission['balance']" /></dd>
            </div>
        </dl>
        <p class="text-xs text-stone-500 mt-3">{{ __('reports.commission_note') }}</p>
    </x-ui.card>

    <details class="text-xs text-stone-500 bg-white border border-stone-200 rounded-2xl p-4">
        <summary class="font-semibold text-stone-700 cursor-pointer">{{ __('reports.rules_title') }}</summary>
        <p class="mt-2 leading-relaxed">{{ __('reports.rules') }}</p>
    </details>
</div>
