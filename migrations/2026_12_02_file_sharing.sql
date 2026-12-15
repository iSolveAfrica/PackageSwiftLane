CREATE TABLE IF NOT EXISTS cdb_fs_folder (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 parent_id INT UNSIGNED NULL, name VARCHAR(190) NOT NULL, owner_id INT NOT NULL,
 is_public TINYINT NOT NULL DEFAULT 0, deleted TINYINT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL, updated_at DATETIME NULL,
 KEY idx_parent(parent_id, deleted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_file (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 folder_id INT UNSIGNED NULL, name VARCHAR(190) NOT NULL, current_version_id INT UNSIGNED NULL,
 owner_id INT NOT NULL, deleted TINYINT NOT NULL DEFAULT 0, deleted_at DATETIME NULL, deleted_by INT NULL,
 created_at DATETIME NOT NULL, updated_at DATETIME NULL,
 KEY idx_folder(folder_id, deleted), KEY idx_deleted(deleted, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_file_version (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 file_id INT UNSIGNED NOT NULL, version_no INT UNSIGNED NOT NULL, storage_key CHAR(40) NOT NULL,
 original_name VARCHAR(190) NOT NULL, size BIGINT UNSIGNED NOT NULL, mime VARCHAR(120) NOT NULL, sha256 CHAR(64) NOT NULL,
 uploaded_by INT NOT NULL, uploaded_at DATETIME NOT NULL, purged TINYINT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_file_ver(file_id, version_no), UNIQUE KEY uq_key(storage_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_share (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 hash CHAR(40) NOT NULL, file_id INT UNSIGNED NOT NULL, version_id INT UNSIGNED NULL,
 type VARCHAR(10) NOT NULL DEFAULT 'public', recipient VARCHAR(190) NULL,
 password_hash VARCHAR(255) NULL, expires_at DATETIME NULL, download_limit INT UNSIGNED NULL,
 downloads INT UNSIGNED NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL DEFAULT 'active',
 revoked_by INT NULL, revoked_at DATETIME NULL, revoked_reason VARCHAR(255) NULL, deleted TINYINT NOT NULL DEFAULT 0,
 created_by INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
 UNIQUE KEY uq_hash(hash), KEY idx_file(file_id), KEY idx_recipient(type, recipient), KEY idx_created(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_download (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 share_id INT UNSIGNED NOT NULL, file_version_id INT UNSIGNED NULL, user_id INT NULL,
 ip VARCHAR(45) NOT NULL, user_agent VARCHAR(255) NULL, browser VARCHAR(80) NULL,
 at DATETIME NOT NULL, outcome VARCHAR(20) NOT NULL,
 KEY idx_share(share_id, at), KEY idx_at(at), KEY idx_ip(ip, outcome, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_settings (
 k VARCHAR(40) NOT NULL PRIMARY KEY, v TEXT NULL, updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_permission (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 subject_type VARCHAR(10) NOT NULL, subject_id INT NOT NULL,
 can_view TINYINT NOT NULL DEFAULT 1, can_upload TINYINT NOT NULL DEFAULT 0, can_delete TINYINT NOT NULL DEFAULT 0, can_download TINYINT NOT NULL DEFAULT 1,
 min_size_kb INT UNSIGNED NULL, max_size_mb INT UNSIGNED NULL,
 created_by INT NOT NULL, created_at DATETIME NOT NULL,
 KEY idx_subject(subject_type, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_fs_audit (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id INT NULL, action VARCHAR(40) NOT NULL, entity VARCHAR(20) NOT NULL, entity_id INT UNSIGNED NULL,
 detail VARCHAR(500) NULL, ip VARCHAR(45) NULL, at DATETIME NOT NULL,
 KEY idx_entity(entity, entity_id), KEY idx_at(at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_fs_settings(k, v) VALUES ('max_upload_mb', '25'), ('storage_months', '12'), ('public_admin', ''), ('hidden_ext', '');
INSERT INTO cdb_user_module_permissions(module_name,description)
 SELECT 'FILE_SHARING','File sharing' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name='FILE_SHARING');
SET @fs_module=(SELECT id FROM cdb_user_module_permissions WHERE module_name='FILE_SHARING' LIMIT 1);
INSERT INTO cdb_user_module_actions(module_id,action_name,description_module)
 SELECT @fs_module,p.name,p.label FROM (
 SELECT 'file_sharing' name,'Use the file manager and share files' label UNION ALL
 SELECT 'file_sharing_audit','Read sharing and download logs (no file contents)'
 ) p WHERE NOT EXISTS(SELECT 1 FROM cdb_user_module_actions a WHERE a.action_name=p.name);
