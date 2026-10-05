<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Most buyers are more comfortable in Bisaya than English, so Bisaya is
     * the default UI language — not Laravel's config('app.locale').
     *
     * A choice made via LocaleController is looked up in this order:
     *   1. the session (this visit),
     *   2. the logged-in user's saved `locale` (same language on any device),
     *   3. the long-lived `locale` cookie (survives logout, which wipes the
     *      session — so the login page stays in the language they picked).
     * Everyone else sees Bisaya from their first request.
     */
    public const SUPPORTED = ['en', 'bsy'];
    public const COOKIE = 'locale';
    private const DEFAULT_LOCALE = 'bsy';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale')
            ?? $request->user()?->locale
            ?? $request->cookie(self::COOKIE);

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = self::DEFAULT_LOCALE;
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
