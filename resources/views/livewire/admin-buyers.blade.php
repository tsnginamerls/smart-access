<div>
    {{-- Stats strip --}}
    @php
        // All three header counts in one grouped query.
        $byStatus = \App\Models\User::where('role', 'buyer')
            ->selectRaw('id_verification_status as status, COUNT(*) as c')
            ->groupBy('id_verification_status')
            ->pluck('c', 'status');
        $totalCount    = (int) $byStatus->sum();
        $pendingCount  = (int) ($byStatus['pending'] ?? 0);
        $verifiedCount = (int) ($byStatus['verified'] ?? 0);
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">Total Buyers</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-warning-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-warning-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-warning-500 animate-pulse"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-warning-500 uppercase tracking-wide">Pending ID Review</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $pendingCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-success-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-success-50 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-success-600 uppercase tracking-wide">ID Verified</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $verifiedCount }}</p>
            </div>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <div class="flex items-center gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
            @foreach([
                ['value' => 'all',        'label' => 'All'],
                ['value' => 'pending',    'label' => 'Pending'],
                ['value' => 'verified',   'label' => 'Verified'],
                ['value' => 'rejected',   'label' => 'Rejected'],
                ['value' => 'unverified', 'label' => 'No ID (legacy)'],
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
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search buyers…"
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
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100 transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,gotoPage,nextPage,previousPage">
            @forelse($buyers as $buyer)
                <div class="p-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                            {{ strtoupper(substr($buyer->name ?? '?', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-stone-800 truncate">{{ $buyer->name }}</p>
                                    <p class="text-xs text-stone-400 truncate">{{ $buyer->email ?? $buyer->phone }}</p>
                                </div>
                                @if($buyer->id_verification_status === 'verified')
                                    <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-semibold text-success-700 bg-success-50 border border-success-200 px-2 py-0.5 rounded-full">Verified</span>
                                @elseif($buyer->id_verification_status === 'rejected')
                                    <span class="shrink-0 text-[11px] font-semibold text-danger-700 bg-danger-50 border border-danger-200 px-2 py-0.5 rounded-full">Rejected</span>
                                @elseif($buyer->id_verification_status === 'pending')
                                    <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-semibold text-warning-700 bg-warning-50 border border-warning-200 px-2 py-0.5 rounded-full">Pending</span>
                                @else
                                    <span class="shrink-0 text-[11px] font-semibold text-stone-500 bg-stone-100 border border-stone-200 px-2 py-0.5 rounded-full">No ID</span>
                                @endif
                            </div>
                            <p class="text-xs text-stone-400 mt-1">{{ \App\Models\User::ID_TYPES[$buyer->id_type] ?? 'No ID type on file' }} · {{ $buyer->created_at->format('M d, Y') }}</p>
                            <x-admin.account-state :user="$buyer" class="mt-1.5" />
                        </div>
                    </div>
                    <div class="flex items-center gap-2 mt-3">
                        <button wire:click="viewBuyer({{ $buyer->id }})"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl active:scale-95 transition-all">
                            Review
                        </button>
                        <button type="button" wire:click="$dispatch('moderate-account', { userId: {{ $buyer->id }} })"
                                class="inline-flex items-center justify-center px-3 py-2 min-h-[40px] bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl active:scale-95 transition-all">
                            Moderate
                        </button>
                        @if($buyer->id_verification_status !== 'verified' && $buyer->id_document_path)
                            <button wire:click="verify({{ $buyer->id }})" wire:loading.attr="disabled" wire:target="verify({{ $buyer->id }})"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-success-600 text-white text-xs font-semibold rounded-xl active:scale-95 transition-all disabled:opacity-60">
                                <span wire:loading.remove wire:target="verify({{ $buyer->id }})">Verify</span>
                                <span wire:loading wire:target="verify({{ $buyer->id }})">…</span>
                            </button>
                        @elseif($buyer->id_verification_status === 'verified')
                            <button wire:click="unverify({{ $buyer->id }})" wire:loading.attr="disabled" wire:target="unverify({{ $buyer->id }})"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] bg-white border border-danger-200 text-danger-600 text-xs font-semibold rounded-xl active:scale-95 transition-all disabled:opacity-60">
                                <span wire:loading.remove wire:target="unverify({{ $buyer->id }})">Revoke</span>
                                <span wire:loading wire:target="unverify({{ $buyer->id }})">…</span>
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <x-ui.empty-state compact icon="👤" class="border-0 rounded-none" title="No buyers found" :body="$search ? 'Try a different search term' : 'No buyers match this filter'" />
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,filter,gotoPage,nextPage,previousPage">
            <table class="w-full text-sm min-w-[640px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80">
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Buyer</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden md:table-cell">ID Submitted</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden lg:table-cell">Joined</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-bold text-stone-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($buyers as $buyer)
                        <tr class="hover:bg-brand-50/30 transition-colors group">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                        {{ strtoupper(substr($buyer->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 leading-snug">{{ $buyer->name }}</p>
                                        <p class="text-xs text-stone-400 truncate max-w-[160px]">{{ $buyer->email ?? $buyer->phone }}</p>
                                        <x-admin.account-state :user="$buyer" class="mt-1" />
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 hidden md:table-cell">
                                <p class="text-xs text-stone-600">{{ \App\Models\User::ID_TYPES[$buyer->id_type] ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                <span class="text-xs text-stone-400">{{ $buyer->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                @if($buyer->id_verification_status === 'verified')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-success-700 bg-success-50 border border-success-200 px-2.5 py-1 rounded-full">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Verified
                                    </span>
                                @elseif($buyer->id_verification_status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-danger-700 bg-danger-50 border border-danger-200 px-2.5 py-1 rounded-full">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Rejected
                                    </span>
                                @elseif($buyer->id_verification_status === 'pending')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-warning-700 bg-warning-50 border border-warning-200 px-2.5 py-1 rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-warning-500 animate-pulse"></span>
                                        Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-500 bg-stone-100 border border-stone-200 px-2.5 py-1 rounded-full">
                                        No ID on file
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="viewBuyer({{ $buyer->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Review
                                    </button>
                                    <button type="button" wire:click="$dispatch('moderate-account', { userId: {{ $buyer->id }} })"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-xl hover:bg-stone-50 hover:border-stone-300 transition-all">
                                        Moderate
                                    </button>
                                    @if($buyer->id_verification_status !== 'verified' && $buyer->id_document_path)
                                        <button wire:click="verify({{ $buyer->id }})" wire:loading.attr="disabled" wire:target="verify({{ $buyer->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-success-600 text-white text-xs font-semibold rounded-xl hover:bg-success-700 transition-all disabled:opacity-60">
                                            <span wire:loading.remove wire:target="verify({{ $buyer->id }})">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                            <span wire:loading wire:target="verify({{ $buyer->id }})">
                                                <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                            </span>
                                            Verify
                                        </button>
                                    @elseif($buyer->id_verification_status === 'verified')
                                        <button wire:click="unverify({{ $buyer->id }})" wire:loading.attr="disabled" wire:target="unverify({{ $buyer->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-danger-200 text-danger-600 text-xs font-semibold rounded-xl hover:bg-danger-50 transition-all disabled:opacity-60">
                                            <span wire:loading.remove wire:target="unverify({{ $buyer->id }})">Revoke</span>
                                            <span wire:loading wire:target="unverify({{ $buyer->id }})">…</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-0">
                                <x-ui.empty-state compact icon="👤" class="border-0 rounded-none" title="No buyers found" :body="$search ? 'Try a different search term' : 'No buyers match this filter'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($buyers->hasPages())
            <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
                {{ $buyers->links() }}
            </div>
        @endif
    </div>

    {{-- ── Buyer Review Modal (centered) ── --}}
    @if($viewingBuyer)
    @php
        $b = $viewingBuyer;
        $imageExts = ['jpg','jpeg','png','gif','webp'];
        $docs = [
            ['path' => $b->id_document_path,      'label' => 'Government ID (Front)', 'icon' => '🪪', 'url' => $b->id_document_path ? route('admin.users.id-document', $b) : null],
            ['path' => $b->id_document_back_path, 'label' => 'Government ID (Back)',  'icon' => '🪪', 'url' => $b->id_document_back_path ? route('admin.users.id-document-back', $b) : null],
            ['path' => $b->selfie_path,           'label' => 'Selfie / Live Photo',   'icon' => '🤳', 'url' => $b->selfie_path ? route('admin.users.selfie', $b) : null],
        ];
        $hasAnyDoc = collect($docs)->contains(fn ($d) => !empty($d['path']));
        $identityWarning = $b->identityWarning();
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
             class="relative bg-white rounded-2xl w-full max-w-lg max-h-[92vh] flex flex-col shadow-2xl overflow-hidden"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- ── Header ── --}}
            <div class="shrink-0 flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-stone-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-black text-base shrink-0">
                        {{ strtoupper(substr($b->name ?? '?', 0, 1)) }}
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-stone-900 leading-tight">{{ $b->name }}</h2>
                        <p class="text-xs text-stone-400 mt-0.5">{{ $b->email ?? $b->phone }} · Joined {{ $b->created_at->format('M d, Y') }}</p>
                    </div>
                </div>
                <button wire:click="closeView()"
                        class="w-10 h-10 bg-stone-100 hover:bg-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:text-stone-800 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- ── Scrollable body ── --}}
            <div class="flex-1 overflow-y-auto">

                <div class="px-6 pt-5 pb-4">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-3">Identity &amp; Contact</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach([
                            ['Phone',     $b->phone ?? '—'],
                            ['Email',     $b->email ?? '—'],
                            ['ID Type',   \App\Models\User::ID_TYPES[$b->id_type] ?? '—'],
                            ['ID Number', $b->id_number ?? '—'],
                        ] as [$lbl, $val])
                            <div class="bg-stone-50 rounded-xl p-3 min-w-0">
                                <p class="text-[11px] text-stone-400 mb-0.5">{{ $lbl }}</p>
                                <p class="text-xs font-semibold text-stone-800 truncate">{{ $val }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-stone-50"></div>

                <div class="px-6 pt-5 pb-4">
                    <p class="text-[11px] font-bold text-stone-400 uppercase tracking-widest mb-3">Identity Documents</p>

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
                                        {{-- Typed ID type/number pinned directly above the photo — not just
                                             listed separately up top — so checking one against the other is
                                             a glance, not a scroll. There's no automated OCR match here (see
                                             CLAUDE.md): a bad-quality phone photo would falsely reject honest
                                             sellers/buyers more often than it'd catch a real fake, so this
                                             stays a human, side-by-side check. --}}
                                        <div class="bg-warning-50 border border-warning-200 border-b-0 rounded-t-xl px-4 py-3 flex items-center justify-between gap-3">
                                            <div>
                                                <p class="text-[11px] font-bold text-warning-700 uppercase tracking-widest">Check against photo (front, back &amp; selfie below)</p>
                                                <p class="text-sm font-black text-warning-900 tracking-wide">{{ $b->id_number ?? '—' }}</p>
                                            </div>
                                            <span class="text-xs font-semibold text-warning-700 bg-warning-100 px-2.5 py-1 rounded-full shrink-0">
                                                {{ \App\Models\User::ID_TYPES[$b->id_type] ?? '—' }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="border border-stone-200 {{ $doc['label'] === 'Government ID (Front)' ? 'rounded-b-xl' : 'rounded-xl' }} overflow-hidden">
                                        @if($isImage)
                                            <a href="{{ $url }}" target="_blank" title="Open full size">
                                                <img src="{{ $url }}" alt="{{ $doc['label'] }}"
                                                     class="w-full h-64 object-contain bg-stone-50 hover:opacity-90 transition-opacity"
                                                     loading="lazy" decoding="async">
                                            </a>
                                        @endif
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
                            <p class="text-sm text-stone-400">No ID uploaded — registered before this requirement existed</p>
                        </div>
                    @endif
                </div>

                {{-- ── Identity check: face recognition + duplicate accounts ── --}}
                <div class="border-t border-stone-50"></div>
                <livewire:admin-identity-check :user-id="$b->id" :key="'identity-' . $b->id" />

                {{-- ── Rejection reason (if previously rejected) ── --}}
                @if($b->id_verification_status === 'rejected' && $b->id_rejection_reason)
                    <div class="mx-6 mb-4 bg-danger-50 border border-danger-200 rounded-xl p-4">
                        <p class="text-[11px] font-bold text-danger-600 uppercase tracking-widest mb-2">Previous Rejection</p>
                        <p class="text-sm text-danger-800 leading-relaxed">{{ $b->id_rejection_reason }}</p>
                    </div>
                @endif

                {{-- ── Verification record (if approved) ── --}}
                @if($b->id_verification_status === 'verified' && $b->idVerifier)
                    <div class="mx-6 mb-4 bg-success-50 border border-success-200 rounded-xl p-4">
                        <p class="text-[11px] font-bold text-success-700 uppercase tracking-widest mb-3">Verification Record</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-[11px] text-success-600 mb-0.5">Verified by</p>
                                <p class="text-sm font-bold text-success-800">{{ $b->idVerifier->name }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] text-success-600 mb-0.5">Verified on</p>
                                <p class="text-sm font-bold text-success-800">{{ $b->id_verified_at?->format('M d, Y') ?? '—' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ── Rejection form (inline) ── --}}
                @if($showRejectForm && $rejectingId === $b->id)
                    <div class="mx-6 mb-4 bg-danger-50 border border-danger-200 rounded-xl p-4">
                        <p class="text-[11px] font-bold text-danger-600 uppercase tracking-widest mb-3">Write Rejection Reason</p>
                        <textarea wire:model="rejectionReason" rows="3"
                                  placeholder="Explain why this ID is being rejected…"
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

                @if($b->id_verification_status === 'verified')
                    <div class="flex-1 flex justify-end gap-2">
                        <button wire:click="unverify({{ $b->id }})"
                                wire:loading.attr="disabled" wire:target="unverify({{ $b->id }})"
                                class="flex items-center gap-2 px-5 py-2.5 border border-danger-200 bg-white text-danger-600 text-sm font-bold rounded-xl hover:bg-danger-50 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="unverify({{ $b->id }})">Revoke Verification</span>
                            <span wire:loading wire:target="unverify({{ $b->id }})">Revoking…</span>
                        </button>
                    </div>
                @elseif($b->id_document_path)
                    <div class="flex-1 flex flex-wrap justify-end gap-2">
                {{-- Identity warning: the admin states why they approve anyway (kept with the decision and in the audit log). --}}
                @if($identityWarning)
                    <div class="w-full mb-3 rounded-xl border border-warning-200 bg-warning-50 p-3 space-y-2">
                        <p class="text-sm font-semibold text-warning-800">⚠️ {{ $identityWarning }}</p>
                        <label class="block text-xs font-semibold text-warning-800" for="approval-note-{{ $b->id }}">Reason for approving (required)</label>
                        <textarea id="approval-note-{{ $b->id }}" wire:model="approvalNote" rows="2" placeholder="e.g. Compared the selfie and ID in person at the municipal hall; same person."
                                  class="w-full rounded-xl border border-warning-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-warning-400"></textarea>
                        @error('approvalNote')<p class="text-xs font-semibold text-danger-700">{{ $message }}</p>@enderror
                    </div>
                @endif

                        <button wire:click="openRejectForm({{ $b->id }})"
                                class="flex items-center gap-1.5 px-4 py-2.5 border border-danger-200 bg-white text-danger-600 text-sm font-semibold rounded-xl hover:bg-danger-50 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            Reject
                        </button>
                        <button wire:click="verify({{ $b->id }})"
                                wire:loading.attr="disabled" wire:target="verify({{ $b->id }})"
                                class="flex items-center gap-2 px-5 py-2.5 bg-success-600 text-white text-sm font-bold rounded-xl hover:bg-success-700 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="verify({{ $b->id }})">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <span wire:loading wire:target="verify({{ $b->id }})">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            </span>
                            Verify ID
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </div>
    @endif

    <livewire:admin-moderate-account />
</div>
