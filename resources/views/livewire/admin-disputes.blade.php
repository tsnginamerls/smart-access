<div>
    {{-- Stats strip --}}
    @php
        $totalCount     = \App\Models\OrderDispute::count();
        $openCount      = \App\Models\OrderDispute::where('status', 'open')->count();
        $resolvedCount  = \App\Models\OrderDispute::where('status', 'resolved')->count();
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v1.5M3 21v-6m0 0l2.77-.693a9 9 0 016.208.682l.108.054a9 9 0 006.086.71l3.114-.732a48.524 48.524 0 01-.005-10.499l-3.11.732a9 9 0 01-6.085-.711l-.108-.054a9 9 0 00-6.208-.682L3 4.5M3 15V4.5"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">Total Reports</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-warning-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-warning-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-warning-500 animate-pulse"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-warning-500 uppercase tracking-wide">Under Review</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $openCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-success-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-success-50 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-success-600 uppercase tracking-wide">Resolved</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $resolvedCount }}</p>
            </div>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <div class="flex items-center gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
            @foreach([
                ['value' => 'all',       'label' => 'All'],
                ['value' => 'open',      'label' => 'Under Review'],
                ['value' => 'resolved',  'label' => 'Resolved'],
                ['value' => 'dismissed', 'label' => 'Dismissed'],
            ] as $tab)
                <button wire:click="$set('filter', '{{ $tab['value'] }}')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium transition-all whitespace-nowrap
                               {{ $filter === $tab['value']
                                   ? 'bg-stone-900 text-white shadow-sm'
                                   : 'text-stone-500 hover:text-stone-800 hover:bg-stone-100' }}">
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

        <div class="flex-1"></div>

        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search order #, buyer, reason…"
                   class="w-64 border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400
                          focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent shadow-sm">
            @if($search)
                <button wire:click="$set('search', '')"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100 transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,gotoPage,nextPage,previousPage">
            @forelse($disputes as $dispute)
                <div class="p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-mono font-semibold text-stone-800 truncate">{{ $dispute->order->order_number }}</p>
                            <p class="text-xs text-stone-400"><x-ui.price :amount="$dispute->order->total" /> · {{ $dispute->raisedBy->name }}</p>
                        </div>
                        <x-ui.badge :status="$dispute->status" dot size="xs" class="shrink-0">{{ ['open' => 'Under Review', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'][$dispute->status] ?? ucfirst($dispute->status) }}</x-ui.badge>
                    </div>
                    <p class="text-xs text-stone-500 mt-2 line-clamp-2">{{ $dispute->reason }}</p>
                    <p class="text-[11px] text-stone-400 mt-1.5">Filed {{ $dispute->created_at->format('M d, Y') }}</p>
                    <button wire:click="viewDispute({{ $dispute->id }})"
                            class="w-full mt-3 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl active:scale-95 transition-all">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        Review
                    </button>
                </div>
            @empty
                <x-ui.empty-state compact icon="🚩" class="border-0 rounded-none" title="No reports found" :body="$search ? 'Try a different search term' : 'No disputes match this filter'" />
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,gotoPage,nextPage,previousPage">
            <table class="w-full text-sm min-w-[640px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80">
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Order</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Reported By</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden md:table-cell">Reason</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden lg:table-cell">Filed</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-bold text-stone-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($disputes as $dispute)
                        <tr class="hover:bg-brand-50/30 transition-colors group">
                            <td class="px-5 py-4">
                                <p class="font-mono font-semibold text-stone-800">{{ $dispute->order->order_number }}</p>
                                <p class="text-xs text-stone-400"><x-ui.price :amount="$dispute->order->total" /></p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-stone-700">{{ $dispute->raisedBy->name }}</p>
                            </td>
                            <td class="px-5 py-4 hidden md:table-cell">
                                <p class="text-xs text-stone-500 truncate max-w-[220px]">{{ $dispute->reason }}</p>
                            </td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                <span class="text-xs text-stone-400">{{ $dispute->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :status="$dispute->status" dot>{{ ['open' => 'Under Review', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'][$dispute->status] ?? ucfirst($dispute->status) }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="viewDispute({{ $dispute->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Review
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-0">
                                <x-ui.empty-state compact icon="🚩" class="border-0 rounded-none" title="No reports found" :body="$search ? 'Try a different search term' : 'No disputes match this filter'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($disputes->hasPages())
            <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
                {{ $disputes->links() }}
            </div>
        @endif
    </div>

    {{-- ── Dispute Review Modal ── --}}
    @if($viewingDispute)
    @php $d = $viewingDispute; @endphp

    <div x-data
         @click="$wire.closeView()"
         @keydown.escape.window="$wire.closeView()"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
         style="background:rgba(12,10,9,0.65);backdrop-filter:blur(6px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.stop
             class="relative bg-white rounded-2xl w-full max-w-lg max-h-[92vh] flex flex-col shadow-2xl overflow-hidden"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            <div class="shrink-0 flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-stone-100">
                <div>
                    <h2 class="text-base font-bold text-stone-900 leading-tight font-mono">{{ $d->order->order_number }}</h2>
                    <p class="text-xs text-stone-400 mt-0.5">Reported by {{ $d->raisedBy->name }} · {{ $d->created_at->format('M d, Y') }}</p>
                </div>
                <button wire:click="closeView()"
                        class="w-10 h-10 bg-stone-100 hover:bg-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:text-stone-800 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto">
                <div class="px-6 pt-5 pb-4">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-2">Reported Issue</p>
                    <div class="bg-stone-50 rounded-xl p-4">
                        <p class="text-sm text-stone-700 leading-relaxed">{{ $d->reason }}</p>
                    </div>
                </div>

                <div class="border-t border-stone-50"></div>

                <div class="px-6 pt-5 pb-4">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-3">Order Summary</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach([
                            ['Order Total', '₱' . number_format($d->order->total, 2)],
                            ['Order Status', ucfirst($d->order->status)],
                            ['Buyer', $d->order->buyer->name],
                            ['Items', $d->order->items->count() . ' item(s)'],
                        ] as [$lbl, $val])
                            <div class="bg-stone-50 rounded-xl p-3 min-w-0">
                                <p class="text-[11px] text-stone-400 mb-0.5">{{ $lbl }}</p>
                                <p class="text-xs font-semibold text-stone-800 truncate">{{ $val }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($d->status !== 'open')
                    <div class="mx-6 mb-4 {{ $d->status === 'resolved' ? 'bg-success-50 border-success-200' : 'bg-stone-50 border-stone-200' }} border rounded-xl p-4">
                        <p class="text-[11px] font-bold {{ $d->status === 'resolved' ? 'text-success-700' : 'text-stone-500' }} uppercase tracking-widest mb-2">
                            {{ ucfirst($d->status) }} by {{ $d->resolvedBy?->name ?? '—' }} on {{ $d->resolved_at?->format('M d, Y') }}
                        </p>
                        <p class="text-sm {{ $d->status === 'resolved' ? 'text-success-800' : 'text-stone-600' }}">{{ $d->resolution_note }}</p>
                    </div>
                @endif

                @if($d->status === 'open' && $pendingAction)
                    <div class="mx-6 mb-4 {{ $pendingAction === 'resolve' ? 'bg-success-50 border-success-200' : 'bg-stone-50 border-stone-200' }} border rounded-xl p-4">
                        <p class="text-[11px] font-bold {{ $pendingAction === 'resolve' ? 'text-success-700' : 'text-stone-500' }} uppercase tracking-widest mb-3">
                            Write a Note for the Buyer
                        </p>
                        <textarea wire:model="resolutionNote" rows="3"
                                  placeholder="{{ $pendingAction === 'resolve' ? 'What was done to resolve this?' : 'Why is this being dismissed?' }}"
                                  class="w-full border border-stone-200 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-400 resize-none mb-3"></textarea>
                        @error('resolutionNote') <p class="text-xs text-danger-600 -mt-2 mb-2">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button wire:click="$set('pendingAction', null)"
                                    class="flex-1 py-2.5 border border-stone-200 bg-white text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                                Back
                            </button>
                            <button wire:click="submitResolution()"
                                    class="flex-1 py-2.5 {{ $pendingAction === 'resolve' ? 'bg-success-600 hover:bg-success-700' : 'bg-stone-700 hover:bg-stone-800' }} text-white text-sm font-semibold rounded-xl transition-colors">
                                <span wire:loading.remove wire:target="submitResolution">Confirm {{ ucfirst($pendingAction) }}</span>
                                <span wire:loading wire:target="submitResolution">Saving…</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <div class="shrink-0 flex items-center gap-2 px-6 py-4 border-t border-stone-100 bg-white">
                <button wire:click="closeView()"
                        class="px-4 py-2.5 border border-stone-200 text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                    Close
                </button>

                @if($d->status === 'open' && !$pendingAction)
                    <div class="flex-1 flex justify-end gap-2">
                        <button wire:click="startResolution('dismiss')"
                                class="flex items-center gap-1.5 px-4 py-2.5 border border-stone-200 bg-white text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                            Dismiss
                        </button>
                        <button wire:click="startResolution('resolve')"
                                class="flex items-center gap-2 px-5 py-2.5 bg-success-600 text-white text-sm font-bold rounded-xl hover:bg-success-700 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Mark Resolved
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </div>
    @endif
</div>
