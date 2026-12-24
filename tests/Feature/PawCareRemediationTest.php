<?php

namespace Tests\Feature;

use App\Actions\DeleteStaffAccount;
use App\Actions\SaveAppointment;
use App\Actions\SaveStaffAccount;
use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PawCareRemediationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
        $this->travelTo(CarbonImmutable::parse('2027-01-08 01:00:00 UTC'));
    }

    #[DataProvider('selfLockoutAttempts')]
    public function test_administrators_cannot_lock_themselves_out(bool $anotherAdmin, ?array $changes): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        if ($anotherAdmin) {
            User::factory()->role(UserRole::Admin)->create();
        }

        $gate = Gate::forUser($admin);
        $this->assertFalse($changes === null
            ? $gate->allows('delete', $admin) : $gate->allows('saveFields', [$admin, $changes]));

        $write = $changes === null ? fn () => app(DeleteStaffAccount::class)($admin, $admin)
            : fn () => app(SaveStaffAccount::class)($admin, $changes, $admin);

        $this->expectException(AuthorizationException::class);

        try {
            $write();
        } finally {
            $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin', 'is_active' => true]);
        }
    }

    public static function selfLockoutAttempts(): array
    {
        return [
            'last administrator deactivation' => [false, ['is_active' => false]],
            'last administrator demotion' => [false, ['role' => 'receptionist']],
            'last administrator deletion' => [false, null],
            'self deactivation with backup' => [true, ['is_active' => 0]],
            'self demotion with backup' => [true, ['role' => UserRole::Veterinarian]],
            'self deletion with backup' => [true, null],
        ];
    }

    public function test_admin_can_manage_other_staff_but_a_stale_actor_cannot_remove_the_remaining_admin(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $deactivated = User::factory()->role(UserRole::Admin)->create();
        $demoted = User::factory()->role(UserRole::Admin)->create();
        $removed = User::factory()->role(UserRole::Admin)->create();

        app(SaveStaffAccount::class)($admin, ['is_active' => false], $deactivated);
        app(SaveStaffAccount::class)($admin, ['role' => 'receptionist'], $demoted);
        app(DeleteStaffAccount::class)($admin, $removed);

        $this->assertFalse($deactivated->fresh()->is_active);
        $this->assertSame(UserRole::Receptionist, $demoted->fresh()->role);
        $this->assertModelMissing($removed);
        $this->assertSame([$admin->id], User::query()->activeAdministrators()->pluck('id')->all());

        $this->expectException(AuthorizationException::class);

        try {
            app(DeleteStaffAccount::class)($demoted, $admin);
        } finally {
            $this->assertModelExists($admin);
        }
    }

    public function test_sqlite_reserves_the_writer_before_staff_invariant_reads(): void
    {
        $config = config('database.connections.sqlite');
        $config['database'] = 'file:pawcare_staff_lock_test?mode=memory&cache=shared';
        $config['busy_timeout'] = 0;
        $writer = DB::connectUsing('staff_lock_writer', $config);
        $contender = DB::connectUsing('staff_lock_contender', $config);

        foreach ([$writer, $contender] as $connection) {
            $this->assertSame(['main' => ''], array_column($connection->select('PRAGMA database_list'), 'file', 'name'));
            $this->assertSame(1, (int) $connection->selectOne('PRAGMA foreign_keys')->foreign_keys);
        }

        $writer->beginTransaction();

        try {
            $contender->beginTransaction();
            $this->fail('Both SQLite connections acquired the writer reservation.');
        } catch (PDOException $exception) {
            $this->assertMatchesRegularExpression('/database (?:table )?is locked/i', $exception->getMessage());
        } finally {
            $writer->rollBack();
        }

        $contender->beginTransaction();
        $this->assertSame(1, $contender->transactionLevel());
        $contender->rollBack();
    }

    #[DataProvider('unauthorizedStaffActors')]
    public function test_unauthorized_staff_updates_preserve_the_record(UserRole $role, bool $active): void
    {
        $actor = User::factory()->role($role)->state(['is_active' => $active])->create();
        $staff = User::factory()->create();
        $original = $staff->fresh()->getAttributes();

        $this->expectException(AuthorizationException::class);

        try {
            app(SaveStaffAccount::class)($actor, ['name' => 'Unauthorized', 'role' => 'admin'], $staff);
        } finally {
            $this->assertSame($original, $staff->fresh()->getAttributes());
        }
    }

    public static function unauthorizedStaffActors(): array
    {
        return [
            'inactive administrator' => [UserRole::Admin, false],
            'veterinarian' => [UserRole::Veterinarian, true],
            'receptionist' => [UserRole::Receptionist, true],
        ];
    }

    public function test_case_insensitive_duplicate_email_is_rejected_against_a_legacy_record(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        User::factory()->create(['email' => 'Legacy.Address@Example.TEST']);
        $staff = User::factory()->create();
        $original = $staff->fresh()->getAttributes();

        $this->assertValidationError('email', fn () => app(SaveStaffAccount::class)(
            $admin, ['name' => 'Changed', 'email' => ' legacy.address@example.test '], $staff,
        ));

        $this->assertSame($original, $staff->fresh()->getAttributes());
    }

    public function test_staff_can_keep_a_legacy_email_when_an_admin_normalizes_it(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $staff = User::factory()->create(['email' => 'Staff.Address@Example.TEST']);

        app(SaveStaffAccount::class)($admin, ['email' => ' STAFF.ADDRESS@example.test ', 'name' => 'Updated Staff'], $staff);

        $this->assertDatabaseHas('users', ['id' => $staff->id, 'email' => 'staff.address@example.test', 'name' => 'Updated Staff']);
    }

    public function test_new_staff_email_is_normalized_before_it_is_saved(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $staff = app(SaveStaffAccount::class)($admin, [
            'name' => 'New Staff', 'email' => ' New.Staff@EXAMPLE.TEST ', 'password' => 'testing-password',
        ]);

        $this->assertSame('new.staff@example.test', $staff->fresh()->email);
    }

    #[DataProvider('forbiddenBookingCreates')]
    public function test_forbidden_initial_statuses_and_veterinarian_creates_persist_nothing(UserRole $role, string $status): void
    {
        $actor = User::factory()->role($role)->create();
        $booking = $this->booking();

        $this->expectException(AuthorizationException::class);

        try {
            app(SaveAppointment::class)($actor, [...$booking, 'status' => $status]);
        } finally {
            $this->assertDatabaseCount('appointments', 0);
        }
    }

    public static function forbiddenBookingCreates(): array
    {
        return [
            'receptionist completed' => [UserRole::Receptionist, 'completed'],
            'receptionist cancelled' => [UserRole::Receptionist, 'cancelled'],
            'receptionist no-show' => [UserRole::Receptionist, 'no_show'],
            'veterinarian create' => [UserRole::Veterinarian, 'scheduled'],
        ];
    }

    #[DataProvider('forbiddenBookingEdits')]
    public function test_rejected_booking_edits_preserve_the_entire_record(UserRole $role, AppointmentStatus $originalStatus, string $status): void
    {
        $appointment = Appointment::factory()->create(['status' => $originalStatus]);
        $actor = $role === UserRole::Veterinarian ? $appointment->veterinarian : User::factory()->role($role)->create();
        $original = $appointment->fresh()->getAttributes();

        $this->expectException(AuthorizationException::class);

        try {
            app(SaveAppointment::class)($actor, ['status' => $status], $appointment);
        } finally {
            $this->assertSame($original, $appointment->fresh()->getAttributes());
        }
    }

    public static function forbiddenBookingEdits(): array
    {
        return [
            'receptionist edit of completed appointment' => [UserRole::Receptionist, AppointmentStatus::Completed, 'scheduled'],
            'veterinarian sets scheduled' => [UserRole::Veterinarian, AppointmentStatus::Confirmed, 'scheduled'],
            'veterinarian sets cancelled' => [UserRole::Veterinarian, AppointmentStatus::Confirmed, 'cancelled'],
        ];
    }

    public function test_veterinarian_can_edit_notes_with_an_unchanged_booking_status(): void
    {
        $appointment = Appointment::factory()->create(['status' => AppointmentStatus::Confirmed]);

        app(SaveAppointment::class)($appointment->veterinarian, ['status' => 'confirmed', 'notes' => 'Updated'], $appointment);

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'confirmed', 'notes' => 'Updated']);
    }

    #[DataProvider('invalidBookingValues')]
    public function test_invalid_booking_fields_cannot_create_an_appointment(string $field, int|string $value): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $booking = $this->booking();

        $this->assertValidationError($field, fn () => app(SaveAppointment::class)($actor, [...$booking, $field => $value]));

        $this->assertDatabaseCount('appointments', 0);
    }

    public static function invalidBookingValues(): array
    {
        return [
            'relative date' => ['scheduled_at', 'tomorrow'],
            'timestamp with offset' => ['scheduled_at', '2027-01-08T09:30:00+08:00'],
            'invalid calendar date' => ['scheduled_at', '2027-02-30 09:30'],
            'noninteger pet ID' => ['pet_id', 'invalid'],
            'missing pet ID' => ['pet_id', 9001],
        ];
    }

    #[DataProvider('validTimestampEdits')]
    public function test_clinic_time_edits_respect_submitted_precision(string $submittedTime, string $expectedUtc): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $appointment = Appointment::factory()->create(['scheduled_at' => '2027-01-07 01:30:47']);

        app(SaveAppointment::class)($actor, ['scheduled_at' => $submittedTime, 'service' => 'Follow-up'], $appointment);

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'scheduled_at' => $expectedUtc, 'service' => 'Follow-up']);
    }

    public static function validTimestampEdits(): array
    {
        return [
            'historical minute retains stored seconds' => ['2027-01-07 09:30', '2027-01-07 01:30:47'],
            'exact historical time remains unchanged' => ['2027-01-07 09:30:47', '2027-01-07 01:30:47'],
            'future reschedule uses submitted seconds' => ['2027-01-08 09:30:15', '2027-01-08 01:30:15'],
        ];
    }

    #[DataProvider('historicalTimeChanges')]
    public function test_explicit_historical_rescheduling_is_rejected(string $submittedTime): void
    {
        $actor = User::factory()->role(UserRole::Receptionist)->create();
        $appointment = Appointment::factory()->create(['scheduled_at' => '2027-01-07 01:30:47']);
        $original = $appointment->fresh()->getAttributes();

        $this->assertValidationError('scheduled_at', fn () => app(SaveAppointment::class)(
            $actor, ['scheduled_at' => $submittedTime, 'service' => 'Changed'], $appointment,
        ));

        $this->assertSame($original, $appointment->fresh()->getAttributes());
    }

    public static function historicalTimeChanges(): array
    {
        return [
            'different minute' => ['2027-01-07 09:31'],
            'explicit seconds in the original minute' => ['2027-01-07 09:30:00'],
        ];
    }

    #[DataProvider('appointmentViewers')]
    public function test_scope_filters_appointments_by_role_and_activation(UserRole $role, bool $active, string $visibility): void
    {
        $viewer = User::factory()->role($role)->state(['is_active' => $active])->create();
        $assigned = $role === UserRole::Veterinarian
            ? Appointment::factory()->for($viewer, 'veterinarian')->create()
            : Appointment::factory()->create();
        $other = Appointment::factory()->create();

        $visible = Appointment::query()->visibleTo($viewer)->orderBy('id')->pluck('id')->all();

        $this->assertSame(match ($visibility) {
            'all' => [$assigned->id, $other->id],
            'assigned' => [$assigned->id],
            'none' => [],
        }, $visible);
    }

    public static function appointmentViewers(): array
    {
        return [
            'active administrator' => [UserRole::Admin, true, 'all'],
            'active receptionist' => [UserRole::Receptionist, true, 'all'],
            'active veterinarian' => [UserRole::Veterinarian, true, 'assigned'],
            'inactive administrator' => [UserRole::Admin, false, 'none'],
            'inactive receptionist' => [UserRole::Receptionist, false, 'none'],
            'inactive veterinarian' => [UserRole::Veterinarian, false, 'none'],
        ];
    }

    private function assertValidationError(string $field, Closure $write): void
    {
        try {
            $write();
            $this->fail("Expected a validation error for $field.");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    /** @return array{pet_id: int, veterinarian_id: int, scheduled_at: string, service: string} */
    private function booking(): array
    {
        return [
            'pet_id' => Pet::factory()->create()->id,
            'veterinarian_id' => User::factory()->role(UserRole::Veterinarian)->create()->id,
            'scheduled_at' => '2027-01-08 09:30',
            'service' => 'Checkup',
        ];
    }
}
