<?php

namespace Tests\Feature;

use App\Actions\SaveAppointment;
use App\Actions\SaveStaffAccount;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PawCareWritesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertIsolatedSqlite();
        $this->artisan('migrate')->assertSuccessful();
        $this->travelTo(CarbonImmutable::parse('2027-01-08 01:00:00 UTC'));
    }

    public function test_admin_can_create_and_update_staff_with_protected_fields(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $save = app(SaveStaffAccount::class);

        $staff = $save($admin, [
            'name' => 'Test Staff',
            'email' => 'staff@example.test',
            'password' => 'testing-password',
            'role' => UserRole::Veterinarian->value,
        ]);
        $updated = $save($admin, ['role' => UserRole::Receptionist->value, 'is_active' => false], $staff);

        $this->assertSame(UserRole::Receptionist, $updated->fresh()->role);
        $this->assertFalse($updated->fresh()->is_active);
        $this->assertTrue(Hash::check('testing-password', $updated->password));
        $this->assertFalse($updated->isFillable('role'));
        $this->assertFalse($updated->isFillable('is_active'));
    }

    public function test_receptionist_cannot_escalate_staff_privileges_through_the_write_action(): void
    {
        $receptionist = User::factory()->role(UserRole::Receptionist)->create();

        $this->expectException(AuthorizationException::class);

        try {
            app(SaveStaffAccount::class)($receptionist, ['role' => 'admin'], $receptionist);
        } finally {
            $this->assertSame(UserRole::Receptionist, $receptionist->fresh()->role);
        }
    }

    public function test_admin_cannot_write_authentication_metadata_through_the_staff_action(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $staff = User::factory()->unverified()->create();

        $this->expectException(AuthorizationException::class);

        try {
            app(SaveStaffAccount::class)($admin, ['email_verified_at' => now()], $staff);
        } finally {
            $this->assertNull($staff->fresh()->email_verified_at);
        }
    }

    public function test_receptionist_can_create_and_reschedule_a_booking_in_clinic_time(): void
    {
        $receptionist = User::factory()->role(UserRole::Receptionist)->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $pet = Pet::factory()->create();
        $save = app(SaveAppointment::class);

        $appointment = $save($receptionist, [
            'pet_id' => $pet->id,
            'veterinarian_id' => (string) $veterinarian->id,
            'scheduled_at' => '2027-01-08 09:30',
            'service' => 'Checkup',
        ]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'scheduled_at' => '2027-01-08 01:30:00', 'status' => 'scheduled']);

        $save($receptionist, ['scheduled_at' => '2027-01-08 10:00:30', 'status' => 'confirmed'], $appointment);

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'scheduled_at' => '2027-01-08 02:00:30', 'status' => 'confirmed']);
    }

    public function test_assigned_veterinarian_can_record_a_clinical_outcome_for_a_past_appointment(): void
    {
        $appointment = Appointment::factory()->create(['scheduled_at' => '2027-01-07 01:00:00']);

        app(SaveAppointment::class)($appointment->veterinarian, [
            'status' => AppointmentStatus::Completed,
            'notes' => 'Follow-up advised.',
        ], $appointment);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
            'notes' => 'Follow-up advised.',
            'scheduled_at' => '2027-01-07 01:00:00',
        ]);
    }

    #[DataProvider('restrictedAppointmentChanges')]
    public function test_write_action_rejects_protected_fields_and_statuses(UserRole $role, array $change): void
    {
        $actor = User::factory()->role($role)->create();
        $appointment = $role === UserRole::Veterinarian
            ? Appointment::factory()->for($actor, 'veterinarian')->create()
            : Appointment::factory()->create();
        $original = $appointment->fresh()->getAttributes();

        $this->expectException(AuthorizationException::class);

        try {
            app(SaveAppointment::class)($actor, $change, $appointment);
        } finally {
            $this->assertSame($original, $appointment->fresh()->getAttributes());
        }
    }

    public static function restrictedAppointmentChanges(): array
    {
        return [
            'veterinarian cannot reassign' => [UserRole::Veterinarian, ['veterinarian_id' => 999]],
            'veterinarian cannot reschedule' => [UserRole::Veterinarian, ['scheduled_at' => '2027-01-08 10:00']],
            'veterinarian cannot confirm a booking' => [UserRole::Veterinarian, ['status' => 'confirmed']],
            'receptionist cannot write clinical notes' => [UserRole::Receptionist, ['notes' => 'Protected']],
            'receptionist cannot complete an appointment' => [UserRole::Receptionist, ['status' => 'completed']],
        ];
    }

    public function test_write_action_rechecks_ownership_and_activation_after_records_change(): void
    {
        $appointment = Appointment::factory()->create();
        $previousVeterinarian = $appointment->veterinarian;
        $nextVeterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $save = app(SaveAppointment::class);
        $admin = User::factory()->role(UserRole::Admin)->create();
        $save($admin, ['veterinarian_id' => $nextVeterinarian->id], $appointment);

        foreach ([$previousVeterinarian, $nextVeterinarian] as $actor) {
            if ($actor->is($nextVeterinarian)) {
                User::query()->whereKey($actor->id)->update(['is_active' => false]);
            }

            try {
                $save($actor, ['notes' => 'Unauthorized'], $appointment);
                $this->fail('The stale appointment or staff state allowed a write.');
            } catch (AuthorizationException) {
                $this->assertNull($appointment->fresh()->notes);
            }
        }
    }

    #[DataProvider('ineligibleVeterinarians')]
    public function test_booking_rejects_ineligible_veterinarians(?UserRole $role, bool $active): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $pet = Pet::factory()->create();
        $id = $role === null ? 9999 : User::factory()->role($role)->state(['is_active' => $active])->create()->id;

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Select an active veterinarian.');

        try {
            app(SaveAppointment::class)($actor, [
                'pet_id' => $pet->id,
                'veterinarian_id' => $id,
                'scheduled_at' => '2027-01-08 09:30',
                'service' => 'Checkup',
            ]);
        } finally {
            $this->assertDatabaseCount('appointments', 0);
        }
    }

    public static function ineligibleVeterinarians(): array
    {
        return [
            'missing user' => [null, false],
            'inactive veterinarian' => [UserRole::Veterinarian, false],
            'active receptionist' => [UserRole::Receptionist, true],
            'active administrator' => [UserRole::Admin, true],
        ];
    }

    public function test_unchanged_historical_assignment_and_time_remain_valid_when_editing(): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $appointment = Appointment::factory()->create(['scheduled_at' => '2027-01-07 01:00:00']);
        $formerVeterinarian = $appointment->veterinarian;
        $formerVeterinarian->role = UserRole::Receptionist;
        $formerVeterinarian->is_active = false;
        $formerVeterinarian->save();

        app(SaveAppointment::class)($actor, [
            'veterinarian_id' => (string) $formerVeterinarian->id,
            'scheduled_at' => '2027-01-07 09:00',
            'status' => 'no_show',
        ], $appointment);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'veterinarian_id' => $formerVeterinarian->id,
            'scheduled_at' => '2027-01-07 01:00:00',
            'status' => 'no_show',
        ]);
    }

    public function test_reassignment_to_an_inactive_veterinarian_preserves_the_existing_booking(): void
    {
        $actor = User::factory()->role(UserRole::Admin)->create();
        $appointment = Appointment::factory()->create();
        $inactive = User::factory()->role(UserRole::Veterinarian)->inactive()->create();

        $this->expectException(ValidationException::class);

        try {
            app(SaveAppointment::class)($actor, ['veterinarian_id' => $inactive->id], $appointment);
        } finally {
            $this->assertSame($appointment->veterinarian_id, $appointment->fresh()->veterinarian_id);
        }
    }

    #[DataProvider('pastBookingTimes')]
    public function test_new_bookings_require_a_strictly_future_clinic_time(string $time): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $pet = Pet::factory()->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The appointment time must be in the future.');

        try {
            app(SaveAppointment::class)($actor, [
                'pet_id' => $pet->id,
                'veterinarian_id' => $veterinarian->id,
                'scheduled_at' => $time,
                'service' => 'Checkup',
            ]);
        } finally {
            $this->assertDatabaseCount('appointments', 0);
        }
    }

    public static function pastBookingTimes(): array
    {
        return [
            'one minute before now in Manila' => ['2027-01-08 08:59'],
            'exactly now in Manila' => ['2027-01-08 09:00'],
        ];
    }

    public function test_rescheduling_to_the_past_is_rejected_without_changing_the_booking(): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $appointment = Appointment::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The appointment time must be in the future.');

        try {
            app(SaveAppointment::class)($actor, ['scheduled_at' => '2027-01-08 08:59'], $appointment);
        } finally {
            $this->assertTrue($appointment->scheduled_at->equalTo($appointment->fresh()->scheduled_at));
        }
    }
}
