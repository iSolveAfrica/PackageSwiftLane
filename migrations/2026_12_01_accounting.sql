CREATE TABLE IF NOT EXISTS cdb_schema_migrations (name VARCHAR(190) PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_settings (
 id INT PRIMARY KEY, closed_through DATE NULL, fiscal_month INT NOT NULL DEFAULT 1,
 tax_basis VARCHAR(10) NOT NULL DEFAULT 'accrual', auto_sync TINYINT NOT NULL DEFAULT 1, updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_acc_settings(id) VALUES(1);
CREATE TABLE IF NOT EXISTS cdb_acc_accounts (
 id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(30) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL,
 type VARCHAR(20) NOT NULL, detail_type VARCHAR(80) NOT NULL DEFAULT '', bank_name VARCHAR(160) NOT NULL DEFAULT '',
 bank_number VARCHAR(80) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1,
 verified_at DATETIME NULL, verified_by INT NULL, created_by INT NULL, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_acc_accounts(code,name,type,detail_type,created_at) VALUES
 ('1000','Cash on hand','asset','cash',NOW()),('1010','Bank clearing','asset','bank',NOW()),
 ('1100','Accounts receivable','asset','receivable',NOW()),('1500','Equipment','asset','fixed_asset',NOW()),
 ('2000','Accounts payable','liability','payable',NOW()),('2100','Sales tax payable','liability','tax',NOW()),
 ('3000','Owner equity','equity','equity',NOW()),('4000','Shipment revenue','income','shipping',NOW()),
 ('4010','Handling income','income','handling',NOW()),('4090','Sales discounts','expense','discount',NOW()),
 ('5000','Operating expenses','expense','operations',NOW()),('5100','Bank fees','expense','bank_charges',NOW());
CREATE TABLE IF NOT EXISTS cdb_acc_journals (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, entry_date DATE NOT NULL, description VARCHAR(500) NOT NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'draft', source_key VARCHAR(190) NULL UNIQUE,
 currency CHAR(3) NOT NULL DEFAULT 'GHS', exchange_rate DECIMAL(12,4) NOT NULL DEFAULT 1,
 entered_at DATETIME NOT NULL, created_by INT NOT NULL, posted_by INT NULL, posted_at DATETIME NULL,
 reversal_of BIGINT NULL UNIQUE, revision INT NOT NULL DEFAULT 1, INDEX(entry_date,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_lines (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, journal_id BIGINT NOT NULL, account_id INT NOT NULL,
 debit BIGINT NOT NULL DEFAULT 0, credit BIGINT NOT NULL DEFAULT 0, source_minor BIGINT NOT NULL DEFAULT 0,
 party_id INT NULL, tax_code VARCHAR(40) NOT NULL DEFAULT '', cash_activity VARCHAR(16) NOT NULL DEFAULT 'operating',
 memo VARCHAR(500) NOT NULL DEFAULT '',
 FOREIGN KEY(journal_id) REFERENCES cdb_acc_journals(id), FOREIGN KEY(account_id) REFERENCES cdb_acc_accounts(id),
 INDEX(account_id,journal_id), INDEX(party_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_documents (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(12) NOT NULL, party VARCHAR(160) NOT NULL,
 document_date DATE NOT NULL, due_date DATE NOT NULL, description VARCHAR(500) NOT NULL,
 amount BIGINT NOT NULL, paid BIGINT NOT NULL DEFAULT 0, currency CHAR(3) NOT NULL,
 source_minor BIGINT NOT NULL, exchange_rate DECIMAL(12,4) NOT NULL,
 expense_account INT NOT NULL, bank_account INT NULL, status VARCHAR(12) NOT NULL DEFAULT 'draft',
 journal_id BIGINT NULL UNIQUE, request_key VARCHAR(64) NOT NULL UNIQUE, created_by INT NOT NULL, created_at DATETIME NOT NULL,
 FOREIGN KEY(expense_account) REFERENCES cdb_acc_accounts(id), INDEX(kind,status,due_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_checks (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, bank_account INT NOT NULL, number VARCHAR(50) NOT NULL,
 payee VARCHAR(160) NOT NULL, amount BIGINT NOT NULL, check_date DATE NOT NULL,
 journal_id BIGINT NOT NULL UNIQUE, memo VARCHAR(500) NOT NULL, created_by INT NOT NULL,
 UNIQUE(bank_account,number), FOREIGN KEY(journal_id) REFERENCES cdb_acc_journals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_bank_lines (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, account_id INT NOT NULL, reference VARCHAR(160) NOT NULL,
 value_date DATE NOT NULL, description VARCHAR(500) NOT NULL, amount BIGINT NOT NULL,
 state VARCHAR(12) NOT NULL DEFAULT 'unmatched', matched_line BIGINT NULL UNIQUE, suggested_account INT NULL,
 created_by INT NOT NULL, created_at DATETIME NOT NULL,
 UNIQUE(account_id,reference), FOREIGN KEY(account_id) REFERENCES cdb_acc_accounts(id),
 FOREIGN KEY(matched_line) REFERENCES cdb_acc_lines(id), INDEX(account_id,value_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_statements (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, account_id INT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
 opening BIGINT NOT NULL, closing BIGINT NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'draft',
 created_by INT NOT NULL, completed_by INT NULL, completed_at DATETIME NULL,
 UNIQUE(account_id,start_date,end_date), FOREIGN KEY(account_id) REFERENCES cdb_acc_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_rules (
 id INT AUTO_INCREMENT PRIMARY KEY, contains_text VARCHAR(160) NOT NULL, account_id INT NOT NULL,
 direction VARCHAR(8) NOT NULL, priority INT NOT NULL DEFAULT 100, active TINYINT NOT NULL DEFAULT 1,
 FOREIGN KEY(account_id) REFERENCES cdb_acc_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_budgets (
 account_id INT NOT NULL, year INT NOT NULL, month INT NOT NULL, amount BIGINT NOT NULL,
 updated_by INT NOT NULL, PRIMARY KEY(account_id,year,month),
 FOREIGN KEY(account_id) REFERENCES cdb_acc_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_source_state (
 source_key VARCHAR(160) PRIMARY KEY, snapshot LONGTEXT NOT NULL, revision INT NOT NULL DEFAULT 0,
 last_journal BIGINT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_audit (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, actor INT NOT NULL, action VARCHAR(80) NOT NULL,
 entity VARCHAR(80) NOT NULL, entity_id VARCHAR(190) NOT NULL, detail LONGTEXT NOT NULL, created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO cdb_user_module_permissions(module_name,description)
 SELECT 'ACCOUNTING','Accounting and bookkeeping' FROM DUAL WHERE NOT EXISTS
 (SELECT 1 FROM cdb_user_module_permissions WHERE module_name='ACCOUNTING');
SET @acc_module=(SELECT id FROM cdb_user_module_permissions WHERE module_name='ACCOUNTING' LIMIT 1);
INSERT INTO cdb_user_module_actions(module_id,action_name,description_module)
 SELECT @acc_module,p.name,p.label FROM (
 SELECT 'accounting_view' name,'View company accounting and reports' label UNION ALL
 SELECT 'accounting_prepare','Prepare journals, expenses and bills' UNION ALL
 SELECT 'accounting_post','Post and reverse financial entries' UNION ALL
 SELECT 'accounting_bank','Manage and reconcile manual bank accounts' UNION ALL
 SELECT 'accounting_settings','Configure accounting and close periods'
 ) p WHERE NOT EXISTS(SELECT 1 FROM cdb_user_module_actions a WHERE a.action_name=p.name);
INSERT INTO cdb_user_role_permissions(role_id,module_action_id,permitted,created_at)
 SELECT r.role_id,a.id,1,NOW() FROM cdb_user_roles r JOIN cdb_user_module_actions a
 ON a.action_name IN('accounting_view','accounting_prepare','accounting_post','accounting_bank','accounting_settings')
 WHERE r.role_id IN(2,9) AND NOT EXISTS
 (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id=r.role_id AND p.module_action_id=a.id);
CREATE TABLE IF NOT EXISTS cdb_acc_sync_queue (
 consolidate_id INT NOT NULL, sender_id INT NOT NULL, actor INT NOT NULL, updated_at DATETIME NOT NULL,
 last_error VARCHAR(500) NULL, PRIMARY KEY(consolidate_id,sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_acc_sync_queue(consolidate_id,sender_id,actor,updated_at)
 SELECT consolidate_id,sender_id,COALESCE(billed_by,0),NOW() FROM cdb_consolidate_customer_billing;
INSERT IGNORE INTO cdb_acc_sync_queue(consolidate_id,sender_id,actor,updated_at)
 SELECT consolidate_id,sender_id,COALESCE(recorded_by,0),NOW() FROM cdb_fs_payments;
CREATE TABLE IF NOT EXISTS cdb_acc_document_payments (
 document_id BIGINT NOT NULL, journal_id BIGINT NOT NULL PRIMARY KEY, amount BIGINT NOT NULL, paid_date DATE NOT NULL,
 FOREIGN KEY(document_id) REFERENCES cdb_acc_documents(id), FOREIGN KEY(journal_id) REFERENCES cdb_acc_journals(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_posting_maps (
 source_code VARCHAR(30) NOT NULL PRIMARY KEY, account_id INT NOT NULL,
 FOREIGN KEY(account_id) REFERENCES cdb_acc_accounts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_acc_posting_maps(source_code,account_id)
 SELECT code,id FROM cdb_acc_accounts WHERE code IN('1000','1010','1100','4000','4010','4090');
CREATE TABLE IF NOT EXISTS cdb_acc_rule_automation (
 rule_id INT NOT NULL PRIMARY KEY, enabled TINYINT NOT NULL DEFAULT 0, authorized_by INT NOT NULL,
 FOREIGN KEY(rule_id) REFERENCES cdb_acc_rules(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_reconciliation_lines (
 statement_id BIGINT NOT NULL, ledger_line_id BIGINT NOT NULL, state VARCHAR(12) NOT NULL,
 PRIMARY KEY(statement_id,ledger_line_id), FOREIGN KEY(statement_id) REFERENCES cdb_acc_statements(id),
 FOREIGN KEY(ledger_line_id) REFERENCES cdb_acc_lines(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cdb_schema_migrations(name,applied_at) SELECT '2026_12_01_accounting',NOW() FROM DUAL
 WHERE NOT EXISTS(SELECT 1 FROM cdb_schema_migrations WHERE name='2026_12_01_accounting');
