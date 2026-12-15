# HR & Payroll (Ghana)

HR & Payroll is its own section of the app: sidebar group **HR & PAYROLL**, one page per area
(`hrm.php?view=dashboard|employees|attendance|leave|time|payroll|approvals|loans|performance|training|cases|exits|insights|reports|settings|my`).
It is also its own module in Settings › Modules (switching it off hides the section and turns off office sign-in and idle logout).
Every staff member gets **My HR**; the other pages follow the HRM_PAYROLL permissions.

## 0. Office sign-in and idle logout (staff)

- **Sign in for work within 50 m of the office.** After logging in, staff (not administrators or super administrators) land on
  `hr_signin.php`, which reads the device location; the server compares it with the office coordinates of the branches the person is
  assigned to (HR branch, or any branch they have access to in Staff & Branches) and opens a work session. Until then every page goes
  back to the sign-in page and every AJAX call is refused (403). Refused attempts are logged with the distance.
- The fix counts as inside when the office is within radius + reported accuracy (accuracy credit capped at the radius); fixes less precise
  than *Reject locations less precise than* (100 m) are refused. Offices can have their own radius.
- **Idle logout after 10 minutes.** The page warns 60 s before and signs out; the server enforces the same limit (background polling does
  not count as activity), so a closed laptop or background tab is signed out too. The work session is closed at the last activity.
- **Attendance:** each sign-in → sign-out / idle logout is a work session (`cdb_hr_attendance`) and becomes timesheet hours
  (setting), which pay hourly staff at the branch rate.
- **Settings** (HR settings › *Work sign-in & security*): on/off for each rule, radius, accuracy limit, which offices count, what to do with
  staff who have no office location (allow / block), apply to drivers too, idle minutes, warning seconds, sessions → timesheets.
  Office coordinates: HR settings › *Office locations* (stand in the office and press *Use my location*, or paste map coordinates).
- **Never affected:** administrators and super administrators (role rank 3+, incl. custom admin roles), customers, partner agencies, and
  drivers unless switched on.
- Limitation: browser location can be faked with developer tools or spoofing apps; the check stops casual off-site sign-ins, not a
  determined person. Pair it with the refused-attempt log and attendance insights.

## 1. How it connects to the existing system

Nothing existing was duplicated, renamed or retyped.

| Existing piece | How HR & Payroll uses it |
|---|---|
| Staff accounts `cdb_users` | One `cdb_hr_employees` row per staff user (`user_id`, one-to-one). Logins, roles and passwords are untouched. Customers (role 1) and agencies (role 6) are never employees. |
| Roles & permissions (`cdb_user_module_actions`, role grants, per-user overrides) | New module **HRM_PAYROLL** with 14 permissions, granted to Super admin (9) and Administrator (2) by the migration. Grant them to other roles in Roles & permissions. |
| Branches and countries (`cdb_staff_branches`, `cdb_staff_countries`, Staff & Branches) | Employee branch, and **hourly rates per branch / office**, including offices outside Ghana (e.g. the US office, rate in USD). Assigning a personal branch rate also gives branch access in Staff & Branches. |
| Shifts (`cdb_staff_shifts`) | Completed clock-in / clock-out shifts become timesheets automatically (setting: hours source, auto-approve). |
| Departments (`cdb_departments`) | Employee department; the backfill reads department membership. |
| Staff profile (`cdb_staff_profiles`) | Employee number, hire date and home branch are copied on backfill; a branch change in HR updates the home branch. |
| Productivity (`helpers/staff_activity.php`) | The dashboard combines measured app activity (active hours, items handled) with paid hours into a productivity score and leaderboard. |
| Audit (`cdb_activity_log`) | Every write, every reveal of sensitive data and every payslip view by HR is logged (module `hrm`). |
| Settings (`cdb_ops_settings`) | Namespace `hrm`. |
| E-mail (Settings › E-mail) | Leave notifications and password-protected payslip PDFs. |

