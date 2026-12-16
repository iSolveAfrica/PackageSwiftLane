-- Main ↔ temp schema parity (2026-12-16).
-- Everything the main branch's database has that temp did not, so a dump taken on main can be loaded on
-- temp without losing a column. Additive only: nothing is dropped, renamed or changed, and every step is
-- skipped when it is already there, so the file is safe to run again.
--
-- 1. cdb_unique_ids: the SAS / tracking-number registry. On main each number is issued to one person
--    (held_by), with a status (held, saving, used) and when that changed (status_at). Without these columns
--    the cdb_unique_ids rows from main were refused on temp.
-- 2. The Swift AI customer chat tables (cdb_swiftai_*), created on main by helpers/swift_ai.php.

-- 1. cdb_unique_ids (created here too in case the registry has not been used on temp yet)
CREATE TABLE IF NOT EXISTS cdb_unique_ids (
    scope      VARCHAR(40) NOT NULL,
    value      VARCHAR(64) NOT NULL,
    created_at DATETIME    NOT NULL,
    held_by    INT         NULL,
    status     VARCHAR(10) NOT NULL DEFAULT 'used',
    status_at  DATETIME    NULL,
    PRIMARY KEY (scope, value),
    KEY idx_uid_held (scope, held_by, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_unique_ids' AND COLUMN_NAME = 'held_by');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_unique_ids ADD COLUMN held_by INT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_unique_ids' AND COLUMN_NAME = 'status');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_unique_ids ADD COLUMN status VARCHAR(10) NOT NULL DEFAULT ''used''', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_unique_ids' AND COLUMN_NAME = 'status_at');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_unique_ids ADD COLUMN status_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_idx := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_unique_ids' AND INDEX_NAME = 'idx_uid_held');
SET @sql := IF(@has_idx = 0, 'ALTER TABLE cdb_unique_ids ADD KEY idx_uid_held (scope, held_by, status)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Swift AI customer chat (same definitions as main's helpers/swift_ai.php)
CREATE TABLE IF NOT EXISTS cdb_swiftai_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value MEDIUMTEXT  NULL,
    updated_by    INT         NULL,
    updated_at    DATETIME    NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_swiftai_conversations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT          NOT NULL,
    status          VARCHAR(16)  NOT NULL DEFAULT 'ai',
    handover_reason VARCHAR(255) NULL,
    assigned_to     INT          NULL,
    customer_unread INT          NOT NULL DEFAULT 0,
    staff_unread    INT          NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL,
    updated_at      DATETIME     NOT NULL,
    closed_at       DATETIME     NULL,
    KEY idx_customer (customer_id, status),
    KEY idx_status (status, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_swiftai_messages (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT          NOT NULL,
    sender          VARCHAR(10)  NOT NULL,
    staff_id        INT          NULL,
    body            TEXT         NOT NULL,
    knowledge_ids   VARCHAR(255) NULL,
    feedback        TINYINT      NOT NULL DEFAULT 0,
    model           VARCHAR(64)  NULL,
    input_tokens    INT          NULL,
    output_tokens   INT          NULL,
    created_at      DATETIME     NOT NULL,
    KEY idx_conv (conversation_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_swiftai_knowledge (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    question        TEXT         NOT NULL,
    answer          TEXT         NULL,
    status          VARCHAR(12)  NOT NULL DEFAULT 'approved',
    source          VARCHAR(12)  NOT NULL DEFAULT 'manual',
    asked_count     INT          NOT NULL DEFAULT 1,
    used_count      INT          NOT NULL DEFAULT 0,
    helpful         INT          NOT NULL DEFAULT 0,
    unhelpful       INT          NOT NULL DEFAULT 0,
    conversation_id INT          NULL,
    created_by      INT          NULL,
    updated_by      INT          NULL,
    created_at      DATETIME     NOT NULL,
    updated_at      DATETIME     NOT NULL,
    KEY idx_status (status, used_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
