# Recycle Bin (Insights › Recycle Bin)

Nothing deleted in Swift Lane is gone for good straight away. Every deleted record goes into the recycle bin first. From there it can be restored exactly as it was, or deleted permanently by a Developer, Super admin or Administrator. Every deletion, cancellation, restore and permanent deletion is recorded in an append-only deletion log.

## Who can do what

| Action | Who |
|---|---|
| See the bin and the deletion log | `view_recycle_bin` (Super admin and Administrator by default). Staff below admin rank see only what they deleted themselves. Customers and riders never see it. |
| Restore | `restore_recycle_bin` (Super admin and Administrator by default) |
| Delete permanently | Admin rank only: Developer (a super admin with developer access), Super admin, or Administrator with `purge_recycle_bin`. Granting `purge_recycle_bin` to a lower role has no effect. A reason and typing `DELETE` are required. |

## How deletions reach the bin

1. **Database triggers (primary).** Every business table has a `BEFORE DELETE` trigger, `rb_bd_<table>`, that copies the whole row as JSON into `cdb_recycle_bin`. This catches every delete, whichever code ran it: legacy AJAX, the Swift Lane screens, the API, raw PDO, cron jobs. `cron/recycle_bin.php` installs the triggers and re-creates one whenever its table's columns change. The page also does this for admins, at most once an hour.
2. **Application capture (fallback).** If a table has no trigger (the database account lacks the `TRIGGER` privilege, or the table is new since the last sync), `lib/Conexion.php` copies the rows the `DELETE` is about to remove first, using the same `WHERE` and values. The copy and the `DELETE` share one transaction (a savepoint inside the caller's transaction). If the copy fails, the `DELETE` is refused, so nothing is lost silently. If the `DELETE` fails, the copy is dropped.
3. **Soft deletes.** A deleted shipment is hidden (`is_deleted = 1`) rather than removed. It is filed in the bin with the status it had. Restoring puts that status back. Deleting it permanently removes the shipment with its items, addresses, history and files. A shipment that has payments recorded stays in the bin until the payments are reversed. Shipments soft-deleted before the bin existed are filed automatically, as "Before the recycle bin".

Rows deleted by one request share one batch. Deleting a pickup (order, items, address, tracking history) is one entry in the bin, and it restores as one.

**Who did it.** `Conexion` stores the signed-in user, IP, page and batch id in MySQL session variables (`@sl_actor_id`, `@sl_actor_name`, `@sl_ip`, `@sl_uri`, `@sl_batch`, `@sl_tz`), and the triggers read them. Deletes made directly in the database, with none of these set, are recorded as `Database: <account>`.

**Not captured** (housekeeping, see `RB_SKIP_PATTERNS` in `helpers/recycle_bin.php`): tokens, sessions, OTPs, locks, caches, positions and pings, queues and outboxes, logs and audit tables, request metrics, heat-map data, the number registry, and join tables that are rewritten on every save (role and department permissions, read receipts, preferences). Permission changes are still in the activity log with a before/after diff. Add more tables with `define('CDP_RECYCLE_BIN_SKIP', ['cdb_x', ...]);` in `config/config.php`. `TRUNCATE` and `DROP TABLE` bypass triggers and are never captured.

## Restore and permanent deletion

- **Restore** re-inserts every row of the entry with its original id, inside one transaction. If any row can't go back (its id or number is in use again, or its table is gone), nothing is restored and the reason is shown. A column added since the delete gets its default.
- **Delete permanently** clears the saved copy. The entry itself stays as a tombstone, with what it was, who deleted it, who erased it, when and why. Bin entries can't be deleted (trigger `rb_recycle_bin_no_delete`).
- Nothing is purged automatically.

## Deletion log

`cdb_deletion_log` is append-only. Triggers `rb_deletion_log_no_update` and `rb_deletion_log_no_delete` block edits and deletes. It records:

- `deleted`: every delete the app records in the activity log, linked to the bin batch;
- `cancelled`: every cancellation (shipments, pickups, consolidations, anything whose action or status says cancel or void);
- `restored` and `purged`: who, when, how many rows, and the reason.

The hook is in `cdp_activityLog()` (`helpers/activity_log.php` → `rb_fromActivity()`), so every endpoint that already writes the activity log feeds it.

## Files

| File | Role |
|---|---|
| `helpers/recycle_bin.php` | Engine (`rb_*`): capture, triggers, restore, purge, log, permissions, listing |
| `lib/Conexion.php` | Session context for the triggers; copy-before-delete fallback |
| `recycle_bin.php` | Page and actions (`op=restore`, `op=purge`, `op=sync`, `?detail=`) |
| `views/sl/pages/RecycleBin.php`, `assets/swiftlane/pages/RecycleBin.css`, `dataJs/sl/recycle_bin.js` | Page |
| `migrations/2026_12_21_recycle_bin.sql` | Tables and the three permissions |
| `cron/recycle_bin.php` | Installs and refreshes the triggers (daily) |
| `scripts/recycle_bin_triggers.php` | Prints the trigger SQL for a database administrator |
| `tests/recycle_bin_test.php` | Tests (`RB_TEST_DB=1` runs them against a throwaway database) |

## Installing

```bash
mysql -u USER -p DBNAME < migrations/2026_12_21_recycle_bin.sql
php cron/recycle_bin.php
```

Then schedule `cron/recycle_bin.php` daily. If it reports that triggers can't be created, the account lacks the `TRIGGER` privilege. Either grant it, or have a database administrator run the printed SQL (re-run after schema changes):

```bash
php scripts/recycle_bin_triggers.php > recycle_bin_triggers.sql
```

Until then, the application capture still covers deletes made through the app, and the page shows how many tables the database covers.
