{{-- While online, the phone shares its position every 2 minutes so new
     deliveries go to the rider nearest the seller (RiderAssignmentService). --}}
<div x-data="{
        share() {
            if (this.$el.dataset.online !== '1' || ! navigator.geolocation) return;
            navigator.geolocation.getCurrentPosition(
                p => $wire.updateLocation(p.coords.latitude, p.coords.longitude),
                () => {},
                { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
            );
        }
     }"
     x-init="share(); setInterval(() => share(), 120000)"
     @rider-online.window="$nextTick(() => share())"
     data-online="{{ $rider->rider_status === 'available' ? '1' : '0' }}">
    {{-- Rider identity + home town --}}
    <div class="bg-gradient-to-br from-stone-800 to-stone-900 text-white rounded-2xl p-4 sm:p-5 mb-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[11px] uppercase tracking-widest text-stone-400 font-semibold">{{ __('delivery.rider_account') }}</p>
                <p class="text-lg font-bold truncate">{{ $rider->name }}</p>
            </div>
            @if($rider->municipality)
                <span class="inline-flex items-center gap-1.5 bg-brand-500/15 border border-brand-400/40 text-brand-200 text-sm font-semibold px-3 py-1.5 rounded-full">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    {{ __('delivery.home_town', ['town' => $rider->municipality]) }}
                </span>
            @else
                <span class="text-xs text-warning-200 bg-warning-500/15 border border-warning-400/40 px-3 py-1.5 rounded-full">{{ __('delivery.no_home_town') }}</span>
            @endif
        </div>

        {{-- Today's summary --}}
        <div class="grid grid-cols-3 gap-2 mt-4">
            <div class="bg-white/5 rounded-xl p-3 text-center">
                <p class="text-xl font-black">{{ $today['assigned'] }}</p>
                <p class="text-[11px] text-stone-400">{{ __('delivery.today_assigned') }}</p>
            </div>
            <div class="bg-white/5 rounded-xl p-3 text-center">
                <p class="text-xl font-black text-success-300">{{ $today['delivered'] }}</p>
                <p class="text-[11px] text-stone-400">{{ __('delivery.today_delivered') }}</p>
            </div>
            <div class="bg-white/5 rounded-xl p-3 text-center">
                <p class="text-xl font-black text-danger-300">{{ $today['failed'] }}</p>
                <p class="text-[11px] text-stone-400">{{ __('delivery.today_failed') }}</p>
            </div>
        </div>
    </div>

    {{-- Coverage area: active deliveries per pickup town, Carrascal → Lanuza --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-4 mb-5">
        <div class="flex items-center justify-between gap-2 mb-3">
            <p class="text-sm font-semibold text-stone-700">{{ __('delivery.coverage_title') }}</p>
            <p class="text-[11px] text-stone-400">{{ __('delivery.coverage_hint') }}</p>
        </div>
        <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            <button wire:click="$set('townFilter', 'all')"
                    class="min-h-[56px] rounded-xl border-2 px-2 py-2 text-center transition-all
                           {{ $townFilter === 'all' ? 'border-brand-500 bg-brand-50' : 'border-stone-200 bg-white hover:border-stone-300' }}">
                <p class="text-base font-black text-stone-800 leading-none">{{ array_sum($activeByTown) + $unknownTownCount }}</p>
                <p class="text-[11px] text-stone-500 mt-1">{{ __('delivery.all_towns') }}</p>
            </button>
            @foreach($municipalities as $town)
                @php $isHome = $town === $rider->municipality; @endphp
                <button wire:click="$set('townFilter', '{{ $town }}')"
                        class="min-h-[56px] rounded-xl border-2 px-2 py-2 text-center transition-all relative
                               {{ $townFilter === $town ? 'border-brand-500 bg-brand-50' : ($isHome ? 'border-success-300 bg-success-50/50 hover:border-success-400' : 'border-stone-200 bg-white hover:border-stone-300') }}">
                    <p class="text-base font-black leading-none {{ $activeByTown[$town] > 0 ? 'text-stone-800' : 'text-stone-300' }}">{{ $activeByTown[$town] }}</p>
                    <p class="text-[11px] mt-1 truncate {{ $isHome ? 'text-success-700 font-semibold' : 'text-stone-500' }}">{{ $town }}</p>
                    @if($isHome)
                        <span class="absolute -top-1.5 left-1/2 -translate-x-1/2 text-[11px] font-bold uppercase tracking-wide bg-success-600 text-white px-1.5 rounded">{{ __('delivery.home_badge') }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    {{-- Rider guidelines: accepted once before going online --}}
    @php $accepted = $rider->hasAcceptedRiderGuidelines(); @endphp
    <details @if(! $accepted) open @endif
             class="rounded-2xl border p-4 mb-5 {{ $accepted ? 'bg-white border-stone-200' : 'bg-warning-50 border-warning-200' }}">
        <summary class="flex flex-wrap items-center justify-between gap-2 cursor-pointer select-none">
            <span class="text-sm font-semibold text-stone-800">📋 {{ __('delivery.guidelines_title') }}</span>
            @if($accepted)
                <span class="text-[11px] font-semibold text-success-700 bg-success-50 border border-success-200 rounded-full px-2.5 py-0.5">
                    ✓ {{ __('delivery.guidelines_accepted_on', ['date' => $rider->rider_guidelines_accepted_at->timezone(config('app.timezone'))->format('M j, Y')]) }}
                </span>
            @else
                <span class="text-[11px] font-semibold text-warning-800 bg-warning-100 rounded-full px-2.5 py-0.5">{{ __('delivery.guidelines_required_badge') }}</span>
            @endif
        </summary>

        @unless($accepted)
            <p class="text-xs text-warning-800 mt-2">{{ __('delivery.guidelines_intro') }}</p>
        @endunless
        <ul class="mt-3 space-y-2">
            @foreach(\App\Livewire\RiderDashboard::GUIDELINES as $key => $icon)
                <li class="flex items-start gap-2.5 text-sm text-stone-700">
                    <span class="shrink-0 w-6 text-center">{{ $icon }}</span>
                    <span>{{ __('delivery.guideline_' . $key) }}</span>
                </li>
            @endforeach
        </ul>

        @unless($accepted)
            <div x-data="{ agreed: false }" class="mt-4 pt-3 border-t border-warning-200">
                <label class="flex items-start gap-2.5 text-sm text-stone-800 cursor-pointer">
                    <input type="checkbox" x-model="agreed" class="mt-0.5 w-4 h-4 accent-brand-600 shrink-0">
                    <span>{{ __('delivery.guidelines_checkbox') }}</span>
                </label>
                <button type="button" wire:click="acceptGuidelines" :disabled="! agreed"
                        class="mt-3 w-full sm:w-auto px-5 py-2.5 min-h-[44px] rounded-xl text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                    {{ __('delivery.guidelines_accept') }}
                </button>
            </div>
        @endunless
    </details>

    {{-- Availability toggle --}}
    <div class="bg-white rounded-2xl border border-stone-200 p-4 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <span class="text-sm font-semibold text-stone-700">{{ __('delivery.availability_label') }}</span>
            @if($rider->rider_status === 'available')
                <p class="text-[11px] text-success-700 mt-0.5">📍 {{ __('delivery.location_sharing') }}</p>
            @endif
        </div>
        <div class="flex items-center gap-1.5">
            @foreach(\App\Models\User::RIDER_STATUSES as $status)
                <button wire:click="setAvailability('{{ $status }}')"
                        @disabled(! $accepted && $status !== 'offline')
                        class="disabled:opacity-50 disabled:cursor-not-allowed px-3.5 py-2 min-h-[44px] rounded-full text-xs font-semibold border-2 transition-all
                               {{ auth()->user()->rider_status === $status
                                   ? match($status) { 'available' => 'border-success-500 bg-success-50 text-success-800', 'busy' => 'border-warning-500 bg-warning-50 text-warning-800', default => 'border-stone-400 bg-stone-100 text-stone-700' }
                                   : 'border-stone-200 text-stone-500 hover:border-stone-300 bg-white' }}">
                    {{ __('delivery.status_' . $status) }}
                </button>
            @endforeach
        </div>
    </div>

    <a href="{{ route('rider.location') }}" class="flex items-center justify-between bg-white rounded-2xl border border-stone-200 p-4 mb-5 hover:border-brand-300 hover:shadow-sm transition-all group">
        <span class="flex items-center gap-2.5 text-sm font-semibold text-stone-700 group-hover:text-brand-700">
            <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            {{ __('rider_location.view_location_link') }}
        </span>
        <svg class="w-4 h-4 text-stone-300 group-hover:text-brand-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    </a>

    {{-- Lifetime delivery stats --}}
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-success-600">{{ $deliveredCount }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_delivered') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-danger-500">{{ $failedCount }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_failed') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-stone-800">{{ $successRate !== null ? $successRate . '%' : '—' }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_success_rate') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-stone-800">{{ $avgDeliveryTime ?? '—' }}</p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_avg_time') }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 text-center">
            <p class="text-2xl font-black text-brand-600"><x-ui.price :amount="$estimatedEarnings" /></p>
            <p class="text-xs text-stone-500 mt-0.5">{{ __('delivery.stat_estimated_earnings') }}</p>
        </div>
    </div>
    <p class="text-[11px] text-stone-400 -mt-3 mb-5">{{ __('delivery.earnings_disclaimer') }}</p>

    {{-- Filter tabs --}}
    <div class="flex items-center gap-2 mb-5">
        <button wire:click="$set('filter', 'active')"
                class="min-h-[44px] px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ $filter === 'active' ? 'bg-brand-600 text-white' : 'bg-white text-stone-600 border border-stone-200' }}">
            {{ __('delivery.filter_active') }}
        </button>
        <button wire:click="$set('filter', 'delivered')"
                class="min-h-[44px] px-4 py-2 rounded-xl text-sm font-semibold transition-colors {{ $filter === 'delivered' ? 'bg-brand-600 text-white' : 'bg-white text-stone-600 border border-stone-200' }}">
            {{ __('delivery.filter_delivered') }}
        </button>
    </div>

    @if($filter === 'active')
        {{-- Stage chips (active tab only) --}}
        <div class="flex items-center gap-2 mb-5 overflow-x-auto pb-1 -mx-1 px-1">
            <button wire:click="$set('stageFilter', 'all')"
                    class="shrink-0 inline-flex items-center min-h-[44px] px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $stageFilter === 'all' ? 'bg-stone-800 text-white border-stone-800' : 'bg-white text-stone-600 border-stone-200' }}">
                {{ __('delivery.all_stages') }}
            </button>
            @foreach($inProgress as $stage)
                <button wire:click="$set('stageFilter', '{{ $stage }}')"
                        class="shrink-0 inline-flex items-center min-h-[44px] px-3.5 py-1.5 rounded-full text-xs font-semibold border transition-colors {{ $stageFilter === $stage ? 'bg-stone-800 text-white border-stone-800' : 'bg-white text-stone-600 border-stone-200' }}">
                    {{ __('delivery.stage_' . $stage) }}
                </button>
            @endforeach
        </div>
    @endif

    {{-- Search + date range --}}
    <div class="flex flex-wrap items-center gap-3 mb-5">
        <div class="relative w-full sm:w-auto sm:flex-1 min-w-0 sm:max-w-sm">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400 pointer-events-none"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input wire:model.live.debounce.300ms="search" type="search" enterkeyhint="search" autocomplete="off"
                   placeholder="{{ __('delivery.search_placeholder') }}"
                   class="w-full min-h-[44px] border border-stone-200 bg-white rounded-xl pl-9 pr-4 py-2 text-sm placeholder:text-stone-400 focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
        </div>
        <input wire:model.live="dateFrom" type="date"
               class="min-h-[44px] border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
        <span class="text-xs text-stone-400">{{ __('delivery.date_to_label') }}</span>
        <input wire:model.live="dateTo" type="date"
               class="min-h-[44px] border border-stone-200 bg-white rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400 shadow-sm">
        @if($search || $dateFrom || $dateTo || $townFilter !== 'all' || $stageFilter !== 'all')
            <button wire:click="clearFilters" class="min-h-[44px] text-xs text-stone-500 hover:text-brand-600 transition-colors px-3 py-1 rounded-xl hover:bg-brand-50">
                {{ __('delivery.clear_filters') }}
            </button>
        @endif
    </div>

    <div wire:loading.block wire:target="filter,stageFilter,townFilter,search,dateFrom,dateTo,clearFilters,gotoPage,nextPage,previousPage">
        <x-ui.skeleton variant="card" count="3" />
    </div>

    <div wire:loading.remove wire:target="filter,stageFilter,townFilter,search,dateFrom,dateTo,clearFilters,gotoPage,nextPage,previousPage">
    @if($orders->isEmpty())
        <x-ui.empty-state icon="🛵" :title="__('delivery.no_orders')" :body="false" />
    @else
        <div class="space-y-3">
            @foreach($orders as $order)
                <div class="bg-white rounded-2xl border {{ $order->delivery_status === 'failed' ? 'border-danger-200' : 'border-stone-200' }} p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
                        <div>
                            <p class="font-semibold text-stone-800">{{ $order->itemsSummary() }}</p>
                            <p class="text-xs text-stone-400 mt-0.5">
                                #{{ $order->order_number }} · {{ $order->buyer->name }}
                                @if($order->buyer->phone)
                                    · <a href="tel:{{ $order->buyer->phone }}" class="text-brand-600 font-semibold hover:underline">{{ $order->buyer->phone }}</a>
                                @endif
                            </p>
                            @if($order->delivery_address)
                                <div x-data="{ copied: false }" class="flex items-start gap-1.5 mt-1">
                                    {{-- Navigates to the buyer's exact pin when they set one (Order::deliveryMapsUrl()) --}}
                                    <a href="{{ $order->deliveryMapsUrl() }}"
                                       target="_blank" rel="noopener"
                                       class="text-xs text-stone-500 hover:text-brand-600 hover:underline inline-flex items-start gap-1">
                                        <svg class="w-3.5 h-3.5 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>
                                            {{ $order->delivery_address }}
                                            @if($order->hasDeliveryPin())
                                                <span class="ml-1 inline-block text-[11px] font-semibold text-success-700 bg-success-50 border border-success-200 rounded-full px-1.5">📍 {{ __('location.open_pin') }}</span>
                                            @endif
                                        </span>
                                    </a>
                                    <button type="button"
                                            @click.prevent="navigator.clipboard.writeText(@js($order->delivery_address)); copied = true; setTimeout(() => copied = false, 1500)"
                                            class="shrink-0 -m-3 p-3 text-stone-400 hover:text-brand-600 transition-colors" title="{{ __('delivery.copy_address') }}" aria-label="{{ __('delivery.copy_address') }}">
                                        <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        <svg x-show="copied" x-cloak class="w-3.5 h-3.5 text-success-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </div>
                            @endif
                            @if($order->assigned_at && $order->delivery_status !== 'delivered')
                                <p class="text-[11px] text-stone-400 mt-1">{{ __('delivery.assigned_ago', ['time' => $order->assigned_at->diffForHumans()]) }}</p>
                            @endif
                            @php $towns = $order->route_towns; @endphp
                            @if($towns['pickup'] || $towns['dropoff'])
                                <div class="flex flex-wrap items-center gap-1.5 mt-2 text-xs">
                                    <span class="font-semibold text-stone-700">{{ $towns['pickup'] ?? '?' }}</span>
                                    <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                                    <span class="font-semibold text-stone-700">{{ $towns['dropoff'] ?? '?' }}</span>
                                    @if($towns['pickup'] && $towns['dropoff'])
                                        <span class="ml-1 px-2 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wide
                                            {{ $towns['pickup'] === $towns['dropoff'] ? 'bg-success-50 text-success-700 border border-success-200' : 'bg-violet-50 text-violet-700 border border-violet-200' }}">
                                            {{ $towns['pickup'] === $towns['dropoff'] ? __('delivery.route_local') : __('delivery.route_cross_town') }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                            @if($order->payment_method === 'cod')
                                <p class="text-xs font-semibold text-brand-600 mt-1">COD · <x-ui.price :amount="$order->total" /></p>
                            @endif
                            @if($order->delivery_fee > 0)
                                <p class="text-[11px] text-stone-400 mt-0.5">{{ __('delivery.includes_fee', ['amount' => number_format($order->delivery_fee, 2)]) }}</p>
                            @endif
                        </div>
                        <x-ui.badge kind="delivery" :status="$order->delivery_status" class="shrink-0" />
                    </div>

                    {{-- Itemized products — the actual delivery history a rider can point
                         back to, not just an order number. --}}
                    <div class="bg-stone-50 rounded-xl p-3 mb-3 space-y-1.5">
                        @foreach($order->items as $item)
                            <div class="flex items-center justify-between gap-3 text-xs">
                                <span class="text-stone-600 truncate">
                                    {{ $item->product?->localized_name ?? __('delivery.item_unavailable') }}
                                    @if($item->variant_label)
                                        <span class="text-stone-400">· {{ $item->variant_label }}</span>
                                    @endif
                                </span>
                                <span class="text-stone-500 font-medium shrink-0">×{{ $item->qty }}</span>
                            </div>
                        @endforeach
                    </div>

                    @if($order->delivery_status === 'delivered' && $order->completed_at)
                        <p class="text-xs text-stone-400 mb-3">{{ __('delivery.delivered_on', ['date' => $order->completed_at->format('M d, Y g:i A')]) }}</p>
                    @endif

                    @if($order->delivery_status === 'failed')
                        <div class="bg-danger-50 border border-danger-200 rounded-xl p-3 mb-3">
                            <p class="text-xs text-danger-700">{{ __('delivery.delivery_failed_message', ['reason' => $order->delivery_failed_reason]) }}</p>
                        </div>
                        <button wire:click="retryDelivery({{ $order->id }})"
                                wire:loading.attr="disabled" wire:target="retryDelivery({{ $order->id }})"
                                class="w-full min-h-[48px] bg-stone-800 text-white text-sm font-semibold py-3 rounded-xl hover:bg-stone-900 active:scale-[0.98] transition-all disabled:opacity-60">
                            {{ __('delivery.retry_button') }}
                        </button>
                    @else
                        {{-- Stage stepper --}}
                        <div class="flex items-center gap-1 mb-4">
                            @foreach(\App\Models\Order::DELIVERY_STAGES as $stage)
                                @php
                                    $reached = array_search($order->delivery_status, \App\Models\Order::DELIVERY_STAGES, true)
                                        >= array_search($stage, \App\Models\Order::DELIVERY_STAGES, true);
                                @endphp
                                <div class="flex-1 h-1.5 rounded-full {{ $reached ? 'bg-brand-500' : 'bg-stone-200' }}"></div>
                            @endforeach
                        </div>

                        @if($order->delivery_status !== 'delivered')
                            <div class="flex gap-2">
                                <button wire:click="advance({{ $order->id }})"
                                        wire:loading.attr="disabled" wire:target="advance({{ $order->id }})"
                                        class="flex-1 min-h-[48px] bg-brand-600 text-white text-sm font-semibold py-3 rounded-xl hover:bg-brand-700 active:scale-[0.98] transition-all disabled:opacity-60">
                                    {{ __('delivery.advance_to', ['stage' => __('delivery.stage_' . $order->nextDeliveryStage())]) }}
                                </button>
                                <button wire:click="openFailModal({{ $order->id }})"
                                        wire:loading.attr="disabled" wire:target="openFailModal({{ $order->id }})"
                                        class="px-4 min-h-[48px] border border-danger-200 text-danger-600 text-sm font-semibold rounded-xl hover:bg-danger-50 transition-all disabled:opacity-60">
                                    {{ __('delivery.mark_failed_button') }}
                                </button>
                            </div>
                        @else
                            <p class="text-center text-sm text-success-600 font-semibold py-2">{{ __('delivery.delivery_complete') }}</p>
                            @if($order->cod_collected)
                                <p class="text-center text-xs text-success-600 mt-1">✓ {{ __('delivery.cod_collected_badge') }}</p>
                            @endif
                            @if($order->delivery_proof_path)
                                <a href="{{ storage_url($order->delivery_proof_path) }}" target="_blank" class="block text-center text-xs text-brand-600 hover:underline mt-1">{{ __('delivery.proof_photo_view') }}</a>
                            @endif
                        @endif
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-5">{{ $orders->links() }}</div>
    @endif
    </div>

    {{-- Deliver-with-proof modal --}}
    @if($deliveringOrderId)
        @php $deliveringOrder = \App\Models\Order::find($deliveringOrderId); @endphp
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full" @click.stop>
                <h3 class="text-lg font-bold text-stone-800 mb-1">{{ __('delivery.deliver_modal_title') }}</h3>
                <p class="text-sm font-semibold text-stone-700">{{ $deliveringOrder?->itemsSummary() }}</p>
                <p class="text-xs text-stone-400 mb-4">#{{ $deliveringOrder?->order_number }}</p>

                {{-- Handover code the buyer received by email (RiderDashboard::deliverWithProof) --}}
                @if($deliveringOrder?->delivery_otp)
                    <div class="mb-4" x-data="{ code: @entangle('handoverCode') }">
                        <label for="handover-code" class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('delivery.handover_code_label') }}</label>
                        <input id="handover-code" type="text" inputmode="numeric" maxlength="6" placeholder="000000" autocomplete="off"
                               x-model="code" @input="code = code.replace(/\D/g, '').slice(0, 6)"
                               class="w-full border border-stone-300 rounded-xl py-3 text-2xl tracking-[0.3em] text-center font-bold font-mono focus:outline-none focus:ring-2 focus:ring-brand-400">
                        <p class="text-xs text-stone-500 mt-1.5">{{ __('delivery.handover_code_hint') }}</p>
                        @error('handoverCode') <p class="text-xs text-danger-600 mt-1 font-semibold">{{ $message }}</p> @enderror
                        <button type="button" wire:click="resendHandoverCode" class="sm-hit mt-2 text-xs font-semibold text-brand-700 underline">{{ __('delivery.handover_code_resend') }}</button>
                    </div>
                @elseif($deliveringOrder?->delivery_status === 'out_for_delivery')
                    <div class="mb-4 rounded-xl bg-stone-50 border border-stone-200 p-3">
                        <p class="text-xs text-stone-600">{{ __('delivery.handover_code_none') }}</p>
                        <button type="button" wire:click="resendHandoverCode" class="sm-hit mt-2 text-xs font-semibold text-brand-700 underline">{{ __('delivery.handover_code_resend') }}</button>
                    </div>
                @endif

                @if($deliveringOrder?->payment_method === 'cod')
                    <div class="bg-brand-50 border border-brand-200 rounded-xl p-3 mb-4">
                        <p class="text-xs text-brand-700 mb-2">{{ __('delivery.cod_required_note') }}</p>
                        <label class="flex items-center gap-2 text-sm font-medium text-brand-800 cursor-pointer">
                            <input type="checkbox" wire:model="codCollectedInput" class="accent-brand-600 w-4 h-4">
                            {{ __('delivery.cod_collected_label') }}
                        </label>
                        @error('codCollectedInput') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                <p class="block text-sm font-medium text-stone-700 mb-1.5">{{ __('delivery.proof_photo_label') }}</p>
                {{-- Styled picker instead of the browser's "Choose File · No file chosen" control --}}
                <label x-data="{ name: '' }" class="relative flex items-center gap-3 w-full min-h-[44px] border border-dashed border-stone-300 rounded-xl px-3 py-2 mb-1 cursor-pointer hover:border-brand-400 transition-colors">
                    <svg class="w-5 h-5 text-stone-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span class="text-sm truncate" :class="name ? 'text-stone-800' : 'text-stone-500'" x-text="name || @js(__('delivery.proof_photo_pick'))"></span>
                    <input type="file" wire:model="proofPhoto" accept="image/*" capture="environment" class="sr-only"
                           @change="name = $event.target.files[0]?.name ?? ''">
                </label>
                @error('proofPhoto') <p class="text-xs text-danger-600 mb-2">{{ $message }}</p> @enderror
                <div wire:loading wire:target="proofPhoto" class="text-xs text-stone-400 mb-2">{{ __('delivery.uploading') }}</div>

                <div class="flex gap-3 mt-4">
                    <button wire:click="closeDeliverModal" class="flex-1 min-h-[44px] py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                        {{ __('delivery.cancel') }}
                    </button>
                    <button wire:click="deliverWithProof" wire:loading.attr="disabled" wire:target="deliverWithProof"
                            class="flex-1 py-2.5 bg-success-600 text-white rounded-xl text-sm font-semibold hover:bg-success-700 disabled:opacity-60">
                        {{ __('delivery.confirm_delivered_button') }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Mark-failed modal --}}
    @if($failingOrderId)
        <div class="fixed inset-0 bg-black/40 backdrop-blur-sm z-50 flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
            <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full" @click.stop>
                <h3 class="text-lg font-bold text-stone-800 mb-3">{{ __('delivery.fail_reason_label') }}</h3>
                <textarea wire:model="failReason" rows="3" placeholder="{{ __('delivery.fail_reason_placeholder') }}"
                          class="w-full border border-stone-300 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-danger-400 resize-none"></textarea>
                @error('failReason') <p class="text-xs text-danger-600 mt-1">{{ $message }}</p> @enderror
                <div class="flex gap-3 mt-4">
                    <button wire:click="closeFailModal" class="flex-1 min-h-[44px] py-2.5 border border-stone-300 rounded-xl text-sm font-medium text-stone-600 hover:bg-stone-50">
                        {{ __('delivery.cancel') }}
                    </button>
                    <button wire:click="markFailed" wire:loading.attr="disabled" wire:target="markFailed"
                            class="flex-1 py-2.5 bg-danger-600 text-white rounded-xl text-sm font-semibold hover:bg-danger-700 disabled:opacity-60">
                        {{ __('delivery.confirm_fail_button') }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
