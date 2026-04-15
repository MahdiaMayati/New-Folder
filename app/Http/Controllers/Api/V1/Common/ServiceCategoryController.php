<?php

namespace App\Http\Controllers\Api\V1\Common;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\ServiceCategoryResource;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceCategoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = ServiceCategory::query()
            ->where('is_active', true);

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term);
            });
        }

        $paginator = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate((int) $request->input('per_page', 50));

        return $this->paginated(
            ServiceCategoryResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function show(ServiceCategory $category): JsonResponse
    {
        abort_unless($category->is_active, 404);

        return $this->ok(new ServiceCategoryResource($category));
    }
}
