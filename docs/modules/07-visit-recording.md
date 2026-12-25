# Module 7: Visit Recording, Referrals and Missed-Visit Follow-up

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Record what happens at each contact with a mother or baby: antenatal visits, postnatal visits, baby checkups and unscheduled sick visits. Each visit holds the checks done, test results, danger signs, vaccines given (with batch number), medicines and supplements given, advice and the next visit. Track referrals until the outcome is known, and follow up every missed visit.

Visits are recorded on the dashboard and offline in the midwife app (sync in module 10). The same services serve both.

## Depends on

- Module 2: `danger_signs`, `lab_test_types`, `referral_reasons`, `missed_visit_reasons`, `vaccines`, `medication_catalog`, settings.
- Module 4: mothers, pregnancies, `medications`, `vaccinations`, `complications`.
- Module 5: babies, `growth_measurements`, `illnesses`, deliveries.
- Module 6: `schedule_items`, `ScheduleService::completeForVisit`, `ScheduleItemMissed` event.

## 1. Model overview

```
visits 1 ─── 0..1 anc_details ─── n anc_fetal_observations
visits 1 ─── 0..1 pnc_details
visits 1 ─── 0..1 baby_checkup_details
visits 1 ─── n lab_results | visit_danger_signs | vaccinations | medications (source_visit_id) | growth_measurements | complications | illnesses | referrals
schedule_items 1 ─── 0..1 missed_visit_followups 1 ─── n followup_attempts
```

All tables here have `uuid` (created on phones), timestamps, `deleted_at`, `created_by`, `updated_by`, `version`, `Auditable`.

## 2. Enums

| Enum | Values |
|------|--------|
| `VisitType` | `anc`, `pnc_mother`, `baby_checkup`, `sick_mother`, `sick_baby` |
| `VisitLocation` | `facility`, `home`, `outreach` |
| `Oedema` | `none`, `mild`, `severe` |
| `FetalPresentation` | `cephalic`, `breech`, `transverse`, `unknown` |
| `PostpartumBleeding` | `none`, `normal`, `heavy` |
| `WoundStatus` | `healing_well`, `infected`, `not_applicable` |
| `BreastCondition` | `normal`, `engorged`, `cracked_nipples`, `mastitis` |
| `UmbilicalCord` | `clean_dry`, `red_skin_around`, `pus_or_smell`, `fallen_off` |
| `Jaundice` | `none`, `face_only`, `body`, `palms_and_soles` |
| `LabPerformedAt` | `point_of_care`, `laboratory`, `other_facility` |
| `ReferralUrgency` | `routine`, `urgent`, `emergency` |
| `ReferralStatus` | `referred`, `arrived`, `not_arrived`, `declined`, `unknown` |
| `ReferralOutcome` | `treated_discharged`, `admitted`, `delivered`, `referred_on`, `died`, `unknown` |
| `TransportType` | `none`, `family`, `ambulance`, `project_transport`, `public_transport`, `other` |
| `FollowupStatus` | `open`, `resolved`, `closed_unreachable` |
| `FollowupMethod` | `phone_call`, `home_visit`, `sms`, `via_contact_person` |
| `FollowupOutcome` | `reached_will_come`, `reached_refused`, `not_reached`, `wrong_number`, `moved_away`, `delivered_elsewhere`, `mother_died`, `baby_died`, `other` |

Reused: `FeedingType` (module 5), `Severity`, `MedicationFrequency` etc. (module 4).

## 3. Tables

