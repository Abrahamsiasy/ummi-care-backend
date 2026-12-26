# First-time setup

Do these steps in this order. Use a super admin or admin account.

If clinical lists are still draft, a yellow banner **Clinical lists not yet approved** appears for people who can manage settings or approve clinical lists. Click **Review clinical lists**.

[Screenshot: System settings branding]

## 1. Log in and change the password

Log in with the first super admin email and password. Change the password when asked. See [index.md](index.md).

## 2. Branding

1. Open **Settings**, then **System settings**.
2. In **Branding**:
   - **App name**: required
   - **Recommended themes**: Classic, Clinic blue, Care teal, Ocean, Forest, Warm earth, Rose, Slate
   - **Primary colour** and **Sidebar colour**: required, colour pickers
   - **Logo** and **Favicon**: optional. PNG, JPG, JPEG, SVG, or ICO, 1 MB or less
3. Click **Save**.
4. **Reset to default** puts branding back to the start values.

If the contrast is weak, the page says: Text on this primary colour may fail WCAG AA contrast.

## 3. Areas

1. Open **Settings**, then **Areas**.
2. Click **Create**.
3. Fill **Name** (required) and **Level** (required). Levels are state, county, payam, boma, unless an admin changes the enabled levels.
4. Choose **Parent** when the level is not the top level.
5. Code, latitude, and longitude are optional. **Active** is ticked by default.
6. Click **Save**.

Or click **Import CSV**, upload the file, and click **Dry run**. If every row is valid, the page shows how many rows are ready. Click **Confirm import**. If one row is bad, the dry run lists the errors and nothing is saved.

You can **Deactivate** an area. Delete is refused if the area has children, clinics, staff, or mothers.

Create areas from the top down: state, then county, then payam, then boma.

## 4. Clinics

1. Open **Settings**, then **Clinics**.
2. Click **Create**.

| Field | Required |
|---|---|
| Name | Yes |
| Code | Yes, unique |
| Type | Yes |
| Area | Yes, must be the lowest enabled area level |
| Ownership | Yes |
| Partner | No |
| Organisation | No. Paying customer for this clinic. Existing clinics can stay unlinked |
| Phone, Latitude, Longitude, Status, Services, Referral facility | No |

3. Click **Save**.

CSV import works the same way as areas.

The clinic screens do not show a delete button. Set a clinic inactive or closed when it should stop being used. The clinic code cannot change after a mother number has used it.

## 5. Partner organisations

If partners will view reports:

1. Open **Settings**, then **Partner organisations**.
2. Click **Create**.
3. Fill **Name**, **Type**, and **Status**. Those are required. Contact name, contact email, and country are optional.
4. Tick the partner **Areas**.
5. Click **Save**.

## 5a. Organisations, pricing and usage

Partner organisations in section 5 are for report access. Paying customers are a separate **Organisations** list. Only an admin can open these screens.

1. Open **Settings**, then **Organisations**.
2. Click **Create**.
3. Fill **Name**, **Type**, **Status**, and **Billing plan**. Contact person, email, phone, contract dates, and notes are optional.
4. Click **Save**.
5. Open **Settings**, then **Clinics**, edit a clinic, and choose the **Organisation**.

Prices start empty. Do not invent a price in the public pages.

1. Open **Settings**, then **Pricing**.
2. Fill currency, price per clinic per month, price per active mother per month, setup fee, and SMS price per message when they are decided.
3. Click **Save**.

Usage report:

1. Open **Settings**, then **Usage report**.
2. Choose an organisation and a month.
3. The page shows active clinics, active mothers followed, SMS sent, and an estimated amount from the price settings.
4. Export **CSV** or **PDF**. The export has counts only. It has no mother names or phone numbers.

There is no payment gateway and no invoicing yet.

## 6. Roles and permissions

1. Open **Settings**, then **Roles and permissions**.
2. Tick or untick permissions for a role.
3. Click **Save**.

Super admin and mother permissions are locked and cannot be changed.

Leave the default ticks unless you have a clear reason to change them. The manuals in this folder describe the default roles.

## 7. Languages

1. Open **Settings**, then **Languages**.
2. English is seeded with **UI enabled** and **SMS enabled**. Juba Arabic is seeded with both off.
3. Other languages can be added. Code and Name are required.
4. Turning **SMS enabled** on is refused until every message template key for that language is approved.

## 8. Lookup lists

1. Open **Settings**, then **Lookup lists**.
2. Open each list. Seeded clinical lists start as draft.
3. Add or edit values if needed. Codes cannot change after creation. A value in use can only be deactivated.
4. Ask the clinical lead to approve clinical lists. See [clinical-lead.md](clinical-lead.md).

Lists include facility types, service types, condition types, complication types, medication catalog, allergy types, vaccines, danger signs, lab test types, risk factors, illness types, referral reasons, missed visit reasons, staff cadres, and staff document types.

## 9. Consent texts

1. Open **Settings**, then **Consent texts**.
2. Seeded English texts start as draft, with text that begins with “Draft.” The types are `data_storage`, `sms`, `data_sharing`, and `photo`.
3. Create or edit draft texts in each language you will use.
4. The clinical lead clicks **Approve**. Only a clinical lead can approve.

The register form shows every consent type. Registration needs a data-storage consent text. In production that text must be approved. Outside production a draft text can still be used.

## 10. Website

