<div>
    {{-- Stats strip --}}
    @php
        $totalCount    = \App\Models\Seller::count();
        $pendingCount  = \App\Models\Seller::where('lgu_verified', false)->whereNull('rejection_reason')->count();
        $verifiedCount = \App\Models\Seller::where('lgu_verified', true)->count();
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">Total</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-warning-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-warning-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-warning-500 animate-pulse"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-warning-500 uppercase tracking-wide">Pending</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $pendingCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-success-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-success-50 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-success-600 uppercase tracking-wide">Verified</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $verifiedCount }}</p>
            </div>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <div class="flex items-center gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
            @foreach([
                ['value' => 'all',      'label' => 'All',      'count' => $totalCount],
                ['value' => 'pending',  'label' => 'Pending',  'count' => $pendingCount],
                ['value' => 'verified', 'label' => 'Approved', 'count' => $verifiedCount],
            ] as $tab)
                <button wire:click="$set('filter', '{{ $tab['value'] }}')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-medium transition-all
                               {{ $filter === $tab['value']
                                   ? 'bg-stone-900 text-white shadow-sm'
                                   : 'text-stone-500 hover:text-stone-800 hover:bg-stone-100' }}">
                    {{ $tab['label'] }}
                    <span class="text-[11px] font-bold px-1.5 py-0.5 rounded-full min-w-[18px] text-center leading-none
                                 {{ $filter === $tab['value'] ? 'bg-white/25 text-white' : 'bg-stone-100 text-stone-500' }}">
                        {{ $tab['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

        <div class="flex-1"></div>

        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search sellers…"
                   class="w-56 border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400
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

        <button wire:click="exportCsv"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-stone-200 text-stone-600 text-sm font-medium rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
            Export
        </button>
    </div>

    {{-- Bulk approve bar — pending tab only, appears once at least one row is checked --}}
    @if($filter === 'pending' && count($selected) > 0)
        <div class="flex items-center gap-3 bg-stone-900 text-white rounded-xl px-4 py-3 mb-4 shadow-sm">
            <span class="text-sm font-semibold">{{ count($selected) }} selected</span>
            <div class="flex-1"></div>
            <button wire:click="$set('selected', [])" class="text-xs font-medium text-stone-300 hover:text-white transition-colors">
                Clear
            </button>
            <button wire:click="bulkApprove" wire:loading.attr="disabled" wire:target="bulkApprove"
                    wire:confirm="Approve all {{ count($selected) }} selected sellers? Any with incomplete documents will be skipped."
                    class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-success-600 text-white text-xs font-semibold rounded-xl hover:bg-success-700 transition-all disabled:opacity-60">
                <span wire:loading.remove wire:target="bulkApprove">Approve Selected</span>
                <span wire:loading wire:target="bulkApprove">Approving…</span>
            </button>
        </div>
    @endif

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100 transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,gotoPage,nextPage,previousPage">
            @forelse($sellers as $seller)
                @php $docCount = $seller->verificationDocumentsSubmittedCount(); @endphp
                <div class="p-4">
                    <div class="flex items-start gap-3">
                        @if($filter === 'pending')
                            <input type="checkbox" wire:model.live="selected" value="{{ $seller->id }}"
                                   class="w-[18px] h-[18px] mt-2 rounded border-stone-300 text-brand-600 focus:ring-brand-400 focus:ring-offset-0 shrink-0">
                        @endif
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                            {{ strtoupper(substr($seller->user->name ?? '?', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-stone-800 truncate">{{ $seller->user->name }}</p>
                                    <p class="text-xs text-stone-400 truncate">{{ $seller->user->email ?? $seller->user->phone }}</p>
                                </div>
                                @if($seller->lgu_verified)
                                    <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-semibold text-success-700 bg-success-50 border border-success-200 px-2 py-0.5 rounded-full">Verified</span>
                                @elseif($seller->rejection_reason)
                                    <span class="shrink-0 text-[11px] font-semibold text-danger-700 bg-danger-50 border border-danger-200 px-2 py-0.5 rounded-full">Rejected</span>
                                @else
                                    <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-semibold text-warning-700 bg-warning-50 border border-warning-200 px-2 py-0.5 rounded-full">Pending</span>
                                @endif
                            </div>
                            <p class="text-sm text-stone-600 mt-1">{{ $seller->business_name ?? '—' }}</p>
                            <x-admin.account-state :user="$seller->user" :seller="$seller" class="mt-1.5" />
                            <div class="flex items-center gap-2 mt-1.5 flex-wrap">
                                <span class="text-[11px] font-semibold px-1.5 py-0.5 rounded-full {{ $docCount === \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL ? 'bg-success-50 text-success-700' : 'bg-warning-50 text-warning-700' }}">
                                    {{ $docCount }}/{{ \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL }} docs
                                </span>
                                @if(!$seller->lgu_verified && !$seller->rejection_reason)
                                    <span class="text-[11px] text-stone-400">Waiting {{ $seller->created_at->diffInDays(now()) }}d</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 mt-3">
                        <button wire:click="viewSeller({{ $seller->id }})"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl active:scale-95 transition-all">
                            Review
                        </button>
                        <button type="button" wire:click="$dispatch('moderate-account', { userId: {{ $seller->user_id }} })"
                                class="inline-flex items-center justify-center px-3 py-2 min-h-[40px] bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl active:scale-95 transition-all">
                            Moderate
                        </button>
                        @if(!$seller->lgu_verified)
                            <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled" wire:target="verify({{ $seller->id }})"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-success-600 text-white text-xs font-semibold rounded-xl active:scale-95 transition-all disabled:opacity-60">
                                <span wire:loading.remove wire:target="verify({{ $seller->id }})">Approve</span>
                                <span wire:loading wire:target="verify({{ $seller->id }})">…</span>
                            </button>
                        @else
                            <button wire:click="unverify({{ $seller->id }})" wire:loading.attr="disabled" wire:target="unverify({{ $seller->id }})"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-white border border-danger-200 text-danger-600 text-xs font-semibold rounded-xl active:scale-95 transition-all disabled:opacity-60">
                                <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke</span>
                                <span wire:loading wire:target="unverify({{ $seller->id }})">…</span>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty-state compact icon="🏪" class="border-0 rounded-none" title="No sellers found" :body="$search ? 'Try a different search term' : 'No sellers match this filter'" />
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,gotoPage,nextPage,previousPage">
            <table class="w-full text-sm min-w-[640px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80">
                        @if($filter === 'pending')
                            <th class="pl-5 pr-2 py-3.5 w-8">
                                <input type="checkbox"
                                       x-data
                                       @click="$wire.selected = $event.target.checked ? {{ $sellers->pluck('id')->toJson() }} : []"
                                       :checked="{{ count($selected) > 0 && count($selected) === $sellers->count() ? 'true' : 'false' }}"
                                       class="w-[16px] h-[16px] rounded border-stone-300 text-brand-600 focus:ring-brand-400 focus:ring-offset-0">
                            </th>
                        @endif
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Seller</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Business</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden lg:table-cell">Docs</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden lg:table-cell">Joined</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-bold text-stone-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($sellers as $seller)
                        @php $docCount = $seller->verificationDocumentsSubmittedCount(); @endphp
                        <tr class="hover:bg-brand-50/30 transition-colors group">
                            @if($filter === 'pending')
                                <td class="pl-5 pr-2 py-4">
                                    <input type="checkbox" wire:model.live="selected" value="{{ $seller->id }}"
                                           class="w-[16px] h-[16px] rounded border-stone-300 text-brand-600 focus:ring-brand-400 focus:ring-offset-0">
                                </td>
                            @endif
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                        {{ strtoupper(substr($seller->user->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 leading-snug">{{ $seller->user->name }}</p>
                                        <p class="text-xs text-stone-400 truncate max-w-[160px]">{{ $seller->user->email ?? $seller->user->phone }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-stone-700">{{ $seller->business_name ?? '—' }}</p>
                                <x-admin.account-state :user="$seller->user" :seller="$seller" class="mt-1" />
                                @if(!$seller->lgu_verified && !$seller->rejection_reason)
                                    <p class="text-[11px] text-stone-400 mt-0.5">Waiting {{ $seller->created_at->diffInDays(now()) }}d</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-1 rounded-full
                                             {{ $docCount === \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL ? 'bg-success-50 text-success-700' : 'bg-warning-50 text-warning-700' }}">
                                    {{ $docCount }}/{{ \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL }}
                                </span>
                            </td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                <span class="text-xs text-stone-400">{{ $seller->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                @if($seller->lgu_verified)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-success-700 bg-success-50 border border-success-200 px-2.5 py-1 rounded-full">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Verified
                                    </span>
                                @elseif($seller->rejection_reason)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-danger-700 bg-danger-50 border border-danger-200 px-2.5 py-1 rounded-full">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Rejected
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-warning-700 bg-warning-50 border border-warning-200 px-2.5 py-1 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning-500 animate-pulse"></span>
                                        Pending
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="viewSeller({{ $seller->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Review
                                    </button>
                                    <button type="button" wire:click="$dispatch('moderate-account', { userId: {{ $seller->user_id }} })"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all">
                                        Moderate
                                    </button>
                                    @if(!$seller->lgu_verified)
                                        <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled" wire:target="verify({{ $seller->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-success-600 text-white text-xs font-semibold rounded-xl hover:bg-success-700 transition-all disabled:opacity-60">
                                            <span wire:loading.remove wire:target="verify({{ $seller->id }})">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                            <span wire:loading wire:target="verify({{ $seller->id }})">
                                                <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                            </span>
                                            Approve
                                        </button>
                                    @else
                                        <button wire:click="unverify({{ $seller->id }})" wire:loading.attr="disabled" wire:target="unverify({{ $seller->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-danger-200 text-danger-600 text-xs font-semibold rounded-xl hover:bg-danger-50 transition-all disabled:opacity-60">
                                            <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke</span>
                                            <span wire:loading wire:target="unverify({{ $seller->id }})">…</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $filter === 'pending' ? 7 : 6 }}" class="p-0">
                                <x-ui.empty-state compact icon="🏪" class="border-0 rounded-none" title="No sellers found" :body="$search ? 'Try a different search term' : 'No sellers match this filter'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sellers->hasPages())
            <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
                {{ $sellers->links() }}
            </div>
        @endif
    </div>

    {{-- ── Seller Review Modal (centered) ── --}}
    @if($viewingSeller)
    @php
        $s   = $viewingSeller;
        $docs = [
            ['path' => $s->dti_cert_path,           'label' => 'DTI Certificate',    'icon' => '🏛', 'url' => $s->dti_cert_path ? storage_url($s->dti_cert_path) : null],
            ['path' => $s->sanitary_permit_path,    'label' => 'Sanitary Permit',    'icon' => '🧾', 'url' => $s->sanitary_permit_path ? storage_url($s->sanitary_permit_path) : null],
            ['path' => $s->barangay_clearance_path, 'label' => 'Barangay Clearance', 'icon' => '📋', 'url' => $s->barangay_clearance_path ? storage_url($s->barangay_clearance_path) : null],
            ['path' => $s->user->id_document_path,      'label' => 'Government ID (Front)', 'icon' => '🪪', 'url' => $s->user->id_document_path ? route('admin.users.id-document', $s->user) : null],
            ['path' => $s->user->id_document_back_path, 'label' => 'Government ID (Back)',  'icon' => '🪪', 'url' => $s->user->id_document_back_path ? route('admin.users.id-document-back', $s->user) : null],
            ['path' => $s->user->selfie_path,           'label' => 'Selfie / Live Photo',   'icon' => '🤳', 'url' => $s->user->selfie_path ? route('admin.users.selfie', $s->user) : null],
        ];
        $imageExts = ['jpg','jpeg','png','gif','webp'];
        $identityWarning = $s->user->identityWarning();
    @endphp

    {{-- Backdrop --}}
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

        {{-- Modal card --}}
        <div @click.stop
             class="relative bg-white rounded-2xl w-full max-w-2xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- ── Header ── --}}
            <div class="shrink-0 flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-stone-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-black text-base shrink-0">
                        {{ strtoupper(substr($s->user->name ?? '?', 0, 1)) }}
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-stone-900 leading-tight">{{ $s->user->name }}</h2>
                        <p class="text-xs text-stone-400 mt-0.5">{{ $s->user->email ?? $s->user->phone }} · Joined {{ $s->created_at->format('M d, Y') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($s->lgu_verified)
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-success-700 bg-success-50 border border-success-200 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Verified
                        </span>
                    @elseif($s->rejection_reason)
                        <span class="text-xs font-bold text-danger-700 bg-danger-50 border border-danger-200 px-2.5 py-1 rounded-full">Rejected</span>
                    @else
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-warning-700 bg-warning-50 border border-warning-200 px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-warning-500 animate-pulse"></span>
                            Pending
                        </span>
                    @endif
                    <button wire:click="closeView()"
                            class="w-10 h-10 bg-stone-100 hover:bg-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:text-stone-800 transition-colors ml-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- ── Scrollable body ── --}}
            <div class="flex-1 overflow-y-auto">

                {{-- ── Section 1: Identity & Contact ── --}}
                <div class="px-6 pt-5 pb-4">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-3">Identity &amp; Contact</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach([
                            ['Phone',      $s->user->phone ?? '—'],
                            ['Email',      $s->user->email ?? '—'],
                            ['Address',    $s->address ?? '—'],
                            ['Seller ID',  '#' . $s->id],
                            ['ID Type',    \App\Models\User::ID_TYPES[$s->user->id_type] ?? '—'],
                            ['ID Number',  $s->user->id_number ?? '—'],
                        ] as [$lbl, $val])
                            <div class="bg-stone-50 rounded-xl p-3 min-w-0">
                                <p class="text-[11px] text-stone-400 mb-0.5">{{ $lbl }}</p>
                                <p class="text-xs font-semibold text-stone-800 truncate">{{ $val }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-stone-50"></div>

                {{-- ── Section 2: Business Details ── --}}
                <div class="px-6 pt-5 pb-4 space-y-3">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest">Business Details</p>

                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-stone-50 rounded-xl p-3 col-span-2 sm:col-span-1">
                            <p class="text-[11px] text-stone-400 mb-0.5">Business Name</p>
                            <p class="text-sm font-bold text-stone-900">{{ $s->business_name ?? '—' }}</p>
                        </div>
                        <div class="bg-stone-50 rounded-xl p-3">
                            <p class="text-[11px] text-stone-400 mb-0.5">Capacity</p>
                            <p class="text-sm font-semibold text-stone-800 capitalize">{{ $s->capacity_status ?? 'available' }}</p>
                        </div>
                        @if($s->gcash_number)
                            <div class="bg-stone-50 rounded-xl p-3">
                                <p class="text-[11px] text-stone-400 mb-0.5">GCash</p>
                                <p class="text-sm font-semibold text-stone-800 font-mono">{{ $s->gcash_number }}</p>
                            </div>
                        @endif
                        @if($s->bank_name)
                            <div class="bg-stone-50 rounded-xl p-3 col-span-2">
                                <p class="text-[11px] text-stone-400 mb-0.5">Bank</p>
                                <p class="text-sm font-semibold text-stone-800">{{ $s->bank_name }} — {{ $s->bank_account_name }} ({{ $s->bank_account_number }})</p>
                            </div>
                        @endif
                    </div>

                    @if($s->bio)
                        <div class="bg-stone-50 rounded-xl px-4 py-3">
                            <p class="text-[11px] text-stone-400 mb-1">Bio</p>
                            <p class="text-sm text-stone-700 leading-relaxed">{{ $s->bio }}</p>
                        </div>
                    @endif
                </div>

                <div class="border-t border-stone-50"></div>

                {{-- ── Section 3: Location & Map ── --}}
                <div class="px-6 pt-5 pb-4 space-y-3">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest">Location</p>

                    @if($s->address)
                        <div class="flex items-start gap-2 text-sm text-stone-700">
                            <svg class="w-4 h-4 text-stone-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $s->address }}
                        </div>
                    @endif

                    @if($s->hasLocation())
                        {{-- Leaflet map — wire:ignore prevents Livewire morphing from destroying the map instance --}}
                        <div wire:ignore
                             x-data="{
                                 init() {
                                     this.$nextTick(() => {
                                         if (typeof L === 'undefined') return;
                                         const lat = {{ (float) $s->latitude }};
                                         const lng = {{ (float) $s->longitude }};
                                         const map = L.map(this.$el, {
                                             center: [lat, lng],
                                             zoom: 15,
                                             scrollWheelZoom: false,
                                             zoomControl: true,
                                             attributionControl: true,
                                         });
                                         L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                             attribution: '© <a href=\'https://www.openstreetmap.org/copyright\'>OpenStreetMap</a>'
                                         }).addTo(map);
                                         L.marker([lat, lng])
                                             .addTo(map)
                                             .bindPopup('{{ addslashes($s->business_name ?? $s->user->name) }}')
                                             .openPopup();
                                     });
                                 }
                             }"
                             class="w-full rounded-xl overflow-hidden border border-stone-200 shadow-sm"
                             style="height:220px">
                        </div>
                        <p class="text-[11px] text-stone-400 font-mono">{{ number_format($s->latitude, 6) }}, {{ number_format($s->longitude, 6) }}</p>
                    @else
                        <div class="bg-stone-50 border border-stone-200 border-dashed rounded-xl py-6 text-center">
                            <p class="text-sm text-stone-400">No location pin submitted</p>
                        </div>
                    @endif
                </div>

                <div class="border-t border-stone-50"></div>

                {{-- ── Section 4: Documents ── --}}
                <div class="px-6 pt-5 pb-4">
                    <div class="flex items-center justify-between mb-3">
                        <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest">Inventory Records (accreditation)</p>
                        @php $docCount = $s->verificationDocumentsSubmittedCount(); @endphp
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full
                                     {{ $docCount === \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL ? 'bg-success-50 text-success-700' : 'bg-warning-50 text-warning-700' }}">
                            {{ $docCount }}/{{ \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL }} submitted
                        </span>
                    </div>

                    @php $hasAnyDoc = collect($docs)->contains(fn($d) => !empty($d['path'])); @endphp

                    @if($hasAnyDoc)
                        <div class="space-y-3">
                            @foreach($docs as $doc)
                                @if(!empty($doc['path']))
                                    @php
                                        $url = $doc['url'];
                                        $ext = strtolower(pathinfo($doc['path'], PATHINFO_EXTENSION));
                                        $isImage = in_array($ext, $imageExts);
                                    @endphp
                                    @if($doc['label'] === 'Government ID (Front)')
                                        {{-- Typed ID type/number pinned directly above the photo — not
                                             just listed separately up top — so checking one against the
                                             other is a glance, not a scroll. No automated OCR match here
                                             (see CLAUDE.md): a bad-quality phone photo would falsely
                                             reject honest sellers more often than it'd catch a real fake,
                                             so this stays a human, side-by-side check. --}}
                                        <div class="bg-warning-50 border border-warning-200 border-b-0 rounded-t-xl px-4 py-3 flex items-center justify-between gap-3">
                                            <div>
                                                <p class="text-[11px] font-bold text-warning-700 uppercase tracking-widest">Check against photo (front, back &amp; selfie below)</p>
                                                <p class="text-sm font-black text-warning-900 tracking-wide">{{ $s->user->id_number ?? '—' }}</p>
                                            </div>
                                            <span class="text-xs font-semibold text-warning-700 bg-warning-100 px-2.5 py-1 rounded-full shrink-0">
                                                {{ \App\Models\User::ID_TYPES[$s->user->id_type] ?? '—' }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="border border-stone-200 {{ $doc['label'] === 'Government ID (Front)' ? 'rounded-b-xl' : 'rounded-xl' }} overflow-hidden">
                                        {{-- Image preview --}}
                                        @if($isImage)
                                            <a href="{{ $url }}" target="_blank" title="Open full size">
                                                <img src="{{ $url }}" alt="{{ $doc['label'] }}"
                                                     class="w-full h-52 object-cover hover:opacity-90 transition-opacity"
                                                     loading="lazy" decoding="async">
                                            </a>
                                        @endif
                                        {{-- File link row --}}
                                        <a href="{{ $url }}" target="_blank"
                                           class="flex items-center gap-3 px-4 py-3 {{ $isImage ? 'border-t border-stone-100' : '' }} hover:bg-stone-50 transition-colors group">
                                            <span class="text-lg leading-none">{{ $doc['icon'] }}</span>
                                            <span class="flex-1 text-sm font-semibold text-stone-700 group-hover:text-brand-700 transition-colors">{{ $doc['label'] }}</span>
                                            @if(!$isImage)
                                                <span class="text-[11px] font-bold uppercase text-stone-400 bg-stone-100 px-2 py-0.5 rounded-full">{{ strtoupper($ext) }}</span>
                                            @endif
                                            <svg class="w-3.5 h-3.5 text-stone-400 group-hover:text-brand-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="bg-stone-50 border border-stone-200 border-dashed rounded-xl py-6 text-center">
                            <p class="text-sm text-stone-400">No documents uploaded</p>
                        </div>
                    @endif
                </div>

                {{-- ── Identity check: face recognition + duplicate accounts ── --}}
                <div class="border-t border-stone-50"></div>
                <livewire:admin-identity-check :user-id="$s->user_id" :key="'identity-' . $s->user_id" />

                {{-- ── Rejection reason (if previously rejected) ── --}}
                @if(!$s->lgu_verified && $s->rejection_reason)
                    <div class="mx-6 mb-4 bg-danger-50 border border-danger-200 rounded-xl p-4">
                        <p class="text-[11px] font-bold text-danger-600 uppercase tracking-widest mb-2">Previous Rejection</p>
                        <p class="text-sm text-danger-800 leading-relaxed">{{ $s->rejection_reason }}</p>
                    </div>
                @endif

                {{-- ── Verification record (if approved) ── --}}
                @if($s->lgu_verified && $s->verifier)
                    <div class="mx-6 mb-4 bg-success-50 border border-success-200 rounded-xl p-4">
                        <p class="text-[11px] font-bold text-success-700 uppercase tracking-widest mb-3">Verification Record</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-[11px] text-success-600 mb-0.5">Approved by</p>
                                <p class="text-sm font-bold text-success-800">{{ $s->verifier->name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-success-600 mb-0.5">Approved on</p>
                                <p class="text-sm font-bold text-success-800">{{ $s->verified_at?->format('M d, Y') ?? '—' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ── Incomplete-documents warning ── --}}
                @if(!$s->lgu_verified && !$s->hasAllVerificationDocuments())
                    <div class="mx-6 mb-4 bg-warning-50 border border-warning-200 rounded-xl px-4 py-3 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-warning-500 mt-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                        </svg>
                        <p class="text-xs text-warning-800 leading-relaxed">
                            Missing {{ \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL - $s->verificationDocumentsSubmittedCount() }} of {{ \App\Models\Seller::VERIFICATION_DOCUMENT_TOTAL }} required documents. You can still approve, but consider asking for the missing files first.
                        </p>
                    </div>
                @endif

                {{-- ── Rejection form (inline) ── --}}
                @if($showRejectForm && $rejectingId === $s->id)
                    <div class="mx-6 mb-4 bg-danger-50 border border-danger-200 rounded-xl p-4">
                        <p class="text-[11px] font-bold text-danger-600 uppercase tracking-widest mb-3">Write Rejection Reason</p>
                        <textarea wire:model="rejectionReason" rows="3"
                                  placeholder="Explain why this seller application is being rejected…"
                                  class="w-full border border-danger-200 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-danger-400 resize-none mb-3"></textarea>
                        @error('rejectionReason') <p class="text-xs text-danger-600 -mt-2 mb-2">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button wire:click="$set('showRejectForm', false)"
                                    class="flex-1 py-2.5 border border-stone-200 bg-white text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                                Cancel
                            </button>
                            <button wire:click="submitRejection()"
                                    class="flex-1 py-2.5 bg-danger-600 text-white text-sm font-semibold rounded-xl hover:bg-danger-700 transition-colors">
                                <span wire:loading.remove wire:target="submitRejection">Confirm Rejection</span>
                                <span wire:loading wire:target="submitRejection">Saving…</span>
                            </button>
                        </div>
                    </div>
                @endif

            </div>{{-- /scrollable body --}}

            {{-- ── Sticky footer: actions ── --}}
            <div class="shrink-0 flex items-center gap-2 px-6 py-4 border-t border-stone-100 bg-white">
                <button wire:click="closeView()"
                        class="px-4 py-2.5 border border-stone-200 text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                    Close
                </button>

                <div class="flex-1 flex flex-wrap justify-end gap-2">
                    @if(!$s->lgu_verified)
                {{-- Identity warning: the admin states why they approve anyway (kept with the decision and in the audit log). --}}
                @if($identityWarning)
                    <div class="w-full mb-3 rounded-xl border border-warning-200 bg-warning-50 p-3 space-y-2">
                        <p class="text-sm font-semibold text-warning-800">⚠️ {{ $identityWarning }}</p>
                        <label class="block text-xs font-semibold text-warning-800" for="approval-note-{{ $s->id }}">Reason for approving (required)</label>
                        <textarea id="approval-note-{{ $s->id }}" wire:model="approvalNote" rows="2" placeholder="e.g. Compared the selfie and ID in person at the municipal hall; same person."
                                  class="w-full rounded-xl border border-warning-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-warning-400"></textarea>
                        @error('approvalNote')<p class="text-xs font-semibold text-danger-700">{{ $message }}</p>@enderror
                    </div>
                @endif
                        <button wire:click="openRejectForm({{ $s->id }})"
                                class="flex items-center gap-1.5 px-4 py-2.5 border border-danger-200 bg-white text-danger-600 text-sm font-semibold rounded-xl hover:bg-danger-50 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            Reject
                        </button>
                        <button wire:click="verify({{ $s->id }})"
                                wire:loading.attr="disabled" wire:target="verify({{ $s->id }})"
                                class="flex items-center gap-2 px-5 py-2.5 bg-success-600 text-white text-sm font-bold rounded-xl hover:bg-success-700 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="verify({{ $s->id }})">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <span wire:loading wire:target="verify({{ $s->id }})">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            </span>
                            <span wire:loading.remove wire:target="verify({{ $s->id }})">Approve Seller</span>
                            <span wire:loading wire:target="verify({{ $s->id }})">Approving…</span>
                        </button>
                    @else
                        <button wire:click="unverify({{ $s->id }})"
                                wire:loading.attr="disabled" wire:target="unverify({{ $s->id }})"
                                class="flex items-center gap-2 px-5 py-2.5 border border-danger-200 bg-white text-danger-600 text-sm font-bold rounded-xl hover:bg-danger-50 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="unverify({{ $s->id }})">Revoke Approval</span>
                            <span wire:loading wire:target="unverify({{ $s->id }})">Revoking…</span>
                        </button>
                    @endif
                </div>
            </div>

        </div>{{-- /modal card --}}
    </div>{{-- /backdrop --}}
    @endif

    <livewire:admin-moderate-account />
</div>
