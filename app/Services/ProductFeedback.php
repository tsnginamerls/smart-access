<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductFeedbackAppeal;
use App\Models\Review;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * What a bad review does to a product — chosen on Admin → Reviews.
 *
 *   Mode "hide" (default): a negative review (SellerReputation::negativeMax())
 *     hides the product from buyers (products.feedback_hidden_at;
 *     Product::scopeListed() leaves it out). It comes back when:
 *       - good feedback outweighs it: every bad review answered by N good
 *         (4–5★) reviews received after it (N = feedback_restore_reviews,
 *         1–10), or the buyer edits the bad review into a good one;
 *       - A. the admin approves the seller's re-review request
 *         (requestReReview / decideAppeal);
 *       - B. the waiting period ends (feedback_auto_return_days, 0 = off):
 *         it returns on probation for the same number of days. A bad review
 *         during probation hides it again with feedback_admin_only — then
 *         only the admin can bring it back (or good reviews).
 *   Mode "warn" (C): a bad review does not hide the product. It stays on the
 *     storefront with a warning (products.feedback_flagged_at) and is ranked
 *     after the others (ProductGrid) until good feedback outweighs it.
 *
 * Bad reviews from before products.feedback_cleared_at (set when the admin
 * restores the product or probation starts) no longer count. The admin can
 * also hide a fake or abusive review; it then stops counting either way.
 * 3★ is neutral; only approved reviews from completed orders count.
 * This is per product; SellerReputation applies the strike rule to the
 * seller as a whole, from the same reviews.
 */
class ProductFeedback
{
    public const MODES = ['hide' => 'Hide the product', 'warn' => 'Keep it visible with a warning'];

    public static function restoreCount(): int
    {
        return max(1, min(10, (int) (SiteSetting::current()->feedback_restore_reviews ?: 1)));
    }

    public static function mode(): string
    {
        $mode = (string) (SiteSetting::current()->feedback_mode ?? 'hide');

        return array_key_exists($mode, self::MODES) ? $mode : 'hide';
    }

