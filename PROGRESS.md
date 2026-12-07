# PROGRESS — Carely

Last updated: 7 December 2026

This file tracks what is actually implemented and verified. Requirements live in `PRD.md`,
technical rules in `ARCHITECTURE.md`, UI rules in `DESIGN.md`, working rules in `AGENTS.md`.
A task is only listed as done after it was implemented and its checks passed.

---

## 1. Current State

Foundation is in place (Laravel 13 + Inertia v3 + Vue 3 starter kit, Fortify auth) and Phase 0.1
(application configuration) is done: the app is named **Carely**, runs in **Asia/Pontianak**, and uses
**MySQL 8** with database `carely`. The master data layer (clinics, doctors, doctor schedules) exists
at the database/model level, role/permission (Phase 0.2) is installed with the five roles, three
permissions, and five development accounts, the teal Carely theme (Phase 0.3) is applied in light and
dark mode, and Phase 0.4 adds role-aware navigation plus post-login redirects with a safe fallback.
Forbidden (403) and Not Found (404) responses now render dedicated Indonesian Inertia pages instead of
Laravel's default error screen. F-17 is complete: fictional sample clinics, doctors, and schedules are
seeded, and admins can manage clinics, doctors, schedules, and quotas through server-rendered Inertia
pages with server-side pagination, search, filters, and role/permission checks. F-02, F-03, F-04, and
F-11 are also complete for counter staff: admins and registrars can register new patients (including
minimal IGD records), the six-digit medical record number is generated safely, NIK duplicates are
rejected, and patients can be searched, filtered, and edited; only admins may change NIK, name, or
birth date.

Still open: English starter-kit copy on auth/settings pages and role-specific destination pages (patient
home, staff work lists, reports). All five known roles still share the existing dashboard as their start
page; the admin menu exposes the master data pages and the registrar menu exposes the patient pages.

CI: the `tests` workflow provisions an ephemeral MySQL 8.4 service for `php artisan migrate --force`.
Confirmed on GitHub: commit `e26d260463cb681f662e31c1cd76b6229a50c1de`, workflow `tests`, run #16, success.

Test suite: 169 tests / 981 assertions, all passing.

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

Confirmed on GitHub on 7 December 2026: commit `e26d260463cb681f662e31c1cd76b6229a50c1de`,
workflow `tests`, run #16, status success. CI is treated as fixed; the workflow was not changed in the
F-17 seeder task.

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
- `app/Enums/PermissionName.php` — `patients.view-full`, `patients.edit-identity`, and the F-17 addition
  `master-data.manage`.
- `app/Models/User.php` — uses `Spatie\Permission\Traits\HasRoles`; Fortify authentication, registration,
  password reset and 2FA are untouched, and no new login flow or route was added.

Roles and permissions seeded:

| Role         | Permissions                                      |
| ------------ | ------------------------------------------------ |
| `admin`      | `patients.view-full`, `patients.edit-identity`, `master-data.manage` |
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

### 2.6 Phase 0.3 — Teal theme and Carely branding

Applied the `DESIGN.md` palette through the starter kit's existing CSS variables, so components keep using
theme classes and no page hard-codes a colour.

**Theme tokens** (`resources/css/app.css`):

- Light mode: `--primary` deep teal `#0F766E`, `--primary-foreground` white, `--ring` teal-500 `#14B8A6`,
  `--background` slate-50 `#F8FAFC`, `--foreground` slate-900 `#0F172A`, `--muted-foreground` slate-600
  `#475569`, `--border` / `--input` slate-200 `#E2E8F0`, `--accent` teal-50 `#F0FDFA` with teal-800 text,
  `--destructive` red-600 `#DC2626`.
- Dark mode: `--background` `#0B1220`, `--card` / `--popover` `#111827`, `--border` `#1F2937`,
  `--foreground` `#F1F5F9`, `--muted-foreground` `#94A3B8`, `--primary` teal-400 `#2DD4BF` with
  `--primary-foreground` `#042F2E`, `--accent` teal-900 `#134E4A` with teal-100 text, `--ring` teal-400.
- Added custom status tokens and registered them with Tailwind: `--success`, `--warning`, `--info` (plus
  foregrounds), used by `text-success` / `text-destructive` instead of raw palette classes.
- Sidebar tokens follow the same palette (`--sidebar` white / `#111827`, teal active states).
- Chart tokens use teal, blue, amber, green, and teal-400.
- Hex values were converted to OKLCH, matching the starter kit's existing variable format.

**Branding and layout:**

- `resources/views/app.blade.php` — pre-paint background colours now match the Carely light/dark background.
- `resources/js/app.ts` — Inertia progress bar uses the Carely deep teal.
- `resources/js/components/AppLogo.vue` — mark uses `bg-sidebar-primary` / `text-sidebar-primary-foreground`
  instead of hard-coded white/black.
- `resources/js/components/AppHeader.vue` — active item, underline, avatar fallback, and breadcrumb colours
  use theme tokens; mobile sheet says "Menu navigasi"; logo mark is teal.
- `resources/js/components/NavMain.vue` — group label changed from "Platform" to "Menu".
- `resources/js/components/NavFooter.vue` — theme text colours instead of neutral palette.
- `resources/js/components/AppearanceTabs.vue` — theme tokens, Indonesian labels (Terang / Gelap / Sistem),
  `aria-pressed`, and labelled button group.
- `resources/js/components/PlaceholderPattern.vue`, `TextLink.vue`, `pages/auth/TwoFactorChallenge.vue` —
  decorative lines use `border` instead of neutral grays.
