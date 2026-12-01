<?php

namespace App\Support;

use RuntimeException;

/**
 * A domain error that maps 1:1 to the contract's error envelope:
 * { "error": { code, message, details?, requestId } }.
 */
final class ApiException extends RuntimeException
{
    public const STATUS = [
        'VALIDATION_ERROR' => 422,
        'UNAUTHENTICATED' => 401,
        'FORBIDDEN' => 403,
        'NOT_FOUND' => 404,
        'CONFLICT' => 409,
        'INVALID_STATE' => 409,
        'CAPTCHA_INVALID' => 400,
        'RATE_LIMITED' => 429,
        'INTERNAL' => 500,
    ];

    /** @param list<array{field: string, message: string}>|null $details */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?array $details = null,
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return self::STATUS[$this->errorCode] ?? 500;
    }

    public static function notFound(string $what = 'Record'): self
    {
        return new self('NOT_FOUND', "{$what} not found");
    }

    public static function forbidden(string $message = 'You do not have access to this resource'): self
    {
        return new self('FORBIDDEN', $message);
    }

    public static function invalidState(string $message): self
    {
        return new self('INVALID_STATE', $message);
    }

    public static function conflict(string $message, ?string $field = null): self
    {
        return new self('CONFLICT', $message, $field ? [['field' => $field, 'message' => $message]] : null);
    }

    public static function validation(string $field, string $message): self
    {
        return new self('VALIDATION_ERROR', 'Some fields are invalid', [['field' => $field, 'message' => $message]]);
    }

    public static function unauthenticated(string $message = 'Please sign in again'): self
    {
        return new self('UNAUTHENTICATED', $message);
    }
}
