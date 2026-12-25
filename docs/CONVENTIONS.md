# Conventions (apply to every module)

[Back to README](README.md)

Read this before building any module. A module file only repeats a convention when it changes it.

## 1. Code and project

- Laravel, latest stable release at setup time, PHP 8.3 or newer. DEFAULT
- Follow PSR-12 and Laravel conventions. Run Laravel Pint before every commit. DEFAULT
- Business logic lives in Service or Action classes (`app/Services`, `app/Actions`), not in controllers or Blade views. The dashboard and the API must call the same services. DECIDED for this spec, because the dashboard (module 9) and the API (module 10) share rules.
- Authorization lives in Policies. Every controller action and API endpoint checks a policy. Blade views hide buttons the user may not use (`@can`), but the controller check is the real one.
- Form validation lives in Form Request classes. The dashboard uses plain Laravel Blade views and controllers; do not install Filament or Livewire (DECIDED 24 Dec 2026).
- Dashboard look: AdminLTE (DECIDED 25 Dec 2026). Every dashboard page extends `resources/views/layouts/app.blade.php` (module 01 section 14) and uses AdminLTE cards, tables, forms, buttons and alerts. Do not add another CSS framework or a second theme. Each module adds its own sidebar links in `resources/views/layouts/partials/sidebar.blade.php`, shown with `@can` so a user only sees links they may open.
- Fixed lists that code depends on are PHP backed enums in `app/Enums`.
- Clinical lists that the medical lead may change (conditions, medicines, complications, danger signs, lab tests, vaccines) are database lookup tables with an admin screen, never enums. Seed them with draft data marked `is_draft = true`.

## 1a. Naming

| Thing | Convention | Example |
|-------|------------|---------|
| Model | singular PascalCase | `Mother`, `ScheduleItem` |
| Table | plural snake_case | `mothers`, `schedule_items` |
| Enum | PascalCase, backed by string, values snake_case | `PregnancyStatus::Active = 'active'` |
| Controller (web) | `<Model>Controller` | `MotherController` |
| Controller (API) | `Api\V1\<Model>Controller` | `Api\V1\SyncController` |
| Form request | `<Verb><Model>Request` | `StoreMotherRequest` |
| Policy | `<Model>Policy` | `MotherPolicy` |
| Service | `<Area>Service` | `ScheduleService` |
| Action | verb phrase | `RecordDelivery` |
| Job | verb phrase | `DispatchQueuedSms` |
| Event | past tense | `PregnancyCreated` |
| Listener | what it does | `GeneratePregnancySchedule` |
| Notification | what it says | `DocumentExpiringSoon` |
| Artisan command | `area:verb` | `schedule:refresh-statuses` |
| Permission | `area.action` | `mothers.create` |
| Morph map alias | singular snake_case | `mother`, `baby` |
| Migration | one table per migration, in module order | `2027_01_10_000100_create_mothers_table` |

## 2. Database

- Table names: plural snake_case. Column names: snake_case.
- Primary key: `id` bigint unsigned auto increment.
- Every record that can be created on a phone offline also has `uuid` (char 36, unique, not null). The phone generates it. The server keeps the phone's value. Tables with `uuid` are listed in each module.
- Every table has `created_at` and `updated_at`.
- Clinical and person tables also have:
  - `deleted_at` (soft deletes). Never hard delete a clinical record.
  - `created_by` and `updated_by` (nullable foreign keys to `users.id`).
  - `version` (unsigned int, default 1, incremented on every update). Used by sync in module 10.
- Foreign keys are real foreign key constraints. Use `restrictOnDelete` for clinical links.
- Money: `decimal(12,2)` plus a `currency` char(3). Measurements: `decimal` with the unit in the column name, for example `weight_kg`, `temperature_c`.
- Dates without time: `date`. Moments: `datetime` stored in UTC.
- Index every foreign key and every column used in a list filter.

## 3. Time, language and numbers

- Store all datetimes in UTC. Display in `Africa/Juba`. DEFAULT, config key `app.display_timezone`.
- Interface text uses Laravel translation files. No user-facing text hard-coded in code.
- Interface languages: English first. Other languages are added by an admin in module 2's `languages` table (DECIDED default, TC-03). Juba Arabic is the first suggested addition; translators are named by the clinical lead.
- SMS languages: any language with `sms_enabled = true` and approved templates (module 2). Every message template has a `language` code. If a mother's language has no approved template, the English one is used (setting `sms.fallback_to_english`, DEFAULT true).
- Language codes: short codes such as `en`. Enabled languages live in the `languages` table (module 2), never hard-coded in logic.
- Clinical lookup names have translations in `name_translations` (module 2).

## 4. Security and privacy (health data)

This system stores sensitive health data. These rules are DECIDED and apply everywhere.

