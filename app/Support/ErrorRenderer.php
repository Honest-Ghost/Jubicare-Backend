<?php

namespace App\Support;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Turns every exception into the contract error envelope. Internal details never leak:
 * unexpected errors are logged (by Laravel) and answered with a generic INTERNAL message.
 */
final class ErrorRenderer
{
    public static function render(Throwable $e): JsonResponse
    {
        [$code, $message, $details] = self::describe($e);
        $error = ['code' => $code, 'message' => $message];
        if ($details) {
            $error['details'] = $details;
        }
        $error['requestId'] = RequestContext::id();

        return response()->json(['error' => $error], ApiException::STATUS[$code] ?? 500);
    }

    /** @return array{0: string, 1: string, 2: list<array{field: string, message: string}>|null} */
    private static function describe(Throwable $e): array
    {
        return match (true) {
            $e instanceof ApiException => [$e->errorCode, $e->getMessage(), $e->details],
            $e instanceof ValidationException => ['VALIDATION_ERROR', 'Some fields are invalid', self::fieldErrors($e)],
            $e instanceof AuthenticationException => ['UNAUTHENTICATED', 'Please sign in again', null],
            $e instanceof ThrottleRequestsException => ['RATE_LIMITED', 'Too many requests. Please try again shortly.', null],
            $e instanceof UniqueConstraintViolationException => ['CONFLICT', 'This record already exists', null],
            $e instanceof NotFoundHttpException, $e instanceof MethodNotAllowedHttpException => ['NOT_FOUND', 'Endpoint not found', null],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() === 413 => ['VALIDATION_ERROR', 'The upload is too large', null],
            $e instanceof HttpExceptionInterface && $e->getStatusCode() < 500 => ['NOT_FOUND', 'Endpoint not found', null],
            default => ['INTERNAL', 'Something went wrong. Please try again.', null],
        };
    }

    /** @return list<array{field: string, message: string}> */
    private static function fieldErrors(ValidationException $e): array
    {
        $out = [];
        foreach ($e->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $out[] = ['field' => $field, 'message' => $message];
            }
        }

        return $out;
    }
}
