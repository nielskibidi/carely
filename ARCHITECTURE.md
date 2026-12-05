# ARCHITECTURE - Carely: Hospital Patient Registration System

Version 1.0 | December 5, 2026 | Status: Draft

This document explains **how Carely is built**. It follows `PRD.md` (what to build) and works with `AGENTS.md` (how to work) and `DESIGN.md` (how it looks).

---

## 1. Goals of the Architecture

| Goal                        | What it means in practice                                                                          |
| --------------------------- | -------------------------------------------------------------------------------------------------- |
| Simple                      | One Laravel app (a "modular monolith"). No microservices.                                          |
| Safe with patient data      | Role-based access, audit log, masked data, HTTPS.                                                  |
| Correct under load          | No duplicate queue numbers or medical record numbers. Quota is never exceeded.                     |
| Easy to change              | Business logic lives in services. Outside providers (WhatsApp, BPJS, SIMRS) sit behind interfaces. |
| Easy to learn and vibe code | Standard Laravel structure. One feature per module. Small files.                                   |

Non-goals for now: microservices, mobile native apps, real-time websockets, electronic medical records.

---

## 2. System Overview

```mermaid
flowchart LR
    P[Patient browser] -->|HTTPS| W
    S[Staff browser] -->|HTTPS| W
    K[Queue display screen] -->|HTTPS| W
    subgraph App[Carely - Laravel app]
      W[Web layer: routes, middleware, controllers] --> SV[Service layer: business rules]
      SV --> M[Models / Eloquent]
      SV --> N[Notification interface]
      SV --> B[BPJS interface]
      SV --> R[SIMRS interface]
    end
    M --> DB[(MySQL)]
    N -.-> MSG[WhatsApp / SMS / Email provider]
    B -.-> BPJS[BPJS service]
    R -.-> SIMRS[Hospital SIMRS]
    SV --> Q[Queue worker: jobs]
    SC[Scheduler: cron] --> SV
```

Solid lines are in the first release. Dotted lines are outside systems that are connected later (Phase 2 and 3) or replaced with a fake driver during development.

---

## 3. Tech Stack

| Layer              | Technology                                                         |
| ------------------ | ------------------------------------------------------------------ |
| Language/Framework | PHP 8.2+, Laravel 13                                               |
| Frontend           | Vue 3 + TypeScript + Inertia.js (from the Laravel Vue starter kit) |
| UI                 | Tailwind CSS + shadcn-vue + lucide icons                           |
| Database           | MySQL 8 / MariaDB                                                  |
| Auth               | Starter kit authentication + OTP for patients                      |
| Permissions        | Spatie Laravel Permission                                          |
| Jobs / Scheduler   | Laravel queue (`database` driver at first) + Laravel scheduler     |
| Cache / Session    | `database` or `file` at first. Redis is optional later.            |
| Tests              | Pest                                                               |
| Export             | maatwebsite/excel, barryvdh/laravel-dompdf                         |
| Local              | Laragon, VS Code, HeidiSQL                                         |

---

## 4. Layers and Responsibilities

```
Browser (Vue page)
   |  Inertia visit / form post
   v
Route  ->  Middleware (auth, role, throttle)
   v
Controller            thin: validate (FormRequest), call a service, return Inertia::render / redirect
   v
Service               business rules, transactions, state changes, audit log
   v
Model (Eloquent)      data access, relations, casts, soft deletes
   v
MySQL
```

| Layer              | Does                                                    | Must NOT do                               |
| ------------------ | ------------------------------------------------------- | ----------------------------------------- |
| Vue page/component | Show data, collect input, call Inertia                  | Decide business rules or permissions      |
| Controller         | Validate, authorize (Policy), call service, respond     | Contain business logic or raw queries     |
| FormRequest        | Validate and clean input                                | Change data                               |
| Service            | Apply business rules, use transactions, write audit log | Know about HTTP or Vue                    |
| Policy             | Decide who can see or change a record                   | Contain business rules about registration |
| Model              | Relations, scopes, casts                                | Contain multi-step workflows              |
| Job                | Run slow or delayed work (notifications, reports)       | Hold state between runs                   |

---

## 5. Modules

Each module is a group of files that belong together. All live in the same app, split by folders and naming.

