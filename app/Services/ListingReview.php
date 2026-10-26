<?php

namespace App\Services;

use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;

/**
 * Product listing review (panel revision: "ensure all products displayed are
 * realistic, valid and relevant to the target users").
 *
 *   - Listing rules every product must meet (SellerProductForm validates
 *     them): a real name, an honest description, at least one photo, a
 *     realistic price and stock.
 *   - While "review new listings" is on (site_settings.listing_review_enabled),
 *     a new listing — or an edited rejected one — waits as `pending` until an
 *     admin approves it; Product::scopeListed() only shows `approved`.
 *   - Admins can reject any listing with a reason the seller sees, and
 *     qualityIssues() flags existing listings that break the rules.
 */
class ListingReview
{
    public const MIN_PRICE = 1;
    public const MAX_PRICE = 100000;
    public const MAX_STOCK = 100000;
    public const MIN_DESCRIPTION = 15;

    /** Admin labels for qualityIssues() keys. */
    public const ISSUES = [
        'no_photo' => 'No photo',
        'short_description' => 'Missing or very short description',
        'price' => 'Unrealistic price',
        'name' => 'Name looks invalid',
        'stock' => 'Unrealistic stock',
        'duplicate' => 'Duplicate of another listing by the same seller',
    ];

    public static function reviewEnabled(): bool
    {
        return (bool) (SiteSetting::current()->listing_review_enabled ?? true);
    }

    /** Status a listing gets when a seller creates it, or edits a rejected one. */
    public static function statusForSubmission(?Product $existing): string
    {
        if (! self::reviewEnabled()) {
            return 'approved';
        }

        return $existing === null || $existing->listing_status === 'rejected' ? 'pending' : $existing->listing_status;
    }

    public static function approve(Product $product, User $admin): void
    {
        $product->forceFill([
            'listing_status' => 'approved',
            'listing_note' => null,
            'listing_reviewed_by' => $admin->id,
            'listing_reviewed_at' => now(),
        ])->save();

        AuditService::log('product.listing_approved', "Admin approved the listing \"{$product->name_en}\" (#{$product->id})", $product);

        if ($user = $product->seller?->user) {
            app(UserNotifier::class)->notify($user, 'listing_approved', ['product' => $product->localized_name], [
                'url' => route('products.show', $product), 'cta' => 'cta_view_product',
            ]);
        }
    }

    public static function reject(Product $product, string $reason, User $admin): void
    {
        $product->forceFill([
            'listing_status' => 'rejected',
            'listing_note' => $reason,
            'listing_reviewed_by' => $admin->id,
            'listing_reviewed_at' => now(),
        ])->save();

        AuditService::log('product.listing_rejected', "Admin rejected the listing \"{$product->name_en}\" (#{$product->id}): {$reason}", $product, ['reason' => $reason]);

        if ($user = $product->seller?->user) {
            app(UserNotifier::class)->notify($user, 'listing_rejected', ['product' => $product->localized_name, 'reason' => $reason], [
                'url' => route('seller.products'), 'cta' => 'cta_my_products',
            ]);
        }
    }

    /**
     * Rule problems with a listing, for the admin's "needs attention" filter.
     * $duplicateNames: lower-cased "seller_id|name" keys seen more than once.
     *
     * @return list<string> keys of self::ISSUES
     */
    public static function qualityIssues(Product $product, array $duplicateNames = []): array
    {
        $issues = [];
        $name = trim((string) $product->name_en);

        if (! $product->thumbnail) {
            $issues[] = 'no_photo';
        }
        if (mb_strlen(trim((string) ($product->description_en ?: $product->description_bisaya))) < self::MIN_DESCRIPTION) {
            $issues[] = 'short_description';
        }
        if ((float) $product->price < self::MIN_PRICE || (float) $product->price > self::MAX_PRICE) {
            $issues[] = 'price';
        }
        if (mb_strlen($name) < 3 || ! preg_match('/\p{L}.*\p{L}/u', $name)) {
            $issues[] = 'name';
        }
        if ((int) $product->stock > self::MAX_STOCK) {
            $issues[] = 'stock';
        }
        if (isset($duplicateNames[$product->seller_id . '|' . mb_strtolower($name)])) {
            $issues[] = 'duplicate';
        }

        return $issues;
    }

    /** "seller_id|name" keys used by more than one of a seller's listings. */
    public static function duplicateNames(): array
    {
        return Product::query()
            ->selectRaw('seller_id, LOWER(name_en) as lname, COUNT(*) as c')
            ->groupBy('seller_id', 'lname')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->seller_id . '|' . $row->lname => true])
            ->all();
    }
}
