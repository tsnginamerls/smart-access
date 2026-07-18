<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HarvestAlert;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HarvestCalendarController extends Controller
{
    public function show(Product $product): JsonResponse
    {
        $calendar = $product->harvestCalendar()->orderBy('month')->get();
        return response()->json(['product' => $product->only('id', 'name_en'), 'calendar' => $calendar]);
    }

    public function subscribe(Request $request, Product $product): JsonResponse
    {
        HarvestAlert::firstOrCreate([
            'product_id' => $product->id,
            'user_id'    => $request->user()->id,
        ]);

        return response()->json(['message' => 'Alert set. We will notify you when this product is back in season.']);
    }

    public function unsubscribe(Request $request, Product $product): JsonResponse
    {
        HarvestAlert::where('product_id', $product->id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json(null, 204);
    }
}
