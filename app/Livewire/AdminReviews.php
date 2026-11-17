<?php

namespace App\Livewire;

use App\Models\Review;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use App\Models\ProductFeedbackAppeal;
use App\Services\ProductFeedback;
use App\Services\ReviewAnalytics;
use App\Services\SellerReputation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Reviews, in three tabs ($tab, URL-bound):
 *   overview — the Review Analytics dashboard for the whole marketplace (or
 *              one seller) and sellers ranked by reputation strikes;
 *   reviews  — sellers' re-review requests (first: they need a decision) and
 *              review moderation (hide fake/abusive reviews — they then stop
 *              counting toward ratings and strikes);
 *   rules    — the seller-reputation and bad-review settings.
 */
class AdminReviews extends Component
{
    use WithPagination;

    public const TABS = ['overview', 'reviews', 'rules'];

    #[Url(except: 'overview')]
    public string $tab = 'overview';

    #[Url(except: '90d')]
    public string $range = '90d';

    #[Url(except: 0)]
    public int $sellerId = 0;

    /** all | negative | hidden */
    #[Url(except: 'all')]
    public string $listFilter = 'all';

    public string $search = '';

    public ?int $hidingId = null;
    public string $hideNote = '';

    public int $offsetReviews = 5;
    public int $strikeLimit = 3;
    public int $restoreReviews = 1;
    // What a bad review does to a product (ProductFeedback): hide | warn, and the probation wait.
    public string $feedbackMode = 'hide';
    public int $autoReturnDays = 7;

    // Deciding a seller's re-review request.
    public ?int $decidingAppealId = null;
    public string $appealDecisionNote = '';
    public int $negativeMax = 2;
    public string $firstSanction = 'warn';
    public string $repeatSanction = 'suspend';
    public int $suspendDays = 7;

    public function mount(): void
    {
        $settings = SiteSetting::current();
        $this->offsetReviews = (int) ($settings->reputation_offset_reviews ?: 5);
        $this->strikeLimit = (int) ($settings->reputation_strike_limit ?: 3);
        $this->restoreReviews = \App\Services\ProductFeedback::restoreCount();
        $this->negativeMax = SellerReputation::negativeMax();
        $this->feedbackMode = ProductFeedback::mode();
        $this->autoReturnDays = ProductFeedback::autoReturnDays();
        $this->firstSanction = $settings->reputation_first_sanction ?: 'warn';
        $this->repeatSanction = $settings->reputation_repeat_sanction ?: 'suspend';
        $this->suspendDays = (int) ($settings->reputation_suspend_days ?: 7);
    }

    public function setRange(string $range): void
    {
        $this->range = in_array($range, ReviewAnalytics::RANGES, true) ? $range : '90d';
    }

