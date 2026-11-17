<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = CartItem::with(['product.seller.user', 'product.images', 'variant'])
            ->withProduct()
            ->where('user_id', $request->user()->id)
            ->get();

        $total = $items->sum(fn ($item) => $item->effectivePrice() * $item->qty);

        return response()->json(['items' => $items, 'total' => number_format($total, 2)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'variant_id' => 'nullable|exists:product_variants,id',
            'qty'        => 'required|integer|min:1',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $variant = null;

        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::where('id', $data['variant_id'])->where('product_id', $product->id)->first();
            if (! $variant) {
                return response()->json(['message' => 'Invalid variant for this product.'], 422);
            }
            if (! $variant->active || $variant->stock < 1) {
                return response()->json(['message' => 'This variant is unavailable.'], 422);
            }
        } elseif ($product->variants()->exists()) {
            return response()->json(['message' => 'Please select a variant.'], 422);
        } elseif (! $product->isInStock()) {
            return response()->json(['message' => 'Product is unavailable.'], 422);
        }

        $item = CartItem::updateOrCreate(
            ['user_id' => $request->user()->id, 'product_id' => $data['product_id'], 'variant_id' => $variant?->id],
            ['qty' => $data['qty']]
        );

        return response()->json($item->load(['product', 'variant']), 201);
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
