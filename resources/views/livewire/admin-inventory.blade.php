<div class="space-y-5">
    @php
        $pct = fn ($n, $of) => $of > 0 ? round($n / $of * 100) : 0;
        $complete = $totals['sellers'] - $totals['incomplete'];
        $tabs = [
            'all' => ['All', $totals['sellers']],
            'verified' => ['Verified', $totals['verified']],
            'pending' => ['Pending', $totals['pending']],
            'rejected' => ['Rejected', $totals['rejected']],
            'incomplete' => ['Incomplete documents', $totals['incomplete']],
            'expiring' => ['Expired / expiring', $totals['expiring']],
        ];
        $docTone = ['missing' => 'danger', 'pending' => 'warning', 'no_expiry' => 'neutral', 'valid' => 'success', 'expiring' => 'warning', 'expired' => 'danger'];
        $docShort = ['missing' => 'Missing', 'pending' => 'Awaiting review', 'no_expiry' => 'No expiry recorded', 'valid' => 'Valid', 'expiring' => 'Expiring soon', 'expired' => 'Expired'];
        $check = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
        $cross = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
    @endphp

    {{-- What this page is — one line, the rest on demand --}}
    <details class="group rounded-2xl border border-stone-200 bg-white px-4 py-3 text-sm text-stone-600">
        <summary class="flex flex-wrap items-center gap-x-3 gap-y-1 cursor-pointer list-none select-none min-h-[28px]">
            <span class="font-semibold text-stone-800">The LGU's register of sellers, their accreditation records and stock.</span>
            <span class="text-xs font-semibold text-brand-700 group-open:hidden">What is Inventory? ▾</span>
            <span class="text-xs font-semibold text-brand-700 hidden group-open:inline">Hide ▴</span>
            <span class="flex-1"></span>
            <a href="{{ route('admin.sellers') }}" class="sm-hit text-xs font-semibold text-stone-500 hover:text-brand-700">Review applications →</a>
            <a href="{{ route('admin.products') }}" class="sm-hit text-xs font-semibold text-stone-500 hover:text-brand-700">Products &amp; Stock →</a>
        </summary>
        <p class="mt-2 text-xs leading-relaxed text-stone-500">
            <strong class="text-stone-700">Inventory</strong> keeps every seller's verification and accreditation records — government ID, selfie and face check,
            DTI certificate, sanitary permit and barangay clearance (each with its expiry date and status), and who verified them — together with what each
            seller has in stock. Documents expiring within {{ \App\Services\Inventory::EXPIRING_DAYS }} days are flagged. Approve or reject applications on
            <a href="{{ route('admin.sellers') }}" class="font-semibold text-brand-700 underline">Sellers</a>; manage listings on
            <a href="{{ route('admin.products') }}" class="font-semibold text-brand-700 underline">Products &amp; Stock</a>.
        </p>
    </details>

    {{-- Summary: three panels; every number filters the list --}}
    <div class="grid md:grid-cols-3 gap-4">
        <x-ui.card padding="sm">
            <div class="flex items-baseline justify-between">
                <p class="text-[11px] font-bold uppercase tracking-widest text-stone-400">Seller records</p>
                <button type="button" wire:click="$set('status', 'all')" class="sm-hit text-2xl font-extrabold tabular-nums text-stone-900">{{ $totals['sellers'] }}</button>
            </div>
            <div class="mt-3 flex h-2 rounded-full overflow-hidden bg-stone-100" aria-hidden="true">
                <span class="bg-success-500" style="width: {{ $pct($totals['verified'], $totals['sellers']) }}%"></span>
                <span class="bg-warning-400" style="width: {{ $pct($totals['pending'], $totals['sellers']) }}%"></span>
                <span class="bg-danger-500" style="width: {{ $pct($totals['rejected'], $totals['sellers']) }}%"></span>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                @foreach([['verified', 'Verified', 'text-success-700', 'bg-success-500'], ['pending', 'Pending', 'text-warning-700', 'bg-warning-400'], ['rejected', 'Rejected', 'text-danger-700', 'bg-danger-500']] as [$key, $label, $color, $dot])
                    <button type="button" wire:click="$set('status', '{{ $key }}')"
                            class="rounded-xl py-1.5 min-h-[44px] transition-colors {{ $status === $key ? 'bg-stone-100 ring-1 ring-stone-300' : 'hover:bg-stone-50' }}">
                        <span class="block text-lg font-bold tabular-nums {{ $color }}">{{ $totals[$key] }}</span>
                        <span class="flex items-center justify-center gap-1 text-[11px] text-stone-500"><span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>{{ $label }}</span>
                    </button>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card padding="sm">
            <div class="flex items-baseline justify-between">
                <p class="text-[11px] font-bold uppercase tracking-widest text-stone-400">Documents</p>
                <p class="text-sm text-stone-500"><span class="text-2xl font-extrabold tabular-nums text-stone-900">{{ $pct($complete, $totals['sellers']) }}%</span> complete</p>
            </div>
            <div class="mt-3 h-2 rounded-full overflow-hidden bg-stone-100" aria-hidden="true">
                <div class="h-full rounded-full {{ $totals['incomplete'] ? 'bg-warning-400' : 'bg-success-500' }}" style="width: {{ $pct($complete, $totals['sellers']) }}%"></div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2 text-center">
                <button type="button" wire:click="$set('status', 'incomplete')"
                        class="rounded-xl py-1.5 min-h-[44px] transition-colors {{ $status === 'incomplete' ? 'bg-stone-100 ring-1 ring-stone-300' : 'hover:bg-stone-50' }}">
                    <span class="block text-lg font-bold tabular-nums {{ $totals['incomplete'] ? 'text-danger-700' : 'text-stone-800' }}">{{ $totals['incomplete'] }}</span>
                    <span class="text-[11px] text-stone-500">Incomplete docs</span>
                </button>
                <button type="button" wire:click="$set('status', 'expiring')"
                        class="rounded-xl py-1.5 min-h-[44px] transition-colors {{ $status === 'expiring' ? 'bg-stone-100 ring-1 ring-stone-300' : 'hover:bg-stone-50' }}">
                    <span class="block text-lg font-bold tabular-nums {{ $totals['expiring'] ? 'text-danger-700' : 'text-stone-800' }}">{{ $totals['expiring'] }}</span>
                    <span class="text-[11px] text-stone-500">Expired / expiring</span>
                </button>
            </div>
        </x-ui.card>

        <x-ui.card padding="sm">
            <div class="flex items-baseline justify-between">
                <p class="text-[11px] font-bold uppercase tracking-widest text-stone-400">Stock on hand</p>
                <p class="text-sm text-stone-500"><span class="text-2xl font-extrabold tabular-nums text-stone-900">{{ number_format($totals['stock_units']) }}</span> units</p>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-xl bg-stone-50 py-2">
                    <span class="block text-lg font-bold tabular-nums text-stone-800">{{ $totals['live_products'] }}</span>
                    <span class="text-[11px] text-stone-500">Live products</span>
                </div>
                <div class="rounded-xl bg-stone-50 py-2">
                    <span class="block text-lg font-bold tabular-nums {{ $totals['low_stock'] ? 'text-warning-700' : 'text-stone-800' }}">{{ $totals['low_stock'] }}</span>
                    <span class="text-[11px] text-stone-500">Low (≤{{ \App\Services\Inventory::LOW_STOCK }})</span>
                </div>
                <div class="rounded-xl bg-stone-50 py-2">
                    <span class="block text-lg font-bold tabular-nums {{ $totals['out_of_stock'] ? 'text-danger-700' : 'text-stone-800' }}">{{ $totals['out_of_stock'] }}</span>
                    <span class="text-[11px] text-stone-500">Out of stock</span>
                </div>
            </div>
        </x-ui.card>
    </div>

    {{-- Toolbar: filter tabs with counts, town, search, print/export --}}
    <x-ui.card padding="none" class="overflow-hidden">
        <div class="flex gap-1 overflow-x-auto px-2 pt-2 border-b border-stone-100" role="tablist" aria-label="Filter seller records">
            @foreach($tabs as $value => [$label, $count])
                <button type="button" role="tab" aria-selected="{{ $status === $value ? 'true' : 'false' }}" wire:click="$set('status', '{{ $value }}')"
                        class="relative min-h-[44px] px-3.5 text-sm font-semibold whitespace-nowrap transition-colors {{ $status === $value ? 'text-stone-900' : 'text-stone-500 hover:text-stone-800' }}">
                    {{ $label }}
                    <span class="ml-1 inline-flex min-w-[1.5rem] justify-center rounded-full px-1.5 text-[11px] font-bold tabular-nums {{ $status === $value ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-500' }}">{{ $count }}</span>
                    @if($status === $value)<span class="absolute inset-x-2 -bottom-px h-0.5 rounded-full bg-brand-600"></span>@endif
                </button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-2 p-3">
            <div class="relative flex-1 min-w-[14rem]">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search stall, owner, phone, barangay…" aria-label="Search sellers"
                       class="w-full min-h-[44px] rounded-xl border border-stone-200 bg-white pl-9 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            </div>
            <select wire:model.live="municipality" aria-label="Town"
                    class="min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
                <option value="">All towns</option>
                @foreach(\App\Models\Seller::MUNICIPALITIES as $town)
                    <option value="{{ $town }}">{{ $town }}</option>
                @endforeach
            </select>
            <x-ui.button variant="neutral" size="sm" :href="route('admin.inventory.print', $printParams + ['autoprint' => 1])" target="_blank">🖨️ Print</x-ui.button>
            <x-ui.button variant="neutral" size="sm" wire:click="exportCsv">⬇️ CSV</x-ui.button>
        </div>
        <p class="px-4 pb-3 -mt-1 text-xs text-stone-500" wire:loading.remove wire:target="status,municipality,search">
            Showing <strong class="text-stone-700">{{ $records->count() }}</strong> {{ \Illuminate\Support\Str::plural('record', $records->count()) }}{{ $municipality ? ' in ' . $municipality : '' }}{{ $search ? ' matching “' . $search . '”' : '' }}
        </p>
    </x-ui.card>

    {{-- Records --}}
    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="status,municipality,search">
        @forelse($records as $r)
            @php
                $statusTone = ['verified' => 'success', 'pending' => 'warning', 'rejected' => 'danger'][$r['status']];
                $faceTone = ['match' => 'success', 'mismatch' => 'danger', 'no_face' => 'warning'][$r['face']] ?? 'neutral';
                $onFile = count(array_filter($r['documents']));
                $docTotal = count($r['documents']);
                $initials = collect(preg_split('/\s+/', trim($r['seller']->business_name ?? '?')))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
            @endphp
            <x-ui.card padding="none" class="overflow-hidden">
                {{-- Header --}}
                <div class="flex flex-wrap items-center gap-3 px-4 sm:px-5 py-4 border-b border-stone-100">
                    <span class="w-11 h-11 shrink-0 rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-white font-bold flex items-center justify-center" aria-hidden="true">{{ $initials }}</span>
                    <div class="flex-1 min-w-[12rem]">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-bold text-stone-900 truncate">{{ $r['seller']->business_name ?? '—' }}</p>
                            <x-ui.badge size="xs" :tone="$statusTone">{{ ucfirst($r['status']) }}</x-ui.badge>
                            @if($r['account'] !== 'active')
                                <x-ui.badge size="xs" tone="danger">{{ ucfirst($r['account']) }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-stone-500 truncate">{{ $r['owner'] }} · {{ $r['contact'] }} · {{ $r['barangay'] ? $r['barangay'] . ', ' : '' }}{{ $r['town'] ?? 'No town' }}</p>
                    </div>
                    <div class="w-36" title="{{ $onFile }} of {{ $docTotal }} documents on file">
                        <p class="text-[11px] text-stone-500 text-right"><strong class="text-stone-800 tabular-nums">{{ $onFile }}/{{ $docTotal }}</strong> documents on file</p>
                        <div class="mt-1 h-1.5 rounded-full bg-stone-100 overflow-hidden" aria-hidden="true">
                            <div class="h-full rounded-full {{ $onFile === $docTotal ? 'bg-success-500' : ($onFile >= $docTotal / 2 ? 'bg-warning-400' : 'bg-danger-500') }}" style="width: {{ $pct($onFile, $docTotal) }}%"></div>
                        </div>
                    </div>
                </div>

                {{-- Body: accreditation · identity · stock --}}
                <div class="grid lg:grid-cols-3 divide-y lg:divide-y-0 lg:divide-x divide-stone-100">
                    <div class="px-4 sm:px-5 py-4">
                        <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-2">Accreditation documents</p>
                        <ul class="space-y-2 text-xs">
                            @foreach($r['accreditation'] as $doc)
                                <li class="flex items-center gap-2">
                                    <span class="flex-1 min-w-0 font-medium text-stone-700 truncate">{{ $doc['label'] }}</span>
                                    @if($doc['expires_at'])<span class="text-stone-500 tabular-nums whitespace-nowrap">{{ $doc['status'] === 'expired' ? 'expired' : 'until' }} {{ $doc['expires_at']->format('M j, Y') }}</span>@endif
                                    <x-ui.badge size="xs" :tone="$docTone[$doc['status']]">{{ $docShort[$doc['status']] }}</x-ui.badge>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="px-4 sm:px-5 py-4">
                        <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-2">Identity</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach(['Government ID (front)' => 'ID front', 'Government ID (back)' => 'ID back', 'Selfie' => 'Selfie'] as $key => $short)
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-[11px] font-semibold {{ $r['documents'][$key] ? 'bg-success-50 text-success-700' : 'bg-danger-50 text-danger-700' }}"
                                      title="{{ $key }} — {{ $r['documents'][$key] ? 'on file' : 'missing' }}">
                                    {!! $r['documents'][$key] ? $check : $cross !!} {{ $short }}
                                </span>
                            @endforeach
                        </div>
                        @if($r['id_type'] !== '—' || $r['id_number'] !== '—')
                            <p class="text-xs text-stone-600 mt-2">{{ $r['id_type'] }} · <span class="font-mono">{{ $r['id_number'] }}</span></p>
                        @else
                            <p class="text-xs text-stone-400 mt-2">No ID details on file</p>
                        @endif
                        <div class="flex flex-wrap gap-1 mt-2">
                            <x-ui.badge size="xs" :tone="$faceTone">Face: {{ $r['face'] ? str_replace('_', ' ', $r['face']) . ($r['face_score'] !== null ? ' ' . number_format($r['face_score'], 0) . '%' : '') : 'not checked' }}</x-ui.badge>
                            <x-ui.badge size="xs" :tone="$r['terms_accepted'] ? 'success' : 'warning'">{{ $r['terms_accepted'] ? 'Terms accepted' : 'Terms not accepted' }}</x-ui.badge>
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 py-4">
                        <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-2">Stock</p>
                        <dl class="grid grid-cols-2 gap-2 text-xs">
                            <div class="bg-stone-50 rounded-xl p-2"><dt class="text-stone-500">Live products</dt><dd class="font-bold text-stone-800 tabular-nums">{{ $r['live_products'] }} <span class="font-normal text-stone-400">of {{ $r['products'] }}</span></dd></div>
                            <div class="bg-stone-50 rounded-xl p-2"><dt class="text-stone-500">Units in stock</dt><dd class="font-bold text-stone-800 tabular-nums">{{ number_format($r['stock_units']) }}</dd></div>
                            <div class="bg-stone-50 rounded-xl p-2"><dt class="text-stone-500">Low stock (≤{{ \App\Services\Inventory::LOW_STOCK }})</dt><dd class="font-bold tabular-nums {{ $r['low_stock'] ? 'text-warning-700' : 'text-stone-800' }}">{{ $r['low_stock'] }}</dd></div>
                            <div class="bg-stone-50 rounded-xl p-2"><dt class="text-stone-500">Out of stock</dt><dd class="font-bold tabular-nums {{ $r['out_of_stock'] ? 'text-danger-700' : 'text-stone-800' }}">{{ $r['out_of_stock'] }}</dd></div>
                        </dl>
                    </div>
                </div>

                {{-- Footer: who verified, actions --}}
                <div class="flex flex-wrap items-center gap-2 px-4 sm:px-5 py-3 bg-stone-50/70 border-t border-stone-100">
                    <p class="flex-1 min-w-[12rem] text-[11px] text-stone-500">
                        Registered {{ $r['registered_at']->format('M j, Y') }}
                        @if($r['verified_at']) · verified {{ $r['verified_at']->format('M j, Y') }}{{ $r['verified_by'] ? ' by ' . $r['verified_by'] : '' }} @endif
                    </p>
                    <x-ui.button size="sm" variant="neutral" :href="route('admin.sellers', ['search' => $r['seller']->business_name])">Open review</x-ui.button>
                    <x-ui.button size="sm" variant="secondary" wire:click="editExpiries({{ $r['seller']->id }})">Expiry dates</x-ui.button>
                    <x-ui.button size="sm" variant="ghost" :href="route('admin.products', ['search' => $r['seller']->business_name])">Products</x-ui.button>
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
