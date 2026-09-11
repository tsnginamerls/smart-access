<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Most buyers are more comfortable in Bisaya than English, so Bisaya is
     * the default UI language — not Laravel's config('app.locale'). A visitor
     * who switches (via LocaleController) gets that choice remembered in
     * their session; everyone else sees Bisaya from their first request.
     */
    private const DEFAULT_LOCALE = 'bsy';
    private const SUPPORTED = ['en', 'bsy'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = session('locale', self::DEFAULT_LOCALE);

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = self::DEFAULT_LOCALE;
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
