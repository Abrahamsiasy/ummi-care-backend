# FAQ

## A possible duplicate mother was found

The system checks:

- the same phone number, or
- the same first name, last name, birth year within 2 years, and the same area or clinic

If you can see the existing mother, click **Open existing**.

If you cannot see her, the page shows initials, birth year, area, and clinic, and says **Ask the clinic supervisor**.

If this is a different person, tick **This is a different person** and save again. The website stores who confirmed that.

The check runs when you save **Register mother**.

## The phone may be wrong

The mother record shows **Phone may be wrong** after a follow-up attempt with outcome `wrong_number`.

To clear it, open the mother record, click **Profile**, change **Phone**, and click **Mother saved.** Saving a different phone clears the flag.

SMS is skipped when there is no phone, or phone type is none.

## Offline sync from the app

The staff phone app talks to this website. The app itself is not in this repository.

What the website does:

- The app must send the `X-App-Version` header. A missing version, or a version older than `api.min_app_version` (default 1.0.0), is refused with: Please update the app to continue.
- Only midwife, supervisor, and data clerk can log in to the app. Other roles are refused with: This account cannot use the app.
- A midwife download includes only assigned mothers. A supervisor or data clerk download includes mothers at their clinics.
- Soft-deleted records are sent so the phone can remove them.
- If the staff clinic assignments change, the next download sets `reset_required`.
- If a mother is newly assigned, the next download includes her records in full. If an assignment ends, her record UUID is listed in `removed_mothers` so the phone can delete her local records.
- Uploads are saved once per `mutation_uuid`. Sending the same change twice returns the first result and does not create two visits.
- A visit uploaded before the mother exists is held as missing parent. After the registration arrives, the visit can apply.
- A registration without consent is rejected. A suspected duplicate is returned unless the app confirms it is not a duplicate.
- An offline registration gets its mother number when it syncs.
- If the phone and the website changed different fields, the website merges them. If both changed the same field, the website keeps its value and opens a **Sync conflicts** row.
- Supervisors and admins open **Sync conflicts**, then **Keep server** or **Apply phone value**.
- Deletes from the phone are refused.
- If an admin clicks **Revoke** on a device, the next app call fails with: This device has been revoked.

The mother app is off while `mother_app.enabled` is false. Mother login then returns: The mother app is turned off.

## Missed visits

A schedule item becomes missed when its window ends and no visit completed it.

Then:

- **Due and missed** shows the item as missed, with days overdue.
- If the mother has an assigned midwife, a missed-visit follow-up is opened and the assigned midwives are notified.
- If SMS is on, a missed-visit SMS is queued 1 day later by default, inside 08:00 to 19:00.
- Staff record attempts on **Missed-visit follow-up**.
- If she will come, a new appointment date reschedules the item.
- If a later visit or other completion finishes the item, the follow-up is closed with reason `completed`.
- After 3 attempts with outcome `not_reached` or `wrong_number`, the follow-up closes as unreachable and supervisors are notified.

SMS is skipped if SMS is off, consent is missing, there is no phone, or the daily limit is reached. Open the message in **Message log** to see **Skip reason**.

## Forgot password with only a phone

**Forgot password?** asks for an email. If the account has no email, an admin or supervisor must open the staff record and click **Reset password**. Give the temporary password to the person. They must change it at next login.

## Why did I not get a menu item?

The left menu hides items your role cannot open. Ask an admin if you need a different role. Do not share accounts.