- `resources/js/components/InputError.vue` — `text-destructive` plus `role="alert"`.
- `resources/js/components/DeleteUser.vue`, `TwoFactorSetupModal.vue`, `pages/auth/Login.vue`,
  `pages/auth/ForgotPassword.vue` — status colours use `success` / `destructive` tokens.
- Auth layouts (`AuthSimpleLayout.vue`, `AuthCardLayout.vue`, `AuthSplitLayout.vue`) — Carely mark and
  wordmark in teal; split layout uses `bg-primary` with `text-primary-foreground` and the tagline.
- `resources/js/pages/Welcome.vue` — replaced the Laravel starter marketing page with a simple Carely
  landing page (hero, tagline, three benefit cards, login/register/dashboard links). Indonesian copy,
  responsive, light/dark, no dashboard or role navigation.

**Not changed in this phase:** database, roles, permissions, authentication, routes, and the existing
Dashboard page. The `Dashboard` menu item in `AppSidebar.vue` / `AppHeader.vue` stays until Phase 0.4.

Verified on 6 December 2026:

```
npm run check                             -> 64 files formatted, 0 lint issues
npm run types:check                       -> passed
npm run build                             -> success (3746 modules)
vendor/bin/pint --dirty                   -> passed
php artisan test                          -> 44 passed, 145 assertions
Browser (carely.test)                     -> Welcome, Login, Dashboard, Appearance render in light
                                             and dark mode; no console errors on Welcome/Login
```

Browser check: screenshots were taken at a 375–430 px viewport for the Welcome, Login, Dashboard, and
Appearance pages in both modes. Colours, contrast, and layout matched `DESIGN.md`; the only console
messages were pre-existing SSR hydration warnings on sidebar pages (see open items).

### 2.7 Phase 0.4 — Role-based navigation and post-login redirect

Reviewed the actual repository state before coding: Spatie has five roles (`patient`, `registrar`,
`nurse`, `admin`, `management`) and two permissions (`patients.view-full`, `patients.edit-identity`).
The only authenticated page is `/dashboard`; no patient home, staff work list, admin dashboard, or
reports page exists yet. The route was guarded by `auth` + `verified` only, and `AppSidebar` /
`AppHeader` both hard-coded a single Dashboard item.

Server-side mapping (`app/Services/RoleNavigationService.php`):

| Role         | Start page            | Menu shown (only existing destinations)    |
| ------------ | --------------------- | ------------------------------------------ |
| `patient`    | `/dashboard`          | Beranda (`/dashboard`), Akun (`/settings/profile`) |
| `registrar`  | `/dashboard`          | Dashboard (`/dashboard`)                   |
| `nurse`      | `/dashboard`          | Dashboard (`/dashboard`)                   |
| `admin`      | `/dashboard`          | Dashboard (`/dashboard`)                   |
| `management` | `/dashboard`          | Dashboard (`/dashboard`)                   |
| none/unknown | `/` (public Welcome)  | none                                       |

The service picks one deterministic role when a user somehow holds several (admin → management →
registrar → nurse → patient) and ignores unrecognized Spatie role names instead of guessing.

Authentication changes:

- `app/Http/Responses/LoginResponse.php` redirects known roles to the role start page (respecting
  `redirect()->intended()`), and sends accounts without a recognized role to `/` with a warning toast.
- `app/Http/Responses/RegisterResponse.php` keeps self-registration working: new accounts have no role
  yet, so they land on `/` with an info toast saying access still has to be granted. This prevents a
  freshly registered account from hitting a forbidden dashboard.
- Both responses are bound over Fortify's defaults in `FortifyServiceProvider`. Fortify's login,
  2FA, password reset, and registration pipelines are otherwise unchanged.

Server-side authorization:

- Registered Spatie's `role` middleware alias in `bootstrap/app.php`.
- `/dashboard` now requires `auth`, `verified`, and one of the five `RoleName` enum values. Hiding a
  menu item is not the only control: users with no role or an unknown role receive HTTP 403 there.
- Settings routes keep their existing `auth` / `verified` rules; nothing unrelated was changed.

Shared Inertia data and UI:

- `HandleInertiaRequests` now shares `auth.roles`, `auth.permissions`, `auth.home`, and a server-built
  `navigation` array. The server remains the source of truth for menu visibility.
- `resources/js/composables/useRoleNavigation.ts` adds icons to the shared items.
- `AppSidebar.vue` and `AppHeader.vue` use that composable instead of a hard-coded Dashboard item, and
  their logo links to `auth.home`.
- `Welcome.vue` keeps its Phase 0.3 design. The signed-in call-to-action now points to the role start
  page, or to account settings when the account has no recognized role.

Tests (`tests/Feature/RoleNavigationTest.php`, updated `DashboardTest`, `AuthenticationTest`,
`RegistrationTest`):

- each known role is redirected to the dashboard after login;
- no-role and unknown-role accounts go to `/` with a warning;
- menu items and `auth.roles` match the patient, registrar, nurse, admin, and management mappings;
- accounts without a recognized role receive no menu items;
- guests are redirected to login and no-role/unknown-role users are forbidden from `/dashboard`;
- registration still authenticates the user and redirects safely to `/`.

Verified on 6 December 2026:

```
php artisan test (targeted)              -> 25 passed, 121 assertions
php artisan test                         -> 59 passed, 246 assertions
vendor/bin/pint --dirty --format agent   -> passed
composer types:check (PHPStan)           -> 0 errors
npm run check                            -> 65 files formatted, 0 lint issues
npm run types:check                      -> passed
npm run build                            -> success (3747 modules)
```

