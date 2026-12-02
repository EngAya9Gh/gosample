<?php

namespace App\Http\Controllers\Integration\V1;

use Illuminate\Http\JsonResponse;

/**
 * Response envelope shared by every Integration API endpoint.
 *
 *   success: { "success": true,  "data": ..., "meta": {...}? }
 *   error:   { "success": false, "error": { "code": "...", "message": "...", "details": {...}? } }
 */
trait Responds
{
    protected function ok($data, int $status = 200, array $meta = []): JsonResponse
    {
        $body = ['success' => true, 'data' => $data];

        if ($meta) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    protected function error(string $code, string $message, int $status, $details = null): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json(['success' => false, 'error' => $error], $status);
    }
}
