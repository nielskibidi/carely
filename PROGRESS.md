# PROGRESS — Carely

Last updated: 6 December 2026

This file tracks what is actually implemented and verified. Requirements live in `PRD.md`,
technical rules in `ARCHITECTURE.md`, UI rules in `DESIGN.md`, working rules in `AGENTS.md`.
A task is only listed as done after it was implemented and its checks passed.

---

## 1. Current State

Foundation is in place (Laravel 13 + Inertia v3 + Vue 3 starter kit, Fortify auth) and Phase 0.1
(application configuration) is done: the app is named **Carely**, runs in **Asia/Pontianak**, and uses
**MySQL 8** with database `carely`. The master data layer (clinics, doctors, doctor schedules) exists
at the database/model level only, and role/permission (Phase 0.2) is now installed with the five roles,
two permissions, and five development accounts.

Still open: teal theme, role-based navigation, the Laravel starter Welcome page, HTTP middleware and
Policies that consume the roles, and every HTTP layer for master data (no controllers, routes, policies,
or Vue pages yet).

CI: the `tests` workflow now provisions an ephemeral MySQL 8.4 service for `php artisan migrate --force`
(local result not yet confirmed on GitHub).

Test suite: 37 tests / 125 assertions, all passing.

---

## 2. Completed

### 2.1 Foundation (from the starter kit)

- Laravel 13.45, PHP 8.3, Inertia 3, Vue 3 + TypeScript, Tailwind CSS 4, reka-ui/shadcn-vue components.
- Authentication via Laravel Fortify (login, register, password reset, 2FA, profile & security settings).
- Pest installed, `tests/Pest.php` enables `RefreshDatabase` for `tests/Feature`.

### 2.2 Master data schema — clinics, doctors, doctor_schedules (F-17, database part only)

Migrations (explicit ordered timestamps so the foreign keys resolve):

| Migration                                         | Table              | Columns                                                                                                                                                                      |
| ------------------------------------------------- | ------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `2026_12_06_000001_create_clinics_table`          | `clinics`          | `code` (unique), `name`, `is_active`, timestamps, `deleted_at`                                                                                                               |
| `2026_12_06_000002_create_doctors_table`          | `doctors`          | `code` (unique), `name`, `specialty`, `clinic_id` (FK → clinics), `is_active`, timestamps, `deleted_at`                                                                      |
| `2026_12_06_000003_create_doctor_schedules_table` | `doctor_schedules` | `doctor_id` (FK → doctors), `day_of_week` (tinyint 1–7), `start_time`, `end_time` (time), `quota`, `slot_minutes`, timestamps, unique `(doctor_id, day_of_week, start_time)` |

Models (`app/Models/`):

- `Clinic` — `SoftDeletes`, `doctors()` has many, `is_active` cast to boolean.
- `Doctor` — `SoftDeletes`, `clinic()` belongs to, `schedules()` has many, `is_active` cast to boolean.
- `DoctorSchedule` — `doctor()` belongs to, `day_of_week` / `quota` / `slot_minutes` cast to integer.

Factories (`database/factories/`): `ClinicFactory`, `DoctorFactory`, `DoctorScheduleFactory`
with fake data only; `inactive()` states on clinic and doctor.

Tests (`tests/Feature/MasterDataModelTest.php`):

- relations clinic → doctors → schedules,
- unique index on `(doctor_id, day_of_week, start_time)`,
- clinics and doctors are soft deleted, not removed,
- clinic `code` is unique.

### 2.3 Phase 0.1 — Application configuration

- **App name**: `APP_NAME=Carely` in `.env` and `.env.example`. Fallbacks changed from `Laravel` to
  `Carely` in `config/app.php`, `config/mail.php`, `config/logging.php`, `resources/views/app.blade.php`,
  and `resources/js/app.ts`. Package identity updated in `composer.json` (`carely/carely`,
  description "Carely - hospital patient registration system.") and `package.json` (`"name": "carely"`).
- **Timezone**: new `APP_TIMEZONE=Asia/Pontianak`; `config/app.php` reads it via
  `env('APP_TIMEZONE', 'UTC')` instead of a hard-coded `UTC`.
- **Database**: `.env` and `.env.example` now use `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`,
  `DB_PORT=3306`, `DB_DATABASE=carely`, `DB_USERNAME=root`, empty password. `config/database.php`
  defaults changed from `laravel` to `carely` for the `mysql` and `mariadb` connections.
- **Fake data locale**: `APP_FAKER_LOCALE=id_ID` so factories and seeders generate Indonesian data.
- **Starter kit identity cleanup**: the Laravel logo mark in `AppLogoIcon.vue` and `public/favicon.svg`
  was replaced with a rounded Carely plus; `favicon.ico` and `apple-touch-icon.png` were regenerated in
  teal `#0F766E` with a white plus. The "Repository" and "Documentation" links to the Laravel starter kit
  were removed from `AppHeader.vue` and `AppSidebar.vue`.
