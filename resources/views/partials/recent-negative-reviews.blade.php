{{-- The latest negative reviews in the chosen period (ReviewAnalytics
     report → recent_negative), on the seller's Reviews page and Admin → Reviews.
     $reviews, $loc (null = the viewer's language; admin pages pass 'en'),
     $showSeller (admin). --}}
@php $showSeller ??= false; @endphp
<x-ui.card :title="__('reputation.recent_negative', [], $loc)" padding="none" class="overflow-hidden">
    <ul class="divide-y divide-stone-100">
        @forelse($reviews as $review)
            <li class="px-4 sm:px-5 py-3 bg-danger-50/40">
                <div class="flex flex-wrap items-center gap-2">
                    <x-reviews.stars :rating="$review->rating" />
                    <span class="text-sm font-semibold text-stone-800 truncate">{{ $review->product?->localized_name ?? '—' }}</span>
                    @if($showSeller && $review->product?->seller)
                        <span class="text-xs text-stone-500">· {{ $review->product->seller->business_name }}</span>
                    @endif
                    <span class="text-xs text-stone-400 ml-auto">{{ $review->created_at->translatedFormat('M j, Y') }}</span>
                </div>
                @if($review->body)
                    <p class="text-sm text-stone-700 mt-1 leading-relaxed">{{ $review->body }}</p>
                @endif
            </li>
        @empty
            <li class="px-5 py-6 text-center text-sm text-stone-400">{{ __('reputation.none', [], $loc) }}</li>
        @endforelse
    </ul>
</x-ui.card>
