<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ImpactStat;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class ImpactController extends Controller
{
    public function totals(): JsonResponse
    {
        return response()->json([
            'families_supported' => ImpactStat::sum('families_count'),
            'total_earnings'     => number_format(ImpactStat::sum('total_earnings'), 2),
            'orders_completed'   => ImpactStat::sum('orders_completed'),
            'active_sellers'     => Seller::where('lgu_verified', true)->count(),
        ]);
    }
}
