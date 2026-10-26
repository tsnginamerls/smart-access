<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;

class MarketplaceController extends Controller
{
    public function mapData(): JsonResponse
    {
        $currentMonth = now()->month;

        $sellers = Seller::with([
                'products' => fn ($q) => $q->listed()->with(['reviews', 'harvestCalendar']),
            ])
            ->where('lgu_verified', true)
            ->sellingAllowed()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(fn ($s) => [
                'id'                => $s->id,
                'user_name'         => $s->user->name,
                'business_name'     => $s->business_name,
                'address'           => $s->address,
                'latitude'          => (float) $s->latitude,
                'longitude'         => (float) $s->longitude,
                'lgu_verified'      => $s->lgu_verified,
                'product_count'     => $s->products->count(),
                'avg_rating'        => round(
                    $s->products->flatMap(fn ($p) => $p->reviews)->avg('rating') ?? 0,
                    1
                ),
                'capacity_status'   => $s->capacity_status,
                'has_fresh_harvest' => $s->products->contains(
                    fn ($p) => $p->harvestCalendar->contains(
                        fn ($h) => $h->month === $currentMonth && in_array($h->availability, ['in_season', 'limited'], true)
                    )
                ),
            ]);

        return response()->json($sellers);
    }

    public function sellerProfile(Seller $seller): JsonResponse
    {
        $seller->load(['user', 'products' => fn ($q) => $q->listed()->with(['images', 'category'])]);

        return response()->json([
            'seller'       => $seller,
            'growth_score' => $seller->growthScore(),
            'avg_rating'   => round(\App\Models\Review::whereHas('product', fn ($q) => $q->where('seller_id', $seller->id))->avg('rating') ?? 0, 1),
        ]);
    }
}
