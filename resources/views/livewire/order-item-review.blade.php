<div class="flex flex-wrap items-center justify-between gap-2">
    {{-- Quick review: tap a star to rate right away --}}
    <div class="flex items-center gap-2">
        <span class="text-xs text-stone-500">{{ $reviewed ? __('reviews.your_rating') : __('reviews.quick') }}</span>
        <div class="flex" role="radiogroup" aria-label="{{ __('reviews.quick') }}">
            @for($i = 1; $i <= 5; $i++)
                <button type="button" wire:click="quickRate({{ $i }})" wire:loading.attr="disabled"
                        role="radio" aria-checked="{{ $rating === $i ? 'true' : 'false' }}"
                        aria-label="{{ trans_choice('reviews.stars', $i, ['count' => $i]) }}"
                        class="w-8 h-8 flex items-center justify-center active:scale-90 transition-transform">
                    <svg class="w-5 h-5 {{ $i <= $rating ? 'text-amber-400' : 'text-stone-300 hover:text-amber-200' }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                </button>
            @endfor
        </div>
    </div>

    <button type="button" wire:click="openModal"
            class="text-xs font-semibold px-4 py-2 rounded-full transition-colors {{ $reviewed ? 'border border-stone-200 text-stone-600 hover:bg-stone-50' : 'bg-orange-600 text-white hover:bg-orange-700' }}">
        {{ $reviewed ? __('reviews.edit') : __('reviews.write') }}
    </button>

    {{-- Write review: stars + text --}}
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center" wire:keydown.escape="$set('showModal', false)">
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showModal', false)"></div>
            <div class="relative bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl p-5 shadow-2xl">
                <p class="font-bold text-stone-800">{{ __('reviews.modal_title') }}</p>

                <div class="flex items-center gap-1 mt-4" role="radiogroup" aria-label="{{ __('reviews.your_rating') }}">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" wire:click="$set('rating', {{ $i }})"
                                role="radio" aria-checked="{{ $rating === $i ? 'true' : 'false' }}"
                                aria-label="{{ trans_choice('reviews.stars', $i, ['count' => $i]) }}"
                                class="w-10 h-10 flex items-center justify-center active:scale-90 transition-transform">
                            <svg class="w-8 h-8 {{ $i <= $rating ? 'text-amber-400' : 'text-stone-200' }}" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </button>
                    @endfor
                    @if($rating > 0)
                        <span class="text-sm text-stone-500 ml-1">{{ __('reviews.rating_label_' . $rating) }}</span>
                    @endif
                </div>
                @error('rating') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <textarea wire:model="body" rows="4" maxlength="1000"
                          placeholder="{{ __('reviews.body_placeholder') }}"
                          class="w-full mt-3 border border-stone-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent resize-none"></textarea>
                @error('body') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror

                <div class="flex gap-3 mt-4">
                    <button type="button" wire:click="$set('showModal', false)"
                            class="flex-1 py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                        {{ __('reviews.cancel') }}
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled"
                            class="flex-1 py-2.5 bg-orange-600 text-white rounded-xl text-sm font-semibold hover:bg-orange-700 disabled:opacity-60">
                        {{ __('reviews.submit') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