| Module        | PRD IDs            | Main parts                                                    |
| ------------- | ------------------ | ------------------------------------------------------------- |
| Access        | F-01, F-18         | Users, roles, permissions, OTP, login redirect per role       |
| Master data   | F-17               | Clinics, doctors, doctor schedules, quotas                    |
| Patients      | F-02 to F-05, F-11 | Patient CRUD, NIK check, medical record number, search        |
| Registration  | F-06 to F-10, F-13 | Availability, quota check, booking, cancel, reschedule        |
| Queue         | F-09, F-15, F-16   | Queue number, check-in (QR), calling, queue display           |
| Documents     | F-12               | Registration receipt, patient card, QR code (print templates) |
| Notifications | F-14               | Confirmation and reminders, provider interface                |
| Reports       | F-19               | Visit reports and Excel/PDF export                            |
| Audit         | F-22               | Activity log                                                  |
| Integrations  | F-21               | BPJS and SIMRS interfaces (stubs first)                       |

---

## 6. Data Model

### 6.1 Entity relationship diagram

```mermaid
erDiagram
    users ||--o| patients : "may own (patient role)"
    patients ||--o{ registrations : has
    clinics ||--o{ doctors : has
    doctors ||--o{ doctor_schedules : has
    doctors ||--o{ registrations : serves
    clinics ||--o{ registrations : receives
    users ||--o{ registrations : "created_by"
    users ||--o{ activity_logs : writes
```

### 6.2 Tables

All tables have `id` (bigint, primary key), `created_at`, `updated_at`. Tables marked (SD) use soft delete (`deleted_at`).

**users**

| Column     | Type                          | Notes                                  |
| ---------- | ----------------------------- | -------------------------------------- |
| name       | string                        |                                        |
| email      | string, nullable, unique      | Patient may use phone only             |
| phone      | string, nullable, unique      | Normalized format (example `62812...`) |
| password   | string                        | Hashed                                 |
| patient_id | bigint, nullable, FK patients | Set for the `patient` role             |
| is_active  | boolean                       | Staff accounts can be turned off       |

Roles come from Spatie tables (`roles`, `permissions`, `model_has_roles`, ...).

**patients (SD)**

| Column                  | Type                             | Notes                                       |
| ----------------------- | -------------------------------- | ------------------------------------------- |
| medical_record_no       | string(6), unique                | Example `000123`                            |
| nik                     | string(16), unique               | Must be exactly 16 digits                   |
| full_name               | string                           |                                             |
| birth_place             | string                           |                                             |
| birth_date              | date                             |                                             |
| gender                  | enum(`male`,`female`)            |                                             |
| address                 | text                             |                                             |
| phone                   | string                           |                                             |
| email                   | string, nullable                 |                                             |
| blood_type              | enum(`A`,`B`,`AB`,`O`), nullable |                                             |
| religion                | string, nullable                 |                                             |
| marital_status          | string, nullable                 |                                             |
| occupation              | string, nullable                 |                                             |
| emergency_contact_name  | string, nullable                 |                                             |
| emergency_contact_phone | string, nullable                 |                                             |
| insurance_type          | enum(`none`,`bpjs`,`insurance`)  | Default `none`                              |
| insurance_no            | string, nullable                 |                                             |
| is_incomplete           | boolean                          | True for emergency (IGD) quick registration |

**clinics (SD)**: `code` (unique), `name`, `is_active`.

**doctors (SD)**: `code` (unique), `name`, `specialty`, `clinic_id` (FK), `is_active`.

**doctor_schedules**

| Column       | Type             | Notes                                                           |
| ------------ | ---------------- | --------------------------------------------------------------- |
| doctor_id    | bigint, FK       |                                                                 |
| day_of_week  | tinyint (1 to 7) | 1 = Monday                                                      |
| start_time   | time             |                                                                 |
| end_time     | time             |                                                                 |
| quota        | smallint         | Max registrations per doctor per date                           |
| slot_minutes | smallint         | Average minutes per patient. Used to estimate the service time. |

Unique index: `(doctor_id, day_of_week, start_time)`.

**registrations**

