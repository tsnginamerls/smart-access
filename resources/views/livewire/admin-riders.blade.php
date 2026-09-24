<div>
    {{-- Stats strip --}}
    @php
        $totalCount = \App\Models\User::where('is_rider', true)->count();
        $availableCount = \App\Models\User::where('is_rider', true)->where('rider_status', 'available')->count();
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16l-4-4m0 0l4-4m-4 4h18"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">Total Riders</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-emerald-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-emerald-600 uppercase tracking-wide">Available Now</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $availableCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">No Municipality</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $unassignedCount }}</p>
            </div>
        </div>
    </div>

    @if($unassignedCount > 0)
        <div class="bg-amber-50 border border-amber-200 rounded-xl px-4 py-3 mb-5 text-xs text-amber-800">
            {{ $unassignedCount }} rider{{ $unassignedCount === 1 ? '' : 's' }} without a municipality set — they'll still show up when a seller assigns a rider manually, but won't be auto-suggested.
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <select wire:model.live="municipalityFilter" class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 shadow-sm">
            <option value="all">All Municipalities</option>
            @foreach($municipalities as $m)
                <option value="{{ $m }}">{{ $m }}</option>
            @endforeach
        </select>

        <div class="flex-1"></div>

        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search name or phone…"
                   class="w-56 border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400
                          focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent shadow-sm">
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100">
            @forelse($riders as $rider)
                <div class="p-4">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                            {{ strtoupper(substr($rider->name ?? '?', 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-semibold text-stone-800 truncate">{{ $rider->name }}</p>
                                    <p class="text-xs text-stone-400 truncate">{{ $rider->phone ?? $rider->email }}</p>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-1.5 text-[11px] font-semibold px-2 py-0.5 rounded-lg
                                    {{ match($rider->rider_status) {
                                        'available' => 'text-emerald-700 bg-emerald-50 border border-emerald-200',
                                        'busy'      => 'text-amber-700 bg-amber-50 border border-amber-200',
                                        default     => 'text-stone-500 bg-stone-100 border border-stone-200',
                                    } }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rider->rider_status === 'available' ? 'bg-emerald-500' : ($rider->rider_status === 'busy' ? 'bg-amber-500' : 'bg-stone-400') }}"></span>
                                    {{ ucfirst($rider->rider_status) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-3 mt-1.5 flex-wrap text-xs text-stone-500">
                                <span>{{ $rider->active_deliveries_count }} active</span>
                                <span class="text-stone-300">·</span>
                                <span class="text-emerald-600 font-medium">{{ $rider->delivered_count }} delivered</span>
                            </div>
                            <div class="mt-2">
                                @if($editingId === $rider->id)
                                    <div class="flex items-center gap-1.5">
                                        <select wire:model="editingMunicipality" class="flex-1 min-w-0 text-xs border border-stone-200 rounded-lg px-2 py-2">
                                            <option value="">—</option>
                                            @foreach($municipalities as $m)
                                                <option value="{{ $m }}">{{ $m }}</option>
                                            @endforeach
                                        </select>
                                        <button wire:click="saveMunicipality" class="text-xs px-2.5 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 shrink-0">Save</button>
                                        <button wire:click="cancelEditMunicipality" class="text-xs px-2 py-2 text-stone-500 shrink-0">Cancel</button>
                                    </div>
                                @else
                                    <button wire:click="editMunicipality({{ $rider->id }})" class="text-xs font-medium {{ $rider->municipality ? 'text-stone-700' : 'text-amber-600 italic' }}">
                                        📍 {{ $rider->municipality ?: 'Not set — tap to add' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                    <button wire:click="toggleRider({{ $rider->id }})" wire:confirm="Remove rider access for {{ $rider->name }}?"
                            class="w-full mt-3 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] border border-red-200 bg-white text-red-600 text-xs font-semibold rounded-lg active:scale-95 transition-all">
                        Remove Rider
                    </button>
                </div>
            @empty
                <div class="px-5 py-16 text-center">
                    <div class="w-14 h-14 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 16l-4-4m0 0l4-4m-4 4h18"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-600">No riders yet</p>
                    <p class="text-xs text-stone-400 mt-1">Enable a rider from an account's profile in <a href="{{ route('admin.buyers') }}" class="text-orange-600 hover:underline">Buyers</a>.</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-sm min-w-[700px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80">
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Rider</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Municipality</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Availability</th>
                        <th class="px-5 py-3.5 text-center text-[11px] font-bold text-stone-400 uppercase tracking-wider">Active</th>
                        <th class="px-5 py-3.5 text-center text-[11px] font-bold text-stone-400 uppercase tracking-wider">Delivered</th>
                        <th class="px-5 py-3.5 text-right text-[11px] font-bold text-stone-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @forelse($riders as $rider)
                        <tr class="hover:bg-orange-50/30 transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                        {{ strtoupper(substr($rider->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 leading-snug">{{ $rider->name }}</p>
                                        <p class="text-xs text-stone-400 truncate">{{ $rider->phone ?? $rider->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if($editingId === $rider->id)
                                    <div class="flex items-center gap-1.5">
                                        <select wire:model="editingMunicipality" class="text-xs border border-stone-200 rounded-lg px-2 py-1.5">
                                            <option value="">—</option>
                                            @foreach($municipalities as $m)
                                                <option value="{{ $m }}">{{ $m }}</option>
                                            @endforeach
                                        </select>
                                        <button wire:click="saveMunicipality" class="text-xs px-2 py-1.5 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">Save</button>
                                        <button wire:click="cancelEditMunicipality" class="text-xs px-2 py-1.5 text-stone-500 hover:text-stone-700">Cancel</button>
                                    </div>
                                @else
                                    <button wire:click="editMunicipality({{ $rider->id }})" class="text-xs font-medium {{ $rider->municipality ? 'text-stone-700' : 'text-amber-600 italic' }} hover:underline">
                                        {{ $rider->municipality ?: 'Not set — click to add' }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-lg
                                    {{ match($rider->rider_status) {
                                        'available' => 'text-emerald-700 bg-emerald-50 border border-emerald-200',
                                        'busy'      => 'text-amber-700 bg-amber-50 border border-amber-200',
                                        default     => 'text-stone-500 bg-stone-100 border border-stone-200',
                                    } }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $rider->rider_status === 'available' ? 'bg-emerald-500' : ($rider->rider_status === 'busy' ? 'bg-amber-500' : 'bg-stone-400') }}"></span>
                                    {{ ucfirst($rider->rider_status) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center font-semibold text-stone-700">{{ $rider->active_deliveries_count }}</td>
                            <td class="px-5 py-4 text-center font-semibold text-emerald-600">{{ $rider->delivered_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="toggleRider({{ $rider->id }})" wire:confirm="Remove rider access for {{ $rider->name }}?"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-red-200 bg-white text-red-600 text-xs font-semibold rounded-lg hover:bg-red-50 transition-all">
                                        Remove Rider
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-20 text-center">
                                <div class="w-14 h-14 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 16l-4-4m0 0l4-4m-4 4h18"/></svg>
                                </div>
                                <p class="text-sm font-semibold text-stone-600">No riders yet</p>
                                <p class="text-xs text-stone-400 mt-1">Enable a rider from an account's profile in <a href="{{ route('admin.buyers') }}" class="text-orange-600 hover:underline">Buyers</a>.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($riders->hasPages())
            <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">
                {{ $riders->links() }}
            </div>
        @endif
    </div>
</div>
