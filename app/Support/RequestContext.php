<?php

namespace App\Support;

/** Per-request correlation id (returned in error bodies and the X-Request-Id header). */
final class RequestContext
{
    private static ?string $id = null;

    public static function start(): string
    {
        return self::$id = substr(bin2hex(random_bytes(8)), 0, 8);
    }

    public static function id(): string
    {
        return self::$id ?? self::start();
    }
}
