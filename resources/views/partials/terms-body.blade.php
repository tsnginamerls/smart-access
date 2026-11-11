{{-- The Seller Terms and Conditions (App\Services\SellerTerms): the version
     the admin published on Admin → Terms, else the built-in text in
     lang/*/terms.php — with the live commission rate and reputation rules
     filled in. Used by the public /terms page and the seller's acceptance page. --}}
@php
    $fill = \App\Services\SellerTerms::fill();
    $published = \App\Services\SellerTerms::html();
    $effective = \App\Services\SellerTerms::effectiveDate();
@endphp

<div class="space-y-6 text-sm text-stone-700 leading-relaxed">
    <p class="text-xs text-stone-500">{{ __('terms.updated', ['version' => \App\Services\SellerTerms::version(), 'date' => $effective->translatedFormat('F j, Y')]) }}</p>

    @if($published)
        {{-- Markdown from Admin → Terms (raw HTML stripped by SellerTerms::html). --}}
        <div class="space-y-3 [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-stone-900 [&_h2]:mt-6 [&_h2]:mb-2 [&_h3]:font-bold [&_h3]:text-stone-800 [&_h3]:mt-4
                    [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_ul]:marker:text-brand-500 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-1.5
                    [&_a]:text-brand-700 [&_a]:underline [&_strong]:text-stone-900">{!! $published !!}</div>
    @else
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
    @endif
</div>
