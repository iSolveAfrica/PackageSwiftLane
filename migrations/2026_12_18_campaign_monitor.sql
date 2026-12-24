-- =============================================================================
-- 2026-12-18  Comms > Campaigns: live monitor, receipts, pause / resume and pace
-- Per-message receipts (provider id, delivered, read, clicked), campaign pace
-- (messages a minute), pause / finish times, and the in-app notifications a
-- campaign created. helpers/comms_campaign_insights.php cdp_cmpiEnsure() adds the
-- same on first use; this file is for running it ahead of time. Safe to run again.
-- On a database where the messaging tables do not exist yet (they are made on first use of
-- helpers/comms.php) the column steps are skipped and the first use adds them.
-- Run: mysql -u USER -p DBNAME < migrations/2026_12_18_campaign_monitor.sql
-- =============================================================================
SET NAMES utf8mb4;

SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND COLUMN_NAME = 'provider_id');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_outbox ADD COLUMN provider_id VARCHAR(120) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND COLUMN_NAME = 'delivered_at');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_outbox ADD COLUMN delivered_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND COLUMN_NAME = 'read_at');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_outbox ADD COLUMN read_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND COLUMN_NAME = 'clicked_at');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_outbox ADD COLUMN clicked_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'throttle_per_min');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN throttle_per_min INT NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'paused_at');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN paused_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'finished_at');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN finished_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND INDEX_NAME = 'idx_provider');
SET @tab := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_comm_outbox ADD KEY idx_provider (provider_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS cdb_comm_inapp_sent (
    id BIGINT NOT NULL AUTO_INCREMENT,
    campaign_id INT NOT NULL,
    user_id INT NOT NULL,
    notification_id INT NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cmp_user (campaign_id, user_id),
    KEY idx_notification (notification_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
