<?php

namespace App\Http\Middleware;

use App\Services\AccountModeration;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a suspended or banned account out on its next request (an admin can
 * suspend someone who is signed in right now) and sends them to the log-in
 * page with the reason. A suspension whose end date has passed is lifted
 * here instead. Removed accounts never get this far: a soft-deleted user
 * can't be loaded by the session guard at all.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->account_status !== 'active') {
            AccountModeration::expireIfDue($user);

            if ($user->isBlocked()) {
                $message = $user->blockedMessage(withReason: true);

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->withErrors(['login' => $message]);
            }
        }

        return $next($request);
    }
}
