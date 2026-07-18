<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = CartItem::with(['product.seller.user', 'product.images'])
            ->where('user_id', $request->user()->id)
            ->get();

        $total = $items->sum(fn ($item) => $item->product->price * $item->qty);

        return response()->json(['items' => $items, 'total' => number_format($total, 2)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'qty'        => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($data['product_id']);

        if (! $product->isInStock()) {
            return response()->json(['message' => 'Product is unavailable.'], 422);
        }

        $item = CartItem::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $data['product_id']],
            ['qty' => $data['qty']]
        );

        return response()->json($item->load('product'), 201);
    }

    public function update(Request $request, CartItem $cartItem): JsonResponse
    {
        $this->authorize('update', $cartItem);
        $data = $request->validate(['qty' => 'required|integer|min:1']);
        $cartItem->update($data);
        return response()->json($cartItem);
    }

    public function destroy(CartItem $cartItem): JsonResponse
    {
        $this->authorize('delete', $cartItem);
        $cartItem->delete();
        return response()->json(null, 204);
    }
}
