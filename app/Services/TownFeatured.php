<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * "Featured by Town" on the buyer dashboard: the best products of each
 * service town (Seller::MUNICIPALITIES, matched on the seller's town).
 *
 * Ranking, in order: admin-featured first, then units sold on completed
 * orders (cancelled/unfinished orders never count), then average approved
 * rating, then newest. Only active, in-stock products of LGU-verified
 * sellers. Grouping and sorting happen in PHP (one aggregate query each,
 * no ORDER BY inside aggregates) so it behaves the same on SQLite and
 * PostgreSQL. Cached for 15 minutes, like Product::trending().
 */
class TownFeatured
{
    /** Products per town row (swiped left-to-right on phones). */
    public const PER_TOWN = 8;

    /**
     * @return array<string, Collection<int, array{product: Product, sold: int, rating: ?float}>>
     *         keyed by town in Seller::MUNICIPALITIES order; towns without products are left out
     */
    public function byTown(int $perTown = self::PER_TOWN): array
    {
        $ids = Cache::remember("town_featured:{$perTown}", now()->addMinutes(15), fn () => $this->rankedIds($perTown));

        $all = collect($ids)->flatten()->all();
        if ($all === []) {
            return [];
        }

        // listed() again here: the ranking is cached, but a seller suspended
        // since then must drop out right away.
        $products = Product::with(['seller.user', 'category'])->listed()->whereIn('id', $all)->get()->keyBy('id');
        $sold = $this->soldCounts($all);
        $ratings = $this->ratings($all);

        $out = [];
        foreach ($ids as $town => $townIds) {
            $rows = collect($townIds)
                ->filter(fn ($id) => $products->has($id))
                ->map(fn ($id) => ['product' => $products[$id], 'sold' => (int) ($sold[$id] ?? 0), 'rating' => $ratings[$id] ?? null])
                ->values();
            if ($rows->isNotEmpty()) {
                $out[$town] = $rows;
            }
        }

        return $out;
    }

    /** @return array<string, list<int>> */
    private function rankedIds(int $perTown): array
    {
        $products = Product::query()
            ->listed()
            ->where('stock', '>', 0)
            ->whereHas('seller', fn ($s) => $s->where('lgu_verified', true)->whereIn('municipality', Seller::MUNICIPALITIES))
            ->with('seller:id,municipality')
            ->get(['id', 'seller_id', 'featured', 'created_at']);

        $ids = $products->pluck('id')->all();
        $sold = $this->soldCounts($ids);
        $ratings = $this->ratings($ids);

        $ranked = [];
        foreach (Seller::MUNICIPALITIES as $town) {
            $ranked[$town] = $products
                ->filter(fn ($p) => $p->seller?->municipality === $town)
                ->sort(fn ($a, $b) => [(int) $b->featured, $sold[$b->id] ?? 0, $ratings[$b->id] ?? 0, $b->created_at?->timestamp ?? 0, $b->id]
                    <=> [(int) $a->featured, $sold[$a->id] ?? 0, $ratings[$a->id] ?? 0, $a->created_at?->timestamp ?? 0, $a->id])
                ->take($perTown)
                ->pluck('id')
                ->values()
                ->all();
        }

        return $ranked;
    }

    /** Units sold on completed orders, per product. */
    private function soldCounts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        return OrderItem::query()
            ->whereIn('product_id', $productIds)
            ->whereHas('order', fn ($o) => $o->where('status', 'completed'))
            ->selectRaw('product_id, SUM(qty) as sold')
            ->groupBy('product_id')
            ->pluck('sold', 'product_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** Average approved rating, per product (1 decimal). */
    private function ratings(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        return Review::query()
            ->whereIn('product_id', $productIds)
            ->where('approved', true)
            ->selectRaw('product_id, AVG(rating) as avg_rating')
            ->groupBy('product_id')
            ->pluck('avg_rating', 'product_id')
            ->map(fn ($v) => round((float) $v, 1))
            ->all();
    }
}
