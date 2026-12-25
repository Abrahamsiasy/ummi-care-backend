# Module 10: API and Offline Sync for the Flutter App

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Give the Ummi Care Flutter app (one app, midwife and mother logins) a REST API. The midwife side works offline: it downloads the data it needs, records registrations and visits on the phone, and syncs when there is a connection. The mother side is read-only and online.

The API calls the same services as the dashboard (modules 4 to 8). It adds no business rules of its own except sync handling.

## Depends on

Modules 2 to 7 (and 8 for SMS-based login if chosen). Laravel Sanctum (module 1).

## 1. General

- Base path `/api/v1`; JSON; responses follow Conventions 5.
- Records are identified by `uuid` in the API, never by numeric id. Foreign keys are sent as `<name>_uuid` (for example `mother_uuid`). Reference data (areas, clinics, lookups) uses numeric ids because it is created on the server.
- Every endpoint checks the same policies and scope as the dashboard.
- Restricted rows and fields are left out for users without `health.view_sensitive` (Conventions 4.3).
- Rate limits: login 5 per minute per phone and IP; other endpoints 120 per minute per token (DEFAULT).
- Setting `api.min_app_version` (module 2): older app versions get HTTP 426 with a message to update.
- API docs generated from code (DEFAULT `dedoc/scramble`), served only on local and staging.

## 2. Staff authentication

| Endpoint | Body | Result |
|----------|------|--------|
| `POST /auth/login` | `login` (phone or email), `password`, `device_uuid`, `device_name`, `platform`, `app_version` | token, user, role, permissions, clinic assignments, count of assigned mothers, `must_change_password` |
| `POST /auth/logout` | | revokes this token |
| `GET /me` | | same as login result without token |
| `POST /me/password` | `current_password`, `password` | |

Rules:
- Only `midwife`, `supervisor` and `data_clerk` may log in to the app (DECIDED default, TC-11). Others get 403.
- Token lifetime 30 days (DEFAULT, setting `api.token_days`). After expiry the app keeps its local data and asks the user to log in again before the next sync.
- Locking the app on the phone with a local PIN or fingerprint is a Flutter requirement (spec later).
- Deactivating a user (module 3) or revoking a device revokes its tokens.

Table `devices`: `id`, `uuid` (from the app, unique), `user_id`, `name`, `platform`, `app_version`, `last_seen_at`, `last_pull_at`, `last_push_at`, `revoked_at`, timestamps. Add `visits.device_id` FK. Admins can list and revoke devices on the staff detail page (module 3 screen gains a Devices tab).

## 3. Mother authentication and endpoints (read-only)

Login method: DECIDED default (TC-23), setting `mother_app.login_method = phone_pin`. The mother side stays off until `mother_app.enabled` is true:
- Table `mother_accounts`: `id`, `mother_id` (unique), `pin_hash`, `status` (`active`, `locked`, `disabled`), `failed_attempts`, `last_login_at`, timestamps.
- One of her assigned midwives sets a 6 digit PIN from the mother record in person (needs `mothers.update`); she can reset it. PINs like `123456` or her birth date are refused.
- `POST /mother/auth/login` with `phone`, `pin`, device fields. 5 failures lock the account until a midwife resets it.
- Later option: an SMS one-time code through module 8's `SmsGateway` (setting value `sms_otp`).

Mother endpoints (role `mother`, sees only her own record and her babies):
- `GET /mother/summary`: name, clinic, primary midwife name and phone, weeks pregnant or baby age, next 3 schedule items.
- `GET /mother/schedule`: her and her babies' items (label, due date, status).
- `GET /mother/visits`: date, type, clinic only (no clinical details, DECIDED default, TC-23).
- `GET /mother/tips`: this week's approved tip in her language and the last 4.
No restricted data and no clinical values are returned to the mother app (DECIDED default, TC-23), because a phone is often shared.

## 4. Sync: pull (server to phone)

`GET /sync/pull?cursor=<opaque>&limit=500`

