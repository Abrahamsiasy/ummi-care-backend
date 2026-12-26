# Ummi Care user manual

This manual is for clinic staff who use the Ummi Care website. It describes what the screens do today.

Ummi Care helps staff follow pregnant mothers and babies. Staff register a mother, record visits and births, see who is due or missed, and follow referrals. The system can also queue SMS reminders when SMS is turned on.

The Flutter phone app is a separate product. This manual covers the website. App sync is explained in [faq.md](faq.md).

[Screenshot: Login page]

## How to log in

1. Open the Ummi Care website.
2. On the login page, fill **Email or phone** and **Password**. Both are required.
3. Tick **Remember me** if you want the browser to keep you signed in.
4. Click **Log in**.

If this is your first login, or an admin reset your password, the site asks you to change your password before you can continue. The new password must be at least 10 characters. Fill **Password** and **Confirm password**, then click **Save**.

[Screenshot: Change password form]

### Login problems

| What you see | What it means |
|---|---|
| These credentials do not match our records. | The email, phone, or password is wrong, or the account is locked or inactive. |
| Too many login attempts. Please try again in :seconds seconds. | Too many failed tries. Wait, then try again. After 5 failed tries the account is locked for 15 minutes. |
| Change your password before continuing. | You must set a new password first. |

## Forgot password

1. On the login page, click **Forgot password?**
2. Enter your **Email**. Phone-only accounts cannot use this form.
3. Click **Forgot password?**
4. The page says: If that email exists, a reset link was sent.
5. Open the link, enter a new password of at least 10 characters, and save it.

If you have no email on the account, ask an admin or supervisor to click **Reset password** on your staff record.

## Log out

Click **Log out** in the top bar.

## My profile

Open **My profile** in the left menu.

- You can see your name, role, phone, and email.
- To change your password, fill **Current password**, **Password**, and **Confirm password**, then click **Change password**.
- If self-upload is on, you can **Upload** a document. The file must be a PDF, JPG, or PNG of 10 MB or less.

If your licence is missing or expired, a yellow banner says you can keep working, but you should upload a valid licence. Visits are blocked only if the setting `staff.block_on_invalid_licence` is on. The default is off.

## Roles

Each person has one role. The left menu only shows items that role is allowed to open.

| Role | What this person does on the website |
|---|---|
| Super admin | First setup account. Can do everything, including restricted health data. Only a super admin can give the super admin role. |
| Admin | Sets up areas, clinics, staff, and settings. Can see mothers and reports. Does **not** see restricted health details such as HIV results. |
| Clinical lead | Reviews and approves clinical lists, schedules, consent texts, SMS templates, and weekly tips. Can view care records and restricted data. Default permissions do not include registering mothers or recording visits. |
| Supervisor | Sees every mother at their clinics or areas. Can register, record visits, assign midwives, transfer mothers, verify staff documents, read the message log, resolve sync conflicts, and run reports. |
| Midwife | Sees only mothers assigned to her (**My mothers**). Registers mothers, records visits and births, follows due and missed visits, and records referrals. |
| Data clerk | Sees mothers at their clinics. Can register and record care. Does **not** see restricted health details. Default permissions do not include reports, staff management, or the message log. |
| Partner viewer | Sees aggregate numbers for the partner’s areas. No names, mother numbers, or phone numbers. Counts under 5 show as `<5`. |
| Mother | This role has no website permissions. Mothers do not log in here. The mother phone app is off until `mother_app.enabled` is turned on. |

A midwife sees only assigned mothers. A supervisor or data clerk sees mothers at their clinics. Admin and clinical lead see all mothers. A partner viewer sees totals only.

Restricted rows show as **Restricted record** to people without permission to see sensitive health data.

## Left menu names

These are the names in the left menu, when your role can open them:

- **Dashboard**
- **My mothers** (midwife) or **Mothers** (other care roles)
- **Due and missed**
- **Visits**
- **Referrals**
- **Missed-visit follow-up**
- **Pending schedules** (people who manage schedule templates)
- **Message log**
- **Babies**
- **Staff**
- **Reports**
- **Sync conflicts**
- **Audit log**
- **Mailbox**, with Inbox and Compose
- **Expiring documents**
- **My profile**
- **Settings**, with: Areas, Clinics, Partner organisations, Organisations, Pricing, Usage report, Roles and permissions, Languages, Consent texts, Website, Mail, Website members, News and blog, Careers, System settings, Lookup lists, Schedule templates, Message templates, Weekly tips

The language control in the top bar currently shows **Language: English** only.

## Manual files

| File | Contents |
|---|---|
| [midwife.md](midwife.md) | Midwife daily work |
| [supervisor.md](supervisor.md) | Supervisor daily work |
| [data-clerk.md](data-clerk.md) | Data clerk work |
| [clinical-lead.md](clinical-lead.md) | Clinical lead work |
| [admin.md](admin.md) | Admin daily work |
| [super-admin.md](super-admin.md) | Super admin |
| [partner-viewer.md](partner-viewer.md) | Partner viewer |
| [admin-setup.md](admin-setup.md) | First-time setup |
| [reports-and-dashboard.md](reports-and-dashboard.md) | Dashboard, reports, exports, audit log |
| [faq.md](faq.md) | Duplicates, wrong phones, app sync, missed visits |
| [questions.md](questions.md) | Things in the code that are unclear or unfinished |
