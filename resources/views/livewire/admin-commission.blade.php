@php
    $peso = fn ($v) => '₱' . number_format((float) $v, 2);
    $pct = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.') . '%';
@endphp
{{-- Admin → Commission, in two tabs (AdminCommission::$tab): Earnings & balances, Rates. --}}
<div class="space-y-5">
    <div class="flex flex-wrap items-center gap-3">
        <x-ui.page-tabs :active="$tab" :tabs="[
            'earnings' => ['label' => 'Earnings & balances', 'icon' => '💰'],
            'rates'    => ['label' => 'Rates', 'icon' => '🏷️', 'count' => $scheduled->count() ?: null],
        ]" />
        {{-- The rate in force, always in sight. --}}
        <button type="button" wire:click="$set('tab', 'rates')" data-current-rate
                class="ml-auto inline-flex items-center gap-2 min-h-[44px] px-4 rounded-xl bg-brand-50 border border-brand-100 text-sm text-brand-800 hover:bg-brand-100 transition-colors">
            Default rate <strong class="tabular-nums">{{ $pct($currentDefault) }}</strong>
            @if($activeOverrides->isNotEmpty())<span class="text-brand-600">· {{ $activeOverrides->count() }} {{ \Illuminate\Support\Str::plural('override', $activeOverrides->count()) }}</span>@endif
        </button>
    </div>

    <div wire:loading.class="opacity-60" wire:target="tab" class="space-y-5 transition-opacity">
    @if($tab === 'earnings')
    @if($withoutRate > 0)
        <x-ui.flash type="info">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <span class="flex-1">{{ number_format($withoutRate) }} order item(s) were placed before commissions existed, so they carry no commission. You can apply the rate that applied on each order's date to them — only do this if sellers agreed to it.</span>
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
    @else
    {{-- Rates: every change is a dated row (default, category or seller) — the history below. --}}
    <div class="grid lg:grid-cols-5 gap-5">
        <x-ui.card title="Set a commission rate" class="lg:col-span-3">
            <form wire:submit="saveRate" class="space-y-3">
                <p class="text-sm text-stone-600">The platform's share of each item's price on completed orders (never of the delivery fee). A seller's own rate wins over a category rate, which wins over the default. The rate is fixed on each order when it is placed, so past orders never change.</p>
                <div class="grid sm:grid-cols-2 gap-3">
                    <x-ui.input as="select" wire:model.live="rateScope" label="Applies to">
                        @foreach(\App\Models\CommissionRate::SCOPES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.input>
                    @if($rateScope === 'category')
                        <x-ui.input as="select" wire:model="rateTargetId" label="Category" :error="$errors->first('rateTargetId')">
                            <option value="">Choose a category…</option>
                            @foreach($categoryOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->name_en }}</option>
                            @endforeach
                        </x-ui.input>
                    @elseif($rateScope === 'seller')
                        <x-ui.input as="select" wire:model="rateTargetId" label="Seller" :error="$errors->first('rateTargetId')">
                            <option value="">Choose a seller…</option>
                            @foreach($sellerOptions as $opt)
                                <option value="{{ $opt->id }}">{{ $opt->business_name }}</option>
                            @endforeach
                        </x-ui.input>
                    @endif
                    <x-ui.input type="number" step="0.01" min="0" max="{{ \App\Services\Commission::MAX_RATE }}" wire:model="rateValue" label="Rate (%)"
                                :hint="$rateScope === 'default' ? null : 'Leave blank to remove this override from the date below.'" :error="$errors->first('rateValue')" />
                    <x-ui.input type="date" wire:model="rateEffectiveFrom" label="Effective from" min="{{ now()->toDateString() }}" :error="$errors->first('rateEffectiveFrom')" />
                </div>
                <x-ui.input wire:model="rateNote" label="Reason for the change" placeholder="e.g. Board resolution no. 12, LGU support for new sellers" :error="$errors->first('rateNote')" />
                <x-ui.button type="submit" target="saveRate">Save rate</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card title="Rates in effect today" class="lg:col-span-2">
            <dl class="divide-y divide-stone-100 text-sm">
                <div class="flex items-center justify-between py-2">
                    <dt class="text-stone-600">Default (all sellers)</dt>
                    <dd class="font-bold tabular-nums">{{ $pct($currentDefault) }}</dd>
                </div>
                @foreach($activeOverrides as $o)
                    <div class="flex items-center gap-3 py-2">
                        <dt class="flex-1 min-w-0 text-stone-600 truncate">{{ $o->targetLabel() }}</dt>
                        <dd class="font-bold tabular-nums">{{ $pct($o->rate) }}</dd>
                        <x-ui.button size="sm" variant="ghost" wire:click="removeOverride('{{ $o->scope }}', {{ $o->scope === 'seller' ? $o->seller_id : $o->category_id }})"
                                     wire:confirm="Remove this override from today? Orders placed from now on use the next rate.">Remove</x-ui.button>
                    </div>
                @endforeach
            </dl>
            @if($activeOverrides->isEmpty())
                <p class="text-xs text-stone-400 mt-2">No category or seller overrides — everyone pays the default.</p>
            @endif
            @if($scheduled->isNotEmpty())
                <p class="mt-4 text-[11px] font-semibold uppercase tracking-wide text-stone-400">Scheduled</p>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach($scheduled as $r)
                        <li class="flex justify-between gap-3"><span class="truncate text-stone-600">{{ $r->targetLabel() }}</span><span class="tabular-nums shrink-0">{{ $pct($r->rate) }} from {{ $r->effective_from->format('M j, Y') }}</span></li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    <x-ui.card padding="none" class="overflow-hidden">
        <div class="px-5 py-3 border-b border-stone-100">
            <h2 class="text-base font-bold text-stone-800">Rate change history</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[720px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80 text-[11px] font-bold text-stone-400 uppercase tracking-wider">
                        <th class="px-5 py-3 text-left">Effective</th>
                        <th class="px-3 py-3 text-left">Applies to</th>
                        <th class="px-3 py-3 text-right">Rate</th>
                        <th class="px-3 py-3 text-left">Reason</th>
                        <th class="px-5 py-3 text-left">Set by</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($history as $r)
                        <tr>
                            <td class="px-5 py-2.5 whitespace-nowrap">
                                {{ $r->effective_from->format('M j, Y') }}
                                @if($r->effective_from->isFuture())<x-ui.badge tone="info" class="ml-1">Scheduled</x-ui.badge>@endif
                            </td>
                            <td class="px-3 py-2.5 text-stone-700">{{ $r->targetLabel() }}</td>
                            <td class="px-3 py-2.5 text-right font-semibold tabular-nums">{{ $r->rate === null ? 'Removed' : $pct($r->rate) }}</td>
                            <td class="px-3 py-2.5 text-stone-500">{{ $r->note ?: '—' }}</td>
                            <td class="px-5 py-2.5 text-stone-500 whitespace-nowrap">{{ $r->creator?->name ?? 'System' }} · {{ $r->created_at?->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-stone-400">No changes yet — the default is {{ $pct($currentDefault) }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
    @endif
    </div>
</div>
