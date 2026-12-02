<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;


class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        if ($request->isSecure()) {
            // HSTS: el navegador solo usará https con este sitio.
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // CSP: scripts solo propios (la variable window.AYNI_USER usa un script inline mínimo).
        $response->headers->set('Content-Security-Policy',
            "default-src 'self'; ".
            "script-src 'self' 'unsafe-inline'; ".
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; ".
            "font-src 'self' https://fonts.gstatic.com; ".
            "img-src 'self' data: blob: https://tile.openstreetmap.org https://*.tile.openstreetmap.org https://maps.gstatic.com https://*.googleapis.com; ".
            "frame-src 'self' https://www.google.com https://maps.google.com; ".
            "frame-ancestors 'self'"
        );

        return $response;
    }
}
