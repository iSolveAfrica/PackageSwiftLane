-- =============================================================================
-- 2026-12-01  HR & Payroll, part 2: work sign-in (office geofence), attendance,
-- performance appraisals, training, discipline / grievance cases, exits with
-- final settlement.
-- Run after 2026_11_30_hrm_payroll.sql:
--   mysql -u USER -p DBNAME < migrations/2026_12_01_hrm_people_ops.sql
-- Additive only and safe to run again. helpers/hrm.php also applies it.
-- Rollback: database/rollback_2026_12_01_hrm_people_ops.sql
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Office location of each branch (Staff & Branches) for the sign-in geofence
CREATE TABLE IF NOT EXISTS cdb_hr_branch_geo (
    branch_id INT NOT NULL, lat DECIMAL(10,7) NOT NULL, lng DECIMAL(10,7) NOT NULL, radius_m INT NULL,   -- NULL = the default radius setting
    updated_by INT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Work sessions: sign-in at the office (location checked) to sign-out / idle logout
CREATE TABLE IF NOT EXISTS cdb_hr_attendance (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, branch_id INT NULL, work_date DATE NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'ok',                 -- ok | denied | exempt
    sign_in_at DATETIME NOT NULL, sign_out_at DATETIME NULL, last_seen_at DATETIME NULL, sign_out_reason VARCHAR(12) NULL,   -- logout | idle | expired | next_login
    lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, accuracy_m INT NULL, distance_m INT NULL, ip VARCHAR(45) NULL, user_agent VARCHAR(190) NULL,
    note VARCHAR(190) NULL, minutes INT NULL, timesheet_id INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_att_user (user_id, work_date), KEY idx_att_open (user_id, sign_out_at), KEY idx_att_date (work_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Performance --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_appraisal_cycles (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, period_start DATE NOT NULL, period_end DATE NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'open', kpi_template TEXT NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_appraisals (
    id INT NOT NULL AUTO_INCREMENT, cycle_id INT NOT NULL, user_id INT NOT NULL, reviewer_id INT NULL,
    kpis MEDIUMTEXT NULL,                                   -- JSON [{name, weight, target, self, score}]
    self_comment TEXT NULL, reviewer_comment TEXT NULL, score DECIMAL(5,2) NULL, rating VARCHAR(20) NULL,
    increment_pct DECIMAL(5,2) NULL, bonus_amount BIGINT NULL, status VARCHAR(10) NOT NULL DEFAULT 'draft',   -- draft | self | review | final
    updated_by INT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_appr (cycle_id, user_id), KEY idx_appr_rev (reviewer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Training ----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_trainings (
    id INT NOT NULL AUTO_INCREMENT, title VARCHAR(160) NOT NULL, provider VARCHAR(120) NULL, category VARCHAR(40) NULL,
    start_date DATE NULL, end_date DATE NULL, location VARCHAR(120) NULL, cost BIGINT NOT NULL DEFAULT 0, bond_months INT NOT NULL DEFAULT 0,
    certificate_months INT NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL DEFAULT 'planned', created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_tr_start (start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_training_attendees (
    training_id INT NOT NULL, user_id INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'invited',   -- invited | attended | absent | passed | failed
    certificate_expiry DATE NULL, bond_end DATE NULL, note VARCHAR(190) NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (training_id, user_id), KEY idx_ta_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Discipline and grievance ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_cases (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'discipline',   -- discipline | grievance
    category VARCHAR(40) NULL, title VARCHAR(190) NOT NULL, details TEXT NULL, severity VARCHAR(8) NOT NULL DEFAULT 'medium',
    status VARCHAR(14) NOT NULL DEFAULT 'open',               -- open | investigating | hearing | closed
    outcome VARCHAR(190) NULL, sanction VARCHAR(40) NULL, assigned_to INT NULL, notes MEDIUMTEXT NULL,   -- JSON trail [{at, by, text}]
    opened_by INT NULL, opened_at DATETIME NOT NULL, closed_at DATETIME NULL,
    PRIMARY KEY (id), KEY idx_case_user (user_id), KEY idx_case_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Exits and final settlement ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_exits (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, exit_type VARCHAR(20) NOT NULL,   -- resignation | termination | retirement | end_of_contract | redundancy | death
    notice_date DATE NOT NULL, last_day DATE NOT NULL, reason VARCHAR(255) NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'initiated',          -- initiated | clearance | settlement | completed | cancelled
    clearance MEDIUMTEXT NULL, interview MEDIUMTEXT NULL, settlement MEDIUMTEXT NULL, settlement_run_id INT NULL,
    initiated_by INT NULL, approved_by INT NULL, completed_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_exit_user (user_id), KEY idx_exit_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Permissions (existing RBAC; granted to Super admin 9 and Administrator 2) ------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'HRM_PAYROLL', 'HR, leave and payroll' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'attendance_view' AS name, 'Attendance: see sign-ins, sign-outs and denied attempts' AS descr UNION ALL
    SELECT 'performance_manage', 'Performance: run appraisal cycles and finalise reviews' UNION ALL
    SELECT 'training_manage', 'Training: plan sessions, attendance, certificates and bonds' UNION ALL
    SELECT 'cases_manage', 'Discipline and grievance cases' UNION ALL
    SELECT 'exit_manage', 'Exits: clearance, final settlement and access removal'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('attendance_view','performance_manage','training_manage','cases_manage','exit_manage')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_01_hrm_people_ops', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_01_hrm_people_ops');
SELECT 'ok: 2026_12_01_hrm_people_ops' AS result;