## 2. Data model (`migrations/2026_11_30_hrm_payroll.sql`)

Money is `BIGINT` **pesewas** everywhere; rates are basis points. Rounding is defined once (`hr_pctOf`, half-up per component).

- People: `cdb_hr_employees`, `cdb_hr_positions`, `cdb_hr_documents`, `cdb_hr_history` (effective-dated: hire, promotion, transfer, acting, salary, rate, exit), `cdb_hr_change_requests` (second-person approvals).
- Statutory (effective-dated, admin-editable): `cdb_hr_tax_bands`, `cdb_hr_statutory_rates`.
- Pay structure: `cdb_hr_pay_groups`, `cdb_hr_pay_elements`, `cdb_hr_employee_elements`, `cdb_hr_branch_rates`, `cdb_hr_timesheets`.
- Leave: `cdb_hr_leave_types`, `cdb_hr_leave_requests`, `cdb_hr_leave_adjustments`, `cdb_hr_holidays`.
- Payroll: `cdb_hr_payroll_runs`, `cdb_hr_run_inputs`, `cdb_hr_payslips`.
- Loans: `cdb_hr_loans`, `cdb_hr_loan_repayments`.

Ghana Card, SSNIT, bank account and MoMo numbers are AES-256-GCM encrypted; only the last 4 characters are stored in clear. Uploaded documents live in `hr_files/` (web access denied; served through the endpoint with a permission check).

