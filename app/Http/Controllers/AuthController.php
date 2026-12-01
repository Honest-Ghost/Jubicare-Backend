<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use App\Support\ApiException;
use App\Support\ErrorRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;

/** Contract §1. The refresh token only ever travels in an HttpOnly cookie, never in JSON. */
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function captcha(): JsonResponse
    {
        return $this->ok($this->auth->issueCaptcha());
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login($request->validated(), (string) $request->ip());

        return $this->ok($result['response'])->withCookie($this->cookie($result['refreshToken']));
    }

    public function refresh(Request $request): JsonResponse
    {
        try {
            $result = $this->auth->refresh($request->cookie(config('jubicare.refresh_cookie.name')));
        } catch (ApiException $e) {
            // A failed refresh ends the session: clear the stale cookie with the 401.
            return ErrorRenderer::render($e)->withCookie($this->cookie(null));
        }

        return $this->ok($result['response'])->withCookie($this->cookie($result['refreshToken']));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->cookie(config('jubicare.refresh_cookie.name')), $request->user());

        return $this->ok(null)->withCookie($this->cookie(null));
    }

    public function acceptTerms(Request $request): JsonResponse
    {
        return $this->ok($this->auth->acceptTerms($request->user()));
    }

    public function me(): JsonResponse
    {
        return $this->ok($this->auth->me($this->ctx()));
    }

    /** HttpOnly, Secure, SameSite cookie scoped to /api/v1/auth. A null value clears it. */
    private function cookie(?string $token): Cookie
    {
        $c = config('jubicare.refresh_cookie');

        return Cookie::create(
            $c['name'],
            $token ?? '',
            $token ? now()->addDays($c['days']) : 1,
            $c['path'],
            $c['domain'],
            $c['secure'],
            true,
            false,
            strtolower($c['same_site']),
        );
    }
}
