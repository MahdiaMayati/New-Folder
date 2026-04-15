<?php

namespace App\Http\Controllers\Api\V1\Common;

use App\Enums\ArtisanApprovalStatus;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\ArtisanDetailResource;
use App\Http\Resources\Api\V1\ArtisanListResource;
use App\Models\ArtisanProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanPublicController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = ArtisanProfile::query()
            ->with(['user', 'serviceCategories'])
            ->where('approval_status', ArtisanApprovalStatus::Approved);

        if ($request->boolean('accepting_only')) {
            $query->where('is_accepting_orders', true);
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->input('category_id');
            $query->whereHas('serviceCategories', fn ($q) => $q->where('service_categories.id', $categoryId));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->toString().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('specialty_title', 'like', $term)
                    ->orWhere('bio', 'like', $term)
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term));
            });
        }

        if ($request->filled('min_rating')) {
            $query->where('average_rating', '>=', (float) $request->input('min_rating'));
        }

        $sort = $request->string('sort')->toString();
        match ($sort) {
            'rating' => $query->orderByDesc('average_rating')->orderByDesc('completed_orders_count'),
            'completed' => $query->orderByDesc('completed_orders_count'),
            default => $query->orderByDesc('average_rating')->orderBy('id'),
        };

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated(
            ArtisanListResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function topRated(Request $request): JsonResponse
    {
        $request->merge(['sort' => 'rating', 'accepting_only' => true]);

        return $this->index($request);
    }

    public function nearby(Request $request): JsonResponse
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['sometimes', 'numeric', 'min:1', 'max:200'],
            'category_id' => ['sometimes', 'integer', 'exists:service_categories,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $lat = (float) $request->input('latitude');
        $lng = (float) $request->input('longitude');
        $radius = (float) $request->input('radius_km', 25);

        $haversine = '(6371 * acos(least(1, greatest(-1, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))))';

        $query = ArtisanProfile::query()
            ->with(['user', 'serviceCategories'])
            ->where('approval_status', ArtisanApprovalStatus::Approved)
            ->where('is_accepting_orders', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, $radius]);

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->input('category_id');
            $query->whereHas('serviceCategories', fn ($q) => $q->where('service_categories.id', $categoryId));
        }

        $query->orderByRaw("{$haversine} asc", [$lat, $lng, $lat]);

        $paginator = $query->paginate((int) $request->input('per_page', 20));

        return $this->paginated(
            ArtisanListResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function show(ArtisanProfile $artisanProfile): JsonResponse
    {
        abort_unless($artisanProfile->approval_status === ArtisanApprovalStatus::Approved, 404);

        $artisanProfile->load(['user', 'serviceCategories']);

        return $this->ok(new ArtisanDetailResource($artisanProfile));
    }
}
