<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\ArtisanApprovalStatus;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanReviewController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 403, 'Artisan profile not found.');
        abort_unless($profile->approval_status === ArtisanApprovalStatus::Approved, 403, 'Artisan is not approved.');

        $paginator = Review::query()
            ->where('artisan_profile_id', $profile->id)
            ->with(['customer', 'order'])
            ->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginated(
            ReviewResource::collection($paginator->getCollection()),
            $paginator,
            'OK',
            [
                'summary' => [
                    'average_rating' => $profile->average_rating !== null ? (float) $profile->average_rating : null,
                    'completed_orders_count' => $profile->completed_orders_count,
                ],
            ]
        );
    }
}
