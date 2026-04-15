<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Policies\Concerns\AllowsStaff;

class ReviewPolicy
{
    use AllowsStaff;

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, Review $review): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role === UserRole::Customer && $review->customer_id === $user->id) {
            return true;
        }

        if ($user->role === UserRole::Artisan) {
            $profile = $user->artisanProfile;

            return $profile && $review->artisan_profile_id === $profile->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function createForOrder(User $user, Order $order): bool
    {
        if ($user->role !== UserRole::Customer || $order->customer_id !== $user->id) {
            return false;
        }

        if ($order->status !== OrderStatus::Completed) {
            return false;
        }

        return ! $order->review()->exists();
    }

    public function update(User $user, Review $review): bool
    {
        return $this->isStaff($user);
    }

    public function delete(User $user, Review $review): bool
    {
        return $this->isStaff($user);
    }
}
