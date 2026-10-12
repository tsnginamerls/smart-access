<div class="flex items-center gap-3 mt-3">
    <div class="flex items-center gap-1.5 text-sm text-stone-600">
        <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8zm6 3c0 1.657-2.686 3-6 3s-6-1.343-6-3"/></svg>
        <strong>{{ $followersCount }}</strong>
        <span class="text-stone-400">{{ __('seller.followers_suffix') }}</span>
    </div>

    @auth
        @if(auth()->user()->isBuyer())
            <button wire:click="toggle"
                    wire:loading.attr="disabled"
                    @class([
                        'inline-flex items-center gap-1.5 min-h-[44px] px-4 py-1.5 rounded-full text-sm font-semibold border transition-all active:scale-95 disabled:opacity-60',
                        'bg-stone-100 text-stone-600 border-stone-200 hover:bg-danger-50 hover:text-danger-600 hover:border-danger-200' => $following,
                        'bg-brand-600 text-white border-brand-600 hover:bg-brand-700' => ! $following,
                    ])>
                @if($following)
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                    {{ __('seller.unfollow_button') }}
                @else
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    {{ __('seller.follow_button') }}
                @endif
            </button>
        @endif
    @endauth
</div>
