# Module 1: Project Setup

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Create the working Laravel project with environments, database, queue, scheduler, backups, CI, coding standards, an admin login and the audit log, so every later module starts from the same base. The admin login is needed here because module 2 (settings) is managed by an admin.

## Depends on

Nothing.

## 1. Repository

- Two private GitHub repositories (DECIDED 24 Dec 2026, Abi creates them himself): `ummi-care-backend` for the backend and Blade dashboard, and `ummi-care-app` for the Flutter app. Project name Ummi Care is DECIDED.
- `APP_NAME="Ummi Care"`.
- Branches: `main` (production, protected on GitHub), `develop` (staging, day-to-day work), feature branches `feature/<module>-<short-name>`. Pull requests into `develop`. DECIDED for both repos.
- Copy this spec into `ummi-care-backend` at `docs/` (current files only, no OLD copies) so agents can read it.
- `.env` is never committed. `.env.example` lists every key with a safe placeholder.

## 2. Folder layout (in addition to Laravel defaults)

```
app/
  Actions/        single business actions
  Enums/          PHP backed enums
  Services/       business services shared by dashboard and API
  Policies/
  Http/Controllers/Api/V1/
  Http/Resources/V1/
  Support/        helpers (scoping, encryption hash, phone formatting)
docs/             this specification (current files only)
tests/Feature/<ModuleName>/
tests/Unit/
```

## 3. Environments

| Name | Purpose | Notes |
|------|---------|-------|
| local | developer machines | Docker or Laravel Herd/Sail, team chooses. DEFAULT Sail |
| staging | testing with midwives and the medical lead | own database, fake SMS driver unless testing the gateway |
| production | pilot | VPS, Nginx, Cloudflare. DECIDED |

`.env` keys to define now (values per environment):

```
APP_NAME, APP_ENV, APP_KEY, APP_DEBUG, APP_URL
APP_BLIND_INDEX_KEY        # separate key for *_hash columns (see Conventions 4.2)
APP_DISPLAY_TIMEZONE=Africa/Juba
DB_CONNECTION=mysql, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD
QUEUE_CONNECTION=database  # DEFAULT, Redis later if needed
CACHE_STORE=database       # DEFAULT
SESSION_DRIVER=database
FILESYSTEM_DISK=local
PRIVATE_DISK=private       # for staff documents and photos (modules 3, 4)
SEED_ADMIN_EMAIL, SEED_ADMIN_PASSWORD   # first super admin (section 11)
MAIL_MAILER=log            # log on local; smtp or an API mailer on staging/production (section 13)
MAIL_*                     # host, port, credentials, from address for the chosen mailer
SMS_DRIVER=log             # log | fake | a gateway driver (module 8, section 1)
BACKUP_DISK=backup_offsite # S3-compatible bucket at a different provider or region (section 7)
BACKUP_OFFSITE_KEY, BACKUP_OFFSITE_SECRET, BACKUP_OFFSITE_REGION, BACKUP_OFFSITE_BUCKET, BACKUP_OFFSITE_ENDPOINT
BACKUP_ARCHIVE_PASSWORD
SENTRY_LARAVEL_DSN         # optional error tracking, DEFAULT off
```

Rules:
- `APP_DEBUG=false` on staging and production.
- `APP_KEY` and `APP_BLIND_INDEX_KEY` are generated once per environment and stored in a password manager. Losing `APP_KEY` makes encrypted fields unreadable. Document this in the repo README.

## 4. Base configuration

- `config/app.php`: `timezone` = `UTC`. Add `display_timezone` reading `APP_DISPLAY_TIMEZONE`.
- Default locale `en`, fallback `en`.
- `config/languages.php`: list of enabled language codes and names. Start with `en` only. Module 2's `languages` table replaces this; more languages are added there by an admin (DECIDED default, TC-03).
- Filesystem: add a `private` disk (`storage/app/private`), never publicly linked. Files are served only through an authorised controller.
- Queue: database driver, `jobs` and `failed_jobs` tables.
- Scheduler: one cron line on servers: `* * * * * php artisan schedule:run`.
- Queue worker kept running by Supervisor (or systemd) on servers.

