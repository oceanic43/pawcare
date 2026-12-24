# PawCare — Academic Assignment Requirements Checklist

This document maps each course requirement to concrete, verified implementation evidence in the PawCare repository.

---

## Summary Compliance Matrix

| # | Instructor Requirement | Status | Implementation Summary |
| :-: | :--- | :---: | :--- |
| 1 | Use Filament v5 | **Met** | `filament/filament` `v5.12.7` running on Laravel `13.49.0` and Livewire `4.4.13`, configured via `AdminPanelProvider` at `/admin`. |
| 2 | At least four resources | **Met** | Exactly 4 Filament resources: `UserResource`, `OwnerResource`, `PetResource`, and `AppointmentResource`. |
| 3 | Include a Users table resource | **Met** | `UserResource` manages the `users` table with role-based admin-only access and dedicated save/delete actions. |
| 4 | At least four input types | **Met** | **6 distinct Filament form input types** used across resource forms: `TextInput`, `Select`, `Toggle`, `Textarea`, `DatePicker`, and `DateTimePicker`. |
| 5 | At least five table columns | **Met** | Every one of the 4 resources defines **5 default table columns**. |
| 6 | Relationships between resources | **Met** | Three Eloquent relationships (`Owner ↔ Pet`, `Pet ↔ Appointment`, `User ↔ Appointment`) wired via `Select::relationship()` fields and **2 Relation Managers** (`PetsRelationManager`, `AppointmentsRelationManager`). |

---

## Detailed Evidence

### 1. Filament v5 Application
- **Dependency & version:** `composer.json` requires `"filament/filament": "^5.0"`; `composer.lock` locks `filament/filament` at **`v5.12.7`** alongside `laravel/framework` **`v13.49.0`** and `livewire/livewire` **`v4.4.13`**.
- **Panel configuration:** `app/Providers/Filament/AdminPanelProvider.php` registers the default `admin` panel at `/admin` with PawCare branding, custom Vite theme (`resources/css/filament/admin/theme.css`), locally hosted fonts (`LocalFontProvider`), three navigation groups (`Overview`, `Clinic Management`, `Administration`), and four custom dashboard widgets (`PawCareWelcomeWidget`, `ClinicStatsWidget`, `UpcomingAppointmentsWidget`, `AppointmentStatusOverviewWidget`).
- **Automated check:** `Tests\Feature\FilamentPanelAccessTest` and `Tests\Feature\PawCareDashboardTest`.

### 2. At Least Four Resources
All four resources are discovered under `app/Filament/Resources/` and verified in `FilamentPanelAccessTest::test_admin_authentication_middleware_is_registered_for_livewire_updates` and `PawCareFilamentResourceTest::test_rubric_requirements_are_satisfied_across_the_four_filament_resources`:
1. `app/Filament/Resources/Users/UserResource.php` (`ListUsers`, `CreateUser`, `EditUser`)
2. `app/Filament/Resources/Owners/OwnerResource.php` (`ListOwners`, `CreateOwner`, `ViewOwner`, `EditOwner`)
3. `app/Filament/Resources/Pets/PetResource.php` (`ListPets`, `CreatePet`, `ViewPet`, `EditPet`)
4. `app/Filament/Resources/Appointments/AppointmentResource.php` (`ListAppointments`, `CreateAppointment`, `ViewAppointment`, `EditAppointment`)

### 3. Users Table Resource
- **Resource & pages:** `app/Filament/Resources/Users/UserResource.php` and `app/Filament/Resources/Users/Pages/{ListUsers,CreateUser,EditUser}.php`.
- **Database schema:** Preserves stock `database/migrations/0001_01_01_000000_create_users_table.php` and adds `role` (`admin`, `veterinarian`, `receptionist`) and `is_active` via `database/migrations/2026_12_23_195431_add_role_and_is_active_to_users_table.php`.
- **Security & authorization:** `app/Policies/UserPolicy.php`, `app/Actions/SaveStaffAccount.php`, and `app/Actions/DeleteStaffAccount.php` enforce active-admin-only access, password preservation on blank edit, email normalization, self-lockout prevention, and last-active-administrator protection.

### 4. At Least Four Form Input Types (6 Implemented)

