{{-- Admin → Reviews, in three tabs (AdminReviews::$tab): Overview (Review Analytics,
     $r = ReviewAnalytics::report()), Reviews (re-review requests + moderation), Rules. --}}
<div class="space-y-5">
    <x-ui.page-tabs :active="$tab" :tabs="[
        'overview' => ['label' => 'Overview', 'icon' => '📊'],
        'reviews'  => ['label' => 'Reviews & requests', 'icon' => '💬', 'count' => $appeals->count(), 'tone' => 'warning'],
        'rules'    => ['label' => 'Rules', 'icon' => '⚙️'],
    ]" />

    {{-- Requests need a decision: say so on every other tab. --}}
    @if($appeals->isNotEmpty() && $tab !== 'reviews')
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-warning-200 bg-warning-50 px-4 py-3" data-appeals-alert>
            <span class="text-xl" aria-hidden="true">⏳</span>
            <p class="flex-1 min-w-[200px] text-sm text-warning-900">
                <strong>{{ $appeals->count() }} re-review {{ \Illuminate\Support\Str::plural('request', $appeals->count()) }}</strong> waiting for your decision — a seller fixed a product hidden by a bad review.
            </p>
            <x-ui.button size="sm" variant="neutral" wire:click="$set('tab', 'reviews')">Review now</x-ui.button>
        </div>
    @endif

    <div wire:loading.class="opacity-60" wire:target="tab" class="space-y-5 transition-opacity">
    @if($tab === 'overview')
    <div class="flex flex-wrap items-center gap-3">
        <div role="tablist" class="flex w-full sm:w-auto bg-white border border-stone-200 rounded-xl p-1 shadow-sm">
            @foreach(['30d' => '30 days', '90d' => '90 days', '12m' => '12 months', 'all' => 'All time'] as $value => $label)
                <button type="button" role="tab" wire:click="setRange('{{ $value }}')" aria-selected="{{ $r['range'] === $value ? 'true' : 'false' }}"
                        class="flex-1 sm:flex-none min-h-[44px] px-2 sm:px-4 rounded-xl text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors {{ $r['range'] === $value ? 'bg-stone-900 text-white shadow-sm' : 'text-stone-500 hover:text-stone-800' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <select wire:model.live="sellerId" aria-label="Seller"
                class="w-full sm:w-auto min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
            <option value="0">All sellers</option>
            @foreach($sellerOptions as $opt)
                <option value="{{ $opt->id }}">{{ $opt->business_name }}</option>
            @endforeach
        </select>
        @if($r['hidden'])
            <span class="text-xs text-stone-500">{{ $r['hidden'] }} hidden review(s) not counted</span>
        @endif
    </div>

    <div wire:loading.class="opacity-60" wire:target="setRange,sellerId" class="space-y-5 transition-opacity">
        {{-- KPIs --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <x-ui.card padding="sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Average rating</p>
                <p class="mt-1 text-2xl font-bold text-stone-800 tabular-nums">{{ $r['average'] !== null ? number_format($r['average'], 2) : '—' }}</p>
                <x-reviews.stars :rating="$r['average'] ?? 0" class="mt-1" />
                @if($r['average_change'] !== null)
                    <p class="text-[11px] mt-1 {{ $r['average_change'] >= 0 ? 'text-success-700' : 'text-danger-700' }}">{{ $r['average_change'] >= 0 ? '+' : '−' }}{{ number_format(abs($r['average_change']), 2) }} vs previous period</p>
                @endif
            </x-ui.card>
            <x-ui.card padding="sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Reviews</p>
                <p class="mt-1 text-2xl font-bold text-stone-800 tabular-nums">{{ number_format($r['count']) }}</p>
                <p class="text-[11px] text-stone-500 mt-1">{{ $r['count_change'] === null ? 'No earlier period to compare' : ($r['count_change'] >= 0 ? '+' : '') . $r['count_change'] . '% vs previous period' }}</p>
            </x-ui.card>
            <x-ui.card padding="sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Positive (4–5★)</p>
                <p class="mt-1 text-2xl font-bold text-success-700 tabular-nums">{{ $r['sentiment']['positive_pct'] }}%</p>
                <p class="text-[11px] text-stone-500 mt-1">{{ $r['sentiment']['positive'] }} reviews</p>
            </x-ui.card>
            <x-ui.card padding="sm">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Negative (1–2★)</p>
                <p class="mt-1 text-2xl font-bold {{ $r['sentiment']['negative'] ? 'text-danger-700' : 'text-stone-800' }} tabular-nums">{{ $r['sentiment']['negative_pct'] }}%</p>
                <p class="text-[11px] text-stone-500 mt-1">{{ $r['sentiment']['negative'] }} reviews</p>
            </x-ui.card>
            <x-ui.card padding="sm" class="col-span-2 lg:col-span-1">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-stone-400">Review rate</p>
                <p class="mt-1 text-2xl font-bold text-stone-800 tabular-nums">{{ $r['review_rate'] !== null ? $r['review_rate'] . '%' : '—' }}</p>
                <p class="text-[11px] text-stone-500 mt-1">of items sold got a review · {{ $r['with_text'] }} with text</p>
            </x-ui.card>
        </div>

        <div class="grid lg:grid-cols-2 gap-5">
            <x-ui.card title="Rating breakdown">
                <x-reviews.distribution :distribution="$r['distribution']" />
            </x-ui.card>
            <x-ui.card title="Review trend">
                <x-reviews.trend :trend="$r['trend']" />
                <p class="text-[11px] text-stone-400 mt-2">Bars = reviews (red part = 1–2★); number under each bar = average rating.</p>
            </x-ui.card>
        </div>

        @if($r['sellers'] !== null)
            <x-ui.card padding="none" class="overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-3 border-b border-stone-100">
                    <h2 class="text-base font-bold text-stone-800">Seller reputation</h2>
                    <span class="text-xs text-stone-400">most strikes first</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[560px]">
                        <thead>
                            <tr class="border-b border-stone-100 bg-stone-50/80 text-left text-[11px] font-bold text-stone-400 uppercase tracking-wider">
                                <th class="px-5 py-3">Seller</th><th class="px-3 py-3">Reviews</th><th class="px-3 py-3">Average</th>
                                <th class="px-3 py-3">Negative</th><th class="px-3 py-3">Strikes</th><th class="px-5 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-50">
                            @forelse($r['sellers'] as $row)
                                @php $rep = $row['reputation']; @endphp
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-semibold text-stone-800">{{ $row['seller']->business_name ?? $row['seller']->user?->name }}</p>
                                        <p class="text-xs text-stone-400">{{ $row['seller']->municipality }}</p>
                                    </td>
                                    <td class="px-3 py-3 tabular-nums">{{ $row['count'] }}</td>
                                    <td class="px-3 py-3 tabular-nums">{{ number_format($row['average'], 1) }}★</td>
                                    <td class="px-3 py-3 tabular-nums {{ $row['negative'] ? 'text-danger-700 font-semibold' : '' }}">{{ $row['negative'] }}</td>
                                    <td class="px-3 py-3">
                                        <x-ui.badge size="xs" :tone="$rep['restricted'] ? 'danger' : ($rep['strikes'] ? 'warning' : 'success')">
                                            {{ $rep['strikes'] }}/{{ $rep['limit'] }}{{ $rep['restricted'] ? ' · restricted' : '' }}
                                        </x-ui.badge>
                                        @if($rep['strikes'])
                                            <p class="text-[11px] text-stone-400 mt-1">{{ $rep['progress'] }}/{{ $rep['offset'] }} positive toward clearing</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <x-ui.button size="sm" variant="neutral" wire:click="$dispatch('moderate-account', { userId: {{ $row['seller']->user_id }}, action: '{{ $rep['restricted'] ? 'lift_selling_restriction' : 'warning' }}' })">
                                            {{ $rep['restricted'] ? 'Lift…' : 'Moderate' }}
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-6 text-center text-sm text-stone-400">No reviews in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endif

        <div class="grid lg:grid-cols-2 gap-5">
            @foreach(['top_products' => ['Best-rated products', 'success'], 'low_products' => ['Products that need attention', 'danger']] as $key => [$title, $tone])
                <x-ui.card :title="$title">
                    @forelse($r[$key] as $row)
                        <div class="flex items-center gap-3 py-2 {{ ! $loop->first ? 'border-t border-stone-100' : '' }}">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-stone-800 truncate">{{ $row['product']->localized_name }}</p>
                                <p class="text-xs text-stone-500">{{ $row['product']->seller?->business_name }} · {{ $row['count'] }} review(s)</p>
                            </div>
                            <x-reviews.stars :rating="$row['average']" />
                            <span class="w-8 text-right text-sm font-bold tabular-nums {{ $tone === 'success' ? 'text-success-700' : 'text-danger-700' }}">{{ number_format($row['average'], 1) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-stone-400">Nothing to show yet.</p>
                    @endforelse
                </x-ui.card>
            @endforeach
        </div>

        <div class="grid lg:grid-cols-2 gap-5">
            @foreach(['positive' => ['What buyers praise', 'success'], 'negative' => ['What buyers complain about', 'danger']] as $key => [$title, $tone])
                <x-ui.card :title="$title">
                    @if($r['keywords'][$key])
                        <div class="flex flex-wrap gap-2">
                            @foreach($r['keywords'][$key] as $kw)
                                <x-ui.badge :tone="$tone">{{ $kw['word'] }} · {{ $kw['count'] }}</x-ui.badge>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-stone-400">Not enough written reviews yet (a word must appear in 2+ reviews).</p>
                    @endif
                </x-ui.card>
            @endforeach
        </div>

        @include('partials.recent-negative-reviews', ['reviews' => $r['recent_negative'], 'loc' => 'en', 'showSeller' => true])
    </div>
    @elseif($tab === 'reviews')
        @if($appeals->isNotEmpty() || $recentAppeals->isNotEmpty())
            {{-- A. Sellers asking to bring back a product hidden by a bad review — first, they need a decision. --}}
    <x-ui.card padding="none" class="overflow-hidden ring-1 ring-warning-200" id="rereview-requests">
        <div class="px-5 py-3 border-b border-stone-100 flex items-center gap-2">
            <h2 class="text-base font-bold text-stone-800 mr-auto">Re-review requests</h2>
            @if($appeals->isNotEmpty())<x-ui.badge tone="warning">{{ $appeals->count() }} waiting</x-ui.badge>@endif
        </div>
        <ul class="divide-y divide-stone-100">
            @forelse($appeals as $appeal)
                @php $fb = $appeal->product ? \App\Services\ProductFeedback::summary($appeal->product) : null; @endphp
                <li class="px-5 py-4" data-appeal="{{ $appeal->id }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-stone-800">{{ $appeal->product?->name_en ?? 'Deleted product' }}</span>
                        <span class="text-xs text-stone-500">· {{ $appeal->product?->seller?->business_name }}</span>
                        @if($appeal->product?->feedback_admin_only)<x-ui.badge tone="danger" size="xs">Hidden again during probation</x-ui.badge>@endif
                        <span class="text-xs text-stone-400 ml-auto">{{ $appeal->created_at->diffForHumans() }}</span>
                    </div>
                    @if($fb && $fb['last_bad'])
                        <p class="text-xs text-stone-600 mt-1">Bad review: <x-reviews.stars :rating="$fb['last_bad']->rating" class="align-[-2px]" /> {{ $fb['last_bad']->body ? '“' . \Illuminate\Support\Str::limit($fb['last_bad']->body, 160) . '”' : '' }}</p>
                    @endif
                    <p class="text-sm text-stone-800 mt-2 bg-stone-50 rounded-xl p-3"><span class="text-xs font-semibold text-stone-500 block mb-0.5">What the seller fixed</span>{{ $appeal->note }}</p>
                    @if($decidingAppealId === $appeal->id)
                        <div class="mt-3 space-y-2">
                            <x-ui.input as="textarea" rows="2" wire:model="appealDecisionNote" label="Note for the seller" placeholder="e.g. Checked the new packaging photos — approved." :error="$errors->first('appealDecisionNote')" />
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button size="sm" variant="success" wire:click="decideAppeal(true)">Restore the product</x-ui.button>
                                <x-ui.button size="sm" variant="danger-soft" wire:click="decideAppeal(false)">Keep it hidden</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" wire:click="$set('decidingAppealId', null)">Cancel</x-ui.button>
                            </div>
                        </div>
                    @else
                        <div class="flex flex-wrap gap-2 mt-3">
                            <x-ui.button size="sm" variant="neutral" wire:click="startAppealDecision({{ $appeal->id }})">Decide…</x-ui.button>
                            @if($appeal->product)<x-ui.button size="sm" variant="ghost" :href="route('products.show', $appeal->product)" target="_blank">Preview product</x-ui.button>@endif
                        </div>
                    @endif
                </li>
            @empty
                <li class="px-5 py-6 text-center text-sm text-stone-400">No requests waiting. Sellers ask here when a bad review hid one of their products.</li>
            @endforelse
        </ul>
        @if($recentAppeals->isNotEmpty())
            <div class="px-5 py-3 border-t border-stone-100 bg-stone-50/60">
                <p class="text-[11px] font-bold uppercase tracking-widest text-stone-400 mb-1">Recently decided</p>
                <ul class="space-y-1 text-xs text-stone-600">
                    @foreach($recentAppeals as $done)
                        <li>{{ $done->status === 'approved' ? '✅' : '✖' }} {{ $done->product?->name_en }} — {{ $done->admin_note }} <span class="text-stone-400">({{ $done->decider?->name ?? 'automatic' }}, {{ $done->decided_at?->format('M j') }})</span></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>
        @endif

        {{-- Moderation --}}
    <x-ui.card padding="none" class="overflow-hidden">
        <div class="flex flex-wrap items-center gap-2 px-5 py-3 border-b border-stone-100">
            <h2 class="w-full sm:w-auto text-base font-bold text-stone-800 sm:mr-auto">All reviews</h2>
            @foreach(['all' => 'All', 'negative' => 'Negative', 'hidden' => 'Hidden'] as $value => $label)
                <button type="button" wire:click="$set('listFilter', '{{ $value }}')"
                        class="min-h-[44px] px-3.5 rounded-xl text-sm font-semibold transition-colors {{ $listFilter === $value ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">{{ $label }}</button>
            @endforeach
            <select wire:model.live="sellerId" aria-label="Seller"
                    class="w-full sm:w-auto min-h-[44px] rounded-xl border border-stone-200 bg-white px-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
                <option value="0">All sellers</option>
                @foreach($sellerOptions as $opt)
                    <option value="{{ $opt->id }}">{{ $opt->business_name }}</option>
                @endforeach
            </select>
            <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search text or product…" aria-label="Search reviews"
                   class="w-full sm:w-56 min-h-[44px] rounded-xl border border-stone-200 px-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-400">
        </div>
        <div class="divide-y divide-stone-100" wire:loading.class="opacity-50" wire:target="listFilter,search,sellerId,gotoPage,nextPage,previousPage">
            @forelse($reviews as $review)
                <div class="px-5 py-4 {{ ! $review->approved ? 'bg-stone-50' : ($review->isNegative() ? 'bg-danger-50/40' : '') }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-reviews.stars :rating="$review->rating" />
                        <span class="text-sm font-semibold text-stone-800">{{ $review->product?->localized_name ?? 'Deleted product' }}</span>
                        <span class="text-xs text-stone-500">· {{ $review->product?->seller?->business_name }}</span>
                        @unless($review->approved)<x-ui.badge size="xs" tone="neutral">Hidden</x-ui.badge>@endunless
                        <span class="text-xs text-stone-400 ml-auto">{{ $review->created_at->format('M j, Y') }}</span>
                    </div>
                    @if($review->body)<p class="text-sm text-stone-700 mt-1.5">{{ $review->body }}</p>@endif
                    <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span class="text-xs text-stone-400">by {{ $review->user?->name ?? 'deleted account' }} · order #{{ $review->order_id }}</span>
                        @if(! $review->approved && $review->moderation_note)
                            <span class="text-xs text-stone-500">· hidden by {{ $review->moderator?->name ?? 'admin' }}: “{{ $review->moderation_note }}”</span>
                        @endif
                        <span class="ml-auto"></span>
                        @if($review->approved)
                            <x-ui.button size="sm" variant="ghost" wire:click="startHide({{ $review->id }})">Hide…</x-ui.button>
                        @else
                            <x-ui.button size="sm" variant="ghost" wire:click="unhide({{ $review->id }})">Show again</x-ui.button>
                        @endif
                    </div>
                    @if($hidingId === $review->id)
                        <form wire:submit="hide" class="mt-3 flex flex-col sm:flex-row gap-2">
                            <x-ui.input wire:model="hideNote" placeholder="Why hide it? e.g. Fake review — buyer is the seller's relative" class="flex-1" />
                            <div class="flex gap-2">
                                <x-ui.button type="submit" target="hide" variant="danger" size="sm">Hide review</x-ui.button>
                                <x-ui.button variant="neutral" size="sm" wire:click="$set('hidingId', null)">Cancel</x-ui.button>
                            </div>
                        </form>
                    @endif
                </div>
            @empty
                <p class="px-5 py-8 text-center text-sm text-stone-400">No reviews match.</p>
            @endforelse
        </div>
        @if($reviews->hasPages())
            <div class="px-5 py-3 border-t border-stone-100">{{ $reviews->links() }}</div>
        @endif
    </x-ui.card>
    @else
        <form wire:submit="saveRules" class="space-y-5">
            <x-ui.card title="Strikes and sanctions">
                <div class="space-y-4">
                <p class="text-sm text-stone-600">A negative review (from a completed order) is a strike. Positive (4–5★) reviews received after it clear strikes. When unresolved strikes reach the limit, the sanction below is applied automatically and you and the seller are told. These numbers also appear in the Seller Terms and Conditions.</p>
                <div class="grid sm:grid-cols-3 gap-4">
                <x-ui.input as="select" wire:model="negativeMax" label="A negative review is" :error="$errors->first('negativeMax')">
                    <option value="1">1★ only</option>
                    <option value="2">1–2★ (panel rule)</option>
                    <option value="3">1–3★</option>
                </x-ui.input>
                <x-ui.input type="number" min="5" max="10" wire:model="offsetReviews" label="Positive reviews that clear one strike" hint="5 to 10" :error="$errors->first('offsetReviews')" />
                <x-ui.input type="number" min="1" max="10" wire:model="strikeLimit" label="Strikes before a sanction" hint="Panel rule: 3" :error="$errors->first('strikeLimit')" />
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                <x-ui.input as="select" wire:model="firstSanction" label="At the limit — first time" :error="$errors->first('firstSanction')">
                    @foreach(\App\Services\SellerReputation::SANCTIONS as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-ui.input>
                <x-ui.input as="select" wire:model="repeatSanction" label="At the limit — every later time" :error="$errors->first('repeatSanction')">
                    @foreach(\App\Services\SellerReputation::SANCTIONS as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </x-ui.input>
                <x-ui.input type="number" min="1" max="90" wire:model="suspendDays" label="Suspension length (days)" hint="1 to 90" :error="$errors->first('suspendDays')" />
            </div>
                </div>
            </x-ui.card>

            {{-- What a bad review does to the product (ProductFeedback) --}}
            <x-ui.card title="When a product gets a negative review">
                <div class="space-y-3">
                <div class="grid sm:grid-cols-3 gap-4">
                    <x-ui.input as="select" wire:model.live="feedbackMode" label="What happens to the product" :error="$errors->first('feedbackMode')">
                        @foreach(\App\Services\ProductFeedback::MODES as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.input>
                    @if($feedbackMode === 'hide')
                        <x-ui.input type="number" min="0" max="30" wire:model="autoReturnDays" label="Return on probation after (days)"
                                    hint="0 = off (only good reviews or your approval bring it back)" :error="$errors->first('autoReturnDays')" />
                    @endif
                    <x-ui.input type="number" min="1" max="10" wire:model="restoreReviews" label="Good reviews that outweigh one bad review" hint="1 to 10" :error="$errors->first('restoreReviews')" />
                </div>
                <p class="text-xs text-stone-500">
                    @if($feedbackMode === 'hide')
                        <strong>Hide:</strong> the product leaves the storefront. It comes back when good reviews outweigh the bad one, when you approve the seller's <em>re-review request</em> (Reviews tab), or — if a number of days is set — by itself after that many days, <em>on probation</em> for as many days again. A new negative review during probation hides it until you decide.
                    @else
                        <strong>Warn:</strong> the product stays on sale with a <em>"Recent bad review"</em> warning and is listed after the others, until good reviews outweigh the bad one. Saving this moves products that are hidden now back on sale with the warning.
                    @endif
                    You can always hide a fake or abusive review — it then stops counting.
                </p>
            </div>
            </x-ui.card>

            <div class="sticky bottom-0 z-10 -mx-1 px-1 py-3 bg-stone-50/90 backdrop-blur-sm flex items-center gap-3">
                <x-ui.button type="submit" target="saveRules">Save rules</x-ui.button>
                <span class="text-xs text-stone-500">Changes also update the Seller Terms and Conditions.</span>
            </div>
        </form>
    @endif
    </div>

    <livewire:admin-moderate-account />
</div>
