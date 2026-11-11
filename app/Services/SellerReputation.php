<?php

namespace App\Services;

use App\Models\AccountSanction;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SiteSetting;
use App\Models\User;

/**
 * Seller reputation management (panel revision):
 *
 *   - A negative review = one strike. Negative = this many stars or fewer:
 *     site_settings.reputation_negative_max_rating (1–3, default 2 = 1–2★).
 *   - Every N verified positive (4–5★) reviews received *while the seller has
 *     a strike* clear one strike (N = site_settings.reputation_offset_reviews,
 *     5–10). Positive reviews earned with no strike on record don't bank.
 *     3★ is neutral.
 *   - Reaching the strike limit (site_settings.reputation_strike_limit, 3)
 *     applies a sanction, chosen on Admin → Reviews: the first time
 *     reputation_first_sanction (default a warning), every later time
 *     reputation_repeat_sanction (default a suspension of
 *     reputation_suspend_days, 7). Either can instead be "restrict selling"
 *     (all listings hidden, AccountModeration::restrictSelling), which lifts
 *     itself once positive reviews bring the strikes back under the limit
 *     (an admin's own restriction is never lifted automatically). The seller
 *     and every admin are told; sanctions go through AccountModeration, so
 *     they are recorded, audit-logged and sent by email and SMS.
 *
 * Every review is from a verified purchase: only the buyer of a completed
 * order can write one (OrderItemReview / Api\ReviewController). Only
 * approved (visible) reviews count, so a review an admin hides as fake
 * doesn't count either way. Strikes are always recomputed from the reviews
 * themselves — nothing is stored but the restriction.
 */
class SellerReputation
{
    /** The default threshold; the live one is negativeMax(). */
    public const NEGATIVE_MAX_STARS = 2;
    public const POSITIVE_MIN_STARS = 4;

    /** What can happen at the strike limit (site_settings.reputation_*_sanction). */
    public const SANCTIONS = [
        'warn' => 'Warning',
        'suspend' => 'Suspension',
        'restrict_selling' => 'Restrict selling (hide products)',
    ];

    /** "1–2★" — the negative ratings, for labels. */
    public static function negativeLabel(): string
    {
        $max = self::negativeMax();

        return $max === 1 ? '1★' : "1–{$max}★";
    }

    /** The sanction rule in words, in $locale (the current language when null): [first time, later times]. */
    public static function sanctionPolicy(?string $locale = null): array
    {
        $settings = SiteSetting::current();
        $days = max(1, min(90, (int) ($settings->reputation_suspend_days ?: 7)));
        $word = fn (?string $action, string $fallback) => __('reputation.sanction_' . (array_key_exists((string) $action, self::SANCTIONS) ? $action : $fallback), ['days' => $days], $locale);

        return [$word($settings->reputation_first_sanction, 'warn'), $word($settings->reputation_repeat_sanction, 'suspend')];
    }

    /** A review of this many stars or fewer is negative (1–3, from Admin → Reviews). */
    public static function negativeMax(): int
    {
        $value = (int) (SiteSetting::current()->reputation_negative_max_rating ?: self::NEGATIVE_MAX_STARS);

        return max(1, min(3, $value));
    }

    public function __construct(private Seller $seller) {}

    public static function for(Seller $seller): self
    {
        return new self($seller);
    }

    /**
     * @return array{strikes: int, limit: int, offset: int, progress: int, needed: int, negatives: int, positives: int,
     *               neutral: int, cleared: int, total: int, restricted: bool, status: string}
     *         status: good | warning | at_risk | restricted
     */
    public function summary(): array
    {
        $ratings = Review::query()
            ->where('approved', true)
            ->whereHas('product', fn ($q) => $q->withTrashed()->where('seller_id', $this->seller->id))
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('rating');

        return self::compute($ratings, $this->seller->isSellingRestricted());
    }

    /**
     * Summaries for many sellers with one query (Admin → Reviews lists every
     * seller with reviews; asking each seller separately cost a query each).
     *
     * @param  iterable<Seller>  $sellers
     * @return array<int, array> seller id => summary()
     */
    public static function summariesFor(iterable $sellers): array
    {
        $sellers = collect($sellers)->keyBy('id');
        if ($sellers->isEmpty()) {
            return [];
        }

        // A join (not whereHas) also counts reviews of soft-deleted products, as summary() does.
        $bySeller = Review::query()
            ->join('products', 'products.id', '=', 'reviews.product_id')
            ->where('reviews.approved', true)
            ->whereIn('products.seller_id', $sellers->keys())
            ->orderBy('reviews.created_at')
            ->orderBy('reviews.id')
            ->get(['products.seller_id', 'reviews.rating'])
            ->groupBy('seller_id');

        return $sellers->map(fn (Seller $s) => self::compute(
            collect($bySeller[$s->id] ?? [])->pluck('rating'),
            $s->isSellingRestricted(),
        ))->all();
    }

