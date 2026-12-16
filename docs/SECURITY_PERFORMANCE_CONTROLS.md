# Security, financial-integrity and performance controls

The control register for the *Shipping ERP performance and security checklist*.
Each control has a status, an owner role, a priority and the evidence that shows it is done.
This work does not change any workflow: no screen, button or step was added to or removed from daily use.

**Status**
- **In place** — the control existed before this work. The evidence was checked.
- **Built** — the control was added in this change.
- **Gap** — the control is not done yet. It is listed so it stays visible.

**Priority**
- **P0** — access control, financial integrity or data loss. Fix first.
- **P1** — important.
- **P2** — improvement.

**Owners** are roles, not named people. Assign one person per role:
- **Engineering lead** (Eng)
- **Finance controller** (Fin)
- **Operations manager** (Ops)
- **System administrator** (SysAdmin)

**Quarterly review.** In the first week of each quarter, the system administrator does these steps:
1. Run `php cron/security_controls.php`. It must print only `security-controls done`.
2. Run the CI job `accounting`. It must be green.
3. Read the Log Center alerts from the last quarter.
4. Update the status column below.

The engineering lead signs off the review.

## Deploying what was built

1. Deploy the code.
2. Install the database part. Choose **one** of these:
   - Run `php cron/security_controls.php` as the application's own database user. This works when that user can create triggers. On MySQL with binary logging, that needs `log_bin_trust_function_creators=1` or the `SUPER` privilege.
   - Have a database administrator run `database/append_only_audit.sql`. Then run the cron script for the indexes and alerts.
3. Schedule the cron script daily, off-peak. It is idempotent and only adds what is missing. Modules that are switched on later bring new tables, and the next run picks them up.
4. Optional: set `CDP_SESSION_LIFETIME` and `CDP_WRITE_RATE_LIMIT` in `config/config.php`. See `config/config.example.php`.

The script exits with status 1 and names anything it could not install.

## Security and financial protection

