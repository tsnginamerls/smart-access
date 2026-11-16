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
        <div class="bg-white rounded-2xl border border-success-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-success-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-success-500"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-success-600 uppercase tracking-wide">Available Now</p>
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

    <div class="bg-stone-50 border border-stone-200 rounded-xl px-4 py-3 mb-5 text-xs text-stone-600">
        Rider accounts are <span class="font-semibold">delivery-only</span> — they open straight to the Rider Dashboard and can't add to cart or check out.
        A rider who also wants to shop needs a separate buyer account (a different phone number / email).
    </div>

    @if($unassignedCount > 0)
        <div class="bg-warning-50 border border-warning-200 rounded-xl px-4 py-3 mb-5 text-xs text-warning-800">
            {{ $unassignedCount }} rider{{ $unassignedCount === 1 ? '' : 's' }} without a municipality set — they'll still show up when a seller assigns a rider manually, but won't be auto-suggested.
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <select wire:model.live="municipalityFilter" class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
            <option value="all">All Municipalities</option>
            @foreach($municipalities as $m)
                <option value="{{ $m }}">{{ $m }}</option>
            @endforeach
        </select>

        <div class="flex-1"></div>

        <button wire:click="openCreate"
                class="order-last sm:order-none w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2 min-h-[40px] bg-brand-600 text-white text-sm font-semibold rounded-xl hover:bg-brand-700 active:scale-95 transition-all shadow-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            Create Rider Account
        </button>

        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search name or phone…"
                   class="w-56 border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400
                          focus:outline-none focus:ring-2 focus:ring-brand-400 focus:border-transparent shadow-sm">
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">

        {{-- Mobile cards --}}
        <div class="md:hidden divide-y divide-stone-100 transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,municipalityFilter,gotoPage,nextPage,previousPage">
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
                                    <p class="text-xs text-stone-400 truncate">{{ $rider->phone }}</p>
                                    @if($editingEmailId === $rider->id)
                                        <div class="flex items-center gap-1.5 mt-1">
                                            <input type="email" wire:model="editingEmail" placeholder="rider@gmail.com" inputmode="email" autocapitalize="none" spellcheck="false"
                                                   class="flex-1 min-w-0 text-xs border border-stone-200 rounded-xl px-2 py-2">
                                            <button wire:click="saveEmail" class="text-xs px-2.5 py-2 bg-success-600 text-white rounded-xl hover:bg-success-700 shrink-0">Save</button>
                                            <button wire:click="cancelEditEmail" class="text-xs px-2 py-2 text-stone-500 shrink-0">Cancel</button>
                                        </div>
                                        @error('editingEmail') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                                    @elseif($rider->email)
                                        <button wire:click="editEmail({{ $rider->id }})" class="text-xs text-stone-500 truncate max-w-full hover:underline" title="Sign-in codes are emailed here">✉ {{ $rider->email }}</button>
                                    @else
                                        <button wire:click="editEmail({{ $rider->id }})" class="text-xs font-semibold text-warning-700 hover:underline">⚠ No email — sign-in code can't be sent · Add</button>
                                    @endif
                                </div>
                                <x-ui.badge :status="$rider->rider_status" size="xs" dot class="shrink-0">{{ ucfirst($rider->rider_status) }}</x-ui.badge>
                            </div>
                            <div class="flex items-center gap-3 mt-1.5 flex-wrap text-xs text-stone-500">
                                <span>{{ $rider->active_deliveries_count }} active</span>
                                <span class="text-stone-300">·</span>
                                <span class="text-success-600 font-medium">{{ $rider->delivered_count }} delivered</span>
                            </div>
                            <div class="mt-2">
                                @if($editingId === $rider->id)
                                    <div class="flex items-center gap-1.5">
                                        <select wire:model="editingMunicipality" class="flex-1 min-w-0 text-xs border border-stone-200 rounded-xl px-2 py-2">
                                            <option value="">—</option>
                                            @foreach($municipalities as $m)
                                                <option value="{{ $m }}">{{ $m }}</option>
                                            @endforeach
                                        </select>
                                        <button wire:click="saveMunicipality" class="text-xs px-2.5 py-2 bg-success-600 text-white rounded-xl hover:bg-success-700 shrink-0">Save</button>
                                        <button wire:click="cancelEditMunicipality" class="text-xs px-2 py-2 text-stone-500 shrink-0">Cancel</button>
                                    </div>
                                @else
                                    <button wire:click="editMunicipality({{ $rider->id }})" class="text-xs font-medium {{ $rider->municipality ? 'text-stone-700' : 'text-warning-600 italic' }}">
                                        📍 {{ $rider->municipality ?: 'Not set — tap to add' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                    <button wire:click="toggleRider({{ $rider->id }})" wire:confirm="Remove rider access for {{ $rider->name }}?"
                            class="w-full mt-3 inline-flex items-center justify-center gap-1.5 px-3 py-2 min-h-[40px] border border-danger-200 bg-white text-danger-600 text-xs font-semibold rounded-xl active:scale-95 transition-all">
                        Remove Rider
                    </button>
                </div>
            @empty
                <div class="px-5 py-16 text-center">
                    <div class="w-14 h-14 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                        <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 16l-4-4m0 0l4-4m-4 4h18"/></svg>
                    </div>
                    <p class="text-sm font-semibold text-stone-600">No riders yet</p>
                    <p class="text-xs text-stone-400 mt-1">Use <button type="button" wire:click="openCreate" class="text-brand-600 hover:underline font-semibold">Create Rider Account</button> to add a delivery-only rider.</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop table --}}
        <div class="hidden md:block overflow-x-auto transition-opacity duration-150" wire:loading.class="opacity-50 pointer-events-none" wire:target="search,municipalityFilter,gotoPage,nextPage,previousPage">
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
                        <tr class="hover:bg-brand-50/30 transition-colors">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-bold text-sm shrink-0">
                                        {{ strtoupper(substr($rider->name ?? '?', 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-stone-800 leading-snug">{{ $rider->name }}</p>
                                        <p class="text-xs text-stone-400 truncate">{{ $rider->phone }}</p>
                                        @if($editingEmailId === $rider->id)
                                        <div class="flex items-center gap-1.5 mt-1">
                                            <input type="email" wire:model="editingEmail" placeholder="rider@gmail.com" inputmode="email" autocapitalize="none" spellcheck="false"
                                                   class="flex-1 min-w-0 text-xs border border-stone-200 rounded-xl px-2 py-2">
                                            <button wire:click="saveEmail" class="text-xs px-2.5 py-2 bg-success-600 text-white rounded-xl hover:bg-success-700 shrink-0">Save</button>
                                            <button wire:click="cancelEditEmail" class="text-xs px-2 py-2 text-stone-500 shrink-0">Cancel</button>
                                        </div>
                                        @error('editingEmail') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                                    @elseif($rider->email)
                                        <button wire:click="editEmail({{ $rider->id }})" class="text-xs text-stone-500 truncate max-w-full hover:underline" title="Sign-in codes are emailed here">✉ {{ $rider->email }}</button>
                                    @else
                                        <button wire:click="editEmail({{ $rider->id }})" class="text-xs font-semibold text-warning-700 hover:underline">⚠ No email — sign-in code can't be sent · Add</button>
                                    @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @if($editingId === $rider->id)
                                    <div class="flex items-center gap-1.5">
                                        <select wire:model="editingMunicipality" class="text-xs border border-stone-200 rounded-xl px-2 py-1.5">
                                            <option value="">—</option>
                                            @foreach($municipalities as $m)
                                                <option value="{{ $m }}">{{ $m }}</option>
                                            @endforeach
                                        </select>
                                        <button wire:click="saveMunicipality" class="text-xs px-2 py-1.5 bg-success-600 text-white rounded-xl hover:bg-success-700">Save</button>
                                        <button wire:click="cancelEditMunicipality" class="text-xs px-2 py-1.5 text-stone-500 hover:text-stone-700">Cancel</button>
                                    </div>
                                @else
                                    <button wire:click="editMunicipality({{ $rider->id }})" class="text-xs font-medium {{ $rider->municipality ? 'text-stone-700' : 'text-warning-600 italic' }} hover:underline">
                                        {{ $rider->municipality ?: 'Not set — click to add' }}
                                    </button>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <x-ui.badge :status="$rider->rider_status" dot>{{ ucfirst($rider->rider_status) }}</x-ui.badge>
                            </td>
                            <td class="px-5 py-4 text-center font-semibold text-stone-700">{{ $rider->active_deliveries_count }}</td>
                            <td class="px-5 py-4 text-center font-semibold text-success-600">{{ $rider->delivered_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    <button wire:click="toggleRider({{ $rider->id }})" wire:confirm="Remove rider access for {{ $rider->name }}?"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-danger-200 bg-white text-danger-600 text-xs font-semibold rounded-xl hover:bg-danger-50 transition-all">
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
                                <p class="text-xs text-stone-400 mt-1">Use <button type="button" wire:click="openCreate" class="text-brand-600 hover:underline font-semibold">Create Rider Account</button> to add a delivery-only rider.</p>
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

    {{-- Create rider account modal --}}
    @if($showCreate)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-end sm:items-center justify-center p-0 sm:p-4" wire:keydown.escape="closeCreate">
            <form wire:submit="createRider" class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl shadow-2xl p-5 sm:p-6 max-h-[92vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 mb-1">
                    <h3 class="text-lg font-bold text-stone-800">Create Rider Account</h3>
                    <button type="button" wire:click="closeCreate" class="p-1 text-stone-400 hover:text-stone-700" aria-label="Close">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <p class="text-xs text-stone-500 mb-4">A separate, delivery-only login. Use a phone number that isn't already on a buyer or seller account.</p>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Full name</label>
                        <input wire:model="newName" type="text" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
                        @error('newName') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-600 mb-1">Phone (login)</label>
                            <input inputmode="tel" autocomplete="tel" wire:model="newPhone" type="tel" placeholder="09XXXXXXXXX" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @error('newPhone') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-600 mb-1">Email <span class="font-normal text-stone-400">(Gmail — the rider's sign-in code is sent here)</span></label>
                            <input inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false" wire:model="newEmail" type="email" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
                            @error('newEmail') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-stone-600 mb-1">Municipality</label>
                            <select wire:model="newMunicipality" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-400">
                                <option value="">Select town…</option>
                                @foreach($municipalities as $m)
                                    <option value="{{ $m }}">{{ $m }}</option>
                                @endforeach
                            </select>
                            @error('newMunicipality') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-stone-600 mb-1">Vehicle</label>
                            <select wire:model="newVehicleType" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-brand-400">
                                @foreach(\App\Models\User::VEHICLE_TYPES as $v)
                                    <option value="{{ $v }}">{{ ucfirst($v) }}</option>
                                @endforeach
                            </select>
                            @error('newVehicleType') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-600 mb-1">Temporary password</label>
                        <input wire:model="newPassword" type="text" autocomplete="new-password" class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-brand-400">
                        <p class="text-[11px] text-stone-400 mt-1">At least 8 characters. Give it to the rider in person; they can change it via Forgot Password.</p>
                        @error('newPassword') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex gap-3 mt-5">
                    <button type="button" wire:click="closeCreate" class="flex-1 py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">Cancel</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="createRider"
                            class="flex-1 py-2.5 bg-brand-600 text-white rounded-xl text-sm font-semibold hover:bg-brand-700 disabled:opacity-60">
                        Create Rider
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
