# Module 3: Users and Staff

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Manage every person who logs in, except mothers: their accounts, roles, staff profiles, documents and licences, and their assignment to areas and clinics. Clinic and area assignments decide which clinics each user works in. Which mothers a midwife can see is decided by mother to midwife assignments, defined in module 4 on top of this module's clinic assignments.

Mother logins are in module 10.

## Depends on

- Module 1: `users` table, login, audit log, notifications.
- Module 2: roles and permissions, areas, clinics, partner organisations, `staff_cadres`, `staff_document_types`, system settings.

## 1. Users (additions to the module 1 table)

Add columns to `users`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| must_change_password | bool | yes | default false; true after an admin sets a temporary password |
| password_changed_at | datetime | no | |
| deactivated_at | datetime | no | |
| deactivated_reason | string 255 | no | |

Rules:
- Each staff user has exactly one role from module 2 (`admin`, `clinical_lead`, `supervisor`, `midwife`, `data_clerk`, `partner_viewer`). DECIDED default: one role per user (TC-11). `super_admin` is given only by another super admin.
- A user with `must_change_password = true` is sent to the change-password screen after login and can do nothing else.
- Deactivating a user: sets `status = inactive`, `deactivated_at`, reason; ends their open assignments today; logs out their web sessions; revokes all their API tokens (module 10 tokens). Module 4 adds a check that a midwife's mothers are reassigned first.
- A user cannot deactivate or change the role of themselves.
- Email and phone are unique across users. Phone stored in E.164 (module 1 `Phone::normalise`).
- Password reset:
  - Users with an email: Laravel password reset link by email (mailer from module 1).
  - Users without email: an admin, or a supervisor for staff in her scope, sets a temporary password; `must_change_password = true`. The temporary password is shown once on screen and never sent by email or stored in plain text.
  - DECIDED default (TC-26): no SMS code reset in the pilot. It can be added later through module 8's `SmsGateway` without changing this flow.

## 2. Staff profiles

Every staff user except `super_admin` has one staff profile. `partner_viewer` has a short profile (name, organisation, contact only).

Table `staff_profiles`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| user_id | FK users, unique | yes | |
| staff_number | string 20 | yes | unique, auto `STF-00001` (DEFAULT format) |
| first_name | string 80 | yes | |
| middle_name | string 80 | no | |
| last_name | string 80 | yes | |
| sex | enum Sex | no | `female`, `male` |
| date_of_birth | date | no | |
| cadre_id | FK staff_cadres | yes for clinical roles | required for `midwife`, `supervisor`, `data_clerk`, `clinical_lead` |
| qualification | string 150 | no | for example "Diploma in Midwifery" |
| years_of_experience | int | no | 0 to 60 |
| employment_type | enum EmploymentType | no | `employee`, `contract`, `volunteer`, `seconded` (DECIDED default, TC-16) |
| partner_organization_id | FK partner_organizations, nullable | yes for `partner_viewer` | also optional for seconded staff |
| date_joined | date | no | |
| date_left | date | no | must be after date_joined |
| languages_spoken | json | no | list of language codes from module 2 |
| photo_path | string | no | private disk; jpg or png, max 2 MB |
| address | string 255 | no | |
| emergency_contact_name | string 150 | no | |
| emergency_contact_phone | string 20 | no | E.164 |
| notes | text | no | |
| deleted_at | datetime | no | |

Rules:
- The display name everywhere is `first_name last_name`. Keep `users.name` in sync on save.
- Photos are served only through an authorised route, never a public URL.

## 3. Staff documents and licences

Stores each staff member's documents: ID, professional licence, certificates, contract. Document types and which cadres need which types are set in module 2 (`staff_document_types`).

Enum `DocumentVerificationStatus`: `pending`, `verified`, `rejected`, `expired`.

Table `staff_documents`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| staff_profile_id | FK staff_profiles | yes | |
| staff_document_type_id | FK staff_document_types | yes | |
| document_number | text, encrypted | if type `requires_number` | sensitive; always encrypted |
| document_number_last4 | string 4 | no | shown in lists instead of the full number |
| issuing_body | string 150 | if type `requires_issuer` | for example the nursing and midwifery council |
| issuing_country | char(2) | no | ISO code, default `SS` |
| issue_date | date | if type `requires_issue_date` | not in the future |
| expiry_date | date | if type `requires_expiry_date` | must be after issue_date |
| file_path | string | yes | private disk |
| file_original_name | string 255 | yes | |
| file_mime | string 100 | yes | `application/pdf`, `image/jpeg`, `image/png` only |
| file_size_bytes | int | yes | max 10 MB (DEFAULT) |
| verification_status | enum | yes | default `pending` |
| verified_by | FK users, nullable | no | |
| verified_at | datetime | no | |
| rejection_reason | string 255 | if rejected | |
| notes | text | no | |
| deleted_at | datetime | no | |

