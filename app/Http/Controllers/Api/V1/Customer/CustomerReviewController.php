<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Customer\StoreReviewRequest;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Models\Order;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerReviewController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $paginator = Review::query()
            ->where('customer_id', $request->user()->id)
            ->with(['artisanProfile.user'])
            ->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginated(
            ReviewResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function store(StoreReviewRequest $request, Order $order): JsonResponse
    {
        $artisanProfileId = $order->artisan_profile_id;
        abort_if(! $artisanProfileId, 422, 'Order has no artisan to review.');

        $review = Review::query()->create([
            'order_id' => $order->id,
            'customer_id' => $request->user()->id,
            'artisan_profile_id' => $artisanProfileId,
            'rating' => $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        $review->artisanProfile?->syncAverageRating();

        $review->load(['artisanProfile.user', 'customer']);

        return $this->created(new ReviewResource($review), 'Review submitted.');
    }
}
