# TO CONFIRM: Open Items and Decisions Log

[Back to README](README.md)

Last updated: 26 Dec 2026. Almost every question is now settled. Abi's instruction (24 Dec 2026): the SMS provider is a technical matter, and the other questions are settled by sensible, compliance-minded defaults. So each item below is either **DECIDED** (by Abi) or **DECIDED default** (a privacy-first, least-privilege default, usually a setting or an editable list that an admin or the clinical lead can change later without code).

Five items stay open. None of them blocks building. TC-37 to TC-40 block starting the pilot. TC-41 blocks publishing prices.

Owners: **Abi** (tech), **Lead** (physiotherapist lead and medical advisers), **Midwives**, **Partners**.

## Open items (most blocking first)

| # | ID | What is open | Owner | Blocks | Build meanwhile |
|---|----|--------------|-------|--------|-----------------|
| 1 | TC-37 | Clinical sign-off. The lead and midwives review and approve, in settings, everything seeded as clinical content: lookup lists, the antenatal, postnatal and baby schedule templates, consent texts, SMS wording and tips. They also fill the few values no official source confirmed: risk numbers for young age, older age and many previous births (`age_below`, `age_above`, `parity_at_least`), and alert thresholds for the mother's temperature and pulse and the fetal heart rate. | Lead, Midwives | pilot start (not building) | Seeds are used as they are, marked draft; empty values are `null` and do nothing (modules 2, 4, 7). Production refuses draft schedule templates until approved. |
| 2 | TC-38 | Vaccine ages not confirmed from an official source: pneumococcal (PCV) and rotavirus (introduced 2025), the second IPV dose (introduced 2021), whether a hepatitis B birth dose is given, and the Td schedule for pregnant women. Where I looked: WHO/UNICEF coverage estimates for South Sudan (revised 7 Jul 2026, confirms the introductions but gives no ages), the 2017 EPI Coverage Survey schedule table (Ministry of Health, UNICEF, WHO), the MCV2 introduction press release (Aug 2025) and the African Vaccination Week 2025 release. Needed: the current Ministry of Health EPI schedule card. | Lead | baby schedule completeness | Vaccines seeded in `vaccines`; PCV and rotavirus inactive; no template items for them (module 2 section 9). Adding them later is a new template version, no code change. |
| 3 | TC-39 | Real pilot locations and people: which state, county, payam and bomas, which clinics, which midwives and supervisors. | Lead, Midwives | loading real data | Entered by an admin in settings or by CSV import (module 2 sections 1, 2, 11). Local and staging use `SampleLocationsSeeder` data labelled `SAMPLE -`. |
| 4 | TC-40 | Legal and ethics check: which legal entity runs the system and holds the data; Ministry of Health or ethics approval for collecting pilot data; whether South Sudan law requires health data to stay in the country or to be kept for a minimum time; the legal age and guardian rules for consent under 18; data processing agreements with the hosting and SMS companies. | Abi, Lead | pilot start | Built to the privacy rules in [CONVENTIONS.md](CONVENTIONS.md) section 4 and the defaults in modules 1 and 4 (hosting with a data processing agreement, guardian co-consent under 18, manual anonymising only). |
| 5 | TC-41 | Prices and contract terms: price per clinic per month, price per active mother per month, setup and training fee, SMS price per message, currency, reporting-package terms, and the wording of organisation contracts. | Abi | publishing prices (not building) | Price settings start empty. The landing page shows "Contact us for pricing" until an admin sets a price. Usage reports estimate from those settings and do not create invoices. See [project/business-model.md](project/business-model.md). |

## Decisions log

