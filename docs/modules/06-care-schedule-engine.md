# Module 6: Care Schedule Engine

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Turn the approved schedule templates (module 2) into real dates for each mother and baby: antenatal contacts, delivery due date, postnatal contacts, baby checkups and vaccine doses. Keep every item's status (upcoming, due, completed, missed, cancelled) up to date, recalculate when dates or risk change, and feed missed items to the follow-up list (module 7) and SMS (module 8).

The engine never decides clinical timing itself. All timing comes from templates.

## Depends on

- Module 2: `schedule_templates`, `schedule_template_items`, `vaccines`, settings (`schedule.allow_draft_templates`, display timezone).
- Module 4: mothers, pregnancies, risk events, vaccinations, pregnancy events.
- Module 5: deliveries, babies, delivery and baby events.

## 1. Key rule: what "today" means

All date logic uses today's date in the display timezone (`Africa/Juba`), not UTC. Use one helper `App\Support\Today::date(): CarbonImmutable`. Tests freeze it.

## 2. Enums

| Enum | Values |
|------|--------|
| `ScheduleItemStatus` | `upcoming`, `due`, `completed`, `missed`, `cancelled` |
| `ScheduleCancelReason` | `delivered`, `pregnancy_ended`, `recalculated`, `no_longer_high_risk`, `now_high_risk`, `subject_died`, `transferred_out`, `lost_to_follow_up`, `template_replaced`, `past_catch_up_age`, `consent_withdrawn`, `manual` |
| `ScheduleCompletedBy` | `visit`, `vaccination`, `delivery`, `manual` |

Reused from module 2: `ScheduleEventType`, `ScheduleAnchor`, `ScheduleCondition`, `ScheduleAppliesTo`.

## 3. Table `schedule_items`

Created only by the server (phones never create them), but phones receive them by sync, so they have a `uuid`.

| Column | Type | Required | Rules |
|--------|------|----------|-------|
| id | bigint | yes | |
| uuid | char 36 | yes | server-generated |
| subject_type | string | yes | `mother` or `baby` (morph map) |
| subject_id | bigint | yes | |
| mother_id | FK mothers | yes | the mother (also for baby items), used for scope and SMS |
| pregnancy_id | FK pregnancies, nullable | for pregnancy and postnatal items | |
| baby_id | FK babies, nullable | for baby items | |
| applies_to | enum ScheduleAppliesTo | yes | `pregnancy`, `postnatal_mother`, `baby` |
| schedule_template_id | FK schedule_templates, nullable | null for manual items | |
| schedule_template_item_id | FK schedule_template_items, nullable | null for manual items | |
| event_type | enum ScheduleEventType | yes | copied from template item |
| label | string 150 | yes | copied from template item (or typed for manual items) |
| vaccine_id | FK vaccines, nullable | if `vaccine_dose` | |
| dose_number | tinyint | if `vaccine_dose` | |
| condition | enum ScheduleCondition | yes | copied, used when risk changes |
| send_reminder | bool | yes | copied |
| anchor_date | date | yes | the LMP, EDD, delivery date or birth date used |
| due_date | date | yes | |
| window_start | date | yes | `due_date − window_before_days` |
| window_end | date | yes | `due_date + window_after_days`; `>= window_start` |
| original_due_date | date | no | set when rescheduled by hand |
| reschedule_reason | string 255 | no | |
| is_manual | bool | yes | default false; true for extra visits added by staff |
| status | enum ScheduleItemStatus | yes | |
| status_changed_at | datetime | yes | |
| completed_by | enum ScheduleCompletedBy | if completed | |
| completed_visit_id | FK visits, nullable | | column added in module 7 |
| completed_vaccination_id | FK vaccinations, nullable | | |
| completed_on | date | if completed | the visit or vaccination date |
| completed_late | bool | yes | default false; true if completed after `window_end` |
| missed_on | date | if missed (and kept after late completion) | first day after `window_end` |
| cancel_reason | enum ScheduleCancelReason | if cancelled | |
| open_key | string 120, generated, nullable | | stored generated column: `CONCAT(subject_type, ':', subject_id, ':', schedule_template_item_id)` when status is not `cancelled` and template item is not null, else NULL. Unique index. Stops duplicate open items from the same template item (MySQL has no partial unique index) |
| created_by | FK users, nullable | | null when created by the engine |
| timestamps, deleted_at, version | | | |

Also add `vaccinations.schedule_item_id` (FK, nullable) in this module's migration.

Add to `pregnancies` in this module: `schedule_status` enum (`pending`, `generated`, `not_needed`), default `pending`.
Add to `babies` in this module: `schedule_status` enum (`pending`, `generated`, `not_needed`), default `pending` (`not_needed` for stillbirths).

