<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * App-level maintenance mode (a DB toggle in System Settings, not Laravel's
 * own `artisan down`) — regular users are redirected to a maintenance page
 * and can't sign in; an already-authenticated admin can still use the whole
 * system (so they can turn it back off). The login/logout routes stay
 * reachable for everyone: WebAuthController::loginPost itself is what
 * actually blocks a non-admin credential pair while maintenance is on, so
 * an admin can still sign in from a logged-out state.
 */
class MaintenanceModeMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $settings = SiteSetting::current();

        if (! $settings->maintenance_mode) {
            return $next($request);
        }

        if (Auth::check() && Auth::user()->isAdmin()) {
            return $next($request);
        }

        if ($request->is('login', 'logout')) {
            return $next($request);
        }

        return response()->view('maintenance', [
            'message' => $settings->maintenance_message,
        ], 503);
    }
}
