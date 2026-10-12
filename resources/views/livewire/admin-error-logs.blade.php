<div>
    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <div class="relative flex-1 min-w-0 max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search"
                   type="text" placeholder="Search messages…"
                   class="w-full border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
        </div>

        <select wire:model.live="level"
                class="border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
            <option value="">All levels</option>
            @foreach($levelCounts as $lvl => $count)
                <option value="{{ $lvl }}">{{ $lvl }} ({{ $count }})</option>
            @endforeach
        </select>

        @if($search || $level)
            <button wire:click="$set('search','');$set('level','')"
                    class="text-xs text-stone-400 hover:text-brand-600 transition-colors px-2 py-1 rounded-xl hover:bg-brand-50">
                Clear filters
            </button>
        @endif

        <div class="flex-1"></div>

        <span class="text-xs text-stone-400">{{ $logSizeKb }} KB on disk</span>

        @if($logExists && $entries->total() > 0)
            <button wire:click="clearLog"
                    wire:confirm="Permanently delete all contents of the log file? This cannot be undone."
                    class="text-xs font-medium text-danger-500 hover:text-danger-600 border border-danger-200 hover:bg-danger-50 rounded-xl px-3 py-2 transition-colors">
                Clear log
            </button>
        @endif
    </div>

    {{-- Entries --}}
    <div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
        @if(! $logExists || $entries->total() === 0)
            <div class="py-16 text-center">
                <div class="w-12 h-12 bg-stone-100 rounded-2xl flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-stone-700">
                    {{ $logExists ? 'No matching log entries' : 'No log file yet' }}
                </p>
                <p class="text-xs text-stone-400 mt-1">
                    {{ $logExists ? 'Try a different search or level.' : "Nothing has been logged since the file was last cleared." }}
                </p>
            </div>
        @else
            <div class="divide-y divide-stone-100" x-data="{ open: null }">
                @foreach($entries as $i => $entry)
                    @php
                        $levelStyle = match($entry['level']) {
                            'EMERGENCY', 'ALERT', 'CRITICAL', 'ERROR' => 'bg-danger-100 text-danger-700',
                            'WARNING' => 'bg-warning-100 text-warning-700',
                            'NOTICE', 'INFO' => 'bg-info-100 text-info-700',
                            default => 'bg-stone-100 text-stone-600',
                        };
                    @endphp
                    <div class="px-4 py-3">
                        <button @click="open = open === {{ $i }} ? null : {{ $i }}"
                                class="w-full flex items-start gap-3 text-left">
                            <span class="shrink-0 mt-0.5 inline-block px-2 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide {{ $levelStyle }}">
                                {{ $entry['level'] }}
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-stone-800 leading-relaxed break-words">{{ Str::limit($entry['message'], 200) }}</p>
                                <p class="text-[11px] text-stone-400 mt-1">{{ $entry['date'] }}</p>
                            </div>
                            @if($entry['trace'])
                                <svg class="w-4 h-4 text-stone-300 shrink-0 transition-transform" :class="open === {{ $i }} ? 'rotate-180' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            @endif
                        </button>
                        @if($entry['trace'])
                            <pre x-show="open === {{ $i }}" x-cloak
                                 class="mt-2 text-[11px] text-stone-500 bg-stone-50 rounded-lg p-3 overflow-x-auto leading-relaxed">{{ $entry['trace'] }}</pre>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="px-4 py-3.5 border-t border-stone-100 bg-stone-50/50">
                {{ $entries->links() }}
            </div>
        @endif
    </div>
</div>
