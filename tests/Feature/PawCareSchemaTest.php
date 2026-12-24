<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PetSex;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PawCareSchemaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertIsolatedSqlite();
    }

    public function test_additive_migrations_preserve_a_legacy_user_and_apply_defaults(): void
    {
        $stockMigrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
        ];
        $this->artisan('migrate', ['--path' => $stockMigrations])->assertSuccessful();
        $legacyUser = [
            'name' => 'Legacy Staff',
            'email' => 'legacy@example.test',
            'password' => Hash::make('legacy-test-password'),
            'email_verified_at' => '2025-01-01 12:00:00',
            'remember_token' => 'legacy-test-token',
            'created_at' => '2025-01-01 12:00:00',
            'updated_at' => '2025-01-01 12:00:00',
        ];
        $id = DB::table('users')->insertGetId($legacyUser);

        $this->artisan('migrate')->assertSuccessful();

        $user = User::findOrFail($id);
        $this->assertDatabaseHas('users', ['id' => $id, ...$legacyUser]);
        $this->assertTrue(Hash::check('legacy-test-password', $user->password));
        $this->assertSame(UserRole::Receptionist, $user->role);
        $this->assertTrue($user->is_active);

        $this->artisan('migrate:rollback')->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $id, ...$legacyUser]);
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'is_active'));
        $this->assertFalse(Schema::hasTable('appointments'));
        $this->assertFalse(Schema::hasTable('pets'));
        $this->assertFalse(Schema::hasTable('owners'));
    }

    public function test_relationships_and_casts_preserve_utc_and_historical_assignments(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        $owner = Owner::factory()->create();
        $pet = Pet::factory()->for($owner)->create([
            'sex' => PetSex::Female,
            'date_of_birth' => '2023-03-12',
        ]);
        $veterinarian = User::factory()->create(['role' => UserRole::Veterinarian]);
        $appointment = Appointment::factory()->for($pet)->for($veterinarian, 'veterinarian')->create([
            'scheduled_at' => '2027-01-08T09:30:00+08:00',
        ]);

        $veterinarian->is_active = false;
        $veterinarian->role = UserRole::Receptionist;
        $veterinarian->save();

        $appointment->refresh();
        $this->assertTrue($appointment->veterinarian->is($veterinarian));
        $this->assertFalse($appointment->veterinarian->is_active);
        $this->assertTrue($veterinarian->appointments->sole()->is($appointment));
        $this->assertTrue($appointment->pet->is($pet));
        $this->assertTrue($pet->appointments->sole()->is($appointment));
        $this->assertTrue($pet->owner->is($owner));
        $this->assertTrue($owner->pets->sole()->is($pet));
        $this->assertSame(PetSex::Female, $appointment->pet->sex);
        $this->assertSame('2023-03-12', $appointment->pet->date_of_birth->toDateString());
        $this->assertSame(AppointmentStatus::Scheduled, $appointment->status);
        $this->assertSame('UTC', $appointment->scheduled_at->timezoneName);
        $this->assertSame('2027-01-08 09:30', $appointment->scheduled_at->setTimezone(config('pawcare.clinic_timezone'))->format('Y-m-d H:i'));
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'scheduled_at' => '2027-01-08 01:30:00']);
    }

    public function test_migrations_create_the_indexes_and_database_appointment_default(): void
    {
        $this->artisan('migrate')->assertSuccessful();
        $pet = Pet::factory()->create();
        $veterinarian = User::factory()->create(['role' => UserRole::Veterinarian]);

        $id = DB::table('appointments')->insertGetId([
            'pet_id' => $pet->id,
            'veterinarian_id' => $veterinarian->id,
            'scheduled_at' => '2027-01-08 01:30:00',
            'service' => 'Checkup',
        ]);

        $this->assertSame(AppointmentStatus::Scheduled, Appointment::findOrFail($id)->status);
        $this->assertTrue(Schema::hasIndex('pets', ['owner_id']));
        $this->assertTrue(Schema::hasIndex('appointments', ['pet_id', 'scheduled_at']));
        $this->assertTrue(Schema::hasIndex('appointments', ['veterinarian_id', 'scheduled_at']));
        $this->assertTrue(Schema::hasIndex('appointments', ['scheduled_at']));
    }

    #[DataProvider('invalidDatabaseValues')]
    public function test_database_rejects_invalid_domain_values(string $table, string $column, int|string $value, string $error): void
    {
        $this->artisan('migrate')->assertSuccessful();
        $appointment = Appointment::factory()->create();
        $id = match ($table) {
            'users' => $appointment->veterinarian_id,
            'pets' => $appointment->pet_id,
            'appointments' => $appointment->id,
        };

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage($error);

        DB::table($table)->where('id', $id)->update([$column => $value]);
    }

    public static function invalidDatabaseValues(): array
    {
        return [
            'user role' => ['users', 'role', 'invalid', 'CHECK constraint failed'],
            'pet sex' => ['pets', 'sex', 'invalid', 'CHECK constraint failed'],
            'appointment status' => ['appointments', 'status', 'invalid', 'CHECK constraint failed'],
            'missing owner' => ['pets', 'owner_id', -1, 'FOREIGN KEY constraint failed'],
            'missing pet' => ['appointments', 'pet_id', -1, 'FOREIGN KEY constraint failed'],
            'missing veterinarian' => ['appointments', 'veterinarian_id', -1, 'FOREIGN KEY constraint failed'],
        ];
    }

    #[DataProvider('referencedTables')]
    public function test_parents_with_dependent_records_cannot_be_deleted(string $table): void
    {
        $this->artisan('migrate')->assertSuccessful();
        $appointment = Appointment::factory()->create();
        $parent = match ($table) {
            'owners' => $appointment->pet->owner,
            'pets' => $appointment->pet,
            'users' => $appointment->veterinarian,
        };

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('FOREIGN KEY constraint failed');

        $parent->delete();
    }

    public static function referencedTables(): array
    {
        return [
            'owner with a pet' => ['owners'],
            'pet with an appointment' => ['pets'],
            'veterinarian with an appointment' => ['users'],
        ];
    }
}