| ID | Question | Decision | Status | Where |
|----|----------|----------|--------|-------|
| TC-01 | SMS and USSD provider | Not a project decision. SMS goes through an `SmsGateway` contract and a Laravel notification channel; the provider is picked by `SMS_DRIVER` config at deploy time; `log` and `fake` drivers for development. | CLOSED, technical choice | [module 08](modules/08-sms-reminders.md) section 1 |
| TC-02 | Dashboard UI framework | Plain Laravel Blade, no Filament, no Livewire; AdminLTE theme and base layout (module 01 section 14), added 25 Dec 2026 | DECIDED 24 Dec 2026 | [README](README.md), [module 09](modules/09-dashboard.md) |
| TC-03 | Languages | English first; languages added by an admin; Juba Arabic seeded but disabled; translators named by the lead; English used when a template is missing in her language (`sms.fallback_to_english = true`) | DECIDED default | [CONVENTIONS](CONVENTIONS.md) 3, [module 02](modules/02-settings-and-master-data.md) 5, [module 08](modules/08-sms-reminders.md) |
| TC-04 | Server location and hosting rules | VPS with encryption at rest, a data processing agreement, a region with good latency to South Sudan; named people only; provider-independent. Legal residency question moved to TC-40. | DECIDED default | [module 01](modules/01-project-setup.md) 10 |
| TC-05 | Project name | Ummi Care (replaced MamaLink) | DECIDED 24 Dec 2026 | [README](README.md) |
| TC-06 | Email provider | Any Laravel mailer via `MAIL_MAILER`; `log` locally; no health data in mail | CLOSED, technical choice | [module 01](modules/01-project-setup.md) 3, 13 |
| TC-07 | Off-site backups | S3-compatible bucket at a different provider or region, write-only key, encrypted archives | DECIDED default | [module 01](modules/01-project-setup.md) 7 |
| TC-08 | Two-factor login | Authenticator app codes, required for super admin, admin and clinical lead (setting), optional for others | DECIDED default | [module 01](modules/01-project-setup.md) 11 |
| TC-09 | Area levels | State, county, payam, boma (setting); real areas entered in settings (TC-39) | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 1 |
| TC-10 | Clinic types, ownership, services | Seeded editable lists following South Sudan health system tiers | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 2 |
| TC-11 | Role matrix | Least-privilege matrix in module 2; `clinical_lead` and `data_clerk` kept; one role per user; admin has no restricted health data; app roles midwife, supervisor, data clerk | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 4, [module 03](modules/03-users-and-staff.md), [module 10](modules/10-api-and-sync.md) |
| TC-12 | Consent wording | Plain-language English texts seeded per type (what, why, who sees, how long, can say no, can change mind), approved by the lead (TC-37) | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 6 |
| TC-13 | Mother and baby number format | `{FACILITY_CODE}-{YY}-{SEQ5}` and `{mother_number}-{birth_order}` | DECIDED default | [module 04](modules/04-mother-registration.md) 5.2, [module 05](modules/05-baby-records.md) |
| TC-14 | Reminder timing | 2 days before, missed-visit message 1 day after, send 08:00 to 19:00 (settings) | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 7, [module 08](modules/08-sms-reminders.md) |
| TC-15 | Visit edit lock | 48 hours (setting) | DECIDED default | [module 07](modules/07-visit-recording.md) 6 |
| TC-16 | Staff cadres and documents | Seeded lists; licence required for midwife and nurse; alerts at 60, 30, 7 days; self-upload as pending (setting) | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 8, [module 03](modules/03-users-and-staff.md) |
| TC-17 | Partner access | Limited to their areas; aggregate only; counts under 5 hidden; no restricted counts | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 3, [module 09](modules/09-dashboard.md) 3 |
| TC-18 | Baby vaccine schedule and catch-up | South Sudan routine schedule as confirmed (BCG, OPV 0 to 3, Penta 1 to 3, IPV 1, measles at 9 and 18 months), sources cited; catch-up up to 59 months (per vaccine setting). Unconfirmed vaccines in TC-38. | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 9, [module 06](modules/06-care-schedule-engine.md) 5 |
| TC-19 | Clinical lists and definitions | Seeded lists used as defaults; preterm under 37 weeks and low birth weight under 2500 g (WHO); births counted from 28 weeks; MUAC from 6 months; every danger sign must be answered; positive result and mood concern give prompts only | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 8, [module 05](modules/05-baby-records.md), [module 07](modules/07-visit-recording.md) |
| TC-20 | Risk rules and who lowers risk | Previous caesarean, previous stillbirth or newborn death, birth gap under 24 months (WHO), twins, listed conditions. Age and parity numbers left to TC-37. Only a supervisor or the clinical lead lowers risk. | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 8, [module 04](modules/04-mother-registration.md) 4 |
| TC-21 | Antenatal and postnatal schedules | 8 antenatal contacts (WHO 2016); postnatal checks within 24 hours, at 48 to 72 hours, days 7 to 14, week 6 (WHO 2022); late registration gets at least one contact; postnatal checks after an early loss without reminders (setting); existing schedules keep their template version unless moved by command | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 9, [module 06](modules/06-care-schedule-engine.md) |
| TC-22 | SMS and tip wording | English drafts seeded; tips from pregnancy week 12 and up to baby week 52 (settings); nothing sent about a pregnancy or baby after a loss | DECIDED default | [module 02](modules/02-settings-and-master-data.md) 10, [module 08](modules/08-sms-reminders.md) |
| TC-23 | Mother app login | Phone + 6 digit PIN set in person by her midwife; summary, schedule and tips only; mother side off until enabled | DECIDED default | [module 10](modules/10-api-and-sync.md) 3 |
| TC-24 | Missing or expired midwife licence | Warn and notify supervisors; do not block (setting can block new visits) | DECIDED default | [module 03](modules/03-users-and-staff.md) 3 |
| TC-25 | Who sees which mothers | A mother can be assigned to several midwives (`mother_midwife_assignments`, with history and one primary). A midwife sees only her assigned mothers. A clinic supervisor sees every mother at her clinic; an area supervisor every mother under her areas. Admin and clinical lead see all. | DECIDED 24 Dec 2026 (Abi) | [CONVENTIONS](CONVENTIONS.md) 4, [module 03](modules/03-users-and-staff.md) 4 to 5, [module 04](modules/04-mother-registration.md) 3.13 to 3.14, [module 07](modules/07-visit-recording.md) 7, [module 09](modules/09-dashboard.md) 1, [module 10](modules/10-api-and-sync.md) 4 |
| TC-26 | Staff password reset by SMS | Not in the pilot; admin or supervisor sets a temporary password; email reset where an email exists | DECIDED default | [module 03](modules/03-users-and-staff.md) 1 |
| TC-27 | Consent under 18 | Her own consent plus a guardian's; without a guardian, supervisor reviews within 7 days; legal check in TC-40 | DECIDED default | [module 04](modules/04-mother-registration.md) 3.2 |
| TC-28 | Refused or withdrawn consent | Refused: nothing saved, she still gets care. Withdrawn: record inactive and read-only, schedules and SMS stop; anonymising after review needs an admin and the clinical lead | DECIDED default | [module 04](modules/04-mother-registration.md) 3.2 |
| TC-29 | Mother self-registration | Not built for the pilot | DECIDED default | [module 04](modules/04-mother-registration.md) |
| TC-30 | Growth standards | WHO Child Growth Standards z-scores, flags below −2 and −3; weight-drop warning after day 14 | DECIDED default | [module 05](modules/05-baby-records.md) 3.3 |
| TC-31 | SMS to caregivers | Not in the pilot (no caregiver consent) | DECIDED default | [module 05](modules/05-baby-records.md), [module 08](modules/08-sms-reminders.md) |
| TC-32 | Vital-sign alerts and emergency SMS | BP 140/90 (WHO); newborn temperature 37.5 °C or above or below 35.5 °C, breathing 60 or more (WHO IMCI); other thresholds left to TC-37. Emergency SMS to clinic supervisors with no health details when SMS is on | DECIDED default | [module 07](modules/07-visit-recording.md) 3.6, 5 |
| TC-33 | Referral follow-up and attempts | Same day, +1, +7 days; 3 attempts before unreachable (settings) | DECIDED default | [module 07](modules/07-visit-recording.md) |
| TC-34 | Indicators and partner report | Definitions in module 9; monthly aggregate report downloaded by partners (not emailed); no DHIS2 in the pilot | DECIDED default | [module 09](modules/09-dashboard.md) |
| TC-35 | Sync conflicts and phone data | Field-level merge, server wins on the same field; phone keeps visible active mothers plus last 90 days | DECIDED default | [module 10](modules/10-api-and-sync.md) 4, 6 |
| TC-36 | Push notifications | Not in the pilot | DECIDED default | [module 10](modules/10-api-and-sync.md) |

