<?php

namespace App\Livewire;

use App\Models\Review;
use App\Services\ReviewAnalytics;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The seller's Reviews dashboard (/seller/reviews): rating summary, trend,
 * best/worst products, what buyers praise or complain about, the seller's
 * reputation (strikes), and every review of their products.
 */
class SellerReviews extends Component
{
    use WithPagination;

    #[Url(except: '90d')]
    public string $range = '90d';

    /** 0 = all ratings, else 1–5. */
    #[Url(except: 0)]
    public int $stars = 0;

    public function setRange(string $range): void
    {
        $this->range = in_array($range, ReviewAnalytics::RANGES, true) ? $range : '90d';
    }

    public function updatedStars(): void
    {
        $this->resetPage();
    }

    // "Request re-review" for a product hidden by a bad review (ProductFeedback, A).
    public ?int $appealProductId = null;
    public string $appealNote = '';

    public function startAppeal(int $productId): void
    {
        $this->resetErrorBag();
        $this->appealProductId = $productId;
        $this->appealNote = '';
    }

    public function cancelAppeal(): void
    {
        $this->appealProductId = null;
        $this->appealNote = '';
    }

    public function sendAppeal(): void
    {
        $this->validate(['appealNote' => 'required|string|min:15|max:1000'], [
            'appealNote.required' => __('reputation.appeal_note_required'),
            'appealNote.min' => __('reputation.appeal_note_required'),
        ]);

        $product = \App\Models\Product::where('seller_id', Auth::user()->seller->id)->findOrFail($this->appealProductId);

        try {
            \App\Services\ProductFeedback::requestReReview($product, Auth::user(), $this->appealNote);
        } catch (\InvalidArgumentException $e) {
            $this->addError('appealNote', $e->getMessage());

            return;
        }

        $this->cancelAppeal();
        $this->dispatch('toast', message: __('reputation.appeal_sent'), type: 'success');
    }

    public function render()
    {
        $seller = Auth::user()->seller;

        $reviews = Review::with(['product' => fn ($q) => $q->withTrashed(), 'user:id,name'])
            ->where('approved', true)
            ->whereHas('product', fn ($q) => $q->withTrashed()->where('seller_id', $seller->id))
            ->when($this->stars >= 1 && $this->stars <= 5, fn ($q) => $q->where('rating', $this->stars))
            ->latest()
            ->paginate(10);

        $hidden = \App\Models\Product::where('seller_id', $seller->id)
            ->whereNotNull('feedback_hidden_at')
            ->orderByDesc('feedback_hidden_at')
            ->get()
            ->map(fn ($p) => [
                'product' => $p,
                'feedback' => \App\Services\ProductFeedback::summary($p),
                'appeal' => \App\Models\ProductFeedbackAppeal::where('product_id', $p->id)->latest('id')->first(),
            ]);

        $flagged = \App\Models\Product::where('seller_id', $seller->id)
            ->whereNotNull('feedback_flagged_at')
            ->orderByDesc('feedback_flagged_at')
            ->get()
            ->map(fn ($p) => ['product' => $p, 'feedback' => \App\Services\ProductFeedback::summary($p)]);

        return view('livewire.seller-reviews', [
            'seller' => $seller,
            'hidden' => $hidden,
            'flagged' => $flagged,
            'autoReturnDays' => \App\Services\ProductFeedback::autoReturnDays(),
            'r' => (new ReviewAnalytics($seller, $this->range))->report(),
            'reviews' => $reviews,
        ]);
    }
}