1. **Role-based access and least privilege.** Roles and permissions are defined in module 2 and given to users in module 3. Data scope is defined in module 3 (clinics and areas) and module 4 (mother to midwife assignments). DECIDED 24 Dec 2026: a midwife sees only the mothers assigned to her (a mother can be assigned to several midwives); a supervisor sees every mother at the clinics or areas she is assigned to; admin and clinical lead see all. Every query that lists mothers, babies, visits or messages goes through `Mother::visibleTo($user)` (module 4) or the matching scope helper; never filter by clinic alone for a midwife.
2. **Encrypted fields.** Columns marked `encrypted` in any module use Laravel `encrypted` casts (AES-256 with the app key). Encrypted columns cannot be searched or sorted. Where a lookup is needed, add a separate `*_hash` column (HMAC-SHA256 with `APP_BLIND_INDEX_KEY`, see module 1) for exact match only. Encrypted means protected at rest; it does not by itself hide the value from users in scope (for example a midwife needs the mother's phone number).
3. **Restricted data.** Columns or whole rows marked `restricted` (for example an HIV condition row, an HIV test result, an antiretroviral medication row) are shown or returned only to users with the `health.view_sensitive` permission and inside their scope. Others see "Restricted record" in screens; the API leaves the row out and returns `restricted_count`. Free text and result values in restricted rows are always encrypted. Lookup ids (for example `condition_type_id`) stay plain so relations and reports work; database and server access is limited to named people on the tech team (module 1, section 10). A row is restricted when its lookup type has `is_sensitive = true` (module 2).
4. **Consent.** No health data is stored for a mother without a recorded consent (module 4). No SMS is sent without SMS consent (module 8). No identifiable data is shared with partners (module 9).
5. **Audit log.** Every create, update, delete, restore, export and every view of a mother or baby record writes to `audit_logs` (module 1).
6. **Transport.** HTTPS only. HSTS on. Cloudflare in front. DEFAULT
7. **Backups.** Daily encrypted database backups kept off the server (module 1).
8. **Logs.** Never write sensitive field values, phone numbers or passwords to application logs or error trackers.
9. **SMS text never contains health details** (no condition names, no test results, no HIV). Module 8 enforces this.
10. **Data hosting and retention.** Hosting rules are in module 1 section 10 (DECIDED default, TC-04). Data is used only for the mother's and baby's care and for aggregate reports. Nothing is hard-deleted except through the anonymise action in module 4 (withdrawn consent). Whether South Sudan law adds rules (data staying in the country, minimum keeping period) is part of the legal check, TC-40.
11. **Privacy by default.** Every new setting, role or screen starts with the least access that still lets the work happen. Anything wider is switched on in settings by an admin, and the change is audited.

## 5. API (details in module 10)

- Base path `/api/v1`. JSON only. Laravel Sanctum tokens. DEFAULT
- Success: `{ "data": ..., "meta": {...} }`. Error: `{ "message": "...", "errors": { "field": ["..."] } }` with the right HTTP code (401, 403, 404, 409, 422, 429).
- Lists are paginated (`page`, `per_page`, max 100).
- Every API resource uses an API Resource class that hides sensitive fields per rule 4.3.

## 5a. Events, queues and jobs

- Events that start other work (for example `PregnancyCreated`) are dispatched after the database transaction commits (`ShouldDispatchAfterCommit` or `DB::afterCommit`).
- Listeners that do more than a quick update are queued (`ShouldQueue`) and idempotent: running twice gives the same result.
- Scheduled jobs are listed in `routes/console.php` with `->withoutOverlapping()` and `->onOneServer()`.
- Failed jobs stay in `failed_jobs`; `app:health` reports their count.

Scheduled jobs across all modules (times in display timezone):

| Job | When | Module |
|-----|------|--------|
| `backup:run` | 01:00 daily | 1 |
| `staff-documents:check-expiry` | 01:30 daily | 3 |
| `medications:complete-ended` | 02:00 daily | 4 |
| `assignments:end-inactive` | 02:30 daily | 4 |
| `schedule:refresh-statuses` | 00:10 daily | 6 |
| `schedule:generate-pending` | hourly | 6 |
| `referrals:check-overdue` | 07:00 daily | 7 |
| `sms:queue-reminders` | 06:00 daily | 8 |
| `sms:queue-weekly-tips` | weekly | 8 |
| `sms:dispatch` | every 5 minutes | 8 |
| `exports:expire` | hourly | 9 |

## 5b. Errors and logging

- Web: validation errors show next to the field; other errors show a friendly page with a reference id; details go to the log.
- API: JSON errors as in section 5; never return stack traces outside local.
- Log channel `daily`, 14 days. Optional error tracker (Sentry) with sensitive fields scrubbed.
- Never log request bodies of health endpoints, phone numbers, PINs, passwords, tokens or encrypted values.
- Every domain exception has its own class (for example `ActivePregnancyExists`) and a clear message, mapped to the right HTTP code (409, 422).

## 5c. Seeders and factories

- `DatabaseSeeder` runs only reference data that is safe in production: permissions and roles, languages, settings, lookups, schedule templates, message templates, consent texts, super admin. Clinical seeds come from the sources cited in module 2 and are marked `is_draft` (or template status `draft`) until the clinical lead approves them in settings (TC-37).
- `SampleLocationsSeeder` (local and staging only) creates clearly labelled sample areas and clinics: every name starts with `SAMPLE -` and every code with `SMP`. Real pilot areas and clinics are entered through the settings screens or the CSV import in module 2 (TC-39). Production refuses to run this seeder.
- `DemoSeeder` (local and staging only, refuses to run in production) creates demo staff, mothers, mother to midwife assignments, pregnancies, babies and visits with factories, on top of the sample locations.
- Factories make valid records by default and have states for edge cases (for example `Mother::factory()->highRisk()`, `Pregnancy::factory()->delivered()`).

## 6. Testing

- Pest (or PHPUnit). DEFAULT
- Every acceptance criterion in a module has at least one automated test.
- Every model has a factory. Every lookup table has a seeder.
- Policy tests: for each role, test one allowed and one denied action.
- Tests run in CI on every push (module 1).

## 7. Definition of done for a module

- Migrations, models, factories, seeders, policies, services, screens or endpoints in the module file exist.
- All acceptance criteria pass as automated tests.
- Pint passes. No failing tests.
- New open questions found during the build are added to [TO-CONFIRM.md](TO-CONFIRM.md) with the next free TC number. Prefer a safe, configurable default over a new open question.
- The module's "Out of scope" items are not built.
