# Module 8: SMS Sending (Reminders, Missed-Visit Messages, Weekly Tips)

[Back to README](../README.md) · [Conventions](../CONVENTIONS.md) · [TO CONFIRM list](../TO-CONFIRM.md)

## Purpose

Send SMS to mothers on any phone (no SMS to caregivers in the pilot, DECIDED default, TC-31): reminders before visits and vaccines, a message after a missed visit, weekly tips by week of pregnancy or baby age, and welcome messages. Keep a log of every message with delivery status.

Message words come from module 2 (`message_templates`, `weekly_tips`). Timing comes from module 6 schedule items and module 2 settings.

## Depends on

Module 2 (templates, tips, languages, settings), module 4 (mothers, consents), module 5 (babies), module 6 (schedule items, `ScheduleItemMissed`), module 7 (follow-ups).

## 1. Gateway abstraction (technical choice; the provider is not a project decision)

Which SMS company is used is a technical choice made at deploy time, not a spec decision. The code never depends on one provider.

- Contract `App\Contracts\SmsGateway`:
  - `send(string $toE164, string $text, string $reference): SmsSendResult` (result: accepted or failed, provider message id, parts, cost if the provider returns it, error code)
  - `parseDeliveryReceipt(Request $r): ?SmsReceipt`
  - `verifyWebhook(Request $r): bool` (signature or shared secret)
  - `parseInbound(Request $r): ?InboundSms` (returns null if the provider has no inbound messages)
  - `supportsInbound(): bool`, `supportsDeliveryReceipts(): bool`
- A Laravel notification channel `App\Notifications\Channels\SmsChannel` sends through the bound `SmsGateway`, so staff alerts (for example the emergency SMS in module 7) and mother messages use the same path. Mother messages are still created as `sms_messages` rows first (section 2) and sent by `sms:dispatch`.
- `config/sms.php` maps driver names to classes. `SMS_DRIVER` env picks one. Credentials and sender name only in env (`SMS_<DRIVER>_*`).
- Drivers built now: `log` (writes the message, with the phone masked, to a log channel, for local), `fake` (for tests; records calls and lets tests trigger receipts and inbound messages).
- A real driver is one class per provider implementing the contract, added when the provider is picked. Examples of gateways that list South Sudan coverage, for illustration only, no commitment: Africa's Talking, Twilio, Infobip, or a local mobile network's bulk SMS service. Check coverage, price per message, delivery receipts and inbound support before picking.
- Setting `sms.enabled` (module 2) must be true for anything to be sent; otherwise messages are created with status `skipped` and reason `sms_disabled`.

## 2. Tables

`sms_messages`:

| Column | Type | Required | Notes |
|--------|------|----------|-------|
| id | bigint | yes | |
| uuid | char 36 | yes | used as the provider reference |
| mother_id | FK mothers | yes | |
| baby_id | FK babies, nullable | no | |
| recipient_type | enum | yes | `mother`, `caregiver` |
| phone | text, encrypted | yes | E.164 at time of sending |
| language_code | string 10 | yes | |
| message_type | enum SmsType | yes | `registration_welcome`, `visit_reminder`, `vaccine_reminder`, `delivery_due_reminder`, `missed_visit`, `weekly_tip`, `baby_welcome`, `opt_out_confirmation`, `manual` |
| message_template_id | FK, nullable | no | |
| weekly_tip_id | FK, nullable | no | |
| schedule_item_id | FK, nullable | no | |
| dedupe_key | string 150, unique | yes | for example `reminder:{schedule_item_id}:{days_before}`, `missed:{schedule_item_id}`, `tip:{mother_id}:{audience}:{week}` |
| body | text, encrypted | yes | the rendered text |
| parts_count | tinyint | yes | |
| scheduled_for | datetime | yes | UTC, inside the send window |
| status | enum SmsStatus | yes | `queued`, `sent`, `delivered`, `failed`, `skipped`, `cancelled` |
| skip_reason | string 50 | no | `no_consent`, `no_phone`, `sms_disabled`, `daily_limit`, `language_missing`, `subject_inactive`, `item_no_longer_open` |
| provider_message_id | string 100 | no | |
| attempts | tinyint | yes | default 0 |
| last_error | string 255 | no | never contains the phone number |
| sent_at, delivered_at | datetime | no | |
| cost | decimal(10,4) | no | with `currency` char 3 |
| created_by | FK users, nullable | no | null for automatic messages |
| timestamps | | | |

`sms_delivery_receipts`: `id`, `sms_message_id`, `provider_status` string, `raw_payload` json (with the phone removed), `received_at`.

`sms_inbound_messages` (only filled when the driver supports inbound): `id`, `mother_id` FK nullable (matched by `phone_hash`), `phone` text encrypted, `phone_hash`, `body` text encrypted, `is_stop` bool, `received_at`, `handled_by` FK users nullable, `handled_at`. Shown to the mother's assigned midwives and clinic supervisors on her Messages tab; unmatched ones to admins.

## 3. When messages are created

Jobs run in the display timezone. All use `firstOrCreate` on `dedupe_key`, so re-running never sends twice.

