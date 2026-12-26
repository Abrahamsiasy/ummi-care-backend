# Midwife

A midwife sees only mothers assigned to her. The mothers menu is named **My mothers**.

Work through the day in this order.

## 1. Open the Dashboard

Click **Dashboard**.

The page says **My mothers**. The numbers count only mothers assigned to you. You can filter by date, clinic, and area, then click **Filter**. Default dates are this month.

See [reports-and-dashboard.md](reports-and-dashboard.md) for each number.

[Screenshot: Midwife dashboard]

## 2. Find assigned mothers

1. Click **My mothers**.
2. Type a name, mother number, or phone in **Search**.
3. You can also filter by **Clinic**, **Status**, or tick **High**.
4. Click **Search**.
5. Click the mother number to open the record.

The list shows Number, Name, Age, Clinic, Primary midwife, Weeks pregnant, Risk, Next visit, and Status. If a number is not assigned yet, it shows **Pending number**.

Opening a mother record writes a view in the audit log.

[Screenshot: My mothers list]

## 3. Register a mother

1. Click **My mothers**.
2. Click **Register mother**.

[Screenshot: Register mother form]

Fill the form in the numbered sections on the page.

### 1. Consents

For each consent type the page shows the consent text.

| Field | Required | Notes |
|---|---|---|
| Yes / No | Yes | **data_storage** must be **Yes**. Without that, registration stops. |
| Method | Yes | The list shows `verbal_witnessed`, `signed_paper`, `thumbprint`. |
| Guardian name | Only if she is under 18 | Needed with guardian relationship. |
| Guardian relationship | Only if she is under 18 | |
| Witness | Needed for verbal consent | Defaults to you. |

If she is under 18 and no guardian is recorded, supervisors at her clinic are notified to review within 7 days.

### 2. Profile

| Field | Required | Notes |
|---|---|---|
| First name | Yes | |
| Middle name | No | |
| Last name | Yes | |
| Date of birth | Yes, unless age is filled | Cannot be in the future. |
| Age in years | Yes, unless date of birth is filled | Allowed range is 10 to 60 by default. If only age is given, the system stores 1 July of the estimated year. |
| Phone | No | If filled, **Phone owner** is required. |
| Phone type | No | `basic`, `smartphone`, `none` |
| Phone owner | If a phone is filled | `own`, `partner`, `relative`, `neighbour`, `other` |
| Preferred language | Yes | Defaults to English. |
| Area | Yes | Must be an active area. |
| Village | No | |
| Clinic | Yes | Must be a clinic in your scope. |

### 3. Duplicate check

If a possible duplicate is found, the page says **A possible duplicate mother was found.**

- If you can see that mother, the page shows name, number, and clinic, with **Open existing**.
- If you cannot see her, the page shows initials, birth year, area, and clinic, and says **Ask the clinic supervisor**.
- If this is a different person, tick **This is a different person** and save again.

A match is found by the same phone, or by the same first name, last name, birth year within 2 years, and the same area or clinic.

### 4. History and conditions

These history counts are optional on this form:

- previous_pregnancies_count
- previous_births_count
- living_children_count
- caesarean_count

If previous pregnancies is 0, the other counts must be 0.

### 7. Pregnancies

| Field | Required | Notes |
|---|---|---|
| Last menstrual period | Yes, unless EDD is filled | Cannot be in the future. |
| Expected delivery date | Yes, unless LMP is filled | |
| Already delivered | No | Tick if she already gave birth. Then fill the delivery date. |

If you tick **Already delivered**, after save the site opens **Record delivery**.

### 8. Confirm

A midwife does not choose a primary midwife. She becomes the primary midwife.

Click **Confirm**.

[Screenshot: Register mother confirm]

### After save

- The page says **Mother registered.**
- A mother number is given, in the form clinic code, year, and a 5-digit sequence, unless the record came from offline sync.
- A pregnancy is created.
- The pregnancy schedule is created in the background if an approved schedule template exists. If none exists, the Schedule tab can show **No approved schedule template**.
- If SMS is on, she has SMS consent, a phone, and an approved welcome template, a welcome SMS is queued. If SMS is off, the message is stored as skipped with reason `sms_disabled`. SMS is off by default.
- Risk is calculated from the rules that are switched on.

### Common registration errors

