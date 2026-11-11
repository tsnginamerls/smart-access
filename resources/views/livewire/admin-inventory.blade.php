<div class="space-y-5">
    <x-ui.card padding="sm" class="text-xs text-stone-500 leading-relaxed">
        <strong class="text-stone-700">Inventory</strong> (formerly “LGU Accreditation”) keeps every seller's verification and accreditation records —
        government ID, selfie and face check, DTI certificate, sanitary permit and barangay clearance (with each one's expiry date and status), and who
        verified them — together with what each seller currently has in stock. Documents expiring within {{ \App\Services\Inventory::EXPIRING_DAYS }} days are flagged. Approve or reject applications on <a href="{{ route('admin.sellers') }}" class="font-semibold text-brand-700 underline">Sellers</a>;
        manage listings and stock on <a href="{{ route('admin.products') }}" class="font-semibold text-brand-700 underline">Products &amp; Stock</a>.
    </x-ui.card>

    {{-- Totals --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 2xl:grid-cols-9 gap-3">
        @foreach([
            ['Sellers', $totals['sellers'], 'text-stone-900'],
            ['Verified', $totals['verified'], 'text-success-700'],
            ['Pending', $totals['pending'], 'text-warning-700'],
            ['Rejected', $totals['rejected'], 'text-danger-700'],
            ['Incomplete docs', $totals['incomplete'], $totals['incomplete'] ? 'text-danger-700' : 'text-stone-900'],
            ['Expired / expiring', $totals['expiring'], $totals['expiring'] ? 'text-danger-700' : 'text-stone-900'],
            ['Live products', $totals['live_products'], 'text-stone-900'],
            ['Units in stock', number_format($totals['stock_units']), 'text-stone-900'],
            ['Low / out of stock', $totals['low_stock'] . ' / ' . $totals['out_of_stock'], ($totals['low_stock'] + $totals['out_of_stock']) ? 'text-warning-700' : 'text-stone-900'],
        ] as [$label, $value, $color])
            <x-ui.card padding="sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400 leading-tight">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums {{ $color }}">{{ $value }}</p>
            </x-ui.card>
        @endforeach
    </div>

    {{-- Filters --}}
    <div class="flex flex-wrap items-center gap-2">
        <div class="flex gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm overflow-x-auto max-w-full">
            @foreach(['all' => 'All', 'verified' => 'Verified', 'pending' => 'Pending', 'rejected' => 'Rejected', 'incomplete' => 'Incomplete documents', 'expiring' => 'Expired / expiring'] as $value => $label)
                <button type="button" wire:click="$set('status', '{{ $value }}')"
                        class="min-h-[44px] px-3.5 rounded-xl text-sm font-medium whitespace-nowrap transition-colors {{ $status === $value ? 'bg-stone-900 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-100' }}">{{ $label }}</button>
            @endforeach
        </div>
        <select wire:model.live="municipality" aria-label="Town"
                class="min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            <option value="">All towns</option>
            @foreach(\App\Models\Seller::MUNICIPALITIES as $town)
                <option value="{{ $town }}">{{ $town }}</option>
            @endforeach
        </select>
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search stall, owner, phone, barangay…" aria-label="Search sellers"
               class="min-h-[44px] w-full sm:w-56 rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
        <span class="flex-1"></span>
        <x-ui.button variant="neutral" size="sm" :href="route('admin.inventory.print', $printParams + ['autoprint' => 1])" target="_blank">🖨️ Print</x-ui.button>
        <x-ui.button variant="neutral" size="sm" wire:click="exportCsv">⬇️ CSV</x-ui.button>
    </div>

    {{-- Records --}}
    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="status,municipality,search">
        @forelse($records as $r)
            @php
                $statusTone = ['verified' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$r['status']];
                $faceTone = ['match' => 'success', 'mismatch' => 'danger', 'no_face' => 'warning'][$r['face']] ?? 'neutral';
            @endphp
            <x-ui.card padding="sm">
                <div class="flex flex-col lg:flex-row gap-4">
                    <div class="lg:w-64 shrink-0 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-bold text-stone-800 truncate">{{ $r['seller']->business_name ?? '—' }}</p>
                            <x-ui.badge size="xs" :tone="$statusTone">{{ ucfirst($r['status']) }}</x-ui.badge>
                            @if($r['account'] !== 'active')
                                <x-ui.badge size="xs" tone="danger">{{ ucfirst($r['account']) }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-stone-500 truncate">{{ $r['owner'] }} · {{ $r['contact'] }}</p>
                        <p class="text-xs text-stone-500">{{ $r['barangay'] ? $r['barangay'] . ', ' : '' }}{{ $r['town'] ?? 'No town' }}</p>
                        <p class="text-[11px] text-stone-400 mt-1">
                            Registered {{ $r['registered_at']->format('M j, Y') }}
                            @if($r['verified_at']) · verified {{ $r['verified_at']->format('M j, Y') }}{{ $r['verified_by'] ? ' by ' . $r['verified_by'] : '' }} @endif
                        </p>
                    </div>

                    <div class="flex-1 min-w-0 grid sm:grid-cols-2 gap-3">
                        <div>
                            <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-1.5">Verification &amp; accreditation records</p>
                            @php
                                $docTone = ['missing' => 'danger', 'pending' => 'warning', 'no_expiry' => 'neutral', 'valid' => 'success', 'expiring' => 'warning', 'expired' => 'danger'];
                                $docShort = ['missing' => 'Missing', 'pending' => 'Awaiting review', 'no_expiry' => 'No expiry recorded', 'valid' => 'Valid', 'expiring' => 'Expiring soon', 'expired' => 'Expired'];
                            @endphp
                            <ul class="grid grid-cols-1 gap-1.5 text-xs">
                                @foreach($r['accreditation'] as $doc)
                                    <li class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-medium text-stone-700 w-32 shrink-0">{{ $doc['label'] }}</span>
                                        <x-ui.badge size="xs" :tone="$docTone[$doc['status']]">{{ $docShort[$doc['status']] }}</x-ui.badge>
                                        @if($doc['expires_at'])<span class="text-stone-500">{{ $doc['status'] === 'expired' ? 'expired' : 'until' }} {{ $doc['expires_at']->format('M j, Y') }}</span>@endif
                                    </li>
                                @endforeach
                                @foreach(['Government ID (front)', 'Government ID (back)', 'Selfie'] as $label)
                                    <li class="flex items-center gap-1.5 {{ $r['documents'][$label] ? 'text-stone-700' : 'text-danger-700 font-semibold' }}">
                                        <span aria-hidden="true">{{ $r['documents'][$label] ? '✅' : '❌' }}</span> {{ $label }}{{ $r['documents'][$label] ? '' : ' — missing' }}
                                    </li>
                                @endforeach
                            </ul>
                            <p class="text-xs text-stone-600 mt-1.5">{{ $r['id_type'] }} · {{ $r['id_number'] }}</p>
                            <div class="flex flex-wrap gap-1 mt-1.5">
                                <x-ui.badge size="xs" :tone="$faceTone">Face: {{ $r['face'] ? str_replace('_', ' ', $r['face']) . ($r['face_score'] !== null ? ' ' . number_format($r['face_score'], 0) . '%' : '') : 'not checked' }}</x-ui.badge>
                                <x-ui.badge size="xs" :tone="$r['terms_accepted'] ? 'success' : 'warning'">{{ $r['terms_accepted'] ? 'Terms accepted' : 'Terms not accepted' }}</x-ui.badge>
                            </div>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-1.5">Stock</p>
                            <dl class="grid grid-cols-2 gap-2 text-xs">
                                <div class="bg-stone-50 rounded-lg p-2"><dt class="text-stone-500">Live products</dt><dd class="font-bold text-stone-800 tabular-nums">{{ $r['live_products'] }} <span class="font-normal text-stone-400">of {{ $r['products'] }}</span></dd></div>
                                <div class="bg-stone-50 rounded-lg p-2"><dt class="text-stone-500">Units in stock</dt><dd class="font-bold text-stone-800 tabular-nums">{{ number_format($r['stock_units']) }}</dd></div>
                                <div class="bg-stone-50 rounded-lg p-2"><dt class="text-stone-500">Low stock (≤{{ \App\Services\Inventory::LOW_STOCK }})</dt><dd class="font-bold tabular-nums {{ $r['low_stock'] ? 'text-warning-700' : 'text-stone-800' }}">{{ $r['low_stock'] }}</dd></div>
                                <div class="bg-stone-50 rounded-lg p-2"><dt class="text-stone-500">Out of stock</dt><dd class="font-bold tabular-nums {{ $r['out_of_stock'] ? 'text-danger-700' : 'text-stone-800' }}">{{ $r['out_of_stock'] }}</dd></div>
                            </dl>
                            <div class="flex flex-wrap gap-2 mt-2">
                                <x-ui.button size="sm" variant="neutral" :href="route('admin.sellers', ['search' => $r['seller']->business_name])">Open review</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="editExpiries({{ $r['seller']->id }})">Expiry dates</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" :href="route('admin.products', ['search' => $r['seller']->business_name])">Products</x-ui.button>
                            </div>
                        </div>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.empty-state icon="🗂️" title="No seller records match" body="Try another filter or town." />
        @endforelse
    </div>

    {{-- Expiry dates of one seller's accreditation documents --}}
    @if($editing)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-stone-900/50 p-0 sm:p-4" wire:keydown.escape.window="$set('editingId', null)">
            <div class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-xl p-5 space-y-4" role="dialog" aria-modal="true" aria-labelledby="expiry-title">
                <div>
                    <h2 id="expiry-title" class="text-base font-bold text-stone-900">Accreditation expiry dates</h2>
                    <p class="text-sm text-stone-500">{{ $editing->business_name }} · {{ $editing->municipality }}</p>
                </div>
                <form wire:submit="saveExpiries" class="space-y-3">
                    @foreach(\App\Services\Inventory::EXPIRY_COLUMNS as $path => $column)
                        <x-ui.input type="date" wire:model="expiries.{{ $column }}" :label="\App\Services\Inventory::DOCUMENTS[$path] . ' expires on'"
                                    :hint="filled($editing->{$path}) ? 'As printed on the document. Leave blank if it has none.' : 'Not uploaded yet.'"
                                    :error="$errors->first('expiries.' . $column)" />
                    @endforeach
                    <div class="flex gap-2 justify-end pt-2">
                        <x-ui.button type="button" variant="ghost" wire:click="$set('editingId', null)">Cancel</x-ui.button>
                        <x-ui.button type="submit" target="saveExpiries">Save dates</x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
