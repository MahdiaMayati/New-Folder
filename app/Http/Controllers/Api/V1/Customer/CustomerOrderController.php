<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Customer\CancelOrderRequest;
use App\Http\Requests\Api\V1\Customer\StoreOrderAttachmentsRequest;
use App\Http\Requests\Api\V1\Customer\StoreOrderRequest;
use App\Http\Resources\Api\V1\OrderAttachmentResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Http\Resources\Api\V1\OrderStatusLogResource;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Notifications\OrderStatusDatabaseNotification;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerOrderController extends ApiController
{
    public function __construct(
        protected OrderWorkflowService $orders
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Order::query()
            ->where('customer_id', $request->user()->id)
            ->with(['serviceCategory', 'artisanProfile.user', 'attachments'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $paginator = $query->paginate((int) $request->input('per_page', 15));

        return $this->paginated(
            OrderResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = Order::query()->create([
            'customer_id' => $request->user()->id,
            'service_category_id' => $request->validated('service_category_id'),
            'artisan_profile_id' => $request->validated('artisan_profile_id'),
            'title' => $request->validated('title'),
            'description' => $request->validated('description'),
            'scheduled_at' => $request->validated('scheduled_at'),
            'address' => $request->validated('address'),
            'latitude' => $request->validated('latitude'),
            'longitude' => $request->validated('longitude'),
        ]);

        $order->load(['serviceCategory', 'artisanProfile.user', 'attachments']);

        if ($order->artisan_profile_id) {
            $order->artisanProfile?->user?->notify(new OrderStatusDatabaseNotification(
                $order,
                'New service request',
                'You have a new service request assigned to you.',
            ));
        }

        return $this->created(new OrderResource($order), 'Order created.');
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $order->load(['serviceCategory', 'artisanProfile.user', 'attachments', 'customer']);

        return $this->ok(new OrderResource($order));
    }

    public function cancel(CancelOrderRequest $request, Order $order): JsonResponse
    {
        $this->authorize('cancel', $order);

        $order = $this->orders->cancel(
            $request->user(),
            $order,
            $request->validated('cancelled_reason')
        );

        $order->load(['serviceCategory', 'artisanProfile.user', 'attachments']);

        return $this->ok(new OrderResource($order), 'Order cancelled.');
    }

    public function statusTimeline(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $logs = $order->statusLogs()
            ->with('changedBy')
            ->orderByDesc('created_at')
            ->get();

        return $this->ok(OrderStatusLogResource::collection($logs));
    }

    public function storeAttachments(StoreOrderAttachmentsRequest $request, Order $order): JsonResponse
    {
        $this->authorize('addAttachment', $order);

        $created = [];

        foreach ($request->file('images', []) as $file) {
            $path = $file->store("order-attachments/{$order->id}", 'public');
            $created[] = OrderAttachment::query()->create([
                'order_id' => $order->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ]);
        }

        $order->load('attachments');

        return $this->created(
            OrderAttachmentResource::collection(collect($created)),
            'Images uploaded.'
        );
    }
}
