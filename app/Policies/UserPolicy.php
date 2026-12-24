<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }

    public function view(User $user, User $staff): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $staff): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, User $staff): bool
    {
        return $this->viewAny($user) && ! $user->is($staff);
    }

    /** @param array<string, mixed> $input */
    public function saveFields(User $user, User $staff, array $input): bool
    {
        if (! ($staff->exists ? $this->update($user, $staff) : $this->create($user))
            || array_diff(array_keys($input), ['name', 'email', 'password', 'role', 'is_active']) !== []) {
            return false;
        }

        if (! $user->is($staff)) {
            return true;
        }

        return in_array($input['role'] ?? UserRole::Admin, [UserRole::Admin, UserRole::Admin->value], true)
            && in_array($input['is_active'] ?? true, [true, 1, '1'], true);
    }
}
