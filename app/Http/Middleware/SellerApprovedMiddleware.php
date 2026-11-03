<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A seller account can use the seller pages (and the seller API) only once an
 * admin has LGU-verified it. Web requests go to /seller/pending; API requests
 * get a 403 JSON answer.
 */
class SellerApprovedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'seller') {
            $seller = $user->seller;

            if (! $seller || ! $seller->lgu_verified) {
                if ($request->is('api/*') || $request->expectsJson()) {
                    return response()->json(['message' => 'Your seller account is waiting for admin verification.'], 403);
                }

                return redirect()->route('seller.pending');
            }
        }

        return $next($request);
    }
}