| Column        | Type                                | Notes                                                                     |
| ------------- | ----------------------------------- | ------------------------------------------------------------------------- |
| booking_code  | string(8), unique                   |                                                                           |
| patient_id    | bigint, FK                          |                                                                           |
| clinic_id     | bigint, FK                          |                                                                           |
| doctor_id     | bigint, FK                          |                                                                           |
| visit_date    | date                                |                                                                           |
| visit_time    | time                                | Estimated time = schedule start + (queue_no - 1) x slot_minutes           |
| payment_type  | enum(`self_pay`,`bpjs`,`insurance`) |                                                                           |
| insurance_no  | string, nullable                    | Required for `bpjs`                                                       |
| queue_no      | smallint                            | Per doctor per date                                                       |
| status        | enum                                | `registered`, `checked_in`, `called`, `completed`, `cancelled`, `no_show` |
| source        | enum(`online`,`counter`)            |                                                                           |
| checked_in_at | datetime, nullable                  |                                                                           |
| called_at     | datetime, nullable                  |                                                                           |
| cancelled_at  | datetime, nullable                  |                                                                           |
| created_by    | bigint, FK users                    | Who made the record                                                       |

Indexes:

- `unique (doctor_id, visit_date, queue_no)`: queue numbers never repeat.
- `index (visit_date, doctor_id, status)`: quota count and daily lists.
- `index (patient_id, visit_date)`: duplicate check and history.
- `index (clinic_id, visit_date)`: clinic lists and reports.

Note: "one registration per patient per clinic per day" (business rule 3) ignores cancelled rows. MySQL has no partial unique index, so this rule is enforced **inside the service transaction**, not by a database index.

**activity_logs**

| Column                  | Type                 | Notes                                               |
| ----------------------- | -------------------- | --------------------------------------------------- |
| user_id                 | bigint, nullable, FK | Null for system actions                             |
| action                  | string               | Example `patient.updated`, `registration.cancelled` |
| model_type / model_id   | string / bigint      | Polymorphic target                                  |
| old_values / new_values | json, nullable       | Never store passwords                               |
| ip_address              | string, nullable     |                                                     |
| created_at              | datetime             | Logs are never edited or deleted                    |

**sequences**

| Column | Type           | Notes                       |
| ------ | -------------- | --------------------------- |
| name   | string, unique | Example `medical_record_no` |
| value  | bigint         | Last used number            |

Used to create medical record numbers safely (see section 8).

### 6.3 Enums (PHP)

- `RegistrationStatus`: `Registered`, `CheckedIn`, `Called`, `Completed`, `Cancelled`, `NoShow`
- `PaymentType`: `SelfPay`, `Bpjs`, `Insurance`
- `RegistrationSource`: `Online`, `Counter`
- `Gender`: `Male`, `Female`

Each enum has a `label()` method that returns the Indonesian text shown on screen.

---

## 7. Registration State Machine

```mermaid
stateDiagram-v2
    [*] --> registered
    registered --> checked_in : check-in (QR or staff)
    registered --> cancelled : cancel (up to 2 hours before)
    registered --> no_show : 30 min after appointment, no check-in
    checked_in --> called : nurse calls
    called --> completed : visit finished
    called --> no_show : patient does not respond
    cancelled --> [*]
    no_show --> [*]
    completed --> [*]
```

Rules:

- Only `RegistrationService` changes `status`. Allowed moves are listed in one place (`RegistrationStatus::canMoveTo()`).
- Every move writes to `activity_logs` and sets the matching time field.
- `cancelled` and `no_show` free the quota. The queue number is **not** reused.

---

## 8. Concurrency (No Duplicates, No Overbooking)

Many people may register for the same doctor at the same time. These rules keep data correct.

### 8.1 Create a registration (quota + queue number + booking code)

Everything happens in **one database transaction**:

```
BEGIN
  1. Lock the schedule row for this doctor and weekday:
       DoctorSchedule::where(...)->lockForUpdate()->firstOrFail()
  2. Check the visit date is inside the allowed window (30 days ahead, closes 1 hour before start).
  3. Check the patient has no active registration at this clinic on this date.
  4. Count active registrations (not cancelled/no_show) for doctor + date.
       If count >= quota -> throw QuotaFullException
  5. queue_no = (max queue_no for doctor + date, including cancelled) + 1
  6. Compute visit_time from queue_no and slot_minutes.
  7. Generate a unique booking_code (retry on collision).
  8. Insert the registration, write the audit log.
COMMIT
```

The lock in step 1 makes parallel requests for the same doctor run one after another. The unique index `(doctor_id, visit_date, queue_no)` is a second safety net: if it ever fires, the service retries once.

