<?php

namespace App\Livewire;

use App\Models\Review;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Services\AuditService;
use App\Services\ReviewAnalytics;
use App\Services\SellerReputation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Admin → Reviews: the Review Analytics dashboard for the whole marketplace
 * (or one seller), sellers ranked by reputation strikes, review moderation
 * (hide fake/abusive reviews — they then stop counting toward ratings and
 * strikes), and the seller-reputation rule settings.
 */
class AdminReviews extends Component
{
    use WithPagination;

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
        ], [
            'offsetReviews.between' => 'Choose between 5 and 10 positive reviews per strike.',
        ]);

        SiteSetting::current()->update([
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
        $this->dispatch('toast', message: 'Reputation rules saved. They apply from the next review.', type: 'success');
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

    public function render()
    {
        $seller = $this->sellerId ? Seller::with('user')->find($this->sellerId) : null;
        $term = trim($this->search) !== '' ? '%' . mb_strtolower(trim($this->search)) . '%' : null;

        $reviews = Review::with(['product' => fn ($q) => $q->withTrashed()->with('seller:id,business_name'), 'user:id,name', 'moderator:id,name'])
            ->when($seller, fn ($q) => $q->whereHas('product', fn ($p) => $p->withTrashed()->where('seller_id', $seller->id)))
            ->when($this->listFilter === 'negative', fn ($q) => $q->where('approved', true)->where('rating', '<=', 2))
            ->when($this->listFilter === 'hidden', fn ($q) => $q->where('approved', false))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(body) LIKE ?', [$term])
                ->orWhereHas('product', fn ($p) => $p->withTrashed()->whereRaw('LOWER(name_en) LIKE ?', [$term])->orWhereRaw('LOWER(name_bisaya) LIKE ?', [$term]))))
            ->latest()
            ->paginate(15);

        return view('livewire.admin-reviews', [
            'r' => (new ReviewAnalytics($seller, $this->range))->report(),
            'seller' => $seller,
            'sellerOptions' => Seller::whereNotNull('business_name')->orderBy('business_name')->get(['id', 'business_name']),
            'reviews' => $reviews,
        ]);
    }
}