Assumptions recorded instead of guessing:

- All known roles use `/dashboard` because no role-specific start page exists yet. When the patient
  home (Phase 2) and staff/admin pages are built, only `RoleNavigationService` needs updating.
- The patient menu label "Beranda" points at `/dashboard` temporarily; "Akun" reuses the existing
  `/settings/profile`. Items from `DESIGN.md` §6.3 (Daftar Berobat, Riwayat, Pasien, Pendaftaran,
  Antrean Hari Ini, Poli, Dokter, Jadwal & Kuota, Pengguna, Laporan) are omitted until their routes exist.
- Self-registration still creates an account without a role. Assigning the `patient` role belongs to the
  F-01/Phase 2 work, and staff roles to F-18 user management.
- `auth.permissions` is shared for the next phases but is not used for menu visibility yet, because no
  menu-level permission exists in the current two-permission set.

### 2.8 Forbidden (403) page — Indonesian microcopy and Carely layout

The role middleware already returned HTTP 403 for accounts without a recognized role, but the body was
Laravel's default English error page, and Inertia requests showed it in the error modal. Authorization
itself was not changed; this task only replaced how a 403 is rendered.

Implementation:

- `app/Providers/AppServiceProvider.php` registers `Inertia::handleExceptionsUsing()`. Only status `403`
  is handled, and only for non-JSON requests (JSON/API requests, including `X-Inertia` requests, keep
  their normal protocol response). The handler renders `errors/Forbidden` with shared Inertia data and
  the original status code, so `/dashboard` still returns 403 to no-role and unknown-role users.
- `resources/js/pages/errors/Forbidden.vue` is a standalone, mobile-first page using existing Carely
  tokens (`bg-background`, `bg-card`, `text-muted-foreground`, `bg-primary`, `bg-accent`), the Carely
  logo mark, one `h1`, and a `min-h-11` primary button. It uses the `DESIGN.md` §10 wording:
  "Anda tidak punya akses ke halaman ini." with a short explanation and a "Kembali ke beranda" action
  pointing to the existing `home` route. No role names, patient data, or authorization details are
  rendered.
- `resources/js/app.ts` returns no layout for `errors/*` pages, so the page does not depend on the
  authenticated sidebar/header.
- `tests/Feature/ForbiddenPageTest.php` covers a no-role account and an account with an unrecognized
  role: both receive 403, the `errors/Forbidden` component, the Indonesian title/description, and the
  `home` route as the safe next action.

Verified on 6 December 2026:

```
php artisan test --compact tests/Feature/ForbiddenPageTest.php \
  tests/Feature/DashboardTest.php tests/Feature/RoleNavigationTest.php
                                          -> 19 passed, 134 assertions
php artisan test --compact                -> 61 passed, 277 assertions
vendor/bin/pint --dirty --format agent    -> passed
composer types:check (PHPStan)            -> 0 errors
npm run check                             -> 66 files formatted, 0 lint issues
npm run types:check                       -> passed
npm run build                             -> success (3749 modules, Forbidden chunk emitted)
```

### 2.9 Not Found (404) page — Indonesian microcopy and Carely layout

Laravel already returned HTTP 404 for unknown URLs and missing resources, but the body was the default
English error screen. This task only replaced how a 404 is rendered; routing, authorization, and the 403
page were left untouched.

Implementation:

- `app/Providers/AppServiceProvider.php` extends the existing `Inertia::handleExceptionsUsing()` callback.
  JSON/API requests (JSON `Accept` without the `X-Inertia` header) are still returned untouched. The
  callback now uses a `match` on the original status code: `403` keeps rendering `errors/Forbidden` exactly
  as before, and `404` renders `errors/NotFound`. Any other status still returns `null`, so Laravel's
  default handling stays in place.
- The 404 exception response keeps the original status code (`ExceptionResponse` sets it from the
  underlying Symfony response), so the browser and tests still receive 404, not a 200 page.
- Both pages receive only the status, app name, Indonesian microcopy, and the existing `home` route. No
  exception message, stack trace, path, model, or database detail is rendered, so a private resource is
  never disclosed by the page.
- `resources/js/pages/errors/NotFound.vue` is a standalone, mobile-first page that mirrors the 403 layout:
  Carely logo mark, existing tokens (`bg-background`, `bg-card`, `bg-accent`, `text-primary`,
  `text-muted-foreground`), one `h1`, the visible code `404`, and a `min-h-11` primary button. It shows
  "Halaman Tidak Ditemukan", "Halaman yang Anda cari tidak tersedia atau mungkin telah dipindahkan.", and
  "Kembali ke Beranda" linking to the `home` route. Light/dark mode and responsive sizing come from the
  shared tokens, with no hard-coded colours and no authenticated layout.
- `resources/js/app.ts` already returns no layout for `errors/*`, so the new page needs no change there.
- `tests/Feature/NotFoundPageTest.php` covers: an unknown URL returns 404 with the `errors/NotFound`
  component and the Indonesian title/description/button, Inertia requests receive the same component as an
  Inertia JSON response with status 404, the page never leaks exception or vendor details, JSON clients keep
  a JSON error body, and the forbidden page still renders for a no-role account.

Verified on 7 December 2026:

```
php artisan test --compact tests/Feature/NotFoundPageTest.php \
  tests/Feature/ForbiddenPageTest.php    -> 7 passed, 77 assertions
php artisan test --compact               -> 66 passed, 323 assertions
vendor/bin/pint --dirty --format agent   -> passed
composer types:check (PHPStan)           -> 0 errors
npm run check                            -> 67 files formatted, 0 lint issues
npm run types:check                      -> passed
npm run build                            -> success (3751 modules, NotFound chunk emitted)
```

### 2.10 Phase 1 — Sample master data seeders (F-17, seeder part only)

Added fictional sample data for clinics, doctors, and weekly schedules/quotas. No HTTP layer, route,
controller, FormRequest, Policy, migration, navigation, or frontend change was made; CRUD remains the
next task.

Seeders (`database/seeders/`, called from `DatabaseSeeder` after the existing three):

- `ClinicSeeder` — 7 clinics (`CLN-001` … `CLN-007`), 6 active and 1 inactive.
- `DoctorSeeder` — 8 doctors (`DR-001` … `DR-008`), 7 active and 1 inactive, each resolved to a clinic
  through a stable clinic code.
- `DoctorScheduleSeeder` — 14 weekly schedules for the 7 active doctors, covering Monday to Saturday
  (`day_of_week` 1–6), varied start/end times, quotas 12–24, and slots of 10 or 15 minutes.

Idempotency and data safety:

- Clinics and doctors are matched on their stable `code` with `firstOrCreate` (and `withTrashed()` so a
  previously soft-deleted sample row cannot cause a unique-key collision).
- Schedules are matched on the existing unique key `(doctor_id, day_of_week, start_time)`.
- Existing rows are never updated, restored, deleted, truncated, or force-deleted. Manually edited sample
  rows keep their changes, and master data created outside the seeders stays untouched.
- No patient, registration, role, permission, or user data is created by the new seeders.
- `PermissionSeeder`, `RoleSeeder`, and `UserSeeder` calls are unchanged and still run first.

Tests (`tests/Feature/MasterDataSeederTest.php`, 9 tests / 164 assertions): clinics and doctors are
created with active/inactive variants, every doctor has a valid clinic, every schedule has a valid doctor,
weekdays/times/quotas/slot durations are valid, a second run creates no duplicates, unrelated master data
survives and edited seeded rows are not overwritten, and `DatabaseSeeder` still creates the 5 roles and
5 development accounts.

Idempotency was also checked on the local development MySQL database (never production or staging):
`php artisan db:seed` was run twice and counts stayed at 7 clinics, 8 doctors, and 14 schedules.

Verified on 7 December 2026:

```
php artisan test --compact tests/Feature/MasterDataSeederTest.php -> 9 passed, 164 assertions
php artisan test --compact                -> 75 passed, 487 assertions
vendor/bin/pint --dirty --format agent    -> passed
composer types:check (PHPStan)            -> 0 errors
npm run check                             -> 67 files formatted, 0 lint issues
npm run types:check                       -> passed
npm run build                             -> success (3751 modules)
php artisan db:seed (2x, local MySQL)     -> 7 clinics, 8 doctors, 14 schedules (no duplicates)
```

### 2.11 Phase 1 — Master data CRUD for admin (F-17, HTTP and UI part)

The admin area can now manage the master data seeded in section 2.10. No schema change was needed; the
existing `clinics`, `doctors`, and `doctor_schedules` tables and models were reused.

Access control:

- New permission `master-data.manage` in `PermissionName`, granted to `admin` only in `RoleName`. The
  `admin` route group requires `auth`, `verified`, `role:admin`, and `permission:master-data.manage`;
  `bootstrap/app.php` now also registers the `permission` middleware alias.
- `Controller` uses `AuthorizesRequests`; `ClinicPolicy`, `DoctorPolicy`, and
  `DoctorSchedulePolicy` check the same permission on every action. Hiding a Vue button is never the
  only guard.
- `RoleNavigationService` and `useRoleNavigation` add **Poli**, **Dokter**, and **Jadwal & Kuota** to the
  admin menu with icons. Other roles keep their previous menus.

Backend (thin controllers + services + FormRequests, Indonesian messages):

- `Admin\ClinicController`, `Admin\DoctorController`, `Admin\DoctorScheduleController` with `index`,
  `create`, `store`, `edit`, `update`, `destroy`; no `show` page.
- `ClinicService`, `DoctorService`, `DoctorScheduleService` hold the business logic.
- `ClinicRequest`, `ClinicIndexRequest`, `DoctorRequest`, `DoctorIndexRequest`,
  `DoctorScheduleRequest`, `DoctorScheduleIndexRequest` validate on the server. Inputs and codes are
  trimmed and upper-cased; times accept `HH:MM` and are stored as SQL `TIME`.
- Lists use server-side pagination (10/25/50), server search, and validated filters/sort columns.
- Deletion rules: clinic soft delete is blocked while any doctor (including a soft-deleted one) still
  references it → `ClinicInUseException` returns an Indonesian error toast telling the admin to
  deactivate it instead. Doctor deletion is a soft delete and leaves schedules intact. Schedule deletion
  is a hard delete.
- A unique-schedule race is converted to a field error by `DoctorScheduleService`; the FormRequest also
  checks the `(doctor_id, day_of_week, start_time)` slot beforehand.
- TODO(open-question): schedule deletion/editing has no registration guard yet because the
  `registrations` table/module does not exist. Revisit when F-06/F-07 registration is built.

Frontend (Inertia + Vue, Indonesian copy, Carely theme):

