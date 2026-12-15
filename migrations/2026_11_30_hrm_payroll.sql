-- =============================================================================
-- 2026-11-30  HR & Payroll (Ghana)
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_30_hrm_payroll.sql
--
-- Additive only: new cdb_hr_* tables, new permission rows, seed rows. Nothing
-- existing is dropped, renamed or retyped. HR data hangs off the existing
-- staff accounts (cdb_users.id) one-to-one, and reuses the existing branches
-- and countries (cdb_staff_branches / cdb_staff_countries), departments
-- (cdb_departments), shifts (cdb_staff_shifts) and the permission tables.
-- Safe to run again. helpers/hrm.php also applies this file on first use.
-- Rollback: database/rollback_2026_11_30_hrm_payroll.sql
--
-- MONEY: BIGINT pesewas (GHS 1.00 = 100). RATES: basis points or decimal text.
-- STATUTORY SEED DATA MUST BE VERIFIED against the official GRA / SSNIT
-- publications before go-live; every value is admin-editable and effective-dated.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Employee profile: one row per existing staff account ------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_employees (
    user_id              INT NOT NULL,
    employee_no          VARCHAR(30) NULL,
    ghana_card_enc       TEXT NULL,               -- Ghana Card PIN (also the TIN), encrypted
    ghana_card_last4     VARCHAR(8) NULL,
    ssnit_no_enc         TEXT NULL,
    ssnit_last4          VARCHAR(8) NULL,
    tier2_trustee        VARCHAR(120) NULL,
    date_of_birth        DATE NULL,
    gender               VARCHAR(10) NULL,
    marital_status       VARCHAR(16) NULL,
    dependants           INT NOT NULL DEFAULT 0,
    children             INT NOT NULL DEFAULT 0,
    aged_dependants      INT NOT NULL DEFAULT 0,
    disabled             TINYINT(1) NOT NULL DEFAULT 0,
    next_of_kin          TEXT NULL,               -- JSON {name, relation, phone, address}
    emergency_contact    TEXT NULL,               -- JSON
    beneficiaries        TEXT NULL,               -- JSON [{name, relation, share}]
    hire_date            DATE NULL,
    confirmation_date    DATE NULL,
    probation_end        DATE NULL,
    contract_type        VARCHAR(20) NOT NULL DEFAULT 'permanent',   -- permanent|fixed_term|casual|intern|national_service
    contract_end         DATE NULL,
    grade                VARCHAR(20) NULL,
    step                 VARCHAR(10) NULL,
    job_title            VARCHAR(120) NULL,
    position_id          INT NULL,
    department_id        INT NULL,                -- cdb_departments.id
    branch_id            INT NULL,                -- cdb_staff_branches.id (offices in any country, e.g. a US office)
    cost_centre          VARCHAR(40) NULL,
    line_manager_id      INT NULL,                -- cdb_users.id
    work_location        VARCHAR(120) NULL,
    residency            VARCHAR(14) NOT NULL DEFAULT 'resident',    -- resident|non_resident
    is_junior            TINYINT(1) NOT NULL DEFAULT 0,             -- qualifies for the junior-staff overtime tax
    ssnit_exempt         TINYINT(1) NOT NULL DEFAULT 0,
    pay_group_id         INT NULL,
    pay_type             VARCHAR(10) NOT NULL DEFAULT 'salary',      -- salary|hourly|daily
    basic_salary         BIGINT NOT NULL DEFAULT 0,                  -- monthly, in the salary currency
    hourly_rate          BIGINT NOT NULL DEFAULT 0,                  -- personal default (a branch rate may apply)
    daily_rate           BIGINT NOT NULL DEFAULT 0,
    salary_currency      CHAR(3) NOT NULL DEFAULT 'GHS',             -- GHS|USD (converted per run)
    tier3_employee_bp    INT NOT NULL DEFAULT 0,
    tier3_employer_bp    INT NOT NULL DEFAULT 0,
    pay_method           VARCHAR(10) NOT NULL DEFAULT 'bank',        -- bank|momo|cash
    bank_name            VARCHAR(80) NULL,
    bank_branch          VARCHAR(80) NULL,
    bank_sort_code       VARCHAR(20) NULL,
    account_name         VARCHAR(120) NULL,
    account_no_enc       TEXT NULL,
    account_last4        VARCHAR(8) NULL,
    momo_provider        VARCHAR(20) NULL,                           -- mtn|telecel|at
    momo_no_enc          TEXT NULL,
    momo_last4           VARCHAR(8) NULL,
    status               VARCHAR(12) NOT NULL DEFAULT 'active',      -- active|suspended|exited
    exit_date            DATE NULL,
    exit_reason          VARCHAR(190) NULL,
    created_at           DATETIME NOT NULL,
    updated_at           DATETIME NOT NULL,
    updated_by           INT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_hr_empno (employee_no),
    KEY idx_hr_dept (department_id), KEY idx_hr_branch (branch_id), KEY idx_hr_mgr (line_manager_id), KEY idx_hr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_positions (
    id INT NOT NULL AUTO_INCREMENT, title VARCHAR(120) NOT NULL, department_id INT NULL, branch_id INT NULL, grade VARCHAR(20) NULL,
    headcount INT NOT NULL DEFAULT 1, reports_to INT NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_pos_dept (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_documents (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, doc_type VARCHAR(30) NOT NULL, title VARCHAR(160) NOT NULL, file_path VARCHAR(255) NULL,
    issue_date DATE NULL, expiry_date DATE NULL, reminder_days INT NOT NULL DEFAULT 30, uploaded_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_doc_user (user_id), KEY idx_doc_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_history (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, kind VARCHAR(20) NOT NULL,   -- hire|promotion|transfer|salary|acting|rate|status|exit
    effective_date DATE NOT NULL, old_value TEXT NULL, new_value TEXT NULL, note VARCHAR(255) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_hist_user (user_id, effective_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Second-person approvals: salary changes (single and bulk), payment details, profile updates
CREATE TABLE IF NOT EXISTS cdb_hr_change_requests (
    id INT NOT NULL AUTO_INCREMENT, kind VARCHAR(12) NOT NULL,                       -- salary|payment|profile
    user_id INT NOT NULL, batch_ref VARCHAR(30) NULL, payload MEDIUMTEXT NOT NULL,      -- JSON (payment payload encrypted)
    summary VARCHAR(255) NULL, effective_date DATE NULL, status VARCHAR(10) NOT NULL DEFAULT 'pending',
    requested_by INT NOT NULL, decided_by INT NULL, decided_at DATETIME NULL, decision_note VARCHAR(255) NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_cr_status (status, kind), KEY idx_cr_batch (batch_ref), KEY idx_cr_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Statutory tables (effective-dated) --------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_tax_bands (
    id INT NOT NULL AUTO_INCREMENT, table_code VARCHAR(30) NOT NULL, effective_from DATE NOT NULL, effective_to DATE NULL,
    seq INT NOT NULL, band_width BIGINT NULL, rate_bp INT NOT NULL, note VARCHAR(190) NULL, updated_by INT NULL, updated_at DATETIME NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_band (table_code, seq), KEY idx_band_eff (effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_statutory_rates (
    id INT NOT NULL AUTO_INCREMENT, rate_key VARCHAR(40) NOT NULL, label VARCHAR(120) NOT NULL, value VARCHAR(40) NOT NULL,
    unit VARCHAR(8) NOT NULL DEFAULT 'pct',              -- pct|money|count|text
    effective_from DATE NOT NULL, effective_to DATE NULL, note VARCHAR(190) NULL, updated_by INT NULL, updated_at DATETIME NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_rate (rate_key, effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pay structure ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_pay_groups (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(80) NOT NULL, frequency VARCHAR(10) NOT NULL DEFAULT 'monthly',   -- monthly|weekly|daily
    currency CHAR(3) NOT NULL DEFAULT 'GHS', pay_day INT NOT NULL DEFAULT 25, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_pg_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_pay_elements (
    id INT NOT NULL AUTO_INCREMENT, code VARCHAR(30) NOT NULL, name VARCHAR(80) NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'earning',          -- earning|deduction
    category VARCHAR(12) NOT NULL DEFAULT 'allowance',    -- allowance|overtime|bonus|other|loan|advance|welfare|union|court|savings
    calc VARCHAR(12) NOT NULL DEFAULT 'fixed',            -- fixed|variable|pct_basic
    taxable_bp INT NOT NULL DEFAULT 10000,                -- 10000 fully taxable, 0 exempt, partial in between
    pensionable TINYINT(1) NOT NULL DEFAULT 0, recurring TINYINT(1) NOT NULL DEFAULT 1, on_payslip TINYINT(1) NOT NULL DEFAULT 1,
    priority INT NOT NULL DEFAULT 100, gl_account VARCHAR(30) NULL, active TINYINT(1) NOT NULL DEFAULT 1, is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_el_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_employee_elements (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, element_id INT NOT NULL, amount BIGINT NOT NULL DEFAULT 0, pct_bp INT NOT NULL DEFAULT 0,
    effective_from DATE NOT NULL, effective_to DATE NULL, note VARCHAR(190) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ee_user (user_id, element_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Per-hour pay when a staff member is assigned to a branch / office (any country)
CREATE TABLE IF NOT EXISTS cdb_hr_branch_rates (
    id INT NOT NULL AUTO_INCREMENT, branch_id INT NOT NULL, user_id INT NOT NULL DEFAULT 0,   -- 0 = every staff member working at the branch
    job_title VARCHAR(120) NULL, hourly_rate BIGINT NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'GHS',
    overtime_multiplier_bp INT NOT NULL DEFAULT 15000, weekend_multiplier_bp INT NOT NULL DEFAULT 10000,
    effective_from DATE NOT NULL, effective_to DATE NULL, active TINYINT(1) NOT NULL DEFAULT 1, note VARCHAR(190) NULL,
    created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_br_rate (branch_id, user_id, effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_timesheets (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, branch_id INT NULL, work_date DATE NOT NULL,
    hours INT NOT NULL DEFAULT 0, overtime_hours INT NOT NULL DEFAULT 0,      -- hundredths of an hour (7.5 h = 750)
    source VARCHAR(10) NOT NULL DEFAULT 'manual', shift_id INT NULL, status VARCHAR(10) NOT NULL DEFAULT 'pending',
    note VARCHAR(190) NULL, approved_by INT NULL, approved_at DATETIME NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_ts_shift (shift_id), KEY idx_ts_user (user_id, work_date), KEY idx_ts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Leave (Labour Act 2003, Act 651) ------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_leave_types (
    id INT NOT NULL AUTO_INCREMENT, code VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL, days_per_year DECIMAL(6,2) NOT NULL DEFAULT 0,
    accrual VARCHAR(10) NOT NULL DEFAULT 'yearly',        -- yearly|monthly|none
    carry_forward_max DECIMAL(6,2) NOT NULL DEFAULT 0, carry_expiry_months INT NOT NULL DEFAULT 3, paid TINYINT(1) NOT NULL DEFAULT 1,
    gender VARCHAR(6) NOT NULL DEFAULT 'any', contract_types VARCHAR(120) NOT NULL DEFAULT 'permanent,fixed_term',
    calendar_days TINYINT(1) NOT NULL DEFAULT 0, needs_document TINYINT(1) NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_lt_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_leave_requests (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, leave_type_id INT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
    days DECIMAL(6,2) NOT NULL, reason VARCHAR(255) NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending_manager',   -- pending_manager|pending_hr|approved|rejected|cancelled
    manager_id INT NULL, manager_at DATETIME NULL, hr_id INT NULL, hr_at DATETIME NULL, comment VARCHAR(255) NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_lr_user (user_id, start_date), KEY idx_lr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_leave_adjustments (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, leave_type_id INT NOT NULL, leave_year INT NOT NULL, days DECIMAL(6,2) NOT NULL,
    reason VARCHAR(190) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_la_user (user_id, leave_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_holidays (
    id INT NOT NULL AUTO_INCREMENT, holiday_date DATE NOT NULL, name VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hol (holiday_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Payroll runs ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_payroll_runs (
    id INT NOT NULL AUTO_INCREMENT, ref VARCHAR(30) NOT NULL, period CHAR(7) NOT NULL, period_start DATE NOT NULL, period_end DATE NOT NULL,
    pay_group_id INT NULL, status VARCHAR(10) NOT NULL DEFAULT 'draft',          -- draft|approved|rejected|locked|reversed
    fx_usd BIGINT NOT NULL DEFAULT 0,                                             -- GHS pesewas per USD 1.00
    headcount INT NOT NULL DEFAULT 0, total_gross BIGINT NOT NULL DEFAULT 0, total_net BIGINT NOT NULL DEFAULT 0, total_paye BIGINT NOT NULL DEFAULT 0,
    total_ssnit BIGINT NOT NULL DEFAULT 0, total_employer BIGINT NOT NULL DEFAULT 0, flagged INT NOT NULL DEFAULT 0,
    notes VARCHAR(255) NULL, prepared_by INT NULL, prepared_at DATETIME NULL, approved_by INT NULL, approved_at DATETIME NULL,
    decision_note VARCHAR(255) NULL, locked_by INT NULL, locked_at DATETIME NULL, reversal_reason VARCHAR(255) NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_run_ref (ref), KEY idx_run_period (period, pay_group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_run_inputs (
    id INT NOT NULL AUTO_INCREMENT, run_id INT NOT NULL, user_id INT NOT NULL, element_id INT NULL, code VARCHAR(30) NOT NULL, name VARCHAR(80) NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'earning', category VARCHAR(12) NOT NULL DEFAULT 'other', amount BIGINT NOT NULL DEFAULT 0, hours INT NOT NULL DEFAULT 0,
    note VARCHAR(190) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ri_run (run_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_payslips (
    id INT NOT NULL AUTO_INCREMENT, run_id INT NOT NULL, user_id INT NOT NULL, employee_no VARCHAR(30) NULL, employee_name VARCHAR(160) NULL,
    department_id INT NULL, branch_id INT NULL, cost_centre VARCHAR(40) NULL, pay_type VARCHAR(10) NULL, currency CHAR(3) NOT NULL DEFAULT 'GHS',
    hours INT NOT NULL DEFAULT 0, overtime_hours INT NOT NULL DEFAULT 0, hourly_rate BIGINT NOT NULL DEFAULT 0,
    basic BIGINT NOT NULL DEFAULT 0, allowances BIGINT NOT NULL DEFAULT 0, overtime BIGINT NOT NULL DEFAULT 0, bonus BIGINT NOT NULL DEFAULT 0,
    gross BIGINT NOT NULL DEFAULT 0, ssnit_base BIGINT NOT NULL DEFAULT 0, ssnit_employee BIGINT NOT NULL DEFAULT 0, ssnit_employer BIGINT NOT NULL DEFAULT 0, tier1 BIGINT NOT NULL DEFAULT 0,
    tier2 BIGINT NOT NULL DEFAULT 0, tier3_employee BIGINT NOT NULL DEFAULT 0, tier3_employer BIGINT NOT NULL DEFAULT 0, taxable BIGINT NOT NULL DEFAULT 0,
    reliefs BIGINT NOT NULL DEFAULT 0, chargeable BIGINT NOT NULL DEFAULT 0, paye BIGINT NOT NULL DEFAULT 0, overtime_tax BIGINT NOT NULL DEFAULT 0,
    bonus_tax BIGINT NOT NULL DEFAULT 0, other_deductions BIGINT NOT NULL DEFAULT 0, net BIGINT NOT NULL DEFAULT 0, employer_cost BIGINT NOT NULL DEFAULT 0,
    detail MEDIUMTEXT NULL, flags VARCHAR(255) NULL, pay_method VARCHAR(10) NULL, payment_status VARCHAR(10) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_slip (run_id, user_id), KEY idx_slip_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loans and salary advances ------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_loans (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'loan',   -- loan|advance
    principal BIGINT NOT NULL, interest_bp INT NOT NULL DEFAULT 0, months INT NOT NULL DEFAULT 1, instalment BIGINT NOT NULL DEFAULT 0,
    total_repayable BIGINT NOT NULL DEFAULT 0, balance BIGINT NOT NULL DEFAULT 0, start_period CHAR(7) NULL, reason VARCHAR(255) NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'pending',   -- pending|approved|active|settled|rejected
    requested_by INT NULL, approved_by INT NULL, approved_at DATETIME NULL, disbursed_at DATETIME NULL, settled_at DATETIME NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_loan_user (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_loan_repayments (
    id INT NOT NULL AUTO_INCREMENT, loan_id INT NOT NULL, run_id INT NULL, period CHAR(7) NULL, amount BIGINT NOT NULL, method VARCHAR(10) NOT NULL DEFAULT 'payroll',
    created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_rep_run (loan_id, run_id), KEY idx_rep_loan (loan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seeds: pay group, elements, leave types, holidays ------------------------------
INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, created_at) SELECT 'Monthly staff', 'monthly', 'GHS', 25, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_groups WHERE name = 'Monthly staff');
INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, created_at) SELECT 'Hourly / branch staff', 'monthly', 'GHS', 28, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_groups WHERE name = 'Hourly / branch staff');
INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, created_at) SELECT 'Daily-rated casuals', 'weekly', 'GHS', 5, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_groups WHERE name = 'Daily-rated casuals');

INSERT INTO cdb_hr_pay_elements (code, name, kind, category, calc, taxable_bp, pensionable, recurring, priority, is_system, created_at)
SELECT e.code, e.name, e.kind, e.category, e.calc, e.taxable_bp, e.pensionable, e.recurring, e.priority, e.is_system, NOW() FROM (
    SELECT 'BASIC' code, 'Basic Salary' name, 'earning' kind, 'other' category, 'fixed' calc, 10000 taxable_bp, 1 pensionable, 1 recurring, 1 priority, 1 is_system UNION ALL
    SELECT 'TRANSPORT', 'Transport Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 10, 0 UNION ALL
    SELECT 'HOUSING', 'Housing Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 11, 0 UNION ALL
    SELECT 'FUEL', 'Fuel Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 12, 0 UNION ALL
    SELECT 'UTILITY', 'Utility Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 13, 0 UNION ALL
    SELECT 'RISK', 'Risk Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 14, 0 UNION ALL
    SELECT 'RESPONSIBILITY', 'Responsibility Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 15, 0 UNION ALL
    SELECT 'OVERTIME', 'Overtime', 'earning', 'overtime', 'variable', 10000, 0, 0, 20, 1 UNION ALL
    SELECT 'BONUS', 'Bonus', 'earning', 'bonus', 'variable', 10000, 0, 0, 21, 1 UNION ALL
    SELECT 'LEAVE_ALLOW', 'Leave Allowance', 'earning', 'allowance', 'variable', 10000, 0, 0, 22, 0 UNION ALL
    SELECT 'THIRTEENTH', '13th Month', 'earning', 'bonus', 'variable', 10000, 0, 0, 23, 0 UNION ALL
    SELECT 'ARREARS', 'Salary Arrears', 'earning', 'other', 'variable', 10000, 1, 0, 24, 1 UNION ALL
    SELECT 'ADV_RECOVERY', 'Salary Advance Recovery', 'deduction', 'advance', 'variable', 0, 0, 0, 10, 1 UNION ALL
    SELECT 'LOAN', 'Loan Repayment', 'deduction', 'loan', 'variable', 0, 0, 0, 20, 1 UNION ALL
    SELECT 'COURT', 'Court Order', 'deduction', 'court', 'fixed', 0, 0, 1, 5, 0 UNION ALL
    SELECT 'WELFARE', 'Welfare', 'deduction', 'welfare', 'fixed', 0, 0, 1, 40, 0 UNION ALL
    SELECT 'UNION', 'Union Dues', 'deduction', 'union', 'fixed', 0, 0, 1, 41, 0 UNION ALL
    SELECT 'CREDIT_UNION', 'Credit Union', 'deduction', 'savings', 'fixed', 0, 0, 1, 42, 0
) e WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_elements x WHERE x.code = e.code);

INSERT INTO cdb_hr_leave_types (code, name, days_per_year, accrual, carry_forward_max, paid, gender, contract_types, calendar_days, needs_document, created_at)
SELECT l.code, l.name, l.days, l.accrual, l.carry, l.paid, l.gender, l.ct, l.cal, l.doc, NOW() FROM (
    SELECT 'ANNUAL' code, 'Annual leave' name, 15 days, 'monthly' accrual, 5 carry, 1 paid, 'any' gender, 'permanent,fixed_term' ct, 0 cal, 0 doc UNION ALL
    SELECT 'SICK', 'Sick leave', 12, 'yearly', 0, 1, 'any', 'permanent,fixed_term,casual,intern,national_service', 0, 1 UNION ALL
    SELECT 'MATERNITY', 'Maternity leave (12 weeks)', 84, 'none', 0, 1, 'female', 'permanent,fixed_term,casual,intern,national_service', 1, 1 UNION ALL
    SELECT 'PATERNITY', 'Paternity leave', 5, 'yearly', 0, 1, 'male', 'permanent,fixed_term', 0, 0 UNION ALL
    SELECT 'COMPASSION', 'Compassionate leave', 5, 'yearly', 0, 1, 'any', 'permanent,fixed_term', 0, 0 UNION ALL
    SELECT 'STUDY', 'Study leave', 10, 'yearly', 0, 1, 'any', 'permanent', 0, 1 UNION ALL
    SELECT 'EXAM', 'Exam leave', 5, 'yearly', 0, 1, 'any', 'permanent,fixed_term', 0, 1 UNION ALL
    SELECT 'CASUAL', 'Casual leave', 3, 'yearly', 0, 1, 'any', 'permanent,fixed_term', 0, 0 UNION ALL
    SELECT 'UNPAID', 'Unpaid leave', 30, 'none', 0, 0, 'any', 'permanent,fixed_term,casual,intern,national_service', 0, 0
) l WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_leave_types x WHERE x.code = l.code);

INSERT INTO cdb_hr_holidays (holiday_date, name, created_at)
SELECT h.d, h.n, NOW() FROM (
    SELECT '2026-01-01' d, 'New Year''s Day' n UNION ALL
    SELECT '2026-01-07', 'Constitution Day' UNION ALL
    SELECT '2026-03-06', 'Independence Day' UNION ALL
    SELECT '2026-03-20', 'Eid al-Fitr (verify date)' UNION ALL
    SELECT '2026-04-03', 'Good Friday' UNION ALL
    SELECT '2026-04-06', 'Easter Monday' UNION ALL
    SELECT '2026-05-01', 'May Day' UNION ALL
    SELECT '2026-05-27', 'Eid al-Adha (verify date)' UNION ALL
    SELECT '2026-07-01', 'Republic Day' UNION ALL
    SELECT '2026-08-04', 'Founders'' Day' UNION ALL
    SELECT '2026-09-21', 'Kwame Nkrumah Memorial Day' UNION ALL
    SELECT '2026-12-04', 'Farmers'' Day' UNION ALL
    SELECT '2026-12-25', 'Christmas Day' UNION ALL
    SELECT '2026-12-26', 'Boxing Day'
) h WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_holidays x WHERE x.holiday_date = h.d);

-- Seeds: PAYE monthly bands (VERIFY against the official GRA schedule) -------------
-- 2026 table to 31 Aug 2026 (tax-free GHS 490). Kept so backdated recalculations work.
INSERT INTO cdb_hr_tax_bands (table_code, effective_from, effective_to, seq, band_width, rate_bp, note)
SELECT 'GH_2026A', '2026-01-01', '2026-08-31', b.seq, b.w, b.r, 'Seed: 2024-2026 monthly schedule' FROM (
    SELECT 1 seq, 49000 w, 0 r UNION ALL SELECT 2, 11000, 500 UNION ALL SELECT 3, 13000, 1000 UNION ALL SELECT 4, 316667, 1750 UNION ALL
    SELECT 5, 1600000, 2500 UNION ALL SELECT 6, 3052000, 3000 UNION ALL SELECT 7, NULL, 3500
) b WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_tax_bands x WHERE x.table_code = 'GH_2026A' AND x.seq = b.seq);
-- From 1 Sep 2026, Income Tax (Amendment) Act, 2026 (Act 1178). The 30 % band is
-- quoted as GHS 30,332 or 30,334 by secondary sources; 30,332 makes the top band
-- start exactly at GHS 50,000. Confirm with GRA before go-live.
INSERT INTO cdb_hr_tax_bands (table_code, effective_from, effective_to, seq, band_width, rate_bp, note)
SELECT 'GH_2026B', '2026-09-01', NULL, b.seq, b.w, b.r, 'Seed: Act 1178 monthly schedule (verify)' FROM (
    SELECT 1 seq, 58800 w, 0 r UNION ALL SELECT 2, 8000, 500 UNION ALL SELECT 3, 10000, 1000 UNION ALL SELECT 4, 290000, 1750 UNION ALL
    SELECT 5, 1600000, 2500 UNION ALL SELECT 6, 3033200, 3000 UNION ALL SELECT 7, NULL, 3500
) b WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_tax_bands x WHERE x.table_code = 'GH_2026B' AND x.seq = b.seq);

-- Seeds: statutory rates (VERIFY) ------------------------------------------------
INSERT INTO cdb_hr_statutory_rates (rate_key, label, value, unit, effective_from, note)
SELECT s.k, s.l, s.v, s.u, s.f, s.n FROM (
    SELECT 'ssnit_employee' k, 'SSNIT employee contribution' l, '5.5' v, 'pct' u, '2026-01-01' f, 'Of basic / pensionable pay' n UNION ALL
    SELECT 'ssnit_employer', 'Employer contribution', '13', 'pct', '2026-01-01', 'Not deducted from the employee' UNION ALL
    SELECT 'ssnit_tier1', 'Tier 1 (SSNIT) share of the 18.5%', '13.5', 'pct', '2026-01-01', 'Remainder goes to the Tier 2 trustee' UNION ALL
    SELECT 'ssnit_max_insurable', 'Maximum insurable earnings (monthly)', '69000', 'money', '2026-01-01', 'Max Tier 1 contribution GHS 9,315' UNION ALL
    SELECT 'ssnit_min_insurable', 'Minimum insurable earnings (monthly)', '587.78', 'money', '2026-01-01', 'Gives the GHS 79.35 minimum Tier 1 contribution' UNION ALL
    SELECT 'tier3_relief_cap', 'Tier 3 tax relief cap (of basic)', '16.5', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'nonresident_rate', 'Non-resident flat rate', '25', 'pct', '2026-01-01', 'No reliefs' UNION ALL
    SELECT 'overtime_threshold', 'Overtime low band (of monthly basic)', '50', 'pct', '2026-01-01', 'Qualifying junior staff' UNION ALL
    SELECT 'overtime_low_rate', 'Overtime tax up to the threshold', '5', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'overtime_high_rate', 'Overtime tax above the threshold', '10', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'overtime_junior_cap', 'Junior staff annual income limit', '18000', 'money', '2026-01-01', 'Above this, overtime is taxed as normal pay' UNION ALL
    SELECT 'bonus_threshold', 'Bonus threshold (of annual basic)', '15', 'pct', '2026-01-01', 'Excess joins chargeable income' UNION ALL
    SELECT 'bonus_rate', 'Bonus tax rate', '5', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'casual_mode', 'Casual worker treatment (paye|flat|exempt)', 'paye', 'text', '2026-01-01', '' UNION ALL
    SELECT 'casual_rate', 'Casual worker flat rate', '5', 'pct', '2026-01-01', 'Used when treatment is flat' UNION ALL
    SELECT 'relief_marriage', 'Marriage / responsibility relief (annual)', '1200', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_child', 'Child education relief per child (annual)', '600', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_child_max', 'Children counted for relief', '3', 'count', '2026-01-01', '' UNION ALL
    SELECT 'relief_aged', 'Aged dependant relief per person (annual)', '1000', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_aged_max', 'Aged dependants counted', '2', 'count', '2026-01-01', '' UNION ALL
    SELECT 'relief_old_age', 'Old age relief, 60+ (annual)', '1500', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_disability', 'Disability relief (of assessable income)', '25', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'min_wage_daily', 'National daily minimum wage', '21.77', 'money', '2026-01-01', 'Verify the 2026 NTC announcement'
) s WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_statutory_rates x WHERE x.rate_key = s.k AND x.effective_from = s.f);

-- Permissions (existing RBAC tables; granted to Super admin 9 and Administrator 2) --
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'HRM_PAYROLL', 'HR, leave and payroll' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'hr_view' AS name, 'HR: see employees, dashboard and org chart' AS descr UNION ALL
    SELECT 'hr_employee_edit', 'HR: edit employee profiles, documents and history' UNION ALL
    SELECT 'salary_view_sensitive', 'HR: see salaries, bank, Ghana Card and SSNIT numbers unmasked' UNION ALL
    SELECT 'salary_change', 'HR: propose salary changes (single and bulk) and payment detail changes' UNION ALL
    SELECT 'salary_approve', 'HR: approve salary and payment detail changes (second person)' UNION ALL
    SELECT 'payroll_view', 'Payroll: see runs, payslips and reports' UNION ALL
    SELECT 'payroll_prepare', 'Payroll: create and compute runs, enter variable pay' UNION ALL
    SELECT 'payroll_approve', 'Payroll: approve or reject runs (not your own)' UNION ALL
    SELECT 'payroll_lock', 'Payroll: lock and reverse runs' UNION ALL
    SELECT 'leave_approve', 'Leave: approve leave as HR and manage balances' UNION ALL
    SELECT 'loan_approve', 'Loans: approve staff loans and salary advances' UNION ALL
    SELECT 'timesheet_approve', 'Time: approve timesheets and assign branch hourly rates' UNION ALL
    SELECT 'hr_settings', 'HR & Payroll settings, statutory rates and tax bands' UNION ALL
    SELECT 'hr_reports', 'HR & Payroll reports and statutory returns'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('hr_view','hr_employee_edit','salary_view_sensitive','salary_change','salary_approve','payroll_view','payroll_prepare','payroll_approve','payroll_lock','leave_approve','loan_approve','timesheet_approve','hr_settings','hr_reports')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_30_hrm_payroll', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_30_hrm_payroll');
SELECT 'ok: 2026_11_30_hrm_payroll' AS result;