Rollback: `database/rollback_2026_11_30_hrm_payroll.sql` (drops only the `cdb_hr_*` tables and the module's permission rows; tested).

## 3. Code

| File | Role |
|---|---|
| `helpers/payroll_engine.php` | Pure calculation (no DB). Calculation order, PAYE bands, SSNIT clamping, Tier 2/3, overtime and bonus tax, non-resident, casual, proration, multi-branch hourly pay, deductions cap / net floor, safeguards, loan schedules. |
| `helpers/hrm.php` | Schema, settings, encryption/masking, employees, backfill, approvals, bulk salary, import, branch rates, timesheets, leave, loans. |
| `helpers/payroll.php` | Effective-dated rates, runs (compute, variance, approve, lock, reverse, retro), payslips (HTML / protected PDF / e-mail), payment files, statutory returns, GL journal, HR reports, dashboard and productivity. |
| `ajax/hrm/hrm_ajax.php` | One endpoint; every action checks its permission. |
| `hrm.php`, `views/sl/pages/HrmHub.php`, `dataJs/hrm_hub.js`, `dataJs/hrm_charts.js`, `assets/swiftlane/hrm.css` | The page. Charts are dependency-free SVG with tooltips and value legends; the series palette is CVD-validated for light and dark. |

## 4. Payroll workflow

1. **Create run** (month, pay group, USD rate) → every employee is computed with the bands and rates effective on the last day of the month.
2. **Variance check**: change vs the last locked month above the threshold, new joiners, leavers, zero/negative net, below minimum wage or net floor, missing bank/MoMo.
3. Enter variable pay (overtime hours or amounts, bonus, 13th month, one-off deductions) → recomputed.
4. **Approve** by a different person (enforced; the preparer is refused). Rejection needs a reason. Critical flags block approval (setting).
5. **Lock**: payslips are final, loan repayments are posted. Locked runs are read-only.
6. Bank file (GhIPSS CSV), MoMo payout file, payment status per payslip, e-mail password-protected payslips.
7. Returns: GRA PAYE, SSNIT, Tier 2/3, deductions remittance, register, summary, GL journal (balanced check).
8. Corrections: arrears / adjustments in the next run (**Retro**), or **Reverse** with a reason.

Hourly staff: approved hours per branch × that branch's rate on the period date (personal branch rate › branch-wide rate › personal rate; precedence is a setting). USD rates and USD salaries are converted at the run's rate.

## 5. Admin guide — what is configurable and where (HR & Payroll › Settings)

- **Company & employer**: employer name/TIN/SSNIT number/address, default trustee, employee number format, default pay group.
- **Pay calendar & currency**: working days (actual Mon–Fri less holidays, or fixed), hours per day, default USD rate, proration of joiners/leavers and unpaid leave.
- **Time & hourly pay**: hours source (shifts / timesheets / both), auto-approve clocked hours, overtime threshold and multiplier, weekend multiplier, rate precedence.
- **Payroll controls**: net pay floor, deductions cap (% of gross), variance threshold, block approval on critical flags, two-person rule for salary and bank changes, 2FA for approvers.
- **Leave rules**: route (manager → HR, manager only, HR only), negative balance, leave year, notifications.
- **Loans & advances**: longest loan, largest loan (× basic), default interest, largest advance (% of basic).
- **Alerts**: probation length, contract and document warning windows.
- **Payslips & payments**: footer, show employer contributions / leave balance, PDF password (employee number or date of birth), bank file format, debit account.
- **GL account mapping**: salary expense, employer SSNIT, PAYE / SSNIT / Tier 2 / Tier 3 / deductions / net pay payable.
- **Productivity**: target items per active hour, window.
- **Statutory rates**: SSNIT %, max/min insurable earnings, Tier 3 relief cap, non-resident rate, overtime and bonus tax, casual treatment, reliefs, minimum wage — each with an effective date and history.
- **PAYE tax bands**: whole tables with effective dates; add a new table for a new schedule.
- **Pay elements**: earning/deduction, taxable %, SSNIT-pensionable, recurring, payslip visibility, priority, GL account.
- **Pay groups, leave types, public holidays, positions & headcount, who can do what.**

## 6. Permissions

`hr_view`, `hr_employee_edit`, `salary_view_sensitive`, `salary_change`, `salary_approve`, `payroll_view`, `payroll_prepare`, `payroll_approve`, `payroll_lock`, `leave_approve`, `loan_approve`, `timesheet_approve`, `hr_settings`, `hr_reports`. Line managers decide their own team's leave without extra permissions. Self-service needs none.

Suggested role mapping (create these roles in Roles & permissions if you want them): HR Officer = hr_view, hr_employee_edit, leave_approve, hr_reports; Payroll Officer = payroll_view, payroll_prepare, salary_change, salary_view_sensitive, timesheet_approve, hr_reports; Payroll Approver = payroll_view, payroll_approve, payroll_lock, salary_approve, loan_approve, salary_view_sensitive.

## 7. Tests

```bash
php tests/hrm/payroll_engine_test.php                                   # 87 worked Ghana examples, no DB
HRM_TEST_DB=swl_test HRM_TEST_USER=... HRM_TEST_PASS=... php tests/hrm/hrm_db_test.php   # 93 end-to-end checks, disposable DB only
php scripts/hrm_demo_seed.php --i-know-this-is-a-dev-database           # demo data for dev databases
```

Engine cases: below the tax-free threshold, mid and top band, above the SSNIT maximum, minimum contribution, junior overtime tax (and senior / over-cap), bonus above 15 % and with year-to-date bonus, non-resident, joiner mid-month, unpaid leave, hourly and multi-branch (incl. US office), casual flat, Tier 3 cap, deduction priority / cap / floor, safeguards, reliefs, working days, loans, and the 31 Aug / 1 Sep 2026 band change (GHS 5,000 chargeable: 848.50 old vs 854.50 new).
DB run: backfill without data loss, encryption and masking, second-person approvals (single, bulk, bank), branch rates and shift hours, leave route and eligibility, loans, full run to lock, payment files, returns, GL balance, payslip PDF, P9, retro arrears, reversal, rollback and re-apply, permission checks. Browser: an employee without HR permissions gets 403 from all 18 protected actions and 200 from self-service; POST without CSRF is refused.

## 7b. Part 2 (2026-12-01): performance, training, cases, exits, insights

- **Performance**: appraisal cycles with weighted KPIs; employee self-rating, line manager scores, weighted score 1–5, rating bands and
  suggested increment (settings); a final review can propose the increment as a salary change (second person approves).
- **Training**: courses, invitees, results; a pass adds the certificate (with expiry alert) to the document vault and sets the training bond end.
- **Discipline & grievance**: confidential case log with status, sanction, outcome (required to close) and a dated trail.
- **Exits**: notice and last day, clearance checklist, exit interview, final settlement (unused leave pay, gratuity, redundancy, loan
  recovery — `hr_settlement()` in the engine), added to the final payroll run; a second person completes the exit, which marks the
  employee exited, closes loans and switches off the app login (setting).
- **Insights**: possible ghost workers, shared bank / MoMo accounts (compared decrypted in memory), sudden pay jumps, pay after the exit date,
  missing Ghana Card / SSNIT, and an explainable attrition-risk score.
- New permissions: `attendance_view`, `performance_manage`, `training_manage`, `cases_manage`, `exit_manage`.
- Migration `migrations/2026_12_01_hrm_people_ops.sql`, rollback `database/rollback_2026_12_01_hrm_people_ops.sql`.
- Tests: `php tests/hrm/access_test.php` (39: distance, geofence decisions, who is exempt, open paths, appraisal scoring); the DB run is now
  134 checks. Browser-verified: far-away sign-in refused (403 on every API call), at-office sign-in accepted and returns to the page asked
  for, admin never asked, idle warning then logout at 60 s with a 1-minute setting, server refuses the session after the limit with only
  background polling.

## 8. Assumptions and decisions for you

1. **Statutory values must be verified before go-live.** Seeded from the brief and public sources: Act 1178 bands from 1 Sep 2026 (0 % on GHS 588, 5 % on 80, 10 % on 100, 17.5 % on 2,900, 25 % on 16,000, 30 % on 30,332, 35 % above 50,000). Secondary sources quote the 30 % band as 30,332 or 30,334; 30,332 was used because it makes the top band start exactly at GHS 50,000. Also: minimum insurable earnings GHS 587.78 (gives the GHS 79.35 minimum Tier 1 contribution), daily minimum wage GHS 21.77, relief amounts, 2026 holiday dates (Eid dates marked "verify").
2. **Non-resident**: flat 25 % on taxable pay less employee SSNIT, no reliefs. Confirm whether your non-residents contribute to SSNIT (set "SSNIT exempt" per employee if not).
3. **Tier 3 relief**: capped at 16.5 % of basic; employer Tier 3 above the remaining cap is treated as a taxable benefit.
4. **GRA / SSNIT upload formats**: the PAYE and SSNIT exports have the right fields but should be mapped to the current GRA/SSNIT templates column-for-column before the first filing. Same for each bank's GhIPSS file layout.
5. **MoMo payouts** are a file export; no live API call (needs provider credentials and a contract).
6. **2FA for approvers** relies on the app's existing OTP / passkey login; enforcing it per role needs a small change in the login flow — say if you want it.
7. **Encryption key**: define `CDP_HRM_KEY` in `config/config.php` (long random string, keep a copy). Without it the key is derived from the install secret in the database, which is weaker.
8. **Database package**: `database/fresh_install_schema.sql` / `upgrade_existing_database.sql` were not regenerated, because the generator would also pull in other recent migrations that are not yet in the package. Apply `migrations/2026_11_30_hrm_payroll.sql` directly (the app also applies it on first visit to HR & Payroll if the DB user may create tables).
9. Not built: biometric device import, an HR policy chatbot (the app's AI assistant could be pointed at an HR policy document), WhatsApp payslips.
10. Apply `migrations/2026_12_01_hrm_people_ops.sql` after the first HR migration (or let the app apply both on first visit).