- Pages under `resources/js/pages/admin/{clinics,doctors,schedules}/` (`Index`, `Create`, `Edit`) with
  desktop tables, mobile cards, loading/empty states, sorting, debounced search (~300 ms), filters, and
  pagination.
- New reusable components `DataPagination.vue`, `ConfirmDeleteDialog.vue`, `StatusBadge.vue`, and
  `EmptyState.vue` under `resources/js/components/admin/`, built on existing shadcn-vue pieces. No new
  dependency was added.
- `useListFilters` keeps filters in the URL and triggers server requests; `lib/masterData.ts` formats
  days (`Senin`), times (`08.00`), and time inputs.
- Types live in `resources/js/types/masterData.ts` and are re-exported from `types/index.ts`.
- Success/error feedback uses the existing flash toast pipeline; delete confirmation dialogs include the
  record details.

Tests (`tests/Feature/Admin/`, 46 tests): clinic CRUD, code uniqueness including soft-deleted rows, the
"clinic still used by doctor" rule for active and soft-deleted doctors, doctor CRUD, inactive/soft-deleted
clinic rejection on create while keeping the current clinic on edit, doctor soft delete preserving
schedules, schedule CRUD/validation (end after start, positive quota and slot, duplicate slot), schedule
hard delete, inactive/soft-deleted doctor rejection, server filters, pagination, form pages, and guest /
non-admin rejection on read and write endpoints. `RolePermissionTest` and `RoleNavigationTest` were
updated for the third permission and the admin menu.

Verified on 7 December 2026:

```
php artisan test --compact tests/Feature/Admin \
  tests/Feature/RolePermissionTest.php tests/Feature/RoleNavigationTest.php
                                           -> 67 passed, 334 assertions
php artisan test --compact                 -> 121 passed, 702 assertions
vendor/bin/pint --dirty --format agent     -> passed
composer types:check (PHPStan level 7)     -> 0 errors
npm run check                              -> 83 files formatted, 76 linted, 0 issues
npm run types:check                        -> passed
npm run build                              -> success (3808 modules)
```

### 2.12 Phase 1 — Patients module (F-02, F-03, F-04, F-11)

Counter staff can now register and maintain patient records. No permission mapping was changed and no
new dependency was added; `patients.view-full` and `patients.edit-identity` keep their existing grants.

Schema:

- `database/migrations/2026_12_07_000001_create_patients_table.php` — `medical_record_no` (unique),
  `nik` (nullable, unique), `full_name`, `birth_place` (nullable), `birth_date` (nullable), `estimated_age`
  (nullable tinyint), `gender`, `address` / `phone` (nullable), optional `email`, `blood_type`, `religion`,
  `marital_status`, `occupation`, emergency contact columns, `insurance_type`, `insurance_no`,
  `is_incomplete`, timestamps, `deleted_at`.
- `database/migrations/2026_12_07_000002_create_sequences_table.php` — `sequences` with a `medical_record_no`
  row inserted via `insertOrIgnore`, so the generator never depends on a seeder.
- `app/Enums/Gender.php` (`male`, `female`) and `app/Enums/InsuranceType.php` (`none`, `bpjs`, `insurance`).
- `app/Models/Patient.php` (soft deletes, enum/date/boolean casts) and `app/Models/Sequence.php`.
- `database/factories/PatientFactory.php` with an `incomplete()` state. No patient seeder was added;
  development data stays in tests and factories only.

Numbering and duplicate protection:

- `app/Services/MedicalRecordNumberService.php` runs inside the caller's transaction, takes
  `lockForUpdate()` on the sequence row, increments it, and zero-pads to six digits (`000001`). Values
  beyond `999999` raise `MedicalRecordNumberExhaustedException` instead of wrapping.
- `app/Services/PatientService.php` checks NIK with `withTrashed()`, allocates the number, inserts the
  patient, and converts a `UniqueConstraintViolationException` into `DuplicateNikException` so a race
  still produces a field error. A rejected NIK does not consume a number.
- Updates lock the patient row, reject a NIK that belongs to another (including soft-deleted) patient,
  and let an incomplete IGD record be completed; a completed record cannot be set back to incomplete.

HTTP layer:

- `routes/web.php` adds a `staff` group with `auth`, `verified`, `role:admin|registrar`:
  `staff.patients.index` (`throttle:120,1`), `create`, `store`, `edit`, `update`. There is no `show` or
  `destroy` endpoint.
- `app/Http/Controllers/Staff/PatientController.php` plus `PatientIndexRequest` and `PatientRequest`
  under `app/Http/Requests/Staff/`. Validation messages, attributes, and domain errors are Indonesian.
- `app/Policies/PatientPolicy.php` allows admin/registrar to view and edit, and requires
  `patients.edit-identity` for identity changes. The controller aborts 403 when a registrar changes NIK,
  full name, or birth date, using normalized values from `PatientService::identityIsChanged()`.
- Complete records require `nik` (16 digits, unique), name, gender, birth place, birth date (not in the
  future, after 1900), address, and phone. IGD records require only name and gender, plus `estimated_age`
  when the birth date is unknown. BPJS/insurance require a numeric card number; `none` clears it.
- Search uses one box (name prefix, NIK prefix, medical record number contains) with `%`/`_` escaped, plus
  an exact `birth_date` filter, server-side sorting, and 10/25/50 pagination.
- NIK and phone are masked server-side when the user lacks `patients.view-full`; the payloads only carry
  the columns each page needs.
