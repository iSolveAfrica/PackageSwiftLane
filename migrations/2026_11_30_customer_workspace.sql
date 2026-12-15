-- Additive customer extensions. Apply with the normal migration process.
CREATE TABLE IF NOT EXISTS cdb_customer_accounts (
 customer_id INT NOT NULL PRIMARY KEY, account_type VARCHAR(12) NOT NULL DEFAULT 'individual',
 company VARCHAR(190) NOT NULL DEFAULT '', version INT NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL, updated_by INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_customer_contacts (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, customer_id INT NOT NULL,
 first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, email VARCHAR(190) NOT NULL,
 phone VARCHAR(30) NOT NULL DEFAULT '', position VARCHAR(100) NOT NULL DEFAULT '',
 resources VARCHAR(100) NOT NULL DEFAULT '', active TINYINT NOT NULL DEFAULT 1,
 portal_user_id INT NULL, accepted_at DATETIME NULL, version INT NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_account_email(customer_id,email), KEY idx_invites(email,active), KEY idx_portal(portal_user_id,active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_customer_locations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, customer_id INT NOT NULL,
 label VARCHAR(80) NOT NULL, purpose VARCHAR(12) NOT NULL DEFAULT 'shipping',
 place_id VARCHAR(255) NOT NULL, address VARCHAR(1000) NOT NULL, contact_name VARCHAR(150) NOT NULL,
 contact_phone VARCHAR(30) NOT NULL, instructions VARCHAR(500) NOT NULL DEFAULT '',
 is_default TINYINT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1,
 source_request_id BIGINT NOT NULL, version INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_location(customer_id,purpose,place_id), KEY idx_customer(customer_id,active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_customer_groups (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL,
 created_by INT NOT NULL, created_at DATETIME NOT NULL, UNIQUE KEY uq_name(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_customer_group_members (
 customer_id INT NOT NULL, group_id INT UNSIGNED NOT NULL, assigned_by INT NOT NULL,
 assigned_at DATETIME NOT NULL, PRIMARY KEY(customer_id,group_id), KEY idx_group(group_id,customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_customer_workspace_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, customer_id INT NOT NULL,
 actor_id INT NOT NULL, action VARCHAR(50) NOT NULL, source_key VARCHAR(190) NOT NULL,
 detail_json TEXT NOT NULL, created_at DATETIME NOT NULL,
 KEY idx_customer(customer_id,id), KEY idx_actor(actor_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_customer_import_batches (
 source_key CHAR(64) NOT NULL PRIMARY KEY, actor_id INT NOT NULL, result_json TEXT NOT NULL,
 created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
