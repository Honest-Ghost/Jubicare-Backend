<?php

namespace App\Http\Middleware;

use App\Support\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CSRF guard for the endpoints that act on the refresh cookie (refresh, logout).
 *
 * With REFRESH_COOKIE_SAMESITE=None (needed when the web app or the Android app is on another site
 * than the API) the browser attaches the cookie to cross-site POSTs too. CORS already stops another
 * site from READING the response, but not from sending the request. Browsers always send an Origin
 * header on a cross-origin POST, so any Origin that is not on the CORS allow-list is refused here.
 * Requests without an Origin (curl, server-to-server) carry no ambient browser cookie and pass.
 */
final class VerifyCookieOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->headers->get('Origin');
        if ($origin !== null && ! in_array(rtrim($origin, '/'), config('cors.allowed_origins'), true)) {
            throw ApiException::forbidden('This origin is not allowed');
        }

        return $next($request);
    }
}
