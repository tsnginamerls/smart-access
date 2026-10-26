<div>
@if($user)
    @php
        $actionLabels = [
            'warning' => ['Send warning', 'Notifies the person; nothing else changes.'],
            'suspend' => ['Suspend', 'Signs them out and blocks sign-in for a while (or until reinstated). A seller\'s products are hidden.'],
            'ban' => ['Ban permanently', 'Blocks sign-in for good. A seller\'s products are hidden.'],
            'remove' => ['Remove account', 'Deletes the account (orders and reviews are kept). It can be restored later.'],
            'reinstate' => ['Reinstate', 'Lifts the suspension or ban; they can sign in again.'],
            'restore' => ['Restore account', 'Brings the removed account back, active.'],
            'restrict_selling' => ['Restrict selling', 'Hides all their products; they can still sign in and finish open orders.'],
            'lift_selling_restriction' => ['Lift selling restriction', 'Makes their products visible again.'],
        ];
        $restoring = in_array($action, ['reinstate', 'restore', 'lift_selling_restriction'], true);
        $status = $user->trashed() ? ['Removed', 'danger'] : ($user->isBanned() ? ['Banned', 'danger'] : ($user->isSuspended() ? ['Suspended', 'warning'] : ['Active', 'success']));
    @endphp

    <div x-data @keydown.escape.window="$wire.close()"
         class="fixed inset-0 z-[60] flex items-center justify-center p-4 sm:p-6"
         style="background:rgba(12,10,9,0.65);backdrop-filter:blur(6px);"
         role="dialog" aria-modal="true" aria-labelledby="moderate-title">
        <div class="relative bg-white rounded-2xl w-full max-w-lg max-h-[92vh] flex flex-col shadow-2xl overflow-hidden" @click.outside="$wire.close()">

            <div class="shrink-0 flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-stone-100">
                <div class="min-w-0">
                    <h2 id="moderate-title" class="text-base font-bold text-stone-900 leading-tight">Moderate account</h2>
                    <p class="text-xs text-stone-500 mt-0.5 truncate">
                        {{ $user->name }} · {{ ucfirst($user->roleLabel()) }}{{ $user->seller?->business_name ? ' · ' . $user->seller->business_name : '' }}
                    </p>
                </div>
                <button type="button" wire:click="close" aria-label="Close"
                        class="w-10 h-10 bg-stone-100 hover:bg-stone-200 rounded-xl flex items-center justify-center text-stone-500 hover:text-stone-800 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form wire:submit="submit" class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                {{-- Current state --}}
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <x-ui.badge :tone="$status[1]">{{ $status[0] }}</x-ui.badge>
                    @if($user->seller?->isSellingRestricted())
                        <x-ui.badge tone="warning">Selling restricted</x-ui.badge>
                    @endif
                    @if($user->isSuspended() && $user->suspended_until)
                        <span class="text-stone-500">until {{ $user->suspended_until->format('M j, Y g:i A') }}</span>
                    @endif
                    @if($summary['open_buyer_orders'] || $summary['open_seller_orders'])
                        <span class="text-warning-700 bg-warning-50 border border-warning-200 rounded-full px-2.5 py-0.5 font-semibold">
                            {{ $summary['open_buyer_orders'] + $summary['open_seller_orders'] }} open order(s) — they stay open; follow up with the other party.
                        </span>
                    @endif
                </div>

                {{-- Action --}}
                <fieldset>
                    <legend class="text-xs font-bold text-stone-500 uppercase tracking-widest mb-2">Action</legend>
                    <div class="grid gap-2">
                        @foreach($actions as $value)
                            <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors {{ $action === $value ? 'border-brand-400 bg-brand-50' : 'border-stone-200 hover:bg-stone-50' }}">
                                <input type="radio" wire:model.live="action" value="{{ $value }}" class="mt-1 accent-brand-600">
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-stone-800">{{ $actionLabels[$value][0] }}</span>
                                    <span class="block text-xs text-stone-500 leading-snug">{{ $actionLabels[$value][1] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('action') <p class="text-xs text-danger-600 mt-1.5">{{ $message }}</p> @enderror
                </fieldset>

                @if($action === 'suspend')
                    <div>
                        <p class="text-xs font-bold text-stone-500 uppercase tracking-widest mb-2">Suspend for</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach(\App\Livewire\AdminModerateAccount::DURATIONS as $d)
                                <button type="button" wire:click="$set('duration', '{{ $d }}')"
                                        class="min-h-[44px] px-3.5 rounded-xl text-sm font-semibold border transition-colors {{ $duration === $d ? 'bg-stone-900 text-white border-stone-900' : 'bg-white text-stone-600 border-stone-200 hover:bg-stone-50' }}">
                                    {{ match ($d) { 'custom' => 'Until a date…', 'indefinite' => 'Until reinstated', default => $d . ' days' } }}
                                </button>
                            @endforeach
                        </div>
                        @if($duration === 'custom')
                            <x-ui.input type="date" wire:model="customUntil" label="Suspended until (end of that day)" class="mt-3" :min="now()->addDay()->toDateString()" />
                        @endif
                    </div>
                @endif

                @unless($restoring)
                    <x-ui.input as="select" wire:model="violation" label="Terms and Conditions violation">
                        @foreach(\App\Services\AccountModeration::VIOLATIONS as $v)
                            <option value="{{ $v }}">{{ \App\Services\AccountModeration::violationLabel($v) }}</option>
                        @endforeach
                    </x-ui.input>
                @endunless

                <x-ui.input as="textarea" rows="3" wire:model="reason"
                            :label="$restoring ? 'Note to the account owner' : 'Reason (the account owner will read this)'"
                            :placeholder="$restoring ? 'e.g. Reviewed your appeal — thank you for fixing the listings.' : 'e.g. Three buyers reported spoiled kakanin delivered on Oct 20–24.'" />

                @if($summary['history']->isNotEmpty())
                    <div>
                        <p class="text-xs font-bold text-stone-500 uppercase tracking-widest mb-2">Recent history</p>
                        <ul class="space-y-1.5">
                            @foreach($summary['history'] as $h)
                                <li class="flex items-start gap-2 text-xs">
                                    <x-ui.badge :tone="$h->tone()">{{ $h->label() }}</x-ui.badge>
                                    <span class="text-stone-500 leading-snug">{{ $h->created_at->format('M j, Y') }} · {{ $h->admin?->name ?? 'Automatic' }} — {{ \Illuminate\Support\Str::limit($h->reason, 80) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex gap-2 pt-1">
                    <x-ui.button variant="neutral" wire:click="close" class="flex-1">Cancel</x-ui.button>
                    <x-ui.button type="submit" target="submit" :variant="$restoring ? 'success' : (in_array($action, ['ban', 'remove'], true) ? 'danger' : 'primary')" class="flex-1">
                        {{ $actionLabels[$action][0] ?? 'Apply' }}
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
@endif
</div>
