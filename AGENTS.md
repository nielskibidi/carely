# AGENTS - Carely: Hospital Patient Registration System

This file is the guide for AI coding agents (OpenCode, Copilot, Kilo Code, Cline, etc.).
Read this whole file before you write any code. The full requirements are in `PRD.md`.

## Document Map

| File              | What it holds                                                         | Read it when                                        |
| ----------------- | --------------------------------------------------------------------- | --------------------------------------------------- |
| `PRD.md`          | What to build and why (requirements, F-01 to F-22)                    | Before any new feature                              |
| `ARCHITECTURE.md` | How it is built (layers, data model, flows, concurrency, routes)      | Before backend work, database work, or a new module |
| `DESIGN.md`       | How it looks (colors, type, components, page patterns, accessibility) | Before any screen or UI work                        |
| `AGENTS.md`       | How you must work (rules, commands, checklists)                       | Always                                              |

If files disagree: `PRD.md` wins on requirements, `ARCHITECTURE.md` wins on technical structure, `DESIGN.md` wins on UI. If you find a conflict, stop and tell me.

---

## 1. About the Project

**Carely** is a system that registers hospital patients, either online (website) or in person at the counter.
Tagline: _"Daftar berobat jadi lebih mudah."_

Main functions:

- Create and search medical record numbers (one patient = one number for life).
- Choose clinic, doctor, date, and visit time based on schedule and quota.
- Choose payment type: self-pay, BPJS, or other insurance.
- Create a booking code and a queue number.
- Print a registration receipt and a patient card.
- Manage master data (clinics, doctors, schedules) and visit reports.

**Out of scope (do NOT build):** doctor examination, electronic medical records, cashier/payment, pharmacy, laboratory, inpatient care.

Language rules:

- Screen text (UI), labels, and error messages: **Indonesian**.
- Code, variable names, table names, functions, components, comments, commit messages, and all documentation: **English**.
- The app name shown on screen is **Carely**. Set it with `APP_NAME=Carely` in `.env`. Do not hard-code it in many places.

---

## 2. How to Work (Required)

1. **Do one small feature per step.** Never build many features at once.
2. **Before coding**, write a short plan: which files you will create or change, which tables, which pages. Wait for approval when the change is big.
3. **Follow the phase order** in section 12. Do not jump to Phase 2 before Phase 1 is done.
4. **Do not add features that are not in the PRD.** If you think an important feature is missing, ask first.
5. **Do not invent business rules.** Use the rules in section 8. If something is unclear, ask.
6. **Do not delete or overwrite existing files or data** without confirmation.
7. **Use what the starter kit already gives you** (auth, layouts, UI components) before building from scratch.
8. **After each feature:** run tests, linters, and the build. Then explain briefly what changed and how to try it in the browser.
9. When in doubt, **ask**. Asking is better than guessing.

---

## 3. Tech Stack

| Part              | Choice                                                                                    |
| ----------------- | ----------------------------------------------------------------------------------------- |
| Backend           | PHP 8.2+ with Laravel (version 13)                                                        |
| Starter kit       | **Laravel Vue Starter Kit** (Inertia.js + Vue 3 + TypeScript + Tailwind CSS + shadcn-vue) |
| Frontend          | Vue 3 (`<script setup lang="ts">`) + Inertia.js                                           |
| Database          | MySQL 8 (or MariaDB)                                                                      |
| Authentication    | Built into the starter kit (login, register, password reset, email verification)          |
| Permissions       | Spatie Laravel Permission (roles: patient, registrar, nurse, admin, management)           |
| UI components     | shadcn-vue (already in the starter kit) + `lucide-vue-next` icons                         |
| Tests             | Pest (from the starter kit)                                                               |
| Code format       | Laravel Pint (PHP), ESLint + Prettier (Vue/TS)                                            |
| Local environment | Laragon + VS Code                                                                         |
| QR code           | A PHP QR code library (for example `simplesoftwareio/simple-qrcode`)                      |
| Report export     | `maatwebsite/excel` (Excel) and `barryvdh/laravel-dompdf` (PDF)                           |

Rule for libraries: use the ones in the table and the ones already in the starter kit. If you need a new library, ask first and explain why.

**Do not** build application pages with Blade. All pages use Inertia + Vue. (Blade is only for special cases such as PDF print templates.)

