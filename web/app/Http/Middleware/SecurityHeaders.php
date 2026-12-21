<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defence-in-depth security headers for every HTTP response.
 *
 * Nginx already sets X-Frame-Options, X-Content-Type-Options and
 * Referrer-Policy on the container's own nginx (web/docker/nginx/dpw.conf),
 * but the app is also reachable via a reverse proxy that strips or rewrites
 * headers. Setting them here means the browser gets them regardless of
 * how the response is routed.
 *
 * HSTS is left to NPM (it owns the TLS termination, so it owns the Strict
 * Transport Security advertisement). CSP is intentionally loose for W3a
 * because Filament, Livewire, Alpine and the viewer emit inline scripts.
 * Phase B11 tightens CSP with per-request nonces.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), interest-cohort=()'
        );

        // Loose CSP for W3a — enough to block the obvious payload injection
        // (no remote scripts, no mixed-content asset loads) while leaving
        // Filament, Livewire, Alpine and inline SVGs alone. Tightened with
        // nonces in phase B11.
        if (! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set(
                'Content-Security-Policy',
                "default-src 'self'; "
                ."script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
                ."style-src 'self' 'unsafe-inline'; "
                ."img-src 'self' data: blob:; "
                ."font-src 'self' data:; "
                ."connect-src 'self'; "
                ."frame-ancestors 'none'; "
                ."base-uri 'self'; "
                ."form-action 'self'"
            );
        }

        return $response;
    }
}
