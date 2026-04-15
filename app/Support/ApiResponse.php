<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\MessageBag;

class ApiResponse
{
    /**
     * @param  array<string, mixed>|object|null  $meta
     * @param  array<string, mixed>|MessageBag|list<string>|null  $errors
     */
    public static function success(
        mixed $data = null,
        string $message = 'OK',
        array|object|null $meta = null,
        int $status = 200
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => $data,
            'meta' => $meta ?? new \stdClass,
            'errors' => null,
        ], $status);
    }

    /**
     * @param  array<string, mixed>|MessageBag|list<string>|null  $errors
     */
    public static function error(
        string $message,
        int $status = 400,
        array|MessageBag|null $errors = null,
        mixed $data = null
    ): JsonResponse {
        $normalized = self::normalizeErrors($errors);

        return response()->json([
            'message' => $message,
            'data' => $data,
            'meta' => new \stdClass,
            'errors' => $normalized,
        ], $status);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): JsonResponse
    {
        return self::error($message, 422, $errors);
    }

    /**
     * @return array<string, mixed>
     */
    public static function paginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>|MessageBag|list<string>|null  $errors
     * @return array<string, mixed>|null
     */
    private static function normalizeErrors(array|MessageBag|null $errors): ?array
    {
        if ($errors === null) {
            return null;
        }

        if ($errors instanceof MessageBag) {
            return $errors->toArray();
        }

        return $errors;
    }
}
