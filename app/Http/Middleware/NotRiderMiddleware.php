<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps rider accounts out of the buyer surface (dashboard, cart, orders,
 * checkout). A rider account is delivery-only — someone who rides for us and
 * also wants to shop uses a separate buyer account. Web requests land back
 * on the rider dashboard; API requests get a 403.
 */
class NotRiderMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isRider()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => __('delivery.rider_cannot_order')], 403);
            }

            return redirect()->route('rider.dashboard')->with('error', __('delivery.rider_cannot_order'));
        }

        return $next($request);
    }
}
