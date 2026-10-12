<div>
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        {{-- Search --}}
        <div class="relative flex-1 min-w-0 max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search"
                   type="text" placeholder="Search descriptions, users, IPs…"
                   class="w-full border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
        </div>

        {{-- Action filter --}}
        <select wire:model.live="action"
                class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
            <option value="">All actions</option>
            @foreach($actions as $act)
                <option value="{{ $act }}">{{ $act }}</option>
            @endforeach
        </select>

        {{-- Date range --}}
        <input wire:model.live="dateFrom" type="date"
               class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
        <span class="text-xs text-stone-400">to</span>
        <input wire:model.live="dateTo" type="date"
               class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">

        {{-- Clear --}}
        @if($search || $action || $dateFrom || $dateTo)
            <button wire:click="$set('search','');$set('action','');$set('dateFrom','');$set('dateTo','')"
                    class="text-xs text-stone-400 hover:text-brand-600 transition-colors px-2 py-1 rounded-xl hover:bg-brand-50">
                Clear filters
            </button>
        @endif
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-x-auto">
        @if($logs->isEmpty())
            <div class="py-16 text-center">
                <div class="w-12 h-12 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-stone-700">No audit log entries</p>
                <p class="text-xs text-stone-400 mt-1">Activity will appear here as actions are performed</p>
            </div>
        @else
            <table class="w-full text-sm min-w-[640px]" style="border-collapse:collapse">
                <thead>
                    <tr style="border-bottom:1px solid #e7e5e4;background:#fafaf9;">
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">When</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">User</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Action</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">Description</th>
                        <th class="px-4 py-3 text-left text-[11px] font-semibold text-stone-500 uppercase tracking-wider">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr style="border-bottom:1px solid #f5f5f4;" onmouseover="this.style.background='#fafaf9'" onmouseout="this.style.background=''">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <p class="text-xs text-stone-700 font-medium">{{ $log->created_at->format('M d, Y') }}</p>
                                <p class="text-[11px] text-stone-400">{{ $log->created_at->format('g:i A') }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if($log->user)
                                    <p class="text-xs font-semibold text-stone-800">{{ $log->user->name }}</p>
                                    <p class="text-[11px] text-stone-400 capitalize">{{ $log->user->role }}</p>
                                @else
                                    <span class="text-xs text-stone-400 italic">System</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $actionColor = match(true) {
                                        str_contains($log->action, 'approved') => 'bg-success-100 text-success-700',
                                        str_contains($log->action, 'rejected') || str_contains($log->action, 'revoked') || str_contains($log->action, 'deleted') => 'bg-danger-100 text-danger-700',
                                        str_contains($log->action, 'completed') => 'bg-violet-100 text-violet-700',
                                        str_contains($log->action, 'ready') => 'bg-success-100 text-success-700',
                                        str_contains($log->action, 'login') => 'bg-info-100 text-info-700',
                                        str_contains($log->action, 'logout') => 'bg-stone-100 text-stone-600',
                                        default => 'bg-brand-100 text-brand-700',
                                    };
                                @endphp
                                <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $actionColor }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <p class="text-xs text-stone-700 leading-relaxed" style="max-width:320px">{{ $log->description }}</p>
                                @if($log->metadata)
                                    <details class="mt-1">
                                        <summary class="text-[11px] text-stone-400 cursor-pointer hover:text-stone-600">metadata</summary>
                                        <pre class="text-[11px] text-stone-500 mt-1 bg-stone-50 rounded p-2 overflow-x-auto">{{ json_encode($log->metadata, JSON_PRETTY_PRINT) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-xs font-mono text-stone-400">{{ $log->ip_address ?? '—' }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="px-4 py-3.5 border-t border-stone-100 bg-stone-50/50">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
