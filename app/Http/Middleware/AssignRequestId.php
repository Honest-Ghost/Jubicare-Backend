<?php

namespace App\Http\Middleware;

use App\Support\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Gives every request a short id and writes one access-log line (never bodies or tokens). */
final class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);
        $id = RequestContext::start();
        $response = $next($request);
        $response->headers->set('X-Request-Id', $id);

        Log::info('request', [
            'requestId' => $id,
            'userId' => $request->user()?->getKey(),
            'method' => $request->method(),
            'route' => $request->route()?->uri(),
            'status' => $response->getStatusCode(),
            'ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        return $response;
    }
}
