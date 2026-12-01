<?php

use App\Http\Controllers\HousekeepingController;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ErrorRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Outside /api/v1 (not part of the app contract): housekeeping trigger for hosts without a
        // cron (Render free tier). An external scheduler POSTs daily with Bearer CRON_SECRET.
        then: function () {
            Route::post('internal/housekeeping', HousekeepingController::class)->middleware('throttle:6,1');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Request id first so every response (including errors) carries it.
        $middleware->prepend(AssignRequestId::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['role' => EnsureRole::class]);
        // Behind a load balancer (Render, Vercel proxy): TRUSTED_PROXIES=* so the client IP (login
        // rate limits) and HTTPS come from X-Forwarded-*. Unset on a plain server.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
        // Passwords are taken exactly as typed.
        $middleware->trimStrings(except: ['password', 'newPassword']);
        // Pure token API: no redirect to a login page for guests.
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([\App\Support\ApiException::class]);
        $exceptions->render(fn (\Throwable $e, $request) => ErrorRenderer::render($e));
    })->create();
