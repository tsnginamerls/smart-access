<div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
    <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
        <div class="w-8 h-8 bg-brand-100 rounded-lg flex items-center justify-center shrink-0">
            <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8zm6 3c0 1.657-2.686 3-6 3s-6-1.343-6-3"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-stone-800">{{ __('buyer.settings_following_heading') }}</h3>
            <p class="text-xs text-stone-400">{{ __('buyer.settings_following_sub') }}</p>
        </div>
    </div>

    @if($sellers->isEmpty())
        <div class="p-4">
            <x-ui.empty-state compact icon="🏪" class="border-0" :title="__('buyer.settings_following_empty')" :body="false" />
        </div>
    @else
        <div class="divide-y divide-stone-100">
            @foreach($sellers as $seller)
                <div class="flex items-center gap-3 px-6 py-3.5" wire:key="followed-{{ $seller->id }}">
                    @if($seller->user->avatar)
                        <img loading="lazy" decoding="async" src="{{ storage_url($seller->user->avatar) }}" alt="{{ $seller->business_name ?? $seller->user->name }}"
                             class="w-10 h-10 rounded-full object-cover shrink-0">
                    @else
                        <div class="w-10 h-10 rounded-full bg-stone-800 flex items-center justify-center text-white font-bold text-sm shrink-0">
                            {{ strtoupper(substr($seller->business_name ?? $seller->user->name, 0, 1)) }}
                        </div>
                    @endif
                    <a href="{{ route('sellers.profile', $seller) }}" class="flex-1 min-w-0 group">
                        <p class="font-semibold text-stone-800 text-sm truncate group-hover:text-brand-700 transition-colors">
                            {{ $seller->business_name ?? $seller->user->name }}
                        </p>
                        @if($seller->lgu_verified)
                            <span class="text-[11px] font-semibold text-success-700">{{ __('trust.lgu_verified') }}</span>
                        @endif
                    </a>
                    <button wire:click="unfollow({{ $seller->id }})"
                            wire:confirm="{{ __('buyer.settings_unfollow_confirm', ['seller' => $seller->business_name ?? $seller->user->name]) }}"
                            class="shrink-0 min-h-[44px] text-xs font-semibold text-stone-500 hover:text-danger-600 px-3.5 py-1.5 rounded-full border border-stone-200 hover:border-danger-200 hover:bg-danger-50 transition-colors">
                        {{ __('buyer.settings_unfollow_button') }}
                    </button>
                </div>
            @endforeach
        </div>
    @endif
</div>