- `RoleNavigationService` gains a **Pasien** menu item for registrars (admins reach the same URL but get no
  sidebar entry), with a `Users` icon in `useRoleNavigation.ts`.

Frontend:

- `resources/js/types/patient.ts` (+ re-export), `resources/js/lib/patient.ts` (Indonesian date format,
  gender/insurance/blood type options), `resources/js/components/staff/PatientForm.vue`, and pages
  `resources/js/pages/staff/patients/{Index,Create,Edit}.vue`.
- The list has a debounced search box, birth-date filter, sortable columns, desktop table, mobile cards,
  empty/loading states, and the shared `DataPagination`; the form uses `useForm`, disables identity fields
  for registrars with an explanation, and shows `form.errors` under each field.
- The IGD checkbox switches to minimal mode, and BPJS/insurance reveal the card number field.

Tests (`tests/Feature/PatientModelTest.php`, `MedicalRecordNumberTest.php`, `Staff/`): sequential and
rollback-safe numbering, exhaustion at 999999, soft deletes, unique indexes, complete/IGD validation,
16-digit NIK, duplicate and soft-deleted NIK rejection, identity-change authorization for registrar vs
admin, keeping one's own NIK, completing an IGD record, the no-downgrade rule, insurance card rules,
search/filter/sort/pagination, payload minimality, masking by permission, and guest/non-staff rejection.

Verified on 7 December 2026:

```
php artisan test --compact tests/Feature/PatientModelTest.php \
  tests/Feature/MedicalRecordNumberTest.php tests/Feature/Staff \
  tests/Feature/RoleNavigationTest.php   -> 62 passed, 378 assertions
php artisan test --compact                -> 169 passed, 981 assertions
vendor/bin/pint --dirty --format agent    -> passed
composer types:check (PHPStan)            -> 0 errors
npm run check                             -> 89 files formatted, 0 issues
npm run types:check                       -> passed
npm run build                             -> success
Browser (carely.test, registrar)          -> created a complete patient (000001) from the form,
                                             saw the success toast, edited it with identity fields
                                             disabled, and saw the duplicate NIK error in Indonesian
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
- **Factories came first; the sample seeder was added in the F-17 master data step (section 2.10).**
  Factories are used by tests, while the seeders provide idempotent development data.
- **The schema step was kept to migrations + models.** No controller, route, FormRequest, policy, or Vue
  page was created for master data; the F-17 seeder step added only the three seeders and their test.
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
- **Authorization is introduced only where a page exists.** Phase 0.4 registers the `role` alias and
  guards the single existing authenticated page (`/dashboard`). The `permission` alias and Policies are
  still deferred to the modules they will protect, instead of being written against no routes.
- **The palette lives in theme variables, not in components.** Every colour is an OKLCH token in
  `resources/css/app.css`; layouts and pages only use `bg-primary`, `text-muted-foreground`, `text-success`,
  and similar theme classes. This keeps light/dark switching and future rebrands in one file.
- **shadcn `--secondary` stays a neutral surface; the DESIGN "Secondary blue" becomes `--info`.** Buttons
  marked "Secondary" in `DESIGN.md` are white with a border, so mapping the blue to shadcn's secondary
  background would have produced blue buttons. Blue `#2563EB` is exposed as `--info` for info states and
  secondary links instead.
- **Dark-mode status colours are lightened.** `DESIGN.md` fixes only the light success/warning values, so
  dark mode uses the 400-level variants (green, amber, blue) with dark foregrounds to keep text readable
  on `#0B1220`. `--destructive` becomes red-400 with a dark foreground in dark mode, and the destructive
  button reads `text-destructive-foreground` instead of hard-coded white.
- **The Laravel Welcome page was replaced, not hidden.** It was the last user-facing Laravel marketing
  surface, so Phase 0.3 replaced it with a small Carely landing page. It still links to the existing
  login/register/dashboard routes and adds no new feature.
- **Base radius stays `0.625rem`.** This gives 8 px inputs/buttons (`--radius-md`) and keeps cards on the
  starter kit's 12 px `rounded-xl`, matching `DESIGN.md` section 5.
- **Role navigation is server-authoritative.** `RoleNavigationService` builds the menu and start page,
  and Inertia shares the result. The Vue layer only attaches icons, so hiding a link cannot diverge from
  the server mapping.
- **Start pages stay conservative until pages exist.** Every known role maps to `/dashboard` for now,
  because inventing `/patient/home`, `/staff/...`, or report routes before their features would create
  dead links. The mapping is explicit per role so later phases change one class, not every layout.
- **No-role and unknown-role accounts fail safe and visibly.** Login sends them to the public page with
  a warning toast; registration sends them to the public page with an info toast; `/dashboard` returns
  403 through the Spatie role middleware. This keeps the fallback clear without granting unverified
  roles access to the app shell.
- **403 and 404 pages are rendered through Inertia; other errors are not.** The exception handler checks the
  status code and leaves JSON/API responses untouched; `500`, `503`, and other statuses keep Laravel's
  default handling until their own screens are specified. Both pages receive only the microcopy and a safe
  `home` route, never role names, authorization details, exception messages, or resource identifiers, so a
  404 cannot be used to confirm that a private resource exists.
- **Only existing destinations appear in the menu.** `DESIGN.md` §6.3 lists future pages; adding links
  to routes that do not exist would cause 404/500 errors. The missing entries are documented as pending
  instead of being faked.
- **Registration remains unchanged in behavior except its redirect.** Self-registered users still have
  no role, because assigning `patient` belongs to F-01/Phase 2. The custom register response only stops
  them from being sent to a dashboard they cannot open.
