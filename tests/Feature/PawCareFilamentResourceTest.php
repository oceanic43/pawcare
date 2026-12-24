<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\PetSex;
use App\Enums\UserRole;
use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\Resources\Appointments\Pages\EditAppointment;
use App\Filament\Resources\Appointments\Pages\ListAppointments;
use App\Filament\Resources\Appointments\Pages\ViewAppointment;
use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Owners\Pages\CreateOwner;
use App\Filament\Resources\Owners\Pages\EditOwner;
use App\Filament\Resources\Owners\Pages\ListOwners;
use App\Filament\Resources\Owners\Pages\ViewOwner;
use App\Filament\Resources\Owners\RelationManagers\PetsRelationManager;
use App\Filament\Resources\Pets\Pages\CreatePet;
use App\Filament\Resources\Pets\Pages\EditPet;
use App\Filament\Resources\Pets\Pages\ListPets;
use App\Filament\Resources\Pets\Pages\ViewPet;
use App\Filament\Resources\Pets\PetResource;
use App\Filament\Resources\Pets\RelationManagers\AppointmentsRelationManager;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Appointment;
use App\Models\Owner;
use App\Models\Pet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PawCareFilamentResourceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate')->assertSuccessful();
        $this->travelTo(CarbonImmutable::parse('2027-01-08 01:00:00 UTC'));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_rubric_requirements_are_satisfied_across_the_four_filament_resources(): void
    {
        $panel = Filament::getPanel('admin');
        $resources = array_values($panel->getResources());

        $this->assertSame('PawCare', $panel->getBrandName());
        $this->assertCount(4, $resources);
        $this->assertEqualsCanonicalizing([
            UserResource::class,
            OwnerResource::class,
            PetResource::class,
            AppointmentResource::class,
        ], $resources);

        foreach ($resources as $resource) {
            $this->assertGreaterThanOrEqual(5, count($resource::columns()), $resource.' must define at least 5 columns.');
        }

        $this->assertSame([PetsRelationManager::class], OwnerResource::getRelations());
        $this->assertSame([AppointmentsRelationManager::class], PetResource::getRelations());

        $admin = User::factory()->role(UserRole::Admin)->create();
        $this->actingAs($admin);

        foreach ([ListUsers::class, ListOwners::class, ListPets::class, ListAppointments::class] as $listPage) {
            $table = Livewire::test($listPage)->instance()->getTable();
            $this->assertSame([], $table->getToolbarActions(), $listPage.' must not expose bulk deletion toolbar actions.');
        }

        $inputClasses = collect([
            CreateUser::class,
            CreateOwner::class,
            CreatePet::class,
            CreateAppointment::class,
        ])->flatMap(function (string $pageClass): array {
            $component = Livewire::test($pageClass);

            return collect($component->instance()->form->getFlatComponents())
                ->map(fn (object $field): string => $field::class)
                ->all();
        })->unique()->values()->all();

        foreach ([
            TextInput::class,
            Select::class,
            Toggle::class,
            Textarea::class,
            DatePicker::class,
            DateTimePicker::class,
        ] as $expectedInput) {
            $this->assertContains($expectedInput, $inputClasses);
        }
    }

    public function test_admin_can_create_and_edit_staff_preserving_password_when_omitted(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        User::factory()->create(['email' => 'Existing.Staff@Example.TEST']);
        $this->actingAs($admin);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Duplicate Staff',
                'email' => 'existing.staff@example.test',
                'password' => 'clinic-secret-123',
                'role' => UserRole::Veterinarian->value,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['email']);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Dr. Maya Santos',
                'email' => 'Maya.Santos@Example.TEST',
                'password' => 'clinic-secret-123',
                'role' => UserRole::Veterinarian->value,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $staff = User::query()->where('email', 'maya.santos@example.test')->firstOrFail();
        $this->assertSame(UserRole::Veterinarian, $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertTrue(Hash::check('clinic-secret-123', $staff->password));

        Livewire::test(EditUser::class, ['record' => $staff->getKey()])
            ->fillForm([
                'email' => 'existing.staff@example.test',
                'password' => '',
            ])
            ->call('save')
            ->assertHasFormErrors(['email']);

        Livewire::test(EditUser::class, ['record' => $staff->getKey()])
            ->fillForm([
                'name' => 'Dr. Maya Cruz',
                'email' => 'MAYA.SANTOS@example.test',
                'password' => '',
                'role' => UserRole::Receptionist->value,
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $staff->refresh();
        $this->assertSame('Dr. Maya Cruz', $staff->name);
        $this->assertSame('maya.santos@example.test', $staff->email);
        $this->assertSame(UserRole::Receptionist, $staff->role);
        $this->assertFalse($staff->is_active);
        $this->assertTrue(Hash::check('clinic-secret-123', $staff->password));
    }

    public function test_non_admins_cannot_access_users_resource_and_admin_cannot_self_lockout(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $receptionist = User::factory()->role(UserRole::Receptionist)->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();

        foreach ([$receptionist, $veterinarian] as $actor) {
            $this->actingAs($actor);

            Livewire::test(ListUsers::class)->assertForbidden();
            Livewire::test(CreateUser::class)->assertForbidden();
            Livewire::test(EditUser::class, ['record' => $admin->getKey()])->assertForbidden();
        }

        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->assertActionHidden(DeleteAction::class)
            ->fillForm([
                'is_active' => false,
            ])
            ->call('save')
            ->assertForbidden();

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertSame(UserRole::Admin, $admin->role);
    }

    public function test_receptionist_can_manage_owners_pets_and_relation_manager_records(): void
    {
        $receptionist = User::factory()->role(UserRole::Receptionist)->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $this->actingAs($receptionist);

        Livewire::test(CreateOwner::class)
            ->fillForm([
                'name' => 'Ana Reyes',
                'email' => 'ana@example.test',
                'phone' => '09171234567',
                'address' => '123 Rizal St, Manila',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $owner = Owner::query()->where('name', 'Ana Reyes')->firstOrFail();
        $this->assertSame('09171234567', $owner->phone);

        Livewire::test(PetsRelationManager::class, [
            'ownerRecord' => $owner,
            'pageClass' => EditOwner::class,
        ])
            ->callTableAction(CreateAction::class, data: [
                'name' => 'Bantay',
                'species' => 'Dog',
                'breed' => 'Aspin',
                'sex' => PetSex::Male->value,
                'date_of_birth' => '2027-01-09',
            ])
            ->assertHasTableActionErrors(['date_of_birth'])
            ->setTableActionData([
                'date_of_birth' => '2027-01-08',
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $pet = $owner->pets()->sole();
        $this->assertSame('Bantay', $pet->name);
        $this->assertSame(PetSex::Male, $pet->sex);
        $this->assertSame('2027-01-08', $pet->date_of_birth->toDateString());

        Livewire::test(AppointmentsRelationManager::class, [
            'ownerRecord' => $pet,
            'pageClass' => EditPet::class,
        ])
            ->callTableAction(CreateAction::class, data: [
                'veterinarian_id' => $veterinarian->getKey(),
                'scheduled_at' => '2027-01-08 08:59',
                'service' => 'Past Vaccination',
                'status' => AppointmentStatus::Confirmed->value,
            ])
            ->assertHasTableActionErrors(['scheduled_at'])
            ->setTableActionData([
                'scheduled_at' => '2027-01-08 09:30',
                'service' => 'Vaccination',
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $appointment = $pet->appointments()->sole();
        $this->assertSame($veterinarian->getKey(), $appointment->veterinarian_id);
        $this->assertSame('Vaccination', $appointment->service);
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->getKey(),
            'pet_id' => $pet->getKey(),
            'scheduled_at' => '2027-01-08 01:30:00',
        ]);
    }

    public function test_veterinarian_can_view_owners_and_pets_but_cannot_create_or_edit_them(): void
    {
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $owner = Owner::factory()->create();
        $pet = Pet::factory()->for($owner)->create();
        $this->actingAs($veterinarian);

        Livewire::test(ListOwners::class)->assertOk()->assertCanSeeTableRecords([$owner]);
        Livewire::test(ViewOwner::class, ['record' => $owner->getKey()])->assertOk();
        Livewire::test(CreateOwner::class)->assertForbidden();
        Livewire::test(EditOwner::class, ['record' => $owner->getKey()])->assertForbidden();

        Livewire::test(ListPets::class)->assertOk()->assertCanSeeTableRecords([$pet]);
        Livewire::test(ViewPet::class, ['record' => $pet->getKey()])->assertOk();
        Livewire::test(CreatePet::class)->assertForbidden();
        Livewire::test(EditPet::class, ['record' => $pet->getKey()])->assertForbidden();
        Livewire::test(CreateAppointment::class)->assertForbidden();
    }

    public function test_appointment_visibility_is_scoped_for_veterinarians_across_list_search_direct_routes_and_relation_manager(): void
    {
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $otherVeterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $pet = Pet::factory()->create(['name' => 'Milo']);

        $ownAppointment = Appointment::factory()->for($pet)->for($veterinarian, 'veterinarian')->create([
            'service' => 'Dental Cleaning',
        ]);
        $otherAppointment = Appointment::factory()->for($pet)->for($otherVeterinarian, 'veterinarian')->create([
            'service' => 'Secret Surgery',
        ]);

        $this->actingAs($veterinarian);

        Livewire::test(ListAppointments::class)
            ->assertCanSeeTableRecords([$ownAppointment])
            ->assertCanNotSeeTableRecords([$otherAppointment])
            ->searchTable('Secret Surgery')
            ->assertCanNotSeeTableRecords([$otherAppointment])
            ->searchTable('Milo')
            ->assertCanSeeTableRecords([$ownAppointment])
            ->assertCanNotSeeTableRecords([$otherAppointment]);

        Livewire::test(AppointmentsRelationManager::class, [
            'ownerRecord' => $pet,
            'pageClass' => ViewPet::class,
        ])
            ->assertCanSeeTableRecords([$ownAppointment])
            ->assertCanNotSeeTableRecords([$otherAppointment])
            ->searchTable('Secret Surgery')
            ->assertCanNotSeeTableRecords([$otherAppointment]);

        $this->get(ViewAppointment::getUrl(['record' => $ownAppointment]))->assertOk();
        $this->get(ViewAppointment::getUrl(['record' => $otherAppointment]))->assertNotFound();
        $this->get(EditAppointment::getUrl(['record' => $otherAppointment]))->assertNotFound();
    }

    public function test_appointment_timezone_round_trip_and_role_specific_editing_work_through_filament(): void
    {
        $receptionist = User::factory()->role(UserRole::Receptionist)->create();
        $veterinarian = User::factory()->role(UserRole::Veterinarian)->create();
        $pet = Pet::factory()->create();

        $this->actingAs($receptionist);

        Livewire::test(CreateAppointment::class)
            ->fillForm([
                'pet_id' => $pet->getKey(),
                'veterinarian_id' => $veterinarian->getKey(),
                'scheduled_at' => '2027-01-08 08:59',
                'service' => 'Past Wellness Exam',
                'status' => AppointmentStatus::Scheduled->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['scheduled_at']);
        $this->assertDatabaseCount('appointments', 0);

        Livewire::test(CreateAppointment::class)
            ->assertFormFieldIsHidden('notes')
            ->fillForm([
                'pet_id' => $pet->getKey(),
                'veterinarian_id' => $veterinarian->getKey(),
                'scheduled_at' => '2027-01-08 09:30',
                'service' => 'Wellness Exam',
                'status' => AppointmentStatus::Scheduled->value,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $appointment = Appointment::query()->sole();
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->getKey(),
            'scheduled_at' => '2027-01-08 01:30:00',
        ]);

        Livewire::test(EditAppointment::class, ['record' => $appointment->getKey()])
            ->assertFormFieldIsHidden('notes')
            ->assertSet('data.scheduled_at', '2027-01-08 09:30')
            ->assertFormSet([
                'scheduled_at' => '2027-01-08 01:30',
            ])
            ->fillForm([
                'scheduled_at' => '2027-01-08 11:45',
                'status' => AppointmentStatus::Confirmed->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->getKey(),
            'scheduled_at' => '2027-01-08 03:45:00',
            'status' => AppointmentStatus::Confirmed->value,
        ]);

        $this->actingAs($veterinarian);

        Livewire::test(EditAppointment::class, ['record' => $appointment->getKey()])
            ->assertFormFieldIsHidden('pet_id')
            ->assertFormFieldIsHidden('veterinarian_id')
            ->assertFormFieldIsHidden('scheduled_at')
            ->assertFormFieldIsHidden('service')
            ->assertFormFieldIsVisible('notes')
            ->fillForm([
                'status' => AppointmentStatus::Completed->value,
                'notes' => 'Vitals normal; follow up in 6 months.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->getKey(),
            'status' => AppointmentStatus::Completed->value,
            'notes' => 'Vitals normal; follow up in 6 months.',
            'scheduled_at' => '2027-01-08 03:45:00',
        ]);

        $this->actingAs($receptionist);
        $this->get(EditAppointment::getUrl(['record' => $appointment]))->assertForbidden();
    }

    public function test_historical_veterinarian_and_timestamp_seconds_are_preserved_when_editing(): void
    {
        $receptionist = User::factory()->role(UserRole::Receptionist)->create();
        $formerVeterinarian = User::factory()->role(UserRole::Veterinarian)->create(['name' => 'Dr. Former Vet']);
        $activeVeterinarian = User::factory()->role(UserRole::Veterinarian)->create(['name' => 'Dr. Active Vet']);
        $inactiveOther = User::factory()->role(UserRole::Veterinarian)->inactive()->create(['name' => 'Dr. Inactive Other']);

        $appointment = Appointment::factory()->for($formerVeterinarian, 'veterinarian')->create([
            'scheduled_at' => '2027-01-07 01:30:47',
            'service' => 'Initial Checkup',
            'status' => AppointmentStatus::Scheduled,
        ]);

        $formerVeterinarian->is_active = false;
        $formerVeterinarian->role = UserRole::Receptionist;
        $formerVeterinarian->save();

        $this->actingAs($receptionist);

        $edit = Livewire::test(EditAppointment::class, ['record' => $appointment->getKey()])
            ->assertSet('data.scheduled_at', '2027-01-07 09:30')
            ->assertFormSet([
                'veterinarian_id' => $formerVeterinarian->getKey(),
                'scheduled_at' => '2027-01-07 01:30',
            ]);

        /** @var Select $vetSelect */
        $vetSelect = $edit->instance()->form->getFlatComponents()['veterinarian_id'];
        $searchResults = $vetSelect->getSearchResults('Dr.');

        $this->assertArrayHasKey($formerVeterinarian->getKey(), $searchResults);
        $this->assertArrayHasKey($activeVeterinarian->getKey(), $searchResults);
        $this->assertArrayNotHasKey($inactiveOther->getKey(), $searchResults);

        $edit
            ->fillForm([
                'service' => 'Updated Historical Note',
                'status' => AppointmentStatus::NoShow->value,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->getKey(),
            'veterinarian_id' => $formerVeterinarian->getKey(),
            'scheduled_at' => '2027-01-07 01:30:47',
            'service' => 'Updated Historical Note',
            'status' => AppointmentStatus::NoShow->value,
        ]);

        Livewire::test(AppointmentsRelationManager::class, [
            'ownerRecord' => $appointment->pet,
            'pageClass' => EditPet::class,
        ])
            ->callTableAction(EditAction::class, $appointment, data: [
                'veterinarian_id' => $formerVeterinarian->getKey(),
                'scheduled_at' => '2027-01-07 09:30',
                'service' => 'Relation Edit',
                'status' => AppointmentStatus::NoShow->value,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->getKey(),
            'veterinarian_id' => $formerVeterinarian->getKey(),
            'scheduled_at' => '2027-01-07 01:30:47',
            'service' => 'Relation Edit',
        ]);
    }

    public function test_restricted_deletions_preserve_parents_and_unreferenced_records_can_be_deleted(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $appointment = Appointment::factory()->create();
        $pet = $appointment->pet;
        $owner = $pet->owner;
        $veterinarian = $appointment->veterinarian;

        $this->actingAs($admin);

        Livewire::test(EditOwner::class, ['record' => $owner->getKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified('This record could not be deleted');
        $this->assertModelExists($owner);

        Livewire::test(EditPet::class, ['record' => $pet->getKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified('This record could not be deleted');
        $this->assertModelExists($pet);

        Livewire::test(EditUser::class, ['record' => $veterinarian->getKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified('This record could not be deleted');
        $this->assertModelExists($veterinarian);

        Livewire::test(EditAppointment::class, ['record' => $appointment->getKey()])
            ->callAction(DeleteAction::class);
        $this->assertModelMissing($appointment);

        Livewire::test(EditPet::class, ['record' => $pet->getKey()])
            ->callAction(DeleteAction::class);
        $this->assertModelMissing($pet);

        Livewire::test(EditOwner::class, ['record' => $owner->getKey()])
            ->callAction(DeleteAction::class);
        $this->assertModelMissing($owner);

        Livewire::test(EditUser::class, ['record' => $veterinarian->getKey()])
            ->callAction(DeleteAction::class);
        $this->assertModelMissing($veterinarian);
    }

    public function test_demo_seeder_is_repeatable_and_populates_all_resources_and_relation_managers(): void
    {
        config()->set('pawcare.demo_password', 'demo-test-password');

        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('users', 4);
        $this->assertDatabaseCount('owners', 5);
        $this->assertDatabaseCount('pets', 8);
        $this->assertDatabaseCount('appointments', 10);
        $this->assertSame(1, User::query()->activeAdministrators()->count());
        $this->assertSame(2, User::query()->eligibleVeterinarians()->count());
        $this->assertSame(1, User::query()->where('role', UserRole::Receptionist)->count());
        $this->assertCount(5, Appointment::query()->distinct()->pluck('status'));

        Livewire::test(Login::class)
            ->fillForm([
                'email' => 'admin@pawcare.test',
                'password' => 'demo-test-password',
            ])
            ->call('authenticate')
            ->assertRedirect(Filament::getPanel('admin')->getUrl());

        $this->assertAuthenticatedAs(User::query()->where('email', 'admin@pawcare.test')->firstOrFail());

        Livewire::test(ListUsers::class)->assertOk()->assertCanSeeTableRecords(User::all());
        Livewire::test(ListOwners::class)->assertOk()->assertCanSeeTableRecords(Owner::all());
        Livewire::test(ListPets::class)->assertOk()->assertCanSeeTableRecords(Pet::all());
        Livewire::test(ListAppointments::class)->assertOk()->assertCanSeeTableRecords(Appointment::all());

        $ownerWithPets = Owner::query()->where('email', 'carlo.villanueva@example.test')->firstOrFail();
        Livewire::test(ViewOwner::class, ['record' => $ownerWithPets->getKey()])->assertOk();
        Livewire::test(PetsRelationManager::class, [
            'ownerRecord' => $ownerWithPets,
            'pageClass' => ViewOwner::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords($ownerWithPets->pets);

        $petWithAppointments = Pet::query()->where('name', 'Bantay')->firstOrFail();
        Livewire::test(ViewPet::class, ['record' => $petWithAppointments->getKey()])->assertOk();
        Livewire::test(AppointmentsRelationManager::class, [
            'ownerRecord' => $petWithAppointments,
            'pageClass' => ViewPet::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords($petWithAppointments->appointments);
    }
}