---

## 4. Important Commands

```bash
# First time (new project with the Vue starter kit)
laravel new carely            # choose: Vue starter kit
cd carely
cp .env.example .env          # set MySQL connection, APP_NAME=Carely
php artisan key:generate
php artisan migrate --seed    # create tables + sample data

# Daily use
composer install              # install PHP dependencies
npm install                   # install JS dependencies
composer run dev              # run server + Vite together
php artisan test              # run all PHP tests (Pest)
./vendor/bin/pint             # format PHP code
npm run check                 # check Vue/TS code
npm run format                # format Vue/TS code
npm run build                 # make sure the production build works
```

Before you say a task is done, `php artisan test`, `./vendor/bin/pint`, `npm run check`, and `npm run build` must all pass with no errors.

---

## 5. Folder Structure

```
app/
  Http/Controllers/        # thin controllers, only handle request and Inertia response
  Http/Requests/           # form validation (FormRequest)
  Enums/                   # RegistrationStatus, PaymentType
  Models/                  # Patient, Clinic, Doctor, DoctorSchedule, Registration, ActivityLog
  Services/                # business logic (RegistrationService, MedicalRecordNumberService, QueueService)
  Policies/                # access rules per model
database/
  migrations/  factories/  seeders/
resources/
  css/app.css              # Carely theme color variables (see DESIGN.md)
  js/
    pages/                 # Inertia pages (one file = one page)
      patient/             # patient pages
      staff/               # counter and clinic staff pages
      admin/               # admin pages
      auth/ settings/      # from the starter kit
    components/            # reusable components (ui/ = shadcn-vue)
    layouts/               # starter kit layouts, adjust as needed
    composables/           # reusable Vue functions
    types/                 # TypeScript types (Patient, Registration, etc.)
routes/web.php
tests/Feature/  tests/Unit/
PRD.md  ARCHITECTURE.md  DESIGN.md  AGENTS.md
```

Rules:

- **Thin controllers, business logic in `Services/`.** Never put business rules in a controller or a Vue component.
- A controller sends data to a page with `Inertia::render('patient/Register', [...])`. Send **only the data that page needs** (do not send whole models with every column).
- One page = one file in `resources/js/pages/`. Move reusable parts to `components/`.

---

## 6. Inertia + Vue Rules

- Use `<script setup lang="ts">` and type your props.
- For forms, use `useForm` from Inertia. Show errors from `form.errors` under each field, in Indonesian.
- Navigate with the Inertia `<Link>` component or `router`. Do not use a plain `<a href>` for pages inside the app.
- Large tables (patients, registrations, reports) must use **server-side pagination**. Never load everything.
- Patient search runs on the server (database query) with a typing delay (debounce) of about 300 ms.
- Show a loading state (`form.processing`) and disable the button while a form is submitting, so it is never sent twice.
- Success and error messages use Inertia flash messages, shown as toast notifications.
- Permissions are decided on the **server** (Policy/middleware). Hiding a button in Vue is for comfort only, not for protection.
- Never store sensitive patient data in `localStorage` or `sessionStorage`.
- Use the shadcn-vue components that already exist (Button, Input, Select, Dialog, Table, etc.) before you build your own.

---

## 7. Data Model (Summary)

The full data model (columns, types, indexes, relations) is in `ARCHITECTURE.md`. This is the short version.

Main tables: `users`, `patients`, `clinics`, `doctors`, `doctor_schedules`, `registrations`, `activity_logs`, `sequences`.

Database rules:

- Table names are plural, lowercase, snake_case. Every table has `id`, `created_at`, `updated_at`.
- `patients.nik` and `patients.medical_record_no` must have a **unique index**.
- Use **soft delete** for `patients`, `doctors`, and `clinics`. Patient data must never be deleted permanently.
- Use foreign keys and correct column types. Never store dates as text.
- Change the database only through migrations.

### Registration status (enum `RegistrationStatus`)

`registered` -> `checked_in` -> `called` -> `completed`
Other statuses: `cancelled`, `no_show`.
Status can only change through methods in `RegistrationService`, never by editing the field freely.

### Payment type (enum `PaymentType`)

`self_pay`, `bpjs`, `insurance`.

