<div>
    @php
        $totalCount    = \App\Models\Seller::count();
        $pendingCount  = \App\Models\Seller::where('lgu_verified', false)->count();
        $verifiedCount = \App\Models\Seller::where('lgu_verified', true)->count();
        $tabs = [
            ['value' => 'all',      'label' => 'All',      'count' => $totalCount],
            ['value' => 'pending',  'label' => 'Pending',  'count' => $pendingCount],
            ['value' => 'verified', 'label' => 'Approved', 'count' => $verifiedCount],
        ];
    @endphp

    {{-- Filter tabs --}}
    <div class="flex items-center gap-1 mb-5 bg-white border border-stone-200 rounded-xl p-1 w-fit shadow-sm">
        @foreach($tabs as $tab)
            <button wire:click="$set('filter', '{{ $tab['value'] }}')"
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg text-sm font-medium transition-all
                           {{ $filter === $tab['value']
                               ? 'bg-stone-900 text-white shadow-sm'
                               : 'text-stone-500 hover:text-stone-800 hover:bg-stone-50' }}">
                {{ $tab['label'] }}
                <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-md leading-none
                             {{ $filter === $tab['value'] ? 'bg-white/20 text-white' : 'bg-stone-100 text-stone-500' }}">
                    {{ $tab['count'] }}
                </span>
            </button>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($sellers as $seller)
                <div class="p-4">
                    <div class="flex items-start gap-3 mb-3">
                        <div class="w-10 h-10 rounded-full bg-stone-100 flex items-center justify-center text-stone-700 font-bold text-sm shrink-0">
                            {{ strtoupper(substr($seller->user->name, 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-stone-800 text-sm truncate">{{ $seller->user->name }}</p>
                                    <p class="text-xs text-stone-400 truncate">{{ $seller->user->email ?? $seller->user->phone }}</p>
                                </div>
                                @if($seller->lgu_verified)
                                    <span class="shrink-0 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-md">Verified</span>
                                @else
                                    <span class="shrink-0 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-md">Pending</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs mb-3 bg-stone-50 rounded-xl p-3">
                        <div>
                            <p class="text-stone-400 font-medium mb-0.5">Business</p>
                            <p class="text-stone-700">{{ $seller->business_name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-stone-400 font-medium mb-0.5">Phone</p>
                            <p class="text-stone-700">{{ $seller->user->phone }}</p>
                        </div>
                        <div>
                            <p class="text-stone-400 font-medium mb-0.5">Barangay</p>
                            <p class="text-stone-700">{{ $seller->user->barangay?->name ?? '—' }}</p>
                        </div>
                        <div>
                            <p class="text-stone-400 font-medium mb-0.5">Joined</p>
                            <p class="text-stone-700">{{ $seller->created_at->format('M d, Y') }}</p>
                        </div>
                    </div>
                    @if(!$seller->lgu_verified)
                        <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled"
                                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl px-4 py-2.5 font-semibold text-sm transition-colors disabled:opacity-50 flex items-center justify-center gap-2">
                            <span wire:loading.remove wire:target="verify({{ $seller->id }})">Approve Seller</span>
                            <span wire:loading wire:target="verify({{ $seller->id }})">Approving…</span>
                        </button>
                    @else
                        <button wire:click="unverify({{ $seller->id }})" wire:loading.attr="disabled"
                                class="w-full border border-stone-200 text-stone-500 hover:border-red-200 hover:text-red-600 hover:bg-red-50 rounded-xl px-4 py-2.5 font-semibold text-sm transition-colors disabled:opacity-50">
                            <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke Verification</span>
                            <span wire:loading wire:target="unverify({{ $seller->id }})">Revoking…</span>
                        </button>
                    @endif
                </div>
            @empty
                <div class="py-16 text-center">
                    <div class="w-12 h-12 bg-stone-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-600">No sellers found</p>
                    <p class="text-xs text-stone-400 mt-1">Try a different filter</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/60">
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Seller</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Business</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Phone</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Barangay</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Joined</th>
                        <th class="px-5 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Status</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($sellers as $seller)
                        <tr class="hover:bg-stone-50/60 transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-stone-100 flex items-center justify-center text-stone-700 font-bold text-xs shrink-0">
                                        {{ strtoupper(substr($seller->user->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="font-semibold text-stone-800">{{ $seller->user->name }}</p>
                                        <p class="text-xs text-stone-400">{{ $seller->user->email ?? '—' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-stone-700">{{ $seller->business_name ?? '—' }}</td>
                            <td class="px-5 py-4 text-stone-600 text-xs">{{ $seller->user->phone }}</td>
                            <td class="px-5 py-4">
                                @if($seller->user->barangay)
                                    <span class="text-xs font-medium text-stone-600 bg-stone-100 px-2.5 py-1 rounded-lg">{{ $seller->user->barangay->name }}</span>
                                @else
                                    <span class="text-stone-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-stone-400 whitespace-nowrap">{{ $seller->created_at->format('M d, Y') }}</td>
                            <td class="px-5 py-4">
                                @if($seller->lgu_verified)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2.5 py-1 rounded-lg">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Verified
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-100 px-2.5 py-1 rounded-lg">
                                        <svg class="w-2.5 h-2.5 fill-current" viewBox="0 0 8 8"><circle cx="4" cy="4" r="3"/></svg>
                                        Pending
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if(!$seller->lgu_verified)
                                    <button wire:click="verify({{ $seller->id }})" wire:loading.attr="disabled"
                                            class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-1.5 rounded-lg transition-colors disabled:opacity-50">
                                        <span wire:loading.remove wire:target="verify({{ $seller->id }})">Approve</span>
                                        <span wire:loading wire:target="verify({{ $seller->id }})">…</span>
                                    </button>
                                @else
                                    <button wire:click="unverify({{ $seller->id }})" wire:loading.attr="disabled"
                                            class="border border-stone-200 text-stone-500 hover:border-red-200 hover:text-red-600 hover:bg-red-50 text-xs font-semibold px-3.5 py-1.5 rounded-lg transition-colors disabled:opacity-50">
                                        <span wire:loading.remove wire:target="unverify({{ $seller->id }})">Revoke</span>
                                        <span wire:loading wire:target="unverify({{ $seller->id }})">…</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center">
                                <div class="w-12 h-12 bg-stone-100 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </div>
                                <p class="text-sm font-semibold text-stone-600">No sellers found</p>
                                <p class="text-xs text-stone-400 mt-1">Try a different filter</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
            {{ $sellers->links() }}
        </div>
    </div>
</div>
