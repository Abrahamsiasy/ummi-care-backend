# Module 9: Dashboard and Reports

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Give supervisors, admins, the clinical lead and partners a live view of follow-up: who is due, who missed a visit, who is high risk, deliveries, vaccines and SMS. Provide exports and the audit log viewer.

Management screens for settings, staff, mothers, babies, visits and messages are already built in modules 2 to 8. This module adds the home page, worklists that combine them, reports and exports.

## Depends on

Modules 2 to 8. UI is plain Laravel Blade views and controllers (DECIDED 24 Dec 2026, TC-02): KPI cards and report tables as Blade pages; no Filament, no Livewire. Pages extend the AdminLTE layout from module 01 section 14 (DECIDED 25 Dec 2026).

## 1. Home page (by role, limited to mothers from `Mother::visibleTo`, module 4)

What each role's numbers cover: a midwife, only her assigned mothers ("My mothers"); a supervisor, every mother at her clinics or areas; admin and clinical lead, everything; a partner viewer, aggregate numbers for her partner's areas (section 3). Data clerks see the same as a supervisor for their clinics but without restricted counts.

KPI cards (date range filter, default this month; clinic and area filters within scope):

| Card | Definition (DECIDED default, TC-34; partners can ask for changes later) |
|------|------------|
| Mothers under follow-up | mothers `active` with an active pregnancy or a living baby under 1 year |
| New registrations | mothers registered in the period |
| Registered in first trimester | share of new pregnancies with `gestation_weeks_at_registration` < 13 |
| Visits due this week / missed (open) | from `schedule_items` |
| On-time visit rate | completed items with `completed_late = false` ÷ items whose window ended in the period |
| High-risk mothers | `is_high_risk = true` |
| Deliveries | deliveries in the period, split by place (facility / home / other) and by attendant (skilled / not) |
| Babies under follow-up, vaccine doses overdue | from babies and schedule items |
| Open referrals, overdue referrals | module 7 |
| Open follow-ups | module 7 |
| SMS sent / delivered / failed, cost | module 8 |
| Staff documents expiring in 60 days | module 3 |

Lists on the home page: today's due and missed (high risk first), emergency danger signs in the last 7 days, overdue referrals.

## 2. Reports (tables with filters, chart where useful, export)

| Report | Content |
|--------|---------|
| Follow-up by clinic and midwife | registered, due, completed on time, late, missed, open follow-ups; per midwife counts use her assigned mothers (a mother with two midwives counts for each, and once in clinic totals) |
| ANC coverage | number of ANC contacts completed per delivered pregnancy (0, 1–3, 4–7, 8+, matching the WHO 2016 eight-contact model in module 2) |
| Postnatal coverage | share of deliveries with a postnatal contact within the first window |
| Deliveries | by place, attendant, mode, outcomes, complications |
| Vaccination | doses due, given on time, given late, overdue, by vaccine and dose |
| Risk and complications | high-risk mothers by factor, complications by type and severity |
| Referrals | by reason, urgency, status, average days to confirmation |
| Missed-visit reasons | from follow-up attempts |
| SMS | by type, status, language, cost |
| Data quality | records with no phone, wrong-number flags, missing history, late entries, possible duplicate visits |

## 3. Identifiable vs aggregate data (DECIDED privacy rule)

- Users with `reports.view_identifiable` (admin, clinical lead, supervisor) see names and numbers in lists, within scope.
- `partner_viewer` sees aggregate numbers only, for their partner's areas (module 2), with no names, numbers, phone or free text. Counts below `reports.small_number_suppression` (DECIDED default 5, TC-17) show as "<5".
- Restricted data (for example HIV results) never appears in any report broken down by person. Aggregate counts of restricted data are shown only to `health.view_sensitive` users. Partners never see restricted counts (`reports.partner_sees_restricted_counts = false`, DECIDED default, TC-17).

## 4. Exports

- CSV and Excel (DEFAULT `maatwebsite/excel` or `openspout`; add to module 1 package table when chosen).
- Every export: queued job, file on the private disk, download link valid 24 hours, `exported` audit row with filters used.
- Table `report_exports`: `id`, `user_id`, `report_key`, `filters` json, `status` (`queued`, `ready`, `failed`, `expired`), `file_path`, `rows_count`, `expires_at`, timestamps.
- Exports respect the same scope and identifiable rules as screens.
- Partner report: DECIDED default (TC-34). A monthly aggregate report (the section 1 cards and section 2 coverage reports, partner's areas only, small-number rule applied) that a `partner_viewer` downloads as PDF or CSV from the dashboard. It is not emailed, so no health figures travel by mail. National reporting (DHIS2) is not part of the pilot.

## 5. Audit log viewer

- `audit.view` only. Filters: user, action, record type, record id, date range, channel. No edit or delete buttons.
- Record pages (mother, baby, staff) link to their filtered audit view.

## 6. Performance

- Report queries use indexed columns from earlier modules. Heavy KPIs are cached for 10 minutes per scope (cache key includes the user's scope hash).
- Lists paginate server-side.

## Acceptance criteria

- [ ] A supervisor's home page counts only mothers at her clinics or clinics in her areas.
- [ ] A midwife's home page counts only mothers assigned to her; another midwife's mothers at the same clinic are not counted or listed.
- [ ] In the follow-up report, a mother with two assigned midwives appears under both midwives and once in the clinic total.
- [ ] A partner viewer sees aggregate numbers for their areas only, counts under 5 show "<5", and no page or export shows a name or number.
- [ ] KPI numbers match a seeded test dataset (one test per card definition).
- [ ] Exports are queued, scoped, expire after 24 hours, and write an `exported` audit row.
- [ ] The audit viewer filters correctly and has no edit or delete route.
- [ ] Restricted counts are hidden from users without `health.view_sensitive`.

## Out of scope

- Public website. Predictive analytics. DHIS2 or national system integration (not in the pilot, TC-34). Emailed reports.

## Decisions for this module

DECIDED: TC-02 plain Laravel Blade (no Filament, no Livewire), TC-25 mother scope. Decided defaults: TC-17 partner access and small numbers, TC-34 indicators and the downloadable monthly partner report. Nothing open.