Indexes: (`status`, `window_start`), (`status`, `window_end`), `mother_id`, `baby_id`, `pregnancy_id`, `due_date`, (`subject_type`, `subject_id`).

## 4. Status rules

Status from dates (for items not `completed` or `cancelled`):

| Condition (today = `Today::date()`) | Status |
|-------------------------------------|--------|
| today < window_start | `upcoming` |
| window_start ≤ today ≤ window_end | `due` |
| today > window_end | `missed` |

Transitions:

| From | To | Trigger |
|------|----|---------|
| upcoming | due | daily job, when today reaches window_start |
| upcoming, due | missed | daily job, when today passes window_end; fires `ScheduleItemMissed` |
| upcoming, due, missed | completed | a matching visit, vaccination or delivery (section 7); from `missed` sets `completed_late = true` and keeps `missed_on` |
| upcoming, due, missed | cancelled | events in section 6, or manual cancel |
| completed | upcoming/due/missed | only when the visit or vaccination that completed it is deleted; status recalculated from dates |
| cancelled | any | never; the engine creates a new item instead |

Daily job `schedule:refresh-statuses`, runs at 00:10 display time, chunked by 500, idempotent. It only moves `upcoming → due` and `upcoming/due → missed`. Each move to `missed` fires `ScheduleItemMissed` once (guarded by the status change itself).

## 5. Generating items

Service `ScheduleGenerator` with methods `forPregnancy(Pregnancy)`, `forPostnatal(Pregnancy)`, `forBaby(Baby)`.

Template choice:
1. The `approved` template for the `applies_to`.
2. If none and `schedule.allow_draft_templates` is true, the newest `draft` template.
3. If none usable: create nothing, set `schedule_status = pending`, and show a banner on the record "No approved schedule template". The job `schedule:generate-pending` (hourly) retries all `pending` records once a template exists.

For each active template item:
1. Skip if the item's `condition` does not fit the current risk level (`high_risk_only` needs high risk; `not_high_risk` needs normal).
2. Anchor date:
   - `lmp`: pregnancy `lmp_date`, or `edd_date − 280 days` if LMP unknown.
   - `edd`: pregnancy `edd_date`.
   - `delivery_date`: delivery `delivery_date`.
   - `birth_date`: baby `birth_date`.
3. `due_date = anchor + offset_months (calendar months) + offset_days`; window from the item's before and after days. Example: birth date 2027-01-15 with `offset_months = 9` gives 2027-10-15.
4. Late registration rule (DECIDED default, TC-21 and TC-18):
   - Pregnancy, postnatal and checkup items whose `window_end` is before the registration date (for pregnancy) or before the record's creation date (postnatal and baby) are not created.
   - Baby vaccine items whose window already passed are created with status `missed` so they show as catch-up doses, unless a matching vaccination already exists (then `completed`). Catch-up limit: if the baby is older than the vaccine's `catch_up_max_age_months` (module 2, DEFAULT 59), the item is created as `cancelled` with reason `past_catch_up_age` instead of `missed`. The nightly `schedule:refresh-statuses` job does the same for open or missed items that pass that age.
   - The first pregnancy contact still open after registration is never skipped: if every ANC item's window has passed except the delivery item, one extra item "ANC contact (first visit after late registration)" is created due today, so every mother gets at least one contact.
5. If a vaccination row for the same subject, vaccine and dose already exists, create the item as `completed` with `completed_by = vaccination`.
6. Status from dates (section 4) for the rest. Creating an item as `missed` here does not fire `ScheduleItemMissed` (no SMS for doses missed before registration).
7. Save the template id on the pregnancy (`schedule_template_id`) and set `schedule_status = generated`.

The generator is idempotent: running it twice creates no duplicates (the `open_key` unique index also enforces this).

## 6. Event handling (listeners, queued)