### 3.1 `visits`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| visit_type | enum VisitType | yes | |
| subject_type, subject_id | | yes | `mother` for anc, pnc_mother, sick_mother; `baby` for baby_checkup, sick_baby |
| mother_id | FK mothers | yes | the mother (also for baby visits) |
| baby_id | FK babies, nullable | for baby visits | live baby, status `alive` |
| pregnancy_id | FK pregnancies, nullable | for anc and pnc_mother | anc needs an `active` pregnancy; pnc needs a `delivered` pregnancy |
| schedule_item_id | FK schedule_items, nullable | no | if given, must belong to the same subject and be open (module 6 section 7) |
| visit_group_uuid | char 36 | no | same value on a mother's PNC visit and her baby's checkup done together |
| visit_date | date | yes | not in the future; not before registration date; anc: not after delivery date; baby visits: not before birth |
| visit_time | time | no | local display time |
| location_type | enum VisitLocation | yes | |
| facility_id | FK facilities, nullable | if location `facility` or `outreach` | |
| performed_by_user_id | FK users, nullable | one of these two | the midwife who saw her |
| performed_by_name | string 150 | one of these two | when entered from paper by a data clerk |
| recorded_by | FK users | yes | who entered it |
| client_recorded_at | datetime | no | phone clock time of entry (module 10) |
| device_id | FK devices, nullable | no | column added in module 10 |
| gestation_weeks | tinyint | for anc | computed from EDD at visit_date |
| days_since_delivery | smallint | for pnc_mother | computed |
| baby_age_days | smallint | for baby visits | computed |
| has_danger_signs | bool | yes | computed on save: any `visit_danger_signs.present = true` |
| has_alerts | bool | yes | computed on save: any vital-sign alert (section 5) |
| advice_given | text | no | |
| counselling_topics | json | no | list of codes; DECIDED default list (TC-19), editable later as a lookup (codes: `nutrition`, `danger_signs`, `birth_plan`, `breastfeeding`, `family_planning`, `hiv_prevention`, `malaria_prevention`, `newborn_care`) |
| next_visit_date | date | no | defaults to the next open schedule item's due date; editing it reschedules that item (module 6 section 8) |
| recorded_late | bool | yes | computed: entered more than 3 days after visit_date (DEFAULT 3) |
| amended_at | datetime | no | |
| amended_by | FK users, nullable | no | |
| amendment_reason | string 255 | if amended after lock | |
| notes | text | no | |

Indexes: `mother_id`, `baby_id`, `pregnancy_id`, `visit_date`, `facility_id`, `schedule_item_id`, `visit_group_uuid`.

Add FK columns created in earlier modules: `medications.source_visit_id`, `complications.visit_id`, `complications.referral_id`, `vaccinations.visit_id`, `growth_measurements.visit_id`, `illnesses.visit_id`, `illnesses.referral_id`, `schedule_items.completed_visit_id`.

### 3.2 `anc_details` (one per anc visit)

| Column | Type | Required | Range (plausibility, not clinical) |
|--------|------|----------|-------|
| id | bigint | yes | |
| visit_id | FK visits, unique | yes | visit type `anc` |
| bp_systolic | smallint | no | 60 to 260 |
| bp_diastolic | smallint | no | 30 to 160; must be lower than systolic; both or neither |
| pulse_bpm | smallint | no | 30 to 220 |
| temperature_c | decimal(3,1) | no | 34.0 to 43.0 |
| weight_kg | decimal(5,2) | no | 25 to 200 |
| height_cm | decimal(4,1) | no | 120 to 210; usually first visit only |
| muac_cm | decimal(4,1) | no | 15 to 50 |
| fundal_height_cm | decimal(4,1) | no | 5 to 50 |
| oedema | enum Oedema | no | |
| pallor | bool | no | |
| birth_plan_discussed | bool | no | |
| uses_bed_net | bool | no | |

Table `anc_fetal_observations` (one row per baby expected):

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id | bigint | yes | |
| anc_detail_id | FK anc_details | yes | |
| fetus_number | tinyint | yes | 1 to pregnancy `fetuses_count`; unique per anc_detail |
| heart_rate_bpm | smallint | no | 60 to 220 |
| presentation | enum FetalPresentation | no | |
| movement_felt | bool | no | |

### 3.3 `pnc_details` (one per pnc_mother visit)

| Column | Type | Required | Range |
|--------|------|----------|-------|
| id | bigint | yes | |
| visit_id | FK visits, unique | yes | type `pnc_mother` |
| bp_systolic, bp_diastolic, pulse_bpm, temperature_c | as anc | no | as anc |
| bleeding | enum PostpartumBleeding | no | |
| wound_status | enum WoundStatus | no | perineum or caesarean wound |
| breast_condition | enum BreastCondition | no | |
| breastfeeding | enum FeedingType | no | |
| mood_concern | bool | no | DECIDED default (TC-19): one yes/no question "Has she felt down, worried or unable to cope most days in the last two weeks?". Yes prompts a referral suggestion; it is not a scored screening tool |
| mood_notes | text, encrypted | no | restricted |
| family_planning_counselled | bool | no | |
| family_planning_method | string 100, encrypted | no | restricted |

