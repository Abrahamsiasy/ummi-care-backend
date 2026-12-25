# Module 2: Settings and Master Data

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Build everything an admin must set up before staff, mothers and babies can be added: areas, clinics (health facilities), partner organisations, roles and permissions, languages, consent texts, system settings, clinical lookup lists, care schedule templates, and SMS templates and weekly tips.

Later modules read these settings. They never hard-code a value that lives here.

## Depends on

Module 1 (admin login, audit log, roles package).

## Sections

1. Areas
2. Clinics (health facilities)
3. Partner organisations
4. Roles and permissions
5. Languages
6. Consent texts
7. System settings
8. Lookup lists (clinical and admin)
9. Care schedule templates
10. SMS templates and weekly tips
11. CSV import for areas and clinics
12. Screens
13. Acceptance criteria

All tables in this module use timestamps, `created_by`, `updated_by` and the `Auditable` trait. None of them need `uuid` (they are created on the dashboard only and sent to phones by sync in module 10).

---

## 1. Areas

Areas form a tree. South Sudan uses State > County > Payam > Boma. A village level is allowed under Boma.

Enum `AreaLevel` (in order): `state`, `county`, `payam`, `boma`, `village`.

Which levels are used: DECIDED default (TC-09), setting `areas.enabled_levels` (section 7), DEFAULT `["state","county","payam","boma"]`. An admin can add `village` or drop `boma` in settings. The real pilot areas are entered by an admin on the Areas screen or by CSV import (section 11); they are not in the code (TC-39). Local and staging get clearly labelled sample areas from `SampleLocationsSeeder` (Conventions 5c).

Table `areas`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| parent_id | FK areas, nullable | depends | null only for the top enabled level |
| level | enum AreaLevel | yes | must be an enabled level |
| name | string 150 | yes | unique among siblings (same parent) |
| code | string 30 | no | unique if given, for example official code |
| latitude | decimal(10,7) | no | |
| longitude | decimal(10,7) | no | |
| is_active | bool | yes | default true |
| sort_order | int | yes | default 0 |
| deleted_at | datetime | no | soft delete |

Rules:
- The parent's level must be the nearest enabled level above the child's level. Example: with levels state, county, payam, boma, a payam's parent must be a county.
- An area cannot be deleted if it has child areas, clinics, staff assignments or mothers. It can be deactivated.
- Deactivating an area hides it from new selections but keeps old records linked.
- Moving an area to a new parent is allowed only for admins and is audited.
- Helper `Area::descendantIds()` returns the ids of the area and all areas below it. Used for data scoping in module 3. Cache it and clear the cache when areas change.

## 2. Clinics (health facilities)

Table `facility_types` (lookup, see section 8 for common lookup columns). DECIDED default seed (TC-10), editable by an admin: hospital, primary health care centre (PHCC), primary health care unit (PHCU), private clinic, mobile or outreach site, other. These follow the usual tiers of South Sudan's public health system.

Table `service_types` (lookup). DECIDED default seed (TC-10), editable: antenatal care, delivery, postnatal care, immunisation, emergency obstetric care, laboratory, family planning, physiotherapy.

Real pilot clinics are entered by an admin on the Clinics screen or by CSV import (section 11), TC-39. `SampleLocationsSeeder` (local and staging only) creates three sample clinics named `SAMPLE - Clinic A/B/C` with codes `SMPA01`, `SMPB01`, `SMPC01` under the sample areas.

Table `facilities`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| name | string 150 | yes | |
| code | string 30 | yes | unique; used in the mother ID number (section 7) |
| facility_type_id | FK facility_types | yes | |
| area_id | FK areas | yes | should be the lowest enabled level; warn if not |
| ownership | enum FacilityOwnership | yes | `government`, `ngo`, `faith_based`, `private`, `other` (DECIDED default, TC-10) |
| partner_organization_id | FK partner_organizations, nullable | no | supporting partner |
| address | string 255 | no | |
| latitude | decimal(10,7) | no | |
| longitude | decimal(10,7) | no | |
| phone | string 20 | no | E.164 |
| email | string 150 | no | |
| in_charge_name | string 150 | no | |
| operating_hours | string 255 | no | free text |
| is_referral_facility | bool | yes | default false; offered first as a referral target in module 7 |
| status | enum FacilityStatus | yes | `active`, `inactive`, `closed`; default `active` |
| notes | text | no | |
| deleted_at | datetime | no | |

Table `facility_services` (pivot): `facility_id`, `service_type_id`, unique pair.

Rules:
- Only `active` clinics appear in pick lists (registration, assignments, referrals).
- A clinic with staff, mothers, visits or referrals cannot be deleted, only set `inactive` or `closed`.
- Changing a clinic's `code` is not allowed once any mother ID uses it.

## 3. Partner organisations

Partners are NGOs, agencies and funders who may see summary reports (module 9).

Table `partner_organizations`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| name | string 150 | yes | unique |
| type | enum PartnerType | yes | `ngo`, `government`, `un_agency`, `donor`, `private`, `other` |
| contact_name | string 150 | no | |
| contact_email | string 150 | no | |
| contact_phone | string 20 | no | |
| country | char(2) | no | ISO code |
| status | enum | yes | `active`, `inactive` |
| notes | text | no | |

Table `partner_organization_areas` (pivot): which areas a partner may see reports for. Empty = no access. DECIDED default (TC-17): partners are limited to the areas listed here and see aggregate numbers only (module 9).

## 4. Roles and permissions

Role names are fixed in code (enum `RoleName`). Admins can change which permissions a role has, except `super_admin` (always everything) and `mother` (fixed).

