<?php

namespace App\Policies;

use App\Enums\AccountStatus;
use App\Enums\SupportTicketStatus;
use App\Enums\UserRole;
use App\Models\SupportTicket;
use App\Models\User;
use App\Policies\Concerns\AllowsStaff;

class SupportTicketPolicy
{
    use AllowsStaff;

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, SupportTicket $supportTicket): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $supportTicket->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return in_array($user->role, [UserRole::Customer, UserRole::Artisan], true)
            && $user->account_status === AccountStatus::Active;
    }

    public function update(User $user, SupportTicket $supportTicket): bool
    {
        return $this->isStaff($user);
    }

    public function delete(User $user, SupportTicket $supportTicket): bool
    {
        return $this->isStaff($user);
    }

    public function reply(User $user, SupportTicket $supportTicket): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        if ($supportTicket->user_id !== $user->id) {
            return false;
        }

        return $supportTicket->status !== SupportTicketStatus::Closed;
    }
}