    /** The strike rule over a seller's ratings, oldest first. */
    private static function compute(iterable $ratings, bool $restricted): array
    {
        $settings = SiteSetting::current();
        $offset = max(1, (int) ($settings->reputation_offset_reviews ?: 5));
        $limit = max(1, (int) ($settings->reputation_strike_limit ?: 3));
        $total = 0;
        $negativeMax = self::negativeMax();

        $strikes = $progress = $cleared = $negatives = $positives = $neutral = 0;

        foreach ($ratings as $rating) {
            $total++;
            if ($rating <= $negativeMax) {
                $negatives++;
                $strikes++;
            } elseif ($rating >= self::POSITIVE_MIN_STARS) {
                $positives++;
                if ($strikes > 0 && ++$progress >= $offset) {
                    $strikes--;
                    $cleared++;
                    $progress = 0;
                }
            } else {
                $neutral++;
            }
        }

        if ($strikes === 0) {
            $progress = 0;
        }

        return [
            'strikes' => $strikes,
            'limit' => $limit,
            'offset' => $offset,
            'progress' => $progress,
            'needed' => $strikes > 0 ? $offset - $progress : 0,
            'negatives' => $negatives,
            'positives' => $positives,
            'neutral' => $neutral,
            'cleared' => $cleared,
            'total' => $total,
            'restricted' => $restricted,
            'status' => match (true) {
                $restricted => 'restricted',
                $strikes >= $limit - 1 && $strikes > 0 => 'at_risk',
                $strikes > 0 => 'warning',
                default => 'good',
            },
        ];
    }

    /**
     * Called whenever a review is saved (Review::booted). A review that just
     * became a visible negative one adds a strike: the seller is told, and
     * reaching the limit restricts selling. Anything that lowers the strikes
     * (a positive review, a hidden or edited review) can lift an automatic
     * restriction.
     */
    public static function reviewSaved(Review $review): void
    {
        $seller = $review->product()->withTrashed()->first()?->seller;
        if (! $seller || ! $seller->user || $seller->user->isAdmin()) {
            return;
        }

        $negativeMax = self::negativeMax();
        $isNegative = $review->approved && $review->rating <= $negativeMax;
        $wasNegative = ! $review->wasRecentlyCreated
            && (bool) $review->getOriginal('approved')
            && (int) $review->getOriginal('rating') <= $negativeMax;

        $reputation = self::for($seller);
        $summary = $reputation->summary();

        if ($isNegative && ! $wasNegative) {
            app(UserNotifier::class)->notify($seller->user, 'reputation_strike', [
                'product' => $review->product()->withTrashed()->first()?->localized_name ?? '',
                'stars' => (string) $review->rating,
                'strikes' => (string) $summary['strikes'],
                'limit' => (string) $summary['limit'],
                'needed' => (string) $summary['needed'],
            ], ['url' => route('seller.reviews'), 'cta' => 'cta_my_reviews']);

            if ($summary['strikes'] >= $summary['limit']) {
                self::sanction($seller, $summary);
            }

            return;
        }

        if ($seller->isSellingRestricted() && $summary['strikes'] < $summary['limit'] && $reputation->restrictionIsAutomatic()) {
            app(AccountModeration::class)->liftSellingRestriction(
                $seller,
                "Positive reviews brought the negative-review strikes down to {$summary['strikes']} of {$summary['limit']}.",
                null,
            );
        }
    }

    /**
     * The sanction at the strike limit: the first configured action the first
     * time, the repeat action after that (a warning, a suspension or a
     * selling restriction). Skipped while the seller is already suspended,
     * banned or restricted. Tells every admin.
     */
    private static function sanction(Seller $seller, array $summary): void
    {
        $user = $seller->user;
        if ($user->account_status !== 'active' || $seller->isSellingRestricted()) {
            return;
        }

        $settings = SiteSetting::current();
        $before = AccountSanction::where('user_id', $user->id)
            ->where('violation', 'negative_reviews')
            ->where('automatic', true)
            ->whereIn('action', ['warning', 'suspend', 'restrict_selling'])
            ->exists();
        $action = $before ? $settings->reputation_repeat_sanction : $settings->reputation_first_sanction;
        $action = array_key_exists((string) $action, self::SANCTIONS) ? $action : ($before ? 'suspend' : 'warn');
        $days = max(1, min(90, (int) ($settings->reputation_suspend_days ?: 7)));

        $reason = "{$summary['strikes']} unresolved negative reviews (limit {$summary['limit']}).";
        $moderation = app(AccountModeration::class);

        match ($action) {
            'warn' => $moderation->warn($user, 'negative_reviews', $reason . ' Next time the account will be sanctioned further. Each ' . $summary['offset'] . ' positive reviews clear one negative review.', null),
            'suspend' => $moderation->suspend($user, now()->addDays($days), 'negative_reviews', $reason . " Account suspended for {$days} day(s); products are hidden meanwhile.", null),
            default => $moderation->restrictSelling($seller, 'negative_reviews', $reason . ' Products stay hidden until an admin reviews the account or enough positive reviews clear the strikes.', null),
        };

        $label = self::SANCTIONS[$action] . ($action === 'suspend' ? " ({$days} days)" : '');
        User::where('role', 'admin')->get()->each(fn (User $admin) => app(UserNotifier::class)->notify($admin, 'reputation_admin_alert', [
            'seller' => $seller->business_name ?: $user->name,
            'strikes' => (string) $summary['strikes'],
            'limit' => (string) $summary['limit'],
            'action' => $label,
        ], ['url' => route('admin.reviews', ['sellerId' => $seller->id]), 'cta' => 'cta_review_seller']));
    }

    /** The current restriction came from this rule, not from an admin. */
    public function restrictionIsAutomatic(): bool
    {
        $last = AccountSanction::where('user_id', $this->seller->user_id)
            ->whereIn('action', ['restrict_selling', 'lift_selling_restriction'])
            ->latest('id')
            ->first();

        return $last?->action === 'restrict_selling' && $last->automatic;
    }
}