| Event (from) | What the engine does |
|--------------|----------------------|
| `PregnancyCreated` (4) | `forPregnancy` (status `active` only) |
| `PregnancyDatesChanged` (4) | recalculate open pregnancy items (section 6.1) |
| `MotherBecameHighRisk` (4) | add `high_risk_only` items whose `window_end ≥ today`; cancel open `not_high_risk` items with `due_date ≥ today` (reason `now_high_risk`) |
| `MotherNoLongerHighRisk` (4) | cancel open `high_risk_only` items with `due_date ≥ today` (reason `no_longer_high_risk`); add `not_high_risk` items whose `window_end ≥ today` |
| `PregnancyStatusChanged` to `ended_early` (4) | cancel all open pregnancy items (reason `pregnancy_ended`). If `schedule.pnc_after_early_loss` is true (DECIDED default true, TC-21), generate the postnatal mother items from the approved postnatal template with anchor `outcome_date`, with `send_reminder = false` on each item so no reminder SMS is sent about a loss; the midwife follows up in person |
| `PregnancyStatusChanged` to `transferred_out` (4) | cancel open items (reason `transferred_out`) |
| `PregnancyStatusChanged` to `lost_to_follow_up` (4) | cancel open items with `due_date ≥ today` (reason `lost_to_follow_up`); missed items stay missed |
| `PregnancyStatusChanged` back to `active` (4) | run `forPregnancy` again for future items |
| `DeliveryRecorded` (5) | mark the `delivery_due` item `completed` (`completed_by = delivery`); cancel other open pregnancy items (reason `delivered`); `forPostnatal` unless the mother died |
| `BabyRegistered` (5) | `forBaby` (live births only) |
| `BirthDateChanged` (5) | recalculate open postnatal and baby items (section 6.1) |
| `MotherDied` (5) | cancel all her open items (reason `subject_died`) |
| `BabyDied` / baby transferred (5) | cancel the baby's open items |
| Mother transfer outside the system (4) | cancel her and her babies' open items (reason `transferred_out`) |

### 6.1 Recalculation when dates change

For each open item (`upcoming`, `due`, `missed`) with a template item and no `original_due_date` (not rescheduled by hand):
1. Recompute anchor, due date and window.
2. If the new `window_end` is before today and the item was not already `missed`: cancel it (reason `recalculated`) instead of marking it missed. No missed SMS.
3. Otherwise update dates and status from dates. An item that was `missed` and now has a window that includes today goes back to `due` and clears `missed_on`.
4. Template items that now apply but have no open or completed item (for example the new dates bring an item into range) are created.
Completed and cancelled items are never changed. Write one audit row per changed item with old and new dates.

## 7. Completion matching

Called by module 7 (visits), module 4 (vaccinations) and module 5 (delivery).

`ScheduleService::completeForVisit(Visit $visit)`:
1. If the visit has `schedule_item_id`, complete that item (it must belong to the same subject and be open; otherwise 422).
2. Otherwise find the open item of the same subject with a matching event type (visit type `anc` → `anc_contact`, `pnc_mother` → `pnc_contact`, `baby_checkup` → `baby_checkup`), choosing in this order:
   a. status `due`, earliest `due_date`;
   b. status `missed`, earliest `due_date`;
   c. status `upcoming` with `window_start − 14 days ≤ visit date` (DEFAULT 14, early visit), earliest.
3. If nothing matches, the visit is saved as unscheduled (no item completed).

`ScheduleService::completeForVaccination(Vaccination $v)`: the open item with the same subject, vaccine and dose number; if none, nothing.

Undo: if a visit or vaccination is soft-deleted, the item it completed returns to a status from dates (section 4).

## 8. Manual changes by staff

| Action | Permission | Rules |
|--------|------------|-------|
| Add an extra visit | `health.record` | `is_manual = true`, event type `anc_contact`, `pnc_contact`, `baby_checkup` or `other`, label, due date (today or later), window days (default 0 before, 7 after) |
| Reschedule one item | `health.record` | only `upcoming`, `due` or `missed`; new due date today or later; reason required; sets `original_due_date` once; window keeps its length; item is then excluded from automatic recalculation |
| Cancel one item | supervisor or clinical lead role + `health.record` | reason `manual` plus a note in the audit row |
| Mark completed without a visit (for example done at another clinic) | `health.record` | `completed_by = manual`, date and note required |

## 9. Template replacement

When a new template version is approved (module 2), existing schedules keep their items (DECIDED default, TC-21). New schedules use the new version. An admin or the clinical lead can move existing schedules to the new version with the command below.

Command `php artisan schedule:apply-template {template_id} --dry-run`:
- For every active pregnancy, postnatal schedule or living baby using an older version of the same `applies_to`: cancel open `upcoming` items (reason `template_replaced`) and generate the new version's items whose `window_end ≥ today`.
- Never touches `due`, `missed` or `completed` items.
- `--dry-run` prints counts per clinic without saving.
- The dashboard has a button for this on the template screen (needs `schedule_templates.approve`), which runs the command as a queued job and shows the result.

## 10. Preview (used in module 4 registration review and module 2 template screen)

`SchedulePreviewService::forPregnancy(lmp?, edd, riskLevel)` and `forBaby(birthDate)` return the list of items (label, due date, window, status from dates) without saving.

## 11. Worklists (queries used by modules 7, 9, 10)

`ScheduleQueries` (all limited to mothers from `Mother::visibleTo($user)`, module 4; a midwife sees only items of her assigned mothers):
- `dueToday(User)`, `dueThisWeek(User)`: status `due`, sorted by high risk first, then `window_end`.
- `missed(User, ?int $days = 30)`: status `missed`, `missed_on` within the last N days, sorted by high risk, then `missed_on`.
- `upcoming(User, int $days = 14)`.
- `forSubject(Model $mother or $baby)`: full timeline.

