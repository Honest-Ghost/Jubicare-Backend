<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Baseline security headers for a JSON API (BACKEND_REQUIREMENTS §6). */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'same-origin');
        $headers->set('Content-Security-Policy', "default-src 'none'; img-src 'self' data: blob:; frame-ancestors 'none'; sandbox");
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // API data is never cached by shared caches; files opt in to a short private cache.
        if (! str_starts_with((string) $headers->get('Cache-Control'), 'private, max-age')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