### 3.4 `baby_checkup_details` (one per baby_checkup or sick_baby visit)

| Column | Type | Required | Range |
|--------|------|----------|-------|
| id | bigint | yes | |
| visit_id | FK visits, unique | yes | |
| temperature_c | decimal(3,1) | no | 30.0 to 43.0 |
| respiratory_rate | smallint | no | 10 to 120 breaths per minute |
| heart_rate_bpm | smallint | no | 50 to 250 |
| feeding_type | enum FeedingType | yes | copied to `babies.current_feeding_type` on save |
| feeding_problems | string 255 | no | |
| umbilical_cord | enum UmbilicalCord | no | |
| jaundice | enum Jaundice | no | |
| skin_problems | string 255 | no | |
| development_notes | text | no | |

Weight, length, head circumference and MUAC are entered in the same form and saved as one `growth_measurements` row with `visit_id` and `source = project_visit` (module 5).

### 3.5 `lab_results`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| subject_type, subject_id | | yes | |
| visit_id | FK visits, nullable | no | |
| lab_test_type_id | FK lab_test_types | yes | `applies_to` must fit subject |
| test_date | date | yes | not in the future |
| result_numeric | decimal(8,2) | if result_type `numeric` | not stored for restricted tests |
| result_value | text, encrypted | for all other types | for `select` must be one of the type's `options`; for `positive_negative` one of `positive`, `negative`, `indeterminate` |
| performed_at | enum LabPerformedAt | yes | |
| is_restricted | bool | yes | copied from type `is_sensitive` |
| notes | string 255 | no | |

Rules:
- Restricted results (for example HIV, syphilis, hepatitis B) follow Conventions 4.3.
- What follows a positive result: DECIDED default (TC-19). Show a prompt "Consider referral" for any `positive` result and open the referral section prefilled; the midwife decides. Nothing is created automatically. A positive restricted result notifies the clinic supervisor in-app without naming the test ("A result needs follow-up for <mother number>").

### 3.6 `visit_danger_signs`

The form shows every active danger sign for the visit's stage (`pregnancy` for anc, `postnatal_mother` for pnc, `newborn` for babies under 28 days, `child` after) as a yes/no checklist. Each answer is a row.

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id | bigint | yes | |
| visit_id | FK visits | yes | |
| danger_sign_id | FK danger_signs | yes | unique per visit |
| present | bool | yes | |
| notes | string 255 | no | |

Rules:
- The checklist must be fully answered to save (DECIDED default, TC-19), so no danger sign is skipped by accident.
- If any present sign has `suggests_referral = true`, the form opens the referral section with the reason prefilled; the user can skip it but must give a reason (stored in `visits.notes` with prefix "Referral not made:").
- If any present sign has urgency `emergency`, fire `EmergencyDangerSign` after save: in-app notification to the mother's clinic supervisors, her other assigned midwives and the clinical lead. DECIDED default (TC-32): also an SMS to each clinic supervisor through module 8 when `alerts.sms_supervisors_on_emergency` and `sms.enabled` are true. The SMS says only "Ummi Care: emergency sign recorded for mother <mother number>. Please open the app." with no health details and no name.

### 3.7 Vaccines and medicines given at a visit

- Vaccines given are rows in `vaccinations` (module 4) with `visit_id`, `source = given_by_project`, `given_by_user_id = performed_by_user_id`, `given_at_facility_id = visit facility`, and `batch_number` required. Each one calls `ScheduleService::completeForVaccination`.
- Medicines and supplements given or prescribed (for example iron and folic acid, malaria prevention) are rows in `medications` with `source_visit_id`, `prescriber_type = project_staff`, start date = visit date.
- Complications found are rows in `complications` with `visit_id`. Baby illnesses are rows in `illnesses` with `visit_id`.

