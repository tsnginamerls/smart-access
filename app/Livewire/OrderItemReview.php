<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Rate one product of one of the buyer's completed orders, TikTok-Shop
 * style: tap the stars for a quick rating, or "Write review" for stars +
 * text. Used in My Orders' "To Review" tab and on the order page.
 *
 * One review per product per order (the reviews table's unique
 * [product_id, user_id, order_id]); saving again edits it. Only the
 * buyer's own completed orders, and only products in that order.
 */
class OrderItemReview extends Component
{
    #[Locked]
    public int $orderId;

    #[Locked]
    public int $productId;

    public int $rating = 0;
    public string $body = '';
    public bool $showModal = false;
    public bool $reviewed = false;

    public function mount(int $orderId, int $productId): void
    {
        $this->orderId = $orderId;
        $this->productId = $productId;

        $review = $this->existingReview();
        if ($review) {
            $this->rating = (int) $review->rating;
            $this->body = (string) $review->body;
            $this->reviewed = true;
        }
    }

    public function quickRate(int $stars): void
    {
        $this->rating = $stars;
        $this->store(keepBody: true);
    }

    public function openModal(): void
    {
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate(
            ['rating' => 'required|integer|between:1,5', 'body' => 'nullable|string|max:1000'],
            ['rating.between' => __('reviews.rating_required'), 'rating.required' => __('reviews.rating_required')],
        );

        if ($this->store(keepBody: false)) {
            $this->showModal = false;
        }
    }

    private function store(bool $keepBody): bool
    {
        if ($this->rating < 1 || $this->rating > 5) {
            $this->addError('rating', __('reviews.rating_required'));
            return false;
        }

        if (! $this->order()) {
            $this->dispatch('toast', message: __('reviews.not_allowed'), type: 'error');
            return false;
        }

        $values = ['rating' => $this->rating];
        if (! $keepBody) {
            $values['body'] = trim($this->body) !== '' ? trim($this->body) : null;
        }

        Review::updateOrCreate(
            ['product_id' => $this->productId, 'user_id' => Auth::id(), 'order_id' => $this->orderId],
            $values,
        );

        $this->reviewed = true;
        $this->dispatch('toast', message: __('reviews.thanks'), type: 'success');
        $this->dispatch('review-saved');

        return true;
    }

    /** The buyer's own completed order that contains this product, else null. */
    private function order(): ?Order
    {
        return Order::whereKey($this->orderId)
            ->where('buyer_id', Auth::id())
            ->where('status', 'completed')
            ->whereHas('items', fn ($q) => $q->where('product_id', $this->productId))
            ->first();
    }

    private function existingReview(): ?Review
    {
        return Review::where('product_id', $this->productId)
            ->where('user_id', Auth::id())
            ->where('order_id', $this->orderId)
            ->first();
    }

    public function render()
    {
        return view('livewire.order-item-review');
    }
}
