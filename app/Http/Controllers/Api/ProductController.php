<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthenticitySeal;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['seller.user', 'category', 'barangay', 'images', 'authenticitySeal'])
            ->where('active', true)
            ->when($request->barangay_id, fn ($q) => $q->where('barangay_id', $request->barangay_id))
            ->when($request->category_id, fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->seasonal, fn ($q) => $q->where('seasonal', true))
            ->when($request->featured, fn ($q) => $q->where('featured', true))
            ->when($request->search, fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('name_en', 'like', "%{$request->search}%")
                  ->orWhere('name_fil', 'like', "%{$request->search}%")
                  ->orWhere('name_bisaya', 'like', "%{$request->search}%");
            }))
            ->latest()
            ->paginate(20);

        return response()->json($products);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['seller.user', 'category', 'barangay', 'images', 'authenticitySeal.verifier', 'harvestCalendar']);
        return response()->json($product);
    }

    public function recommendations(Product $product): JsonResponse
    {
        // Find products bought by people who also bought this product
        $cobuyers = Order::whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->pluck('buyer_id');

        $recommendations = Product::with(['seller.user', 'images'])
            ->where('active', true)
            ->where('id', '!=', $product->id)
            ->whereHas('orderItems.order', fn ($q) => $q->whereIn('buyer_id', $cobuyers))
            ->limit(6)
            ->get();

        // Fallback: same category products
        if ($recommendations->isEmpty()) {
            $recommendations = Product::with(['seller.user', 'images'])
                ->where('active', true)
                ->where('id', '!=', $product->id)
                ->where('category_id', $product->category_id)
                ->inRandomOrder()
                ->limit(6)
                ->get();
        }

        return response()->json($recommendations);
    }

    public function verifyQr(Request $request, string $qrCode)
    {
        $seal = AuthenticitySeal::with(['product.seller.user', 'product.barangay', 'product.category', 'verifier'])
            ->where('qr_code', $qrCode)
            ->firstOrFail();

        if ($request->expectsJson()) {
            return response()->json($seal);
        }

        return view('products.verify-qr', compact('seal'));
    }
}