### 3.8 `referrals`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| subject_type, subject_id | | yes | |
| mother_id | FK mothers | yes | |
| baby_id | FK babies, nullable | for baby referrals | |
| visit_id | FK visits, nullable | no | |
| from_facility_id | FK facilities, nullable | no | null if referred from a home visit |
| to_facility_id | FK facilities, nullable | one of these two | active clinic; referral facilities listed first |
| to_other_text | string 150 | one of these two | |
| referral_reason_id | FK referral_reasons | yes | |
| reason_details | text | no | |
| urgency | enum ReferralUrgency | yes | |
| referred_at | datetime | yes | not in the future |
| referred_by | FK users | yes | |
| transport | enum TransportType | yes | default `none` |
| follow_up_due_date | date | yes | default from setting `followup.due_days`: emergency same day, urgent +1 day, routine +7 days (DECIDED default, TC-33) |
| status | enum ReferralStatus | yes | default `referred` |
| status_updated_at | datetime | yes | |
| status_updated_by | FK users, nullable | no | |
| outcome | enum ReferralOutcome | if status `arrived` and closed | |
| outcome_notes | text | no | |
| closed_at | datetime | no | set when outcome recorded or status `declined`/`not_arrived`/`unknown` is final |

Status transitions:

| From | To | Rule |
|------|----|------|
| referred | arrived | confirmation date required |
| referred | not_arrived | reason in notes |
| referred | declined | mother refused; reason in notes |
| referred | unknown | only after follow_up_due_date + 7 days (DEFAULT) |
| arrived | arrived (+ outcome) | recording outcome sets `closed_at` |
| not_arrived | referred | re-referral creates a new referral row instead (old one stays) |

Rules:
- Daily job `referrals:check-overdue` (07:00 display time): for referrals still `referred` after `follow_up_due_date`, send an in-app notification to the referring midwife and supervisors once per day, at most 3 times (DEFAULT).
- Outcome `delivered` prompts "Record delivery" (module 5). Outcome `died` prompts the status change for the mother or baby. Nothing changes automatically.
- A complication or illness can link to the referral (`referral_id`).

### 3.9 `missed_visit_followups`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | uuid server-generated (created by the server on `ScheduleItemMissed`) |
| schedule_item_id | FK schedule_items, unique | yes | one follow-up per missed item |
| mother_id | FK mothers | yes | |
| baby_id | FK babies, nullable | | |
| assigned_to | FK users | yes | the mother's primary midwife at the time (`mothers.primary_midwife_id`); her other assigned midwives can also record attempts |
| status | enum FollowupStatus | yes | default `open` |
| opened_at | datetime | yes | |
| closed_at | datetime | no | |
| closed_reason | string 255 | no | |

### 3.10 `followup_attempts`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| missed_visit_followup_id | FK | yes | follow-up must be `open` |
| attempted_at | datetime | yes | not in the future |
| method | enum FollowupMethod | yes | |
| outcome | enum FollowupOutcome | yes | |
| missed_visit_reason_id | FK missed_visit_reasons, nullable | if reached | |
| new_appointment_date | date | if outcome `reached_will_come` | today or later; reschedules the schedule item (module 6 section 8) with reason "Follow-up" |
| notes | string 255 | no | |
| recorded_by | FK users | yes | |

Follow-up rules:
- On `ScheduleItemMissed`: create a follow-up (if none exists for that item) assigned to the mother's primary midwife, and send an in-app notification to all her assigned midwives.
- When the schedule item becomes `completed` (late visit) or `cancelled`, the follow-up closes as `resolved` automatically.
- Outcome `moved_away`, `delivered_elsewhere`, `mother_died`, `baby_died`: close as `resolved` and prompt the matching action (transfer, record delivery, status change). Nothing changes automatically.
- After N attempts with outcome `not_reached` or `wrong_number` (setting `followup.max_attempts`, DECIDED default 3, TC-33), close as `closed_unreachable` and notify supervisors, who can set the mother `lost_to_follow_up` (module 4).
- `wrong_number` adds a flag on the mother record "Phone may be wrong" until her phone is edited.
- Missed-visit SMS is module 8.

## 4. Visit save flow (service `VisitService::record(array $payload, User $by)`)

One transaction:
1. Validate visit, type-specific details, checklist, lab results, vaccinations, medications, growth, complications, illnesses, referrals.
2. Compute `gestation_weeks` / `days_since_delivery` / `baby_age_days`, `has_danger_signs`, `has_alerts`, `recorded_late`.
3. Save the visit and all children with `visit_id`.
4. `ScheduleService::completeForVisit($visit)` and `completeForVaccination()` for each vaccine.
5. If `next_visit_date` differs from the next open item's due date, reschedule that item.
6. Update `babies.current_feeding_type` from baby checkups.
7. After commit fire: `VisitRecorded`; `EmergencyDangerSign` if any; `ReferralCreated` per referral; `SevereComplicationRecorded` (module 4) per severe complication, which re-runs the risk service.