| # | Control | Status | Pri | Owner | Evidence |
|---|---|---|---|---|---|
| S1 | Permissions enforced on every page and API | In place | P0 | Eng | `helpers/ajax_guard.php` (`require_login`, `require_permission`). Of 451 AJAX endpoints, 16 have no login check, and each of those is public by design (tracking, sign-in, webhooks). 36 check roles directly instead of through `require_permission`. `backup_restore_ajax` is retired (410). |
| S2 | Financial views limited by role and agency | In place | P0 | Fin | Separate permissions: `accounting_prepare`, `accounting_post`, `accounting_bank` and `accounting_settings`. Agency scoping is in `ajax_guard.php`. |
| S3 | MFA | In place, **gap** | P0 | SysAdmin | OTP is on by default, with trusted devices and passkeys (`helpers/webauthn.php`). **Gap:** an administrator can turn OTP off for everyone. `sc_report()` flags `otp_enabled: OFF`. Keep it on. |
| S4 | Secure sessions | In place | P0 | Eng | `loader.php`: Secure, HttpOnly and SameSite=Lax cookies, HSTS, CSP and security headers. The session id is regenerated at sign-in. |
| S5 | Inactivity timeout for every role | **Built** | P0 | Eng | `lib/User.php` `cdp_checkInactivity()`. Administrators were already signed out when idle. Every signed-in role is now signed out when idle for longer than `CDP_SESSION_LIFETIME` (8 h by default). Before, PHP's garbage collector enforced this only now and then. Checked through the real `loader.php` and `User`: idle 9 h → signed out; idle 1 h → still signed in. The existing staff idle logout (`hr_access.php`) is unchanged. |
| S6 | Sign-out of other sessions on password change | **Built** | P0 | Eng | `helpers/security_controls.php`, `sc_sessionPasswordGuard()`. Each session holds a fingerprint of the password hash, keyed by user id so *View as* keeps working. When the hash changes, the next request ends every other session of that account. The session that made the change is updated, so it stays signed in. Sessions from before this deploy are adopted, not signed out. Evidence: `scripts/check_security_controls_db.php`, check 5, plus an end-to-end run through `loader.php`. |
| S7 | CSRF, prepared queries, escaping | In place | P0 | Eng | `require_login()` checks the CSRF token. The PDO wrapper is `lib/Conexion.php`. |
| S8 | Rate limits | In place + **built** | P1 | Eng | Sign-in throttling was already in place (`cdb_login_attempts`). **Built:** a limit on changes per session, `sc_writeRateLimit()`, called from `require_login()`. It counts POST requests only, with a default of 600 a minute. Over the limit, the request gets HTTP 429 with `Retry-After: 60`. The first refusal is written to the activity log with `outcome:denied`. Reads are never limited. |
| S9 | Separation of financial duties | In place | P0 | Fin | Preparing, posting, bank work and settings are separate permissions (S2). Grant `accounting_post` to different people from `accounting_prepare`. |
| S10 | Append-only audit trail with before/after values | In place + **built** | P0 | Eng | Before/after diffs already existed: `cdb_activity_log` and `cdp_activityDiff`. **Built:** database triggers that refuse UPDATE and DELETE on `cdb_activity_log` and `cdb_acc_audit`. They hold even for direct SQL, not only for the app. Evidence: check 1. |
| S11 | Posted entries traceable and corrected only by reversal | In place + **built** | P0 | Fin | `SwiftAccounting::reverse()` and `voidDocument()` link the correction to the original (`reversal_of`). **Built:** triggers stop anyone from editing, un-posting or deleting a posted journal, and from changing or deleting its lines. The only change allowed is setting the reversal link. Drafts stay editable. Evidence: check 2 (8 assertions), plus the full existing accounting suite run with the triggers on. |
| S12 | Secure uploads | In place + **built** | P0 | Eng | `helpers/uploads.php` checks content type and stores files under random names. **Fixed:** `ajax/tools/config_logo_ajax.php` trusted the browser's MIME type and kept the uploaded file's name, so a `.php` file could be uploaded and run. It now uses `cdp_uploadStore`. **Built:** `.htaccess` files in `order_files/`, `files/`, `pre_alert_files/`, `assets/payment_packages/` and `assets/uploads/` stop the server running scripts in those folders. Tested on Apache 2.4 with mod_php: without the files, `evil.php`, `evil.PHP` and `evil.php.jpg` all ran; with them, every case returns 403, and images and PDFs still load. **Gap:** nginx ignores `.htaccess`, so an nginx host needs `location` rules for these folders. The legacy views `views/consolidate*/` keep the uploaded file's extension. They are not routed on this branch, but delete or fix them before re-enabling. |
| S13 | Secrets and connections protected | In place | P0 | SysAdmin | `config/config.php` is gitignored. Webhook secrets are kept in settings. HTTPS and HSTS are set in `loader.php`. |
| S14 | Unusual activity monitored | **Built** | P1 | SysAdmin | Log Center alert rules (`cron/log_center_alerts.php`), seeded once by `sc_seedAlerts()`. They fire on: <br>• ≥20 failed sign-ins in an hour<br>• any permission or role change<br>• ≥15 exports in an hour<br>• ≥30 deletions in an hour<br>• ≥50 refused actions in an hour<br>• ≥25 payment edits or deletions in an hour<br>Thresholds can be changed in Log Center. Evidence: check 4. |
| S15 | Recovery proven | **Gap** | P0 | SysAdmin | Nothing in the code can prove recovery. Each quarter, restore the latest backup into a scratch database. Run `scripts/check_accounting_db.php` against it, and compare row counts for `cdb_add_order`, `cdb_acc_journals` and `cdb_activity_log`. Record the date and the result here. |

## Performance and reliability

