<?php

namespace App\Services\Orders;

use App\Enums\ArtisanApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderStatusDatabaseNotification;
use App\Support\ApiEnvelope;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class OrderWorkflowService
{
    public function accept(User $user, Order $order): Order
    {
        return DB::transaction(function () use ($user, $order): Order {
            $profile = $user->artisanProfile;
            abort_if(! $profile, 403);

            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Pending) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order is no longer available for acceptance.', 409)
                );
            }

            if ($locked->artisan_profile_id !== null && (int) $locked->artisan_profile_id !== (int) $profile->id) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order was already assigned to another artisan.', 409)
                );
            }

            if ($profile->approval_status !== ArtisanApprovalStatus::Approved) {
                throw new HttpResponseException(
                    ApiEnvelope::error('Your artisan profile is not approved.', 403)
                );
            }

            if (! $profile->is_accepting_orders) {
                throw new HttpResponseException(
                    ApiEnvelope::error('You are not currently accepting orders.', 403)
                );
            }

            if (! $profile->serviceCategories()->where('service_categories.id', $locked->service_category_id)->exists()) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order category is not linked to your profile.', 403)
                );
            }

            $locked->update([
                'artisan_profile_id' => $profile->id,
                'status' => OrderStatus::Accepted,
            ]);

            $locked->refresh();
            $locked->customer?->notify(new OrderStatusDatabaseNotification(
                $locked,
                'Order accepted',
                'An artisan accepted your service request.',
            ));

            return $locked;
        });
    }

    public function reject(User $user, Order $order): Order
    {
        return DB::transaction(function () use ($user, $order): Order {
            $profile = $user->artisanProfile;
            abort_if(! $profile, 403);

            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Pending) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order can no longer be rejected.', 409)
                );
            }

            if ((int) $locked->artisan_profile_id !== (int) $profile->id) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order is not assigned to you.', 409)
                );
            }

            $locked->update([
                'artisan_profile_id' => null,
            ]);

            return $locked->fresh();
        });
    }

    public function markInProgress(User $user, Order $order): Order
    {
        return DB::transaction(function () use ($user, $order): Order {
            $profile = $user->artisanProfile;
            abort_if(! $profile, 403);

            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::Accepted) {
                throw new HttpResponseException(
                    ApiEnvelope::error('Order must be accepted before it can be marked in progress.', 409)
                );
            }

            if ((int) $locked->artisan_profile_id !== (int) $profile->id) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order is not assigned to you.', 409)
                );
            }

            $locked->update(['status' => OrderStatus::InProgress]);
            $locked->refresh();

            $locked->customer?->notify(new OrderStatusDatabaseNotification(
                $locked,
                'Work in progress',
                'The artisan started working on your order.',
            ));

            return $locked;
        });
    }

    public function complete(User $user, Order $order, ?string $completionNotes = null): Order
    {
        return DB::transaction(function () use ($user, $order, $completionNotes): Order {
            $profile = $user->artisanProfile;
            abort_if(! $profile, 403);

            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OrderStatus::InProgress) {
                throw new HttpResponseException(
                    ApiEnvelope::error('Order must be in progress before it can be completed.', 409)
                );
            }

            if ((int) $locked->artisan_profile_id !== (int) $profile->id) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order is not assigned to you.', 409)
                );
            }

            $payload = [
                'status' => OrderStatus::Completed,
                'completed_at' => now(),
            ];
            if ($completionNotes !== null) {
                $payload['completion_notes'] = $completionNotes;
            }
            $locked->update($payload);
            $locked->refresh();

            $artisanProfile = $locked->artisanProfile;
            if ($artisanProfile) {
                $artisanProfile->syncCompletedOrdersCount();
            }

            $locked->customer?->notify(new OrderStatusDatabaseNotification(
                $locked,
                'Order completed',
                'Your service order has been marked as completed.',
            ));

            return $locked;
        });
    }

    public function cancel(User $user, Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($user, $order, $reason): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($user->role !== UserRole::Customer || (int) $locked->customer_id !== (int) $user->id) {
                abort(403);
            }

            if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Accepted], true)) {
                throw new HttpResponseException(
                    ApiEnvelope::error('This order cannot be cancelled in its current state.', 409)
                );
            }

            $artisan = $locked->artisanProfile?->user;

            $locked->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_reason' => $reason,
            ]);
            $locked->refresh();

            $artisan?->notify(new OrderStatusDatabaseNotification(
                $locked,
                'Order cancelled',
                'A customer cancelled a service request.',
            ));

            return $locked;
        });
    }
}
