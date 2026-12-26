# Dashboard and reports

## Who sees what

| Role | Dashboard and reports |
|---|---|
| Midwife | Numbers for assigned mothers. Home lists with names. No **Reports** menu by default. |
| Supervisor | Numbers for mothers at their clinics. Home lists with names. Can open **Reports**. |
| Data clerk | Numbers for mothers at their clinics. Home lists with names. Restricted count cards are hidden. No **Reports** menu by default. |
| Admin and clinical lead | All mothers. Admin does not see restricted counts. Clinical lead does. |
| Partner viewer | Aggregate numbers for partner areas. Counts under 5 show as `<5`. Can open **Reports**. No named home lists. |

Dashboard numbers are cached for 10 minutes.

## Dashboard filters

On **Dashboard**:

- From and to dates. Default is this month.
- **Clinic**
- **Area**
- Click **Filter**

[Screenshot: Dashboard KPI cards]

## KPI cards

| Card | What it counts |
|---|---|
| Mothers under follow-up | Active mothers with an active pregnancy, or with a living baby from a live birth born in the last year. |
| New registrations | Mothers registered in the date range. |
| Registered in first trimester | Share of new pregnancies in the date range with gestation at registration under 13 weeks. |
| Visits due this week | Schedule items with status due, whose window ends from today through the next 6 days. |
| Missed visits (open) | Schedule items with status missed. |
| On-time visit rate | Completed items that were not late, divided by items whose window ended in the date range, excluding cancelled items. |
| High-risk mothers | Mothers with high risk. |
| Deliveries | Deliveries in the date range. Also split by place (facility / home / other) and attendant (skilled / not skilled / unknown). |
| Babies under follow-up | Living babies from a live birth. |
| Vaccine doses overdue | Vaccine schedule items with status missed. |
| Open referrals | Referrals still in referred status. |
| Overdue referrals | Referred, and the follow-up due date is before today. |
| Open follow-ups | Open missed-visit follow-ups. |
| SMS sent | Messages with status sent or delivered, created in the date range. |
| SMS delivered | Status delivered. |
| SMS failed | Status failed. |
| SMS cost | Sum of cost on those messages. |
| Staff documents expiring in 60 days | Documents with an expiry date on or before 60 days from today, or already marked expired, for staff you can see. Shown only if you can view or verify staff documents. |
| Restricted conditions / lab results / medications | Shown only if you can see sensitive health data. Partners do not see these by default. |

## Home lists

If you can see mother names, the dashboard also shows:

- **Due today and missed**, high risk first
- **Emergency danger signs in the last 7 days**
- **Overdue referrals**

Partners do not see these lists.

## Reports list

Click **Reports**. Use the same date, clinic, and area filters, then **Filter**.

Staff reports:

| Report | What it shows |
|---|---|
| Follow-up by clinic and midwife | Registered, due, completed on time, late, missed, open follow-ups. A mother with two midwives counts for each midwife, and once in clinic totals. |
| ANC coverage | ANC contacts completed per delivered pregnancy: 0, 1–3, 4–7, 8+. If no ANC schedule item is completed, ANC visits for that pregnancy are counted. |
| Postnatal coverage | Share of deliveries with a completed postnatal schedule item, or a mother postnatal visit, from the delivery date through the next day. |
| Deliveries | Place, attendant, mode, outcomes, complications. |
| Vaccination | Doses due, given on time, given late, overdue, by vaccine and dose. |
| Risk and complications | High-risk mothers by factor, complications by type and severity. Restricted factors stay hidden without sensitive permission. |
| Referrals | Reason, urgency, status, average days to confirmation. |
| Missed-visit reasons | Reasons from follow-up attempts. |
| SMS | By type, status, language, and cost. |
| Data quality | No phone, wrong-number flags, missing history, late visit entries, late delivery entries, possible duplicate visits. |

A partner sees ANC coverage, postnatal coverage, and the partner monthly report.

[Screenshot: Reports list]

## Exports

1. Open a report.
2. Choose **CSV** or **Excel**. Partners choose **CSV** or **PDF**.
3. Click **Export**.
4. The page says: Export queued. The download link is valid for 24 hours.
5. Open **Exports** and click **Download** when status is `ready`.

The exports page shows the status value: `queued`, `ready`, `failed`, or `expired`. The report key is also shown as the raw key.

Every export is written to the audit log.

## Audit log

Click **Audit log**. Only people with audit permission see this.

Filter by user, action, record type, record id, dates, and channel, then **Filter**.

The page says: Audit rows cannot be edited or deleted.

Mother, baby, and staff records can link to **Open in audit viewer**.