## 5. Packages to install now

| Package | Why | Status |
|---------|-----|--------|
| laravel/sanctum | API tokens (module 10) and SPA auth | DEFAULT |
| spatie/laravel-permission | roles and permissions (modules 1 to 3) | DEFAULT |
| spatie/laravel-backup | daily encrypted backups | DEFAULT |
| laravel/pint | code style | DEFAULT |
| pestphp/pest | tests | DEFAULT |
| libphonenumber-for-php (giggsey/libphonenumber-for-php) | phone validation and E.164 format | DEFAULT |
| dedoc/scramble | API documentation (module 10), local and staging only | DEFAULT |
| pragmarx/google2fa-laravel + bacon/bacon-qr-code | two-factor login with an authenticator app (section 11) | DECIDED default (TC-08) |
| phpoffice/phpspreadsheet | Excel exports (module 9). OpenSpout needs PHP 8.3+ and the PHP 8.2-compatible releases have a security advisory. CSV uses PHP native fputcsv. | DECIDED for module 9 |
| barryvdh/laravel-dompdf | Partner monthly PDF report (module 9) | DECIDED for module 9 |

Do not install anything else without adding it to this table.

## 6. Shared helpers to create now

- `App\Support\BlindIndex::hash(string $value): string` returns HMAC-SHA256 of a normalised value with `APP_BLIND_INDEX_KEY`.
- `App\Support\Phone::normalise(string $input): ?string` returns E.164 or null. Default region `SS` (South Sudan, +211). Allow other regions if the number starts with `+`.
- `App\Support\DisplayTime` helper to format UTC datetimes in the display timezone.
- Base model trait `HasUuid`: fills `uuid` on create if empty, keeps a given value.
- Base model trait `TracksAuthor`: fills `created_by` and `updated_by` from the logged-in user.
- Base model trait `HasVersion`: increments `version` on every update.

## 7. Backups

- Daily database backup at 01:00 display time, encrypted with `BACKUP_ARCHIVE_PASSWORD`, copied off the server to the `backup_offsite` disk. DECIDED default (TC-07): an S3-compatible object storage bucket at a different provider or region from the VPS, private, with its own access key that can only write to that bucket. Which provider is a technical choice made at deploy time. DEFAULT keep 14 daily, 8 weekly.
- A copy is also kept on the server's local backup disk for fast restores.
- Private disk files included in the backup.
- Backup failure sends an email and an in-app notification to admins.
- Document the restore steps in the repo README and test a restore once on staging.

## 8. Health check

- `GET /up` (Laravel built-in) returns 200.
- `php artisan app:health` command prints: database reachable, queue worker running (last job age), scheduler last run, backup last success, SMS driver name. Used by admins after deploy.

## 9. CI

