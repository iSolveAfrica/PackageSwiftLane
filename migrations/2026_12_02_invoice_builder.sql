CREATE TABLE IF NOT EXISTS cdb_ib_template (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, color CHAR(7) NOT NULL DEFAULT '#1f2937', active TINYINT NOT NULL DEFAULT 1,
 created_by INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_ib_template_version (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 template_id INT UNSIGNED NOT NULL, version_no INT NOT NULL, settings MEDIUMTEXT NOT NULL,
 status VARCHAR(10) NOT NULL DEFAULT 'draft',
 created_by INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
 published_by INT NULL, published_at DATETIME NULL,
 UNIQUE KEY uq_tpl_ver(template_id, version_no), KEY idx_status(template_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_ib_rendered_invoice (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 order_kind VARCHAR(3) NOT NULL DEFAULT 'air', order_id INT NOT NULL, invoice_no VARCHAR(120) NOT NULL DEFAULT '',
 template_id INT UNSIGNED NOT NULL, template_version_id INT UNSIGNED NOT NULL,
 customer_id INT NOT NULL DEFAULT 0, customer_name VARCHAR(190) NOT NULL DEFAULT '',
 description VARCHAR(500) NOT NULL DEFAULT '', client_note TEXT NULL,
 doc_json MEDIUMTEXT NULL, delivery_log MEDIUMTEXT NULL,
 built_by INT NOT NULL DEFAULT 0, built_at DATETIME NOT NULL, deleted TINYINT NOT NULL DEFAULT 0,
 KEY idx_order(order_kind, order_id), KEY idx_tpl(template_id), KEY idx_ver(template_version_id), KEY idx_built(built_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_ib_audit (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 entity VARCHAR(20) NOT NULL, entity_id INT NOT NULL, action VARCHAR(30) NOT NULL, detail TEXT NULL,
 user_id INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
 KEY idx_entity(entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
