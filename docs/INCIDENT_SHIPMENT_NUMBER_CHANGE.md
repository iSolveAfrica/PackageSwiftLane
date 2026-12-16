# Incident report: shipment number changes between "save" and "print"

**Date:** 2026-12-14
**Reported:** a shipment recorded with **SAS618823** on the form printed a label reading **SAS151223**. Also, after saving, staff could not reprint the label from the shipment list's three-dot menu.

## What the video shows

1. The Record Shipment form (`courier_add.php`) shows shipment number **618823**.
2. Staff press Save, then **Print Label** in the success popup.
3. The label tab opens as *Package Label – SAS151223*, and the label itself says **SAS151223**.

The label was correct for the record that was saved: the shipment really is stored as SAS151223. The number on the form was never saved.

## Root cause

### 1. The number on the form is only a suggestion

When the form loads it shows a proposed number. On save, the server *claims* a number through `cdp_uidClaim()` (`helpers/unique_ids.php`). That function keeps the number on screen only if the registry table `cdb_unique_ids` has no entry for it. If the number is already reserved, the server **silently picks a new random number**. The screen still showed the old number, and the success popup did not say which number was saved.

### 2. Why 618823 counted as "already taken"

In `ajax/courier/add_courier_ajax.php` the number was claimed **before** several checks that can still reject the save:

* no tariff configured for the route, mode or weight (`tariff_not_found`)
* agency user without an agency, or a customer from another agency
* the database insert failing

When one of those checks failed, the save was rejected but **the number stayed reserved**. Staff fixed the problem and pressed Save again. By then the form's own number (618823) was "taken" by the failed attempt, so the server quietly saved the shipment as 151223.

Other paths that cause the same swap:

* two people who see the same suggested number and save at about the same moment (the claim protects against duplicates; it simply moves the second person to a new number)
* a slow or failed network response, after which staff press Save again

### 3. Why "Print Label" was missing from the three-dot menu

In the shipment list (`ajax/courier/courier_list_ajax.php`) and on the shipment view page:

* The first "Print Label" entry only appeared when `order_incomplete == 0`. Every shipment created by staff is saved with `order_incomplete = 1`, so this entry never appeared for them.
* The second entry required the `print_label` permission, which many staff roles do not have.

The save popup's Print Label button does not check that permission. Staff could therefore print **once** right after saving, but could not reprint later.

## Fix

| Area | Change |
|---|---|
| `ajax/courier/add_courier_ajax.php` | The number is now claimed **after** every check that can reject the save. If the insert fails, the number is released. The response now returns the number actually saved (`order_no`, `order_track`) and `number_changed`. |
| `helpers/unique_ids.php` | New `cdp_uidReclaimOrphan()`. A reservation older than 2 minutes with no real shipment behind it is treated as left over from a failed save and freed, so the retry keeps the number on screen. Numbers that are really in use are never reused. This applies to every form that uses the registry (shipments, pickups, packages, consolidations, lockers). It also frees numbers already stuck from past failures. |
| `dataJs/courier_add.js` | After saving, the form's number field updates to the saved number. The success popup shows **"Shipment number: SAS…"** in large text. If the number had to change, a yellow warning says so: *"The number shown on the form (SAS618823) was already taken, so this shipment was saved as SAS151223. Use this number on the package."* |
| Shipment list three-dot menu, shipment view menu, bulk "Print label" | Shown to anyone with `print_label`, `add_shipment` or `edit_shipment`. Removed the duplicate entry that never appeared. |

## Verification

Claim logic was run against a real MariaDB instance:

* a fresh number is kept ✔
* a reservation from a save still in progress is not taken over ✔
* a reservation left by a failed save (older than 2 minutes) is reused, so the retry keeps its number ✔
* a number that really exists on a shipment is never reused ✔
* a released number can be claimed again ✔

## What staff should know

* Always write or print the number shown in the **success popup** or on the label, not the one typed at the start.
* If the popup turns yellow, the number changed. Use the new one.
* To reprint a label at any time: **Shipment list → ⋮ → Print Label**, or open the shipment → ⋮ → Print Label.