- GitHub Actions (or the team's CI). DEFAULT GitHub Actions.
- On every push and pull request: install, Pint check, run tests against MySQL.
- Block merge to `main` if CI fails.

## 10. Deployment (production and staging)

- Ubuntu LTS VPS, Nginx, PHP-FPM, MySQL/MariaDB, Supervisor. DECIDED: VPS, Nginx, Cloudflare.
- Cloudflare proxy on, SSL Full (strict), HSTS on.
- Firewall: allow 22 (restricted), 80, 443 only.
- Deploy script: pull, `composer install --no-dev`, `php artisan migrate --force`, cache config/routes/views, restart queue workers.
- Hosting and data location: DECIDED default (TC-04). Use a VPS provider that offers full-disk encryption at rest, a written data processing agreement, and a data centre region with good latency to South Sudan (for example a region in Africa or Europe). Record the provider, region and agreement in the repo README. Only named members of the tech team get server or database access, each with their own SSH key; no shared accounts. Whether South Sudan law or the Ministry of Health requires data to stay in the country is part of the legal check (TC-40); keep the app free of anything that ties it to one provider so it can move.

## 11. Admin login (base)

Only enough to let an admin manage settings in module 2. Full staff management is module 3.

- Use Laravel's `users` table with these columns now: `id`, `name`, `email` (unique, nullable), `phone` (E.164, unique, nullable), `password`, `status` (enum `UserStatus`: `active`, `inactive`, `locked`; default `active`), `preferred_language` (string 10, default `en`), `last_login_at`, `remember_token`, timestamps, `deleted_at`. Rule: at least one of email or phone is required.
- Login to the dashboard with email or phone + password. Throttle: 5 failed attempts per 15 minutes per account and IP, then lock for 15 minutes. DEFAULT
- Install spatie/laravel-permission tables now. Create one role `super_admin` with all permissions (`Gate::before` returns true for `super_admin`). Other roles are defined in module 2.
- Seeder `SuperAdminSeeder` reads `SEED_ADMIN_EMAIL` and `SEED_ADMIN_PASSWORD` from `.env` and creates the first super admin. It refuses to run if the password is shorter than 12 characters.
- Password rules: minimum 10 characters, not in a common-password list (`Password::min(10)->uncompromised()` when online). DEFAULT
- Two-factor login: DECIDED default (TC-08). Time-based one-time codes from an authenticator app (TOTP). Required for roles in setting `auth.two_factor_required_roles` (module 2; DEFAULT `super_admin`, `admin`, `clinical_lead`), optional for every other staff user. A required user who has not set it up is sent to the setup screen after login and can do nothing else. Store the secret encrypted and 8 one-time recovery codes hashed. Keep all login logic in one service (`App\Services\Auth\LoginService`). Two-factor is for the dashboard; app logins (module 10) use device tokens.

## 12. Audit log

Defined here because every later module writes to it.

Table `audit_logs`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| user_id | FK users, nullable | no | null for system jobs |
| action | enum `AuditAction` | yes | `created`, `updated`, `deleted`, `restored`, `viewed`, `exported`, `login`, `login_failed`, `logout`, `permission_changed`, `synced` |
| auditable_type | string | no | model alias, for example `mother` |
| auditable_id | bigint | no | |
| old_values | json | no | changed fields only; sensitive fields stored as `"[encrypted]"`, never the value |
| new_values | json | no | same rule |
| ip_address | string 45 | no | |
| user_agent | string 255 | no | |
| channel | enum `AuditChannel` | yes | `web`, `api`, `system`, `cli` |
| created_at | datetime | yes | no `updated_at`; rows are never updated or deleted |

Rules:
- Trait `Auditable` on models writes `created`, `updated`, `deleted`, `restored` automatically.
- `viewed` is written by the controller or API endpoint that shows one mother or baby record (modules 4, 5, 9, 10).
- No screen, API or code path updates or deletes audit rows. DECIDED (privacy rule).
- Index on (`auditable_type`, `auditable_id`), `user_id`, `created_at`.
- Viewer screen for super admins comes in module 9.

## 13. Notifications (in-app)

- Create Laravel's `notifications` table now (database channel). Later modules send staff alerts with it (license expiry in module 3, high-risk and missed-visit alerts in modules 4 and 7).
- Mail channel: any Laravel mailer, chosen by `MAIL_MAILER` (technical choice, TC-06 closed). `log` on local, SMTP or an API mailer on staging and production. Mail never contains health data; it only says there is something to look at and links to the dashboard. SMS channel comes in module 8.

## 14. Admin layout (AdminLTE)

DECIDED 25 Dec 2026: the dashboard uses AdminLTE (free, Bootstrap based) with plain Blade. Build the layout once here; every later module plugs its screens into it.

- Install AdminLTE with npm (latest stable release at setup time; record the version in `package.json`) and build its CSS and JS with Vite. No CDN links in production.
- Create `resources/views/layouts/app.blade.php`: AdminLTE layout with top bar, left sidebar, page title area, content area and footer. Pages use `@extends('layouts.app')` and `@section('title')`, `@section('content')`.
- Partials in `resources/views/layouts/partials/`: `sidebar.blade.php` (menu, links wrapped in `@can`), `topbar.blade.php` (app name "Ummi Care", user name, language switch placeholder, logout), `flash.blade.php` (success and error messages from the session, as AdminLTE alerts), `breadcrumbs.blade.php`.
- Create `resources/views/layouts/guest.blade.php` for login, two-factor and password reset pages (AdminLTE login page style).
- Sidebar for now: Dashboard (home), and an empty "Settings" group that module 02 fills.
- Brand colours and logo: managed in settings (module 02 section 7, `branding.*` keys, DECIDED 25 Dec 2026). In module 01, define the colours as CSS variables with AdminLTE defaults in `resources/css/app.css`, and show the app name as text. Module 02 makes the layout read the logo and colours from settings.
- Shared Blade components in `resources/views/components/`: `x-card`, `x-table` (with empty state and pagination), `x-form.input`, `x-form.select`, `x-button`, `x-confirm-delete`. Later modules use these instead of writing raw markup each time.
- Works on a laptop and a tablet screen (sidebar collapses on small screens).

## Acceptance criteria

- [ ] Fresh clone + `composer install` + `.env` from example + `php artisan migrate --seed` runs with no errors.
- [ ] `php artisan test` runs and passes (at least one smoke test hitting `/up`).
- [ ] Pint passes on the whole codebase.
- [ ] CI runs Pint and tests on push and fails the build on a failing test.
- [ ] `config('app.timezone')` is `UTC` and the display helper formats a known UTC time correctly in `Africa/Juba`.
- [ ] `Phone::normalise('0912345678')` returns a `+211...` E.164 string; an invalid number returns null.
- [ ] `BlindIndex::hash` returns the same output for the same input and a different output for a different key.
- [ ] A model using `HasUuid` keeps a given uuid and generates one when empty.
- [ ] Files saved to the `private` disk are not reachable by a public URL.
- [ ] `php artisan backup:run` creates an encrypted archive on staging.
- [ ] `php artisan app:health` prints all five checks.
- [ ] `SuperAdminSeeder` creates one super admin from `.env`; a short password makes it fail.
- [ ] The super admin can log in to the dashboard with email or phone; an inactive user cannot.
- [ ] Six failed logins lock the account for 15 minutes and write `login_failed` audit rows.
- [ ] A `super_admin` without two-factor set up is sent to the setup screen after login; after setup, login asks for a code; a recovery code works once.
- [ ] With `MAIL_MAILER=log`, a password-reset mail is written to the log and the app does not fail.
- [ ] `php artisan backup:run` on staging writes the archive to both the local backup disk and `backup_offsite`.
- [ ] Creating, updating and deleting a test model with `Auditable` writes three audit rows with the right old and new values.
- [ ] A field cast as `encrypted` appears in the audit row as `"[encrypted]"`, never its value.
- [ ] There is no route, policy or method that updates or deletes an audit row (test asserts update and delete throw).
- [ ] After login, the dashboard home page renders inside the AdminLTE layout with sidebar and top bar; the login page uses the guest layout.
- [ ] A sidebar link wrapped in `@can` is hidden from a user without that permission (feature test).
- [ ] `npm run build` succeeds and the page loads AdminLTE assets from the Vite build, not a CDN.

## Out of scope

- Settings and master data (module 2), staff profiles and roles other than `super_admin` (module 3).
- Flutter project.
- SMS provider integration (module 8).

## Decisions and open items for this module

Decided defaults: TC-04 hosting, TC-06 mail (technical choice), TC-07 off-site backups, TC-08 two-factor login. Still open: TC-40 legal check (only whether data must stay in South Sudan).
