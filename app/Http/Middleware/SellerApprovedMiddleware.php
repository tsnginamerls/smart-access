<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SellerApprovedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'seller') {
            $seller = $user->seller;

            if (! $seller || ! $seller->lgu_verified) {
                return redirect()->route('seller.pending');
            }
        }

        return $next($request);
    }
}