- **Sample master data is idempotent through stable business codes.** Clinics and doctors use `CLN-###`
  and `DR-###` codes, schedules use their existing unique key, and every seeder uses `firstOrCreate`.
  `updateOrCreate` was deliberately not used so re-seeding cannot overwrite quotas or names that staff
  have edited during development.
- **Sample master data is fictional and development-only.** Doctor names, clinic names, quotas, and
  practice hours are examples for testing F-17; they are not hospital policy and contain no real patient
  or practitioner data.
- **Only active doctors receive sample schedules.** The inactive doctor demonstrates the `is_active`
  flag without implying that a non-practising doctor has bookable quotas.
- **Master data access is a dedicated permission, not the admin role name.** `master-data.manage` is
  granted to `admin` and checked by both the route middleware and each Policy, so a future role can be
  given the same pages without editing controllers.
- **Master data changes need no audit-log entry yet.** F-22 (activity log) is a later phase and has no
  model or table; adding a partial logger now would create a second audit mechanism. This is recorded as
  an open item rather than invented.
- **Clinics are soft deleted only when unused, including by soft-deleted doctors.** A hidden clinic that
  still owns a doctor would leave inconsistent reference data, so the service refuses and asks the admin
  to deactivate it instead. `Architecture.md` and `AGENTS.md` only say "use soft delete"; this rule
  follows the approved F-17 plan.
- **Doctor soft delete keeps schedules.** The FK-level cascade only applies to a force delete, which the
  app does not perform; keeping the schedules preserves practice history and existing quotas.
- **Schedules are hard deleted for now.** They have no soft-delete column and no registrations module
  exists yet. A `TODO(open-question)` marks the future guard against deleting a slot that already has
  registrations.
- **Quotas are editable while no registration module exists.** There is no data to reconcile, so the UI
  states that quota changes must be reviewed again once registration is built rather than inventing a
  new quota-reduction rule.
- **Master data lists own their query validation.** Dedicated `*IndexRequest` classes validate search,
  status/clinic/doctor/day filters, page size, sort column, and direction, so an invalid query string is
  rejected instead of silently ignored.
- **Master data UI is built from existing shadcn-vue primitives.** `DataPagination`, `ConfirmDeleteDialog`,
  `StatusBadge`, and `EmptyState` are thin compositions inside `components/admin/`; no table or dialog
  library was added.
- **The medical record number comes from a locked `sequences` row, not `max() + 1`.** The counter row is
  read with `lockForUpdate()` inside the same transaction as the patient insert, so simultaneous
  registrations cannot allocate the same number. The unique index stays as a last-resort guard, and
  exhaustion past `999999` fails loudly instead of reusing numbers.
- **The sequence table is created empty-but-initialized by the migration.** `insertOrIgnore` seeds the
  `medical_record_no` row, so generating a number works on a fresh database without running seeders.
- **NIK duplication includes soft-deleted patients.** A patient keeps one NIK for life, so the check uses
  `withTrashed()` on both create and update; deleting a record must not free the identity.
- **Identity edits need `patients.edit-identity`; other edits do not.** The policy and a 403 on the update
  route protect NIK, full name, and birth date, while registrars keep editing contact, insurance, and
  demographics. Vue disabling those inputs is only a convenience, not the guard.
- **IGD records are the only nullable path.** Identity and contact columns are nullable so an emergency
  patient can be registered with name and gender, but validation requires them for complete records.
  `estimated_age` is only meaningful for incomplete records, and a completed record cannot be marked
  incomplete again.
- **Patient search is a single box plus an exact birth-date filter.** Name/NIK use prefix matching and the
  medical record number uses contains; `%` and `_` are escaped so a search term cannot become a wildcard.
  All filtering, sorting, and pagination stay on the server.
- **Patients are soft deleted and have no delete endpoint yet.** The PRD/AGENTS forbid permanent deletion,
  and no deletion rule is defined for this phase, so the module exposes create/read/update only.
- **NIK and phone masking is permission-driven, not role-driven.** `PatientService` uses `Str::mask()`
  when `patients.view-full` is absent. Admin and registrar both hold it today, so they see full values;
  revoking it immediately masks the list.
- **No `users.patient_id` link and no audit entries yet.** Linking an account to a patient belongs to F-01
  and the `activity_logs` model to F-22, so `PatientService::create()` and `update()` carry
  `TODO(F-22)` call points instead of a second ad-hoc logger.
- **`PatientRequest` handles both create and update.** It normalizes strings, collapses whitespace in the
  name, forces `is_incomplete` to false once a record is complete, and clears `insurance_no` when the
  payment type is `none`, so the controller and service stay thin.

---

## 4. Next Tasks (in order)

1. **Registration module (F-06, F-07, F-08, F-09, F-10)** — counter registration with quota, queue number,
   and booking code.
2. **Role-specific start pages** — as each area is built, extend `RoleNavigationService` to send patient,
   counter, clinic, admin, and management users to their real home and menu entries.
3. **Remaining authorization** — patient self-access policies for F-01/F-13 (a patient may only see their
   own data). Staff-side patient access is already policy-guarded.
4. **Activity log (F-22)** — start writing who changed patient, registration, and master data records once
   the log model/table is designed; `PatientService` already marks the call points.

---

## 5. Known Issues and Open Items

- The `Welcome` page is now a Carely landing page, but it is a placeholder brand page, not the final
  patient home. The patient home, bottom navigation, and registration wizard remain Phase 2 work.