### 8.2 Create a medical record number

```
BEGIN
  row = Sequence::where('name','medical_record_no')->lockForUpdate()->first()
  row.value += 1
  patient.medical_record_no = str_pad(row.value, 6, '0', STR_PAD_LEFT)
COMMIT
```

### 8.3 Prevent double submit

- The frontend disables the button while `form.processing` is true.
- The backend treats a repeated request safely: the "one registration per clinic per day" check returns the existing registration instead of creating a second one.

---

## 9. Key Flows

### 9.1 Online registration (patient)

```mermaid
sequenceDiagram
    actor P as Patient
    participant V as Vue page (wizard)
    participant C as RegistrationController
    participant S as RegistrationService
    participant D as MySQL
    participant J as Job queue
    P->>V: Choose clinic, doctor, date, payment
    V->>C: POST /patient/registrations
    C->>C: FormRequest validation + Policy
    C->>S: register(patient, doctor, date, payment)
    S->>D: BEGIN, lock schedule, check rules
    S->>D: insert registration + audit log, COMMIT
    S->>J: dispatch SendRegistrationConfirmation
    S-->>C: Registration
    C-->>V: redirect to receipt page (booking code, queue no, QR)
    J->>P: WhatsApp / SMS / email confirmation
```

### 9.2 Counter registration (staff)

Same service method, with `source = counter` and `created_by = staff user`. Staff first search the patient (name, NIK, birth date, medical record number). If not found, staff create the patient (NIK check first), then register the visit. At the end the staff print the receipt (and the patient card for a new patient).

### 9.3 Check-in and calling

1. Patient shows the QR code (or staff search the booking code) -> `QueueService::checkIn()` sets `checked_in`.
2. Nurse opens the clinic list for today, sorted by queue number -> `QueueService::call()` sets `called`.
3. The queue display screen shows the number currently called. It refreshes by **polling every 5 seconds** (simple, no websockets).

### 9.4 Cancel / reschedule

- Allowed only if `now <= visit_date + visit_time - 2 hours` and status is `registered`.
- Reschedule = cancel the old registration + create a new one in **one transaction**, so the patient never loses the slot by mistake.

### 9.5 Emergency (IGD) quick registration

Staff can create a patient with minimal data (name, sex, estimated age if birth date unknown) and `is_incomplete = true`. Completing the record later clears the flag. Duplicate NIK rules apply once a NIK is entered.

---

## 10. Services (Backend Contract)

| Service                      | Methods (main)                                                                                                            |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `PatientService`             | `create(data)`, `update(patient, data)`, `findByNik(nik)`, `search(query)`, `markComplete(patient, data)`                 |
| `MedicalRecordNumberService` | `next(): string`                                                                                                          |
| `ScheduleService`            | `availableDates(doctor)`, `remainingQuota(doctor, date)`, `isOpenForOnline(doctor, date)`                                 |
| `RegistrationService`        | `register(...)`, `cancel(registration, user)`, `reschedule(registration, newDoctor, newDate)`, `markNoShow(registration)` |
| `QueueService`               | `checkIn(registration)`, `call(registration)`, `complete(registration)`, `currentCalled(clinic, date)`                    |
| `ReportService`              | `dailyVisits(date)`, `monthlyVisits(month)`, `byClinic(range)`, `byDoctor(range)`, `byPayment(range)`                     |
| `AuditLogger`                | `log(action, model, old, new)`                                                                                            |
| `OtpService`                 | `send(phone)`, `verify(phone, code)`                                                                                      |

Services throw clear exceptions (`QuotaFullException`, `DuplicateRegistrationException`, `RegistrationClosedException`, `CancellationTooLateException`, `DuplicateNikException`). The controller catches them and returns a form error with an Indonesian message.

---

## 11. Integrations (Interfaces)

Each outside system has an interface, a real driver, and a fake driver for development and tests.

```php
interface NotificationChannel {
    public function send(string $to, string $message): void;
}
// Drivers: LogChannel (dev), WhatsAppChannel, SmsChannel, MailChannel

interface BpjsVerifier {
    public function checkMembership(string $cardNo): MembershipResult;
}
// Drivers: NullBpjsVerifier (default), VClaimBpjsVerifier (Phase 3)

interface HospitalSystemGateway {
    public function pushVisit(Registration $registration): void;
}
// Drivers: NullGateway (default), SimrsGateway (when needed)
```

