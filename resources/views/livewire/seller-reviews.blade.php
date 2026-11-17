{{-- The seller's Reviews dashboard. $r = ReviewAnalytics::report() for this seller. --}}
<div class="space-y-5">
    {{-- Period picker --}}
    <div role="tablist" class="flex w-full sm:w-auto sm:inline-flex bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
        @foreach(\App\Services\ReviewAnalytics::RANGES as $range)
            <button type="button" role="tab" wire:click="setRange('{{ $range }}')" aria-selected="{{ $r['range'] === $range ? 'true' : 'false' }}"
                    class="flex-1 sm:flex-none min-h-[44px] whitespace-nowrap px-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold transition-colors {{ $r['range'] === $range ? 'bg-brand-600 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800' }}">
                {{ __('reputation.range_' . $range) }}
            </button>
        @endforeach
    </div>

    {{-- Products hidden by a bad review (ProductFeedback) --}}
    @if($hidden->isNotEmpty())
        <x-ui.card class="border-danger-200 bg-danger-50">
            <h2 class="text-base font-bold text-danger-800">{{ __('reputation.hidden_title') }}</h2>
            <p class="text-sm text-danger-700 mt-1">{{ __('reputation.hidden_body') }}</p>
            <ul class="mt-3 space-y-2">
                @foreach($hidden as $row)
                    @php $f = $row['feedback']; @endphp
                    <li class="bg-white rounded-xl border border-danger-100 p-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-stone-800">{{ $row['product']->localized_name }}</span>
                            <span class="text-xs text-stone-500">{{ __('reputation.hidden_since', ['date' => $row['product']->feedback_hidden_at->translatedFormat('M j, Y')]) }}</span>
                        </div>
                        <p class="text-xs font-semibold text-danger-700 mt-1">{{ trans_choice('reputation.hidden_needs', $f['needed'], ['count' => $f['needed']]) }}</p>
                        @if($f['last_bad'])
                            <p class="text-xs text-stone-600 mt-1">
                                {{ __('reputation.hidden_last_review') }}: <x-reviews.stars :rating="$f['last_bad']->rating" class="align-[-2px]" />
                                @if($f['last_bad']->body) “{{ \Illuminate\Support\Str::limit($f['last_bad']->body, 140) }}” @endif
                            </p>
                        @endif

                        {{-- Ways back: probation date (B) and the re-review request (A) --}}
                        @php $p = $row['product']; $appeal = $row['appeal']; @endphp
                        @if($p->feedback_admin_only)
                            <p class="text-xs font-semibold text-danger-800 mt-2">{{ __('reputation.admin_only') }}</p>
                        @elseif($autoReturnDays > 0)
                            <p class="text-xs text-stone-600 mt-2">{{ __('reputation.auto_return_on', ['date' => $p->feedback_hidden_at->copy()->addDays($autoReturnDays)->translatedFormat('M j, Y')]) }}</p>
                        @endif

                        @if($appeal?->status === 'pending')
                            <p class="mt-2 inline-flex items-center gap-1 rounded-full bg-warning-100 text-warning-800 text-xs font-semibold px-2.5 py-1">⏳ {{ __('reputation.appeal_pending', ['date' => $appeal->created_at->translatedFormat('M j, Y')]) }}</p>
                        @elseif($appealProductId === $p->id)
                            <div class="mt-3 space-y-2">
                                <p class="text-sm font-semibold text-stone-800">{{ __('reputation.appeal_title') }}</p>
                                <p class="text-xs text-stone-500">{{ __('reputation.appeal_hint') }}</p>
                                <x-ui.input as="textarea" rows="3" wire:model="appealNote" :placeholder="__('reputation.appeal_placeholder')" :error="$errors->first('appealNote')" />
                                <div class="flex gap-2">
                                    <x-ui.button size="sm" wire:click="sendAppeal">{{ __('reputation.appeal_send') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" wire:click="cancelAppeal">{{ __('reputation.appeal_cancel') }}</x-ui.button>
                                </div>
                            </div>
                        @else
                            @if($appeal?->status === 'rejected')
                                <p class="text-xs text-danger-700 mt-2">{{ __('reputation.appeal_rejected', ['note' => $appeal->admin_note]) }}</p>
                            @endif
                            <x-ui.button size="sm" variant="secondary" class="mt-2" wire:click="startAppeal({{ $p->id }})">{{ __('reputation.appeal_button') }}</x-ui.button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    {{-- Warn mode: still on sale, with a warning and ranked lower (ProductFeedback, C) --}}
    @if($flagged->isNotEmpty())
        <x-ui.card class="border-warning-200 bg-warning-50">
            <h2 class="text-base font-bold text-warning-800">{{ __('reputation.flagged_title') }}</h2>
            <p class="text-sm text-warning-800 mt-1">{{ __('reputation.flagged_body') }}</p>
            <ul class="mt-3 space-y-2">
                @foreach($flagged as $row)
                    <li class="bg-white rounded-xl border border-warning-100 p-3">
                        <span class="text-sm font-semibold text-stone-800">{{ $row['product']->localized_name }}</span>
                        <p class="text-xs font-semibold text-warning-800 mt-1">{{ trans_choice('reputation.flagged_needs', $row['feedback']['needed'], ['count' => $row['feedback']['needed']]) }}</p>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    @endif

    <div wire:loading.class="opacity-60" wire:target="setRange" class="space-y-5 transition-opacity">
        <div class="grid lg:grid-cols-3 gap-5">
            <x-seller.reputation-card :seller="$seller" class="lg:col-span-1 h-full" />

            {{-- KPIs --}}
            <div class="lg:col-span-2 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <x-ui.card padding="sm" class="col-span-2 sm:col-span-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ __('reputation.kpi_average') }}</p>
                    <p class="mt-1 text-2xl font-bold text-stone-800 tabular-nums">{{ $r['average'] !== null ? number_format($r['average'], 1) : '—' }}</p>
                    <x-reviews.stars :rating="$r['average'] ?? 0" class="mt-1" />
                    @if($r['average_change'] !== null)
                        <p class="text-[11px] mt-1 {{ $r['average_change'] >= 0 ? 'text-success-700' : 'text-danger-700' }}">{{ $r['average_change'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($r['average_change']), 2) }} {{ __('reputation.vs_previous') }}</p>
                    @endif
                </x-ui.card>
                <x-ui.card padding="sm">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ __('reputation.kpi_reviews') }}</p>
                    <p class="mt-1 text-2xl font-bold text-stone-800 tabular-nums">{{ $r['count'] }}</p>
                    <div class="mt-1"><x-seller.stat-change :change="$r['count_change']" /></div>
                    <p class="text-[11px] text-stone-500 mt-1">{{ __('reputation.kpi_with_text', ['count' => $r['with_text']]) }}</p>
                </x-ui.card>
                <x-ui.card padding="sm">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ __('reputation.kpi_positive') }}</p>
                    <p class="mt-1 text-2xl font-bold text-success-700 tabular-nums">{{ $r['sentiment']['positive_pct'] }}%</p>
                    <p class="text-[11px] text-stone-500 mt-1">{{ trans_choice('reputation.reviews_count', $r['sentiment']['positive'], ['count' => $r['sentiment']['positive']]) }}</p>
                </x-ui.card>
                <x-ui.card padding="sm">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ __('reputation.kpi_negative', ['stars' => \App\Services\SellerReputation::negativeLabel()]) }}</p>
                    <p class="mt-1 text-2xl font-bold {{ $r['sentiment']['negative'] ? 'text-danger-700' : 'text-stone-800' }} tabular-nums">{{ $r['sentiment']['negative_pct'] }}%</p>
                    <p class="text-[11px] text-stone-500 mt-1">{{ trans_choice('reputation.reviews_count', $r['sentiment']['negative'], ['count' => $r['sentiment']['negative']]) }}</p>
                </x-ui.card>
                <x-ui.card padding="sm" class="col-span-2 sm:col-span-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">{{ __('reputation.kpi_review_rate') }}</p>
                    <p class="mt-1 text-sm text-stone-700"><span class="text-lg font-bold text-stone-800 tabular-nums">{{ $r['review_rate'] !== null ? $r['review_rate'] . '%' : '—' }}</span> {{ __('reputation.kpi_review_rate_hint') }}</p>
                </x-ui.card>
            </div>
        </div>

        @if($r['count'] === 0)
            <x-ui.empty-state icon="⭐" :title="__('reputation.no_reviews')" :body="__('reputation.no_reviews_body')" />
        @else
            <div class="grid lg:grid-cols-2 gap-5">
                <x-ui.card :title="__('reputation.distribution')">
                    <x-reviews.distribution :distribution="$r['distribution']" />
                </x-ui.card>
                <x-ui.card :title="__('reputation.trend')">
                    <x-reviews.trend :trend="$r['trend']" />
                    <p class="text-[11px] text-stone-400 mt-2">{{ __('reputation.trend_hint') }}</p>
                </x-ui.card>
            </div>

            <div class="grid lg:grid-cols-2 gap-5">
                @foreach(['top_products' => 'success', 'low_products' => 'danger'] as $key => $tone)
                    <x-ui.card :title="__('reputation.' . $key)">
                        @forelse($r[$key] as $row)
                            <div class="flex items-center gap-3 py-2 {{ ! $loop->first ? 'border-t border-stone-100' : '' }}">
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-stone-800 truncate">{{ $row['product']->localized_name }}</p>
                                    <p class="text-xs text-stone-500">{{ trans_choice('reputation.reviews_count', $row['count'], ['count' => $row['count']]) }}</p>
                                </div>
                                <x-reviews.stars :rating="$row['average']" />
                                <span class="w-8 text-right text-sm font-bold tabular-nums text-{{ $tone }}-700">{{ number_format($row['average'], 1) }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-stone-400">{{ __('reputation.none') }}</p>
                        @endforelse
                    </x-ui.card>
                @endforeach
            </div>

            <div class="grid lg:grid-cols-2 gap-5">
                @foreach(['positive' => ['praised', 'success'], 'negative' => ['complaints', 'danger']] as $key => [$label, $tone])
                    <x-ui.card :title="__('reputation.' . $label)">
                        @if($r['keywords'][$key])
                            <div class="flex flex-wrap gap-2">
                                @foreach($r['keywords'][$key] as $kw)
                                    <x-ui.badge :tone="$tone">{{ $kw['word'] }} · {{ $kw['count'] }}</x-ui.badge>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-stone-400">{{ __('reputation.no_keywords') }}</p>
                        @endif
                    </x-ui.card>
                @endforeach
            </div>

            @include('partials.recent-negative-reviews', ['reviews' => $r['recent_negative'], 'loc' => null])
        @endif
    </div>

    {{-- All reviews --}}
    <x-ui.card padding="none" class="overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 px-4 sm:px-5 py-3 border-b border-stone-100">
            <h2 class="text-sm font-bold text-stone-800 mr-auto">{{ __('reputation.recent') }}</h2>
            @foreach([0, 5, 4, 3, 2, 1] as $s)
                <button type="button" wire:click="$set('stars', {{ $s }})"
                        class="min-h-[44px] min-w-[44px] px-3 rounded-xl text-sm font-semibold transition-colors {{ $stars === $s ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                    {{ $s === 0 ? __('reputation.all_ratings') : $s . '★' }}
                </button>
            @endforeach
        </div>
        <div class="divide-y divide-stone-100" wire:loading.class="opacity-50" wire:target="stars,gotoPage,nextPage,previousPage">
            @forelse($reviews as $review)
                <div class="px-4 sm:px-5 py-4 {{ $review->isNegative() ? 'bg-danger-50/40' : '' }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-reviews.stars :rating="$review->rating" />
                        <span class="text-sm font-semibold text-stone-800 truncate">{{ $review->product?->localized_name }}</span>
                        <span class="text-xs text-stone-400 ml-auto">{{ $review->created_at->translatedFormat('M j, Y') }}</span>
                    </div>
                    @if($review->body)
                        <p class="text-sm text-stone-700 mt-1.5 leading-relaxed">{{ $review->body }}</p>
                    @endif
                    <p class="text-xs text-stone-400 mt-1">{{ $review->user?->name ?? __('reputation.anonymous') }}</p>
                </div>
            @empty
                <p class="px-5 py-8 text-center text-sm text-stone-400">{{ __('reputation.none') }}</p>
            @endforelse
        </div>
        @if($reviews->hasPages())
            <div class="px-5 py-3 border-t border-stone-100">{{ $reviews->links() }}</div>
        @endif
    </x-ui.card>
</div>