Idempotency: a visit with a `uuid` that already exists returns the existing visit (no duplicate), so a phone retrying a sync is safe (module 10).

## 5. Vital-sign alerts

Thresholds are system settings (DECIDED default, TC-32). Values confirmed from WHO sources are seeded; the rest are `null`, and an alert is only computed when its threshold is set. The clinical lead can change any of them and fill the empty ones (TC-37).

| Setting key | Rule | Seeded value | Source |
|-------------|------|--------------|--------|
| `alerts.bp_systolic_high`, `alerts.bp_diastolic_high` | alert at or above either | 140 / 90 mmHg | WHO pre-eclampsia fact sheet (hypertension is blood pressure ≥140/90 mm Hg): https://www.who.int/news-room/fact-sheets/detail/pre-eclampsia |
| `alerts.baby_temperature_high` | alert at or above | 37.5 °C (axillary) | WHO IMCI chart booklet, young infant: fever 37.5 °C or above: https://www.afro.who.int/sites/default/files/2017-06/cah%20Chart%20booklet.pdf |
| `alerts.baby_temperature_low` | alert below | 35.5 °C (axillary) | same source: low body temperature less than 35.5 °C |
| `alerts.baby_respiratory_rate_high` | alert at or above | 60 breaths per minute (babies under 2 months) | same source: fast breathing 60 per minute or more |
| `alerts.temperature_high`, `alerts.temperature_low` (mother) | at or above / below | `null` | not confirmed from an official source (TC-37) |
| `alerts.pulse_high` (mother) | at or above | `null` | as above (TC-37) |
| `alerts.fetal_hr_low`, `alerts.fetal_hr_high` | outside | `null` | as above (TC-37) |

When an alert is computed: `has_alerts = true`, the value is highlighted in the form and visit view, and the form suggests a referral. No automatic referral.

## 6. Editing and deleting visits

| Action | Who | Rule |
|--------|-----|------|
| Edit within lock (`visits.edit_lock_hours` after `created_at`, DECIDED default 48, TC-15) | the recorder while the mother is still visible to her, or a supervisor of the mother's clinic | `visits.record` |
| Edit after lock | supervisor or clinical lead | `visits.amend_locked`; `amendment_reason` required; sets `amended_at/by` |
| Soft delete within lock | the recorder | reason required; undoes schedule completion (module 6) |
| Soft delete after lock | `visits.amend_locked` | reason required |
| Change visit type or subject | nobody | delete and re-record instead |

Every edit writes old and new values to the audit log.

## 7. Permissions per action

Scope: the visit's mother must be visible to the user (`Mother::visibleTo`, module 4). A midwife can view and record visits only for mothers assigned to her.

| Action | Permission |
|--------|------------|
| View visits, referrals, follow-ups | `visits.view` (restricted rows need `health.view_sensitive`) |
| Record a visit with all its parts | `visits.record` + `health.record` |
| Create or update a referral | `referrals.manage` |
| Record a follow-up attempt | `followups.record` |
| Close a follow-up by hand | `followups.record` + supervisor role |
| Amend or delete after lock | `visits.amend_locked` |

## 8. Screens (dashboard)

| Screen | Content |
|--------|---------|
| Record visit | choose mother or baby, visit type, schedule item (open items listed, nearest first); sections: vitals and checks (by type), fetal observations (one card per fetus), lab results, danger sign checklist, vaccines given (vaccine, dose, batch number), medicines and supplements, complications or illnesses, referral, counselling, next visit date |
| Joint postnatal visit | mother PNC section + one baby checkup section per live baby; saves one visit per subject with the same `visit_group_uuid` |
| Visit detail | everything recorded, alerts highlighted, restricted parts hidden without permission, amendment history |
| Visits tab on mother and baby records | list with date, type, schedule item, performer, danger sign and alert badges |
| Referrals list | filters: status, urgency, overdue, clinic, to facility, date; actions: update status, record outcome |
| Missed-visit follow-up worklist | open follow-ups for mothers visible to the user (for a midwife: her assigned mothers), grouped by mother, high risk first; shows item, days overdue, phone, past attempts; action: record attempt |

## 9. Edge cases

