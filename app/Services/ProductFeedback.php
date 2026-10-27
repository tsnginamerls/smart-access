<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Review;
use App\Models\SiteSetting;

/**
 * Bad feedback removes a product; only good feedback brings it back.
 *
 *   - A 1–2★ review hides the product from buyers right away
 *     (products.feedback_hidden_at; Product::scopeListed() leaves it out).
 *   - Every bad review must be outweighed by N good (4–5★) reviews received
 *     *after* it (N = site_settings.feedback_restore_reviews, 1–10). Once no
 *     bad review is left un-answered, the product comes back by itself.
 *     A buyer editing their bad review into a good one counts too.
 *   - Nobody can switch it back on by hand — not the seller (editing the
 *     listing changes nothing) and not the admin. The admin can only hide a
 *     review that is fake or abusive; it then stops counting either way.
 *   - 3★ is neutral. Only approved (visible) reviews count, and every review
 *     comes from a completed order (OrderItemReview / Api\ReviewController).
 *
 * This is per product; SellerReputation applies the panel's strike rule to
 * the seller as a whole, from the same reviews.
 */
class ProductFeedback
{
    public static function restoreCount(): int
    {
        return max(1, min(10, (int) (SiteSetting::current()->feedback_restore_reviews ?: 1)));
    }

    /**
     * @return array{unanswered: int, progress: int, needed: int, restore: int, bad: int, good: int, last_bad: ?Review}
     *         unanswered = bad reviews not yet outweighed; needed = good reviews still to come
     */
    public static function summary(Product $product): array
    {
        $restore = self::restoreCount();
        $reviews = Review::where('product_id', $product->id)
            ->where('approved', true)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'rating', 'body', 'created_at']);

        $unanswered = $progress = $bad = $good = 0;
        $lastBad = null;

        foreach ($reviews as $review) {
            if ($review->rating <= SellerReputation::NEGATIVE_MAX_STARS) {
                $bad++;
                $unanswered++;
                $lastBad = $review;
            } elseif ($review->rating >= SellerReputation::POSITIVE_MIN_STARS) {
                $good++;
                if ($unanswered > 0 && ++$progress >= $restore) {
                    $unanswered--;
                    $progress = 0;
                }
            }
        }

        if ($unanswered === 0) {
            $progress = 0;
        }

        return [
            'unanswered' => $unanswered,
            'progress' => $progress,
            'needed' => $unanswered > 0 ? ($unanswered * $restore) - $progress : 0,
            'restore' => $restore,
            'bad' => $bad,
            'good' => $good,
            'last_bad' => $lastBad,
        ];
    }

    /** Hides or restores the product to match its reviews; tells the seller when that changes. */
    public static function evaluate(Product $product): void
    {
        $summary = self::summary($product);
        $hidden = $product->feedback_hidden_at !== null;
        $seller = $product->seller?->user;

        if ($summary['unanswered'] > 0 && ! $hidden) {
            $product->forceFill(['feedback_hidden_at' => now()])->saveQuietly();

            AuditService::log(
                'product.hidden_by_feedback',
                "Product \"{$product->name_en}\" (#{$product->id}) hidden automatically after a {$summary['last_bad']?->rating}★ review",
                $product,
                ['product_id' => $product->id, 'needed' => $summary['needed']]
            );

            if ($seller) {
                app(UserNotifier::class)->notify($seller, 'product_hidden_bad_review', [
                    'product' => $product->localized_name,
                    'stars' => (string) ($summary['last_bad']?->rating ?? ''),
                    'needed' => (string) $summary['needed'],
                ], ['url' => route('seller.reviews'), 'cta' => 'cta_my_reviews']);
            }

            return;
        }

        if ($summary['unanswered'] === 0 && $hidden) {
            $product->forceFill(['feedback_hidden_at' => null])->saveQuietly();

            AuditService::log(
                'product.restored_by_feedback',
                "Product \"{$product->name_en}\" (#{$product->id}) visible again — good reviews outweighed the bad one(s)",
                $product,
                ['product_id' => $product->id]
            );

            if ($seller) {
                app(UserNotifier::class)->notify($seller, 'product_restored_good_review', [
                    'product' => $product->localized_name,
                ], ['url' => route('products.show', $product), 'cta' => 'cta_view_product']);
            }
        }
    }

    /** Review::saved / deleted hook. */
    public static function reviewChanged(Review $review): void
    {
        $product = Product::withTrashed()->with('seller.user')->find($review->product_id);
        if ($product && ! $product->trashed()) {
            self::evaluate($product);
        }
    }
}
