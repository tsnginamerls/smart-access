<div class="space-y-6">

    {{-- LGU Verification Banner --}}
    @if(! $seller->lgu_verified)
        <div class="bg-amber-50 border border-amber-300 rounded-2xl p-4 flex items-start gap-3">
            <span class="text-xl shrink-0 mt-0.5">⏳</span>
            <div>
                <p class="font-semibold text-amber-800 text-sm">Awaiting LGU Verification</p>
                <p class="text-amber-700 text-xs mt-0.5">Your account is pending verification. Products will be visible to buyers once approved by the LGU.</p>
            </div>
        </div>
    @else
        <div class="bg-green-50 border border-green-200 rounded-2xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-green-600 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <p class="text-green-800 text-sm font-medium">LGU Verified — your products are live and visible to buyers</p>
        </div>
    @endif

    {{-- Capacity Toggle --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-semibold text-stone-800">Production Capacity</h2>
                <p class="text-sm text-stone-500 mt-0.5">Let buyers know if you can take new orders.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach(['available' => ['🟢', 'Available', 'border-green-500 bg-green-50 text-green-800'], 'limited' => ['🟡', 'Limited', 'border-amber-500 bg-amber-50 text-amber-800'], 'unavailable' => ['🔴', 'Unavailable', 'border-red-400 bg-red-50 text-red-700']] as $value => [$icon, $label, $activeClass])
                    <button wire:click="$set('capacityStatus', '{{ $value }}')"
                            class="px-3.5 py-1.5 rounded-full text-sm font-medium border-2 transition-all active:scale-95
                                   {{ $capacityStatus === $value ? $activeClass : 'border-stone-200 text-stone-500 hover:border-stone-300 bg-white' }}">
                        {{ $icon }} {{ $label }}
                    </button>
                @endforeach
                <button wire:click="updateCapacity" wire:loading.attr="disabled" wire:loading.class="opacity-60"
                        class="px-4 py-1.5 bg-orange-600 text-white text-sm font-semibold rounded-full hover:bg-orange-700 active:scale-95 transition-all flex items-center gap-1.5">
                    <span wire:loading.remove wire:target="updateCapacity">Save</span>
                    <span wire:loading wire:target="updateCapacity" class="flex items-center gap-1.5">
                        <svg class="animate-spin w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        Saving…
                    </span>
                </button>
            </div>
        </div>
    </div>

    {{-- Earnings --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        @foreach([
            ['Today', number_format($earnings->today, 2), 'text-orange-600', 'bg-orange-50 border-orange-100'],
            ['This Week', number_format($earnings->this_week, 2), 'text-blue-600', 'bg-blue-50 border-blue-100'],
            ['This Month', number_format($earnings->this_month, 2), 'text-purple-600', 'bg-purple-50 border-purple-100'],
            ['All Time', number_format($earnings->total, 2), 'text-green-600', 'bg-green-50 border-green-100'],
        ] as [$label, $value, $valueClass, $bgClass])
            <div class="rounded-2xl border p-3 sm:p-4 hover:-translate-y-0.5 hover:shadow-md transition-all {{ $bgClass }}">
                <p class="text-[10px] sm:text-xs font-semibold text-stone-500 uppercase tracking-wide mb-1.5">{{ $label }}</p>
                <p class="text-xl sm:text-2xl lg:text-3xl font-bold {{ $valueClass }} tabular-nums break-all">₱{{ $value }}</p>
            </div>
        @endforeach
    </div>

    {{-- Pending Orders --}}
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <h2 class="font-semibold text-stone-800">Pending Orders</h2>
                @if($pendingItems->isNotEmpty())
                    <span class="bg-orange-100 text-orange-700 text-xs font-bold px-2 py-0.5 rounded-full">
                        {{ $pendingItems->count() }}
                    </span>
                @endif
            </div>
            <a href="{{ route('seller.orders') }}" class="text-sm text-orange-600 hover:underline font-medium">View all →</a>
        </div>

        <div wire:loading.block wire:target="confirmOrder,markReady">
            <div class="flex items-center justify-center py-8 gap-2 text-stone-400">
                <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span class="text-sm">Updating order…</span>
            </div>
        </div>

        <div wire:loading.remove wire:target="confirmOrder,markReady">
            @if($pendingItems->isEmpty())
                <div class="py-14 text-center">
                    <div class="w-12 h-12 rounded-full bg-green-50 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <p class="text-stone-500 font-medium text-sm">All caught up!</p>
                    <p class="text-stone-400 text-xs mt-1">No pending orders at the moment.</p>
                </div>
            @else
                <div class="divide-y divide-stone-100">
                    @foreach($pendingItems as $item)
                        <div class="px-4 sm:px-5 py-3 sm:py-4 flex flex-wrap items-center gap-3 hover:bg-stone-50 transition-colors">
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-stone-800 text-sm truncate">{{ $item->product->name_en }}</p>
                                <p class="text-xs text-stone-500 mt-0.5">
                                    <span class="font-mono">{{ $item->order->order_number }}</span>
                                    · {{ $item->qty }} pcs
                                    · <span class="font-semibold text-stone-700">₱{{ number_format($item->subtotal, 2) }}</span>
                                </p>
                                <p class="text-xs text-stone-400 mt-0.5 flex items-center gap-1">
                                    <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    {{ $item->order->buyer->name }}
                                    · {{ $item->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <button wire:click="confirmOrder({{ $item->id }})"
                                        class="text-xs px-3 py-2 min-h-[36px] bg-blue-600 text-white rounded-lg hover:bg-blue-700 active:scale-95 transition-all font-medium">
                                    Confirm
                                </button>
                                <button wire:click="markReady({{ $item->id }})"
                                        class="text-xs px-3 py-2 min-h-[36px] bg-green-600 text-white rounded-lg hover:bg-green-700 active:scale-95 transition-all font-medium">
                                    Ready
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>
