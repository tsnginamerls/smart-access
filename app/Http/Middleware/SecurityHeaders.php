<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Adds baseline security response headers to every request.
     *
     * Deliberately does NOT set a Content-Security-Policy: this app loads
     * Leaflet (the seller-profile location map) and geolocation lookups
     * from several CDNs (unpkg, jsdelivr, arcgisonline, openstreetmap,
     * ipapi) plus Alpine.js inline expressions, and a hand-tuned CSP needs
     * to allowlist all of that carefully — get it wrong and the map
     * silently breaks. Ship that separately, tested against every
     * map-bearing page first.
     */
    // camera=(self): the live face scan at registration (face-scan.js) opens
    // the front camera; no other site embedded here can.
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Stop PHP from advertising its version to every visitor.
        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'geolocation=(self), camera=(self), microphone=(), payment=(), usb=(), interest-cohort=()'
        );

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
