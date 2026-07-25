<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;

class MarketplaceController extends Controller
{
    public function mapData(): JsonResponse
    {
        $sellers = Seller::with([
                'user.barangay',
                'products' => fn ($q) => $q->where('active', true)->with('reviews'),
            ])
            ->where('lgu_verified', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(fn ($s) => [
                'id'              => $s->id,
                'user_name'       => $s->user->name,
                'business_name'   => $s->business_name,
                'barangay'        => $s->user->barangay?->name,
                'address'         => $s->address,
                'latitude'        => (float) $s->latitude,
                'longitude'       => (float) $s->longitude,
                'lgu_verified'    => $s->lgu_verified,
                'product_count'   => $s->products->count(),
                'avg_rating'      => round(
                    $s->products->flatMap(fn ($p) => $p->reviews)->avg('rating') ?? 0,
                    1
                ),
                'capacity_status' => $s->capacity_status,
            ]);

        return response()->json($sellers);
    }

    public function sellerProfile(Seller $seller): JsonResponse
    {
        $seller->load(['user.barangay', 'products' => fn ($q) => $q->where('active', true)->with(['images', 'category'])]);

        return response()->json([
            'seller'       => $seller,
            'growth_score' => $seller->growthScore(),
            'avg_rating'   => round(\App\Models\Review::whereHas('product', fn ($q) => $q->where('seller_id', $seller->id))->avg('rating') ?? 0, 1),
        ]);
    }
}
