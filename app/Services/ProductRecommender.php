<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Personalized recommendations (panel feedback item 7 — "recommend what
 * they visit most"), computed only from data the app already records: the
 * product_views log (ProductView::record()) and orders/order_items. No new
 * tables, nothing written.
 *
 * - forBuyer()       → the buyer dashboard's "Recommended for You" grid.
 * - boughtTogether() → the product page's "Frequently Bought Together" row.
 *
 * A cancelled order never counts as a purchase anywhere here. Scoring is
 * done in PHP over small result sets rather than in SQL, same reasoning as
 * SellerAnalytics: SQLite (tests/local) and PostgreSQL (production) agree
 * on plain selects but not on everything else.
 */
class ProductRecommender
{
    /** Browsing older than this no longer counts as current interest. */
    public const VIEW_WINDOW_DAYS = 90;

    /*
     * forBuyer() score for a candidate product — a plain weighted sum, so it
     * can be explained in one sentence:
     *
     *   2 × (times the buyer viewed this product)
     * + 1 × (times the buyer viewed any product in its category)
     * + 3 × (times the buyer bought anything in its category)
     *
     * Viewing a product directly is a stronger signal than browsing its
     * category; buying in a category is the strongest signal of all.
     */
    public const WEIGHT_PRODUCT_VIEW = 2;
    public const WEIGHT_CATEGORY_VIEW = 1;
    public const WEIGHT_CATEGORY_PURCHASE = 3;

    /** Why a product was recommended — rendered as the card's badge. */
    public const REASON_VIEWED = 'viewed';
    public const REASON_CATEGORY = 'category';
    public const REASON_POPULAR = 'popular';
    public const REASON_NEW = 'new';

    /**
     * Products to recommend to a buyer, best first, each with the reason it
     * was picked.
     *
     * Only active, in-stock products the buyer hasn't already bought are
     * recommended (their past purchases are one tap away under My Orders).
     * A buyer with no history yet — or not enough to fill the grid — gets
     * this week's trending products, then the newest ones, so the section
     * is never empty and never random.
     *
     * @return Collection<int, array{product: Product, reason: string}>
     */
    public function forBuyer(User $buyer, int $limit = 4): Collection
    {
        $viewCounts = ProductView::query()
            ->where('user_id', $buyer->id)
            ->where('viewed_at', '>=', now()->subDays(self::VIEW_WINDOW_DAYS))
            ->pluck('product_id')
            ->countBy();

        $purchaseCounts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.buyer_id', $buyer->id)
            ->where('orders.status', '!=', 'cancelled')
            ->pluck('order_items.product_id')
            ->countBy();

        $purchasedIds = $purchaseCounts->keys();
        $picks = collect();

        if ($viewCounts->isNotEmpty() || $purchaseCounts->isNotEmpty()) {
            // A product deleted since still tells us which category they like.
            $categoryOf = Product::withTrashed()
                ->whereIn('id', $viewCounts->keys()->merge($purchasedIds)->unique())
                ->pluck('category_id', 'id');

            $categoryInterest = [];
            foreach ($viewCounts as $productId => $count) {
                $category = $categoryOf[$productId] ?? null;
                if ($category) {
                    $categoryInterest[$category] = ($categoryInterest[$category] ?? 0) + $count * self::WEIGHT_CATEGORY_VIEW;
                }
            }
            foreach ($purchaseCounts as $productId => $count) {
                $category = $categoryOf[$productId] ?? null;
                if ($category) {
                    $categoryInterest[$category] = ($categoryInterest[$category] ?? 0) + $count * self::WEIGHT_CATEGORY_PURCHASE;
                }
            }

            // Score on id + category only (a whole category can be many
            // products); photos, seller and category load for the winners.
            $candidates = Product::listed()
                ->where('stock', '>', 0)
                ->whereNotIn('id', $purchasedIds)
                ->where(fn ($q) => $q
                    ->whereIn('id', $viewCounts->keys())
                    ->orWhereIn('category_id', array_keys($categoryInterest)))
                ->get(['id', 'category_id']);

            $score = fn (Product $p) => ($viewCounts[$p->id] ?? 0) * self::WEIGHT_PRODUCT_VIEW
                + ($categoryInterest[$p->category_id] ?? 0);

            $winnerIds = $candidates
                // Highest score first; newest product breaks a tie.
                ->sort(fn ($a, $b) => [$score($b), $b->id] <=> [$score($a), $a->id])
                ->take($limit)
                ->pluck('id');
            $winners = $winnerIds->isEmpty() ? collect() : $this->available()->whereIn('id', $winnerIds)->get()->keyBy('id');

            $picks = $winnerIds
                ->map(fn ($id) => $winners[$id] ?? null)
                ->filter()
                ->map(fn (Product $p) => [
                    'product' => $p,
                    'reason'  => isset($viewCounts[$p->id]) ? self::REASON_VIEWED : self::REASON_CATEGORY,
                ])
                ->values();
        }

        if ($picks->count() < $limit) {
            $exclude = $picks->pluck('product.id')->merge($purchasedIds)->all();

            $trending = Product::trending(limit: $limit * 3)
                ->reject(fn (Product $p) => in_array($p->id, $exclude) || $p->stock < 1)
                ->take($limit - $picks->count())
                ->map(fn (Product $p) => ['product' => $p, 'reason' => self::REASON_POPULAR]);

            $picks = $picks->concat($trending)->values();
        }

        if ($picks->count() < $limit) {
            $newest = $this->available()
                ->whereNotIn('id', $picks->pluck('product.id')->merge($purchasedIds))
                ->latest('id')
                ->take($limit - $picks->count())
                ->get()
                ->map(fn (Product $p) => ['product' => $p, 'reason' => self::REASON_NEW]);

            $picks = $picks->concat($newest)->values();
        }

        return $picks;
    }

    /**
     * Products other buyers bought in the same checkout as $product, most
     * often first ("Frequently Bought Together").
     *
     * "Same checkout", not "same order": BuyerCart::checkout() creates one
     * order per seller and links a multi-seller checkout's orders through
     * group_order_id, so a checkout is identified by
     * group_order_id ?? order id. Counting per order alone could only ever
     * suggest products from the same seller.
     *
     * Each checkout counts once per product, however many units were in it.
     * Returns an empty collection when nobody has bought this product
     * together with anything yet — the page then hides the section.
     *
     * @return Collection<int, Product>
     */
    public function boughtTogether(Product $product, int $limit = 4): Collection
    {
        $checkoutOf = fn ($row) => $row->group_order_id ?? $row->order_id;

        $checkouts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->where('orders.status', '!=', 'cancelled')
            ->get(['order_items.order_id', 'orders.group_order_id'])
            ->map($checkoutOf)
            ->unique();

        if ($checkouts->isEmpty()) {
            return collect();
        }

        $counts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled')
            ->where('order_items.product_id', '!=', $product->id)
            ->where(fn ($q) => $q
                ->whereIn('orders.id', $checkouts)
                ->orWhereIn('orders.group_order_id', $checkouts))
            ->get(['order_items.order_id', 'orders.group_order_id', 'order_items.product_id'])
            ->unique(fn ($row) => $checkoutOf($row) . ':' . $row->product_id)
            ->countBy('product_id');

        if ($counts->isEmpty()) {
            return collect();
        }

        return $this->available()
            ->whereIn('id', $counts->keys())
            ->get()
            // Most shared checkouts first; newest product breaks a tie.
            ->sort(fn ($a, $b) => [$counts[$b->id], $b->id] <=> [$counts[$a->id], $a->id])
            ->take($limit)
            ->values();
    }

    /** Products a buyer could actually order right now. */
    private function available()
    {
        return Product::with(['seller.user', 'images', 'category'])
            ->listed()
            ->where('stock', '>', 0);
    }
}