- The Carely logo mark and teal theme are applied, but the starter-kit copy on auth and settings pages is
  still English (`Log in`, `Settings`, `Delete account`, ...). Translating that copy needs a `lang/id` set
  and belongs to a separate task; `APP_LOCALE` is still `en`.
- Sidebar pages log pre-existing Vue SSR hydration warnings (`Sidebar` renders a desktop `<div>` on the
  server but a mobile `Sheet` on the client, and the `lucide` sidebar-trigger icon differs by state).
  This is not caused by the theme work; fixing it needs an SSR/client viewport decision when SSR is
  reviewed.
- Role-specific start pages do not exist yet, so all five known roles land on `/dashboard`. The patient
  "Beranda" item points there temporarily until the Phase 2 patient home is built.
- Menu entries listed in `DESIGN.md` §6.3 but not built yet are intentionally absent (Daftar Berobat,
  Riwayat, Pendaftaran, Check-in, Cetak, Antrean Hari Ini, Pengguna, Laporan). Poli, Dokter, and
  Jadwal & Kuota exist for admins, and Pasien exists for registrars. The remaining entries should be added
  together with their routes and server-side authorization.
- Local MySQL was started manually for verification because the Laragon MySQL service was not running;
  it should normally be started from Laragon before `composer run dev`.
- `composer update --lock` runs Boost's `boost:update` script, which rewrote `AGENTS.md` during this task.
  The file was restored from git; future runs should check `AGENTS.md` afterwards.
- Master data is manageable from the browser for admins only (`/admin/clinics`, `/admin/doctors`,
  `/admin/schedules`). The admin dashboard itself is still the shared placeholder, and no other role gets
  these menu entries.
- Master data changes are not written to `activity_logs` yet because F-22 (activity log) is a later phase
  with no model or table. This must be added with the audit-log feature, not with a second ad-hoc logger.
- Schedule deletion is currently a hard delete with no guard for existing registrations, because the
  `registrations` table/module does not exist. The service carries a `TODO(open-question)` to add the
  guard when registration is built.
- Quotas can be edited freely while no registration module exists. Once F-06/F-07 is built, reducing a
  quota below the number of existing bookings needs a defined rule; none is invented now.
- Sample clinics, doctors, and schedules are now created by `ClinicSeeder`, `DoctorSeeder`, and
  `DoctorScheduleSeeder`. They are fictional development data only and must not be treated as real
  hospital master data or operational policy.
- The GitHub Actions `tests` workflow is confirmed green after the MySQL service change (commit
  `e26d260463cb681f662e31c1cd76b6229a50c1de`, run #16). No further CI change was made for F-17.
- The `npm run lint` mismatch is resolved: `AGENTS.md` and `README.md` now reference `npm run check`.
- PHPUnit still uses the isolated in-memory SQLite database defined in `phpunit.xml`; only the
  application migration step in CI runs on MySQL. Switching the test suite to MySQL would be a separate,
  deliberate change.
- The five development accounts share the password `password`. They exist only for local testing and must
  not be created in production; there is no admin screen to manage them yet.
- Patients are manageable from the browser by admins and registrars at `/staff/patients`. Admins have no
  sidebar entry for it yet; the menu item is registrar-only until an admin dashboard defines one.
- Patient creates/updates are not written to `activity_logs` yet because F-22 has no model or table. The
  service carries `TODO(F-22)` call points; no second logger was invented.
- There is no `users.patient_id` link yet, so a patient portal account cannot be tied to a patient record.
  This belongs to F-01 (patient account) and was deliberately deferred.
- No patient seeder exists. Development and test patients come from `PatientFactory`; a UI-created sample
  patient (`000001 Siti Aminah`) exists only in the local development database.
- The medical record number generator is locked and transactional, but the automated tests run on
  in-memory SQLite, which does not exercise true row-level concurrency. The MySQL lock is verified by
  design/review, not by a parallel test; a concurrent MySQL test would need a separate harness.
- The patient module has no delete endpoint and no merge/duplicate-record workflow; duplicate NIK handling
  simply shows the existing record's error and directs staff to search for it.
- `^` `%` `_` escaping keeps patient search terms literal, but there is no full-text index. For very large
  patient volumes a dedicated search index may be needed later; no rule is invented now.
- The `role` and `permission` middleware aliases now exist. The dashboard is guarded by `role`, and master
  data routes are guarded by `role:admin` plus `permission:master-data.manage`. Settings routes remain
  `auth`-only by design.
- Accounts without a role, or with a Spatie role outside `RoleName`, get HTTP 403 on `/dashboard`; the
  response now renders the Indonesian Carely 403 page from `DESIGN.md` §10. Unknown URLs and missing
  resources now render the Indonesian Carely 404 page. Other error statuses (500, 503, ...) still use
  Laravel's default pages and are outside this task's scope.
- Self-registered accounts are still role-less until F-01/Phase 2 (patient role) or F-18 (staff role
  assignment), so they are routed to the public page with an info toast rather than the dashboard.
- `patient`, `nurse`, and `management` currently have no permissions at all. That is intentional until the
  related PRD features (own-data access, queue handling, reports) are built.
- `composer require spatie/laravel-permission` also ran Boost's `boost:update` script, which rewrote
  `AGENTS.md`; the file was restored from git afterwards. Any future `composer` command that runs
  `post-autoload-dump` scripts should be followed by a `git status` check on `AGENTS.md`.
