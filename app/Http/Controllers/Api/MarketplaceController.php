<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;

class MarketplaceController extends Controller
{
    public function sellerProfile(Seller $seller): JsonResponse
    {
        $seller->load(['user', 'products' => fn ($q) => $q->where('active', true)->with(['images', 'category'])]);

        return response()->json([
            'seller'       => $seller,
            'growth_score' => $seller->growthScore(),
            'avg_rating'   => round(\App\Models\Review::whereHas('product', fn ($q) => $q->where('seller_id', $seller->id))->avg('rating') ?? 0, 1),
        ]);
    }
}
