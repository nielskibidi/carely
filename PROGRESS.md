# PROGRESS — Carely

Last updated: 6 December 2026

This file tracks what is actually implemented and verified. Requirements live in `PRD.md`,
technical rules in `ARCHITECTURE.md`, UI rules in `DESIGN.md`, working rules in `AGENTS.md`.
A task is only listed as done after it was implemented and its checks passed.

---

## 1. Current State

Foundation is in place (Laravel 13 + Inertia v3 + Vue 3 starter kit, Fortify auth), and the
first database layer exists: **master data tables and models for clinics, doctors, and doctor
schedules**. There are still **no controllers, routes, policies, or Vue pages** for master data,
and Phase 0 setup (app name, timezone, roles, teal theme, role navigation) is not finished.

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

Verified on 6 December 2026:

```
php artisan migrate  -> 3 migrations DONE
php artisan test     -> 37 passed, 125 assertions
vendor/bin/pint --dirty --format agent -> passed
npm run check        -> 0 formatting/lint issues
npm run build        -> success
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

---

## 4. Next Tasks (in order)

1. **Finish Phase 0 setup**
    - `.env`: `APP_NAME=Carely`; set app timezone to `Asia/Pontianak` (`config/app.php` currently `UTC`).
    - Install Spatie Laravel Permission, create roles (`patient`, `registrar`, `nurse`, `admin`,
      `management`) and one sample account per role.
    - Apply the teal theme in `resources/css/app.css` (still the default grayscale tokens).
    - Replace starter kit branding with Carely; build role-based navigation.
2. **Seed sample master data (F-17)** — clinics, doctors, and weekly schedules with quotas, fake data only.
3. **Master data CRUD for admin (F-17)** — thin controllers + FormRequests + Policies + Vue pages for
   clinics, doctors, schedules, and quotas; server-side pagination; Indonesian validation messages.
4. **Patients module (F-02, F-03, F-04, F-11)** — patients migration/model/factory, medical record number
   service, NIK duplicate check, patient search.
5. Continue per `AGENTS.md` section 12 phase order.

---

## 5. Known Issues and Open Items

- `npm run lint` (referenced in `AGENTS.md` section 4) does not exist; the project uses `npm run check`
  (`vp check`) for ESLint/Prettier-equivalent checks. Documentation or an npm alias still needs a decision.
- Local database is SQLite (`DB_CONNECTION=sqlite`); the target database is MySQL 8/MariaDB and has not
  been switched yet.
- `APP_NAME` is still `Laravel` and the theme is still the starter kit default.
- Master data has no HTTP layer yet: no admin routes, policies, or pages, so it cannot be exercised from
  the browser — only through the database, models, and tests.
- No seeder exists for clinics, doctors, or schedules, so a fresh database has empty master data.