Returns:
```json
{
  "data": {
    "reference": { "areas": [...], "facilities": [...], "lookups": { "condition_types": [...], ... }, "schedule_templates": [...], "languages": [...], "consent_texts": [...], "settings": { ...app-relevant keys only } },
    "records": { "mothers": [...], "consents": [...], "pregnancies": [...], "obstetric_histories": [...], "health_conditions": [...], "allergies": [...], "medications": [...], "complications": [...], "vaccinations": [...], "deliveries": [...], "babies": [...], "growth_measurements": [...], "illnesses": [...], "schedule_items": [...], "visits": [...], "referrals": [...], "missed_visit_followups": [...], "followup_attempts": [...] }
  },
  "meta": { "next_cursor": "...", "has_more": true, "reset_required": false, "removed_mothers": [], "server_time": "..." }
}
```

Rules:
- Cursor is an opaque base64 string holding, per table, the last (`updated_at`, `id`) sent, plus a hash of the user's scope. Order by (`updated_at`, `id`) for stable paging.
- Soft-deleted rows are sent with `deleted_at` so the phone removes them.
- Scope hash: a hash of the user's clinic and area assignments and, for a midwife, the ids of her active mother assignments. If it changed (new clinic, a mother assigned or unassigned, mother transferred away), the server returns `reset_required: true` for a clinic change, or for mother assignment changes sends the newly assigned mothers in full and a `removed_mothers` list of uuids whose local records the app deletes at once.
- Download set (DECIDED 24 Dec 2026 for who; DECIDED default for how much, TC-35): records of mothers from `Mother::visibleTo(user)` (module 4). For a midwife that is only her assigned mothers; for a supervisor or data clerk, every mother at her clinics. Of those, all with `status` `active`, plus others changed in the last 90 days.
- When a midwife's assignment to a mother ends, the next pull removes that mother and all her babies, visits and schedule items from the phone.
- Each record carries `uuid`, `version`, `updated_at` and server-generated fields (`mother_number`, `baby_number`, risk level).
- Reference data is sent in full when it changed since the cursor (it is small).
- Pulling writes one `synced` audit row per request (not per record), with counts.

## 5. Sync: push (phone to server)

`POST /sync/push`

```json
{
  "device_uuid": "...",
  "mutations": [
    { "mutation_uuid": "...", "entity": "visit_bundle", "op": "create", "record_uuid": "...", "base_version": null, "client_recorded_at": "...", "data": { ... } }
  ]
}
```

Rules:
- At most `sync.max_batch_size` mutations (DEFAULT 200). Processed in the order sent, each in its own transaction.
- Idempotent: `mutation_uuid` is stored in `sync_mutations`; a repeated mutation returns its stored result without re-applying.
- Parents must come before children. A mutation whose parent uuid is unknown returns `missing_parent`; the app retries it later.
- Each mutation calls the same service and validation as the dashboard. Validation errors return status `rejected` with field errors; the app shows them to the midwife to fix.

Entities and bundles the app can push:

| entity | ops | Notes |
|--------|-----|-------|
| `mother_registration` | create | mother + consents + obstetric history + conditions + allergies + medications + pregnancy in one mutation (consent rule, module 4); duplicate check applies: returns `duplicate_suspected` with candidates unless `confirm_not_duplicate` is true |
| `mother` | update | profile fields |
| `consent` | create | new decision (withdrawal included) |
| `obstetric_history`, `pregnancy` | update | pregnancy dates trigger module 6 recalculation |
| `health_condition`, `allergy`, `medication`, `complication` | create, update | |
| `vaccination` | create | |
| `delivery_bundle` | create | delivery + babies + delivery complications and medicines (module 5) |
| `baby` | update | profile fields |
| `visit_bundle` | create, update (within edit lock) | visit + details + fetal observations + lab results + danger signs + vaccinations + medications + growth + complications + illnesses + referrals (module 7) |
| `referral` | update | status and outcome |
| `followup_attempt` | create | |
| `schedule_item` | `reschedule`, `add_manual` | module 6 section 8 rules |

Response, one result per mutation:

| status | Meaning | Payload |
|--------|---------|---------|
| `applied` | saved | new `version`, server fields (numbers, ids) |
| `rejected` | validation or permission failure | `errors` |
| `missing_parent` | parent not on server yet | |
| `duplicate_suspected` | registration duplicate check | candidates (scoped rules from module 4) |
| `conflict` | server copy changed since `base_version` (see section 6) | server copy, conflicting fields |

