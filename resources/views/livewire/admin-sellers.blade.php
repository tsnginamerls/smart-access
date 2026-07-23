<div>
    @php
        $totalCount    = \App\Models\Seller::count();
        $pendingCount  = \App\Models\Seller::where('lgu_verified', false)->count();
        $verifiedCount = \App\Models\Seller::where('lgu_verified', true)->count();
    @endphp

    {{-- Alpine wrapper for responsive show/hide --}}
    <div x-data="{ wide: window.innerWidth >= 640 }"
         @resize.window.debounce.200ms="wide = window.innerWidth >= 640">

        {{-- ── Toolbar ── --}}
        <div class="flex flex-wrap items-center gap-3 mb-5">

            {{-- Filter tabs --}}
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
                        <span class="text-[11px] font-bold px-1.5 py-0.5 rounded-full min-w-[20px] text-center leading-none
                                     {{ $filter === $tab['value'] ? 'bg-white/25 text-white' : 'bg-stone-100 text-stone-500' }}">
                            {{ $tab['count'] }}
                        </span>
                    </button>
                @endforeach
            </div>

            <div class="flex-1"></div>

            {{-- Search --}}
            <div class="relative">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input wire:model.live.debounce.300ms="search"
                       type="text"
                       placeholder="Search sellers…"
                       class="w-56 border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400
                              focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent shadow-sm transition-all">
                @if($search)
                    <button wire:click="$set('search', '')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                @endif
            </div>
        </div>

        {{-- ── Mobile: stacked cards (shown when narrow) ── --}}
        <div x-show="!wide" class="space-y-3">
            @forelse($sellers as $seller)
                <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4">
                    <div class="flex items-start gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-stone-800 flex items-center justify-center text-white font-bold text-sm shrink-0">
                            {{ strtoupper(substr($seller->user->name ?? '?', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-stone-800 text-sm truncate">{{ $seller->user->name }}</p>
                            <p class="text-xs text-stone-400 truncate">{{ $seller->user->email ?? $seller->user->phone }}</p>
                        </div>
                        @if($seller->lgu_verified)
                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-lg">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                Verified
                            </span>
                        @else
                            <span class="shrink-0 inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-lg">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                Pending
                            </span>
                        @endif
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs bg-stone-50 rounded-xl p-3 mb-3">
                        <div><p class="text-stone-400 mb-0.5">Business</p><p class="text-stone-700 font-medium">{{ $seller->business_name ?? '—' }}</p></div>
                        <div><p class="text-stone-400 mb-0.5">Phone</p><p class="text-stone-700 font-mono">{{ $seller->user->phone }}</p></div>
                        <div><p class="text-stone-400 mb-0.5">Barangay</p><p class="text-stone-700">{{ $seller->user->barangay?->name ?? '—' }}</p></div>
                        <div><p class="text-stone-400 mb-0.5">Registered</p><p class="text-stone-700">{{ $seller->created_at->format('M d, Y') }}</p></div>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="viewSeller({{ $seller->id }})"
                                style="flex:1;display:flex;align-items:center;justify-content:center;gap:8px;
                                       background:#fff;color:#44403c;border:1px solid #d6d3d1;cursor:pointer;
                                       font-size:13px;font-weight:600;padding:10px 16px;border-radius:12px;">
                            <svg style="width:15px;height:15px" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            View
                        </button>
                        <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled"
                                @if($seller->lgu_verified) disabled @endif
                                style="{{ $seller->lgu_verified
                                    ? 'background:#f5f5f4;color:#a8a29e;border:1px solid #e7e5e4;opacity:0.5;cursor:not-allowed;'
                                    : 'background:#059669;color:#fff;border:1px solid #059669;cursor:pointer;' }}
                                   flex:1;display:flex;align-items:center;justify-content:center;gap:8px;
                                   font-size:13px;font-weight:600;padding:10px 16px;border-radius:12px;">
                            <svg style="width:15px;height:15px" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span wire:loading.remove wire:target="verify({{ $seller->id }})">Approve</span>
                            <span wire:loading wire:target="verify({{ $seller->id }})">…</span>
                        </button>
                        <button wire:click="unverify({{ $seller->id }})" wire:loading.attr="disabled"
                                @if(!$seller->lgu_verified) disabled @endif
                                style="{{ !$seller->lgu_verified
                                    ? 'background:#f5f5f4;color:#a8a29e;border:1px solid #e7e5e4;opacity:0.5;cursor:not-allowed;'
                                    : 'background:#fff;color:#dc2626;border:1px solid #fca5a5;cursor:pointer;' }}
                                   flex:1;display:flex;align-items:center;justify-content:center;gap:8px;
                                   font-size:13px;font-weight:600;padding:10px 16px;border-radius:12px;">
                            <svg style="width:15px;height:15px" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke</span>
                            <span wire:loading wire:target="unverify({{ $seller->id }})">…</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-2xl border border-stone-200 py-16 text-center">
                    <div class="w-12 h-12 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-700">No sellers found</p>
                    <p class="text-xs text-stone-400 mt-1">{{ $search ? 'Try a different search term' : 'No sellers match this filter' }}</p>
                </div>
            @endforelse
        </div>

        {{-- ── Desktop: full table (shown when wide) ── --}}
        <div x-show="wide" class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-x-auto">
            <table class="w-full text-sm" style="border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:1px solid #e7e5e4;background:#fafaf9;">
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Seller</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Business</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Phone</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Barangay</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Joined</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sellers as $seller)
                        <tr style="border-bottom:1px solid #f5f5f4;" onmouseover="this.style.background='#fff7ed33'" onmouseout="this.style.background=''">

                            {{-- Seller --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-stone-800 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                        {{ strtoupper(substr($seller->user->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 leading-snug">{{ $seller->user->name }}</p>
                                        <p class="text-xs text-stone-400" style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                            {{ $seller->user->email ?? '—' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            {{-- Business --}}
                            <td class="px-5 py-4">
                                <p class="text-stone-700 font-medium">{{ $seller->business_name ?? '—' }}</p>
                            </td>

                            {{-- Phone --}}
                            <td class="px-5 py-4">
                                <span class="text-xs text-stone-600 font-mono whitespace-nowrap">{{ $seller->user->phone }}</span>
                            </td>

                            {{-- Barangay --}}
                            <td class="px-5 py-4">
                                @if($seller->user->barangay)
                                    <span class="text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-lg">
                                        {{ $seller->user->barangay->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-stone-400">—</span>
                                @endif
                            </td>

                            {{-- Joined --}}
                            <td class="px-5 py-4">
                                <span class="text-xs text-stone-400 whitespace-nowrap">{{ $seller->created_at->format('M d, Y') }}</span>
                            </td>

                            {{-- Status --}}
                            <td class="px-5 py-4">
                                @if($seller->lgu_verified)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2.5 py-1 rounded-lg">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Verified
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-100 px-2.5 py-1 rounded-lg">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Pending
                                    </span>
                                @endif
                            </td>

                            {{-- Action --}}
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    {{-- View --}}
                                    <button wire:click="viewSeller({{ $seller->id }})"
                                            style="background:#fff;color:#44403c;border:1px solid #d6d3d1;cursor:pointer;
                                                   display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;
                                                   padding:6px 12px;border-radius:8px;">
                                        <svg style="width:13px;height:13px;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        View
                                    </button>
                                    {{-- Approve --}}
                                    <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled"
                                            @if($seller->lgu_verified) disabled @endif
                                            style="{{ $seller->lgu_verified
                                                ? 'background:#f5f5f4;color:#a8a29e;border:1px solid #e7e5e4;opacity:0.5;cursor:not-allowed;'
                                                : 'background:#059669;color:#fff;border:1px solid #059669;cursor:pointer;' }}
                                               display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;
                                               padding:6px 14px;border-radius:8px;transition:opacity .15s;">
                                        <svg style="width:13px;height:13px;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span wire:loading.remove wire:target="verify({{ $seller->id }})">Approve</span>
                                        <span wire:loading wire:target="verify({{ $seller->id }})">…</span>
                                    </button>
                                    {{-- Revoke --}}
                                    <button wire:click="unverify({{ $seller->id }})" wire:loading.attr="disabled"
                                            @if(!$seller->lgu_verified) disabled @endif
                                            style="{{ !$seller->lgu_verified
                                                ? 'background:#f5f5f4;color:#a8a29e;border:1px solid #e7e5e4;opacity:0.5;cursor:not-allowed;'
                                                : 'background:#fff;color:#dc2626;border:1px solid #fca5a5;cursor:pointer;' }}
                                               display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;
                                               padding:6px 14px;border-radius:8px;transition:opacity .15s;">
                                        <svg style="width:13px;height:13px;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                        </svg>
                                        <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke</span>
                                        <span wire:loading wire:target="unverify({{ $seller->id }})">…</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div class="w-12 h-12 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </div>
                                <p class="text-sm font-semibold text-stone-700">No sellers found</p>
                                <p class="text-xs text-stone-400 mt-1">{{ $search ? 'Try a different search term' : 'No sellers match this filter' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($sellers->hasPages())
                <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
                    {{ $sellers->links() }}
                </div>
            @endif
        </div>

    </div>{{-- end Alpine wrapper --}}

    {{-- ── Seller Detail Modal ── --}}
    @if($viewingSeller)
    <div wire:click="closeView()"
         style="position:fixed;inset:0;background:rgba(28,25,23,0.55);z-index:50;display:flex;align-items:center;justify-content:center;padding:16px;">
        <div onclick="event.stopPropagation()"
             style="background:#fff;border-radius:20px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;box-shadow:0 25px 60px rgba(0,0,0,0.2);">

            {{-- Header --}}
            <div style="display:flex;align-items:center;justify-content:space-between;padding:20px 24px 16px;border-bottom:1px solid #e7e5e4;position:sticky;top:0;background:#fff;z-index:1;border-radius:20px 20px 0 0;">
                <div>
                    <p style="font-size:16px;font-weight:700;color:#1c1917;margin:0 0 3px">Seller Registration Details</p>
                    <p style="font-size:12px;color:#78716c;margin:0">Review all information before approving or revoking access</p>
                </div>
                <button wire:click="closeView()"
                        style="background:#f5f5f4;border:none;cursor:pointer;width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#78716c;flex-shrink:0;margin-left:16px;">
                    <svg style="width:16px;height:16px" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Body --}}
            <div style="padding:20px 24px;">

                {{-- Profile strip --}}
                <div style="display:flex;align-items:center;gap:14px;padding:14px 16px;background:#fafaf9;border-radius:14px;margin-bottom:22px;">
                    <div style="width:48px;height:48px;border-radius:50%;background:#1c1917;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:18px;flex-shrink:0;">
                        {{ strtoupper(substr($viewingSeller->user->name ?? '?', 0, 1)) }}
                    </div>
                    <div style="flex:1;min-width:0;">
                        <p style="font-weight:700;font-size:15px;color:#1c1917;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            {{ $viewingSeller->user->name }}
                        </p>
                        <p style="font-size:12px;color:#78716c;margin:3px 0 0;">
                            Registered {{ $viewingSeller->created_at->format('F d, Y') }}
                        </p>
                    </div>
                    @if($viewingSeller->lgu_verified)
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;color:#059669;background:#d1fae5;border:1px solid #a7f3d0;padding:5px 12px;border-radius:20px;flex-shrink:0;">
                            <svg style="width:12px;height:12px" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                            </svg>
                            Verified
                        </span>
                    @else
                        <span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;color:#b45309;background:#fef3c7;border:1px solid #fde68a;padding:5px 12px;border-radius:20px;flex-shrink:0;">
                            <span style="width:7px;height:7px;border-radius:50%;background:#f59e0b;display:inline-block;"></span>
                            Pending
                        </span>
                    @endif
                </div>

                {{-- Contact Information --}}
                <p style="font-size:11px;font-weight:700;color:#a8a29e;text-transform:uppercase;letter-spacing:.07em;margin:0 0 10px;">Contact Information</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:22px;">
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Full Name</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;">{{ $viewingSeller->user->name ?? '—' }}</p>
                    </div>
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Phone</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;font-family:monospace;">{{ $viewingSeller->user->phone ?? '—' }}</p>
                    </div>
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Email</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;word-break:break-all;">{{ $viewingSeller->user->email ?? '—' }}</p>
                    </div>
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Barangay</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;">{{ $viewingSeller->user->barangay?->name ?? '—' }}</p>
                    </div>
                </div>

                {{-- Business Information --}}
                <p style="font-size:11px;font-weight:700;color:#a8a29e;text-transform:uppercase;letter-spacing:.07em;margin:0 0 10px;">Business Information</p>
                <div style="display:grid;gap:10px;margin-bottom:22px;">
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Business Name</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;">{{ $viewingSeller->business_name ?? '—' }}</p>
                    </div>
                    @if($viewingSeller->bio)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Bio / Description</p>
                        <p style="font-size:13px;color:#44403c;margin:0;line-height:1.6;">{{ $viewingSeller->bio }}</p>
                    </div>
                    @endif
                    @if($viewingSeller->address)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Address</p>
                        <p style="font-size:13px;color:#44403c;margin:0;">{{ $viewingSeller->address }}</p>
                    </div>
                    @endif
                    @if($viewingSeller->latitude && $viewingSeller->longitude)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">GPS Coordinates</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;font-family:monospace;">{{ $viewingSeller->latitude }}, {{ $viewingSeller->longitude }}</p>
                    </div>
                    @endif
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                        <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                            <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Capacity Status</p>
                            <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;text-transform:capitalize;">{{ $viewingSeller->capacity_status ?? 'available' }}</p>
                        </div>
                        <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                            <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Seller ID</p>
                            <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;font-family:monospace;">#{{ $viewingSeller->id }}</p>
                        </div>
                    </div>
                </div>

                {{-- Payment Information --}}
                @if($viewingSeller->gcash_number || $viewingSeller->bank_name)
                <p style="font-size:11px;font-weight:700;color:#a8a29e;text-transform:uppercase;letter-spacing:.07em;margin:0 0 10px;">Payment Information</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:22px;">
                    @if($viewingSeller->gcash_number)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">GCash Number</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;font-family:monospace;">{{ $viewingSeller->gcash_number }}</p>
                    </div>
                    @endif
                    @if($viewingSeller->bank_name)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Bank</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;">{{ $viewingSeller->bank_name }}</p>
                    </div>
                    @endif
                    @if($viewingSeller->bank_account_number)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Account Number</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;font-family:monospace;">{{ $viewingSeller->bank_account_number }}</p>
                    </div>
                    @endif
                    @if($viewingSeller->bank_account_name)
                    <div style="padding:12px;background:#fafaf9;border-radius:12px;">
                        <p style="font-size:11px;color:#a8a29e;margin:0 0 3px;">Account Name</p>
                        <p style="font-size:13px;font-weight:600;color:#1c1917;margin:0;">{{ $viewingSeller->bank_account_name }}</p>
                    </div>
                    @endif
                </div>
                @endif

                {{-- Accreditation Documents --}}
                @if($viewingSeller->dti_cert_path || $viewingSeller->sanitary_permit_path || $viewingSeller->barangay_clearance_path)
                <p style="font-size:11px;font-weight:700;color:#a8a29e;text-transform:uppercase;letter-spacing:.07em;margin:0 0 10px;">Accreditation Documents</p>
                <div style="display:grid;gap:8px;margin-bottom:22px;">
                    @foreach([
                        ['path' => $viewingSeller->dti_cert_path,           'label' => 'DTI Certificate'],
                        ['path' => $viewingSeller->sanitary_permit_path,    'label' => 'Sanitary Permit'],
                        ['path' => $viewingSeller->barangay_clearance_path, 'label' => 'Barangay Clearance'],
                    ] as $doc)
                        @if($doc['path'])
                            <a href="{{ asset('storage/' . $doc['path']) }}" target="_blank"
                               style="display:flex;align-items:center;gap:10px;padding:10px 14px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;text-decoration:none;">
                                <svg style="width:16px;height:16px;color:#16a34a;flex-shrink:0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span style="font-size:13px;font-weight:600;color:#15803d;flex:1;">{{ $doc['label'] }}</span>
                                <svg style="width:12px;height:12px;color:#86efac" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        @endif
                    @endforeach
                </div>
                @endif

                {{-- Rejection Reason (if any) --}}
                @if(!$viewingSeller->lgu_verified && $viewingSeller->rejection_reason)
                <div style="padding:12px;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;margin-bottom:22px;">
                    <p style="font-size:11px;font-weight:700;color:#991b1b;text-transform:uppercase;letter-spacing:.07em;margin:0 0 6px;">Previous Rejection Reason</p>
                    <p style="font-size:13px;color:#7f1d1d;margin:0;line-height:1.5;">{{ $viewingSeller->rejection_reason }}</p>
                </div>
                @endif

                {{-- Reject with Reason form --}}
                @if($showRejectForm && $rejectingId === $viewingSeller->id)
                <div style="margin-bottom:22px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#a8a29e;text-transform:uppercase;letter-spacing:.07em;margin:0 0 8px;">Rejection Reason <span style="color:#ef4444">*</span></label>
                    <textarea wire:model="rejectionReason" rows="3" placeholder="Explain why this seller is being rejected…"
                              style="width:100%;border:1px solid #d6d3d1;border-radius:10px;padding:10px 12px;font-size:13px;color:#1c1917;resize:none;box-sizing:border-box;focus:outline:none;"></textarea>
                    @error('rejectionReason') <p style="color:#dc2626;font-size:12px;margin:4px 0 0;">{{ $message }}</p> @enderror
                    <div style="display:flex;gap:8px;margin-top:10px;">
                        <button wire:click="$set('showRejectForm', false)"
                                style="flex:1;background:#f5f5f4;color:#78716c;border:1px solid #e7e5e4;cursor:pointer;padding:9px;border-radius:10px;font-size:13px;font-weight:600;">Cancel</button>
                        <button wire:click="submitRejection()"
                                style="flex:1;background:#dc2626;color:#fff;border:none;cursor:pointer;padding:9px;border-radius:10px;font-size:13px;font-weight:600;">
                            <span wire:loading.remove wire:target="submitRejection">Submit Rejection</span>
                            <span wire:loading wire:target="submitRejection">Saving…</span>
                        </button>
                    </div>
                </div>
                @endif

                {{-- Verification details (if already approved) --}}
                @if($viewingSeller->lgu_verified && $viewingSeller->verifier)
                <p style="font-size:11px;font-weight:700;color:#a8a29e;text-transform:uppercase;letter-spacing:.07em;margin:0 0 10px;">Verification Details</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:22px;">
                    <div style="padding:12px;background:#ecfdf5;border-radius:12px;border:1px solid #d1fae5;">
                        <p style="font-size:11px;color:#6b7280;margin:0 0 3px;">Approved By</p>
                        <p style="font-size:13px;font-weight:600;color:#059669;margin:0;">{{ $viewingSeller->verifier->name }}</p>
                    </div>
                    <div style="padding:12px;background:#ecfdf5;border-radius:12px;border:1px solid #d1fae5;">
                        <p style="font-size:11px;color:#6b7280;margin:0 0 3px;">Approved On</p>
                        <p style="font-size:13px;font-weight:600;color:#059669;margin:0;">{{ $viewingSeller->verified_at?->format('M d, Y g:i A') ?? '—' }}</p>
                    </div>
                </div>
                @endif

            </div>{{-- end body --}}

            {{-- Footer actions --}}
            <div style="display:flex;gap:10px;padding:16px 24px;border-top:1px solid #e7e5e4;position:sticky;bottom:0;background:#fff;border-radius:0 0 20px 20px;flex-wrap:wrap;">
                <button wire:click="closeView()"
                        style="background:#fff;color:#44403c;border:1px solid #d6d3d1;cursor:pointer;
                               display:flex;align-items:center;justify-content:center;
                               font-size:14px;font-weight:600;padding:12px 18px;border-radius:12px;">
                    Close
                </button>
                <div style="flex:1;display:flex;gap:10px;">
                    <button wire:click="verify({{ $viewingSeller->id }})" wire:loading.attr="disabled"
                            @if($viewingSeller->lgu_verified) disabled @endif
                            style="{{ $viewingSeller->lgu_verified
                                ? 'background:#f5f5f4;color:#a8a29e;border:1px solid #e7e5e4;opacity:0.5;cursor:not-allowed;'
                                : 'background:#059669;color:#fff;border:1px solid #059669;cursor:pointer;' }}
                               flex:1;display:flex;align-items:center;justify-content:center;gap:8px;
                               font-size:14px;font-weight:600;padding:12px;border-radius:12px;">
                        <svg style="width:15px;height:15px" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span wire:loading.remove wire:target="verify({{ $viewingSeller->id }})">Approve</span>
                        <span wire:loading wire:target="verify({{ $viewingSeller->id }})">Approving…</span>
                    </button>
                    @if(!$viewingSeller->lgu_verified)
                        <button wire:click="openRejectForm({{ $viewingSeller->id }})"
                                style="background:#fff;color:#dc2626;border:1px solid #fca5a5;cursor:pointer;
                                       display:flex;align-items:center;justify-content:center;gap:6px;
                                       font-size:14px;font-weight:600;padding:12px 16px;border-radius:12px;">
                            <svg style="width:14px;height:14px" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            Reject
                        </button>
                    @else
                        <button wire:click="unverify({{ $viewingSeller->id }})" wire:loading.attr="disabled"
                                style="background:#fff;color:#dc2626;border:1px solid #fca5a5;cursor:pointer;
                                       display:flex;align-items:center;justify-content:center;gap:8px;
                                       font-size:14px;font-weight:600;padding:12px 16px;border-radius:12px;">
                            <svg style="width:14px;height:14px" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                            </svg>
                            <span wire:loading.remove wire:target="unverify({{ $viewingSeller->id }})">Revoke</span>
                            <span wire:loading wire:target="unverify({{ $viewingSeller->id }})">Revoking…</span>
                        </button>
                    @endif
                </div>
            </div>

        </div>
    </div>
    @endif

</div>