Show them on screen with Indonesian labels: Umum, BPJS, Asuransi.

---

## 8. Business Rules (Must Be Followed in Code and Tests)

1. A patient has only **one** medical record number for life.
2. **A NIK cannot be used by two patients.** Check the NIK before creating a new patient. If it already exists, show the existing record. Do not create a new one.
3. A patient **cannot** have two registrations at the **same clinic on the same day** (unless the old one is `cancelled`).
4. Online registration opens **30 days** before the visit and closes **1 hour** before the doctor's practice hours start.
5. A patient who does not check in within **30 minutes** after the appointment time is marked `no_show`. Their queue number may be skipped.
6. BPJS patients must enter their BPJS card number. If the referral rule applies, ask the patient to bring a referral letter.
7. Only staff with special permission may change a patient's **identity data** (NIK, name, date of birth). Every change is written to `activity_logs`.
8. Emergency room (IGD) patients may be registered with minimal data first and completed after treatment.
9. **Cancel or reschedule** is allowed only up to **2 hours** before the visit time. After cancelling, the doctor's quota becomes available again.
10. If the **doctor's quota is full**, registration is rejected with a clear message.

### Medical record number and queue number

- Medical record number format: 6 sequential digits, for example `000123` (ask first if you want to change the format).
- Queue number: sequential **per doctor per date**, starting at 1. Display format: `A-001`.
- Number generation **must be safe from collisions** when many people register at the same time. Use a database transaction + `lockForUpdate()`. See `ARCHITECTURE.md`, section "Concurrency".
- Booking code: uppercase letters + digits, 8 characters, unique (example `RS7K2M9Q`).

---

## 9. Access Control (Roles)

| Role                        | Allowed                                                                                 |
| --------------------------- | --------------------------------------------------------------------------------------- |
| `patient`                   | Create account, register for treatment, view/cancel own registrations, view own history |
| `registrar` (counter staff) | Search and edit patient data, register walk-in patients, print receipts and cards       |
| `nurse` (clinic staff)      | View today's patients per clinic, call the queue, change status                         |
| `admin`                     | Manage clinics, doctors, schedules, quotas, staff accounts                              |
| `management`                | View reports only                                                                       |

Rules:

- Every route must be protected by authentication middleware and a role/policy check.
- A patient may access **only** their own data. Always check ownership in a Policy.
- After login, send each user to the start page for their role (patient to patient home, staff to the work list, admin to the admin dashboard).

---

## 10. Security and Privacy

Patient data is **sensitive health data** (covered by the Indonesian Personal Data Protection Law and medical record rules).

- Never put secrets, API keys, or passwords in code. Use `.env`. Never commit `.env`.
- Passwords use the built-in Laravel hashing. Do not write your own.
- Use **FormRequest** for all validation on the server. Validation in Vue is only an extra.
- Use Eloquent/query builder with bindings. **Never** build SQL by joining strings.
- In Vue, never use `v-html` with user data.
- Add **rate limits** to login, OTP, and registration.
- Never write personal data (NIK, phone number, address) to application logs or `console.log`.
- Mask part of NIK/phone numbers in lists and reports (example `6171********0001`), except for roles that are allowed to see them.
- Every change to patient data and every registration status change is written to `activity_logs` (who, what, when, old and new values).
- Use HTTPS in production.

---

## 11. Code Standards and UI Rules

### Code

- PHP follows PSR-12 (automatic with Pint). Use type hints and return types.
- Vue/TS follows ESLint + Prettier. Avoid the `any` type.
- Class and component names use `PascalCase`. Methods and variables use `camelCase`. Database columns use `snake_case`.
- One method/component does one thing. Split it if it gets too long.
- Use PHP Enums for status and payment type, not repeated strings.
- Error and validation messages are written in Indonesian and are easy for ordinary people to understand.
- Write comments only to explain **why**, not to repeat what the code does.

### UI

All visual rules (colors, type, components, page patterns, accessibility) are in `DESIGN.md`. The most important ones:

- Theme: **teal**. Set colors once in `resources/css/app.css`. Do not write color codes inside components. Use theme classes such as `bg-primary`, `text-primary-foreground`, `text-muted-foreground`.
- Mobile first. It must work well on phones and computers.
- **Elderly-friendly:** large text (at least 16px), large buttons, clear contrast, short sentences, simple steps.
- Patient registration is a step-by-step wizard, one step per screen.
- Status is shown with color **and** text, never color alone.
- Replace the starter kit's default name and logo with **Carely**.

