<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['product_id', 'user_id', 'order_id', 'rating', 'body', 'approved'];

    protected function casts(): array
    {
        return ['approved' => 'boolean', 'moderated_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Seller reputation (panel revision): a new negative review is a
        // strike; positive reviews offset strikes. See SellerReputation.
        // A bad review hides the product until good feedback outweighs it
        // (ProductFeedback); the same reviews feed the seller's strikes.
        static::saved(function (Review $review) {
            \App\Services\ProductFeedback::reviewChanged($review);
            \App\Services\SellerReputation::reviewSaved($review);
        });
        static::deleted(fn (Review $review) => \App\Services\ProductFeedback::reviewChanged($review));
    }

    public function isNegative(): bool
    {
        return $this->rating <= \App\Services\SellerReputation::NEGATIVE_MAX_STARS;
    }

    public function isPositive(): bool
    {
        return $this->rating >= \App\Services\SellerReputation::POSITIVE_MIN_STARS;
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
