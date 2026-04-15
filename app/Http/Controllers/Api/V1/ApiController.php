<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiEnvelope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

abstract class ApiController extends Controller
{
    use AuthorizesRequests;

    protected function ok(mixed $data = null, string $message = 'OK', ?array $meta = null, int $status = 200): JsonResponse
    {
        return ApiEnvelope::success($data, $message, $meta, $status);
    }

    protected function created(mixed $data, string $message = 'Created'): JsonResponse
    {
        return $this->ok($data, $message, null, 201);
    }

    /**
     * @param  ResourceCollection<int, mixed>  $collection
     */
    protected function paginated(ResourceCollection $collection, LengthAwarePaginator $paginator, string $message = 'OK', ?array $extraMeta = null): JsonResponse
    {
        $meta = [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];

        if ($extraMeta !== null) {
            $meta = array_merge($meta, $extraMeta);
        }

        return ApiEnvelope::success(
            $collection->resolve(),
            $message,
            $meta
        );
    }
}