Rules:
- Upload: users with `staff_documents.manage` can upload for anyone. Staff can upload their own documents from their profile page when setting `staff.allow_self_upload` is true (DECIDED default true, TC-16); these start as `pending`.
- Verify or reject: users with `staff_documents.verify`. A supervisor can verify only for staff in their scope (section 5). Nobody verifies their own documents.
- Uploading a new document of the same type does not delete the old one. The newest verified, unexpired document of a type is the "current" one; older ones stay as history.
- Daily job `staff-documents:check-expiry` (01:30 display time):
  - Sets `verification_status = expired` when `expiry_date` is before today.
  - Sends an in-app notification (and email if the user has one) to the staff member, all admins, and the supervisors whose scope includes the staff member, when a current document's expiry is exactly N days away for each N in setting `staff_documents.expiry_alert_days` (DEFAULT `[60,30,7]`), and on the day it expires.
  - Never sends the same alert twice (store sent alerts in the notification data and check before sending).
- Compliance status per staff member (computed, not stored):
  - `complete`: every type required for their cadre has a current verified, unexpired document.
  - `pending`: something is uploaded but waiting for verification.
  - `missing`: a required type has no document.
  - `expired`: a required type's newest document is expired.
- When a midwife's licence is missing or expired: DECIDED default (TC-24), setting `staff.block_on_invalid_licence = false`. Show a banner on her profile and in her app, flag her in the staff list, and send an in-app notification to her supervisors and admins on the day it becomes missing or expired, then weekly until fixed. She can keep working so mothers are not left without care. If an admin sets the setting to true, she can still view her mothers but cannot record new visits until a valid licence is verified.
- Every file download writes a `viewed` audit row for the document.
- Document numbers never appear in logs, exports or notifications. Exports show only `document_number_last4`.

## 4. Area and clinic assignments

Table `staff_assignments`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| user_id | FK users | yes | |
| facility_id | FK facilities, nullable | depends | required for `midwife`, `data_clerk`; for `supervisor`, either this or `area_id` |
| area_id | FK areas, nullable | depends | for `supervisor`, either this or `facility_id`; for clinic assignments, filled from the clinic's area |
| is_primary | bool | yes | default false |
| start_date | date | yes | default today |
| end_date | date | no | null = still active |
| notes | string 255 | no | |

Rules per role (DECIDED 24 Dec 2026 for midwife and supervisor scope; the rest DECIDED default, TC-25):

| Role | Assignment rule |
|------|-----------------|
| midwife | exactly one active primary clinic assignment; may have extra active clinic assignments (outreach). The clinic assignment says where she works; the mothers she sees come from module 4 assignments |
| data_clerk | one or more active clinic assignments |
| supervisor | one or more active assignments, each to a clinic (clinic supervisor or manager) or to an area (any level, covers every clinic below it) |
| clinical_lead, admin | no assignment; they see everything |
| partner_viewer | no assignment; partner's areas from module 2 apply to aggregate reports only |

Other rules:
- Only `active` clinics and active areas can be assigned.
- Ending an assignment sets `end_date`; assignments are never deleted (history matters for who saw which mother).
- A user cannot have two active assignments to the same clinic or area.

## 5. Data scope service

Every later module uses this to decide which clinics and areas a user works in. Which mothers a user can see is answered by `Mother::visibleTo($user)` in module 4, which builds on this service.

`App\Services\Access\ScopeResolver`:

- `facilityIdsFor(User $user): ?array` returns `null` for unlimited (super_admin, admin, clinical_lead), an array of clinic ids for limited users, or an empty array for no access.
  - midwife, data_clerk: clinics in their active assignments. For a midwife this list is used for registering mothers and for choosing assignable midwives, not for seeing mothers.
  - supervisor: clinics in her active clinic assignments, plus all active and inactive clinics whose `area_id` is in `Area::descendantIds()` of any of her active area assignments.
  - partner_viewer, mother: empty array (no identifiable records; module 9 and 10 handle their views).
- `areaIdsFor(User $user): ?array` returns areas the same way (supervisor: descendants of assigned areas; midwife and data_clerk: the areas of their clinics).
- `canSeeStaff(User $viewer, User $staff): bool` for staff lists: unlimited users see all; supervisors see staff with an active assignment at their clinics or inside their areas; others see only themselves.
- `motherScopeType(User $user): string` returns `all` (super_admin, admin, clinical_lead), `facilities` (supervisor, data_clerk), `assigned` (midwife) or `none` (partner_viewer, mother). Module 4 uses it.

