<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $this->viewAny($user)
            && ($user->role !== UserRole::Veterinarian || (int) $appointment->veterinarian_id === $user->getKey());
    }

    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, [UserRole::Admin, UserRole::Receptionist], true);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $this->view($user, $appointment)
            && ($user->role !== UserRole::Receptionist || $appointment->status !== AppointmentStatus::Completed);
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->is_active && $user->role === UserRole::Admin;
    }

    /** @param array<string, mixed> $input */
    public function saveFields(User $user, Appointment $appointment, array $input): bool
    {
        if (! ($appointment->exists ? $this->update($user, $appointment) : $this->create($user))) {
            return false;
        }

        $fields = match ($user->role) {
            UserRole::Admin => ['pet_id', 'veterinarian_id', 'scheduled_at', 'service', 'status', 'notes'],
            UserRole::Receptionist => ['pet_id', 'veterinarian_id', 'scheduled_at', 'service', 'status'],
            UserRole::Veterinarian => ['status', 'notes'],
        };

        if (array_diff(array_keys($input), $fields) !== []) {
            return false;
        }

        if (! array_key_exists('status', $input) || $user->role === UserRole::Admin) {
            return true;
        }

        $status = $input['status'] instanceof AppointmentStatus ? $input['status']->value : $input['status'];

        if ($appointment->exists && $status === $appointment->status->value) {
            return true;
        }

        if (! $appointment->exists) {
            return in_array($status, [AppointmentStatus::Scheduled->value, AppointmentStatus::Confirmed->value], true);
        }

        return match ($user->role) {
            UserRole::Receptionist => in_array($status, [
                AppointmentStatus::Scheduled->value,
                AppointmentStatus::Confirmed->value,
                AppointmentStatus::Cancelled->value,
                AppointmentStatus::NoShow->value,
            ], true),
            UserRole::Veterinarian => in_array($status, [
                AppointmentStatus::Completed->value,
                AppointmentStatus::NoShow->value,
            ], true),
        };
    }
}
