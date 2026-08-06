<div>
    {{-- Stats strip --}}
    @php
        $totalCount    = \App\Models\Seller::count();
        $pendingCount  = \App\Models\Seller::where('lgu_verified', false)->whereNull('rejection_reason')->count();
        $verifiedCount = \App\Models\Seller::where('lgu_verified', true)->count();
    @endphp

    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">Total</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-amber-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-amber-500 uppercase tracking-wide">Pending</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $pendingCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-emerald-50 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wide">Verified</p>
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
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all
                               {{ $filter === $tab['value']
                                   ? 'bg-stone-900 text-white shadow-sm'
                                   : 'text-stone-500 hover:text-stone-800 hover:bg-stone-100' }}">
                    {{ $tab['label'] }}
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full min-w-[18px] text-center leading-none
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
                          focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent shadow-sm">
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
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[640px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80">
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Seller</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Business</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden md:table-cell">Barangay</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider hidden lg:table-cell">Joined</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-bold text-stone-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($sellers as $seller)
                        <tr class="hover:bg-orange-50/30 transition-colors group">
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
                            </td>
                            <td class="px-5 py-4 hidden md:table-cell">
                                @if($seller->user->barangay)
                                    <span class="text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-lg">{{ $seller->user->barangay->name }}</span>
                                @else
                                    <span class="text-xs text-stone-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 hidden lg:table-cell">
                                <span class="text-xs text-stone-400">{{ $seller->created_at->format('M d, Y') }}</span>
                            </td>
                            <td class="px-5 py-4">
                                @if($seller->lgu_verified)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Verified
                                    </span>
                                @elseif($seller->rejection_reason)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 bg-red-50 border border-red-200 px-2.5 py-1 rounded-lg">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Rejected
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Pending
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="viewSeller({{ $seller->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-lg hover:bg-stone-50 hover:border-stone-300 transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        Review
                                    </button>
                                    @if(!$seller->lgu_verified)
                                        <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled" wire:target="verify({{ $seller->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 text-white text-xs font-semibold rounded-lg hover:bg-emerald-700 transition-all disabled:opacity-60">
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
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-red-200 text-red-600 text-xs font-semibold rounded-lg hover:bg-red-50 transition-all disabled:opacity-60">
                                            <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke</span>
                                            <span wire:loading wire:target="unverify({{ $seller->id }})">…</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-20 text-center">
                                <div class="w-14 h-14 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <p class="text-sm font-semibold text-stone-600">No sellers found</p>
                                <p class="text-xs text-stone-400 mt-1">{{ $search ? 'Try a different search term' : 'No sellers match this filter' }}</p>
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

    {{-- ── Seller Detail Slide-Over Panel ── --}}
    {{-- CRITICAL FIX: Use x-data + @click.stop on inner panel so clicks inside don't bubble to the backdrop --}}
    @if($viewingSeller)
    <div x-data
         @click="$wire.closeView()"
         class="fixed inset-0 z-50 flex"
         style="background:rgba(28,25,23,0.5);backdrop-filter:blur(4px);"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100">

        {{-- Slide-over panel from right --}}
        <div @click.stop
             class="ml-auto w-full max-w-lg h-full bg-white flex flex-col shadow-2xl"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="translate-x-full"
             x-transition:enter-end="translate-x-0">

            {{-- Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-stone-100 shrink-0">
                <div>
                    <h2 class="text-base font-bold text-stone-900">Seller Registration</h2>
                    <p class="text-xs text-stone-400 mt-0.5">Review details before approving or rejecting</p>
                </div>
                <button wire:click="closeView()"
                        class="w-8 h-8 bg-stone-100 rounded-lg flex items-center justify-center text-stone-500 hover:bg-stone-200 hover:text-stone-700 transition-all">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Scrollable body --}}
            <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">

                {{-- Identity card --}}
                <div class="flex items-center gap-4 p-4 bg-stone-50 rounded-2xl border border-stone-100">
                    <div class="w-12 h-12 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-black text-lg shrink-0">
                        {{ strtoupper(substr($viewingSeller->user->name ?? '?', 0, 1)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold text-stone-900 text-sm">{{ $viewingSeller->user->name }}</p>
                        <p class="text-xs text-stone-400 mt-0.5">Registered {{ $viewingSeller->created_at->format('F d, Y') }}</p>
                    </div>
                    @if($viewingSeller->lgu_verified)
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-3 py-1.5 rounded-full shrink-0">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Verified
                        </span>
                    @elseif($viewingSeller->rejection_reason)
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-red-700 bg-red-50 border border-red-200 px-3 py-1.5 rounded-full shrink-0">Rejected</span>
                    @else
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-full shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Pending
                        </span>
                    @endif
                </div>

                {{-- Contact --}}
                <div>
                    <p class="text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-3">Contact Information</p>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach([
                            ['Phone', $viewingSeller->user->phone ?? '—'],
                            ['Email', $viewingSeller->user->email ?? '—'],
                            ['Barangay', $viewingSeller->user->barangay?->name ?? '—'],
                            ['Seller ID', '#' . $viewingSeller->id],
                        ] as [$label, $value])
                            <div class="bg-stone-50 rounded-xl p-3">
                                <p class="text-[10px] text-stone-400 mb-1">{{ $label }}</p>
                                <p class="text-sm font-semibold text-stone-800 truncate">{{ $value }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Business --}}
                <div>
                    <p class="text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-3">Business Details</p>
                    <div class="space-y-2.5">
                        <div class="bg-stone-50 rounded-xl p-3">
                            <p class="text-[10px] text-stone-400 mb-1">Business Name</p>
                            <p class="text-sm font-semibold text-stone-800">{{ $viewingSeller->business_name ?? '—' }}</p>
                        </div>
                        @if($viewingSeller->bio)
                            <div class="bg-stone-50 rounded-xl p-3">
                                <p class="text-[10px] text-stone-400 mb-1">Bio</p>
                                <p class="text-sm text-stone-700 leading-relaxed">{{ $viewingSeller->bio }}</p>
                            </div>
                        @endif
                        @if($viewingSeller->address)
                            <div class="bg-stone-50 rounded-xl p-3">
                                <p class="text-[10px] text-stone-400 mb-1">Address</p>
                                <p class="text-sm text-stone-700">{{ $viewingSeller->address }}</p>
                            </div>
                        @endif
                        <div class="grid grid-cols-2 gap-2.5">
                            <div class="bg-stone-50 rounded-xl p-3">
                                <p class="text-[10px] text-stone-400 mb-1">Capacity</p>
                                <p class="text-sm font-semibold text-stone-800 capitalize">{{ $viewingSeller->capacity_status ?? 'available' }}</p>
                            </div>
                            @if($viewingSeller->gcash_number)
                                <div class="bg-stone-50 rounded-xl p-3">
                                    <p class="text-[10px] text-stone-400 mb-1">GCash</p>
                                    <p class="text-sm font-semibold text-stone-800 font-mono">{{ $viewingSeller->gcash_number }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Documents --}}
                @if($viewingSeller->dti_cert_path || $viewingSeller->sanitary_permit_path || $viewingSeller->barangay_clearance_path)
                    <div>
                        <p class="text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-3">Accreditation Documents</p>
                        <div class="space-y-2">
                            @foreach([
                                ['path' => $viewingSeller->dti_cert_path,           'label' => 'DTI Certificate'],
                                ['path' => $viewingSeller->sanitary_permit_path,    'label' => 'Sanitary Permit'],
                                ['path' => $viewingSeller->barangay_clearance_path, 'label' => 'Barangay Clearance'],
                            ] as $doc)
                                @if($doc['path'])
                                    <a href="{{ asset('storage/' . $doc['path']) }}" target="_blank"
                                       class="flex items-center gap-3 px-4 py-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        {{ $doc['label'] }}
                                        <svg class="w-3.5 h-3.5 ml-auto text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Rejection reason (past) --}}
                @if(!$viewingSeller->lgu_verified && $viewingSeller->rejection_reason)
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                        <p class="text-[10px] font-bold text-red-600 uppercase tracking-widest mb-2">Previous Rejection Reason</p>
                        <p class="text-sm text-red-800 leading-relaxed">{{ $viewingSeller->rejection_reason }}</p>
                    </div>
                @endif

                {{-- Verification info --}}
                @if($viewingSeller->lgu_verified && $viewingSeller->verifier)
                    <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
                        <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-widest mb-3">Verification Details</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-[10px] text-emerald-600 mb-0.5">Approved by</p>
                                <p class="text-sm font-bold text-emerald-800">{{ $viewingSeller->verifier->name }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-emerald-600 mb-0.5">Approved on</p>
                                <p class="text-sm font-bold text-emerald-800">{{ $viewingSeller->verified_at?->format('M d, Y') ?? '—' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Reject form --}}
                @if($showRejectForm && $rejectingId === $viewingSeller->id)
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                        <p class="text-[10px] font-bold text-red-600 uppercase tracking-widest mb-3">Write Rejection Reason</p>
                        <textarea wire:model="rejectionReason" rows="3"
                                  placeholder="Explain why this seller application is being rejected…"
                                  class="w-full border border-red-200 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-400 resize-none"></textarea>
                        @error('rejectionReason') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        <div class="flex gap-2 mt-3">
                            <button wire:click="$set('showRejectForm', false)"
                                    class="flex-1 py-2.5 border border-stone-200 bg-white text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50">
                                Cancel
                            </button>
                            <button wire:click="submitRejection()"
                                    class="flex-1 py-2.5 bg-red-600 text-white text-sm font-semibold rounded-xl hover:bg-red-700 transition-colors">
                                <span wire:loading.remove wire:target="submitRejection">Confirm Rejection</span>
                                <span wire:loading wire:target="submitRejection">Saving…</span>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Footer actions (sticky) --}}
            <div class="shrink-0 px-6 py-4 border-t border-stone-100 bg-white flex gap-3">
                <button wire:click="closeView()"
                        class="px-5 py-3 border border-stone-200 text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                    Close
                </button>

                <div class="flex-1 flex gap-2">
                    @if(!$viewingSeller->lgu_verified)
                        <button wire:click="verify({{ $viewingSeller->id }})" wire:loading.attr="disabled" wire:target="verify({{ $viewingSeller->id }})"
                                class="flex-1 flex items-center justify-center gap-2 py-3 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="verify({{ $viewingSeller->id }})">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            <span wire:loading wire:target="verify({{ $viewingSeller->id }})">
                                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            </span>
                            <span wire:loading.remove wire:target="verify({{ $viewingSeller->id }})">Approve Seller</span>
                            <span wire:loading wire:target="verify({{ $viewingSeller->id }})">Approving…</span>
                        </button>
                        <button wire:click="openRejectForm({{ $viewingSeller->id }})"
                                class="flex items-center justify-center gap-1.5 px-5 py-3 border border-red-200 bg-white text-red-600 text-sm font-bold rounded-xl hover:bg-red-50 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            Reject
                        </button>
                    @else
                        <button wire:click="unverify({{ $viewingSeller->id }})" wire:loading.attr="disabled" wire:target="unverify({{ $viewingSeller->id }})"
                                class="flex-1 flex items-center justify-center gap-2 py-3 border border-red-200 bg-white text-red-600 text-sm font-bold rounded-xl hover:bg-red-50 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="unverify({{ $viewingSeller->id }})">Revoke Approval</span>
                            <span wire:loading wire:target="unverify({{ $viewingSeller->id }})">Revoking…</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

</div>
