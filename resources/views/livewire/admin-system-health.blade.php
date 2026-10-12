<div>
    @php
        $badge = [
            'ok'      => ['bg-success-50 border-success-200', 'text-success-700', 'bg-success-500'],
            'warning' => ['bg-warning-50 border-warning-200', 'text-warning-700', 'bg-warning-500'],
            'error'   => ['bg-danger-50 border-danger-200', 'text-danger-700', 'bg-danger-500'],
        ];
        [$overallBg, $overallText, $overallDot] = $badge[$overall];
    @endphp

    {{-- Overall banner --}}
    <div class="flex items-center gap-3 rounded-2xl border {{ $overallBg }} px-5 py-4 mb-6">
        <span class="w-2.5 h-2.5 rounded-full {{ $overallDot }} shrink-0"></span>
        <div class="flex-1">
            <p class="text-sm font-bold {{ $overallText }}">
                @if($overall === 'ok') All systems operational
                @elseif($overall === 'warning') Running, with a few things worth checking
                @else Action needed — something is actually broken
                @endif
            </p>
            <p class="text-xs text-stone-500 mt-0.5">Checked just now · {{ now()->format('M d, Y g:i:s A') }}</p>
        </div>
        <button wire:click="refresh" wire:loading.attr="disabled"
                class="shrink-0 flex items-center gap-1.5 text-xs font-semibold text-stone-600 hover:text-brand-600 bg-white border border-stone-200 rounded-xl px-3 py-2 hover:border-brand-300 transition-colors disabled:opacity-50">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Refresh
        </button>
    </div>

    {{-- Checks grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach($checks as $check)
            @php [$bg, $text, $dot] = $badge[$check['status']]; @endphp
            <div class="bg-white rounded-2xl border border-stone-200 shadow-sm p-5">
                <div class="flex items-center justify-between mb-2">
                    <p class="text-sm font-semibold text-stone-800">{{ $check['label'] }}</p>
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide px-2 py-1 rounded-full {{ $bg }} {{ $text }} border">
                        <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>
                        {{ $check['status'] }}
                    </span>
                </div>
                <p class="text-xs text-stone-500 leading-relaxed">{{ $check['detail'] }}</p>
            </div>
        @endforeach
    </div>
</div>