| Message | Meaning |
|---|---|
| Cannot register without consent to store health data. She can still be seen at the clinic. | data_storage was No. |
| First name and last name are required. | A name is missing. |
| Enter a date of birth or an age. | Both are empty. |
| Phone owner is required when a phone is given. | Phone filled, owner empty. |
| Choose an active area. | Area missing or inactive. |
| Choose a clinic. | Clinic missing. |
| You cannot register a mother at a clinic outside your scope. | That clinic is not yours. |
| Enter an LMP or an estimated EDD. | Pregnancy dates missing. |
| SMS consent needs a language that can send SMS. | SMS consent Yes, but that language cannot send SMS yet. |
| A witness is required for verbal consent. | Verbal method with no witness. |
| Guardian name and relationship are required. | Under 18 without guardian details, when the rules require them. |

## 4. Open the mother record

Tabs on the record:

**Summary**, **Profile**, **Midwives**, **Consents**, **Pregnancies**, **Delivery and babies**, **History and conditions**, **Medications**, **Allergies**, **Complications**, **Vaccinations**, **Schedule**, **Visits**, **Messages**.

If history is not recorded, a blue banner says **Obstetric history is not yet recorded.**

### Profile and PIN

On **Profile**, click **Profile** to edit name, phone, phone owner, language, area, and village. Click **Mother saved.** to save. Changing the phone clears the **Phone may be wrong** flag.

To set the mother app PIN, fill **Mother app PIN** and **Confirm PIN**, then click **Set or reset PIN**. The PIN must be 6 digits. `123456` and her birth date are refused. The mother app stays off until an admin turns `mother_app.enabled` on.

### History and conditions

On **History and conditions** you can save the history counts with **Add**, and add a condition with **Add**. Restricted conditions show as **Restricted record** if you cannot see sensitive data. Midwives can see sensitive data with the default role.

### Schedule

On **Schedule** you can:

- **Reschedule**: new due date and reason, both required. Due date must be today or later.
- **Mark completed**: date and note, both required.
- **Cancel**: note required.
- **Add extra visit**: event type, label, due date. Extra visits must be ANC, postnatal, baby checkup, or other.

### Visits tab

Click **Record visit**.

### Messages tab

A midwife does not get **Send a message** with the default role. That button needs message-log permission. The tab still lists messages for that mother.

## 5. See who is due or missed

1. Click **Due and missed**.
2. Filter by clinic, midwife, status, event type, dates, or **High risk**.
3. Click **Filter**.
4. Click the mother or baby name to open the schedule.

The list shows due date, window end, days overdue, whether a phone is available, follow-up status, and a link to the visit if it was completed.

[Screenshot: Due and missed list]

## 6. Record a pregnancy visit

1. Click **Visits**, then **Record visit**. Or open the mother, **Visits** tab, **Record visit**.
2. Choose the mother and visit type: `anc`, `pnc_mother`, `baby_checkup`, `sick_mother`, or `sick_baby`.
3. Click **Filter**. The form appears only after a mother is chosen.

[Screenshot: Record visit form]

### Fields on the visit form

| Field | Required | Notes |
|---|---|---|
| Mother | Yes | |
| Baby | Yes for baby checkup or sick baby | |
| Date | Yes | Cannot be in the future or before registration. |
| Time | No | |
| Location | Yes | `facility`, `home`, `outreach`. Clinic is required for facility or outreach. |
| Clinic | If location needs it | |
| Schedule item | No | |
| Performer | Yes | Choose the staff member, or type the name from the paper record. |
| ANC or postnatal vitals | No | If you enter blood pressure, enter both numbers. Ranges are checked. |
| Fetal heart rate | No | One row per expected baby on an ANC visit. |
| Feeding | Yes on a baby checkup | |
| Danger signs | Yes | Answer Yes or No for every sign. |
| Lab results | No | One row on the form. |
| Vaccines given | No | A vaccine given at a visit needs a batch number. |
| Medicines | No | |
| Referral | If a danger sign suggests referral | Record a referral, or fill **Referral not made reason**. A referral needs a reason and a destination clinic or free-text destination. |
| Next visit date, advice, notes | No | |

Click **Save visit**.

For a postnatal visit of mother and babies together, click **Joint postnatal visit** on the record-visit page after choosing the mother.

### After save

