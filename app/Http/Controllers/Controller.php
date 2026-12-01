<?php

namespace App\Http\Controllers;

use App\Auth\AuthContext;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /** The caller (loaded once by the `role` middleware). */
    protected function ctx(): AuthContext
    {
        return AuthContext::current();
    }

    /** Success envelope: { "data": … } */
    protected function ok(mixed $data): JsonResponse
    {
        return response()->json(['data' => $data]);
    }
}