- **Docs**: `README.md` now documents `APP_TIMEZONE` and uses `npm run check` instead of the removed
  `npm run lint` script.
- **MySQL**: database `carely` created (utf8mb4 / utf8mb4_unicode_ci) and all migrations applied.
  The previous SQLite file (`database/database.sqlite`) was left untouched, not deleted.

Verified on 6 December 2026 (MySQL 8.4.3 running via Laragon):

```
php artisan config:show app.name      -> Carely
php artisan config:show app.timezone  -> Asia/Pontianak
php artisan config:show database.default -> mysql
php artisan migrate                   -> 7 migrations DONE (users, cache, jobs, 2FA, clinics, doctors, doctor_schedules)
mysql -e "USE carely; SHOW TABLES;"   -> 12 tables including clinics, doctors, doctor_schedules
php artisan test                      -> 37 passed, 125 assertions
vendor/bin/pint --test                -> passed
npm run check                         -> 64 files formatted, 0 lint issues
npm run types:check                   -> passed
npm run build                         -> success
```

### 2.4 CI workflow — MySQL service for GitHub Actions

`.github/workflows/tests.yml` ran `composer setup`, whose `php artisan migrate --force` read the MySQL
settings from `.env.example` while no database was listening in CI, producing
`SQLSTATE[HY000] [2002] Connection refused`.

Fix, without removing any existing CI stage:

- Added an ephemeral **MySQL 8.4** service container with `MYSQL_DATABASE=carely`, throwaway
  `carely`/`carely` credentials, root password `root`, host port `3306:3306`, and a `mysqladmin ping`
  health check (10 s interval, 5 s timeout, 10 retries, 20 s start period).
- Added `extensions: pdo_mysql, mysqli` to `shivammathur/setup-php`, because the runner previously only
  needed SQLite and the MySQL driver was not guaranteed.
- Added a "Wait for MySQL" step that retries a PDO connection up to 30 times before migrations run.
- Passed `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=carely`,
  `DB_USERNAME=carely`, `DB_PASSWORD=carely` to the "Setup Application" step only, so
  `php artisan migrate --force` uses the service. PHPUnit keeps its isolated in-memory database from
  `phpunit.xml`; no application, database, or test requirements were changed.
- Existing stages are untouched: checkout, PHP/Node setup, `composer setup`, `composer ci:check`.

Verified on 6 December 2026:

```
YAML parse (symfony/yaml)           -> valid; mysql:8.4 service, 6 steps
same carely/carely credentials
against local MySQL 8.4.3           -> php artisan migrate:status: 7 migrations "Ran"
php artisan test                    -> 37 passed, 125 assertions
```

Not yet verified: the workflow has not been executed on GitHub Actions from this machine, so the green
run still has to be confirmed on the repository after pushing.

Verified on 6 December 2026 (MySQL 8.4.3 running via Laragon):

```
php artisan config:show app.name      -> Carely
php artisan config:show app.timezone  -> Asia/Pontianak
php artisan config:show database.default -> mysql
php artisan migrate                   -> 7 migrations DONE (users, cache, jobs, 2FA, clinics, doctors, doctor_schedules)
mysql -e "USE carely; SHOW TABLES;"   -> 12 tables including clinics, doctors, doctor_schedules
php artisan test                      -> 37 passed, 125 assertions
vendor/bin/pint --test                -> passed
npm run check                         -> 64 files formatted, 0 lint issues
npm run types:check                   -> passed
npm run build                         -> success
```

### 2.5 Phase 0.2 — Roles and permissions (Spatie)

Package: `spatie/laravel-permission` **8.5.2** (requires PHP ^8.3, `illuminate/*` ^12|^13, so it fits
Laravel 13.45). Its dependency `spatie/laravel-package-tools` 1.93.3 came along; nothing else changed.

Published assets:

- `config/permission.php` (defaults kept: `teams => false`, `web` guard, cache on).
- `database/migrations/2026_12_06_151528_create_permission_tables.php` creating `permissions`, `roles`,
  `model_has_permissions`, `model_has_roles`, `role_has_permissions`.

Application code:

- `app/Enums/RoleName.php` — the five roles as a string-backed enum, plus `permissions()` as the single
  source of the role → permission mapping.
- `app/Enums/PermissionName.php` — `patients.view-full`, `patients.edit-identity`.
- `app/Models/User.php` — uses `Spatie\Permission\Traits\HasRoles`; Fortify authentication, registration,
  password reset and 2FA are untouched, and no new login flow or route was added.

Roles and permissions seeded:

| Role         | Permissions                                      |
| ------------ | ------------------------------------------------ |
| `admin`      | `patients.view-full`, `patients.edit-identity`   |
| `registrar`  | `patients.view-full`                             |
| `nurse`      | none                                             |
| `management` | none                                             |
| `patient`    | none                                             |

Seeders (`database/seeders/`, called from `DatabaseSeeder` in this order):

- `PermissionSeeder` — `Permission::findOrCreate` for each enum case.
- `RoleSeeder` — `Role::findOrCreate` plus `syncPermissions` from the enum mapping.
- `UserSeeder` — one development account per role, `firstOrCreate` + `syncRoles`.
- All three are idempotent (verified by running `php artisan db:seed` three times: 5 roles, 2 permissions,
  5 users, 5 role assignments). The starter kit's `Test User` seeding line was removed; the five Carely
  accounts replace it.

Development accounts (password for all: `password` — local development only, never for production):

| Role       | Email                    | Name                   |
| ---------- | ------------------------ | ---------------------- |
| admin      | `admin@carely.test`      | Administrator Carely   |
| registrar  | `registrar@carely.test`  | Petugas Pendaftaran    |
| nurse      | `nurse@carely.test`      | Perawat Klinik         |
| management | `management@carely.test` | Manajemen Rumah Sakit  |
| patient    | `patient@carely.test`    | Pasien Contoh          |

Tests: `tests/Feature/RolePermissionTest.php` covers the five roles, the exact permission list, assigning
a role to a user, permissions granted per role, roles without permissions being denied, idempotent seeders,
and login with a seeded account through the existing Fortify route.

Verified on 6 December 2026:

```
php artisan migrate                       -> create_permission_tables DONE
php artisan db:seed (3x)                  -> 5 roles, 2 permissions, 5 users, 5 role assignments
php artisan test                          -> 44 passed, 145 assertions
vendor/bin/pint --test                    -> passed
composer types:check (PHPStan)            -> 0 errors
npm run check                             -> 64 files formatted, 0 lint issues
npm run types:check                       -> passed
npm run build                             -> success
```

---

## 3. Key Decisions Taken

- **Migration order is explicit, not generated in bulk.** `doctor_schedules` sorts before `doctors`
  alphabetically, so sequential timestamps (`..._000001`–`..._000003`) guarantee clinics → doctors →
  schedules on a fresh migrate.
- **Soft deletes only where medical history requires them.** `clinics` and `doctors` use soft deletes
  (per `ARCHITECTURE.md` 6.2); `doctor_schedules` do not, and they cascade-delete only if a doctor row is
  force-deleted — inside the app doctors are soft-deleted, so schedules stay intact.
- **No cascade from clinics to doctors.** Removing a clinic must not silently delete doctors; the FK
  keeps the default restrict behaviour.
- **Times are stored as SQL `TIME` and read as strings** (`'08:00:00'`), not cast to `datetime`, so no
  fake date is attached to a recurring weekly schedule. Formatting for the UI (`08.00`) belongs to the
  presentation layer.
- **Model style follows the starter kit's `User` model**: Laravel 13 `#[Fillable]` attribute, casts in
  `casts()`, PHPDoc property blocks. Factories are typed with `@extends Factory<Model>`.
- **Factories were added, seeders were not.** Factories are needed for tests now; the sample-data
  seeder for clinics/doctors/schedules belongs to the F-17 master data step.
- **Scope was kept to migrations + models.** No controller, route, FormRequest, policy, or Vue page was
  created for master data.
- **Timezone is env-driven, not hard-coded.** `APP_TIMEZONE` is read in `config/app.php` so staging and
  production can override it without editing code, as described in `ARCHITECTURE.md` section 19.
- **MySQL replaces SQLite in the environment, but the SQLite file is preserved.** Switching the
  connection does not delete existing local data; the file remains on disk as a backup.
- **`APP_LOCALE` stays `en` for now.** Indonesian validation messages need a published `lang/id`
  translation set; switching the locale before that would show raw translation keys.
- **Remaining Laravel branding is deferred, not ignored.** The Welcome page is a full starter-kit
  marketing page and is a UI task, not configuration; it is listed under open work.
- **CI runs migrations on MySQL but keeps SQLite for PHPUnit.** The MySQL service makes
  `php artisan migrate --force` realistic, while the existing in-memory test database stays untouched;
  this avoids silently changing how tests are isolated. Database variables are scoped to the setup step
  because GitHub job-level variables would override `phpunit.xml` (PHPUnit does not force-overwrite
  existing environment variables).
- **Roles and permissions live in enums, not scattered strings.** `RoleName` and `PermissionName` are the
  only place the names are written; seeders and tests read from them, so a permission cannot be granted
  by a role without changing one mapping.
