# Module 5: Birth, Delivery and Baby Records

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Record each birth (the delivery) and keep a full health record for every baby: birth details, condition at birth, sex, weight and length, twins or more, birth defects, feeding, conditions, allergies, medications, vaccinations, illnesses and growth over time. Saving a delivery closes the pregnancy and starts the postnatal and newborn schedules (module 6).

The delivery record lives here (not in module 7) because a baby cannot exist without it.

## Depends on

- Module 4: mothers, pregnancies, obstetric histories, and the shared subject tables (`health_conditions`, `allergies`, `medications`, `complications`, `vaccinations`), which babies reuse with `subject_type = baby`.
- Module 2: lookups (`complication_types` with `applies_to` delivery or baby, `condition_types` with `applies_to` baby, `vaccines` for babies, `illness_types`), clinics, settings.
- Module 3: users, scope.

## 1. Model overview

```
pregnancies 1 ─── 0..1 deliveries
deliveries 1 ─── n babies               (one per baby born, live or stillborn)
mothers 1 ─── n babies
babies 1 ─── n growth_measurements
babies 1 ─── n illnesses
babies 1 ─── n health_conditions | allergies | medications | complications | vaccinations   (subject_type = baby)
```

All tables here have `uuid`, timestamps, `deleted_at`, `created_by`, `updated_by`, `version` and `Auditable`.

## 2. Enums

| Enum | Values |
|------|--------|
| `DeliveryPlaceType` | `facility`, `home`, `on_the_way`, `other` |
| `AttendantType` | `project_midwife`, `other_skilled` (doctor, nurse or midwife not in this project), `traditional_birth_attendant`, `family_member`, `none`, `unknown` |
| `DeliveryMode` | `spontaneous_vaginal`, `assisted_vaginal`, `breech_vaginal`, `caesarean`, `unknown` |
| `MotherDeliveryOutcome` | `well`, `complication`, `referred`, `died` |
| `DeliveryInfoSource` | `recorded_at_birth`, `facility_record`, `mother_report` |
| `Sex` (from module 3) | `female`, `male` (plus `undetermined` for babies, enum `BabySex`) |
| `BirthOutcome` | `live_birth`, `stillbirth` |
| `BabyStatus` | `alive`, `died`, `transferred_out`, `lost_to_follow_up`, `not_applicable` (stillbirth) |
| `FeedingType` | `exclusive_breastfeeding`, `mixed`, `replacement_only`, `not_feeding`, `unknown` |
| `IllnessOutcome` | `recovered`, `ongoing`, `referred`, `died`, `unknown` |
| `TreatedAt` | `home`, `project_visit`, `facility`, `not_treated` |
| `MeasurementSource` | `project_visit`, `facility_record`, `card` |

## 3. Tables

### 3.1 `deliveries`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| pregnancy_id | FK pregnancies | yes | unique among non-deleted rows; pregnancy must be `active` (or created as `delivered` by the "Already delivered" registration) |
| mother_id | FK mothers | yes | must match the pregnancy's mother |
| delivery_date | date | yes | not in the future; not before LMP + 20 weeks (warning below 28 weeks: "very early, check date") |
| delivery_time | time | no | local display time (`Africa/Juba`), not UTC, because it is a clinical fact read from a card; documented exception to Conventions 2 |
| place_type | enum DeliveryPlaceType | yes | |
| facility_id | FK facilities, nullable | if place `facility` | any clinic, active or not |
| place_other_text | string 150 | if place `other` | |
| attendant_type | enum AttendantType | yes | |
| attended_by_user_id | FK users, nullable | if attendant `project_midwife` | must be a midwife |
| attendant_name | string 150 | no | for non-project attendants |
| delivery_mode | enum DeliveryMode | yes | |
| labour_duration_hours | decimal(4,1) | no | 0 to 72 |
| estimated_blood_loss_ml | smallint | no | 0 to 5000 |
| placenta_complete | bool | no | |
| babies_born_count | tinyint | yes | 1 to 5; must equal the number of baby rows saved with it |
| mother_outcome | enum MotherDeliveryOutcome | yes | |
| mother_death_date | date | if outcome `died` | |
| source | enum DeliveryInfoSource | yes | |
| recorded_late | bool | yes | computed on save: true when recorded more than 7 days after delivery_date (DEFAULT 7) |
| recorded_by | FK users | yes | |
| notes | text | no | |

Delivery complications (for example heavy bleeding, prolonged labour, retained placenta) are rows in `complications` with `subject_type = mother`, `pregnancy_id` set, type `applies_to = delivery`. Medicines given at delivery are rows in `medications`. Both are entered in the same form.

`babies_born_count` vs the pregnancy's `fetuses_count`: a difference is allowed but shows a warning "Expected n babies, recorded m".

