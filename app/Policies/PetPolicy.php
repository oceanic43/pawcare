<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Pet;
use App\Models\User;

class PetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Pet $pet): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, [UserRole::Admin, UserRole::Receptionist], true);
    }

    public function update(User $user, Pet $pet): bool
    {
        return $this->create($user);
    }

    public function delete(User $user, Pet $pet): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }
}
