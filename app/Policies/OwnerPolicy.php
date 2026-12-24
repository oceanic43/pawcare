<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Owner;
use App\Models\User;

class OwnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Owner $owner): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, [UserRole::Admin, UserRole::Receptionist], true);
    }

    public function update(User $user, Owner $owner): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Owner $owner): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }
}