## 12. Screens (dashboard)

| Screen | Permission | Content |
|--------|------------|---------|
| Schedule tab on mother and baby records | `mothers.view` / `babies.view` | timeline: label, due date, window, status badge, completed by (visit link), late flag; buttons: add extra visit, reschedule, cancel, mark completed |
| Due and missed worklist | `visits.view` | filters: clinic, midwife, status, event type, date range, high risk; columns: mother or baby, item, due date, window end, days overdue, phone available, follow-up status (module 7) |
| Pending schedules | `schedule_templates.manage` | records with `schedule_status = pending` and why |

## Acceptance criteria

Generation
- [ ] With an approved pregnancy template (8 contacts at 12, 20, 26, 30, 34, 36, 38, 40 weeks), a mother registered at LMP + 10 weeks gets 8 contact items plus a `delivery_due` item on the EDD; the first is `upcoming` with due date LMP + 84 days.
- [ ] A mother registered at 22 weeks gets no items whose window ended before her registration date.
- [ ] With no approved template and drafts not allowed, no items are created and `schedule_status = pending`; approving a template and running `schedule:generate-pending` creates them.
- [ ] Running the generator twice creates no duplicates; inserting a duplicate open item directly fails on the unique `open_key`.
- [ ] A `high_risk_only` item is created only for a high-risk pregnancy.
- [ ] A baby registered at 10 weeks old gets past vaccine items as `missed` (or `completed` if a vaccination row exists) and no `ScheduleItemMissed` event.
- [ ] A stillbirth gets no items and `schedule_status = not_needed`.

Statuses
- [ ] With today frozen, the daily job moves an item to `due` on `window_start` and to `missed` on `window_end + 1`, firing `ScheduleItemMissed` exactly once.
- [ ] "Today" uses `Africa/Juba`: at 23:30 UTC on day D, the job treats today as D + 1.
- [ ] Completing a missed item sets `completed_late = true` and keeps `missed_on`.
- [ ] Deleting the visit that completed an item puts the item back to a status from dates.

Events
- [ ] Changing the EDD by +14 days moves every open, non-rescheduled pregnancy item by 14 days and writes audit rows; completed items do not move.
- [ ] Changing the EDD so an upcoming item's window is now in the past cancels it with reason `recalculated` and sends no missed event.
- [ ] Becoming high risk adds future `high_risk_only` items; returning to normal cancels them.
- [ ] Recording a delivery completes the `delivery_due` item, cancels the other open pregnancy items with reason `delivered`, and creates postnatal items; a live baby gets baby items.
- [ ] A mother who died at delivery gets no postnatal items; her babies still get baby items.
- [ ] Baby death cancels the baby's open items with reason `subject_died`.
- [ ] Ending a pregnancy early cancels its open items with reason `pregnancy_ended`.

Matching and manual changes
- [ ] An ANC visit with no item id completes the earliest `due` ANC item; with none due, the earliest `missed`; with none, an upcoming item starting within 14 days; otherwise the visit stays unscheduled.
- [ ] A visit with an explicit item id from another mother fails with 422.
- [ ] A vaccination completes the item with the same vaccine and dose.
- [ ] Rescheduling requires a reason, sets `original_due_date`, and later EDD changes do not move that item.
- [ ] A midwife cannot cancel an item; a supervisor can.

Template replacement
- [ ] `schedule:apply-template --dry-run` changes nothing and prints counts; without dry-run it replaces only `upcoming` items.

Access
- [ ] Worklists return only items of mothers visible to the user: for a midwife, only her assigned mothers, not other mothers at her clinic; high risk first.
- [ ] A baby vaccine item with `offset_months = 9` for a baby born 2027-01-15 is due 2027-10-15.
- [ ] A baby registered at 62 months gets no `missed` vaccine items; they are `cancelled` with `past_catch_up_age`.
- [ ] A mother registered at 39 weeks gets one ANC item due today.
- [ ] A pregnancy that ends early gets postnatal items with no reminders when `schedule.pnc_after_early_loss` is true, and none when false.

## Out of scope

- Recording visits (module 7). Sending reminders (module 8).
- Deciding clinical timing: all from templates (module 2, section 9).

## Decisions and open items for this module

Decided defaults: TC-18 vaccine schedule and catch-up (South Sudan schedule as confirmed), TC-21 visit schedules (WHO 2016 antenatal, WHO 2022 postnatal), late registration, postnatal check after a loss, template versions. Still open: TC-38 (ages of PCV, rotavirus, IPV 2 and Td in pregnancy), TC-37 (clinical sign-off).