| # | Control | Status | Pri | Owner | Evidence |
|---|---|---|---|---|---|
| P1 | Measure key workflows | In place | P1 | Eng | Request metrics (`dev_metrics`) on the developer dashboard. |
| P2 | Service targets (SLOs) | **Gap** | P2 | Ops | Not set. Proposal: 95% of page loads under 1.5 s; 99% of saves under 2 s. Check them against `dev_metrics`. |
| P3 | Indexes for busy lookups | **Built** | P1 | Eng | `sc_ensureIndexes()` adds 14 indexes, all named `idx_sc_*`. It skips any index another index already covers. The indexes cover:<br>• users by username, email and role<br>• shipments and pre-alerts by number, and by agency and date<br>• consolidation numbers<br>• `order_id` on the item, detail, history and charge tables<br>• activity log by verb and time<br>Evidence: check 3. `EXPLAIN` shows the per-request user lookup uses an index. |
| P4 | Pagination | Partial | P1 | Eng | Some list endpoints page in SQL (`LIMIT`/`OFFSET`). Not every list has been audited: check any screen that `dev_metrics` shows as slow. |
| P5 | Caching | **Gap** | P2 | Eng | No shared cache. Add one only where `dev_metrics` shows a hotspot. |
| P6 | Background jobs | In place | P1 | Eng | `cron/` scripts: alerts, notifications and this controls job. |
| P7 | Exact money arithmetic and idempotency | In place | P0 | Fin | Accounting stores integer minor units. Posting is idempotent by `source_key`. Evidence: `scripts/check_accounting_currency.php`. |
| P8 | Overload protection | **Built** | P1 | Eng | The change rate limit (S8). |
| P9 | Monitoring without sensitive data in logs | In place | P1 | Eng | The activity log stores field diffs. Fields named like passwords, tokens and secrets are masked (`cdp_activityIsSecret` in `helpers/activity_log.php`). The password fingerprint (S6) is a truncated hash of a hash, and is kept only in the session. |
| P10 | Load tests | **Gap** | P2 | Eng | Not done. |

## Shipping-specific controls

| # | Control | Status | Pri | Owner | Evidence |
|---|---|---|---|---|---|
| H1 | Auditable status history | In place | P0 | Ops | `cdb_order_user_history`, plus the activity log, which is now append-only (S10). |
| H2 | Idempotent label, billing, payment, dispatch and delivery | In place | P0 | Eng | Shipment numbers are held per person and checked after saving (`helpers/unique_ids.php`). Payment webhooks are idempotent by reference. Accounting is idempotent by `source_key`. |
| H3 | Personal data protected | In place | P1 | Eng | Sign-in and permissions are required (S1). Exports are guarded, and bulk exports raise an alert (S14). |
| H4 | Proof of delivery controlled | Partial | P1 | Ops | Files go through `cdp_uploadStore` and are protected from execution (S12). **Gap:** viewing proof of delivery is not logged. |
| H5 | Reconciliation | In place | P0 | Fin | Bank reconciliation in accounting (`accounting_bank`). |
| H6 | Authenticated webhooks with replay protection | In place | P0 | Eng | Paystack: HMAC checked with `hash_equals`, idempotent by reference. Hubtel: each callback is checked again through the Status Check API. |
| H7 | Outage handling | **Gap** | P2 | Ops | No written runbook. |

## Evidence: how to re-run

```bash
SL_TEST_DSN='mysql:host=127.0.0.1;dbname=controls_test' SL_TEST_DB_PASSWORD=… php scripts/check_security_controls_db.php
```

The database name must contain `test`. This runs in CI: see the job `accounting` in `.github/workflows/validate-temp.yml`. After this script, the job runs the full accounting suite on the same database, with the triggers installed.

Last local run (MariaDB, fresh schema):
- `check_security_controls_db.php`: 31 passed, 0 failed.
- `check_accounting_db.php`: passed, including the atomic import rollback.
