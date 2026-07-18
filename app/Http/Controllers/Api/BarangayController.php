<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use Illuminate\Http\JsonResponse;

class BarangayController extends Controller
{
    public function index(): JsonResponse
    {
        $barangays = Barangay::withCount(['products' => fn ($q) => $q->where('active', true)])
            ->orderBy('name')
            ->get();

        return response()->json($barangays);
    }
}