## Sources used for seeded clinical values

- WHO antenatal care, 8 contacts (7 Nov 2016): https://www.who.int/news/item/07-11-2016-new-guidelines-on-antenatal-care-for-a-positive-pregnancy-experience
- WHO postnatal care (30 Mar 2022): https://www.who.int/news/item/30-03-2022-who-urges-quality-care-for-women-and-newborns-in-critical-first-weeks-after-childbirth
- South Sudan routine immunisation schedule, 2017 EPI Coverage Survey, Table 1: https://www.unicef.org/southsudan/media/1876/file/South-Sudan-2018-EPI-Coverage-Survey-2017.pdf
- Second measles dose at 18 months (MoH, WHO, UNICEF, 14 Aug 2025): https://www.unicef.org/southsudan/press-releases/south-sudan-introduces-second-dose-measles-containing-vaccine-mcv2
- WHO/UNICEF immunisation coverage estimates, South Sudan (revised 7 Jul 2026): https://data.unicef.org/wp-content/uploads/cp/immunisation/wuenic_ssd.pdf
- Catch-up for children 0 to 59 months (UNICEF South Sudan, 2025): https://www.unicef.org/southsudan/press-releases/african-vaccination-week-2025-big-catch-and-vaccine-introduction-boost-south-sudans
- Preterm definition (WHO): https://www.who.int/news-room/fact-sheets/detail/preterm-birth
- Low birth weight definition (WHO): https://www.who.int/data/nutrition/nlis/info/low-birth-weight
- Birth spacing, at least 24 months (WHO technical consultation, 2005): https://rhsupplies.org/activities-resources/publications/report-of-a-who-technical-consultation-on-birth-spacing-geneva-switzerland-13-15-june-2005-7842
- Hypertension in pregnancy, 140/90 mmHg (WHO pre-eclampsia fact sheet): https://www.who.int/news-room/fact-sheets/detail/pre-eclampsia
- Young infant danger thresholds (WHO IMCI chart booklet): https://www.afro.who.int/sites/default/files/2017-06/cah%20Chart%20booklet.pdf
- WHO Child Growth Standards, weight-for-age example table: https://www.who.int/docs/default-source/child-growth/child-growth-standards/indicators/weight-for-age/sft-wfa-boys-z-0-5.pdf

## How to add a new item

Use the next free number (TC-41 onwards). Prefer a safe, configurable default over a new open question. When an open item is settled, move it to the decisions log and update the module.
