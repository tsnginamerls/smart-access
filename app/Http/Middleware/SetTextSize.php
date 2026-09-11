<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetTextSize
{
    /**
     * Accessibility preference (panel feedback item 8: older users need
     * bigger, more legible text). Stored per-session, same pattern as the
     * EN/BSY locale toggle (SetLocale + LocaleController).
     */
    private const DEFAULT_SIZE = 'normal';
    private const SUPPORTED = ['normal', 'large'];

    public function handle(Request $request, Closure $next): Response
    {
        $size = session('text_size', self::DEFAULT_SIZE);

        if (! in_array($size, self::SUPPORTED, true)) {
            $size = self::DEFAULT_SIZE;
        }

        View::share('textSize', $size);

        return $next($request);
    }
}