Mother scope (DECIDED 24 Dec 2026, from Abi): a mother can be assigned to several midwives, and a midwife sees only the mothers assigned to her (active assignments in module 4's `mother_midwife_assignments`). A midwife does not see other mothers at her clinic. A supervisor sees every mother at her clinics or areas. To cover for a colleague, a supervisor adds the covering midwife as an extra assignment and ends it afterwards.

Cache results per user for 10 minutes; clear on any clinic, area or mother to midwife assignment change.

## 6. Screens (dashboard)

| Screen | Permission | Notes |
|--------|------------|-------|
| Staff list | `users.view` | filters: role, cadre, clinic, area, status, compliance status; columns: name, staff number, role, primary clinic, phone, compliance, last login; scoped by `canSeeStaff` |
| Create staff | `users.manage` | one form: account (name, phone, email, role, temporary password or invite email), profile, first assignment |
| Staff detail: Profile tab | `users.view` | edit with `users.manage` |
| Staff detail: Documents tab | `users.view`; upload `staff_documents.manage`; verify `staff_documents.verify` | list with type, number last 4, issuer, dates, status badge, download, verify/reject buttons; "required but missing" rows shown |
| Staff detail: Assignments tab | `users.view`; edit `users.manage` | current and past assignments |
| Staff detail: Activity tab | `audit.view` | audit rows for this user |
| Staff detail: Devices tab | `users.manage` | phones used with the app, last sync, revoke button (table from module 10; tab added when module 10 is built) |
| Deactivate, reactivate, reset password, unlock | `users.manage` | |
| My profile | any logged-in staff | view own profile, change password, upload own documents |
| Expiring documents | `staff_documents.verify` | documents expiring in the next 60 days or expired, scoped |

## Acceptance criteria

Accounts
- [ ] An admin can create a midwife with account, profile, cadre and a primary clinic assignment in one form.
- [ ] Creating a midwife without a primary clinic fails; creating a supervisor without a clinic or area assignment fails.
- [ ] Duplicate phone or email fails.
- [ ] A user with `must_change_password` is forced to change it before reaching any other page.
- [ ] A supervisor can set a temporary password only for staff in her scope; the password is shown once and is not stored in plain text.
- [ ] Deactivating a user ends their assignments, logs them out and blocks login; reactivating allows login again.
- [ ] A user cannot change their own role or deactivate themselves.
- [ ] Only a super admin can give the `super_admin` role.

Profiles
- [ ] `users.name` updates when the profile's first or last name changes.
- [ ] A staff photo is only served to logged-in users with `users.view`; the file path is not public.

Documents and licences
- [ ] Uploading a licence type that requires number, issuer and expiry fails if any of them is missing.
- [ ] An expiry date before the issue date fails.
- [ ] A 12 MB file or a `.docx` file is rejected.
- [ ] The document number is encrypted in the database and lists show only the last 4 characters.
- [ ] A supervisor can verify a document for staff in their area but not outside it, and not their own.
- [ ] The expiry job marks a past-expiry document `expired`.
- [ ] With alert days `[60,30,7]`, a licence expiring in exactly 30 days triggers one notification to the staff member, admins and the area supervisor; running the job twice the same day sends no duplicate.
- [ ] Compliance shows `missing` when a required type is absent, `pending` when only unverified, `expired` when expired, `complete` when all required types are verified and valid.
- [ ] Downloading a document writes a `viewed` audit row.
- [ ] With `staff.block_on_invalid_licence = false`, a midwife with an expired licence can still record visits and her supervisors get a notification; with it true, recording a visit fails with a clear message.
- [ ] With `staff.allow_self_upload = false`, a staff member cannot upload their own document.

Assignments and scope
- [ ] A midwife cannot get a second active primary clinic.
- [ ] Ending an assignment keeps the row with an end date.
- [ ] `ScopeResolver::facilityIdsFor` returns null for admin and clinical lead, the assigned clinics for a midwife, the assigned clinic for a clinic supervisor, and all clinics under the assigned county (including payams and bomas below) for a supervisor assigned to that county.
- [ ] `motherScopeType` returns `assigned` for a midwife, `facilities` for a supervisor and data clerk, `all` for admin and clinical lead, `none` for a partner viewer.
- [ ] A supervisor's staff list shows only staff assigned inside their areas.
- [ ] Changing an assignment clears the scope cache.

## Out of scope

- Mother accounts and the mobile login (module 10).
- Reassigning a midwife's mothers on deactivation (module 4 adds this check).
- SMS password reset (not in the pilot, TC-26).
- Payroll, leave, attendance or performance reviews (not planned).

## Decisions for this module

DECIDED 24 Dec 2026: TC-25 scope (midwife sees only her assigned mothers; supervisor sees all mothers at her clinics or areas). Decided defaults: TC-11 roles, TC-16 cadres and documents, TC-24 invalid licence, TC-26 no SMS reset. Nothing open.
