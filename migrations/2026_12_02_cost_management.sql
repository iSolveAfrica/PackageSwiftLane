-- Cost Management: budgets with versions, approvals, alert levels and currency rates.
-- Amounts are minor units (pesewas for GHS). Installed on first load by helpers/cost_management.php cm_db().
CREATE TABLE IF NOT EXISTS cdb_schema_migrations (name VARCHAR(190) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cm_settings (
 id INT PRIMARY KEY, prefix VARCHAR(20) NOT NULL DEFAULT 'BUD-', next_number INT NOT NULL DEFAULT 1,
 number_format VARCHAR(20) NOT NULL DEFAULT 'number', base_currency CHAR(3) NOT NULL DEFAULT 'GHS',
 integrate_expenses TINYINT NOT NULL DEFAULT 1, integrate_payroll TINYINT NOT NULL DEFAULT 1, integrate_purchase TINYINT NOT NULL DEFAULT 1,
 updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cm_settings(id) VALUES(1);

CREATE TABLE IF NOT EXISTS cm_type (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL UNIQUE, description VARCHAR(255) NOT NULL DEFAULT '',
 active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cm_type(name,description,created_at) VALUES
 ('Operating','Day-to-day running costs',NOW()),('Capital','Vehicles, equipment and other assets',NOW()),('Project','One-off initiatives',NOW());

CREATE TABLE IF NOT EXISTS cm_category (
 id INT AUTO_INCREMENT PRIMARY KEY, parent_id INT NULL, name VARCHAR(120) NOT NULL, code VARCHAR(30) NOT NULL DEFAULT '',
 account_id INT NULL, active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
 UNIQUE(parent_id,name), INDEX(parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO cm_category(parent_id,name,code,created_at)
 SELECT NULL,c.n,c.c,NOW() FROM (
  SELECT 'Fleet & fuel' n,'FLT' c UNION ALL SELECT 'Staff costs','STF' UNION ALL SELECT 'Rent & utilities','RNT' UNION ALL
  SELECT 'Marketing','MKT' UNION ALL SELECT 'IT & software','ITS' UNION ALL SELECT 'Other operating','OTH'
 ) c WHERE NOT EXISTS (SELECT 1 FROM cm_category x WHERE x.parent_id IS NULL AND x.name=c.n);

CREATE TABLE IF NOT EXISTS cm_budget (
 id INT AUTO_INCREMENT PRIMARY KEY, number VARCHAR(40) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL,
 type_id INT NULL, role_id INT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
 currency CHAR(3) NOT NULL DEFAULT 'GHS', total BIGINT NOT NULL DEFAULT 0, description TEXT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'draft', current_version INT NOT NULL DEFAULT 1, approved_version INT NULL,
 created_by INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL, closed_at DATETIME NULL,
 INDEX(status), INDEX(type_id), INDEX(role_id), INDEX(start_date,end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A version is immutable once approved. When a newer version is approved the older one keeps a snapshot
-- of the actual spend at that moment, so its reported variance never changes.
CREATE TABLE IF NOT EXISTS cm_budget_version (
 id INT AUTO_INCREMENT PRIMARY KEY, budget_id INT NOT NULL, version_no INT NOT NULL, total BIGINT NOT NULL DEFAULT 0,
 reason VARCHAR(500) NOT NULL DEFAULT '', status VARCHAR(12) NOT NULL DEFAULT 'draft', round INT NOT NULL DEFAULT 0,
 created_by INT NOT NULL, created_at DATETIME NOT NULL, submitted_at DATETIME NULL,
 approved_by INT NULL, approved_at DATETIME NULL, superseded_at DATETIME NULL, actual_snapshot BIGINT NULL,
 UNIQUE(budget_id,version_no), FOREIGN KEY(budget_id) REFERENCES cm_budget(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cm_budget_line (
 id INT AUTO_INCREMENT PRIMARY KEY, version_id INT NOT NULL, category_id INT NOT NULL, account_id INT NULL,
 amount BIGINT NOT NULL DEFAULT 0, note VARCHAR(255) NOT NULL DEFAULT '',
 INDEX(version_id), INDEX(account_id), FOREIGN KEY(version_id) REFERENCES cm_budget_version(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cm_approval_step (
 id INT AUTO_INCREMENT PRIMARY KEY, step_order INT NOT NULL DEFAULT 1, name VARCHAR(120) NOT NULL,
 approver_user_id INT NULL, approver_role_id INT NULL, active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO cm_approval_step(step_order,name,approver_role_id,created_at)
 SELECT 1,'Finance review',2,NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cm_approval_step);

CREATE TABLE IF NOT EXISTS cm_approval (
 id INT AUTO_INCREMENT PRIMARY KEY, budget_id INT NOT NULL, version_id INT NOT NULL, round INT NOT NULL DEFAULT 1,
 step_id INT NOT NULL, step_order INT NOT NULL, step_name VARCHAR(120) NOT NULL DEFAULT '',
 decision VARCHAR(10) NOT NULL, decided_by INT NOT NULL, decided_at DATETIME NOT NULL, note VARCHAR(500) NOT NULL DEFAULT '',
 UNIQUE(version_id,round,step_id), INDEX(budget_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cm_alert_level (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, percent DECIMAL(6,2) NOT NULL,
 recipients TEXT NULL, active TINYINT NOT NULL DEFAULT 1, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO cm_alert_level(name,percent,recipients,created_at)
 SELECT l.n,l.p,'[]',NOW() FROM (
  SELECT 'Half spent' n,50 p UNION ALL SELECT 'Watch',75 UNION ALL SELECT 'Critical',90 UNION ALL SELECT 'Exhausted',100
 ) l WHERE NOT EXISTS (SELECT 1 FROM cm_alert_level);

CREATE TABLE IF NOT EXISTS cm_alert_sent (
 id INT AUTO_INCREMENT PRIMARY KEY, budget_id INT NOT NULL, level_id INT NOT NULL, version_no INT NOT NULL,
 usage_pct DECIMAL(8,2) NOT NULL, notified INT NOT NULL DEFAULT 0, sent_at DATETIME NOT NULL,
 UNIQUE(budget_id,level_id,version_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cm_rate (
 id INT AUTO_INCREMENT PRIMARY KEY, from_ccy CHAR(3) NOT NULL, to_ccy CHAR(3) NOT NULL, rate DECIMAL(18,8) NOT NULL,
 updated_by INT NULL, updated_at DATETIME NOT NULL, UNIQUE(from_ccy,to_ccy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cm_rate_log (
 id INT AUTO_INCREMENT PRIMARY KEY, from_ccy CHAR(3) NOT NULL, to_ccy CHAR(3) NOT NULL, old_rate DECIMAL(18,8) NULL,
 new_rate DECIMAL(18,8) NULL, changed_by INT NOT NULL, changed_at DATETIME NOT NULL, INDEX(from_ccy,to_ccy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cm_audit (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, actor INT NOT NULL, action VARCHAR(60) NOT NULL, entity VARCHAR(40) NOT NULL,
 entity_id INT NOT NULL DEFAULT 0, reason VARCHAR(500) NOT NULL DEFAULT '', detail TEXT NULL, created_at DATETIME NOT NULL,
 INDEX(entity,entity_id), INDEX(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Permission: accounting_budget (manage budgets) under the ACCOUNTING module; admins (roles 2, 9) get it.
INSERT INTO cdb_user_module_permissions(module_name,description)
 SELECT 'ACCOUNTING','Accounting and bookkeeping' FROM DUAL WHERE NOT EXISTS
 (SELECT 1 FROM cdb_user_module_permissions WHERE module_name='ACCOUNTING');
SET @cm_module=(SELECT id FROM cdb_user_module_permissions WHERE module_name='ACCOUNTING' LIMIT 1);
INSERT INTO cdb_user_module_actions(module_id,action_name,description_module)
 SELECT @cm_module,'accounting_budget','Plan, adjust and approve budgets (Cost Management)' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions a WHERE a.action_name='accounting_budget');
INSERT INTO cdb_user_role_permissions(role_id,module_action_id,permitted,created_at)
 SELECT r.role_id,a.id,1,NOW() FROM cdb_user_roles r JOIN cdb_user_module_actions a ON a.action_name='accounting_budget'
 WHERE r.role_id IN(2,9) AND NOT EXISTS
 (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id=r.role_id AND p.module_action_id=a.id);

INSERT INTO cdb_schema_migrations(name,applied_at) SELECT '2026_12_02_cost_management',NOW() FROM DUAL
 WHERE NOT EXISTS(SELECT 1 FROM cdb_schema_migrations WHERE name='2026_12_02_cost_management');