### Date and number format

- Display: `5 Desember 2026`, time `14.30`. Store in the database in standard formats (`DATE`, `TIME`).
- App time zone: `Asia/Pontianak` (WIB).

---

## 12. Work Order (Follow in Sequence)

Check items off when done. Do one item per session.

### Phase 0 - Setup

- [ ] Create the project with the Laravel Vue starter kit, set `.env` (`APP_NAME=Carely`, database, time zone)
- [ ] Install Spatie Permission, create roles and a seeder with one sample account per role
- [ ] Apply the teal theme and Carely name/logo in `app.css` and the layout
- [ ] Set up the navigation menu (sidebar) per role

### Phase 1 - Required features (P1)

- [ ] Migrations, models, and seeders: clinics, doctors, sample schedules (F-17)
- [ ] Master data CRUD: clinics, doctors, schedules and quotas (F-17)
- [ ] Manage staff accounts and permissions (F-18)
- [ ] Patient data: new patient form + validation (F-02)
- [ ] Automatic medical record number (F-03)
- [ ] NIK check to prevent duplicates (F-04)
- [ ] Patient search: name, NIK, date of birth, medical record number (F-11)
- [ ] Counter registration + quota + queue number + booking code (F-06, F-07, F-08, F-09, F-10)
- [ ] Print registration receipt and patient card (F-12)

### Phase 2 - Online and extras (P2)

- [ ] Patient account + OTP verification (F-01)
- [ ] Online registration for new and existing patients, as a wizard (F-05)
- [ ] Cancel and reschedule (F-13)
- [ ] QR code check-in (F-15)
- [ ] Patient list per clinic, call the queue, and queue display screen (F-16)
- [ ] WhatsApp/SMS/email notifications (F-14), built behind an interface so the provider is easy to replace
- [ ] Visit reports + Excel/PDF export (F-19)
- [ ] Activity log / audit log (F-22)

### Phase 3 - Extras (P3)

- [ ] Patient visit history (F-20)
- [ ] BPJS check through integration (F-21). It must still work if BPJS is not connected.

---

## 13. Testing

- Every business rule in section 8 needs **at least one test** (Pest).
- Required tests: duplicate NIK is rejected, full quota is rejected, a second registration at the same clinic on the same day is rejected, cancellation time limit, queue numbers do not collide under simultaneous registration, a patient cannot see another patient's data, each role can only open its own pages.
- Tests use a separate test database (`RefreshDatabase`). Never run tests on a database that holds real data.
- Use factories for sample data. **Never** use real patient data in seeders or tests. Use fake data.

---

## 14. Progress Tracking

After completing any task that modifies project files, code, configuration, database structure, or project functionality, you MUST update `PROGRESS.md` in the project root.

### Rules

1. Update `PROGRESS.md` immediately after completing the task and before providing the final response.
2. Record the completed work, including relevant features, fixes, or changes.
3. Update the status of related tasks when their implementation status changes.
4. Record unfinished work, known issues, and pending tasks when relevant.
5. Keep existing progress history and do not remove unrelated entries.
6. Never mark a task as completed if it has not been implemented and verified.
7. If `PROGRESS.md` does not exist, create it using a clear and structured format.
8. Keep the document concise, accurate, and consistent with the actual project state.

### Important

Updating `PROGRESS.md` is a mandatory part of task completion, not an optional documentation step.

---

## 15. Definition of Done (For Each Feature)

A feature is done when:

- [ ] It matches `PRD.md`, `ARCHITECTURE.md`, `DESIGN.md`, and this file
- [ ] Server-side validation exists and messages are in Indonesian
- [ ] Access control (role/policy) is in place and tested
- [ ] `php artisan test`, Pint, `npm run check`, and `npm run build` all pass
- [ ] The screen works on phone and computer and uses the Carely theme
- [ ] The page has loading, empty, and error states
- [ ] Important data changes are written to the audit log
- [ ] There is a short note on how to try the feature

---

## 16. Temporary Assumptions (Open Questions in the PRD)

