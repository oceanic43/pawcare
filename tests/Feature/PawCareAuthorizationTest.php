<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PawCareAuthorizationTest extends TestCase
{
    #[DataProvider('rolePermissions')]
    public function test_domain_policy_matrix(
        UserRole $role,
        bool $active,
        array $staffPermissions,
        array $ownerAndPetPermissions,
        array $appointmentPermissions,
    ): void {
        $actor = User::factory()->role($role)->state(['id' => 12, 'is_active' => $active])->make();

        $this->assertPermissions($actor, new User, $staffPermissions);
        $this->assertPermissions($actor, new Owner, $ownerAndPetPermissions);
        $this->assertPermissions($actor, new Pet, $ownerAndPetPermissions);
        $this->assertPermissions($actor, new Appointment(['veterinarian_id' => 12]), $appointmentPermissions);
    }

    public static function rolePermissions(): array
    {
        $all = ['viewAny', 'view', 'create', 'update', 'delete'];
        $read = ['viewAny', 'view'];
        $readAndWrite = ['viewAny', 'view', 'create', 'update'];

        return [
            'admin' => [UserRole::Admin, true, $all, $all, $all],
            'veterinarian' => [UserRole::Veterinarian, true, [], $read, [...$read, 'update']],
            'receptionist' => [UserRole::Receptionist, true, [], $readAndWrite, $readAndWrite],
            'inactive admin' => [UserRole::Admin, false, [], [], []],
            'inactive veterinarian' => [UserRole::Veterinarian, false, [], [], []],
            'inactive receptionist' => [UserRole::Receptionist, false, [], [], []],
        ];
    }

    public function test_veterinarian_cannot_view_or_edit_another_veterinarians_appointment(): void
    {
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->state(['id' => 12])->make();
        $appointment = new Appointment(['veterinarian_id' => 34]);

        $this->assertPermissions($veterinarian, $appointment, ['viewAny']);
    }

    public function test_receptionist_can_view_a_completed_appointment_but_cannot_update_it(): void
    {
        $receptionist = User::factory()->role(UserRole::Receptionist)->make();
        $appointment = new Appointment(['status' => AppointmentStatus::Completed]);

        $this->assertPermissions($receptionist, $appointment, ['viewAny', 'view', 'create']);
    }

    /** @param list<string> $allowed */
    private function assertPermissions(User $actor, User|Owner|Pet|Appointment $record, array $allowed): void
    {
        $gate = Gate::forUser($actor);

        foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
            $subject = in_array($ability, ['viewAny', 'create'], true) ? $record::class : $record;
            $this->assertSame(in_array($ability, $allowed, true), $gate->allows($ability, $subject), $record::class.' '.$ability);
        }
    }
}
