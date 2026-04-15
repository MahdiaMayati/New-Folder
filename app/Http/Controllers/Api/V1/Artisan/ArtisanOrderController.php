<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Enums\ArtisanApprovalStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Artisan\CompleteOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\ArtisanProfile;
use App\Models\Order;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanOrderController extends ApiController
{
    public function __construct(
        protected OrderWorkflowService $orders
    ) {}

    protected function approvedProfile(Request $request): ArtisanProfile
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 403, 'Artisan profile not found.');
        abort_unless($profile->approval_status === ArtisanApprovalStatus::Approved, 403, 'Artisan is not approved.');

        return $profile;
    }

    public function incoming(Request $request): JsonResponse
    {
        $profile = $this->approvedProfile($request);

        $categoryIds = $profile->serviceCategories()->pluck('service_categories.id');

        $query = Order::query()
            ->where('status', OrderStatus::Pending)
            ->where(function ($q) use ($profile, $categoryIds): void {
                $q->where('artisan_profile_id', $profile->id)
                    ->orWhere(function ($q2) use ($categoryIds): void {
                        $q2->whereNull('artisan_profile_id')
                            ->whereIn('service_category_id', $categoryIds);
                    });
            })
            ->with(['serviceCategory', 'customer', 'attachments'])
            ->orderByDesc('created_at');

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated(
            OrderResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function assigned(Request $request): JsonResponse
    {
        $profile = $this->approvedProfile($request);

        $query = Order::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereNotIn('status', [OrderStatus::Cancelled])
            ->with(['serviceCategory', 'customer', 'attachments', 'artisanProfile.user'])
            ->orderByDesc('created_at');

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated(
            OrderResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function active(Request $request): JsonResponse
    {
        $profile = $this->approvedProfile($request);

        $query = Order::query()
            ->where('artisan_profile_id', $profile->id)
            ->whereIn('status', [
                OrderStatus::Accepted,
                OrderStatus::InProgress,
                OrderStatus::Disputed,
            ])
            ->with(['serviceCategory', 'customer', 'attachments'])
            ->orderByDesc('updated_at');

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated(
            OrderResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function completed(Request $request): JsonResponse
    {
        $profile = $this->approvedProfile($request);

        $query = Order::query()
            ->where('artisan_profile_id', $profile->id)
            ->where('status', OrderStatus::Completed)
            ->with(['serviceCategory', 'customer', 'attachments'])
            ->orderByDesc('completed_at');

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated(
            OrderResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->approvedProfile($request);
        $this->authorize('view', $order);

        $order->load(['serviceCategory', 'customer', 'attachments', 'artisanProfile.user']);

        return $this->ok(new OrderResource($order));
    }

    public function accept(Request $request, Order $order): JsonResponse
    {
        $this->approvedProfile($request);
        $this->authorize('accept', $order);

        $order = $this->orders->accept($request->user(), $order);
        $order->load(['serviceCategory', 'customer', 'attachments', 'artisanProfile.user']);

        return $this->ok(new OrderResource($order), 'Order accepted.');
    }

    public function reject(Request $request, Order $order): JsonResponse
    {
        $this->approvedProfile($request);
        $this->authorize('reject', $order);

        $order = $this->orders->reject($request->user(), $order);
        $order->load(['serviceCategory', 'customer', 'attachments', 'artisanProfile.user']);

        return $this->ok(new OrderResource($order), 'Order rejected.');
    }

    public function start(Request $request, Order $order): JsonResponse
    {
        $this->approvedProfile($request);
        $this->authorize('markInProgress', $order);

        $order = $this->orders->markInProgress($request->user(), $order);
        $order->load(['serviceCategory', 'customer', 'attachments', 'artisanProfile.user']);

        return $this->ok(new OrderResource($order), 'Order marked in progress.');
    }

    public function complete(CompleteOrderRequest $request, Order $order): JsonResponse
    {
        $this->approvedProfile($request);
        $this->authorize('complete', $order);

        $order = $this->orders->complete(
            $request->user(),
            $order,
            $request->validated('completion_notes')
        );
        $order->load(['serviceCategory', 'customer', 'attachments', 'artisanProfile.user']);

        return $this->ok(new OrderResource($order), 'Order completed.');
    }
}