- The page says **Visit saved.**
- If the visit matches an open schedule item, that item is marked completed. If it was after the window, it is marked late.
- An open missed-visit follow-up for that item is closed as completed.
- High blood pressure, baby temperature, or baby breathing can set **Alerts**. Mother temperature, pulse, and fetal heart-rate alerts stay off while those settings are empty.
- An emergency danger sign notifies supervisors, other midwives, and the clinical lead. If `alerts.sms_supervisors_on_emergency` is on, supervisors can also get an SMS.
- A visit entered more than 3 days after the visit date is marked **Recorded late**.
- The same mother, type, and date can be flagged **Possible duplicate visit**.

You can edit your own visit for 48 hours by default. After that the visit is locked. A supervisor or clinical lead can amend it with an **Amendment reason**.

### Common visit errors

| Message | Meaning |
|---|---|
| Answer every danger sign before saving. | A sign was left blank. |
| A danger sign suggests referral. Record a referral or give a skip reason. | Referral or skip reason missing. |
| An ANC visit needs an active pregnancy. | No active pregnancy. |
| A postnatal visit needs a delivered pregnancy. | Birth not recorded. |
| Enter both blood pressure values, or neither. | Only one BP number filled. |
| A vaccine given at a visit needs a batch number. | Vaccine chosen, batch empty. |
| You cannot record a visit for this mother. | She is not assigned to you. |
| A valid verified licence is required before recording a visit. | Only if the licence-block setting is on. |
| This visit is locked. | More than 48 hours have passed. |

## 7. Record a birth and baby

1. Open the mother.
2. Open **Delivery and babies**.
3. Click **Record delivery**.

[Screenshot: Record delivery form]

| Field | Required | Notes |
|---|---|---|
| Delivery date | Yes | Cannot be in the future. Cannot be before LMP plus 20 weeks. |
| Delivery time | No | |
| Place | Yes | If facility, choose a clinic. If other, fill the other place text. |
| Attendant | Yes | If project midwife, choose a midwife. |
| Delivery mode | Yes | |
| Babies born | Yes | 1 to 5. Must match the baby rows saved. |
| Mother outcome | Yes | If she died, death date is required, and each live baby needs caregiver name and relationship. |
| Source | Yes | |
| Baby birth outcome | Yes | A stillbirth cannot have feeding, APGAR, or caregiver fields. |
| Sex | Yes for a live birth | |
| Birth weight | No | If filled, 300 to 6500 g. |
| Birth defects | No | If ticked, choose a congenital condition. |
| Caregiver | If mother died | Name and relationship. |

The form shows one baby card and a second **Add another baby** card. Babies born must equal the baby rows that are filled.

Click **Record delivery**.

### After save

- The page says **Delivery saved.**
- The pregnancy is marked delivered.
- Each baby gets a baby number: mother number, dash, birth order.
- Live babies get a baby schedule.
- Obstetric history counts are updated.
- If SMS is on and no baby in that delivery is stillborn or dead, a baby welcome SMS can be queued.
- A delivery recorded more than 7 days late is marked late.

Open **Babies** to find the baby. On the baby record you can update the name, record growth, illness, vaccines, and change status.

Growth needs at least one measurement. Weight must be 0.3 to 30 kg. After day 14, a lower weight than last time shows a warning.

## 8. Record a referral

A referral is added on the visit form, under **Referral**. There is no separate “create referral” page.

To update a referral:

1. Click **Referrals**.
2. Open the referral.
3. Choose status: arrived, not_arrived, declined, or unknown.
4. Fill **Confirmation date** when she or the baby arrives.
5. Click **Update status**.
6. After arrived, choose an outcome and click **Record outcome**.

If the outcome is delivered, the page shows **Record delivery**.

Unknown can be set only after the follow-up due date plus 7 days.

## 9. Follow a missed visit

When a visit window ends with no visit, the item becomes missed. A follow-up is opened and the midwife is notified.

1. Click **Missed-visit follow-up**.
2. Find the mother. High-risk mothers are listed first.
3. Choose method: phone_call, home_visit, sms, or via_contact_person.
4. Choose outcome.
5. If she was reached, choose a missed-visit reason.
6. If she will come, fill the new appointment date.
7. Click **Record attempt**.

If the outcome is wrong_number, the mother record shows **Phone may be wrong**. After 3 not-reached attempts the follow-up closes as unreachable and supervisors are notified.

If SMS is on, a missed-visit SMS is queued 1 day after the miss by default, inside the send window 08:00 to 19:00.

## 10. Other daily tasks

- Open **Babies** to search baby records.
- On a baby **Growth** tab, click **Add** to save a measurement.
- On a baby **Illnesses** tab, record an illness. If the outcome is died, the baby status must also be died.
