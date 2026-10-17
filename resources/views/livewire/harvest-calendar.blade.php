<div>
    @php $monthNames = __('harvest.months'); @endphp

    {{-- Header --}}
    <div class="bg-gradient-to-br from-success-600 to-success-700 rounded-2xl p-6 mb-6 text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-10" style="background-image:radial-gradient(circle at 80% 50%, white 1px, transparent 1px);background-size:20px 20px;"></div>
        <div class="relative z-10 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <svg class="w-5 h-5 text-success-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-success-200 text-sm font-semibold uppercase tracking-wide">{{ __('harvest.eyebrow') }}</span>
                </div>
                <h1 class="text-2xl font-extrabold mb-1">{{ __('harvest.title') }}</h1>
                <p class="text-success-200 text-sm max-w-md">{{ __('harvest.subtitle') }}</p>
            </div>
            <div class="bg-white/15 backdrop-blur rounded-xl px-4 py-3 text-center shrink-0">
                <p class="text-success-200 text-xs font-semibold uppercase tracking-wide mb-1">{{ __('harvest.viewing') }}</p>
                <p class="text-2xl font-black">{{ $monthNames[$selectedMonth] }}</p>
                <p class="text-success-200 text-xs">{{ now()->year }}</p>
            </div>
        </div>
    </div>

    {{-- Month selector --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-4 mb-6">
        <p class="text-xs font-bold text-stone-500 uppercase tracking-wide mb-3">{{ __('harvest.select_month') }}</p>
        <div class="grid grid-cols-6 sm:grid-cols-12 gap-1.5">
            @foreach($months as $num => $abbr)
                <button wire:click="$set('selectedMonth', {{ $num }})" aria-pressed="{{ $selectedMonth === $num ? 'true' : 'false' }}"
                        class="min-h-[44px] py-2 rounded-xl text-xs font-bold transition-all active:scale-95
                               {{ $selectedMonth === $num
                                   ? 'bg-success-600 text-white shadow-sm shadow-success-200'
                                   : 'bg-stone-50 text-stone-500 hover:bg-success-50 hover:text-success-700 border border-stone-200' }}">
                    {{ $abbr }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Search --}}
    <div class="mb-5">
        <div class="relative">
            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="search" enterkeyhint="search" autocomplete="off" placeholder="{{ __('harvest.search_placeholder') }}"
                   class="w-full min-h-[44px] bg-white border border-stone-200 rounded-xl pl-10 pr-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-success-400 focus:border-transparent transition-all">
        </div>
    </div>

    {{-- Loading state while the month or search changes --}}
    <div wire:loading.block wire:target="selectedMonth,search" class="mb-8">
        <x-ui.skeleton variant="card" count="3" grid="sm:grid-cols-2 lg:grid-cols-3" />
    </div>

    {{-- In-season this month --}}
    <div class="mb-8" wire:loading.remove wire:target="selectedMonth,search">
        <div class="flex items-center gap-2 mb-4">
            <span class="w-2.5 h-2.5 rounded-full bg-success-500 animate-pulse"></span>
            <h2 class="font-bold text-stone-800">{{ __('harvest.in_season_heading', ['month' => $monthNames[$selectedMonth]]) }}</h2>
            <span class="text-xs font-semibold bg-success-100 text-success-700 px-2 py-0.5 rounded-full">{{ trans_choice('harvest.products_count', $inSeason->count()) }}</span>
        </div>

        @if($inSeason->isEmpty())
            <div class="bg-white rounded-2xl border border-stone-200 py-12 text-center">
                <div class="w-14 h-14 bg-stone-50 rounded-full flex items-center justify-center mx-auto mb-3">
                    <svg class="w-7 h-7 text-stone-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064"/>
                    </svg>
                </div>
                <p class="text-stone-600 font-semibold text-sm">{{ __('harvest.none_title') }}</p>
                <p class="text-stone-400 text-xs mt-1 mb-5">{{ __('harvest.none_body') }}</p>
                {{-- Alert explanation for empty state --}}
                <div class="inline-flex items-start gap-3 bg-brand-50 border border-brand-200 rounded-2xl px-5 py-4 text-left max-w-sm mx-auto">
                    <svg class="w-5 h-5 text-brand-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-brand-800 mb-0.5">{{ __('harvest.notify_title') }}</p>
                        <p class="text-xs text-brand-700 leading-relaxed">{{ __('harvest.notify_body') }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($inSeason as $product)
                    @php
                        $entry = $product->harvestCalendar->firstWhere('month', $selectedMonth);
                        $isAlerted = in_array($product->id, $alertedIds);
                    @endphp
                    <div class="bg-white rounded-2xl border {{ $isAlerted ? 'border-brand-300 shadow-md shadow-brand-50' : 'border-stone-200' }} overflow-hidden hover:shadow-md transition-all">
                        {{-- Availability badge strip --}}
                        <div class="h-1.5 w-full {{ $entry->availability === 'in_season' ? 'bg-success-500' : 'bg-warning-400' }}"></div>
                        <div class="p-4">
                            <div class="flex items-start gap-3 mb-3">
                                @if($product->thumbnail)
                                    <img src="{{ storage_url($product->thumbnail) }}"
                                         class="w-14 h-14 rounded-xl object-cover shrink-0"
                                         loading="lazy" decoding="async">
                                @else
                                    <div class="w-14 h-14 rounded-xl bg-success-50 flex items-center justify-center shrink-0 text-xl">
                                        {{ $product->category?->icon ?? '🌿' }}
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('products.show', $product) }}"
                                       class="font-bold text-stone-800 text-sm hover:text-success-700 transition-colors line-clamp-2 leading-snug">
                                        {{ $product->localized_name }}
                                    </a>
                                    <p class="text-xs text-stone-400 mt-0.5">{{ __('harvest.by_seller', ['name' => $product->seller->user->name]) }}</p>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[11px] font-bold
                                        {{ $entry->availability === 'in_season' ? 'bg-success-100 text-success-700' : 'bg-warning-100 text-warning-700' }}">
                                        {{ $entry->availability === 'in_season' ? '✓ ' . __('harvest.in_season') : '⚠ ' . __('harvest.limited') }}
                                    </span>
                                </div>
                            </div>

                            @if($entry->note)
                                <p class="text-xs text-stone-500 bg-stone-50 rounded-lg px-3 py-2 mb-3 italic">"{{ $entry->note }}"</p>
                            @endif

                            {{-- Alert button — full width, prominent --}}
                            <button wire:click="toggleAlert({{ $product->id }})"
                                    class="w-full flex items-center justify-center gap-2 min-h-[44px] py-2.5 rounded-xl font-semibold text-sm transition-all active:scale-95 mb-2
                                           {{ $isAlerted
                                               ? 'bg-brand-500 text-white shadow-sm shadow-brand-200'
                                               : 'bg-brand-50 border border-brand-200 text-brand-700 hover:bg-brand-500 hover:text-white hover:border-brand-500' }}">
                                <svg class="w-4 h-4 shrink-0" fill="{{ $isAlerted ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                {{ $isAlerted ? __('harvest.alert_on') : __('harvest.alert_off') }}
                            </button>

                            <a href="{{ route('products.show', $product) }}"
                               class="flex items-center justify-center w-full min-h-[44px] text-center text-xs font-semibold py-2 border border-stone-200 text-stone-600 rounded-xl hover:bg-stone-50 transition-colors">
                                {{ __('harvest.view_product') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Full calendar grid for all products --}}
    @if($products->isNotEmpty())
    <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
            <h2 class="font-bold text-stone-800">{{ __('harvest.full_year_heading') }}</h2>
            <span class="text-xs text-stone-400">{{ trans_choice('harvest.tracked_count', $products->count()) }}</span>
        </div>
        {{-- Mobile: compact per-product month-dot strip (avoids a 14-column horizontal-scroll table) --}}
        <div class="md:hidden divide-y divide-stone-100">
            @foreach($products as $product)
                @php $isAlerted = in_array($product->id, $alertedIds); @endphp
                <div class="p-4">
                    <div class="flex items-center justify-between gap-3 mb-2.5">
                        <div class="min-w-0">
                            <a href="{{ route('products.show', $product) }}"
                               class="font-semibold text-stone-800 text-sm hover:text-success-700 transition-colors line-clamp-1">
                                {{ $product->localized_name }}
                            </a>
                            <p class="text-[11px] text-stone-400 mt-0.5">{{ $product->seller->user->name }}</p>
                        </div>
                        <button wire:click="toggleAlert({{ $product->id }})" aria-label="{{ __('harvest.alert_toggle_label', ['product' => $product->localized_name]) }}" aria-pressed="{{ $isAlerted ? 'true' : 'false' }}"
                                class="shrink-0 inline-flex items-center justify-center w-11 h-11 rounded-xl border transition-all active:scale-95
                                       {{ $isAlerted
                                           ? 'bg-brand-50 border-brand-200 text-brand-600'
                                           : 'border-stone-200 text-stone-300' }}">
                            <svg class="w-4 h-4" fill="{{ $isAlerted ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                        </button>
                    </div>
                    <div class="grid grid-cols-12 gap-1">
                        @foreach(range(1, 12) as $m)
                            @php $entry = $product->harvestCalendar->firstWhere('month', $m); @endphp
                            <div class="flex flex-col items-center gap-1">
                                <span class="w-3.5 h-3.5 rounded-full block
                                    {{ $entry?->availability === 'in_season' ? 'bg-success-500' : ($entry?->availability === 'limited' ? 'bg-warning-400' : ($entry ? 'bg-stone-200' : 'bg-stone-100')) }}
                                    {{ $m === $selectedMonth ? 'ring-2 ring-success-600 ring-offset-1' : '' }}"></span>
                                <span class="text-[11px] font-medium {{ $m === $selectedMonth ? 'text-success-700' : 'text-stone-400' }}">{{ mb_substr($months[$m], 0, 1) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Desktop: full month-by-month table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-xs min-w-[600px]">
                <thead>
                    <tr class="bg-stone-50 border-b border-stone-100">
                        <th class="px-4 py-3 text-left text-stone-600 font-semibold w-48">{{ __('harvest.product_column') }}</th>
                        @foreach($months as $num => $abbr)
                            <th class="py-3 text-center font-semibold {{ $num === $selectedMonth ? 'text-success-700 bg-success-50' : 'text-stone-500' }}">
                                {{ $abbr }}
                            </th>
                        @endforeach
                        <th class="px-4 py-3 text-center text-stone-500 font-semibold">{{ __('harvest.alert_column') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-50">
                    @foreach($products as $product)
                        <tr class="hover:bg-stone-50 transition-colors">
                            <td class="px-4 py-3">
                                <a href="{{ route('products.show', $product) }}"
                                   class="font-semibold text-stone-800 hover:text-success-700 transition-colors line-clamp-1">
                                    {{ $product->localized_name }}
                                </a>
                                <p class="text-stone-400 text-[11px] mt-0.5">{{ $product->seller->user->name }}</p>
                            </td>
                            @foreach(range(1, 12) as $m)
                                @php $entry = $product->harvestCalendar->firstWhere('month', $m); @endphp
                                <td class="py-3 text-center {{ $m === $selectedMonth ? 'bg-success-50' : '' }}">
                                    @if($entry)
                                        @if($entry->availability === 'in_season')
                                            <span class="inline-block w-5 h-5 rounded-full bg-success-500 mx-auto" title="{{ __('harvest.in_season') }}"></span>
                                        @elseif($entry->availability === 'limited')
                                            <span class="inline-block w-5 h-5 rounded-full bg-warning-400 mx-auto" title="{{ __('harvest.limited') }}"></span>
                                        @else
                                            <span class="inline-block w-5 h-5 rounded-full bg-stone-200 mx-auto" title="{{ __('harvest.out_of_season') }}"></span>
                                        @endif
                                    @else
                                        <span class="inline-block w-5 h-5 rounded-full bg-stone-100 mx-auto"></span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-4 py-3 text-center">
                                <button wire:click="toggleAlert({{ $product->id }})" aria-label="{{ __('harvest.alert_toggle_label', ['product' => $product->localized_name]) }}"
                                        class="inline-flex items-center justify-center w-10 h-10 rounded-xl border transition-all
                                               {{ in_array($product->id, $alertedIds)
                                                   ? 'bg-brand-50 border-brand-200 text-brand-600'
                                                   : 'border-stone-200 text-stone-300 hover:border-brand-200 hover:text-brand-500' }}">
                                    <svg class="w-3.5 h-3.5" fill="{{ in_array($product->id, $alertedIds) ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{-- Legend --}}
        <div class="px-5 py-3 border-t border-stone-100 flex flex-wrap gap-4 text-xs text-stone-500">
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-success-500 inline-block"></span> {{ __('harvest.in_season') }}</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-warning-400 inline-block"></span> {{ __('harvest.limited') }}</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-stone-200 inline-block"></span> {{ __('harvest.out_of_season') }}</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-stone-100 inline-block"></span> {{ __('harvest.no_data') }}</span>
        </div>
    </div>
    @endif
</div>
