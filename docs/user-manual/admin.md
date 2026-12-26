# Admin

An admin sets up the service and manages staff. An admin can see mothers and reports. An admin does **not** see restricted health details. Those rows show as **Restricted record**.

First-time setup is in [admin-setup.md](admin-setup.md). This page is day-to-day admin work.

## Staff

Click **Staff**.

[Screenshot: Staff list]

### Create a staff account

1. Click **Create staff**.
2. Fill the form.

| Field | Required | Notes |
|---|---|---|
| First name | Yes | |
| Last name | Yes | |
| Middle name | No | |
| Email | Email or phone is required | Must be unique. |
| Phone | Email or phone is required | Must be unique. |
| Role | Yes | |
| Temporary password | No | At least 10 characters if filled. If empty, the system makes one. |
| Send invite email | No | Needs an email. |
| Cadre | Yes for midwife, supervisor, data clerk, clinical lead | |
| Partner organisation | Yes for partner viewer | |
| Clinic | Yes for a midwife | A supervisor needs a clinic or an area. |
| Area | For a supervisor if no clinic | |
| Photo | No | JPG or PNG, 2 MB or less. |

3. Click **Save**.

After save, the temporary password is shown once. The new user must change it at first login, unless an invite email was sent.

Only a super admin can give the super admin role. You cannot change your own role.

### Staff record

Open the person. Tabs: **Profile**, **Documents**, **Assignments**, **Devices**, and **Activity** if you can view the audit log.

On **Profile**:

- **Edit**
- **Reset password**: a new temporary password is shown once. The user must change it.
- **Unlock** if the account is locked
- **Deactivate**: reason is required. If this midwife is primary for active mothers, choose a replacement midwife.
- **Reactivate** if the account is inactive

You cannot deactivate yourself.

On **Documents**, upload a file, then **Verify** or **Reject**. You cannot verify your own documents.

On **Assignments**, choose a clinic or area, tick **Primary** if needed, and click **Assign**. Click **End** to end an assignment. A midwife can have only one active primary clinic.

On **Devices**, click **Revoke** to stop that phone. The next app call from that phone is refused.

[Screenshot: Staff devices tab]

## Mothers

Click **Mothers**. An admin can register, edit, assign midwives, and transfer, the same way as a supervisor.

An admin can delete a mother record only with a reason. The mother record page does not show a delete button. See [questions.md](questions.md).

If consent to store health data was withdrawn, open **Anonymise list**, choose a clinical lead, and click **Anonymise**. Anonymising needs two different users.

## Contact messages

Click **Mailbox**. Partner with us submissions appear in **Inbox**. Use **Unread** and **Sent**. The Inbox count is unread messages only. Opening a message records it as seen, and that count drops. Then click **Reply** to answer by email when **Settings**, then **Mail**, is ready. Click **Compose** to write a new email. Reply and Compose use the same editor toolbar as News and blog. If SMTP is selected and ready, Send uses that server. If mail is not ready, incoming messages are still saved in Inbox.

## Settings

Admins can open every **Settings** item listed in [index.md](index.md). Day-to-day changes use the same screens as first-time setup.

Approved consent texts, message templates, and tips cannot be edited. Create a new version.

## Reports, exports, audit, conflicts

- **Reports**: see [reports-and-dashboard.md](reports-and-dashboard.md)
- **Audit log**: filter and read. Rows cannot be edited or deleted.
- **Sync conflicts**: **Keep server** or **Apply phone value**
- **Message log**: read messages

## Common admin errors

| Message | Meaning |
|---|---|
| Enter an email or a phone number. | Both empty. |
| This email is already used. | Duplicate email. |
| This phone number is already used. | Duplicate phone. |
| A midwife needs a primary clinic. | Clinic missing. |
| A supervisor needs a clinic or area assignment. | Neither filled. |
| Only a super admin can give the super admin role. | Admin tried to create a super admin. |
| You cannot change your own role. | Own account. |
| This midwife is the primary midwife of active mothers. Choose a new primary midwife first. | Deactivate without a replacement. |
| This clinic code cannot change because a mother ID already uses it. | Clinic code locked after mother numbers exist. |
