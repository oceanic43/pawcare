<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaveAppointment
{
    /** @param array<string, mixed> $input */
    public function __invoke(User $actor, array $input, ?Appointment $appointment = null): Appointment
    {
        return DB::transaction(function () use ($actor, $input, $appointment): Appointment {
            $actor = User::query()->lockForUpdate()->find($actor->getKey()) ?? throw new AuthorizationException;
            $appointment = $appointment === null ? new Appointment : Appointment::query()->lockForUpdate()->findOrFail($appointment->getKey());

            Gate::forUser($actor)->authorize('saveFields', [$appointment, $input]);

            $required = $appointment->exists ? ['sometimes', 'required'] : ['required'];
            $data = Validator::make($input, [
                'pet_id' => [...$required, 'bail', 'integer', 'min:1', Rule::exists(Pet::class, 'id')],
                'veterinarian_id' => [...$required, 'integer', 'min:1'],
                'scheduled_at' => [...$required, 'date_format:Y-m-d H:i,Y-m-d H:i:s'],
                'service' => [...$required, 'string', 'max:120'],
                'status' => ['sometimes', 'required', Rule::enum(AppointmentStatus::class)],
                'notes' => ['nullable', 'string', 'max:2000'],
            ])->validate();

            if (isset($data['veterinarian_id']) && (int) $data['veterinarian_id'] !== (int) $appointment->veterinarian_id) {
                $veterinarian = User::query()->eligibleVeterinarians()->lockForUpdate()->find($data['veterinarian_id']);

                if ($veterinarian === null) {
                    throw ValidationException::withMessages([
                        'veterinarian_id' => 'Select an active veterinarian.',
                    ]);
                }
            }

            if (isset($data['scheduled_at'])) {
                $scheduledAt = CarbonImmutable::parse($data['scheduled_at'], config('pawcare.clinic_timezone'))->utc();
                $original = $appointment->scheduled_at;
                $comparable = strlen($data['scheduled_at']) === 16 ? $original?->startOfMinute() : $original;

                if ($comparable !== null && $scheduledAt->equalTo($comparable)) {
                    unset($data['scheduled_at']);
                } elseif (! $scheduledAt->isFuture()) {
                    throw ValidationException::withMessages([
                        'scheduled_at' => 'The appointment time must be in the future.',
                    ]);
                } else {
                    $data['scheduled_at'] = $scheduledAt;
                }
            }

            $appointment->fill($data)->save();

            return $appointment;
        });
    }
}
