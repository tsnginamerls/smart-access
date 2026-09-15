<div>
    {{-- Stats strip --}}
    @php
        $totalCount = \App\Models\User::where('is_rider', true)->count();
        $availableCount = \App\Models\User::where('is_rider', true)->where('rider_status', 'available')->count();
    @endphp

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-stone-100 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 text-stone-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16l-4-4m0 0l4-4m-4 4h18"/></svg>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-stone-400 uppercase tracking-wide">Total Riders</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $totalCount }}</p>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-4 flex items-center gap-3">
            <div class="w-9 h-9 bg-amber-50 rounded-xl flex items-center justify-center shrink-0">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <div>
                <p class="text-[11px] font-semibold text-amber-500 uppercase tracking-wide">Pending Applications</p>
                <p class="text-xl font-black text-stone-900 leading-none">{{ $pendingCount }}</p>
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
        <div class="flex items-center gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
            @foreach([
                ['value' => 'all',            'label' => 'All'],
                ['value' => 'pending_review', 'label' => 'Pending'],
                ['value' => 'active',         'label' => 'Active'],
                ['value' => 'rejected',       'label' => 'Rejected'],
                ['value' => 'none',           'label' => 'Admin-added'],
            ] as $tab)
                <button wire:click="$set('applicationFilter', '{{ $tab['value'] }}')"
                        class="whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-all
                               {{ $applicationFilter === $tab['value']
                                   ? 'bg-stone-900 text-white shadow-sm'
                                   : 'text-stone-500 hover:text-stone-800 hover:bg-stone-100' }}">
                    {{ $tab['label'] }}
                </button>
            @endforeach
        </div>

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
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[800px]">
                <thead>
                    <tr class="border-b border-stone-100 bg-stone-50/80">
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Rider</th>
                        <th class="px-5 py-3.5 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">Application</th>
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
                                @if($rider->rider_application_status === 'pending_review')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-lg">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Pending
                                    </span>
                                @elseif($rider->rider_application_status === 'active')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-lg">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                        Approved
                                    </span>
                                @elseif($rider->rider_application_status === 'rejected')
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-700 bg-red-50 border border-red-200 px-2.5 py-1 rounded-lg">
                                        Rejected
                                    </span>
                                @else
                                    <span class="text-xs text-stone-400 italic">Admin-added</span>
                                @endif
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
                                @if($rider->is_rider)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-lg
                                        {{ match($rider->rider_status) {
                                            'available' => 'text-emerald-700 bg-emerald-50 border border-emerald-200',
                                            'busy'      => 'text-amber-700 bg-amber-50 border border-amber-200',
                                            default     => 'text-stone-500 bg-stone-100 border border-stone-200',
                                        } }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $rider->rider_status === 'available' ? 'bg-emerald-500' : ($rider->rider_status === 'busy' ? 'bg-amber-500' : 'bg-stone-400') }}"></span>
                                        {{ ucfirst($rider->rider_status) }}
                                    </span>
                                @else
                                    <span class="text-xs text-stone-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center font-semibold text-stone-700">{{ $rider->active_deliveries_count }}</td>
                            <td class="px-5 py-4 text-center font-semibold text-emerald-600">{{ $rider->delivered_count }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-2">
                                    @if($rider->rider_application_status)
                                        <button wire:click="viewApplication({{ $rider->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-stone-200 text-stone-600 text-xs font-semibold rounded-lg hover:bg-stone-50 hover:border-stone-300 transition-all">
                                            Review
                                        </button>
                                    @endif
                                    @if($rider->is_rider)
                                        <button wire:click="toggleRider({{ $rider->id }})" wire:confirm="Remove rider access for {{ $rider->name }}?"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 border border-red-200 bg-white text-red-600 text-xs font-semibold rounded-lg hover:bg-red-50 transition-all">
                                            Remove Rider
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-20 text-center">
                                <div class="w-14 h-14 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 16l-4-4m0 0l4-4m-4 4h18"/></svg>
                                </div>
                                <p class="text-sm font-semibold text-stone-600">No riders yet</p>
                                <p class="text-xs text-stone-400 mt-1">Enable a rider from an account's profile in <a href="{{ route('admin.buyers') }}" class="text-orange-600 hover:underline">Buyers</a>, or wait for a self-service application.</p>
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

    {{-- ── Application Review Modal ── --}}
    @if($viewingApplicant)
    @php
        $a = $viewingApplicant;
        $docs = [
            ['path' => $a->id_document_path,     'label' => 'Government ID',    'icon' => '🪪', 'url' => $a->id_document_path ? route('admin.users.id-document', $a) : null],
            ['path' => $a->drivers_license_path, 'label' => "Driver's License", 'icon' => '🛵', 'url' => $a->drivers_license_path ? route('admin.users.rider-document', [$a, 'license']) : null],
            ['path' => $a->vehicle_or_cr_path,   'label' => 'Vehicle OR/CR',    'icon' => '📄', 'url' => $a->vehicle_or_cr_path ? route('admin.users.rider-document', [$a, 'or_cr']) : null],
        ];
        $imageExts = ['jpg','jpeg','png','gif','webp'];
    @endphp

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
             class="relative bg-white rounded-2xl w-full max-w-2xl max-h-[92vh] flex flex-col shadow-2xl overflow-hidden"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0">

            {{-- Header --}}
            <div class="shrink-0 flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-stone-100">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-stone-700 to-stone-900 flex items-center justify-center text-white font-black text-base shrink-0">
                        {{ strtoupper(substr($a->name ?? '?', 0, 1)) }}
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-stone-900 leading-tight">{{ $a->name }}</h2>
                        <p class="text-xs text-stone-400 mt-0.5">{{ $a->email ?? $a->phone }} · Applied {{ $a->created_at->format('M d, Y') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($a->rider_application_status === 'active')
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Approved
                        </span>
                    @elseif($a->rider_application_status === 'rejected')
                        <span class="text-xs font-bold text-red-700 bg-red-50 border border-red-200 px-2.5 py-1 rounded-full">Rejected</span>
                    @else
                        <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-700 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Pending
                        </span>
                    @endif
                    <button wire:click="closeView()"
                            class="w-8 h-8 bg-stone-100 hover:bg-stone-200 rounded-lg flex items-center justify-center text-stone-500 hover:text-stone-800 transition-colors ml-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>

            {{-- Scrollable body --}}
            <div class="flex-1 overflow-y-auto">

                <div class="px-6 pt-5 pb-4">
                    <p class="text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-3">Identity &amp; Contact</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach([
                            ['Phone',     $a->phone ?? '—'],
                            ['Email',     $a->email ?? '—'],
                            ['ID Type',   \App\Models\User::ID_TYPES[$a->id_type] ?? '—'],
                            ['ID Number', $a->id_number ?? '—'],
                        ] as [$lbl, $val])
                            <div class="bg-stone-50 rounded-xl p-3 min-w-0">
                                <p class="text-[10px] text-stone-400 mb-0.5">{{ $lbl }}</p>
                                <p class="text-xs font-semibold text-stone-800 truncate">{{ $val }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-stone-50"></div>

                <div class="px-6 pt-5 pb-4">
                    <p class="text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-3">Coverage &amp; Vehicle</p>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-stone-50 rounded-xl p-3">
                            <p class="text-[10px] text-stone-400 mb-0.5">Municipality</p>
                            <p class="text-sm font-bold text-stone-900">{{ $a->municipality ?? '—' }}</p>
                        </div>
                        <div class="bg-stone-50 rounded-xl p-3">
                            <p class="text-[10px] text-stone-400 mb-0.5">Vehicle Type</p>
                            <p class="text-sm font-bold text-stone-900 capitalize">{{ $a->vehicle_type ?? '—' }}</p>
                        </div>
                    </div>
                </div>

                <div class="border-t border-stone-50"></div>

                <div class="px-6 pt-5 pb-4">
                    <p class="text-[10px] font-bold text-stone-400 uppercase tracking-widest mb-3">Documents</p>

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
                                    <div class="border border-stone-200 rounded-xl overflow-hidden">
                                        @if($isImage)
                                            <a href="{{ $url }}" target="_blank" title="Open full size">
                                                <img src="{{ $url }}" alt="{{ $doc['label'] }}"
                                                     class="w-full max-h-52 object-cover hover:opacity-90 transition-opacity"
                                                     loading="lazy" decoding="async">
                                            </a>
                                        @endif
                                        <a href="{{ $url }}" target="_blank"
                                           class="flex items-center gap-3 px-4 py-3 {{ $isImage ? 'border-t border-stone-100' : '' }} hover:bg-stone-50 transition-colors group">
                                            <span class="text-lg leading-none">{{ $doc['icon'] }}</span>
                                            <span class="flex-1 text-sm font-semibold text-stone-700 group-hover:text-orange-700 transition-colors">{{ $doc['label'] }}</span>
                                            @if(!$isImage)
                                                <span class="text-[10px] font-bold uppercase text-stone-400 bg-stone-100 px-2 py-0.5 rounded">{{ strtoupper($ext) }}</span>
                                            @endif
                                            <svg class="w-3.5 h-3.5 text-stone-400 group-hover:text-orange-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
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

                @if($a->rider_application_status === 'rejected' && $a->rider_application_rejection_reason)
                    <div class="mx-6 mb-4 bg-red-50 border border-red-200 rounded-xl p-4">
                        <p class="text-[10px] font-bold text-red-600 uppercase tracking-widest mb-2">Rejection Reason</p>
                        <p class="text-sm text-red-800 leading-relaxed">{{ $a->rider_application_rejection_reason }}</p>
                    </div>
                @endif

                @if($a->rider_application_status === 'active' && $a->riderApplicationReviewer)
                    <div class="mx-6 mb-4 bg-emerald-50 border border-emerald-200 rounded-xl p-4">
                        <p class="text-[10px] font-bold text-emerald-700 uppercase tracking-widest mb-3">Approval Record</p>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-[10px] text-emerald-600 mb-0.5">Approved by</p>
                                <p class="text-sm font-bold text-emerald-800">{{ $a->riderApplicationReviewer->name }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-emerald-600 mb-0.5">Approved on</p>
                                <p class="text-sm font-bold text-emerald-800">{{ $a->rider_application_reviewed_at?->format('M d, Y') ?? '—' }}</p>
                            </div>
                        </div>
                    </div>
                @endif

                @if($showRejectForm && $rejectingId === $a->id)
                    <div class="mx-6 mb-4 bg-red-50 border border-red-200 rounded-xl p-4">
                        <p class="text-[10px] font-bold text-red-600 uppercase tracking-widest mb-3">Write Rejection Reason</p>
                        <textarea wire:model="rejectionReason" rows="3"
                                  placeholder="Explain why this rider application is being rejected…"
                                  class="w-full border border-red-200 rounded-xl px-3 py-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-red-400 resize-none mb-3"></textarea>
                        @error('rejectionReason') <p class="text-xs text-red-600 -mt-2 mb-2">{{ $message }}</p> @enderror
                        <div class="flex gap-2">
                            <button wire:click="$set('showRejectForm', false)"
                                    class="flex-1 py-2.5 border border-stone-200 bg-white text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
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

            </div>{{-- /scrollable body --}}

            {{-- Sticky footer --}}
            <div class="shrink-0 flex items-center gap-2 px-6 py-4 border-t border-stone-100 bg-white">
                <button wire:click="closeView()"
                        class="px-4 py-2.5 border border-stone-200 text-stone-600 text-sm font-semibold rounded-xl hover:bg-stone-50 transition-colors">
                    Close
                </button>

                <div class="flex-1 flex justify-end gap-2">
                    @if($a->rider_application_status !== 'active')
                        <button wire:click="openRejectForm({{ $a->id }})"
                                class="flex items-center gap-1.5 px-4 py-2.5 border border-red-200 bg-white text-red-600 text-sm font-semibold rounded-xl hover:bg-red-50 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            Reject
                        </button>
                        <button wire:click="approveApplication({{ $a->id }})"
                                wire:loading.attr="disabled" wire:target="approveApplication({{ $a->id }})"
                                class="flex items-center gap-2 px-5 py-2.5 bg-emerald-600 text-white text-sm font-bold rounded-xl hover:bg-emerald-700 transition-colors disabled:opacity-60">
                            <span wire:loading.remove wire:target="approveApplication({{ $a->id }})">Approve Rider</span>
                            <span wire:loading wire:target="approveApplication({{ $a->id }})">Approving…</span>
                        </button>
                    @else
                        <button wire:click="toggleRider({{ $a->id }})" wire:confirm="Remove rider access for {{ $a->name }}?"
                                class="flex items-center gap-2 px-5 py-2.5 border border-red-200 bg-white text-red-600 text-sm font-bold rounded-xl hover:bg-red-50 transition-colors">
                            Revoke Rider Access
                        </button>
                    @endif
                </div>
            </div>

        </div>{{-- /modal card --}}
    </div>{{-- /backdrop --}}
    @endif
</div>