    /** Days a hidden product waits before returning on probation (0 = never by itself). */
    public static function autoReturnDays(): int
    {
        return max(0, min(30, (int) (SiteSetting::current()->feedback_auto_return_days ?? 0)));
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
            ->when($product->feedback_cleared_at, fn ($q) => $q->where('created_at', '>=', $product->feedback_cleared_at))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'rating', 'body', 'created_at']);

        $unanswered = $progress = $bad = $good = 0;
        $lastBad = null;

        foreach ($reviews as $review) {
            if ($review->rating <= SellerReputation::negativeMax()) {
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

    /** Hides, flags or restores the product to match its reviews; tells the seller when that changes. */
    public static function evaluate(Product $product, bool $notify = true): void
    {
        $summary = self::summary($product);
        $seller = $notify ? $product->seller?->user : null;
        $hasBad = $summary['unanswered'] > 0;

        if (self::mode() === 'warn') {
            // C: never hidden by a review — flagged and ranked lower instead.
            if ($hasBad && ! $product->feedback_flagged_at) {
                $product->forceFill(['feedback_flagged_at' => now(), 'feedback_hidden_at' => null, 'feedback_admin_only' => false])->saveQuietly();
                AuditService::log('product.flagged_by_feedback', "Product \"{$product->name_en}\" (#{$product->id}) marked with a bad-review warning after a {$summary['last_bad']?->rating}★ review", $product, ['product_id' => $product->id]);
                if ($seller) {
                    app(UserNotifier::class)->notify($seller, 'product_flagged_bad_review', [
                        'product' => $product->localized_name,
                        'stars' => (string) ($summary['last_bad']?->rating ?? ''),
                        'needed' => (string) $summary['needed'],
                    ], ['url' => route('seller.reviews'), 'cta' => 'cta_my_reviews']);
                }
            } elseif (! $hasBad && ($product->feedback_flagged_at || $product->feedback_hidden_at)) {
                $product->forceFill(['feedback_flagged_at' => null, 'feedback_hidden_at' => null, 'feedback_admin_only' => false])->saveQuietly();
                AuditService::log('product.flag_cleared_by_feedback', "Product \"{$product->name_en}\" (#{$product->id}) warning cleared — good reviews outweighed the bad one(s)", $product, ['product_id' => $product->id]);
            }

            return;
        }

        $hidden = $product->feedback_hidden_at !== null;

        if ($hasBad && ! $hidden) {
            // A bad review during probation: hidden again, and only the admin can restore it.
            $onProbation = $product->feedback_probation_until && $product->feedback_probation_until->isFuture();
            $product->forceFill([
                'feedback_hidden_at' => now(),
                'feedback_flagged_at' => null,
                'feedback_admin_only' => $onProbation,
                'feedback_probation_until' => null,
            ])->saveQuietly();

            AuditService::log(
                'product.hidden_by_feedback',
                "Product \"{$product->name_en}\" (#{$product->id}) hidden automatically after a {$summary['last_bad']?->rating}★ review" . ($onProbation ? ' during probation — admin review needed' : ''),
                $product,
                ['product_id' => $product->id, 'needed' => $summary['needed'], 'admin_only' => $onProbation]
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

        if (! $hasBad && ($hidden || $product->feedback_flagged_at)) {
            $product->forceFill(['feedback_hidden_at' => null, 'feedback_flagged_at' => null, 'feedback_admin_only' => false])->saveQuietly();
            self::closePendingAppeals($product, 'The product came back after good reviews.');

            AuditService::log(
                'product.restored_by_feedback',
                "Product \"{$product->name_en}\" (#{$product->id}) visible again — good reviews outweighed the bad one(s)",
                $product,
                ['product_id' => $product->id]
            );

            if ($seller && $hidden) {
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

    // ── A. Re-review request ────────────────────────────────────────────

    public static function pendingAppeal(Product $product): ?ProductFeedbackAppeal
    {
        return ProductFeedbackAppeal::where('product_id', $product->id)->where('status', 'pending')->latest('id')->first();
    }

    /** The seller asks the admin to bring a hidden product back, saying what they fixed. */
    public static function requestReReview(Product $product, User $sellerUser, string $note): ProductFeedbackAppeal
    {
        if ($product->seller?->user_id !== $sellerUser->id) {
            throw new InvalidArgumentException('Not your product.');
        }
        if (! $product->feedback_hidden_at) {
            throw new InvalidArgumentException(__('reputation.appeal_not_hidden'));
        }
        if (self::pendingAppeal($product)) {
            throw new InvalidArgumentException(__('reputation.appeal_already_pending'));
        }

        $appeal = ProductFeedbackAppeal::create([
            'product_id' => $product->id,
            'seller_id' => $product->seller_id,
            'note' => trim($note),
            'status' => 'pending',
        ]);

        AuditService::log('product.rereview_requested', "Seller asked to bring back \"{$product->name_en}\" (#{$product->id}) after a bad review: {$appeal->note}", $product, ['appeal_id' => $appeal->id]);

        User::where('role', 'admin')->get()->each(fn (User $admin) => app(UserNotifier::class)->notify($admin, 'rereview_requested_admin', [
            'product' => $product->name_en,
            'seller' => $product->seller?->business_name ?? $sellerUser->name,
        ], ['url' => route('admin.reviews'), 'cta' => 'cta_review_seller']));

        return $appeal;
    }

    /** The admin's decision on a re-review request (A). Approving restores the product, on probation when B is on. */
    public static function decideAppeal(ProductFeedbackAppeal $appeal, bool $approve, string $adminNote, User $admin): void
    {
        if ($appeal->status !== 'pending') {
            throw new InvalidArgumentException('This request was already decided.');
        }

        DB::transaction(function () use ($appeal, $approve, $adminNote, $admin) {
            $appeal->update([
                'status' => $approve ? 'approved' : 'rejected',
                'admin_note' => trim($adminNote),
                'decided_by' => $admin->id,
                'decided_at' => now(),
            ]);

            $product = $appeal->product;
            if ($approve && $product) {
                self::restore($product, probation: true);
            }

            AuditService::log(
                $approve ? 'product.rereview_approved' : 'product.rereview_rejected',
                "Admin {$admin->name} " . ($approve ? 'restored' : 'kept hidden') . " \"{$product?->name_en}\" (#{$appeal->product_id}): {$appeal->admin_note}",
                $product,
                ['appeal_id' => $appeal->id]
            );

            $sellerUser = $product?->seller?->user;
            if ($sellerUser) {
                app(UserNotifier::class)->notify($sellerUser, $approve ? 'rereview_approved' : 'rereview_rejected', [
                    'product' => $product->localized_name,
                    'note' => $appeal->admin_note,
                ], ['url' => route('seller.reviews'), 'cta' => 'cta_my_reviews']);
            }
        });
    }

    // ── B. Waiting period, then probation ───────────────────────────────

    /**
     * Products hidden for at least autoReturnDays() (and not locked to the
     * admin) come back on probation. Run by the scheduler
     * (products:feedback-auto-return). Returns how many came back.
     */
    public static function autoReturnDue(): int
    {
        $days = self::autoReturnDays();
        if ($days === 0 || self::mode() !== 'hide') {
            return 0;
        }

        $count = 0;
        Product::with('seller.user')
            ->whereNotNull('feedback_hidden_at')
            ->where('feedback_admin_only', false)
            ->where('feedback_hidden_at', '<=', now()->subDays($days))
            ->each(function (Product $product) use (&$count, $days) {
                self::restore($product, probation: true);
                self::closePendingAppeals($product, "The product came back on probation after {$days} days.");
                AuditService::log('product.returned_on_probation', "Product \"{$product->name_en}\" (#{$product->id}) back on probation after {$days} days hidden", $product, ['product_id' => $product->id]);

                if ($seller = $product->seller?->user) {
                    app(UserNotifier::class)->notify($seller, 'product_back_on_probation', [
                        'product' => $product->localized_name,
                        'days' => (string) $days,
                    ], ['url' => route('products.show', $product), 'cta' => 'cta_view_product']);
                }
                $count++;
            });

        return $count;
    }

    /** Brings a product back: earlier bad reviews stop counting; on probation for autoReturnDays() when that's on. */
    private static function restore(Product $product, bool $probation): void
    {
        $days = self::autoReturnDays();
        $product->forceFill([
            'feedback_hidden_at' => null,
            'feedback_flagged_at' => null,
            'feedback_admin_only' => false,
            'feedback_cleared_at' => now(),
            'feedback_probation_until' => $probation && $days > 0 ? now()->addDays($days) : null,
        ])->saveQuietly();
    }

    private static function closePendingAppeals(Product $product, string $note): void
    {
        ProductFeedbackAppeal::where('product_id', $product->id)->where('status', 'pending')
            ->update(['status' => 'approved', 'admin_note' => $note, 'decided_at' => now()]);
    }

    // ── Switching mode (Admin → Reviews) ────────────────────────────────

    /** Re-applies the rule to every product currently hidden or flagged, without notifying anyone. */
    public static function reapplyMode(): int
    {
        $count = 0;
        Product::with('seller.user')
            ->where(fn ($q) => $q->whereNotNull('feedback_hidden_at')->orWhereNotNull('feedback_flagged_at'))
            ->each(function (Product $product) use (&$count) {
                if (self::mode() === 'warn') {
                    $product->forceFill(['feedback_hidden_at' => null, 'feedback_admin_only' => false])->saveQuietly();
                } else {
                    $product->forceFill(['feedback_flagged_at' => null])->saveQuietly();
                }
                self::evaluate($product->fresh('seller.user'), notify: false);
                $count++;
            });

        return $count;
    }
}
