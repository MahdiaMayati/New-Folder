<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderAttachment;
use App\Models\User;
use App\Policies\Concerns\AllowsStaff;

class OrderAttachmentPolicy
{
    use AllowsStaff;

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function addToOrder(User $user, Order $order): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($user->role !== UserRole::Customer || $order->customer_id !== $user->id) {
            return false;
        }

        return in_array($order->status, [OrderStatus::Pending, OrderStatus::Accepted], true);
    }

    public function delete(User $user, OrderAttachment $orderAttachment): bool
    {
        return $this->isStaff($user);
    }
}
