<div class="space-y-5">
    {{-- Tabs + search --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-1 bg-white border border-stone-200 rounded-xl p-1 shadow-sm overflow-x-auto max-w-full">
            @foreach([
                'sanctioned' => 'Sanctioned accounts' . ($counts['sanctioned'] ? " ({$counts['sanctioned']})" : ''),
                'duplicates' => 'Possible duplicates' . ($counts['duplicates'] ? " ({$counts['duplicates']})" : ''),
                'history' => 'History',
            ] as $value => $label)
                <button type="button" wire:click="$set('tab', '{{ $value }}')"
                        class="min-h-[44px] px-4 rounded-xl text-sm font-medium whitespace-nowrap transition-colors {{ $tab === $value ? 'bg-stone-900 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800 hover:bg-stone-100' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="flex-1"></div>
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search name, email or phone…" aria-label="Search accounts"
               class="w-full sm:w-64 min-h-[44px] border border-stone-200 bg-white rounded-xl px-4 text-sm placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
    </div>

    <x-ui.card padding="sm" class="text-xs text-stone-500 leading-relaxed">
        Suspend, ban or remove buyers and sellers who break the
        <a href="{{ route('terms') }}" target="_blank" class="font-semibold text-brand-700 underline">Terms and Conditions</a>
        (e.g. product quality, seller misconduct). Use <strong>Moderate</strong> on the Buyers or Sellers page, or the buttons below.
        Sellers whose negative reviews reach the strike limit have selling restricted automatically (see Reviews).
    </x-ui.card>

    <x-ui.card padding="none" class="overflow-hidden">
        <div wire:loading.class="opacity-50" wire:target="tab,search,gotoPage,nextPage,previousPage" class="divide-y divide-stone-100 transition-opacity">
            @if($tab === 'sanctioned')
                @forelse($rows as $u)
                    @php
                        $state = $u->trashed() ? ['Removed', 'danger', 'restore']
                            : ($u->isBanned() ? ['Banned', 'danger', 'reinstate']
                            : ($u->isSuspended() ? ['Suspended', 'warning', 'reinstate']
                            : ($u->account_status === 'suspended' ? ['Suspension ended', 'neutral', 'reinstate']
                            : ['Selling restricted', 'warning', 'lift_selling_restriction'])));
                        $undo = ['restore' => 'Restore', 'reinstate' => 'Reinstate', 'lift_selling_restriction' => 'Lift restriction'][$state[2]];
                    @endphp
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-stone-800">{{ $u->name }}</p>
                                <x-ui.badge :tone="$state[1]" size="xs">{{ $state[0] }}</x-ui.badge>
                                <span class="text-[11px] text-stone-400 uppercase tracking-wide">{{ $u->roleLabel() }}</span>
                            </div>
                            <p class="text-xs text-stone-500 mt-0.5 truncate">
                                {{ $u->seller?->business_name ? $u->seller->business_name . ' · ' : '' }}{{ $u->email ?? $u->phone }}
                                @if($u->isSuspended() && $u->suspended_until) · until {{ $u->suspended_until->format('M j, Y g:i A') }} @endif
                            </p>
                            @php $why = $u->account_status_reason ?? $u->seller?->selling_restriction_reason; @endphp
                            @if($why)
                                <p class="text-xs text-stone-600 mt-1 leading-snug">“{{ \Illuminate\Support\Str::limit($why, 160) }}”</p>
                            @endif
                        </div>
                        <div class="flex gap-2 shrink-0">
                            <x-ui.button size="sm" variant="success" wire:click="$dispatch('moderate-account', { userId: {{ $u->id }}, action: '{{ $state[2] }}' })">{{ $undo }}</x-ui.button>
                            @unless($u->trashed())
                                <x-ui.button size="sm" variant="neutral" wire:click="$dispatch('moderate-account', { userId: {{ $u->id }} })">More…</x-ui.button>
                            @endunless
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state compact icon="✅" class="border-0 rounded-none" title="No sanctioned accounts" body="Every buyer and seller account is in good standing." />
                @endforelse

            @elseif($tab === 'duplicates')
                @forelse($rows as $flag)
                    <div class="p-4 space-y-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge tone="warning" size="xs">{{ $flag->label() }}</x-ui.badge>
                            @if($flag->score !== null)<span class="text-xs text-stone-500">{{ number_format($flag->score, 0) }}% similar</span>@endif
                            @if($flag->detail)<span class="text-xs text-stone-500">· {{ $flag->detail }}</span>@endif
                            <span class="text-xs text-stone-400 ml-auto">{{ $flag->created_at->diffForHumans() }}</span>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-2">
                            @foreach([['New account', $flag->user], ['Matches existing account', $flag->matchedUser]] as [$caption, $acc])
                                <div class="bg-stone-50 rounded-xl p-3 min-w-0">
                                    <p class="text-[11px] text-stone-400 uppercase tracking-wide">{{ $caption }}</p>
                                    @if($acc)
                                        <p class="text-sm font-semibold text-stone-800 truncate"><a href="{{ $acc->adminReviewUrl() }}" class="text-brand-700 hover:underline">{{ $acc->name }}</a> <span class="text-[11px] font-normal text-stone-400">#{{ $acc->id }} · {{ $acc->roleLabel() }}{{ $acc->trashed() ? ' · removed' : '' }}</span></p>
                                        <p class="text-xs text-stone-500 truncate">{{ $acc->email ?? '—' }} · {{ $acc->phone ?? '—' }}</p>
                                        <p class="text-xs text-stone-500 truncate">{{ $acc->seller?->business_name ? $acc->seller->business_name . ' · ' : '' }}{{ $acc->municipality ?? $acc->seller?->municipality ?? '' }} · joined {{ $acc->created_at->format('M j, Y') }}</p>
                                    @else
                                        <p class="text-sm text-stone-400">Account no longer exists</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button size="sm" variant="neutral" wire:click="resolveFlag({{ $flag->id }})">Not a duplicate</x-ui.button>
                            @if($flag->user && ! $flag->user->trashed())
                                <x-ui.button size="sm" variant="danger-soft" wire:click="$dispatch('moderate-account', { userId: {{ $flag->user_id }}, action: 'remove' })">Moderate new account…</x-ui.button>
                            @endif
                            <x-ui.button size="sm" variant="ghost" :href="route($flag->user?->isSeller() ? 'admin.sellers' : 'admin.buyers', ['search' => $flag->user?->name])">Open review</x-ui.button>
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state compact icon="🔍" class="border-0 rounded-none" title="No possible duplicates" body="New registrations are checked automatically for a reused ID number, ID photo, selfie, face, phone or email inbox." />
                @endforelse

            @else
                @forelse($rows as $s)
                    <div class="p-4 flex items-start gap-3">
                        <x-ui.badge :tone="$s->tone()" size="xs" class="mt-0.5">{{ $s->label() }}</x-ui.badge>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-stone-800">
                                <span class="font-semibold">{{ $s->user?->name ?? 'Deleted account' }}</span>
                                <span class="text-xs text-stone-400">· {{ $s->user?->roleLabel() }}</span>
                                @if($s->violation)<span class="text-xs text-stone-500">· {{ \App\Services\AccountModeration::violationLabel($s->violation) }}</span>@endif
                                @if($s->until)<span class="text-xs text-stone-500">· until {{ $s->until->format('M j, Y') }}</span>@endif
                            </p>
                            @if($s->reason)<p class="text-xs text-stone-600 mt-0.5 leading-snug">“{{ $s->reason }}”</p>@endif
                            <p class="text-[11px] text-stone-400 mt-1">{{ $s->created_at->format('M j, Y g:i A') }} · {{ $s->admin?->name ?? 'Automatic' }}</p>
                        </div>
                    </div>
                @empty
                    <x-ui.empty-state compact icon="📋" class="border-0 rounded-none" title="No account actions yet" />
                @endforelse
            @endif
        </div>

        @if($rows->hasPages())
            <div class="px-5 py-3.5 border-t border-stone-100 bg-stone-50/50">{{ $rows->links() }}</div>
        @endif
    </x-ui.card>

    <livewire:admin-moderate-account />
</div>
