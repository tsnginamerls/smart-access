<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuthenticitySeal;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['seller.user', 'category', 'images', 'authenticitySeal'])
            ->where('active', true)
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
        $product->load(['seller.user', 'category', 'images', 'authenticitySeal.verifier', 'harvestCalendar']);

        // Recently Viewed / Trending (panel feedback items 7 & 9)
        ProductView::record($product->id, Auth::id(), session()->getId());

        return response()->json($product);
    }

    /**
     * Most-recently-viewed products for the current buyer (or guest, via
     * session) — feeds the "Recently Viewed" rail. Panel feedback item 7.
     */
    public function recentlyViewed(): JsonResponse
    {
        $products = Product::recentlyViewedFor(Auth::id(), session()->getId());
        return response()->json($products);
    }

    public function recommendations(Request $request, Product $product): JsonResponse
    {
        // Product ids the page already shows elsewhere (its "Frequently
        // Bought Together" row), e.g. ?exclude=4,9 — never repeated here.
        $exclude = collect(explode(',', (string) $request->query('exclude')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->push($product->id)
            ->unique()
            ->values();

        // Find products bought by people who also bought this product
        $cobuyers = Order::whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->pluck('buyer_id');

        $recommendations = Product::with(['seller.user', 'images'])
            ->where('active', true)
            ->whereNotIn('id', $exclude)
            ->whereHas('orderItems.order', fn ($q) => $q->whereIn('buyer_id', $cobuyers))
            ->limit(6)
            ->get();

        // Fallback: same category products
        if ($recommendations->isEmpty()) {
            $recommendations = Product::with(['seller.user', 'images'])
                ->where('active', true)
                ->whereNotIn('id', $exclude)
                ->where('category_id', $product->category_id)
                ->inRandomOrder()
                ->limit(6)
                ->get();
        }

        return response()->json($recommendations);
    }

    public function verifyQr(Request $request, string $qrCode)
    {
        $seal = AuthenticitySeal::with(['product.seller.user', 'product.category', 'verifier'])
            ->where('qr_code', $qrCode)
            ->firstOrFail();

        if ($request->expectsJson()) {
            return response()->json($seal);
        }

        return view('products.verify-qr', compact('seal'));
    }
}
