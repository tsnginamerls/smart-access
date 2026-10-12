<div class="bg-white rounded-2xl border border-stone-200 shadow-sm overflow-hidden">
    <div class="flex items-center gap-3 px-6 py-4 bg-stone-50 border-b border-stone-100">
        <div class="w-8 h-8 bg-brand-100 rounded-lg flex items-center justify-center shrink-0">
            <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 100-8 4 4 0 000 8zm6 3c0 1.657-2.686 3-6 3s-6-1.343-6-3"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-stone-800">{{ __('seller.followers_heading', ['count' => $count]) }}</h3>
            <p class="text-xs text-stone-400">{{ __('seller.followers_sub') }}</p>
        </div>
    </div>

    @if($followers->isEmpty())
        <div class="p-4">
            <x-ui.empty-state compact icon="👥" class="border-0" :title="__('seller.followers_empty')" :body="false" />
        </div>
    @else
        <div class="divide-y divide-stone-100 max-h-96 overflow-y-auto">
            @foreach($followers as $follower)
                <div class="flex items-center gap-3 px-6 py-3">
                    @if($follower->avatar)
                        <img loading="lazy" decoding="async" src="{{ storage_url($follower->avatar) }}" alt="{{ $follower->name }}"
                             class="w-9 h-9 rounded-full object-cover shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full bg-brand-100 flex items-center justify-center text-brand-600 font-bold text-xs shrink-0">
                            {{ strtoupper(substr($follower->name, 0, 1)) }}
                        </div>
                    @endif
                    <p class="font-medium text-stone-700 text-sm truncate">{{ $follower->name }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
