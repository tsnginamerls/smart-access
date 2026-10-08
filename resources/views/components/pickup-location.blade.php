@props(['seller'])

{{-- Where a buyer collects a pickup order: the seller's own location
     (Seller::pickupAddress()), with a Maps link and the seller's phone. --}}
@php
    $address = $seller->pickupAddress();
    $mapsUrl = $seller->mapsUrl();
    $phone = $seller->user?->phone;
@endphp

<div {{ $attributes->merge(['class' => 'flex items-start gap-3']) }}>
    <span class="w-9 h-9 rounded-full bg-orange-50 flex items-center justify-center shrink-0">
        <svg class="w-[18px] h-[18px] text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
    </span>
    <div class="flex-1 min-w-0">
        <p class="text-sm font-semibold text-stone-800">{{ $seller->business_name ?? $seller->user?->name }}</p>
        @if($address)
            <p class="text-xs text-stone-500 mt-0.5 break-words">{{ $address }}</p>
        @else
            <p class="text-xs text-amber-600 mt-0.5">{{ __('buyer.pickup_no_address') }}</p>
        @endif

        @if($mapsUrl || $phone)
            <div class="flex flex-wrap gap-2 mt-2">
                @if($mapsUrl)
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-orange-600 bg-orange-50 hover:bg-orange-200 px-3 py-1.5 rounded-full transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        {{ __('buyer.open_in_maps') }}
                    </a>
                @endif
                @if($phone)
                    <a href="tel:{{ $phone }}"
                       class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600 bg-stone-100 hover:bg-stone-200 px-3 py-1.5 rounded-full transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        {{ __('buyer.call_seller') }} · {{ $phone }}
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
