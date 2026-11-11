<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An approved seller must have accepted the current Seller Terms and
 * Conditions (SellerTerms::version() — the newest version the admin
 * published, else config('terms.version')) before using the seller pages —
 * sellers who registered before the terms existed, or before they last
 * changed, are sent to /seller/terms first. The seller API answers 403 until
 * the terms are accepted there.
 */
class EnsureSellerAcceptedTerms
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSeller() && ! $user->hasAcceptedCurrentTerms()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Please accept the current Seller Terms and Conditions on the website first.',
                    'terms_url' => route('seller.terms'),
                ], 403);
            }

            return redirect()->route('seller.terms');
        }

        return $next($request);
    }
}