- **Role → permission mapping is deliberately narrow.** Only `admin` and `registrar` receive anything;
  `patient`, `nurse`, and `management` stay empty until a PRD requirement needs otherwise. No extra
  permission was invented beyond `patients.view-full` and `patients.edit-identity`.
- **Spatie teams are disabled.** Carely has one hospital per installation, so role assignments are global
  and the default `web` guard is used. This keeps middleware and future Policies simple.
- **Seeders are idempotent by construction.** `findOrCreate` for roles/permissions, `firstOrCreate` plus
  `syncRoles` for users, and `syncPermissions` (not `givePermissionTo`) so re-running `db:seed` converges
  instead of duplicating or accumulating.
- **Development credentials are explicit and fake.** All sample accounts use the password `password` and
  `@carely.test` addresses. They are development-only, documented in `PROGRESS.md`, and the production
  database should be seeded with real accounts created by an administrator.
- **No authorization layer yet.** Phase 0.2 only installs roles, permissions, and the `HasRoles` trait;
  middleware aliases, Policies, and route protection are intentionally deferred so they can be built
  together with the pages they guard.

---

## 4. Next Tasks (in order)

1. **Confirm CI on GitHub** — push the workflow change and verify the `tests` workflow passes with the
   MySQL service before treating CI as fixed.
2. **Phase 0.3 — Teal theme**: apply the `DESIGN.md` palette to `resources/css/app.css` (light, dark,
   success/warning/info) and set the Carely name/logo in the layouts.
3. **Phase 0.4 — Role navigation**: replace the leftover Dashboard-only menu with the menu per role from
   `DESIGN.md` section 6.3, and redirect each role to its start page after login.
4. **Seed sample master data (F-17)** — clinics, doctors, and weekly schedules with quotas, fake data only.
5. **Master data CRUD for admin (F-17)** — thin controllers + FormRequests + Policies + Vue pages for
   clinics, doctors, schedules, and quotas; server-side pagination; Indonesian validation messages.
6. **Patients module (F-02, F-03, F-04, F-11)** — patients migration/model/factory, medical record number
   service, NIK duplicate check, patient search.
7. **Authorization wiring** — register Spatie's middleware aliases (`role`, `permission`) in
   `bootstrap/app.php`, add the first Policy (patients), and cover route protection with tests when the
   first guarded module exists.

---

## 5. Known Issues and Open Items

- The `Welcome` page still shows the Laravel starter marketing content (logo, Laracasts/Cloud links). It
  is a UI task and should be replaced when the patient-facing home page is built.
- `AppLogoIcon` now renders a Carely plus, but the sidebar/topbar still use starter kit colors until the
  teal theme lands in Phase 0.3.
- `APP_LOCALE` is `en`; Indonesian validation and UI messages require a `lang/id` translation set.
- Both `AppHeader` and `AppSidebar` still show only a "Dashboard" menu item; role-based navigation is
  Phase 0.4.
- Local MySQL was started manually for verification because the Laragon MySQL service was not running;
  it should normally be started from Laragon before `composer run dev`.
- `composer update --lock` runs Boost's `boost:update` script, which rewrote `AGENTS.md` during this task.
  The file was restored from git; future runs should check `AGENTS.md` afterwards.
- Master data has no HTTP layer yet: no admin routes, policies, or pages, so it cannot be exercised from
  the browser — only through the database, models, and tests.
- No seeder exists for clinics, doctors, or schedules, so a fresh database has empty master data.
- The `npm run lint` mismatch is resolved: `AGENTS.md` and `README.md` now reference `npm run check`.
- The GitHub Actions workflow has not been run on GitHub since the MySQL service was added; CI is only
  locally validated (YAML parse plus the same credentials against local MySQL 8.4.3). Confirm the green
  run on the repository before treating CI as fixed.
- PHPUnit still uses the isolated in-memory SQLite database defined in `phpunit.xml`; only the
  application migration step in CI runs on MySQL. Switching the test suite to MySQL would be a separate,
  deliberate change.
- The five development accounts share the password `password`. They exist only for local testing and must
  not be created in production; there is no admin screen to manage them yet.
- Roles and permissions are seeded but not enforced anywhere: no middleware alias, Policy, or route guard
  uses them yet, so a logged-in user still reaches `dashboard` regardless of role.
- `patient`, `nurse`, and `management` currently have no permissions at all. That is intentional until the
  related PRD features (own-data access, queue handling, reports) are built.
- `composer require spatie/laravel-permission` also ran Boost's `boost:update` script, which rewrote
  `AGENTS.md`; the file was restored from git afterwards. Any future `composer` command that runs
  `post-autoload-dump` scripts should be followed by a `git status` check on `AGENTS.md`.