| Job | Schedule | Creates |
|-----|----------|---------|
| `sms:queue-reminders` | daily 06:00 | for each open schedule item with `send_reminder = true` whose `due_date − N` is today, for each N in `sms.reminder_days_before` (DECIDED default `[2]`, TC-14): `visit_reminder`, `vaccine_reminder` or `delivery_due_reminder` |
| listener on `ScheduleItemMissed` | on event | `missed_visit`, scheduled `sms.missed_visit_after_days` (DECIDED default 1) after `missed_on` (TC-14) |
| `sms:queue-weekly-tips` | weekly on `sms.weekly_tip_day` | one `weekly_tip` per active pregnant mother from week `sms.tips_pregnancy_from_week` (week of pregnancy) and per mother of a living baby up to week `sms.tips_baby_to_week` (baby's week of age), when an approved tip exists for that week and language (DECIDED default, TC-22). No tips about a pregnancy that ended early or a baby who was stillborn or died |
| listener on `PregnancyCreated` | on event | `registration_welcome` |
| listener on `BabyRegistered` | on event | `baby_welcome`, not if any baby in that delivery was stillborn or died (module 5) |
| `sms:dispatch` | every 5 minutes | sends `queued` messages whose `scheduled_for` has passed, in batches of 100 |

## 4. Rules checked before sending (in order; first failure sets `skipped`)

1. `sms.enabled` is true.
2. Mother status `active` (and baby `alive` for baby messages); for reminders, the schedule item is still open (`upcoming` or `due`; `missed` only for `missed_visit`).
3. Current `sms` consent is granted (module 4).
4. A phone exists and `phone_type` is not `none`.
5. An approved template or tip exists in her `preferred_language_code`; if not, fall back to `en` if setting `sms.fallback_to_english` is true (DECIDED default true, TC-03).
6. She has had fewer than `sms.max_per_mother_per_day` messages today (missed-visit messages count; welcome messages do not).
7. `scheduled_for` is moved into the send window (`sms.send_window_start` to `sms.send_window_end`, display time). Messages are never sent outside it.

Privacy rules (DECIDED):
- Text never names a condition, test, result or medicine (module 2 validation).
- If `phone_owner` is not `own`, the generic version of the template is used (template key suffix `_generic`, for example `visit_reminder_generic`, added to `MessageTemplateKey`) without the mother's name.
- The phone number never appears in logs, errors or exports.

## 5. Sending and delivery status

- `sms:dispatch` renders placeholders at send time, sends through the gateway, sets `sent` and `provider_message_id`, or retries failures up to 3 times with 10, 30 and 120 minute delays, then `failed`.
- Delivery receipt webhook: `POST /webhooks/sms/{driver}`. `verifyWebhook` checks the signature or shared secret, then find the message by provider id or uuid, set `delivered` or `failed`, store the receipt. Always respond 200 quickly; process in a queued job. If the driver has no receipts, messages stay `sent`.
- Inbound webhook: `POST /webhooks/sms/{driver}/inbound`, used only when `supportsInbound()` is true. A message whose text is STOP (any case, also the configured words in other languages) from a known mother's phone creates a withdrawn `sms` consent row (module 4), cancels her queued messages and sends `opt_out_confirmation`. Other inbound texts are stored for staff to read and are not answered automatically.
- Opting out in person always works, whatever the driver: the midwife records the withdrawn SMS consent in the app.

## 6. Manual messages

- Users with `messages.view_log` and `health.record` can send a one-off message to one mother from her record, using an approved template only (no free text, DEFAULT, to keep the privacy rule). Type `manual`.
- Bulk free-text messages: not built.

## 7. Screens

- Message log (`messages.view_log`): filters by status, type, clinic, date; columns: date, mother number, type, language, status, parts, cost. Body visible only on the detail view (opening it writes a `viewed` audit row).
- Messages tab on the mother record.
- Daily totals and cost summary (also used by module 9).

## Acceptance criteria

- [ ] With `sms.enabled = false`, messages are created as `skipped` with `sms_disabled` and the gateway is never called.
- [ ] A reminder is queued exactly N days before the due date for each N in the setting, and running the job twice creates no duplicate.
- [ ] No message is created or sent without current SMS consent; withdrawing consent cancels her queued messages.
- [ ] A message created at 21:00 display time is scheduled for the next morning's send window.
- [ ] A completed or cancelled schedule item's queued reminder is skipped with `item_no_longer_open`.
- [ ] `ScheduleItemMissed` queues one missed-visit message after the configured days.
- [ ] Weekly tips match the week of pregnancy (or baby age) and her language; no approved tip means no message.
- [ ] A shared-phone mother gets the generic template without her name.
- [ ] The daily limit skips extra messages with `daily_limit`.
- [ ] Gateway failure retries 3 times, then `failed`; a delivery receipt sets `delivered`.
- [ ] The webhook rejects a bad signature with 401 and never logs the phone number.
- [ ] Switching `SMS_DRIVER` between `log` and `fake` needs no code change; the `log` driver masks the phone number.
- [ ] With the `fake` driver, an inbound STOP from a mother's phone withdraws her SMS consent, cancels queued messages and queues one `opt_out_confirmation`.
- [ ] No weekly tip is queued for a pregnancy before week 12 or after a stillbirth.
- [ ] No welcome-baby message after a stillbirth in the same delivery.

## Out of scope

- USSD menu (later spec). Voice calls. Bulk campaigns. WhatsApp. SMS to caregivers (TC-31). Choosing the SMS company (technical, at deploy time).

## Decisions and open items for this module

The SMS provider is a technical choice behind `SmsGateway` (TC-01 closed). Decided defaults: TC-03 languages and English fallback, TC-14 timing and send window, TC-22 wording and tip weeks, TC-31 no caregiver SMS. Wording is approved by the clinical lead in settings (TC-37).