Until a decision is made, use these assumptions and mark the code with a `// TODO(open-question)` comment:

- There is no existing hospital system (SIMRS) to connect to. Build our own database, but keep the logic separate so it can be connected later.
- There is no self-service kiosk. Check-in is by QR code on a phone or by staff.
- The WhatsApp/SMS provider is not chosen yet. Use the `log` driver during development.
- One patient account is for one patient only. Registering family members is postponed.
- Data retention time is not decided. Never delete patient data automatically.

---

## 17. Forbidden

- Permanently deleting patient data or registration history.
- Storing passwords or sensitive data as plain text.
- Writing SQL by joining strings from user input.
- Changing table structure directly in the database. Always use a migration.
- Building application pages with Blade. Use Inertia + Vue.
- Adding big libraries or changing the framework without permission.
- Writing color codes directly in components when a theme color exists.
- Using real patient data for samples or tests.
- Building features outside the PRD (doctor examination, cashier, pharmacy, lab, inpatient care).
- Saying "done" without running the tests and the build.

---

## 18. Git Commit Rules

Use Conventional Commits.

Format:

```
<type>(<scope>): <short summary>

<body: what changed and why (optional)>

<footer: references (optional)>
```

**Types:** `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`

**Scopes:** `auth`, `patients`, `registration`, `queue`, `schedule`, `notification`, `report`, `audit`, `ui`, `db`, `deps`

Rules:

- Summary uses the imperative mood ("add", not "added"), starts in lowercase, has no period, and is at most 72 characters.
- One commit = one logical change. Never mix a new feature, a refactor, and formatting in one commit.
- The body explains **why**, not what the code does. Wrap lines at 72 characters.
- Breaking change: add `!` after the type (`feat(db)!: ...`) or `BREAKING CHANGE:` in the footer.
- Reference PRD IDs in the footer, for example `Refs: F-04`.
- Never commit `.env`, secrets, real patient data, `vendor/`, or `node_modules/`.
- Run `php artisan test`, `./vendor/bin/pint`, and `npm run check` before every commit.
- Branch names: `feat/<short-name>`, `fix/<short-name>`, `chore/<short-name>`. Do not work directly on `main`.
- **Agents must not run `git commit` or `git push` unless I ask.** Show the proposed message first.
- At the end of every task that changes files, the final response MUST include a "Suggested commit" section
  with the proposed commit message(s) and the exact `git add` command(s). If the work is more than one logical change,
  propose separate commits. Do not run them.

Examples:

```
feat(patients): add NIK duplicate check

Reject a new patient when the NIK already exists and show the
existing record instead, so one patient never gets two medical
record numbers.

Refs: F-04
```

```
fix(registration): stop quota from being exceeded under load

Lock the schedule row inside the transaction before counting.
```

```
test(queue): cover simultaneous queue number generation
```

---

## 19. Skills

| Skill                                                | Use when                                                                                        |
| ---------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| `modern-web-guidance`                                | Building web UI, CSS, or client-side JS. Prefer shadcn-vue components over native alternatives. |
| `antislop` (+ `ui`, `human`, `layoutmobile`, `code`) | Reviewing screens, accessibility, mobile layout, and code comments                              |

Priority: `PRD.md` > `ARCHITECTURE.md` > `DESIGN.md` > `AGENTS.md` > skills.
If a skill conflicts with any of these files, follow the file and tell me. Skills never override
colors, fonts, or components defined in `DESIGN.md`, and never change the git rules in section 17.

---

### Laravel Boost Block (Below)

The `<laravel-boost-guidelines>` block at the end of this file is generic Laravel guidance
generated by Boost. Do not edit it. If it conflicts with the rules above, the rules above win.

- Testing: follow section 13 (every business rule needs a test), not the lighter "Test Enforcement"
  rule in the Boost block. While working, run the narrowest tests. Before saying "done", run the full suite.
- Hosting: ignore the Laravel Cloud suggestion. Hosting is not decided (see `ARCHITECTURE.md`).
- Folders: `app/Services/`, `app/Enums/`, and the other folders in section 5 are pre-approved.
- URLs in Vue: use Wayfinder route functions where the starter kit provides them.
- Boost tools (`database-query`, Tinker) may only touch the local development database with fake data.

---

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:

- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
    - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.

- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
