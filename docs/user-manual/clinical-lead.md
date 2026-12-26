# Clinical lead

A clinical lead can view mothers, babies, and visits. Default permissions do not include registering mothers or recording visits.

The clinical lead can see restricted health data. The dashboard says **All mothers**.

## Daily review

1. Click **Dashboard** and check due, missed, high risk, and overdue referrals.
2. Open **Mothers** or **Babies** to read records.
3. Open **Visits**. After the 48-hour lock, a clinical lead can amend a visit if **Amendment reason** is filled.
4. Click **Reports** for coverage and quality tables. See [reports-and-dashboard.md](reports-and-dashboard.md).

## Approve clinical content

A yellow banner **Clinical lists not yet approved** can appear until clinical lists are approved. Click **Review clinical lists**.

### Lookup lists

1. Open **Settings**, then **Lookup lists**.
2. Click **Open** on a clinical list.
3. Click **Approve** on one row, or **Approve all drafts**.

Clinical lists stay in draft until a clinical lead approves them. Draft values can still be used. The page says this.

Admin lists such as facility types do not need this approval.

### Schedule templates

1. Open **Settings**, then **Schedule templates**.
2. Open a draft template.
3. Click **Approve**.

Outside production, draft templates can be used if `schedule.allow_draft_templates` is on. In production the default is off.

If pregnancies or babies are waiting for a template, **Pending schedules** lists them.

### Consent texts

1. Open **Settings**, then **Consent texts**.
2. Open a draft.
3. Click **Approve**.

Approving a new version retires the old approved text. Approved text cannot be edited.

### Message templates and weekly tips

1. Open **Settings**, then **Message templates** or **Weekly tips**.
2. Open a draft.
3. Tick **I confirm this text does not name a condition, test or result.**
4. Click **Approve**.

SMS text must not name a condition, test, or result. Unknown placeholders are refused.

## Anonymise

If a mother withdrew consent to store health data, an admin can open **Anonymise list** from **Mothers**. The admin chooses a **Clinical lead** and clicks **Anonymise**. The clinical lead named on the form must be a different person from the admin. The clinical lead does not run this from a separate menu with the default role.

## What the clinical lead does not do by default

- Register a mother
- Record a visit or delivery
- Manage staff accounts
- Change system settings
- Resolve sync conflicts
