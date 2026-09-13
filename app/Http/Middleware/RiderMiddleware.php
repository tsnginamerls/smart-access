<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates the rider dashboard. Separate from RoleMiddleware (which checks
 * users.role) because is_rider is a flag on top of an existing role, not a
 * role itself — see the "Rider role shape" note in CLAUDE.md.
 */
class RiderMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isRider()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
            abort(403, 'Access denied.');
        }

        return $next($request);
    }
}
