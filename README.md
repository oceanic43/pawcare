<p align="center">
  <img src="public/images/pawcare/dashboard-banner-final.png" alt="PawCare — Veterinary Clinic Management System" width="760">
</p>

# PawCare — Veterinary Clinic Management System

PawCare is a local staff-facing veterinary clinic management panel built with **Laravel 13** and **Filament v5** for an academic final assignment. It manages clinic staff accounts, pet owners, pet patient profiles, and veterinary appointments using role-based access control, clinic-local (`Asia/Manila`) display with UTC database storage, and a custom wabi-sabi clinic visual theme with locally hosted typography.

> **Scope notice:** PawCare is intended for **local academic demonstration** using synthetic data. It is not configured for public hosting or production deployment. See [Known Limitations](#known-limitations) and [docs/filament-dependency-exception.md](docs/filament-dependency-exception.md).

---

## Main Features

- **Custom PawCare Clinic Dashboard**
  - Cohesive warm-cream welcome card pairing dynamic time-of-day staff greetings and permission-aware quick actions with hand-drawn clinic artwork.
  - Four live, policy-scoped clinic statistic cards (Registered Owners, Registered Pets, Total/My Appointments, Upcoming Appointments).
  - Compact Upcoming & Recent Appointments overview in `Asia/Manila` time with a `View All` link.
  - Native SVG donut chart and matching legend summarizing all five appointment statuses (`Scheduled`, `Confirmed`, `Completed`, `Cancelled`, `No Show`).
- **Four Filament v5 Resources & Two Relation Managers**
  - **Users** (`Administration` group) — active admin staff management with self-lockout and last-active-administrator protections.
  - **Owners** (`Clinic Management` group) — owner directory with embedded `PetsRelationManager`.
  - **Pets** (`Clinic Management` group) — patient records with clinic-timezone birth-date validation and embedded `AppointmentsRelationManager`.
  - **Appointments** (`Clinic Management` group) — appointment scheduling, active-veterinarian filtering, historical assignment preservation, and role-specific field controls.
- **Cohesive Local Visual Identity**
  - Warm charcoal dark mode and warm cream light mode with muted botanical sage, dusty rose, slate blue, and ochre accents.
  - Locally hosted variable WOFF2 fonts (**Quicksand** for headings/branding and **Nunito** for body/UI) with SIL OFL 1.1 licenses stored in `public/fonts/pawcare/` — zero external font CDN calls.
  - Original paw SVG logo mark, favicon, and subtle sidebar sleeping-cat doodle.

### Screenshots

> **Note for submission:** Live browser screenshots are not committed in this repository (automated browser capture was unavailable during verification). Before final handover, capture and optionally place local screenshots under `docs/screenshots/` for:
> 1. Login page (`/admin/login`)
> 2. Dashboard in Dark Mode and Light Mode (`/admin`)
> 3. Owners list and Owner detail page with `PetsRelationManager`
> 4. Pets detail page with `AppointmentsRelationManager`
> 5. Appointments list/detail page and Users resource

---

## Technology Stack & Installed Versions

Verified from `composer.lock`, `package-lock.json`, and the local Windows development environment:

| Layer | Technology | Installed Version |
| :--- | :--- | :--- |
| Language Runtime | PHP | `8.5.12` (requires `^8.3`) |
| Backend Framework | Laravel | `13.49.0` |
| Admin Panel | Filament | `5.12.7` |
| Reactive UI | Livewire | `4.4.13` |
| Database | SQLite | File-backed local DB; `:memory:` for tests |
| Frontend Build | Vite + `laravel-vite-plugin` | `8.4.5` / `3.2.2` |
| Styling | Tailwind CSS (`@tailwindcss/vite`) | `4.3.5` |
| Local Server | Laravel Herd (Windows) | Serves `http://pawcare.test` |
| Package Managers | Composer / Node.js / npm | `2.11.4` / `v25.2.1` / `11.6.2` |
| Testing & Formatting | PHPUnit / Laravel Pint | `12.5.50` / `1.33.0` |

---

## Filament Resources & Relationships

| Navigation Group | Resource | Model | Default Table Columns (5) | Relationships |
| :--- | :--- | :--- | :--- | :--- |
| **Administration** | `UserResource` | `User` | `name`, `email`, `role`, `is_active`, `created_at` | `hasMany(Appointment, 'veterinarian_id')` |
| **Clinic Management** | `OwnerResource` | `Owner` | `name`, `email`, `phone`, `address`, `created_at` | `hasMany(Pet)` + `PetsRelationManager` |
| **Clinic Management** | `PetResource` | `Pet` | `name`, `owner.name`, `species`, `breed`, `sex` | `belongsTo(Owner)`, `hasMany(Appointment)` + `AppointmentsRelationManager` |
| **Clinic Management** | `AppointmentResource` | `Appointment` | `pet.name`, `veterinarian.name`, `scheduled_at`, `service`, `status` | `belongsTo(Pet)`, `belongsTo(User, 'veterinarian_id')` |

Foreign keys on `pets.owner_id`, `appointments.pet_id`, and `appointments.veterinarian_id` use `ON DELETE RESTRICT` to protect clinical history. Attempting to delete a referenced parent through Filament displays a clear failure notification rather than deleting dependent records.

---

## Staff Roles & Permissions

Only **active** staff accounts (`is_active = true`) may access `/admin` (`User::canAccessPanel()`). Inactive accounts are blocked at panel entry and across all policies and dashboard widgets.

| Capability | Administrator (`admin`) | Receptionist (`receptionist`) | Veterinarian (`veterinarian`) |
| :--- | :--- | :--- | :--- |
| **Users (Staff)** | Full CRUD (cannot deactivate, demote, or delete self or the last active admin) | No access | No access |
| **Owners & Pets** | Full CRUD | View, create, edit (no delete) | View only |
| **Appointments Visibility** | All clinic appointments | All clinic appointments | Assigned appointments only (`Appointment::visibleTo()`) |
| **Appointments Write Rules** | Full CRUD; all fields & statuses | Create (`scheduled`, `confirmed`); edit booking fields & set `scheduled`, `confirmed`, `cancelled`, `no_show` on non-completed visits; cannot edit `notes` or `completed` visits | Edit `notes` and set `completed` or `no_show` on own assignments only; cannot create, reassign, or reschedule |
| **Deletions** | Permitted (subject to `RESTRICT` foreign keys and last-admin protection) | Denied | Denied |

All staff writes route through `App\Actions\SaveStaffAccount` and `App\Actions\DeleteStaffAccount`; all appointment writes route through `App\Actions\SaveAppointment`. Full write contracts are documented in [docs/crud-requirements.md](docs/crud-requirements.md).

---

## Windows Installation Prerequisites

- **Windows 10 or 11**
- **Laravel Herd** with **PHP 8.3+** enabled (verified on PHP `8.5.12`) and `sqlite3` / `pdo_sqlite` / `zip` / `intl` extensions available (included with Herd)
- **Composer** `2.9+` (bundled with Herd; verified on `2.11.4`)
- **Node.js** and **npm** (verified on Node `v25.2.1`, npm `11.6.2`)

---

## Step-by-Step Local Installation (Windows + Laravel Herd)

1. **Place the project inside a Herd parked directory** (for example `<path-to-herd-sites>\pawcare`) so Herd automatically serves it at `http://pawcare.test`.

2. **Install PHP dependencies:**
   ```powershell
   composer install
   ```
   *(Note: `composer.json` includes an approved temporary local-only advisory ignore rule for OpenSpout `PKSA-fzw3-cjhk-3239` so Filament `5.12.7` resolves cleanly for this academic demo. See [docs/filament-dependency-exception.md](docs/filament-dependency-exception.md).)*

3. **Install frontend dependencies and build assets:**
   ```powershell
   npm ci
   npm run build
   ```
   Confirm `public/build/manifest.json` is generated.

4. **Create and configure `.env`:**
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your local URL, a dedicated demonstration SQLite file path, and the local demonstration password (defaults to `PawCare2026!` in `.env.example` for local academic demos; configurable via `PAWCARE_DEMO_PASSWORD`, minimum 8 characters — never commit `.env`):
   ```ini
   APP_URL=http://pawcare.test
   DB_CONNECTION=sqlite
   DB_DATABASE=<absolute-path-to-project>/database/pawcare-demo.sqlite
   PAWCARE_DEMO_PASSWORD=PawCare2026!
   ```
   *(Replace `<absolute-path-to-project>` with your full local project path using forward slashes, e.g., `<herd-sites-dir>/pawcare/database/pawcare-demo.sqlite`.)*

5. **Create a fresh demonstration SQLite file and confirm the database target:**
   ```powershell
   New-Item -ItemType File -Path database/pawcare-demo.sqlite -Force | Out-Null
   php artisan config:clear
   php artisan config:show database.default
   php artisan config:show database.connections.sqlite.database
   ```
   Verify that `database.connections.sqlite.database` points to `pawcare-demo.sqlite` (not an existing database you wish to preserve).

6. **Run migrations and the repeatable demo seeder:**
   ```powershell
   php artisan migrate
   php artisan db:seed --class=DemoSeeder
   ```
   - Never run `migrate:fresh` or destructive resets against a database containing data you want to keep.
   - `DemoSeeder` is idempotent (`firstOrCreate` / email lookup, no truncation) and requires `PAWCARE_DEMO_PASSWORD` (minimum 8 characters) in `.env`.

---

## Demo Accounts & Application Access

> **Local academic demonstration credentials only:** The accounts and fixed password below are synthetic credentials intended strictly for local classroom demonstration and grading. Do not reuse them in any hosted or production environment. The demo password remains configurable through `PAWCARE_DEMO_PASSWORD` in `.env`.

- **Application URL:** `http://pawcare.test/admin`
- **Demo Password (all four accounts):** `PawCare2026!`

Synthetic accounts created by `DemoSeeder` (alongside 5 owners, 8 pets, and 10 appointments across all 5 statuses):

| Account Name | Email | Role | Demo Password |
| :--- | :--- | :--- | :--- |
| Krystal Admin | `admin@pawcare.test` | Administrator | `PawCare2026!` |
| Dr. Miguel Santos | `miguel.santos@pawcare.test` | Veterinarian | `PawCare2026!` |
| Dr. Clara Reyes | `clara.reyes@pawcare.test` | Veterinarian | `PawCare2026!` |
| Bea Mendoza | `bea.mendoza@pawcare.test` | Receptionist | `PawCare2026!` |

---

## Guarded Automated Testing

Automated tests are strictly isolated from local SQLite files:
- `phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `DB_URL=""`, and `DB_FOREIGN_KEYS=true` via both `<server>` and `<env force="true">`.
- `Tests\TestCase::assertIsolatedSqlite()` runs automatically in `setUpTraits()` before any test trait or setup executes, asserting SQLite `:memory:`, zero attached disk files (`PRAGMA database_list`), and active foreign-key enforcement (`PRAGMA foreign_keys = 1`).

Run the full test suite:

```powershell
php artisan test --compact
```

**Latest verified baseline:** `100` passing tests, `1,923` assertions (`0` failures), covering schema constraints, authorization policies, write actions, administrator lockout protection, Filament resources and relation managers, `DemoSeeder`, and dashboard visibility/chart widgets.

---

## Additional Documentation

- [docs/assignment-checklist.md](docs/assignment-checklist.md) — Academic rubric compliance with codebase evidence
- [docs/demo-guide.md](docs/demo-guide.md) — 5–10 minute live presentation walkthrough
- [docs/crud-requirements.md](docs/crud-requirements.md) — Backend write contracts and Filament integration rules
- [docs/filament-dependency-exception.md](docs/filament-dependency-exception.md) — Temporary local OpenSpout security advisory exception

---

## Known Limitations & Future Enhancements

### Known Limitations
- **Local academic scope only:** PawCare is built for local classroom demonstration using synthetic records and is **not** hardened or configured for production deployment.
- **OpenSpout dependency advisory exception:** Filament `5.12.7` requires `openspout/openspout: ^4.23` (locked at `4.33.0`), which is affected by `PKSA-fzw3-cjhk-3239` / `GHSA-84qc-g7hh-cwgg`. Spreadsheet import/export actions are intentionally disabled, and the local-only ignore rule is documented in [docs/filament-dependency-exception.md](docs/filament-dependency-exception.md).
- **No public booking portal:** There is no public client-facing landing page, self-registration, or online appointment booking flow.
- **No production deployment:** Deployment, HTTPS termination, mail delivery, backups, and session revocation on account deactivation are outside the academic scope.
- **Automated browser verification:** All backend, Livewire, Filament resource, relation manager, and dashboard widget behaviors were verified with PHPUnit (`100` tests), and static assets were verified via Herd HTTP 200 checks. Automated Chrome DevTools screenshot inspection was unavailable in the development environment because Chrome remote debugging (`DevToolsActivePort`) was not active; visual review of responsive layouts and light/dark modes should be confirmed manually in a local browser.

### Future Enhancements
- Remove the OpenSpout exception once Filament releases an official `5.x` version compatible with patched OpenSpout `>= 5.16.1`.
- Add appointment overlap detection and veterinarian schedule availability checks (intentionally deferred).
- Add session invalidation and `remember_token` rotation when staff accounts are deactivated, demoted, or reset.
- Add appointment billing/invoicing, vaccination history records, and reminder notifications.
