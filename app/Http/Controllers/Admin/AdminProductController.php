<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthenticitySeal;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['seller.user', 'category', 'barangay', 'authenticitySeal'])
            ->when($request->featured, fn ($q) => $q->where('featured', true))
            ->latest()
            ->paginate(30);

        return response()->json($products);
    }

    public function toggleFeatured(Product $product): JsonResponse
    {
        $product->update(['featured' => ! $product->featured]);
        return response()->json(['featured' => $product->featured]);
    }

    public function verifySeal(Request $request, Product $product): JsonResponse
    {
        $seal = $product->authenticitySeal;
        if (! $seal) {
            return response()->json(['message' => 'No seal found.'], 404);
        }

        $seal->update([
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return response()->json(['message' => 'Seal verified.', 'seal' => $seal->fresh('verifier')]);
    }
}
