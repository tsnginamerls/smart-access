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
            'rating' => 'required|integer|min:1|max:5',
            'body'   => 'nullable|string|max:1000',
        ]);

        // Which order "proves" this review is determined server-side from a
        // real completed purchase — never trusted from client input. This
        // used to accept an optional order_id from the request and only
        // checked it when present, but the only caller (resources/js/app.js
        // reviewsSection()) never actually sent one, so the "must have
        // purchased" guard was silently unreachable and any authenticated
        // buyer could review any product.
        $order = Order::where('buyer_id', $request->user()->id)
            ->where('status', 'completed')
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->latest()
            ->first();

        if (! $order) {
            return response()->json(['message' => 'You can only review products you have purchased.'], 403);
        }

        $review = Review::updateOrCreate(
            ['product_id' => $product->id, 'user_id' => $request->user()->id, 'order_id' => $order->id],
            ['rating' => $data['rating'], 'body' => $data['body'] ?? null]
        );

        return response()->json($review->load('user'), 201);
    }
}
