<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * One JSON shape for every response of the API (see ANALYSIS.md section 7).
 *
 * Success: { success: true,  message, data, meta }
 * Error:   { success: false, message, code, errors }
 */
class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $status = 200,
        ?array $meta = null
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        ], $status);
    }

    public static function error(
        string $message,
        string $code,
        int $status,
        mixed $errors = null
    ): JsonResponse {
        return response()->json([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors,
        ], $status);
    }
}
