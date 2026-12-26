# Supervisor

A supervisor sees every mother at the assigned clinics or areas. The mothers menu is named **Mothers**.

## 1. Dashboard

Click **Dashboard**. The page says **Mothers at your clinics**. Numbers cover mothers in your scope. Filter by date, clinic, and area, then click **Filter**.

## 2. Mothers

Click **Mothers**. Search and open a record the same way as a midwife. See [midwife.md](midwife.md) for registration, visits, delivery, referrals, and follow-up. A supervisor can do those care tasks.

When a supervisor registers a mother, **Primary midwife** is required. Choose a midwife who works at that clinic.

### Assign midwives

On the mother record, open **Midwives**.

- Choose a midwife and click **Add**.
- Click **End** to end an assignment.
- You cannot end the current primary until another primary is chosen.

A midwife already assigned cannot be added again. A midwife who is not at the mother’s clinic cannot be assigned.

### Transfer

On **Summary**, click **Transfer**.

| Field | Required |
|---|---|
| Receiving clinic | Needed for a transfer inside the project |
| Receiving midwife | Needed when a receiving clinic is chosen |
| Outside clinic name | Needed when there is no receiving clinic |
| Reason | Yes |

Click **Transfer**.

### Risk

On **Summary**, a supervisor can **Override risk** to High or Normal, with a reason. Only a supervisor or clinical lead can set risk to Normal when the automatic rules say High. Click **Return to automatic** to undo the override.

### Restricted data

A supervisor can see restricted rows such as HIV conditions and results.

## 3. Due, visits, referrals, follow-up

- **Due and missed**: clinic worklist.
- **Visits**: list, record, and **Unreviewed duplicates**. On a flagged visit, click **Mark reviewed**.
- After 48 hours a visit is locked. A supervisor can edit it if **Amendment reason** is filled.
- **Referrals**: update status and outcome.
- **Missed-visit follow-up**: record attempts. The close-by-hand action exists in the system, but the follow-up page does not show a close button. See [questions.md](questions.md).

## 4. Staff documents

Click **Staff** to see staff in your scope.

On a staff record, open **Documents**. Click **Verify** or **Reject**. You cannot verify your own documents.

Click **Expiring documents** to see documents that need attention.

## 5. Message log

Click **Message log**. Filter by status, type, clinic, and dates. Open a row to see the message detail.

On a mother **Messages** tab, a supervisor can choose an **Approved template** and click **Send a message**. Only approved templates can be sent. SMS still follows consent, phone, and the SMS on/off setting.

## 6. Sync conflicts

Click **Sync conflicts**.

Each row shows the record type, record id, fields, phone values, and server values.

- Click **Keep server** to keep the website value.
- Click **Apply phone value** to save the phone value through the normal save rules.

[Screenshot: Sync conflicts list]

## 7. Reports

Click **Reports**. See [reports-and-dashboard.md](reports-and-dashboard.md). A supervisor can export CSV or Excel.

## 8. Common supervisor errors

| Message | Meaning |
|---|---|
| Choose a primary midwife. | Registration without a primary midwife. |
| This midwife is not assigned to the mother's clinic. | Wrong clinic for that midwife. |
| Only a supervisor or clinical lead can set risk to normal when automatic rules say high. | Midwife tried to lower risk. |
| An amendment reason is required after the edit lock. | Locked visit edited with no reason. |
| Only a supervisor can mark a duplicate visit as reviewed. | Another role tried to mark it. |
| You cannot verify your own documents. | Self-verify is blocked. |
