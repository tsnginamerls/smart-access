<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'rating'   => 'required|integer|min:1|max:5',
            'body'     => 'nullable|string|max:1000',
            'order_id' => 'nullable|exists:orders,id',
        ]);

        // If order_id provided, verify the buyer actually ordered this product
        if (! empty($data['order_id'])) {
            $ordered = Order::where('id', $data['order_id'])
                ->where('buyer_id', $request->user()->id)
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
                ->exists();

            if (! $ordered) {
                return response()->json(['message' => 'You can only review products you have purchased.'], 403);
            }
        }

        $review = Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $request->user()->id, 'order_id' => $data['order_id'] ?? null],
            ['rating' => $data['rating'], 'body' => $data['body'] ?? null]
        );

        return response()->json($review->load('user'), 201);
    }
}
