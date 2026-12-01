<?php

namespace App\Http\Middleware;

use App\Auth\AuthContext;
use App\Support\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC gate (contract §11). Runs after auth:sanctum, loads the caller's context (partner,
 * staff profile, village scope) once, then checks the route's allowed roles.
 * Usage: ->middleware('role:ADMIN,COUNSELLOR')   or   ->middleware('role') for any role.
 */
final class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            throw ApiException::unauthenticated();
        }
        $context = AuthContext::load($user);
        app()->instance(AuthContext::class, $context);

        if ($roles !== [] && ! in_array($user->role, $roles, true)) {
            throw ApiException::forbidden();
        }

        return $next($request);
    }
}