    public function updated($property): void
    {
        if (in_array($property, ['sellerId', 'listFilter', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function saveRules(): void
    {
        $this->validate([
            'offsetReviews' => 'required|integer|between:5,10',
            'strikeLimit' => 'required|integer|between:1,10',
            'restoreReviews' => 'required|integer|between:1,10',
            'negativeMax' => 'required|integer|between:1,3',
            'firstSanction' => 'required|in:' . implode(',', array_keys(SellerReputation::SANCTIONS)),
            'repeatSanction' => 'required|in:' . implode(',', array_keys(SellerReputation::SANCTIONS)),
            'suspendDays' => 'required|integer|between:1,90',
            'feedbackMode' => 'required|in:' . implode(',', array_keys(ProductFeedback::MODES)),
            'autoReturnDays' => 'required|integer|between:0,30',
        ], [
            'offsetReviews.between' => 'Choose between 5 and 10 positive reviews per strike.',
        ]);

        $modeChanged = $this->feedbackMode !== ProductFeedback::mode();

        SiteSetting::current()->update([
            'feedback_mode' => $this->feedbackMode,
            'feedback_auto_return_days' => $this->autoReturnDays,
            'reputation_offset_reviews' => $this->offsetReviews,
            'reputation_strike_limit' => $this->strikeLimit,
            'feedback_restore_reviews' => $this->restoreReviews,
            'reputation_negative_max_rating' => $this->negativeMax,
            'reputation_first_sanction' => $this->firstSanction,
            'reputation_repeat_sanction' => $this->repeatSanction,
            'reputation_suspend_days' => $this->suspendDays,
        ]);

        $first = SellerReputation::SANCTIONS[$this->firstSanction];
        $repeat = SellerReputation::SANCTIONS[$this->repeatSanction];
        AuditService::log('settings.reputation', "Seller reputation rule set: 1–{$this->negativeMax}★ is negative; {$this->offsetReviews} positive reviews clear a strike; at {$this->strikeLimit} strikes: {$first} first, then {$repeat} (suspension {$this->suspendDays} days); a product hidden by a bad review needs {$this->restoreReviews} good review(s) per bad one");
        AuditService::log('settings.bad_review_rule', 'Bad-review rule: ' . ProductFeedback::MODES[$this->feedbackMode] . ($this->feedbackMode === 'hide' ? '; returns on probation after ' . ($this->autoReturnDays ?: 'never (off)') . ($this->autoReturnDays ? ' days' : '') : ''));

        // Switching hide ↔ warn re-applies the rule to products already affected.
        $moved = $modeChanged ? ProductFeedback::reapplyMode() : 0;

        $this->dispatch('toast', message: 'Reputation rules saved. They apply from the next review.' . ($moved ? " {$moved} product(s) updated to the new bad-review rule." : ''), type: 'success');
    }

    public function startAppealDecision(int $appealId): void
    {
        $this->resetErrorBag('appealDecisionNote');
        $this->decidingAppealId = $appealId;
        $this->appealDecisionNote = '';
    }

    /** Approve (restore the product) or reject a seller's re-review request — with a note the seller reads. */
    public function decideAppeal(bool $approve): void
    {
        $this->validate(['appealDecisionNote' => 'required|string|min:10|max:500'], [
            'appealDecisionNote.required' => 'Write a short note for the seller (at least 10 characters).',
            'appealDecisionNote.min' => 'Write a short note for the seller (at least 10 characters).',
        ]);

        $appeal = ProductFeedbackAppeal::findOrFail($this->decidingAppealId);
        try {
            ProductFeedback::decideAppeal($appeal, $approve, $this->appealDecisionNote, Auth::user());
        } catch (\InvalidArgumentException $e) {
            $this->addError('appealDecisionNote', $e->getMessage());

            return;
        }

        $this->decidingAppealId = null;
        $this->dispatch('toast', message: $approve ? 'Product restored — the seller was told.' : 'Request rejected — the seller was told why.', type: $approve ? 'success' : 'warning');
    }

    public function startHide(int $reviewId): void
    {
        $this->hidingId = $reviewId;
        $this->hideNote = '';
        $this->resetErrorBag('hideNote');
    }

    /** Hides a review (fake, abusive, unrelated) — it stops counting everywhere. */
    public function hide(): void
    {
        $this->validate(['hideNote' => 'required|string|min:5|max:255'], ['hideNote.required' => 'Say why the review is hidden.']);

        $review = Review::with('product')->findOrFail($this->hidingId);
        $review->forceFill([
            'approved' => false,
            'moderated_by' => Auth::id(),
            'moderated_at' => now(),
            'moderation_note' => $this->hideNote,
        ])->save();

        AuditService::log('review.hidden', "Admin hid a {$review->rating}★ review of \"{$review->product?->name_en}\": {$this->hideNote}", $review);

        $this->hidingId = null;
        $this->dispatch('toast', message: 'Review hidden.', type: 'warning');
    }

    public function unhide(int $reviewId): void
    {
        $review = Review::with('product')->findOrFail($reviewId);
        $review->forceFill(['approved' => true, 'moderated_by' => Auth::id(), 'moderated_at' => now(), 'moderation_note' => null])->save();

        AuditService::log('review.restored', "Admin restored a {$review->rating}★ review of \"{$review->product?->name_en}\"", $review);
        $this->dispatch('toast', message: 'Review visible again.', type: 'success');
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'overview';
        }
        $this->hidingId = null;
        $this->decidingAppealId = null;
    }

    public function render()
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'overview';
        }

        $seller = $this->sellerId ? Seller::with('user')->find($this->sellerId) : null;
        $term = trim($this->search) !== '' ? '%' . mb_strtolower(trim($this->search)) . '%' : null;

        $reviews = $this->tab !== 'reviews' ? null : Review::with(['product' => fn ($q) => $q->withTrashed()->with('seller:id,business_name'), 'user:id,name', 'moderator:id,name'])
            ->when($seller, fn ($q) => $q->whereHas('product', fn ($p) => $p->withTrashed()->where('seller_id', $seller->id)))
            ->when($this->listFilter === 'negative', fn ($q) => $q->where('approved', true)->where('rating', '<=', 2))
            ->when($this->listFilter === 'hidden', fn ($q) => $q->where('approved', false))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(body) LIKE ?', [$term])
                ->orWhereHas('product', fn ($p) => $p->withTrashed()->whereRaw('LOWER(name_en) LIKE ?', [$term])->orWhereRaw('LOWER(name_bisaya) LIKE ?', [$term]))))
            ->latest()
            ->paginate(15);

        return view('livewire.admin-reviews', [
            // Only the open tab's data is loaded.
            'r' => $this->tab === 'overview' ? (new ReviewAnalytics($seller, $this->range))->report() : null,
            'seller' => $seller,
            'sellerOptions' => Seller::whereNotNull('business_name')->orderBy('business_name')->get(['id', 'business_name']),
            'reviews' => $reviews,
            'appeals' => ProductFeedbackAppeal::with(['product.seller', 'product' => fn ($q) => $q->withTrashed()])
                ->where('status', 'pending')->oldest()->get(),
            'recentAppeals' => $this->tab !== 'reviews' ? collect() : ProductFeedbackAppeal::with(['product' => fn ($q) => $q->withTrashed(), 'decider:id,name'])
                ->where('status', '!=', 'pending')->latest('decided_at')->take(5)->get(),
        ]);
    }
}
