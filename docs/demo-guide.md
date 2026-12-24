# PawCare — Live Demonstration Guide (5–10 Minutes)

This walkthrough is designed for a smooth 5–10 minute academic presentation using the synthetic dataset seeded by `DemoSeeder` in `database/pawcare-demo.sqlite`.

---

## Before Starting (1-Minute Setup Check)

> **Local academic demonstration credentials only:** The synthetic accounts and password below are strictly for local classroom demonstration. The password remains configurable via `PAWCARE_DEMO_PASSWORD` in `.env`.

1. Confirm **Laravel Herd** is running and serving `http://pawcare.test/admin`.
2. Use the shared local demonstration password **`PawCare2026!`** for all four synthetic accounts:
   - **Administrator:** `admin@pawcare.test` (`Krystal Admin`) — `PawCare2026!`
   - **Veterinarian 1:** `miguel.santos@pawcare.test` (`Dr. Miguel Santos`) — `PawCare2026!`
   - **Veterinarian 2:** `clara.reyes@pawcare.test` (`Dr. Clara Reyes`) — `PawCare2026!`
   - **Receptionist:** `bea.mendoza@pawcare.test` (`Bea Mendoza`) — `PawCare2026!`

---

## Presentation Walkthrough

### 1. Staff Login (~1 minute)
1. Open **`http://pawcare.test/admin`** — point out that unauthenticated visitors are redirected to `/admin/login`.
2. Highlight the PawCare login presentation: custom hand-drawn pencil-sketch clinic banner, paw emblem, locally hosted Quicksand & Nunito fonts, and clean dark/light styling.
3. Sign in as **`admin@pawcare.test`** with password **`PawCare2026!`**.
4. Mention that panel access is enforced server-side (`User::canAccessPanel()` requires an active staff account).

### 2. Clinic Overview Dashboard (~1.5 minutes)
1. Point out the cohesive **warm-cream welcome card** with the dynamic greeting (`Good morning/afternoon/evening, Krystal Admin`), embedded clinic artwork, and role-aware quick actions (`Book Appointment`, `Register Owner`, `Manage Staff`).
2. Highlight the **four live statistics cards**:
   - Registered Owners (`5`)
   - Registered Pets (`8`)
   - Total Appointments (`10`)
   - Upcoming Appointments (live count of future `Scheduled` and `Confirmed` visits)
3. Walk through the lower two-column layout:
   - **Left — Upcoming & Recent Appointments:** Compact rows showing pet name, service, clinic time (`Asia/Manila`), status pill, and the `View All →` link.
   - **Right — Appointment Status Overview:** Native SVG donut chart with total visits in the center and a color-matched legend across all five statuses (`Scheduled`, `Confirmed`, `Completed`, `Cancelled`, `No Show`).
4. Note the organized sidebar navigation groups: **Overview**, **Clinic Management**, and **Administration** (plus the subtle sleeping-cat footer doodle).

### 3. Owners & Pets Relationship (~1.5 minutes)
1. Open **Clinic Management → Owners** — point out the 5 table columns (`Name`, `Email`, `Phone`, `Address`, `Registered`) and live search.
2. Open **`Carlo Villanueva`** (`View` or `Edit`) and scroll to the **Pets** relation manager (`PetsRelationManager`).
3. Show that `Carlo Villanueva` already owns **`Bantay`** (Dog, Aspin) and **`Muning`** (Cat, Puspin).
4. *(Optional live action)* Click **Edit** on `Carlo Villanueva` and demonstrate creating a temporary synthetic pet through the relation manager — point out the `Select` (Sex) and `DatePicker` (Date of birth, which rejects future dates in `Asia/Manila`).

### 4. Appointment Creation & Management (~1.5 minutes)
1. Open **Clinic Management → Pets** (showing its 5 columns including `Owner` and `Sex` badge) and click **`Bantay`**.
2. Scroll to the **Appointments** relation manager (`AppointmentsRelationManager`), showing Bantay's linked history (`Annual Rabies Vaccination` — Completed, and `Deworming Booster` — Scheduled).
3. Click **Book Appointment** (or open **Clinic Management → Appointments → New appointment**) to demonstrate:
   - `Select` relationship pickers for **Pet** and **Veterinarian**
   - `DateTimePicker` for **Scheduled time** (clinic-local `Asia/Manila`, stored in UTC; rejects past times on new bookings)
   - `TextInput` for **Service**, `Select` for **Status**, and `Textarea` for **Notes**
4. Open an existing appointment (for example, `Bantay — Annual Rabies Vaccination`) to highlight the descriptive page header (`Pet — Service` plus scheduled clinic time and assigned veterinarian) and status badge.

### 5. Veterinarian Assignment & Role Scoping (~1 minute)
1. Explain that the **Veterinarian** selector automatically filters to **active veterinarians** (`Dr. Miguel Santos` and `Dr. Clara Reyes`), excluding receptionists, admins, and inactive staff while preserving historical assignments on past records.
2. *(Optional live role check)* Sign out from the top-right user menu and sign in briefly as **`miguel.santos@pawcare.test`**:
   - Show that the **Administration** group (`Users`) is hidden.
   - Show that the dashboard stats, donut chart, and appointments list automatically scope to **Dr. Miguel Santos's** assigned appointments only (`5` visits instead of `10`).
   - Show that when editing an assigned appointment, a veterinarian can update clinical **Notes** and mark **`Completed`** or **`No Show`**, while booking fields remain protected.
3. Sign back in as **`admin@pawcare.test`** (if you switched accounts).

### 6. Users Resource & Staff Roles (~1 minute)
1. Open **Administration → Users** — show the 5 columns (`Name`, `Email`, `Role` badge, `Active` icon, `Created`) and role/active filters.
2. Click **Edit** on a staff account (such as `Bea Mendoza`) to show:
   - `TextInput` (`Name`, `Email`, `Password` — optional on edit to keep existing password)
   - `Select` (`Role`: Admin, Veterinarian, Receptionist)
   - `Toggle` (`Active account`)
3. Mention the built-in safeguards: administrators cannot deactivate, demote, or delete their own account or remove the last active administrator, and deleting a staff member or owner with linked records is cleanly blocked by `RESTRICT` foreign-key protection.

### 7. Light & Dark Modes (~30 seconds)
1. Open the top-right **User Menu** and toggle between **Dark mode** (warm charcoal surfaces + muted sage accents) and **Light mode** (warm cream surfaces + readable dark ink).
2. Briefly resize the browser window (or open DevTools device toolbar) to show the responsive sidebar drawer and stacked dashboard cards.

### 8. Closing Requirement Recap (~30 seconds)
Summarize the six satisfied assignment requirements clearly for the instructor:
1. **Filament v5** (`v5.12.7` on Laravel 13)
2. **Four resources:** `Users`, `Owners`, `Pets`, and `Appointments`
3. **Users table resource** with role/active management and security protections
4. **Six input types** (`TextInput`, `Select`, `Toggle`, `Textarea`, `DatePicker`, `DateTimePicker` — exceeding the 4-type minimum)
5. **Five default table columns** on every resource
6. **Relationships across resources:** `Owner → Pets` and `Pet → Appointments` relation managers plus `Veterinarian → Appointments` assignment
