# Ummi Care business model

[Back to README](../README.md)

Ummi Care is a social enterprise. Mothers never pay. SMS and the app are free for them.

Pitch line: **Mothers never pay. The organisations already funded to keep them safe pay us to do it better and cheaper.**

Prices and contract terms are still to be decided (TC-41). The system stores prices in settings. They start empty. Nothing in the code hard-codes a price.

This page does not claim paying customers, partners, or a running pilot.

## Who pays

Customers are organisations:

- health NGOs
- donor programs
- private clinics and maternity homes
- other organisations that fund or run follow-up of mothers and babies

Mothers, midwives and clinic staff are users. They are not the paying customer.

## What each side gets

| Who | What they get | What they pay |
|-----|---------------|---------------|
| Mothers | SMS reminders, weekly tips, and later the mother app if it is enabled | Nothing. SMS and the app are free for them. |
| Organisations | Follow-up of mothers at their clinics, reminders, a dashboard, anonymised reports, and setup and training for each new clinic | A subscription, a one-time setup and training fee, SMS at cost plus a small margin, and a reporting package when the contract includes it |
| Donors and ministry partners | Anonymised KPIs and reports, as part of a contract | Through the reporting package in that contract |

Each organisation sees only its own clinics. Reports for donors and ministry partners are anonymised. Identifiable mother data is not shared across organisations.

## Income

1. **Subscription.** Per clinic per month, or per mother followed. The organisation chooses the plan.
2. **Setup and training.** A one-time fee for each new clinic.
3. **Reporting package.** Anonymised KPIs and reports for donors and ministry partners, as part of a contract.
4. **SMS.** Billed at cost plus a small margin.

There is no payment gateway and no invoicing in the system yet. Usage reports show counts and an estimated amount from the price settings. They do not create invoices.

## What the admin panel stores

- **Organisations:** name, type, contact person, email, phone, status (prospect, pilot, active, ended), billing plan (per clinic or per mother), contract start and end, notes.
- **Clinics:** each clinic may be linked to one organisation. Existing clinics can stay unlinked.
- **Prices:** price per clinic per month, price per active mother per month, setup fee, SMS price per message, and currency. Empty until an admin sets them.
- **Usage report:** for one organisation and one month: active clinics, active mothers followed, SMS sent, and an estimated amount. Export is CSV or PDF. Counts only. No mother names or phone numbers.

Partner organisations in settings remain the report-access partners. Paying customers are the separate Organisations list.

## Still open

- Prices (TC-41)
- Contract terms (TC-41)
