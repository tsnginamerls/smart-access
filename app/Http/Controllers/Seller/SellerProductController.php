<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\AuthenticitySeal;
use App\Models\HarvestCalendar;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SellerProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with(['category', 'images'])
            ->where('seller_id', $request->user()->seller->id)
            ->latest()
            ->paginate(20);

        return response()->json($products);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id'        => 'required|exists:categories,id',
            'name_en'            => 'required|string|max:255',
            'name_fil'           => 'nullable|string|max:255',
            'name_bisaya'        => 'nullable|string|max:255',
            'description_en'     => 'nullable|string',
            'description_fil'    => 'nullable|string',
            'description_bisaya' => 'nullable|string',
            'story'              => 'nullable|string',
            'price'              => 'required|numeric|min:0',
            'stock'              => 'required|integer|min:0',
            'min_order'          => 'nullable|integer|min:1',
            'max_order'          => 'nullable|integer|min:1',
            'seasonal'           => 'boolean',
            'season_start'       => 'nullable|date',
            'season_end'         => 'nullable|date|after:season_start',
            'images'             => 'nullable|array|max:5',
            'images.*'           => 'image|max:5120', // 5 MB, matches the web form
            'harvest_calendar'   => 'nullable|array',
        ], [
            'images.*.max' => __('seller.photo_too_large', ['max' => '5 MB']),
        ]);

        if ($request->user()->seller->isSellingRestricted()) {
            return response()->json(['message' => __('listing.restricted')], 403);
        }

        $product = new Product([
            ...$data,
            'seller_id' => $request->user()->seller->id,
        ]);
        // New listings wait for admin review while it's on (ListingReview).
        $product->forceFill(['listing_status' => \App\Services\ListingReview::statusForSubmission(null)])->save();

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store("products/{$product->id}", config('filesystems.public_disk'));
                ProductImage::create([
                    'product_id' => $product->id,
                    'path'       => $path,
                    'sort_order' => $index,
                ]);
                if ($index === 0) {
                    $product->update(['thumbnail' => $path]);
                }
            }
        }

        if (! empty($data['harvest_calendar'])) {
            foreach ($data['harvest_calendar'] as $entry) {
                HarvestCalendar::updateOrCreate(
                    ['product_id' => $product->id, 'month' => $entry['month']],
                    ['availability' => $entry['availability'], 'note' => $entry['note'] ?? null]
                );
            }
        }

        $qrCode = Str::uuid()->toString();
        $qrPath = "qrcodes/{$qrCode}.svg";
        Storage::disk(config('filesystems.public_disk'))->put($qrPath, QrCode::format('svg')->size(300)->generate(
            url("/verify/{$qrCode}")
        ));

        AuthenticitySeal::create([
            'product_id' => $product->id,
            'qr_code'    => $qrCode,
        ]);

        return response()->json($product->load(['images', 'authenticitySeal', 'harvestCalendar']), 201);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $this->authorizeProduct($request, $product);
        return response()->json($product->load(['images', 'authenticitySeal', 'harvestCalendar', 'category']));
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $this->authorizeProduct($request, $product);

        $data = $request->validate([
            'name_en'            => 'sometimes|string|max:255',
            'name_fil'           => 'nullable|string|max:255',
            'name_bisaya'        => 'nullable|string|max:255',
            'description_en'     => 'nullable|string',
            'description_fil'    => 'nullable|string',
            'description_bisaya' => 'nullable|string',
            'story'              => 'nullable|string',
            'price'              => 'sometimes|numeric|min:0',
            'stock'              => 'sometimes|integer|min:0',
            'min_order'          => 'nullable|integer|min:1',
            'max_order'          => 'nullable|integer|min:1',
            'seasonal'           => 'boolean',
            'season_start'       => 'nullable|date',
            'season_end'         => 'nullable|date',
            'active'             => 'boolean',
        ]);

        $product->update($data);

        return response()->json($product->fresh(['images', 'authenticitySeal']));
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorizeProduct($request, $product);
        $product->delete();
        return response()->json(null, 204);
    }

    private function authorizeProduct(Request $request, Product $product): void
    {
        if ($product->seller_id !== $request->user()->seller->id) {
            abort(403);
        }
    }
}
