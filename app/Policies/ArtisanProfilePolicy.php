<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ArtisanProfile;
use App\Models\User;
use App\Policies\Concerns\AllowsStaff;

class ArtisanProfilePolicy
{
    use AllowsStaff;

    public function viewAny(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function view(User $user, ArtisanProfile $artisanProfile): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $user->role === UserRole::Artisan && $artisanProfile->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function update(User $user, ArtisanProfile $artisanProfile): bool
    {
        if ($this->isStaff($user)) {
            return true;
        }

        return $user->role === UserRole::Artisan && $artisanProfile->user_id === $user->id;
    }

    public function delete(User $user, ArtisanProfile $artisanProfile): bool
    {
        return $this->isStaff($user);
    }

    public function approve(User $user, ArtisanProfile $artisanProfile): bool
    {
        return $this->isStaff($user);
    }
}
