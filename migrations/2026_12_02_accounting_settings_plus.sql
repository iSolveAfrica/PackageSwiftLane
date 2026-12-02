CREATE TABLE IF NOT EXISTS cdb_acc_detail_types (
 id INT AUTO_INCREMENT PRIMARY KEY, type VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL,
 created_by INT NULL, created_at DATETIME NOT NULL, UNIQUE KEY uq_type_name(type, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_acc_detail_types(type,name,created_at) VALUES
 ('asset','bank',NOW()),('asset','cash',NOW()),('asset','receivable',NOW()),('asset','fixed_asset',NOW()),('asset','prepayment',NOW()),('asset','inventory',NOW()),
 ('liability','payable',NOW()),('liability','tax',NOW()),('liability','credit_card',NOW()),('liability','loan',NOW()),('liability','accrued',NOW()),
 ('equity','owner_equity',NOW()),('equity','retained_earnings',NOW()),
 ('income','shipping',NOW()),('income','handling',NOW()),('income','other_income',NOW()),
 ('expense','operations',NOW()),('expense','payroll',NOW()),('expense','fuel',NOW()),('expense','rent',NOW()),('expense','utilities',NOW()),('expense','marketing',NOW()),('expense','bank_charges',NOW());
CREATE TABLE IF NOT EXISTS cdb_acc_kv (
 k VARCHAR(60) PRIMARY KEY, v VARCHAR(500) NOT NULL DEFAULT '', updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_acc_kv(k,v) VALUES ('plaid_env','sandbox'),('plaid_client_id','');
CREATE TABLE IF NOT EXISTS cdb_acc_is_mods (
 account_id INT PRIMARY KEY, label VARCHAR(160) NOT NULL DEFAULT '', grp VARCHAR(80) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0,
 active TINYINT NOT NULL DEFAULT 1, updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_rebill (
 document_id BIGINT PRIMARY KEY, customer_id INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'eligible',
 journal_id BIGINT NULL UNIQUE, billed_run VARCHAR(40) NULL, marked_by INT NOT NULL, marked_at DATETIME NOT NULL,
 billed_by INT NULL, billed_at DATETIME NULL, INDEX(status, customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