Table `sync_mutations`: `id`, `mutation_uuid` (unique), `device_id`, `user_id`, `entity`, `op`, `record_uuid`, `status`, `result` json, `received_at`, `processed_at`.

## 6. Conflict rules (DECIDED default, TC-35)

1. Records that are only added (visits after the edit lock, vaccinations, lab results, growth, follow-up attempts, consents) never conflict on create.
2. Updates send `base_version` and `changed_fields` with each field's `base_value`.
   - `base_version` equals the server `version`: apply.
   - Otherwise merge field by field: a field the server did not change since the base is applied; a field changed on both sides keeps the server value, and the mutation returns `conflict` for those fields.
3. Every conflict is stored in `sync_conflicts` for review: `id`, `entity`, `record_uuid`, `user_id`, `device_id`, `fields` json, `client_values` (encrypted json), `server_values` (encrypted json), `status` (`open`, `kept_server`, `applied_client`, `edited`), `resolved_by`, `resolved_at`.
4. Users with `sync_conflicts.resolve` (supervisors, admins) see open conflicts in their scope on a dashboard screen and choose which value to keep. Choosing the client value applies it through the normal service.
5. A delete from the phone is applied only if the user may delete that record at that moment (edit lock and permissions); otherwise `rejected`.

## 7. Online endpoints (used by the app when connected)

Read endpoints for search and detail, same filters as the dashboard lists:
`GET /mothers?search=&status=&high_risk=`, `GET /mothers/{uuid}` (writes `viewed` audit), `GET /babies/{uuid}`, `GET /worklist/due`, `GET /worklist/missed`, `GET /followups`, `GET /referrals?status=`.

All write operations go through `/sync/push` (one path for online and offline, DEFAULT).

## 8. Phone data protection (requirements for the Flutter spec)

- Local database encrypted (for example SQLCipher), key in the phone's secure storage.
- App lock with PIN or biometrics after 5 minutes idle.
- Remote wipe: when a device is revoked, the next API call returns 401 with `device_revoked`, and the app deletes local data.

## Acceptance criteria

- [ ] A midwife logs in with phone and password and gets a token, role, permissions and assignments; an admin is refused on the app.
- [ ] Revoking a device makes its next call return 401 `device_revoked`.
- [ ] Pull for a midwife returns only her assigned mothers (not other mothers at her clinic) and their babies, visits and schedule items; for a clinic supervisor, every mother at the clinic. It pages with a stable cursor and includes soft-deleted rows as tombstones.
- [ ] Assigning a mother to a midwife makes her next pull include that mother in full; ending the assignment puts the mother's uuid in `removed_mothers`.
- [ ] Changing the user's clinic assignment makes the next pull return `reset_required: true`.
- [ ] Pushing a visit for a mother who is not assigned to the midwife is `rejected`; `GET /mothers/{uuid}` for such a mother returns 404.
- [ ] Restricted rows are absent from pull and detail responses for users without `health.view_sensitive`.
- [ ] Pushing the same mutation twice applies it once and returns the same result.
- [ ] A visit bundle whose mother is not on the server returns `missing_parent`; after the registration is pushed, it applies.
- [ ] A registration bundle without consent is rejected; a suspected duplicate returns `duplicate_suspected`; resending with `confirm_not_duplicate` applies.
- [ ] A registration created offline receives its `mother_number` in the push result.
- [ ] An update with an old `base_version` that changes a different field than the server change is merged; the same field returns `conflict` and creates a `sync_conflicts` row.
- [ ] A supervisor can resolve a conflict by keeping the server value or applying the client value.
- [ ] A push of 201 mutations is refused with 422; an app older than `api.min_app_version` gets 426.
- [ ] With `mother_app.enabled = false`, mother login returns 403.
- [ ] A mother logs in with phone and PIN and sees only her own summary, schedule and tips; 5 wrong PINs lock her account.

## Out of scope

- The Flutter app itself (separate spec after this module). USSD. Push notifications: DECIDED default (TC-36), not in the pilot; the app checks for news on each sync. Firebase Cloud Messaging can be added later with no health data in the message.

## Decisions for this module

DECIDED: TC-25 download set follows the mother scope. Decided defaults: TC-11 app roles, TC-23 mother login and what she sees, TC-35 conflict rules and data kept on phones, TC-36 no push notifications in the pilot. Nothing open.