### 3.2 `babies`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| baby_number | string 40 | yes | `{mother_number}-{birth_order}` (for example `JUBA01-27-00042-1`); server-generated, null until synced if created offline; format DECIDED default (TC-13) |
| mother_id | FK mothers | yes | |
| delivery_id | FK deliveries | yes | |
| birth_order | tinyint | yes | 1 for a single baby; 1..n for multiples; unique per delivery |
| birth_outcome | enum BirthOutcome | yes | |
| first_name | string 80 | no | babies are often named later |
| last_name | string 80 | no | |
| sex | enum BabySex | yes | |
| birth_date | date | yes | copied from the delivery; kept in sync if the delivery date changes |
| birth_time | time | no | copied from the delivery |
| gestation_weeks_at_birth | tinyint | yes | calculated from the pregnancy EDD (`floor((birth_date − (edd − 280)) / 7)`), editable if known better; 20 to 45 |
| is_preterm | bool | yes | computed: `gestation_weeks_at_birth < clinical.preterm_weeks` (DEFAULT 37, WHO definition; DECIDED default, TC-19) |
| birth_weight_g | smallint | no | 300 to 6500 (plausibility, not clinical) |
| is_low_birth_weight | bool | no | computed: `birth_weight_g < clinical.low_birth_weight_g` (DEFAULT 2500, WHO definition; DECIDED default, TC-19); null if weight unknown |
| birth_length_cm | decimal(4,1) | no | 25 to 65 |
| head_circumference_cm | decimal(4,1) | no | 20 to 45 |
| apgar_1min | tinyint | no | 0 to 10 |
| apgar_5min | tinyint | no | 0 to 10 |
| cried_at_birth | bool | no | |
| needed_resuscitation | bool | no | |
| breastfed_within_1_hour | bool | no | live births only |
| birth_defects_present | bool | yes | default false; if true, at least one `health_conditions` row with a `congenital` type is required |
| current_feeding_type | enum FeedingType | yes for live births | default `unknown`; updated from each checkup (module 7) |
| no_known_allergies | bool | yes | default false |
| status | enum BabyStatus | yes | `alive` for live births, `not_applicable` for stillbirths |
| death_date | date | if status `died` | not before birth_date |
| death_cause | text, encrypted | no | |
| caregiver_name | string 150 | if the mother died | |
| caregiver_relationship | string 50 | if the mother died | |
| caregiver_phone | text, encrypted | no | E.164 |
| caregiver_phone_hash | char 64 | no | |
| birth_registration_done | bool | no | civil birth registration |
| notes | text | no | |

Rules for stillbirths (`birth_outcome = stillbirth`):
- Only these columns may be filled: mother, delivery, birth order, sex, birth date, gestation weeks, birth weight, notes, birth defects.
- No schedule, no SMS, not counted in "babies under follow-up".
- Counted in delivery and outcome reports (module 9).

### 3.3 `growth_measurements`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| baby_id | FK babies | yes | live birth, status not `not_applicable` |
| measured_on | date | yes | not before birth date, not in the future |
| age_days | smallint | yes | computed: measured_on − birth_date |
| weight_kg | decimal(5,2) | one of the measurements | 0.3 to 30 |
| length_cm | decimal(4,1) | | 25 to 120 |
| head_circumference_cm | decimal(4,1) | | 20 to 60 |
| muac_cm | decimal(4,1) | | arm measurement; 5 to 25; the form shows it from `clinical.muac_from_months` (DEFAULT 6) of age (DECIDED default, TC-19) |
| source | enum MeasurementSource | yes | |
| measured_by | FK users, nullable | if source `project_visit` | |
| visit_id | FK visits, nullable | no | column added in module 7 |
| weight_for_age_z | decimal(4,2) | no | computed on save from WHO Child Growth Standards (below) |
| length_for_age_z | decimal(4,2) | no | computed on save |
| weight_for_length_z | decimal(4,2) | no | computed on save |
| notes | string 255 | no | |

