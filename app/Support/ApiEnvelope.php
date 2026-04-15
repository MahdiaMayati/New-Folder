<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

/**
 * Consistent JSON shape for the mobile API (Flutter).
 *
 * Success: message, data, optional meta
 * Error: message, data (null), errors (null or field map)
 */
final class ApiEnvelope
{
    /**
     * @param  array<string, mixed>|null  $meta
     */
    public static function success(mixed $data, string $message = 'OK', ?array $meta = null, int $status = 200): JsonResponse
    {
        $payload = [
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     */
    public static function error(string $message, int $status = 400, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => null,
            'errors' => $errors,
        ], $status);
    }
}
