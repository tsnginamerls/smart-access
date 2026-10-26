<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An approved seller must have accepted the current Seller Terms and
 * Conditions (config('terms.version')) before using the seller pages —
 * sellers who registered before the terms existed, or before they last
 * changed, are sent to /seller/terms first.
 */
class EnsureSellerAcceptedTerms
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSeller() && ! $user->hasAcceptedCurrentTerms()) {
            return redirect()->route('seller.terms');
        }

        return $next($request);
    }
}
