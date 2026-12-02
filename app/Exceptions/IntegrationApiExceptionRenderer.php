<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Turns any exception raised on /api/integration/* into the Integration API
 * error envelope: { "success": false, "error": { "code", "message", "details"? } }
 */
class IntegrationApiExceptionRenderer
{
    public static function render(Throwable $e): Response
    {
        // Renderable callbacks run before Laravel unwraps these, so pass them through.
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        if ($e instanceof ValidationException) {
            return self::json('validation_failed', 'The given data was invalid.', 422, [], $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return self::json('unauthenticated', 'Unauthenticated.', 401);
        }

        if ($e instanceof ModelNotFoundException) {
            return self::json('not_found', 'Resource not found.', 404);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status  = $e->getStatusCode();
            $headers = $e->getHeaders();

            [$code, $message] = match ($status) {
                404     => ['not_found', 'Endpoint or resource not found.'],
                405     => ['method_not_allowed', 'HTTP method not allowed for this endpoint.'],
                429     => ['rate_limited', 'Too many requests. Retry after the number of seconds in the Retry-After header.'],
                default => ['http_error', $e->getMessage() ?: 'Request could not be processed.'],
            };

            return self::json($code, $message, $status, $headers);
        }

        return self::json('server_error', 'An unexpected error occurred. Please retry later.', 500);
    }

    private static function json(string $code, string $message, int $status, array $headers = [], $details = null): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json(['success' => false, 'error' => $error], $status, $headers);
    }
}
