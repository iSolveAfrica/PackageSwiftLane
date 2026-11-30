CREATE TABLE IF NOT EXISTS cdb_notices (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 audience VARCHAR(8) NOT NULL DEFAULT 'staff', heading VARCHAR(200) NOT NULL, body MEDIUMTEXT NOT NULL,
 role_id INT NULL, recipients TEXT NULL, file_key CHAR(40) NULL, file_name VARCHAR(190) NULL, file_mime VARCHAR(80) NULL,
 created_by INT NOT NULL, created_at DATETIME NOT NULL, deleted TINYINT NOT NULL DEFAULT 0,
 KEY idx_aud(audience, deleted, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_notice_reads (
 notice_id INT UNSIGNED NOT NULL, user_id INT NOT NULL, read_at DATETIME NOT NULL,
 PRIMARY KEY(notice_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
