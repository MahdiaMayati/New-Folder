<?php

namespace App\Policies;

use App\Enums\AccountStatus;
use App\Enums\ArtisanApprovalStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\AllowsStaff;

class OrderPolicy
{
    use AllowsStaff;

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, Order $order): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role === UserRole::Customer && $order->customer_id === $user->id) {
            return true;
        }

        if ($user->role === UserRole::Artisan) {
            $profile = $user->artisanProfile;

            if (! $profile) {
                return false;
            }

            if ($order->artisan_profile_id === $profile->id) {
                return true;
            }

            if ($order->status === OrderStatus::Pending
                && $order->artisan_profile_id === null
                && $profile->approval_status === ArtisanApprovalStatus::Approved
                && $profile->serviceCategories()->where('service_categories.id', $order->service_category_id)->exists()) {
                return true;
            }
        }

        return false;
    }

    public function create(User $user): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $user->role === UserRole::Customer
            && $user->account_status === AccountStatus::Active;
    }

    public function update(User $user, Order $order): bool
    {
        return $this->isStaff($user);
    }

    public function delete(User $user, Order $order): bool
    {
        return $this->isStaff($user);
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Customer || $order->customer_id !== $user->id) {
            return false;
        }

        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Accepted], true);
    }

    public function accept(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Artisan) {
            return false;
        }

        $profile = $user->artisanProfile;

        if (! $profile) {
            return false;
        }

        if ($order->status !== OrderStatus::Pending) {
            return false;
        }

        if ($profile->approval_status !== ArtisanApprovalStatus::Approved) {
            return false;
        }

        if (! $profile->is_accepting_orders) {
            return false;
        }

        if (! $profile->serviceCategories()->where('service_categories.id', $order->service_category_id)->exists()) {
            return false;
        }

        if ($order->artisan_profile_id !== null && $order->artisan_profile_id !== $profile->id) {
            return false;
        }

        return true;
    }

    public function reject(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Artisan) {
            return false;
        }

        $profile = $user->artisanProfile;

        if (! $profile || $order->status !== OrderStatus::Pending) {
            return false;
        }

        return $order->artisan_profile_id === $profile->id;
    }

    public function markInProgress(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Artisan) {
            return false;
        }

        $profile = $user->artisanProfile;

        if (! $profile) {
            return false;
        }

        return $order->status === OrderStatus::Accepted
            && $order->artisan_profile_id === $profile->id;
    }

    public function complete(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Artisan) {
            return false;
        }

        $profile = $user->artisanProfile;

        if (! $profile) {
            return false;
        }

        return $order->status === OrderStatus::InProgress
            && $order->artisan_profile_id === $profile->id;
    }

    public function addAttachment(User $user, Order $order): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role !== UserRole::Customer || $order->customer_id !== $user->id) {
            return false;
        }

        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Accepted], true);
    }
}