Rules:

- If a provider fails, registration must still succeed. Failed notifications are retried by the job queue (3 tries, then logged).
- BPJS check failure does not block registration. It is marked "not verified" and can be rechecked later.
- Provider choice is set in `config/carely.php` and `.env`.

---

## 12. Routes (Main)

All routes use Inertia pages unless marked otherwise. Names are examples.

| Area     | Method + path                                                                   | Controller@action             | Role                                   |
| -------- | ------------------------------------------------------------------------------- | ----------------------------- | -------------------------------------- |
| Patient  | GET `/patient/home`                                                             | PatientHome                   | patient                                |
|          | GET/POST `/patient/registrations/create`                                        | PatientRegistration           | patient                                |
|          | GET `/patient/registrations`                                                    | list own                      | patient                                |
|          | GET `/patient/registrations/{registration}`                                     | receipt (booking code, QR)    | patient (owner)                        |
|          | POST `/patient/registrations/{registration}/cancel`                             | cancel                        | patient (owner)                        |
| Counter  | GET `/staff/patients`                                                           | search patients               | registrar                              |
|          | GET/POST `/staff/patients/create`                                               | new patient                   | registrar                              |
|          | GET/PUT `/staff/patients/{patient}`                                             | view/edit                     | registrar                              |
|          | GET/POST `/staff/registrations/create`                                          | counter registration          | registrar                              |
|          | GET `/staff/registrations/{registration}/print`                                 | receipt (print view)          | registrar                              |
| Clinic   | GET `/clinic/queue`                                                             | today's list per clinic       | nurse                                  |
|          | POST `/clinic/registrations/{registration}/call`                                | call                          | nurse                                  |
|          | POST `/clinic/registrations/{registration}/complete`                            | complete                      | nurse                                  |
| Check-in | POST `/checkin`                                                                 | check in by booking code / QR | registrar, nurse                       |
| Display  | GET `/display/queue/{clinic}`                                                   | queue screen                  | public to hospital network (read only) |
| Admin    | resource `/admin/clinics`, `/admin/doctors`, `/admin/schedules`, `/admin/users` | CRUD                          | admin                                  |
| Reports  | GET `/reports/visits` (+ `/export`)                                             | reports                       | management, admin                      |

The queue display shows only queue numbers (no names or personal data), so it can be shown on a public screen.

---

## 13. Authorization

- Authentication: starter kit session auth. Patients verify with OTP (SMS/WhatsApp) or email.
- Roles: `patient`, `registrar`, `nurse`, `admin`, `management` (Spatie).
- Every controller action calls `$this->authorize()` with a Policy. Route groups also use role middleware as a first gate.
- Policies:
    - `PatientPolicy`: registrar and admin can view/edit. Only users with `patients.edit-identity` can change NIK, name, birth date.
    - `RegistrationPolicy`: a patient can view and cancel **only** their own. Staff by role.
    - `ReportPolicy`: management and admin only.
- Data minimization: Inertia props contain only the columns the page needs. NIK and phone are masked unless the role has `patients.view-full`.

---

## 14. Background Work

| Job / Schedule                 | When                        | What                                                             |
| ------------------------------ | --------------------------- | ---------------------------------------------------------------- |
| `SendRegistrationConfirmation` | After registration          | Send booking code and queue number                               |
| `SendVisitReminder`            | Scheduler, daily 17:00      | Remind patients with a visit tomorrow                            |
| `MarkNoShowRegistrations`      | Scheduler, every 10 minutes | Mark `registered` rows 30+ minutes past appointment as `no_show` |
| `ExportReport`                 | On demand                   | Build large Excel/PDF reports in the background                  |

Production runs `php artisan schedule:run` every minute (cron) and one queue worker (`php artisan queue:work`) under a process manager.

---

## 15. Error Handling and Logging

- Expected rule failures (quota full, duplicate NIK, too late to cancel) are shown as form errors in Indonesian. They are not logged as errors.
- Unexpected errors are logged with the Laravel logger. **Never** log NIK, phone numbers, addresses, or passwords.
- The `activity_logs` table is the business audit trail. The Laravel log is the technical log. Do not mix them.
- Inertia shows friendly error pages for 403, 404, 419 (expired session), and 500.

---

## 16. Security Checklist

