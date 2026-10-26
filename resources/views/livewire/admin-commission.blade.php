@php $peso = fn ($v) => '₱' . number_format((float) $v, 2); @endphp
<div class="space-y-5">
    {{-- Rates --}}
    <div class="grid lg:grid-cols-2 gap-5">
        <x-ui.card title="Default commission rate">
            <form wire:submit="saveDefaultRate" class="space-y-3">
                <p class="text-sm text-stone-600">The platform's share of each item's price on completed orders (never of the delivery fee). It applies to orders placed after you save; past orders keep the rate they were placed with.</p>
                <div class="flex items-end gap-2">
                    <x-ui.input type="number" step="0.01" min="0" max="{{ \App\Services\Commission::MAX_RATE }}" wire:model="defaultRate" label="Rate (%)" class="w-40" />
                    <x-ui.button type="submit" target="saveDefaultRate">Save</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Seller-specific rates">
            <form wire:submit="saveSellerRate" class="flex flex-wrap items-end gap-2">
                <x-ui.input as="select" wire:model="rateSellerId" label="Seller" class="flex-1 min-w-[12rem]">
                    <option value="">Choose a seller…</option>
                    @foreach($sellerOptions as $opt)
                        <option value="{{ $opt->id }}">{{ $opt->business_name }}</option>
                    @endforeach
                </x-ui.input>
                <x-ui.input type="number" step="0.01" min="0" max="{{ \App\Services\Commission::MAX_RATE }}" wire:model="sellerRate" label="Rate (%)" class="w-28" />
                <x-ui.button type="submit" target="saveSellerRate">Set</x-ui.button>
            </form>
            @if($overrides->isNotEmpty())
                <ul class="mt-4 divide-y divide-stone-100">
                    @foreach($overrides as $s)
                        <li class="flex items-center gap-3 py-2">
                            <span class="flex-1 text-sm text-stone-700 truncate">{{ $s->business_name }}</span>
                            <span class="text-sm font-bold tabular-nums">{{ rtrim(rtrim(number_format($s->commission_rate, 2), '0'), '.') }}%</span>
                            <x-ui.button size="sm" variant="ghost" wire:click="clearSellerRate({{ $s->id }})">Use default</x-ui.button>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-xs text-stone-400 mt-3">Every seller uses the default rate.</p>
            @endif
        </x-ui.card>
    </div>

    @if($withoutRate > 0)
        <x-ui.flash type="info">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <span class="flex-1">{{ number_format($withoutRate) }} order item(s) were placed before commissions existed, so they carry no commission. You can apply each seller's current rate to them — only do this if sellers agreed to it.</span>
                <x-ui.button size="sm" variant="neutral" wire:click="applyToPast" wire:confirm="Apply current commission rates to {{ $withoutRate }} older order item(s)? This changes what those sellers owe.">Apply current rates</x-ui.button>
            </div>
        </x-ui.flash>
    @endif

    {{-- Period + totals --}}
    <div class="flex flex-wrap items-end gap-3">
        <x-report-period :period="$period" locale="en" class="flex-1" />
        <x-ui.button variant="neutral" size="sm" wire:click="exportCsv">⬇️ Download CSV</x-ui.button>
    </div>
    <p class="text-xs text-stone-500 -mt-2">{{ $periodLabel }} — earned on orders completed in this period. Balances are all-time.</p>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3" wire:loading.class="opacity-60" wire:target="period,from,to">
        @foreach([['Gross sales', $totals['gross'], 'text-stone-900'], ['Commission earned', $totals['commission'], 'text-brand-700'], ['Settled in period', $totals['settled'], 'text-success-700'], ['Outstanding balance', $totals['balance'], $totals['balance'] > 0 ? 'text-warning-700' : 'text-stone-900']] as [$label, $value, $color])
            <x-ui.card padding="sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums {{ $color }}">{{ $peso($value) }}</p>
            </x-ui.card>
        @endforeach
    </div>

    {{-- Ledger --}}
    <x-ui.card padding="none" class="overflow-hidden">
        <div class="px-5 py-3 border-b border-stone-100">
            <h2 class="text-base font-bold text-stone-800">Commission ledger</h2>
        </div>
        <div class="overflow-x-auto" wire:loading.class="opacity-60" wire:target="period,from,to">
            <table class="w-full text-sm min-w-[860px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80 text-[11px] font-bold text-stone-400 uppercase tracking-wider">
                        <th class="px-5 py-3 text-left">Seller</th>
                        <th class="px-3 py-3 text-right">Rate</th>
                        <th class="px-3 py-3 text-right">Orders</th>
                        <th class="px-3 py-3 text-right">Gross</th>
                        <th class="px-3 py-3 text-right">Commission</th>
                        <th class="px-3 py-3 text-right">Seller net</th>
                        <th class="px-3 py-3 text-right">Balance (all time)</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($ledger as $row)
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-stone-800">{{ $row['seller']->business_name ?? $row['seller']->user?->name }}</p>
                                <p class="text-xs text-stone-400">{{ $row['seller']->municipality }} · earned {{ $peso($row['earned_all']) }}, settled {{ $peso($row['settled_all']) }}</p>
                            </td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ rtrim(rtrim(number_format($row['rate'], 2), '0'), '.') }}%</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $row['orders'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $peso($row['gross']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums font-semibold text-brand-700">{{ $peso($row['commission']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $peso($row['net']) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums font-bold {{ $row['balance'] > 0 ? 'text-warning-700' : ($row['balance'] < 0 ? 'text-info-700' : 'text-success-700') }}">{{ $peso($row['balance']) }}</td>
                            <td class="px-5 py-3 text-right">
                                <x-ui.button size="sm" variant="neutral" wire:click="startSettlement({{ $row['seller']->id }}, {{ $row['balance'] }})">Record settlement</x-ui.button>
                            </td>
                        </tr>
                        @if($settlingSeller && $settlingSeller->id === $row['seller']->id)
                            <tr class="bg-stone-50">
                                <td colspan="8" class="px-5 py-4">
                                    <form wire:submit="saveSettlement" class="grid sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                                        <x-ui.input type="number" step="0.01" min="0.01" wire:model="amount" label="Amount (₱)" />
                                        <x-ui.input as="select" wire:model="method" label="Method">
                                            @foreach(\App\Models\CommissionSettlement::METHODS as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </x-ui.input>
                                        <x-ui.input type="date" wire:model="settledOn" label="Date" :max="now()->toDateString()" />
                                        <x-ui.input wire:model="reference" label="Reference (optional)" placeholder="GCash ref no., OR no." />
                                        <x-ui.input wire:model="notes" label="Notes (optional)" />
                                        <div class="flex gap-2">
                                            <x-ui.button type="submit" target="saveSettlement" variant="success" class="flex-1">Save</x-ui.button>
                                            <x-ui.button variant="neutral" wire:click="$set('settlingSellerId', null)">Cancel</x-ui.button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr><td colspan="8" class="px-5 py-8 text-center text-sm text-stone-400">No completed sales yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    {{-- Settlement history --}}
    <x-ui.card title="Recent settlements">
        @forelse($settlements as $s)
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2 {{ ! $loop->first ? 'border-t border-stone-100' : '' }}">
                <span class="text-sm font-semibold text-stone-800">{{ $s->seller?->business_name }}</span>
                <span class="text-sm font-bold tabular-nums text-success-700">{{ $peso($s->amount) }}</span>
                <span class="text-xs text-stone-500">{{ $s->methodLabel() }}{{ $s->reference ? ' · ' . $s->reference : '' }}</span>
                <span class="text-xs text-stone-400 ml-auto">{{ $s->settled_on->format('M j, Y') }} · by {{ $s->recorder?->name ?? '—' }}</span>
                @if($s->notes)<p class="w-full text-xs text-stone-500">{{ $s->notes }}</p>@endif
            </div>
        @empty
            <p class="text-sm text-stone-400">No settlements recorded yet.</p>
        @endforelse
    </x-ui.card>
</div>
