<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Seller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSellerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sellers = Seller::with(['user.barangay'])
            ->when($request->verified !== null, fn ($q) => $q->where('lgu_verified', $request->verified))
            ->latest()
            ->paginate(20);

        return response()->json($sellers);
    }

    public function verify(Request $request, Seller $seller): JsonResponse
    {
        $seller->update([
            'lgu_verified' => true,
            'verified_by'  => $request->user()->id,
            'verified_at'  => now(),
        ]);

        return response()->json(['message' => 'Seller verified.', 'seller' => $seller->fresh('user')]);
    }

    public function unverify(Request $request, Seller $seller): JsonResponse
    {
        $seller->update([
            'lgu_verified' => false,
            'verified_by'  => null,
            'verified_at'  => null,
        ]);

        return response()->json(['message' => 'Seller verification removed.']);
    }
}
