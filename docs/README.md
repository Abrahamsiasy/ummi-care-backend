# Ummi Care: Mother and Baby Follow-up System (South Sudan)

Build specification for AI coding agents and developers. Start here.
Last updated: 24 Dec 2026 (open questions settled with defaults; mother to midwife assignments added).

## Project name

**Ummi Care** is the chosen name (DECIDED 24 Dec 2026, replaces MamaLink). Use it everywhere: code, app name, dashboard title, repository names.

- Display name: `Ummi Care`
- Code/slug form: `ummi-care` (repos), `ummicare` (identifiers, package names)

| Name | Meaning | Suggested domain |
|------|---------|------------------|
| **Ummi Care (chosen)** | "Ummi" is Arabic for "my mother". Juba Arabic is widely spoken in South Sudan, so the name is familiar to mothers and midwives. | ummicare.org, ummicare.app or ummicare.health |
| MamaLink (considered, dropped) | Links mothers to midwives and clinics. | mamalink.app |
| MamaCare (considered) | Care for mothers. | mamacare.app |
| Mama na Mtoto (considered, too long) | Swahili for "mother and child". | mamanamtoto.org |

Domains are suggestions only; availability has not been checked.

## Repository and GitHub setup

DECIDED 24 Dec 2026. Abi sets this up himself; agents write no code for this step.

| Repository | What it holds | Visibility |
|------------|---------------|------------|
| `ummi-care-backend` | Laravel backend and Blade dashboard, plus this spec in `docs/` | Private |
| `ummi-care-app` | Flutter app (mother and midwife logins) | Private |

