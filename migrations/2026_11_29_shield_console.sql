-- Developer console (Shield): editable ISO 27001 / SOC 2 register, evidence and issues.
-- helpers/dev_shield.php also creates these on first use; apply here for installs that run migrations.

-- One row per control: status, owner, notes and review date set by an administrator.
CREATE TABLE IF NOT EXISTS cdb_shield_controls (
    framework VARCHAR(8) NOT NULL,            -- iso | soc2
    control_id VARCHAR(20) NOT NULL,          -- e.g. 5.18 (Annex A) or CC6.1-3 (SOC 2 row id)
    status VARCHAR(24) NOT NULL,
    owner_id INT NULL,
    owner_name VARCHAR(120) NOT NULL DEFAULT '',
    notes TEXT NULL,
    review_on DATE NULL,
    updated_by INT NOT NULL,
    updated_by_name VARCHAR(120) NOT NULL DEFAULT '',
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (framework, control_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Evidence: an HTTPS link or an uploaded file (stored under files/shield/, served only through the gated endpoint).
CREATE TABLE IF NOT EXISTS cdb_shield_evidence (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    framework VARCHAR(8) NOT NULL,
    control_id VARCHAR(20) NOT NULL,
    title VARCHAR(190) NOT NULL,
    url VARCHAR(1000) NULL,
    file_path VARCHAR(255) NULL,
    file_name VARCHAR(190) NULL,
    file_size INT NULL,
    note VARCHAR(500) NULL,
    added_by INT NOT NULL,
    added_by_name VARCHAR(120) NOT NULL DEFAULT '',
    added_at DATETIME NOT NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_control (framework, control_id, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Issues: nonconformities, improvements, exceptions, auditor requests and general issues.
CREATE TABLE IF NOT EXISTS cdb_shield_issues (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    framework VARCHAR(8) NOT NULL,
    control_id VARCHAR(20) NOT NULL DEFAULT '',
    type VARCHAR(16) NOT NULL,                -- nc_major | nc_minor | ofi | exception | request | issue
    title VARCHAR(190) NOT NULL,
    detail TEXT NULL,
    root_cause TEXT NULL,
    action TEXT NULL,
    severity VARCHAR(10) NOT NULL DEFAULT 'medium',
    owner_id INT NULL,
    owner_name VARCHAR(120) NOT NULL DEFAULT '',
    due_on DATE NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'open', -- open | in_progress | closed
    created_by INT NOT NULL,
    created_by_name VARCHAR(120) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NULL,
    closed_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fw (framework, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Certificate / report details shown on the ISO 27001 and SOC 2 views (editable key-value list).
CREATE TABLE IF NOT EXISTS cdb_shield_meta (
    framework VARCHAR(8) NOT NULL,
    k VARCHAR(60) NOT NULL,
    v VARCHAR(500) NOT NULL DEFAULT '',
    sort INT NOT NULL DEFAULT 0,
    updated_by INT NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (framework, k)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
