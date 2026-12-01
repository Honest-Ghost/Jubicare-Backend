<?php

namespace App\Http\Controllers;

use App\Support\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * POST /internal/housekeeping — runs `jubicare:housekeeping` for hosts without a cron.
 * Needs `Authorization: Bearer <CRON_SECRET>`; the route does not exist (404) while CRON_SECRET is
 * unset, and a wrong secret is also a 404 so the endpoint cannot be probed.
 */
class HousekeepingController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = (string) config('jubicare.cron_secret');
        if (strlen($secret) < 32 || ! hash_equals($secret, (string) $request->bearerToken())) {
            throw ApiException::notFound('Route');
        }
        Artisan::call('jubicare:housekeeping');

        return $this->ok(['ran' => 'jubicare:housekeeping']);
    }
}