Rules:
- At least one measurement column is required.
- A weight lower than the previous measurement after `growth.weight_drop_after_days` (DEFAULT 14) days of age shows a warning "Weight went down since <date>" and fires `BabyWeightDropped` (in-app notification to the baby's mother's assigned midwives and her clinic supervisors). DECIDED default (TC-30).
- Growth standards: DECIDED default (TC-30). Z-scores use the WHO Child Growth Standards (birth to 5 years), by sex, from the official WHO tables (for example weight-for-age, boys: https://www.who.int/docs/default-source/child-growth/child-growth-standards/indicators/weight-for-age/sft-wfa-boys-z-0-5.pdf). Store the WHO LMS tables for weight-for-age, length/height-for-age and weight-for-length/height in a seeded table `growth_standards` (`indicator`, `sex`, `age_days` or `length_cm`, `l`, `m`, `s`) imported from WHO's published files, and compute z with the LMS formula. Flags shown on the Growth tab: below −2 is "low" (underweight, stunted or wasted for the matching indicator), below −3 is "very low". The growth chart draws the WHO median and the −2 and −3 lines. Raw values are always kept. A flag is a prompt for the midwife; it creates nothing automatically.

### 3.4 `illnesses`

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id, uuid | | yes | |
| baby_id | FK babies | yes | |
| illness_type_id | FK illness_types | yes | lookup added in module 2 |
| other_name | string 150 | if type `other` | |
| onset_date | date | yes | not before birth, not in the future |
| severity | enum Severity | yes | |
| symptoms | text | no | |
| treatment | text | no | |
| treated_at | enum TreatedAt | yes | |
| referral_id | FK referrals, nullable | no | column added in module 7 |
| visit_id | FK visits, nullable | no | column added in module 7 |
| outcome | enum IllnessOutcome | yes | default `ongoing` |
| resolved_date | date | if outcome `recovered` | |

Outcome `died` requires the baby's status to be set to `died` in the same save (the form does both).

## 4. Delivery flow (service `DeliveryService::record(array $payload, User $by)`)

One transaction:
1. Validate the delivery and every baby row.
2. Create the delivery.
3. Create one baby per entry with `birth_order` 1..n.
4. Create complications and medications entered on the form.
5. Pregnancy: `status = delivered`, `outcome_date = delivery_date`.
6. Update `obstetric_histories` for the next pregnancy (definitions DECIDED default, TC-19):
   - `previous_pregnancies_count` +1
   - `previous_births_count` +1 if gestation ≥ `clinical.birth_count_min_weeks` (DEFAULT 28)
   - `stillbirths_count` + number of stillborn babies
   - `caesarean_count` +1 if mode `caesarean`; `assisted_deliveries_count` +1 if `assisted_vaginal`
   - `preterm_births_count` +1 if any baby is preterm; `low_birth_weight_count` + number of low-weight babies
   - `had_heavy_bleeding_after_birth` true if a heavy-bleeding complication was recorded
   - `last_delivery_date = delivery_date`
7. If `mother_outcome = died`: mother `status = deceased`, `deceased_date = mother_death_date`; each live baby needs caregiver name and relationship.
8. Fire events after commit:
   - `DeliveryRecorded` (module 6: cancel remaining pregnancy items, create postnatal mother schedule unless the mother died; module 8: stop pregnancy tips).
   - `BabyRegistered` for each live baby (module 6: baby schedule; module 8: `baby_welcome` SMS if SMS consent).
   - `MotherDied` when applicable (module 6 cancels her items; module 8 stops her SMS; supervisors notified).

Editing a delivery:
- Changing `delivery_date` updates every baby's `birth_date`, recalculates `age_days` on growth rows and gestation, and fires `BirthDateChanged` (module 6 recalculates postnatal and baby schedules).
- Adding or removing a baby after saving: only by supervisor or clinical lead (`visits.amend_locked`), with a reason in the audit row.
- Deleting a delivery: not allowed once any postnatal or baby visit exists. Otherwise soft delete by `mothers.delete`, which also sets the pregnancy back to `active` and reverses step 6.

## 5. Baby status changes

| From | To | Rule |
|------|----|------|
| alive | died | `death_date` required; cancels future schedule items (module 6); stops baby SMS; if death within 28 days of birth, `neonatal_deaths_count` +1 on the mother's history; notifies supervisors |
| alive | transferred_out | reason required; cancels future items |
| alive | lost_to_follow_up | supervisor only (module 7 follow-up) |
| lost_to_follow_up, transferred_out | alive | supervisor or midwife |
| died, not_applicable | any | not allowed |

## 6. Permissions per action

Scope: the baby's mother must be visible to the user (`Mother::visibleTo`, module 4). A midwife sees only babies of mothers assigned to her.

| Action | Permission |
|--------|------------|
| List babies, open a baby record (writes `viewed` audit row) | `babies.view` |
| Record a delivery and its babies | `babies.create` + `health.record` |
| Edit baby profile (name, sex, caregiver) | `babies.update` |
| Edit birth details within the edit lock (`visits.edit_lock_hours`) | `babies.update` + `health.record` |
| Edit birth details after the lock, add or remove a baby | `visits.amend_locked` |
| Add growth, illnesses, conditions, allergies, medications, complications, vaccinations | `health.record` |
| See restricted rows | `health.view_sensitive` |
| Change baby status | `babies.update`; `lost_to_follow_up` needs supervisor role |

## 7. Screens (dashboard)

| Screen | Content |
|--------|---------|
| Record delivery (from the mother record) | delivery section, complications, medicines, then one card per baby (add another baby button); "Mother died" toggles caregiver fields |
| Babies list | search by baby number, name, mother name or number; filters: clinic, midwife, age band, sex, preterm, low birth weight, status, vaccine overdue (module 6); columns: number, name, age, mother, clinic, weight trend, next due item, status |
| Baby record, tabs | Summary (age, birth facts, alerts), Birth, Growth (table and chart), Conditions and birth defects, Allergies, Medications, Vaccinations, Illnesses, Complications, Schedule (module 6), Visits (module 7), Activity |
| Mother record | adds a "Delivery and babies" tab listing each delivery and its babies |

## 8. Edge cases

- Twins: one delivery, two babies, birth_order 1 and 2, each with its own schedule.
- One twin stillborn: two baby rows, one `stillbirth`; only the live baby gets a schedule; the welcome SMS is not sent if any baby was stillborn or died at birth, and no tips about that baby are ever sent (DECIDED default, TC-22).
- Mother registered after birth: registration "Already delivered" goes straight to this delivery form, with `source = mother_report` allowed.
- Baby born before the mother was registered in this system and delivery details unknown: allowed with `delivery_mode = unknown`, `attendant_type = unknown`.
- Mother died at delivery: babies continue with caregiver contacts and their schedules; the babies stay visible to the mother's assigned midwives. DECIDED default (TC-31): no SMS to caregivers in the pilot, because the caregiver has not given SMS consent; the midwife follows up in person or by phone. Adding caregiver SMS later needs a caregiver consent record first.
- Baby name added later: editing the name does not change `baby_number`.
- Wrong sex recorded: editable by `babies.update`, audited.

## Acceptance criteria

Delivery
- [ ] Recording a delivery for a pregnancy that is not `active` fails (except the "Already delivered" registration flow).
- [ ] A second delivery for the same pregnancy fails.
- [ ] `babies_born_count = 2` with only one baby row fails.
- [ ] Place `facility` without a clinic fails; attendant `project_midwife` without a midwife fails.
- [ ] A delivery recorded 10 days late has `recorded_late = true`.
- [ ] Saving sets the pregnancy to `delivered`, updates the obstetric history counts as in section 4 step 6, and fires `DeliveryRecorded` and one `BabyRegistered` per live baby after commit.
- [ ] Caesarean delivery adds 1 to `caesarean_count`.
- [ ] `mother_outcome = died` sets the mother to `deceased` and requires caregiver details for each live baby.
- [ ] Changing the delivery date updates the babies' birth dates and fires `BirthDateChanged`.
- [ ] A delivery with postnatal visits cannot be deleted; without, deleting reverses the history counts and sets the pregnancy back to `active`.

Babies
- [ ] `baby_number` is the mother number plus birth order and is assigned at sync for offline records.
- [ ] Gestation at birth is calculated from the EDD; 36 weeks sets `is_preterm = true`; 2400 g sets `is_low_birth_weight = true`.
- [ ] A stillbirth row rejects APGAR, feeding and caregiver fields and gets status `not_applicable` and no schedule.
- [ ] `birth_defects_present = true` without a congenital condition row fails.
- [ ] A mother-only condition type cannot be added to a baby; a baby vaccine dose before the birth date fails.
- [ ] Baby status `died` within 28 days adds 1 to the mother's `neonatal_deaths_count` and fires an event that cancels the baby's future schedule items.

Growth and illness
- [ ] A growth row with no measurements fails; a weight of 45 kg fails the plausibility range.
- [ ] A lower weight than the previous measurement after day 14 shows a warning and notifies the assigned midwives and the clinic supervisor.
- [ ] A boy weighing 2.5 kg at birth gets `weight_for_age_z` of about −2 (WHO table) and the "low" flag below −2.
- [ ] Changing `clinical.preterm_weeks` or `clinical.low_birth_weight_g` changes how new babies are flagged.
- [ ] `age_days` is calculated from the birth date.
- [ ] An illness with outcome `died` without updating the baby status fails.

Access
- [ ] A midwife sees babies only of mothers assigned to her (`Mother::visibleTo`, module 4); opening a baby writes a `viewed` audit row.
- [ ] Editing birth details after the edit lock needs `visits.amend_locked`.

## Out of scope

- Baby schedules (module 6), baby checkup visits (module 7), SMS (module 8).
- Civil birth registration integration.

## Decisions for this module

Decided defaults: TC-13 baby number, TC-19 thresholds (WHO preterm and low birth weight), TC-22 no messages after a loss, TC-30 WHO growth standards and weight-drop rule, TC-31 no SMS to caregivers. Clinical lead sign-off on the lists: TC-37.