- ANC visit after the pregnancy is delivered: rejected (use a PNC visit).
- Visit recorded offline 10 days ago, synced today: accepted with `recorded_late = true`; status calculations use `visit_date`.
- Two midwives record the same scheduled visit offline: both visits are saved (different uuids); the first to sync completes the item; the second is saved as unscheduled and flagged "Possible duplicate visit" for a supervisor to review (same subject and date).
- Vaccine dose already recorded: the duplicate rule in module 4 rejects it with the earlier date.
- Danger sign present but no referral possible (no transport): user skips with a reason.
- Visit for a baby who has died: rejected.

## Acceptance criteria

Visits
- [ ] An ANC visit for a mother without an active pregnancy fails; a PNC visit needs a delivered pregnancy.
- [ ] A visit date in the future or before registration fails; a baby visit before birth fails.
- [ ] Diastolic higher than systolic fails; systolic 300 fails the range.
- [ ] Two fetal observations are accepted for a twin pregnancy; a third fails.
- [ ] An ANC visit computes `gestation_weeks` from the EDD.
- [ ] Saving an ANC visit completes the matching schedule item (module 6 rules).
- [ ] Re-sending a visit with an existing uuid returns the same visit and creates nothing new.
- [ ] A joint postnatal visit creates one mother visit and one visit per baby with the same group uuid.
- [ ] A visit entered 5 days after its date has `recorded_late = true`.

Checks, results, vaccines, medicines
- [ ] Saving without answering every danger sign fails.
- [ ] A present danger sign with `suggests_referral` and no referral fails unless a skip reason is given.
- [ ] An emergency danger sign notifies the clinic supervisors, the mother's other assigned midwives and the clinical lead; with `sms.enabled` true, each clinic supervisor gets one SMS with no health details.
- [ ] A vaccine given at a visit without a batch number fails; with one, it completes the matching vaccine schedule item.
- [ ] Iron and folic acid given at a visit creates a medication row linked to the visit.
- [ ] An HIV result is encrypted, marked restricted and hidden from users without `health.view_sensitive`.
- [ ] A `select` lab result outside the type's options fails.
- [ ] With the seeded 140/90, BP 150/95 and BP 130/92 both set `has_alerts = true`; BP 130/85 sets none; with both BP settings changed to null, no BP alert is computed.
- [ ] A newborn with axillary temperature 35.4 °C or breathing 62 per minute gets an alert; 36.8 °C and 48 per minute get none.
- [ ] A positive restricted test result prompts a referral and notifies the clinic supervisor without naming the test.
- [ ] A baby checkup with weight creates a growth row and updates the baby's feeding type.

Referrals
- [ ] A referral needs a destination clinic or free-text destination and a reason.
- [ ] Default follow-up dates: emergency same day, urgent +1, routine +7.
- [ ] `referred → arrived` then outcome sets `closed_at`; `arrived → referred` is not allowed.
- [ ] The overdue job notifies the midwife once a day, at most 3 times.

Follow-up
- [ ] `ScheduleItemMissed` creates one follow-up assigned to the mother's primary midwife and notifies all her assigned midwives; a second event for the same item creates nothing.
- [ ] Completing the item late closes the follow-up as `resolved`.
- [ ] An attempt with `reached_will_come` and a new date reschedules the item.
- [ ] Three `not_reached` attempts close the follow-up as `closed_unreachable` and notify supervisors.
- [ ] `wrong_number` flags the mother's phone until it is edited.

Editing and access
- [ ] The recorder can edit within 48 hours; after that only `visits.amend_locked` with a reason.
- [ ] Deleting a visit puts its schedule item back to a status from dates.
- [ ] A midwife cannot view or record a visit for a mother who is not assigned to her, even at her own clinic; a second assigned midwife can.
- [ ] A clinic supervisor can view and record visits for every mother at her clinic.

## Out of scope

- SMS for missed visits and reminders (module 8). Reports (module 9). Sync protocol (module 10).
- Automatic clinical decisions: every threshold and follow-on action is a prompt for the midwife; nothing clinical happens automatically.

## Decisions and open items for this module

Decided defaults: TC-15 edit lock, TC-19 checklists, counselling, mood question, positive-result prompt, TC-32 alert thresholds (WHO-based where confirmed) and emergency SMS, TC-33 follow-up days and attempts. Visit access follows the DECIDED mother scope (TC-25). Still open: TC-37 (mother temperature, pulse and fetal heart rate thresholds; clinical sign-off).