1. Open **Settings**, then **Website**.
2. Fill organisation name, contact email, contact phone, country, city or area, and address. Leave a field empty if it is not confirmed yet.
3. Optionally replace the default **Terms and conditions** and **Privacy notice**. If those boxes stay empty, the public pages use the built-in text.
4. Fill **SEO title** and **SEO description** if you want to replace the default home-page text used by Google and AI indexes.
5. Tick **Show members on the home page** and **Show Team in the website navigation** when the company names should appear there.
6. Click **Save**.

These details appear on the public website footer, login page, and the terms and privacy pages.

## 10a. Mail

1. Open **Settings**, then **Mail**.
2. Choose **Use the server mail file**, **Local log**, or **SMTP**.
3. For SMTP, fill host, port, username, password, and encryption.
4. Fill **From address** and **From name** if they should replace the server file.
5. Fill **Notify email**. Partner with us notices go there. If it is empty, the website contact email is used.
6. Click **Save**.

A Partner with us message is always saved in **Mailbox**, then **Inbox**. If mail is ready, a notice is also sent. Open a message to reply by email. Click **Compose** to send a new email. If SMTP is selected, Compose and Reply use that server. If mail is not ready, or sending fails, the incoming message stays in the inbox so you can still read it.

## 11. Website members

1. Open **Settings**, then **Website members**.
2. Click **Create**.
3. Fill **Name** and **Role**. Short bio, sort order, and photo are optional. JPG, JPEG, PNG, or WebP, 1 MB or less.
4. Tick **Published** if the person should appear on the public Team page.
5. Click **Save**.

If no member is published, the Team page keeps the role list. Home page and navigation visibility are controlled on **Settings**, then **Website**.

## 12. News and blog

1. Open **Settings**, then **News and blog**.
2. Click **Create**.
3. Choose **News** or **Blog**. Fill **Title** and **Body**. Use the editor toolbar for headings, bold, lists and links. Excerpt, slug, SEO fields, cover image and publish date are optional.
4. Tick **Published** when the post should appear on the public website.
5. Click **Save**.

## 13. Careers

1. Open **Settings**, then **Careers**.
2. Click **Create**.
3. Fill **Job title** and **Description**. Location, employment type, SEO fields, publish date and closing date are optional.
4. Tick **Published** when the role should appear on the public Careers page.
5. Click **Save**.

## 14. Schedule templates

1. Open **Settings**, then **Schedule templates**.
2. Seeded templates start as draft.
3. Open each template, check the items, and have the clinical lead click **Approve**.
4. **Preview dates** shows example dates. Fill **LMP or birth date**, then click **Preview dates**.
5. **Copy to new version** starts a new draft.
6. **Move existing schedules to this version** appears on an approved template. Clicking it queues the replacement. The page says: Template replacement has been queued.

If no usable template exists, new pregnancies can wait on **Pending schedules**, and the schedule tab can show **No approved schedule template**. Outside production, `schedule.allow_draft_templates` is on, so a draft template can still be used. In production the default is off.

## 15. Message templates and weekly tips

1. Open **Settings**, then **Message templates**.
2. Seeded English templates start as draft, with text that begins with “Draft.”
3. Edit the text. Do not name a condition, test, or result.
4. The clinical lead ticks the privacy rule and clicks **Approve**.

Do the same for **Weekly tips**. Draft tips are not sent.

Template keys include registration welcome, visit reminder, vaccine reminder, delivery due reminder, missed visit, baby welcome, opt-out confirmation, and a generic version of each for a shared phone.

## 16. System settings

Open **Settings**, then **System settings**. Below branding, each setting is shown by its key. Click **Save** after changes.

Important defaults:

| Setting | Default | Meaning |
|---|---|---|
| sms.enabled | off | No SMS is sent until this is on. Queued rows are stored as skipped. |
| sms.reminder_days_before | [2] | Reminder this many days before the visit. The field stores a list. |
| sms.missed_visit_after_days | 1 | Missed-visit SMS this many days after the miss. |
| sms.send_window_start / end | 08:00 to 19:00 | SMS is held until this window. |
| sms.weekly_tip_day | monday | Day for weekly tips. |
| sms.max_per_mother_per_day | 2 | Extra messages that day are skipped. |
| sms.project_phone | empty | Shown in templates that use `{project_phone}`. |
| visits.edit_lock_hours | 48 | Visit edit lock. |
| staff.block_on_invalid_licence | off | Visits stay allowed when a licence is missing. |
| staff.allow_self_upload | on | Staff can upload documents on My profile. |
| mother_app.enabled | off | Mother phone login stays closed. |
| reports.small_number_suppression | 5 | Partner counts under 5 show as `<5`. |
| api.min_app_version | 1.0.0 | Older staff apps are refused. |

Fill `sms.project_phone` before SMS is turned on, if templates use that placeholder.

## 17. SMS gateway

The website can turn SMS on or off and set reminder times. It has no screen for the SMS provider name, API key, or sender ID.

The server setting `SMS_DRIVER` chooses the gateway. The code includes `log` and `fake` drivers. `log` is the default in the example server file. A real provider is not configured in this repository. See [questions.md](questions.md).

Until a real gateway is set on the server, leave `sms.enabled` off, or expect messages to go only to the log or fake driver.

## 18. Create staff

Create supervisors, midwives, data clerks, the clinical lead, and any partner viewers. See [admin.md](admin.md).

Give each midwife a primary clinic. Give each supervisor a clinic or area.

## 19. Turn SMS on

Only after templates are approved, the project phone is filled, and the server gateway is ready:

1. Set `sms.enabled` to on.
2. Click **Save**.

Welcome, reminder, missed-visit, and tip jobs then send during the send window, if consent and phone rules pass.
