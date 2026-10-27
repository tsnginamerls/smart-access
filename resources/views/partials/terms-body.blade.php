{{-- The Seller Terms and Conditions text (lang/*/terms.php), with the live
     commission rate and reputation rules from Admin settings filled in. Used
     by the public /terms page and the seller's acceptance page. --}}
@php
    $site = \App\Models\SiteSetting::current();
    $fill = [
        ':rate' => rtrim(rtrim(number_format((float) $site->commission_rate, 2), '0'), '.'),
        ':offset' => (string) $site->reputation_offset_reviews,
        ':limit' => (string) $site->reputation_strike_limit,
        ':restore' => (string) \App\Services\ProductFeedback::restoreCount(),
    ];
    $effective = \Illuminate\Support\Carbon::parse(config('terms.version'));
@endphp

<div class="space-y-6 text-sm text-stone-700 leading-relaxed">
    <p class="text-xs text-stone-500">{{ __('terms.updated', ['version' => config('terms.version'), 'date' => $effective->translatedFormat('F j, Y')]) }}</p>
    <p>{{ __('terms.intro') }}</p>

    @foreach(__('terms.sections') as $section)
        <section>
            <h2 class="text-base font-bold text-stone-900 mb-2">{{ $section['heading'] }}</h2>
            <ul class="list-disc pl-5 space-y-1.5 marker:text-brand-500">
                @foreach($section['items'] as $item)
                    <li>{{ strtr($item, $fill) }}</li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <p class="text-xs text-stone-500 border-t border-stone-100 pt-4">{{ __('terms.contact') }}</p>
</div>