- Two separate repos, because the backend and the app build and deploy differently.
- `docs/` in `ummi-care-backend` holds the current spec files only (this README, CONVENTIONS, TO-CONFIRM, `modules/`, `project/`). No OLD copies.
- On each repo: protect the `main` branch, and do day-to-day work on a `develop` branch. Feature branches come off `develop` (see [module 01](modules/01-project-setup.md#1-repository)).

## 1. What we are building

Ummi Care is a system that helps pregnant mothers and newborns in South Sudan get their checkups and vaccines on time.

- Midwives register mothers and babies and record every visit in a mobile app that works offline.
- The system builds each mother's and baby's care schedule automatically.
- Mothers get SMS reminders and weekly health tips on any phone.
- Supervisors, admins and partners use a web dashboard to see who is due, who missed a visit and who is high risk.
- A mother can be assigned to several midwives. Each midwife sees only the mothers assigned to her; a clinic supervisor sees every mother at her clinic (DECIDED 24 Dec 2026).

Background for humans (problem, users, team, pilot, funding): see [project/overview.md](project/overview.md). Business model: mothers never pay; organisations pay. Prices are still to be decided. See [project/business-model.md](project/business-model.md).

## 2. Goal and deliverables

Goal: a working pilot in one area with our midwives, then a system health partners can roll out more widely.

Deliverables (this spec covers 1 to 4):

1. Laravel backend: staff, locations, mother and baby health records, schedule engine, visits, SMS
2. Web dashboard for admins, supervisors and partners
3. REST API with offline sync for the Flutter app
4. SMS reminders and weekly tips
5. Flutter app (mother and midwife logins), spec to be written after module 10
6. USSD menu, spec to be written later
7. Physiotherapy follow-up for war injuries, later phase, not in this spec

## 3. Decided stack

| Part | Choice | Status |
|------|--------|--------|
| Backend and dashboard | Laravel (PHP) | DECIDED |
| Database | MySQL 8 or MariaDB 10.11+ | DECIDED |
| API | REST, JSON, versioned `/api/v1` | DECIDED |
| Jobs | Laravel scheduler + queue | DECIDED |
| SMS / USSD | Behind an `SmsGateway` contract and a Laravel notification channel; provider picked by `SMS_DRIVER` config at deploy time; `log` and `fake` drivers for development ([module 08](modules/08-sms-reminders.md), section 1) | DECIDED (technical choice) |
| Mobile | One Flutter app, mother and midwife logins, midwife side offline with sync | DECIDED |
| Hosting | VPS, Nginx, Cloudflare | DECIDED |
| Dashboard UI framework | Plain Laravel Blade views and controllers. No Filament, no Livewire. | DECIDED 24 Dec 2026 (TC-02) |
| Admin theme and layout | AdminLTE (free, Bootstrap based), installed with npm and built with Vite. One base Blade layout with sidebar, top bar and content area; every dashboard screen extends it. | DECIDED 25 Dec 2026 (TC-02) |

## 4. Build order

Build one module at a time, in this order. Do not start a module until the modules it depends on pass their acceptance criteria. Settings come before staff because every staff member is linked to an area and a clinic.

| # | Module | File | Depends on |
|---|--------|------|------------|
| 1 | Project setup, admin login, audit log | [modules/01-project-setup.md](modules/01-project-setup.md) | - |
| 2 | Settings and master data: areas, clinics, roles and permissions, languages, consent texts, lookup lists, schedule templates, SMS templates and tips, system settings | [modules/02-settings-and-master-data.md](modules/02-settings-and-master-data.md) | 1 |
| 3 | Users and staff: accounts, roles, profiles, documents and licenses, area and clinic assignments | [modules/03-users-and-staff.md](modules/03-users-and-staff.md) | 2 |
| 4 | Mother registration and health record | [modules/04-mother-registration.md](modules/04-mother-registration.md) | 2, 3 |
| 5 | Birth, delivery and baby records | [modules/05-baby-records.md](modules/05-baby-records.md) | 4 |
| 6 | Care schedule engine | [modules/06-care-schedule-engine.md](modules/06-care-schedule-engine.md) | 2, 4, 5 |
| 7 | Visit recording, referrals, missed-visit follow-up | [modules/07-visit-recording.md](modules/07-visit-recording.md) | 6 |
| 8 | SMS sending: reminders, missed-visit messages, weekly tips | [modules/08-sms-reminders.md](modules/08-sms-reminders.md) | 2, 6, 7 |
| 9 | Dashboard and reports | [modules/09-dashboard.md](modules/09-dashboard.md) | 7, 8 |
| 10 | API and offline sync for the Flutter app | [modules/10-api-and-sync.md](modules/10-api-and-sync.md) | 2 to 7 |

## 5. How an agent should use these files

1. Read this README, then [CONVENTIONS.md](CONVENTIONS.md). The conventions apply to every module.
2. Open only the module you are building. Each module file is complete for that module: tables, columns, enums, relationships, roles, rules, screens, endpoints and acceptance criteria.
3. Check [TO-CONFIRM.md](TO-CONFIRM.md) for any TC item the module names.
   - Almost every item is now DECIDED (often a default that an admin can change in settings). Build it as the module says.
   - The five open items (TC-37 to TC-41) do not block building. Build the way the item's "Build meanwhile" line says, never as a hard-coded value.
   - Clinical values (schedules, vaccines, thresholds) come only from the seeds in module 2, which cite their sources. Never add a clinical rule, schedule or threshold that is not in the spec. Ask.
4. Write tests for every acceptance criterion. A module is done when all its acceptance criteria pass.
5. Each table is defined once, in the module that creates it. Later modules only add columns where they say so.
6. If something is missing or contradicts another file, stop and raise it. Do not guess.
7. Modules 1 to 7 are written at full detail. Modules 8 to 10 are shorter; where they leave a gap, follow the conventions and the earlier modules' patterns, and raise anything that changes data or rules.
8. Put this whole folder in the code repository at `docs/` in `ummi-care-backend` (module 1) so every agent session can read it.

## 6. Status tags used in every file

- **DECIDED**: agreed by the project owner. Build it as written.
- **DECIDED default**: settled with a safe, privacy-first default so building can go on. Build it as written; it is usually a setting or an editable list that an admin or the clinical lead can change later without code.
- **DEFAULT**: a proposed technical choice. Use it unless the team changes it.
- **TO CONFIRM (TC-xx)**: still open (only TC-37 to TC-41). Follow the "Build meanwhile" note in [TO-CONFIRM.md](TO-CONFIRM.md).

## 7. Table to module map

| Table | Module |
|-------|--------|
| users (base), audit_logs, roles/permissions package tables, notifications | 1 |
| areas, facilities, facility_services, partner_organizations, languages, consent_texts, system_settings, all lookup tables (condition_types, complication_types, medication_catalog, allergy_types, vaccines, danger_signs, lab_test_types, risk_factors, referral_reasons, missed_visit_reasons, staff_document_types, staff_cadres), illness_types, facility_types, service_types, partner_organization_areas, schedule_templates, schedule_template_items, message_templates, weekly_tips | 2 |
| staff_profiles, staff_documents, staff_assignments (and new columns on users) | 3 |
| mothers, mother_midwife_assignments, consents, obstetric_histories, pregnancies, health_conditions, allergies, medications, complications, vaccinations, mother_risk_factors, mother_transfers, number_sequences | 4 |
| deliveries, babies, growth_measurements, growth_standards (WHO reference tables), illnesses | 5 |
| schedule_items | 6 |
| visits, anc_details, pnc_details, baby_checkup_details, lab_results, visit_danger_signs, missed_visit_followups, referrals | 7 |
| sms_messages, sms_delivery_receipts, sms_inbound_messages | 8 |
| report_exports | 9 |
| devices, sync_mutations, sync_conflicts, personal_access_tokens | 10 |

## 8. Project files (not for building)

| File | What's inside |
|------|---------------|
| [project/overview.md](project/overview.md) | Problem, solution, users |
| [project/team.md](project/team.md) | Team and skills |
| [project/pilot-and-funding.md](project/pilot-and-funding.md) | Pilot plan and Tony Elumelu Foundation application |
| [project/business-model.md](project/business-model.md) | Who pays, what they get, income lines. Prices still to be decided |
| [project/sops.md](project/sops.md) | SOPs to write for midwives and staff |