- HTTPS only in production. Secure and HttpOnly cookies.
- CSRF protection on all forms (Inertia handles the token).
- Rate limits: login, OTP request and verify, registration create, patient search.
- OTP: 6 digits, expires in 5 minutes, max 5 tries.
- Passwords hashed with Laravel's default hasher. No password in logs or audit values.
- All queries use Eloquent/query builder bindings.
- No `v-html` with user data.
- File uploads: none in the first release.
- Database backups daily, encrypted, with a tested restore.
- Principle of least privilege for database and server accounts.

---

## 17. Performance Targets and How We Reach Them

| Target (from PRD)                          | Approach                                                                           |
| ------------------------------------------ | ---------------------------------------------------------------------------------- |
| Home page < 3 s                            | Small Inertia props, Vite build, no heavy libraries on first load                  |
| Save registration < 5 s                    | One short transaction, indexed queries, notifications sent by job                  |
| 500 registrations/day, 50 concurrent users | Indexes in section 6, row locking only on one schedule row, server-side pagination |
| 99% monthly uptime                         | Backups, health check route, simple deployment, error monitoring                   |

Rules: no N+1 queries (use `with()`), paginate every list, search with indexed columns (`nik`, `medical_record_no`, `birth_date`, `full_name` prefix).

---

## 18. Testing Strategy

| Type                      | What                                                                               | Tool                              |
| ------------------------- | ---------------------------------------------------------------------------------- | --------------------------------- |
| Unit                      | State machine moves, number formatting, time calculation                           | Pest                              |
| Feature                   | Every business rule in `AGENTS.md` section 8, access control per role              | Pest + `RefreshDatabase`          |
| Concurrency               | Many registrations for one doctor: no duplicate queue number, quota never exceeded | Pest (parallel or repeated calls) |
| Browser (optional, later) | Patient wizard, counter flow                                                       | Pest browser / Playwright         |

Fake drivers are used for notifications, BPJS, and SIMRS in all tests.

---

## 19. Environments and Deployment

| Environment        | Setup                                                                               |
| ------------------ | ----------------------------------------------------------------------------------- |
| Local              | Laragon (Apache/Nginx, PHP, MySQL), `composer run dev`                              |
| Staging (optional) | Same as production with fake providers and fake data                                |
| Production         | Linux server, Nginx + PHP-FPM, MySQL, cron for the scheduler, a queue worker, HTTPS |

Configuration lives in `.env` (never committed): `APP_NAME=Carely`, `APP_TIMEZONE=Asia/Pontianak`, database, mail, notification driver, BPJS driver.

Deployment steps (short): pull code, `composer install --no-dev`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`, restart the queue worker.

---

## 20. Design Decisions

| Decision                                                                           | Why                                                               | Alternative we did not choose               |
| ---------------------------------------------------------------------------------- | ----------------------------------------------------------------- | ------------------------------------------- |
| Modular monolith                                                                   | Simple to build, test, and deploy for one hospital                | Microservices (too much work)               |
| Inertia + Vue                                                                      | One codebase, no separate API to maintain                         | Separate SPA + REST API                     |
| Quota = max registrations per doctor per date; time is estimated from queue number | Matches the PRD ("quota" and "estimated call time") and is simple | Fixed time slots per patient (more complex) |
| Row lock on schedule + unique index on queue number                                | Correct under parallel requests with plain MySQL                  | Redis locks (extra infrastructure)          |
| Polling for the queue screen                                                       | Easy and reliable                                                 | Websockets (extra infrastructure)           |
| Interfaces for outside providers                                                   | Provider can change without touching business logic               | Calling providers directly from controllers |
| Soft delete for patients, doctors, clinics                                         | Medical history must never disappear                              | Hard delete                                 |

---

## 21. Assumptions and Open Questions

These follow the "Open Questions" in `PRD.md`. Mark code with `// TODO(open-question)`.

- No SIMRS yet: `NullGateway` is used. Visit data stays in Carely's database.
- No kiosk: check-in by QR on the patient's phone or by staff.
- Messaging provider not chosen: `LogChannel` in development.
- One account = one patient (no family accounts yet).
- Data retention is not decided: no automatic deletion.
- Is the referral letter for BPJS only a reminder, or must it be checked? (Currently: reminder only.)
- Are there walk-in limits per doctor that differ from the online quota? (Currently: same quota.)
