# Incident: SAS numbers on boxes that are not in the system (7–15 Dec 2026)

**Reported:** from Wednesday 9 Dec, and especially Friday 11 Dec, boxes were labelled with SAS numbers (e.g. **SAS079872**) that cannot be found in the system, so the packages cannot be assigned to customers.

## Root cause

This is the same defect as `INCIDENT_SHIPMENT_NUMBER_CHANGE.md`, which was fixed on **Mon 14 Dec** (commit c4bf43d). That fix was not live during 7–11 Dec.

Before the fix, the Record Shipment save (`ajax/courier/add_courier_ajax.php`) worked like this:

1. The form shows a suggested number (e.g. 079872). Staff label the box with it.
2. On Save, the server **reserved** that number *before* running the checks that can reject the save (no tariff for route/weight, agency checks).
3. If a check failed, the save was refused but the number **stayed reserved**.
4. Staff corrected the form and pressed Save again. The form's number was now "taken", so the server **silently saved the shipment under a new random number** (e.g. SAS151223). The success popup did not show the number.
5. Result: the box says SAS079872; the system has the same package, with all its details, as SAS151223. Searching for SAS079872 finds nothing.

The same swap happens on a double click or a slow network response after the first save succeeded (then the package exists twice, under two numbers), and when two people save the same suggested number at once.

Nothing was deleted: the package data is in the system under a different number. The number registry (`cdb_unique_ids`) still holds every number that was handed out, and the activity log holds each refused attempt with the number that was on the form. Together they let us match each box number to the saved record.

## Did the 14 Dec commit cause it?

No. It was committed on 14 Dec, after the reports, and it fixes this cause:

* the number is claimed only after every check passes, and released if the insert fails
* an old reservation with no record behind it is reused, so a retry keeps the number on screen
* the success popup shows the saved number in large text, and turns yellow if the number had to change

The other entry screens (client shipment, pickup, package, package from pre-alert) do not reject a save after claiming the number, so they never had this gap.

What the fix cannot prevent: if someone else saves the same suggested number first, the second save still gets a new number. It now gets a yellow warning instead of a silent change. **Label boxes only from the success popup or the printed label, never from the number shown on the blank form.**

## Forensic audit tool

**Reports → Package Forensic Audit** (`package_forensics.php`) is open to Admin / Super Admin roles that have the *View activity logs* permission. It is read-only. It defaults to Monday of last week through today, and covers:

1. **Numbers handed out but never saved.** These are the box numbers that are not in the system. Each is paired with the record most probably saved in its place: same type, saved within 30 minutes, same customer and/or same staff member, with a confidence level.
2. **Refused or failed save attempts:** who, when, the number on the form, the customer and the IP address.
3. **Saved but hidden from the lists:** status or category IDs that do not exist, no customer, or no agency.
4. **Everything entered, grouped by day:** number, saved time, time the number was handed out, staff member, customer, tracking number, mode, status, agency, office, weight, total, prints and edits.
5. Deletions and cancellations.
6. Labels printed for records that no longer exist.
7. Numbers stored on more than one record.
8. The full timeline of package-input activity.

The page also has a **Look up a number** box: enter `SAS079872` to see everything the database knows about it. **Download full report (CSV)** exports every section.

Times are in the system time zone. If the database clock runs in another zone, registry times are converted to the system time zone.

---

## Update 15 Dec 2026: every cause found, and the permanent fix

### More causes found

The 14 Dec fix closed the tariff/agency gap on **Record Shipment** only. A review of every add screen found more ways for the number on the box to differ from the number saved. All of them came from one design flaw: **the number on the form was only a suggestion, and the save quietly switched to another number whenever the suggested one was unavailable.**

| # | Cause | Screens |
|---|---|---|
| 1 | When the database insert failed, the claimed number was **kept**. The retry was silently given a different number. (The note above, which says these screens "never had this gap", was wrong.) | Package, package from pre-alert, pickup |
| 2 | In random-number mode (the mode used here: SAS618823, SAS079872…) the form showed an **unchecked** random number. If that number was already reserved or used, the save silently picked another one. | All four add screens |
| 3 | The package form was pre-filled from the **shipment** sequence, not the package sequence. In sequential mode its suggestion could already be taken, so the save switched numbers. | Package |
| 4 | Two people opening the form at the same moment saw the same suggestion. The second person to save was silently switched to another number. | All four (sequential mode) |
| 5 | A double click or slow network sent the save twice. The second request saved the package **again**, under a new number. | All four |
| 6 | Typing in the number box padded it to a length equal to the number itself, not the configured number of digits. | Record Shipment, Package |

### The fix: each number is issued to one person

`helpers/unique_ids.php` (functions `cdp_uidHold`, `cdp_uidClaimFor`, `cdp_uidVerifySaved`, `cdp_uidStatus`):

* **Opening an add form issues the number to the logged-in person** and records it (`cdb_unique_ids.held_by`). Nobody else can get or save that number. Opening the form again shows the **same** number until it is saved, so a number already written on a box is never lost. *Get a new number* issues another; the old one stays reserved.
* **The save stores exactly the number on the form, or refuses with the reason.** It never switches numbers. Possible refusals:
  * the number is reserved for someone else (names the person);
  * the number is already saved (double click, or already entered);
  * a save with the number is running right now.
* **If the insert fails, the number returns to its owner** as unsaved, so pressing Save again keeps it.
* **After saving, the record is read back from the database.** The check confirms the stored number is the one on the form and is on exactly one record. The confirmation screen shows the number read back, not the number the form sent.
* **Numbers issued but not saved are reported as NOT SAVED:**
  * on the add form ("N number(s) issued to you are NOT SAVED…", with *Use this number*);
  * in the Package Forensic Audit, which shows who each number was issued to.
* Old reservations with no owner are handled as before. Bulk imports, multiple-add, the API and the client portal still allocate numbers server-side and never touch a number issued to a person.

### What staff see after Save

A confirmation that has to be completed before moving on:

1. **"Saved in the system as SAS…"**, in large text, read back from the database.
2. **Automatic checks** that the label and the receipt both show that SAS (✓ / ✗).
3. **Two boxes to tick:** "The SAS written on the package is SAS…" and "The SAS on the printed label / receipt is SAS…".
4. **Create next package** stays disabled until both boxes are ticked. It opens a fresh form with a new number.

Screens covered: Record Shipment, Package, Package from pre-alert, Pickup (full form).

### Verified against MariaDB

22 scenario checks passed: issue, re-open, another user refused, double click refused, retry after a failed insert keeps the number, read-back, duplicate detection, typed numbers, legacy reservations, bulk paths cannot take a held number. In addition, 20 simultaneous form opens produced 20 different numbers.
