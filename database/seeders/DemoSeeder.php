<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\PetSex;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed repeatable synthetic records for the local PawCare demonstration.
     */
    public function run(): void
    {
        $password = config('pawcare.demo_password');

        if (! is_string($password) || strlen($password) < 8) {
            throw new RuntimeException('Set PAWCARE_DEMO_PASSWORD (at least 8 characters) in .env before running DemoSeeder.');
        }

        $staff = $this->seedStaff($password);
        $owners = $this->seedOwners();
        $pets = $this->seedPets($owners);
        $this->seedAppointments($pets, $staff);
    }

    /** @return array<string, User> */
    private function seedStaff(string $password): array
    {
        $accounts = [
            'admin' => [
                'name' => 'Krystal Admin',
                'email' => 'admin@pawcare.test',
                'role' => UserRole::Admin,
                'is_active' => true,
            ],
            'vet_miguel' => [
                'name' => 'Dr. Miguel Santos',
                'email' => 'miguel.santos@pawcare.test',
                'role' => UserRole::Veterinarian,
                'is_active' => true,
            ],
            'vet_clara' => [
                'name' => 'Dr. Clara Reyes',
                'email' => 'clara.reyes@pawcare.test',
                'role' => UserRole::Veterinarian,
                'is_active' => true,
            ],
            'receptionist' => [
                'name' => 'Bea Mendoza',
                'email' => 'bea.mendoza@pawcare.test',
                'role' => UserRole::Receptionist,
                'is_active' => true,
            ],
        ];

        $records = [];

        foreach ($accounts as $key => $attributes) {
            $user = User::query()->where('email', $attributes['email'])->first();

            if ($user === null) {
                $user = new User;
                $user->forceFill([
                    ...$attributes,
                    'email_verified_at' => now(),
                    'password' => $password,
                ])->save();
            }

            $records[$key] = $user;
        }

        return $records;
    }

    /** @return array<string, Owner> */
    private function seedOwners(): array
    {
        $definitions = [
            'carlo' => [
                'name' => 'Carlo Villanueva',
                'email' => 'carlo.villanueva@example.test',
                'phone' => '09171001001',
                'address' => '14 Katipunan Ave, Quezon City',
            ],
            'liza' => [
                'name' => 'Liza Navarro',
                'email' => 'liza.navarro@example.test',
                'phone' => '09181001002',
                'address' => '88 Shaw Blvd, Mandaluyong',
            ],
            'marco' => [
                'name' => 'Marco Dela Cruz',
                'email' => 'marco.delacruz@example.test',
                'phone' => '09191001003',
                'address' => '22 Ayala Ave, Makati',
            ],
            'tessa' => [
                'name' => 'Tessa Aquino',
                'email' => 'tessa.aquino@example.test',
                'phone' => '09201001004',
                'address' => '51 Taft Ave, Manila',
            ],
            'paolo' => [
                'name' => 'Paolo Bautista',
                'email' => 'paolo.bautista@example.test',
                'phone' => '09211001005',
                'address' => '7 Ortigas Ave, Pasig',
            ],
        ];

        $records = [];

        foreach ($definitions as $key => $attributes) {
            $records[$key] = Owner::query()->firstOrCreate(
                ['email' => $attributes['email']],
                $attributes,
            );
        }

        return $records;
    }

    /**
     * @param  array<string, Owner>  $owners
     * @return array<string, Pet>
     */
    private function seedPets(array $owners): array
    {
        $definitions = [
            'bantay' => [
                'owner' => 'carlo',
                'name' => 'Bantay',
                'species' => 'Dog',
                'breed' => 'Aspin',
                'sex' => PetSex::Male,
                'date_of_birth' => '2022-05-14',
            ],
            'muning' => [
                'owner' => 'carlo',
                'name' => 'Muning',
                'species' => 'Cat',
                'breed' => 'Puspin',
                'sex' => PetSex::Female,
                'date_of_birth' => '2023-08-21',
            ],
            'milo' => [
                'owner' => 'liza',
                'name' => 'Milo',
                'species' => 'Dog',
                'breed' => 'Shih Tzu',
                'sex' => PetSex::Male,
                'date_of_birth' => '2021-11-03',
            ],
            'luna' => [
                'owner' => 'liza',
                'name' => 'Luna',
                'species' => 'Cat',
                'breed' => 'Persian',
                'sex' => PetSex::Female,
                'date_of_birth' => '2024-02-19',
            ],
            'rocky' => [
                'owner' => 'marco',
                'name' => 'Rocky',
                'species' => 'Dog',
                'breed' => 'Golden Retriever',
                'sex' => PetSex::Male,
                'date_of_birth' => '2020-07-09',
            ],
            'coco' => [
                'owner' => 'marco',
                'name' => 'Coco',
                'species' => 'Bird',
                'breed' => 'Cockatiel',
                'sex' => PetSex::Unknown,
                'date_of_birth' => '2025-01-12',
            ],
            'nala' => [
                'owner' => 'tessa',
                'name' => 'Nala',
                'species' => 'Cat',
                'breed' => 'Siamese',
                'sex' => PetSex::Female,
                'date_of_birth' => '2023-04-30',
            ],
            'choco' => [
                'owner' => 'paolo',
                'name' => 'Choco',
                'species' => 'Dog',
                'breed' => 'Beagle',
                'sex' => PetSex::Male,
                'date_of_birth' => '2024-09-05',
            ],
        ];

        $records = [];

        foreach ($definitions as $key => $definition) {
            $owner = $owners[$definition['owner']];

            $records[$key] = Pet::query()->firstOrCreate(
                [
                    'owner_id' => $owner->getKey(),
                    'name' => $definition['name'],
                ],
                [
                    'species' => $definition['species'],
                    'breed' => $definition['breed'],
                    'sex' => $definition['sex'],
                    'date_of_birth' => $definition['date_of_birth'],
                ],
            );
        }

        return $records;
    }

    /**
     * @param  array<string, Pet>  $pets
     * @param  array<string, User>  $staff
     */
    private function seedAppointments(array $pets, array $staff): void
    {
        $clinicToday = CarbonImmutable::now(config('pawcare.clinic_timezone'))->startOfDay();

        $definitions = [
            [
                'pet' => 'bantay',
                'vet' => 'vet_miguel',
                'day_offset' => -10,
                'time' => '09:30',
                'service' => 'Annual Rabies Vaccination',
                'status' => AppointmentStatus::Completed,
                'notes' => 'Vaccination administered; mild lethargy expected for 24 hours.',
            ],
            [
                'pet' => 'milo',
                'vet' => 'vet_clara',
                'day_offset' => -7,
                'time' => '11:00',
                'service' => 'Dental Scaling & Polish',
                'status' => AppointmentStatus::Completed,
                'notes' => 'Mild tartar removed; gums healthy. Recheck in 6 months.',
            ],
            [
                'pet' => 'rocky',
                'vet' => 'vet_miguel',
                'day_offset' => -5,
                'time' => '14:00',
                'service' => 'Hip Mobility Checkup',
                'status' => AppointmentStatus::Completed,
                'notes' => 'Prescribed joint supplement; maintain light daily walks.',
            ],
            [
                'pet' => 'nala',
                'vet' => 'vet_clara',
                'day_offset' => -3,
                'time' => '15:30',
                'service' => 'Skin Allergy Follow-up',
                'status' => AppointmentStatus::NoShow,
                'notes' => null,
            ],
            [
                'pet' => 'coco',
                'vet' => 'vet_clara',
                'day_offset' => -2,
                'time' => '10:00',
                'service' => 'Beak & Wing Trim',
                'status' => AppointmentStatus::Cancelled,
                'notes' => null,
            ],
            [
                'pet' => 'muning',
                'vet' => 'vet_clara',
                'day_offset' => 1,
                'time' => '09:00',
                'service' => 'Core Feline Vaccination',
                'status' => AppointmentStatus::Confirmed,
                'notes' => null,
            ],
            [
                'pet' => 'luna',
                'vet' => 'vet_miguel',
                'day_offset' => 2,
                'time' => '10:30',
                'service' => 'Wellness & Grooming Check',
                'status' => AppointmentStatus::Confirmed,
                'notes' => null,
            ],
            [
                'pet' => 'choco',
                'vet' => 'vet_miguel',
                'day_offset' => 3,
                'time' => '13:30',
                'service' => 'Heartworm Prevention',
                'status' => AppointmentStatus::Scheduled,
                'notes' => null,
            ],
            [
                'pet' => 'bantay',
                'vet' => 'vet_clara',
                'day_offset' => 5,
                'time' => '15:00',
                'service' => 'Deworming Booster',
                'status' => AppointmentStatus::Scheduled,
                'notes' => null,
            ],
            [
                'pet' => 'rocky',
                'vet' => 'vet_miguel',
                'day_offset' => 6,
                'time' => '11:30',
                'service' => 'Senior Blood Panel',
                'status' => AppointmentStatus::Cancelled,
                'notes' => null,
            ],
        ];

        foreach ($definitions as $definition) {
            $pet = $pets[$definition['pet']];
            $vet = $staff[$definition['vet']];
            [$hour, $minute] = array_map('intval', explode(':', $definition['time']));

            $scheduledAt = $clinicToday
                ->addDays($definition['day_offset'])
                ->setTime($hour, $minute)
                ->utc();

            Appointment::query()->firstOrCreate(
                [
                    'pet_id' => $pet->getKey(),
                    'service' => $definition['service'],
                ],
                [
                    'veterinarian_id' => $vet->getKey(),
                    'scheduled_at' => $scheduledAt,
                    'status' => $definition['status'],
                    'notes' => $definition['notes'],
                ],
            );
        }
    }
}
