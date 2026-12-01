<?php

/*
 * Sanctum is used ONLY for short-lived bearer access tokens (personal access tokens).
 * No cookie/session ("stateful SPA") mode: the refresh token is our own HttpOnly cookie.
 */
return [
    'stateful' => [],
    'guard' => [],
    // Access-token lifetime in minutes (contract: <= 15).
    'expiration' => (int) env('ACCESS_TOKEN_TTL_MINUTES', 15),
    'token_prefix' => '',
    'middleware' => [],
];