Enum `RoleName`:

| Role | Who | Status |
|------|-----|--------|
| `super_admin` | system owner (Abi's team) | DECIDED |
| `admin` | project admin | DECIDED |
| `clinical_lead` | medical lead who approves clinical lists, schedules and message content | DECIDED default (TC-11); someone must approve clinical content |
| `supervisor` | clinic supervisor or manager; supervises midwives at one or more clinics, or across one or more areas; sees every mother there | DECIDED |
| `midwife` | registers mothers, records visits; sees only the mothers assigned to her (module 4) | DECIDED 24 Dec 2026 |
| `data_clerk` | enters paper records at a clinic; no restricted health data | DECIDED default, optional (TC-11): seeded, only used if a clinic needs it |
| `partner_viewer` | partner organisation staff, summary reports only | DECIDED (partner role) |
| `mother` | mother using the app | DECIDED |

Permissions (seeded by `PermissionSeeder`; names are stable strings):

| Group | Permissions |
|-------|-------------|
| Settings | `settings.manage`, `areas.manage`, `facilities.manage`, `partners.manage`, `roles.manage`, `languages.manage` |
| Lookups | `lookups.manage`, `lookups.approve_clinical` |
| Schedules | `schedule_templates.manage`, `schedule_templates.approve` |
| Messages | `message_templates.manage`, `message_templates.approve`, `messages.view_log` |
| Users | `users.view`, `users.manage`, `staff_documents.manage`, `staff_documents.verify` |
| Mothers and babies | `mothers.view`, `mothers.create`, `mothers.update`, `mothers.delete`, `mothers.transfer`, `mothers.assign`, `babies.view`, `babies.create`, `babies.update` |
| Health | `health.view_sensitive`, `health.record` |
| Visits | `visits.view`, `visits.record`, `visits.amend_locked`, `referrals.manage`, `followups.record` |
| Reports | `reports.view_identifiable`, `reports.view_aggregate`, `reports.export` |
| Sync | `sync_conflicts.resolve` |
| Audit | `audit.view` |

DECIDED default role matrix (TC-11), ✓ = has permission. Built on least privilege: each role gets only what its work needs. An admin can change it on the Roles screen; every change is audited.

| Permission group | admin | clinical_lead | supervisor | midwife | data_clerk | partner_viewer | mother |
|------------------|-------|---------------|-----------|---------|-----------|----------------|--------|
| Settings (all) | ✓ | | | | | | |
| `lookups.manage` | ✓ | ✓ | | | | | |
| `lookups.approve_clinical` | | ✓ | | | | | |
| `schedule_templates.manage` | ✓ | ✓ | | | | | |
| `schedule_templates.approve` | | ✓ | | | | | |
| `message_templates.manage` | ✓ | ✓ | | | | | |
| `message_templates.approve` | | ✓ | | | | | |
| `messages.view_log` | ✓ | | ✓ | | | | |
| `users.view` | ✓ | | ✓ | | | | |
| `users.manage`, `staff_documents.manage` | ✓ | | | | | | |
| `staff_documents.verify` | ✓ | | ✓ | | | | |
| `mothers.view`, `babies.view`, `visits.view` | ✓ | ✓ | ✓ | ✓ | ✓ | | |
| `mothers.create/update`, `babies.create/update` | ✓ | | ✓ | ✓ | ✓ | | |
| `mothers.delete` | ✓ | | | | | | |
| `mothers.transfer` | ✓ | | ✓ | | | | |
| `mothers.assign` (add or end midwife assignments, module 4) | ✓ | | ✓ | | | | |
| `health.view_sensitive` | | ✓ | ✓ | ✓ | | | |
| `health.record`, `visits.record`, `followups.record`, `referrals.manage` | | | ✓ | ✓ | ✓ | | |
| `visits.amend_locked` | | ✓ | ✓ | | | | |
| `reports.view_identifiable` | ✓ | ✓ | ✓ | | | | |
| `reports.view_aggregate` | ✓ | ✓ | ✓ | | | ✓ | |
| `reports.export` | ✓ | ✓ | ✓ | | | ✓ (aggregate only) | |
| `sync_conflicts.resolve` | ✓ | | ✓ | | | | |
| `audit.view` | ✓ | | | | | | |

Notes:
- Admin does not get `health.view_sensitive`, so technical staff do not see HIV status and similar fields. DECIDED default (TC-11).
- One role per user (DECIDED default, TC-11). Someone who is both a midwife and a supervisor gets the `supervisor` role, which already covers recording visits.
- `data_clerk` does not get `health.view_sensitive` and cannot see restricted rows.
- Mother permissions are handled in module 10 (she sees only her own record).
- Scope (which mothers a user can see) is set by assignments, not by permissions: clinic and area assignments in module 3, and mother to midwife assignments in module 4. A midwife sees only her assigned mothers; a supervisor sees every mother at her clinics or areas.
- Every change to a role's permissions writes a `permission_changed` audit row.

## 5. Languages

Table `languages`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| code | string 10 | yes | unique, for example `en` |
| name | string 60 | yes | English name |
| native_name | string 60 | no | |
| is_rtl | bool | yes | default false |
| sms_encoding | enum | yes | `gsm7` or `ucs2`; decides SMS length limits (160 or 70 characters per part) |
| ui_enabled | bool | yes | can be chosen as interface language |
| sms_enabled | bool | yes | can be chosen for a mother's messages |
| is_active | bool | yes | |

Seed: `en` English, `gsm7`, ui and sms enabled. Also seed `pga` Juba Arabic (written in Latin letters, `gsm7`) with ui and sms disabled, so translators can start. DECIDED default (TC-03): an admin adds and enables languages here; translators are people the clinical lead names; SMS in a language only once its templates are approved. This table replaces the `config/languages.php` placeholder from module 1.

Rule: a language cannot be enabled for SMS until every active message template key (section 10) has an approved text in that language. The screen shows which are missing.

## 6. Consent texts

The words read to or shown to a mother when asking consent. Module 4 records which version she agreed to.

Enum `ConsentType`: `data_storage` (store her and her baby's health data), `sms` (receive SMS), `data_sharing` (share identifiable data with named partners), `photo` (store a photo).

Table `consent_texts`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| consent_type | enum ConsentType | yes | |
| language_code | string 10, FK languages.code | yes | |
| version | int | yes | starts at 1 per type and language |
| body | text | yes | |
| status | enum | yes | `draft`, `approved`, `retired` |
| approved_by | FK users, nullable | no | |
| approved_at | datetime | no | |

Rules:
- One `approved` text per type and language. Approving a new version retires the old one.
- Approved texts cannot be edited. Edit by creating a new version.
- Wording: DECIDED default (TC-12). Seed English plain-language texts (status `draft`) that cover, for each type: what is collected, why, who can see it (her midwives and their supervisors at her clinic, and the medical lead), that partners only see totals without names, how long it is kept (until she asks to stop and the record is anonymised, module 4), that saying no does not stop her getting care at the clinic, and that she can change her mind at any time by telling her midwife. Each text stays under 120 words so it can be read aloud. The clinical lead reviews and approves them before the pilot (TC-37); translations are added per language.

## 7. System settings

Table `system_settings`: `id`, `key` (string 100, unique), `value` (json), `type` (enum: `int`, `string`, `bool`, `time`, `list`, `json`), `group` (string 50), `description` (string 255), `updated_by`, timestamps.

Service `Settings::get('key')` reads from cache; saving clears the cache. Code must use this service, never read the table directly.

Seeded keys (later modules read these):

| Key | Default | Used in | Status |
|-----|---------|---------|--------|
| `areas.enabled_levels` | `["state","county","payam","boma"]` | 2, 3 | DECIDED default (TC-09) |
| `mothers.id_format` | `{FACILITY_CODE}-{YY}-{SEQ5}` | 4 | DECIDED default (TC-13) |
| `auth.two_factor_required_roles` | `["super_admin","admin","clinical_lead"]` | 1 | DECIDED default (TC-08) |
| `mothers.min_age_years` / `mothers.max_age_years` | 10 / 60 | 4 (plausibility check only, not clinical) | DEFAULT |
| `pregnancy.edd_days_from_lmp` | 280 | 4 | DEFAULT (standard Naegele rule) |
| `pregnancy.max_gestation_weeks` | 45 | 4, 6 | DEFAULT plausibility limit |
| `schedule.allow_draft_templates` | true on local/staging, false on production | 6 | DEFAULT |
| `visits.edit_lock_hours` | 48 | 7 | DECIDED default (TC-15) |
| `sms.reminder_days_before` | `[2]` | 8 | DECIDED default (TC-14) |
| `sms.missed_visit_after_days` | 1 | 8 | DECIDED default (TC-14) |
| `sms.send_window_start` / `sms.send_window_end` | `08:00` / `19:00` | 8 | DECIDED default (TC-14) |
| `sms.weekly_tip_day` | `monday` | 8 | DEFAULT |
| `sms.max_per_mother_per_day` | 2 | 8 | DEFAULT |
| `sms.enabled` | false | 8 | DEFAULT (turned on when the provider is ready) |
| `staff_documents.expiry_alert_days` | `[60,30,7]` | 3 | DECIDED default (TC-16) |
| `staff.allow_self_upload` | true | 3 | DECIDED default (TC-16); self-uploads start as `pending` |
| `staff.block_on_invalid_licence` | false | 3 | DECIDED default (TC-24): warn and notify, do not block |
| `reports.small_number_suppression` | 5 | 9 | DECIDED default (TC-17) |
| `reports.partner_sees_restricted_counts` | false | 9 | DECIDED default (TC-17) |
| `sync.max_batch_size` | 200 | 10 | DEFAULT |
| `mother_app.login_method` | `phone_pin` | 10 | DECIDED default (TC-23) |
| `mother_app.enabled` | false | 10 | DECIDED default (TC-23); switched on when the mother side of the app is ready |
| `alerts.*` (bp, temperature, pulse, fetal heart rate, baby temperature and breathing; full list in module 7 section 5) | WHO-based values where confirmed, `null` for the rest (module 7 section 5) | 7 | DECIDED default (TC-32) |
| `alerts.sms_supervisors_on_emergency` | true | 7, 8 | DECIDED default (TC-32); only sends when `sms.enabled` is true |
| `followup.max_attempts` | 3 | 7 | DECIDED default (TC-33) |
| `followup.due_days` | `{"emergency":0,"urgent":1,"routine":7}` | 7 | DECIDED default (TC-33) |
| `sms.fallback_to_english` | true | 8 | DECIDED default (TC-03): an English reminder is better than none |
| `sms.tips_pregnancy_from_week` / `sms.tips_baby_to_week` | 12 / 52 | 8 | DECIDED default (TC-22) |
| `schedule.pnc_after_early_loss` | true | 6 | DECIDED default (TC-21) |
| `privacy.withdrawn_review_days` | 30 | 4 | DECIDED default (TC-28) |
| `api.min_app_version` | `1.0.0` | 10 | DEFAULT |
| `api.token_days` | 30 | 10 | DEFAULT |
| `clinical.preterm_weeks` | 37 | 5 | DECIDED default (TC-19), WHO definition (section 8) |
| `clinical.low_birth_weight_g` | 2500 | 5 | DECIDED default (TC-19), WHO definition (section 8) |
| `clinical.birth_count_min_weeks` | 28 | 4, 5 | DECIDED default (TC-19) |
| `clinical.muac_from_months` | 6 | 5 | DECIDED default (TC-19) |
| `growth.weight_drop_after_days` | 14 | 5 | DECIDED default (TC-30) |
| `branding.app_name` | `Ummi Care` | 1 (layout), 10 | DECIDED 25 Dec 2026 |
| `branding.logo_path` | `null` (AdminLTE default, app name as text) | 1 (layout) | DECIDED 25 Dec 2026 |
| `branding.favicon_path` | `null` | 1 (layout) | DECIDED 25 Dec 2026 |
| `branding.primary_color` | AdminLTE default primary (hex) | 1 (layout) | DECIDED 25 Dec 2026 |
| `branding.sidebar_color` | AdminLTE default dark sidebar (hex) | 1 (layout) | DECIDED 25 Dec 2026 |

Branding (DECIDED 25 Dec 2026, Abi: logo and colours are managed in settings, not hard-coded):
- Settings screen group "Branding": upload logo and favicon, pick primary and sidebar colours with a colour picker, edit app name, and a "Reset to default" button.
- Logo and favicon: PNG, JPG, SVG or ICO, max 1 MB, stored on the `public` disk under `branding/` (not the private disk, because the login page shows them before login). SVG uploads are sanitised to strip scripts. Replacing a file deletes the old one.
- Colours: valid hex only (`#RRGGBB`). Warn, but allow, when text on the primary colour fails WCAG AA contrast.
- The AdminLTE layout (module 01 section 14) reads these through `Settings::get()` and prints the colours as CSS variables in the page head, so no rebuild is needed after a change. Branding values are cached like all settings.

Only users with `settings.manage` can change settings. Each change is audited.

## 8. Lookup lists

All lookup tables share these columns:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| code | string 50 | yes | unique, lower_snake_case, never changes after creation |
| name | string 150 | yes | English name |
| name_translations | json | no | `{ "xx": "..." }` per language code |
| description | text | no | |
| is_active | bool | yes | default true |
| is_draft | bool | yes | default true for clinical lists |
| sort_order | int | yes | default 0 |
| approved_by | FK users, nullable | no | clinical lists only |
| approved_at | datetime | no | |

Rules for all lookups:
- A value used by any record cannot be deleted, only deactivated. Inactive values do not appear in new pick lists but still display on old records.
- `code` is unique and cannot be edited after creation.
- Clinical lists (marked "clinical" below) can be approved by a user with `lookups.approve_clinical`. Approving sets `is_draft = false`, `approved_by`, `approved_at`. Editing an approved value's `name` sets `is_draft` back to true.
- While any clinical list has draft values, the dashboard shows a banner "Clinical lists not yet approved" to admins and the clinical lead. DEFAULT: draft values are still usable (not blocked).
- DECIDED default (TC-19): the lists below are the seeded defaults and are used as they are. They stay marked `is_draft` until the clinical lead approves each list in settings before the pilot (TC-37). The lead and midwives can add, rename or deactivate values at any time; no code change is needed.
- Clinical thresholds used by the code (DECIDED default, TC-19, each a system setting so the lead can change it):
  - Preterm: born before 37 completed weeks. Setting `clinical.preterm_weeks = 37`. Source: WHO preterm birth fact sheet, https://www.who.int/news-room/fact-sheets/detail/preterm-birth
  - Low birth weight: under 2500 g. Setting `clinical.low_birth_weight_g = 2500`. Source: WHO NLiS, https://www.who.int/data/nutrition/nlis/info/low-birth-weight
  - A previous birth counts in `previous_births_count` when it was at 28 weeks or later, alive or not. Setting `clinical.birth_count_min_weeks = 28`.
  - MUAC is recorded from 6 months of age (setting `clinical.muac_from_months = 6`).

Extra columns and draft seeds per list:

| Table | Clinical | Extra columns | Default seed (DECIDED default, TC-19 unless noted) |
|-------|----------|---------------|------------|
| `condition_types` | yes | `category` enum (`chronic`, `infection`, `mental_health`, `disability_injury`, `congenital`, `other`), `applies_to` enum (`mother`, `baby`, `both`), `is_sensitive` bool | high blood pressure, diabetes, heart disease, asthma, epilepsy, sickle cell disease, HIV (sensitive), syphilis (sensitive), hepatitis B (sensitive), tuberculosis, malaria (history), anaemia, disability, war injury, mental health concern (sensitive), congenital condition (baby), other |
| `complication_types` | yes | `applies_to` enum (`pregnancy`, `delivery`, `postnatal_mother`, `baby`), `default_severity` enum (`mild`, `moderate`, `severe`) | pre-eclampsia or high blood pressure, bleeding in pregnancy, severe anaemia, infection or fever, gestational diabetes, reduced baby movement, early labour, breech position, prolonged labour, heavy bleeding after birth, retained placenta, low birth weight, birth asphyxia, newborn infection, newborn jaundice, other |
| `medication_catalog` | yes | `generic_name` string, `form` enum (`tablet`, `capsule`, `syrup`, `injection`, `drops`, `other`), `category` enum (`supplement`, `antimalarial`, `antiretroviral`, `antibiotic`, `antihypertensive`, `analgesic`, `traditional_herbal`, `other`), `default_dose_text` string, `is_sensitive` bool | iron and folic acid, malaria prevention, HIV treatment (sensitive), antibiotic (unspecified), blood pressure medicine, paracetamol, traditional or herbal remedy, other |
| `allergy_types` | yes | `category` enum (`medicine`, `food`, `environmental`, `other`) | penicillin, sulfa medicines, peanuts, other |
| `vaccines` | yes | `applies_to` enum (`mother`, `baby`), `total_doses` int, `first_dose_number` int (default 1; 0 for a birth dose), `route` string, `catch_up_max_age_months` int nullable (null = no limit) | see "Vaccines seed" below (TC-18) |
| `danger_signs` | yes | `applies_to` enum (`pregnancy`, `postnatal_mother`, `newborn`, `child`), `suggests_referral` bool, `urgency` enum (`routine`, `urgent`, `emergency`) | pregnancy: vaginal bleeding, convulsions, severe headache with blurred vision, fever, severe abdominal pain, fast or difficult breathing, baby moving less, water breaking early. Newborn: not feeding, convulsions, fast breathing, chest indrawing, fever, too cold, yellow skin or eyes, red or pus at umbilical cord |
| `lab_test_types` | yes | `result_type` enum (`positive_negative`, `numeric`, `select`, `text`), `unit` string, `options` json (for `select`), `is_sensitive` bool, `applies_to` enum (`mother`, `baby`, `both`) | haemoglobin (numeric, g/dL), urine protein (select: negative, trace, +, ++, +++), urine glucose (select), HIV test (sensitive), syphilis test (sensitive), hepatitis B test (sensitive), malaria rapid test, blood group (select: A+, A-, B+, B-, AB+, AB-, O+, O-) |
| `risk_factors` | yes | `rule_key` string nullable (see below), `rule_params` json, `makes_high_risk` bool | previous caesarean, previous stillbirth or newborn death, many previous births, very young mother, older mother, high blood pressure, diabetes, HIV positive, twins or more, previous heavy bleeding after birth, short gap since last birth |
| `illness_types` | yes | `applies_to` enum (`baby`, `child`), `suggests_referral` bool | fever, diarrhoea, pneumonia or cough with fast breathing, jaundice, malaria, skin infection, eye infection, other |
| `referral_reasons` | no | `applies_to` enum (`mother`, `baby`, `both`) | danger sign, complication, delivery planning, test needed, other |
| `missed_visit_reasons` | no | none | forgot, no transport, cost, sick, travelled, family did not allow, insecurity, moved away, other |
| `staff_cadres` | no | none | midwife, nurse, clinical officer, community health worker, physiotherapist, data clerk, other (DECIDED default, TC-16) |
| `staff_document_types` | no | `requires_number` bool, `requires_issuer` bool, `requires_issue_date` bool, `requires_expiry_date` bool, `required_for_cadres` json (list of cadre codes), `is_sensitive_number` bool | national ID or passport (number sensitive), professional licence or registration (expiry required, required for midwife and nurse), diploma or certificate, employment contract, CV (DECIDED default, TC-16) |
| `facility_types`, `service_types` | no | none | see section 2 |

Risk factor rules (used by module 4 to suggest high risk). `rule_key` values the code understands:

| rule_key | rule_params | Meaning |
|----------|-------------|---------|
| `age_below` | `{ "years": n }` | mother's age at registration below n |
| `age_above` | `{ "years": n }` | mother's age at registration above n |
| `previous_csections_at_least` | `{ "count": n }` | from obstetric history |
| `previous_stillbirths_or_neonatal_deaths_at_least` | `{ "count": n }` | from obstetric history |
| `parity_at_least` | `{ "count": n }` | from obstetric history |
| `birth_interval_months_below` | `{ "months": n }` | last delivery date to LMP |
| `has_condition` | `{ "condition_codes": [...] }` | active health condition |
| `multiple_pregnancy` | `{}` | fetuses_count > 1 |
| `null` | | manual only, chosen by the midwife |

Seeded `rule_params` (DECIDED default, TC-20; the clinical lead can change any of them in settings):

| Risk factor | rule_key | Seeded params | Source or reason |
|-------------|----------|---------------|------------------|
| previous caesarean | `previous_csections_at_least` | `{ "count": 1 }` | any history counts |
| previous stillbirth or newborn death | `previous_stillbirths_or_neonatal_deaths_at_least` | `{ "count": 1 }` | any history counts |
| short gap since last birth | `birth_interval_months_below` | `{ "months": 24 }` | WHO recommends at least 24 months after a live birth before the next pregnancy: https://rhsupplies.org/activities-resources/publications/report-of-a-who-technical-consultation-on-birth-spacing-geneva-switzerland-13-15-june-2005-7842 |
| twins or more | `multiple_pregnancy` | `{}` | always counts |
| high blood pressure, diabetes, HIV positive | `has_condition` | the matching condition codes | any active condition counts |
| very young mother | `age_below` | `null` | number not confirmed from an official source; set by the clinical lead (TC-37) |
| older mother | `age_above` | `null` | as above (TC-37) |
| many previous births | `parity_at_least` | `null` | as above (TC-37) |
| previous heavy bleeding after birth | `null` | | manual only |

A rule with `null` params does not fire. All seeded factors have `makes_high_risk = true`.

## 9. Care schedule templates

Templates say which visits and vaccines a mother or baby should get and when. Module 6 uses the approved template to create each person's dates.

Enum `ScheduleAppliesTo`: `pregnancy`, `postnatal_mother`, `baby`.
Enum `ScheduleEventType`: `anc_contact`, `delivery_due`, `pnc_contact`, `baby_checkup`, `vaccine_dose`, `other`.
Enum `ScheduleAnchor`: `lmp`, `edd`, `delivery_date`, `birth_date`.
Enum `ScheduleCondition`: `always`, `high_risk_only`, `not_high_risk`.

Table `schedule_templates`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| name | string 150 | yes | |
| applies_to | enum ScheduleAppliesTo | yes | |
| version | int | yes | per applies_to |
| status | enum | yes | `draft`, `approved`, `retired` |
| source_reference | string 255 | no | for example the national guideline name and year |
| description | text | no | |
| approved_by | FK users, nullable | no | must have `schedule_templates.approve` |
| approved_at | datetime | no | |

Table `schedule_template_items`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| schedule_template_id | FK | yes | |
| sequence | int | yes | order within template |
| label | string 150 | yes | for example "ANC contact 1" |
| label_translations | json | no | |
| event_type | enum ScheduleEventType | yes | |
| anchor | enum ScheduleAnchor | yes | `lmp`/`edd` for pregnancy, `delivery_date` for postnatal mother, `birth_date` for baby |
| offset_days | int | yes | may be negative (before the anchor) |
| window_before_days | int | yes | default 0; how early it counts as on time |
| window_after_days | int | yes | default 0; after this it is missed |
| vaccine_id | FK vaccines, nullable | depends | required when event_type is `vaccine_dose` |
| dose_number | int | no | required when event_type is `vaccine_dose` |
| condition | enum ScheduleCondition | yes | default `always` |
| send_reminder | bool | yes | default true |
| is_active | bool | yes | |

Rules:
- Only one `approved` template per `applies_to` at a time. Approving a new version retires the old one. What happens to schedules already created from the old version is defined in module 6.
- Approved and retired templates are read-only. To change one, use "Copy to new version", which creates a draft.
- An anchor must match `applies_to` (see table above). Saving fails otherwise.
- Preview: the template screen has a "Preview dates" box. Enter an LMP (or birth date) and see every item's due date and window. Used by the clinical lead to check.
- Production refuses to create schedules from a draft template unless `schedule.allow_draft_templates` is true (module 6).

Add column `offset_months` (int, default 0) to `schedule_template_items`: due date = anchor + `offset_months` calendar months + `offset_days` days (module 6). Use months for ages like 9 months, so dates do not drift.

Seeded templates (DECIDED default, TC-21 and TC-18). They are seeded with status `draft` and `source_reference` filled; the clinical lead approves them in settings before the pilot (TC-37). On local and staging, `schedule.allow_draft_templates = true` lets them be used straight away. Window lengths are technical defaults, editable.

Pregnancy, "Antenatal care, 8 contacts (WHO 2016)", anchor `lmp`. Source: WHO, New guidelines on antenatal care for a positive pregnancy experience (7 Nov 2016): first contact in the first 12 weeks, then at 20, 26, 30, 34, 36, 38 and 40 weeks. https://www.who.int/news/item/07-11-2016-new-guidelines-on-antenatal-care-for-a-positive-pregnancy-experience

| seq | label | offset | window before / after (days) |
|-----|-------|--------|------------------------------|
| 1 | ANC contact 1 | 84 days (12 weeks) | 84 / 14 (any time up to 12 weeks, late until 14 weeks) |
| 2 | ANC contact 2 | 140 days (20 weeks) | 7 / 7 |
| 3 | ANC contact 3 | 182 days (26 weeks) | 7 / 7 |
| 4 | ANC contact 4 | 210 days (30 weeks) | 7 / 7 |
| 5 | ANC contact 5 | 238 days (34 weeks) | 7 / 6 |
| 6 | ANC contact 6 | 252 days (36 weeks) | 6 / 6 |
| 7 | ANC contact 7 | 266 days (38 weeks) | 6 / 6 |
| 8 | ANC contact 8 | 280 days (40 weeks) | 6 / 7 |
| 9 | Expected delivery (`delivery_due`, anchor `edd`) | 0 | 0 / 0, `send_reminder = true` |

Postnatal mother, "Postnatal care (WHO 2022)", anchor `delivery_date`. Source: WHO, recommendations on maternal and newborn care for a positive postnatal experience (30 Mar 2022): first contact within 24 hours, then at 48 to 72 hours, between 7 and 14 days, and during week six. https://www.who.int/news/item/30-03-2022-who-urges-quality-care-for-women-and-newborns-in-critical-first-weeks-after-childbirth

| seq | label | offset_days | window before / after (days) |
|-----|-------|-------------|------------------------------|
| 1 | Postnatal check 1 (first 24 hours) | 0 | 0 / 1 |
| 2 | Postnatal check 2 (48 to 72 hours) | 2 | 0 / 1 |
| 3 | Postnatal check 3 (days 7 to 14) | 7 | 0 / 7 |
| 4 | Postnatal check 4 (week 6) | 35 | 0 / 6 |

Baby, "Newborn checks and routine immunisation (South Sudan)", anchor `birth_date`. Checkups: the same four contacts and windows as the postnatal mother template (WHO 2022, same source), event type `baby_checkup`. Vaccines: South Sudan routine schedule as far as it is confirmed from official sources:

| Vaccine and dose | offset | window before / after (days) | Source |
|------------------|--------|------------------------------|--------|
| BCG | birth (0 days) | 0 / 28 | [1] |
| OPV 0 | birth (0 days) | 0 / 14 | [1] |
| Penta 1 (DTP-HepB-Hib) and OPV 1 | 42 days (6 weeks) | 0 / 28 | [1] |
| Penta 2 and OPV 2 | 70 days (10 weeks) | 0 / 28 | [1] |
| Penta 3, OPV 3 and IPV 1 | 98 days (14 weeks) | 0 / 28 | [1] |
| Measles (MCV) 1 | 9 months | 0 / 30 | [1], [2] |
| Measles (MCV) 2 | 18 months | 0 / 30 | [2] |

Sources:
- [1] South Sudan routine immunisation schedule, Table 1 of the 2017 EPI Coverage Survey (Ministry of Health with UNICEF and WHO, published 2018): https://www.unicef.org/southsudan/media/1876/file/South-Sudan-2018-EPI-Coverage-Survey-2017.pdf
- [2] Ministry of Health, WHO and UNICEF joint press release on introducing the second measles dose, 14 Aug 2025 ("at nine (9) and eighteen (18) months"): https://www.unicef.org/southsudan/press-releases/south-sudan-introduces-second-dose-measles-containing-vaccine-mcv2
- WHO/UNICEF coverage estimates for South Sudan (revised 7 Jul 2026) show these were also introduced: a second IPV dose (2021), pneumococcal (PCV) and rotavirus (2025): https://data.unicef.org/wp-content/uploads/cp/immunisation/wuenic_ssd.pdf. Their ages are not confirmed from an official source, so they are seeded in `vaccines` but have no template items yet (TC-38).

Vaccines seed (`vaccines`): BCG (baby, 1 dose, intradermal), OPV (baby, 4 doses, `first_dose_number = 0`, oral), Penta DTP-HepB-Hib (baby, 3 doses, intramuscular), IPV (baby, 2 doses, intramuscular; dose 2 has no template item yet, TC-38), measles MCV (baby, 2 doses, subcutaneous), PCV and rotavirus (baby, `is_active = false` until TC-38 gives their ages), Td tetanus-diphtheria (mother, 5 doses, intramuscular; recorded through vaccinations, not scheduled until TC-38 confirms the schedule for pregnant women). Catch-up: `catch_up_max_age_months = 59` for every baby vaccine, matching South Sudan's catch-up for children under five (0 to 59 months), UNICEF, 2025: https://www.unicef.org/southsudan/press-releases/african-vaccination-week-2025-big-catch-and-vaccine-introduction-boost-south-sudans. Editable per vaccine.

## 10. SMS templates and weekly tips (content only)

Sending is module 8. This section stores the words.

Enum `MessageTemplateKey`: `registration_welcome`, `visit_reminder`, `vaccine_reminder`, `delivery_due_reminder`, `missed_visit`, `baby_welcome`, `opt_out_confirmation`, and a `_generic` version of each (for example `visit_reminder_generic`) with no name in it, used when the phone is shared (module 8).

Allowed placeholders: `{first_name}`, `{visit_label}`, `{visit_date}`, `{facility_name}`, `{midwife_name}`, `{midwife_phone}`, `{baby_name}`, `{project_phone}`. Any other `{...}` fails validation.

Table `message_templates`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| key | enum MessageTemplateKey | yes | |
| language_code | FK languages.code | yes | |
| body | text | yes | |
| version | int | yes | |
| status | enum | yes | `draft`, `approved`, `retired` |
| approved_by | FK users, nullable | no | needs `message_templates.approve` |
| approved_at | datetime | no | |

Table `weekly_tips`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| audience | enum TipAudience | yes | `pregnancy` (week of pregnancy) or `baby` (week of age) |
| week_number | int | yes | pregnancy 1 to 42, baby 0 to 104 |
| language_code | FK languages.code | yes | |
| body | text | yes | |
| source | string 255 | no | where the advice comes from |
| status | enum | yes | `draft`, `approved`, `retired` |
| approved_by | FK users, nullable | no | |
| approved_at | datetime | no | |

Rules:
- One `approved` text per (key, language) and per (audience, week_number, language).
- The editor shows character count and SMS parts: `gsm7` 160 for one part, 153 per part after; `ucs2` 70 and 67. Warn above 2 parts. Placeholders count as their longest expected value (DEFAULT 20 characters each).
- The editor shows a "Translation status" grid: rows are keys or weeks, columns are SMS languages, cells show approved, draft or missing.
- Privacy rule (DECIDED): message text must not name a condition, test or result. The approval screen shows this rule as a checkbox the approver must tick. Code also rejects a template containing any `condition_types.name` or `lab_test_types.name`.
- Message wording: DECIDED default (TC-22). Seed English drafts for every key and its `_generic` version, short and friendly, with no health details. Weekly tips: one per week from pregnancy week `sms.tips_pregnancy_from_week` (DEFAULT 12) to 40, and baby weeks 0 to `sms.tips_baby_to_week` (DEFAULT 52). Seed English drafts for pregnancy weeks 12 to 40 and baby weeks 0 to 6 drawn from the WHO antenatal and postnatal recommendations cited in section 9 (attendance at the next contact, danger signs to come in for, breastfeeding, keeping the baby warm, vaccines due); the rest are written later in the editor. Each tip has `source` filled. The clinical lead approves wording and names translators (TC-37). After a stillbirth, a miscarriage or a death, no welcome, tip or reminder is sent about that pregnancy or baby (module 5, module 8).

## 11. CSV import for areas and clinics

Admins set up the pilot by importing lists.

- Areas CSV columns: `level`, `name`, `code`, `parent_code` (or `parent_name` + `parent_level`), `latitude`, `longitude`.
- Clinics CSV columns: `name`, `code`, `facility_type_code`, `area_code`, `ownership`, `phone`, `latitude`, `longitude`, `services` (codes separated by `|`).
- Import runs first as a dry run that lists every row error (row number, column, message). Nothing is saved if any row fails. Then the admin confirms.
- Import is idempotent by `code`: an existing code updates the row.

## 12. Screens (dashboard)

All need the permission shown. Every list has search, filters and pagination.

| Screen | Permission | Notes |
|--------|------------|-------|
| Areas: tree view, create, edit, deactivate, import | `areas.manage` | tree shows counts of clinics and mothers |
| Clinics: list, create, edit, set status, import, map pin | `facilities.manage` | filter by area, type, status |
| Partner organisations | `partners.manage` | |
| Roles and permissions matrix | `roles.manage` | checkboxes per role; super_admin and mother locked |
| Languages | `languages.manage` | shows missing translations before enabling SMS |
| Consent texts | `settings.manage` (edit), `lookups.approve_clinical` (approve) | |
| System settings, grouped | `settings.manage` | includes the Branding group (logo, favicon, colours, app name) |
| Lookup lists, one screen per list | `lookups.manage`, approve with `lookups.approve_clinical` | draft badge, approve button |
| Schedule templates, items, preview, copy to new version, approve | `schedule_templates.manage` / `.approve` | |
| Message templates and weekly tips, translation grid, approve | `message_templates.manage` / `.approve` | |

## 13. Acceptance criteria

Areas and clinics
- [ ] An admin can create State > County > Payam > Boma; creating a payam under a state fails with a clear message.
- [ ] Disabling the `boma` level in settings makes payam the lowest level for new clinics.
- [ ] An area with a child area or clinic cannot be deleted; it can be deactivated, and then it no longer appears in pick lists.
- [ ] `Area::descendantIds()` returns the area and all levels below it, and the cache clears when an area is added.
- [ ] A clinic requires name, unique code, type and area; a duplicate code fails.
- [ ] A clinic can be linked to many service types and one partner.
- [ ] CSV import with one bad row saves nothing and lists the row error; a clean file imports; importing the same file twice changes nothing.

Roles
- [ ] `PermissionSeeder` creates every permission and role in section 4 with the default matrix.
- [ ] An admin can add or remove a permission from `supervisor`; the change writes a `permission_changed` audit row.
- [ ] Nobody can change the permissions of `super_admin` or `mother`.
- [ ] A user without `settings.manage` gets 403 on every settings screen.

Languages, consent, settings
- [ ] A language cannot be SMS-enabled while any message template key lacks an approved text in it.
- [ ] Approving consent text v2 retires v1; an approved text cannot be edited.
- [ ] `Settings::get()` returns the seeded defaults; changing a value clears the cache and writes an audit row.
- [ ] Uploading a logo shows it in the sidebar and on the login page; a file over 1 MB or of another type fails validation.
- [ ] Changing the primary colour changes the CSS variable on the next page load with no asset rebuild; an invalid hex fails validation.
- [ ] "Reset to default" restores the AdminLTE defaults and the app name as text.

Lookups
- [ ] Every lookup table in section 8 exists with its seed data and `is_draft = true` for clinical lists.
- [ ] A used lookup value cannot be deleted; deactivating hides it from new pick lists only.
- [ ] Editing `code` after creation fails.
- [ ] Only a user with `lookups.approve_clinical` can approve; approving sets approver and time; editing the name afterwards sets it back to draft.
- [ ] The draft banner shows while any clinical list has drafts and disappears when all are approved.

Schedule templates
- [ ] A `vaccine_dose` item without vaccine and dose number fails validation.
- [ ] An item with anchor `birth_date` in a `pregnancy` template fails validation.
- [ ] Approving a new version retires the old one; approved templates cannot be edited; "Copy to new version" creates an editable draft with the same items.
- [ ] Preview with LMP 2027-01-01 on the seeded pregnancy template shows the first contact on 2027-03-26 (12 weeks) with its window and eight contacts in total.
- [ ] Preview with birth date 2027-01-15 on the seeded baby template shows BCG and OPV 0 on 2027-01-15, Penta 1 on 2027-02-26, MCV 1 on 2027-10-15 and MCV 2 on 2028-07-15.
- [ ] Every seeded template has `source_reference` filled.

Sample data
- [ ] `SampleLocationsSeeder` creates areas and clinics whose names start with `SAMPLE -` and codes with `SMP`, and refuses to run in production.

Messages
- [ ] A template with an unknown placeholder fails validation.
- [ ] A template containing a condition name (for example "HIV") is rejected.
- [ ] The editor shows the right number of SMS parts for `gsm7` and `ucs2` text.
- [ ] Only one approved template per key and language; approving a new version retires the old.
- [ ] The translation grid shows missing languages correctly.

## Out of scope

- Users and staff (module 3). Sending SMS (module 8). Creating schedules for mothers (module 6). Reports (module 9).

## Decisions and open items for this module

Decided defaults (see the decisions log in [TO-CONFIRM.md](../TO-CONFIRM.md)): TC-03, TC-09 to TC-24, TC-28, TC-32, TC-33. Still open: TC-37 clinical lead sign-off on the seeded clinical content, TC-38 vaccine ages not yet confirmed (PCV, rotavirus, IPV 2, Td in pregnancy), TC-39 real pilot areas and clinics (entered in settings).