| Input Type | Filament Component Class | Where Used |
| :--- | :--- | :--- |
| Text / Email / Password / Tel input | `Filament\Forms\Components\TextInput` | `UserResource` (`name`, `email`, `password`), `OwnerResource` (`name`, `email`, `phone`), `PetResource` (`name`, `species`, `breed`), `AppointmentResource` (`service`) |
| Dropdown / Relationship select | `Filament\Forms\Components\Select` | `UserResource` (`role`), `PetResource` (`owner_id`, `sex`), `AppointmentResource` (`pet_id`, `veterinarian_id`, `status`) |
| Boolean toggle | `Filament\Forms\Components\Toggle` | `UserResource` (`is_active`) |
| Multi-line textarea | `Filament\Forms\Components\Textarea` | `OwnerResource` (`address`), `AppointmentResource` (`notes`) |
| Date picker | `Filament\Forms\Components\DatePicker` | `PetResource` (`date_of_birth`, capped at clinic today in `Asia/Manila`) |
| Date & time picker | `Filament\Forms\Components\DateTimePicker` | `AppointmentResource` (`scheduled_at`, displayed in `Asia/Manila`, stored in UTC) |

All 6 input classes are programmatically asserted in `PawCareFilamentResourceTest::test_rubric_requirements_are_satisfied_across_the_four_filament_resources`.

### 5. At Least Five Table Columns Per Resource

| Resource | Column 1 | Column 2 | Column 3 | Column 4 | Column 5 |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `UserResource` | `name` | `email` | `role` (badge) | `is_active` (boolean icon) | `created_at` (clinic time) |
| `OwnerResource` | `name` | `email` | `phone` | `address` | `created_at` (clinic time) |
| `PetResource` | `name` | `owner.name` | `species` | `breed` | `sex` (badge) |
| `AppointmentResource` | `pet.name` | `veterinarian.name` | `scheduled_at` (clinic time) | `service` | `status` (badge) |

Column count (`>= 5`) for all four resources is asserted in `PawCareFilamentResourceTest::test_rubric_requirements_are_satisfied_across_the_four_filament_resources`.

### 6. Relationships Between Resources
- **Eloquent models & foreign keys (`ON DELETE RESTRICT`):**
  - `Owner::pets()` (`HasMany`) ↔ `Pet::owner()` (`BelongsTo`) via `pets.owner_id`
  - `Pet::appointments()` (`HasMany`) ↔ `Appointment::pet()` (`BelongsTo`) via `appointments.pet_id`
  - `User::appointments()` (`HasMany`) ↔ `Appointment::veterinarian()` (`BelongsTo`) via `appointments.veterinarian_id`
- **Filament Relation Managers:**
  - `app/Filament/Resources/Owners/RelationManagers/PetsRelationManager.php` registered on `OwnerResource::getRelations()`
  - `app/Filament/Resources/Pets/RelationManagers/AppointmentsRelationManager.php` registered on `PetResource::getRelations()`
- **Relationship selectors:**
  - `PetResource`: `Select::make('owner_id')->relationship('owner', 'name')`
  - `AppointmentResource`: `Select::make('pet_id')->relationship('pet', 'name')` and `Select::make('veterinarian_id')->relationship('veterinarian', 'name', ...)` (filtered to active veterinarians while retaining historical assignments on edit)

---

## Automated Verification Baseline

Verified with `php artisan test --compact` against isolated `:memory:` SQLite (`PRAGMA foreign_keys = 1`):
- **100 passing tests, 1,923 assertions, 0 failures** across:
  - `tests/Feature/PawCareSchemaTest.php`
  - `tests/Feature/PawCareAuthorizationTest.php`
  - `tests/Feature/PawCareWritesTest.php`
  - `tests/Feature/PawCareRemediationTest.php`
  - `tests/Feature/FilamentPanelAccessTest.php`
  - `tests/Feature/PawCareFilamentResourceTest.php`
  - `tests/Feature/PawCareDashboardTest.php`
  - Stock `ExampleTest` files

---

## Scope & Limitations Reference

PawCare is a local academic demonstration application using synthetic data only. See `README.md` and `docs/filament-dependency-exception.md` for documented limitations, including the temporary local OpenSpout advisory exception and the absence of a public booking portal or production deployment.
