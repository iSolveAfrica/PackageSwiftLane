-- Swift Lane database package, generated 2026-12-24 by scripts/build_database_package.php
-- Engine: MySQL 8.0+ (tested on 9.7) or MariaDB 10.6+. Character set utf8mb4.
-- UPGRADE of an existing Swift Lane database (baseline: the vendor dump of 2026-02-28 or any later production schema).
-- Every statement is idempotent; the file can be run again after a failure.
-- Take a backup first (see database/README.md).

-- >>> migrations/2026_11_06_swiftlane_ui_core.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: core tables and columns for the new interface
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_swiftlane_ui_core.sql
-- Every step is safe to run again (guards on information_schema).
-- =============================================================================
SET NAMES utf8mb4;

-- Migration ledger ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Per-user UI preferences (theme, density) -----------------------------------
CREATE TABLE IF NOT EXISTS cdb_user_preferences (
    user_id     INT NOT NULL,
    pref_key    VARCHAR(40) NOT NULL,
    pref_value  VARCHAR(190) NOT NULL DEFAULT '',
    updated_at  DATETIME NULL,
    PRIMARY KEY (user_id, pref_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Generic settings for the new modules (revenue target, bay capacity, ...) ----
CREATE TABLE IF NOT EXISTS cdb_sl_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Customer blocks (Customers page) -------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_customer_blocks (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT NOT NULL,
    reason          VARCHAR(190) NOT NULL,
    hold_parcels    TINYINT(1) NOT NULL DEFAULT 1,
    notify_customer TINYINT(1) NOT NULL DEFAULT 0,
    blocked_by      INT NULL,
    blocked_at      DATETIME NOT NULL,
    unblocked_by    INT NULL,
    unblocked_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_user_open (user_id, unblocked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- cdb_users: columns the new sign-up and customer pages use ------------------
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'approve');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN approve TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'registration_complete');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN registration_complete TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'document_photo');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN document_photo VARCHAR(350) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'company');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN company VARCHAR(190) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'address');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN address VARCHAR(300) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'city');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN city VARCHAR(120) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'country');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN country VARCHAR(120) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'postal');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN postal VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'signup_source');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN signup_source VARCHAR(40) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'password_changed_at');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN password_changed_at DATETIME NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- cdb_settings: exchange rate and OTP switch used by the shell ---------------
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_settings' AND COLUMN_NAME = 'exchange_rate');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_settings ADD COLUMN exchange_rate DECIMAL(12,4) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_settings' AND COLUMN_NAME = 'active_otp');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_settings ADD COLUMN active_otp TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
CREATE TABLE IF NOT EXISTS cdb_exchange_rate_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    old_rate    DECIMAL(12,4) NOT NULL,
    new_rate    DECIMAL(12,4) NOT NULL,
    changed_by  INT NULL,
    changed_at  DATETIME NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Status rows the warehouse and hold workflows use ---------------------------
INSERT INTO cdb_styles (id, mod_style, detail, color) SELECT 28, 'Held', 'Parcel held at the warehouse', '#f57c00' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_styles WHERE id = 28);
INSERT INTO cdb_styles (id, mod_style, detail, color) SELECT 29, 'On Hold', 'Customer account on hold', '#e65100' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_styles WHERE id = 29);
INSERT INTO cdb_styles (id, mod_style, detail, color) SELECT 32, 'Ready for PickUp', 'Parcel ready to be collected', '#2e7d32' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_styles WHERE id = 32);
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_styles' AND COLUMN_NAME = 'status_type');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_styles ADD COLUMN status_type INT NOT NULL DEFAULT 3', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Activity log (helpers/activity_log.php; was sql/activity_log.sql) ----------
CREATE TABLE IF NOT EXISTS cdb_activity_log (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    created_at      DATETIME NOT NULL,
    user_id         INT NULL,
    actor_name      VARCHAR(150) NULL,
    actor_username  VARCHAR(100) NULL,
    role_id         INT NULL,
    role_name       VARCHAR(100) NULL,
    impersonated_by INT NULL,
    module          VARCHAR(60) NULL,
    action          VARCHAR(90) NULL,
    action_label    VARCHAR(160) NULL,
    verb            VARCHAR(20) NULL,
    outcome         VARCHAR(12) NULL,
    summary         VARCHAR(500) NULL,
    entity_type     VARCHAR(60) NULL,
    entity_id       VARCHAR(64) NULL,
    entity_label    VARCHAR(190) NULL,
    status_id       INT NULL,
    status_name     VARCHAR(120) NULL,
    changes         MEDIUMTEXT NULL,
    meta            MEDIUMTEXT NULL,
    ip              VARCHAR(45) NULL,
    user_agent      VARCHAR(255) NULL,
    method          VARCHAR(10) NULL,
    endpoint        VARCHAR(190) NULL,
    PRIMARY KEY (id),
    KEY idx_created (created_at),
    KEY idx_user (user_id, created_at),
    KEY idx_entity (entity_type, entity_id),
    KEY idx_action (module, action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Message log (helpers/message_log.php; was sql/message_log.sql) -------------
CREATE TABLE IF NOT EXISTS cdb_message_log (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    created_at        DATETIME NOT NULL,
    channel           VARCHAR(12) NOT NULL,
    source            VARCHAR(80) NULL,
    source_label      VARCHAR(120) NULL,
    template_id       INT NULL,
    subject           VARCHAR(255) NULL,
    body              MEDIUMTEXT NULL,
    recipient_user_id INT NULL,
    recipient_name    VARCHAR(150) NULL,
    recipient_to      VARCHAR(190) NULL,
    entity_type       VARCHAR(60) NULL,
    entity_id         VARCHAR(64) NULL,
    entity_label      VARCHAR(190) NULL,
    batch_id          VARCHAR(40) NULL,
    status            VARCHAR(20) NOT NULL DEFAULT 'sent',
    status_detail     VARCHAR(255) NULL,
    provider_response MEDIUMTEXT NULL,
    sent_by           INT NULL,
    sent_by_name      VARCHAR(150) NULL,
    sent_by_role      VARCHAR(100) NULL,
    ip                VARCHAR(45) NULL,
    endpoint          VARCHAR(190) NULL,
    PRIMARY KEY (id),
    KEY idx_created (created_at),
    KEY idx_recipient (recipient_user_id, created_at),
    KEY idx_channel (channel, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_swiftlane_ui_core', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_swiftlane_ui_core');
SELECT 'ok: 2026_11_06_swiftlane_ui_core' AS result;


-- >>> migrations/2026_11_06_legacy_drift.sql
-- =============================================================================
-- 2026-11-06  Legacy drift: tables and columns the application code already
--             expects but the shipped install dump (install.done/*.sql,
--             MySQL 8.0.40, 2026-02-28) does not contain. On a live database
--             most of these already exist; every step is guarded and safe to
--             run again.
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_legacy_drift.sql
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------------
-- Column guards: one block per column (table, column, DDL)
-- ---------------------------------------------------------------------------
-- cdb_add_order
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'recipient_type');
SET @sql := IF(@c = 0, "ALTER TABLE cdb_add_order ADD COLUMN recipient_type VARCHAR(20) NOT NULL DEFAULT 'recipient'", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'notify_whatsapp_sender');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN notify_whatsapp_sender TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'courier_notes');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN courier_notes TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'is_dangerous_good');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN is_dangerous_good TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'discount_type');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN discount_type VARCHAR(20) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'fs_cleared_for_delivery');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN fs_cleared_for_delivery TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'fs_cleared_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN fs_cleared_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'fs_cleared_by');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN fs_cleared_by INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_purchase');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN tracking_purchase VARCHAR(300) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'provider_purchase');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN provider_purchase VARCHAR(300) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'price_purchase');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN price_purchase DECIMAL(12,2) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'estimated_eta');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN estimated_eta DATE NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND INDEX_NAME = 'idx_order_sender_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_sender_status (sender_id, status_courier, is_deleted)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND INDEX_NAME = 'idx_order_date');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_date (order_date)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND INDEX_NAME = 'idx_order_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_status (status_courier, is_deleted)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND INDEX_NAME = 'idx_order_driver');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_driver (driver_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cdb_add_order_item
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order_item' AND COLUMN_NAME = 'custom_price');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order_item ADD COLUMN custom_price DECIMAL(12,2) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order_item' AND COLUMN_NAME = 'priced_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order_item ADD COLUMN priced_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order_item' AND COLUMN_NAME = 'order_item_weight_group');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order_item ADD COLUMN order_item_weight_group VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cdb_customers_packages
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'receiver_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD COLUMN receiver_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'receiver_address_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD COLUMN receiver_address_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'recipient_type');
SET @sql := IF(@c = 0, "ALTER TABLE cdb_customers_packages ADD COLUMN recipient_type VARCHAR(20) NOT NULL DEFAULT 'recipient'", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'notify_whatsapp_sender');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD COLUMN notify_whatsapp_sender TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'estimated_eta');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD COLUMN estimated_eta DATE NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND INDEX_NAME = 'idx_pkg_sender_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD KEY idx_pkg_sender_status (sender_id, status_courier)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND INDEX_NAME = 'idx_pkg_date');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD KEY idx_pkg_date (order_date)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND INDEX_NAME = 'idx_pkg_tracking');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD KEY idx_pkg_tracking (tracking_purchase(64))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cdb_consolidate / cdb_consolidate_packages
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate' AND COLUMN_NAME = 'awb_no');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate ADD COLUMN awb_no VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate' AND COLUMN_NAME = 'estimated_eta');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate ADD COLUMN estimated_eta DATE NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate' AND COLUMN_NAME = 'recipient_type');
SET @sql := IF(@c = 0, "ALTER TABLE cdb_consolidate ADD COLUMN recipient_type VARCHAR(20) NOT NULL DEFAULT 'recipient'", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate' AND COLUMN_NAME = 'is_dangerous_good');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate ADD COLUMN is_dangerous_good TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages' AND COLUMN_NAME = 'awb_no');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages ADD COLUMN awb_no VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages' AND COLUMN_NAME = 'estimated_eta');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages ADD COLUMN estimated_eta DATE NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages' AND COLUMN_NAME = 'recipient_type');
SET @sql := IF(@c = 0, "ALTER TABLE cdb_consolidate_packages ADD COLUMN recipient_type VARCHAR(20) NOT NULL DEFAULT 'recipient'", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages' AND COLUMN_NAME = 'is_consolidate');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages ADD COLUMN is_consolidate TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cdb_courier_track
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND COLUMN_NAME = 'flight_no');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_courier_track ADD COLUMN flight_no VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND COLUMN_NAME = 'awb_no');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_courier_track ADD COLUMN awb_no VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND INDEX_NAME = 'idx_track_order');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_courier_track ADD KEY idx_track_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND INDEX_NAME = 'idx_track_date');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_courier_track ADD KEY idx_track_date (t_date)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND INDEX_NAME = 'idx_track_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_courier_track ADD KEY idx_track_status (status_courier, t_date)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cdb_user_roles: typed roles and inheritance (helpers/rbac.php)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'parent_role_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN parent_role_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'is_superadmin');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN is_superadmin TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'is_admin');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN is_admin TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'is_staff');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN is_staff TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'is_driver');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN is_driver TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'is_client');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN is_client TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'is_agency');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_user_roles ADD COLUMN is_agency TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_user_roles' AND COLUMN_NAME = 'dashboard_type');
SET @sql := IF(@c = 0, "ALTER TABLE cdb_user_roles ADD COLUMN dashboard_type VARCHAR(12) NOT NULL DEFAULT ''", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
UPDATE cdb_user_roles SET is_superadmin = 1, is_admin = 1, is_staff = 1, dashboard_type = 'admin' WHERE role_id = 9 AND is_superadmin = 0 AND is_admin = 0 AND is_staff = 0;
UPDATE cdb_user_roles SET is_admin = 1, is_staff = 1, dashboard_type = 'admin' WHERE role_id = 2 AND is_admin = 0 AND is_staff = 0;
UPDATE cdb_user_roles SET is_staff = 1, dashboard_type = 'admin' WHERE role_id = 4 AND is_staff = 0 AND is_admin = 0;
UPDATE cdb_user_roles SET is_driver = 1, dashboard_type = 'driver' WHERE role_id = 3 AND is_driver = 0;
UPDATE cdb_user_roles SET is_agency = 1, dashboard_type = 'roles' WHERE role_id = 6 AND is_agency = 0;
UPDATE cdb_user_roles SET is_client = 1, dashboard_type = 'client' WHERE role_id = 1 AND is_client = 0;

-- cdb_countries.iso2 (used by SMS/WhatsApp country lookups)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_countries' AND COLUMN_NAME = 'iso2');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_countries ADD COLUMN iso2 CHAR(2) NULL AFTER iso3', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- cdb_recipients.agency_id (older installs)
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_recipients' AND COLUMN_NAME = 'agency_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_recipients ADD COLUMN agency_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ---------------------------------------------------------------------------
-- Tables the helpers create lazily (so a fresh install has them up front)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_package_pickup_aging (
    order_id      INT NOT NULL,
    order_track   VARCHAR(100) NULL,
    sender_id     INT NULL,
    ready_at      DATETIME NULL,
    notified_at   DATETIME NULL,
    notified_by   INT NULL,
    messages_log  TEXT NULL,
    not_picked_at DATETIME NULL,
    auction_at    DATETIME NULL,
    PRIMARY KEY (order_id),
    KEY idx_ready (ready_at),
    KEY idx_sender (sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_package_tracking_number (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id        INT NOT NULL,
    user_id         INT NULL,
    tracking_number VARCHAR(120) NULL,
    estimated_eta   DATE NULL,
    PRIMARY KEY (id),
    KEY idx_order (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_user_details_update_check (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT NOT NULL,
    update_address  TINYINT(1) NOT NULL DEFAULT 0,
    update_phone    TINYINT(1) NOT NULL DEFAULT 0,
    update_document TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_users_multiple_addresses (
    id_addresses INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT NOT NULL,
    country      VARCHAR(190) NULL,
    state        VARCHAR(190) NULL,
    city         VARCHAR(190) NULL,
    zip_code     VARCHAR(40) NULL,
    address      VARCHAR(300) NULL,
    PRIMARY KEY (id_addresses),
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_virtual_mailbox_addresses (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cdb_countries_id BIGINT UNSIGNED NULL,
    country          VARCHAR(190) NULL,
    city             VARCHAR(190) NULL,
    postcode         VARCHAR(40) NULL,
    address          TEXT NULL,
    default_address  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Older installs may have a narrower cdb_virtual_mailbox_addresses: add any missing base column.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'cdb_countries_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN cdb_countries_id BIGINT UNSIGNED NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'country');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN country VARCHAR(190) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'city');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN city VARCHAR(190) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'postcode');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN postcode VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'address');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN address TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'default_address');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN default_address TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS cdb_pickup_codes (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(10)  NOT NULL,
    module       VARCHAR(8)   NOT NULL,
    owner_id     INT          NOT NULL,
    trackings    VARCHAR(2000) NOT NULL DEFAULT '',
    context      VARCHAR(40)  NOT NULL DEFAULT '',
    status       VARCHAR(12)  NOT NULL DEFAULT 'active',
    attempts     INT          NOT NULL DEFAULT 0,
    channels     VARCHAR(255) NOT NULL DEFAULT '',
    created_by   INT          NULL,
    created_at   DATETIME     NOT NULL,
    expires_at   DATETIME     NOT NULL,
    last_sent_at DATETIME     NULL,
    verified_by  INT          NULL,
    verified_at  DATETIME     NULL,
    PRIMARY KEY (id),
    KEY idx_owner (owner_id),
    KEY idx_status (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS cdb_pickup_code_items (
    code_id     INT UNSIGNED NOT NULL,
    module      VARCHAR(8)   NOT NULL,
    order_id    INT          NOT NULL,
    used_at     DATETIME     NULL,
    used_by     INT          NULL,
    PRIMARY KEY (code_id, order_id),
    KEY idx_pkg (module, order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_sms_settings (setting_key VARCHAR(64) NOT NULL, setting_value TEXT NULL, updated_by INT NULL, updated_at DATETIME NULL, PRIMARY KEY (setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS cdb_message_cost_rates (id INT UNSIGNED NOT NULL AUTO_INCREMENT, channel VARCHAR(12) NOT NULL, unit_cost DECIMAL(14,6) NOT NULL DEFAULT 0, effective_from DATE NOT NULL, created_at DATETIME NULL, created_by INT NOT NULL DEFAULT 0, PRIMARY KEY (id), UNIQUE KEY uq_channel_from (channel, effective_from)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_message_cost_settings (setting_key VARCHAR(40) NOT NULL, setting_value VARCHAR(190) NOT NULL DEFAULT '', updated_at DATETIME NULL, updated_by INT NOT NULL DEFAULT 0, PRIMARY KEY (setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_newsletter_designs (id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, subject VARCHAR(255) NOT NULL DEFAULT '', preheader VARCHAR(255) NOT NULL DEFAULT '', design_json MEDIUMTEXT NOT NULL, html MEDIUMTEXT NOT NULL, created_by INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, last_sent_at DATETIME NULL, KEY idx_updated (updated_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_newsletter_unsubscribes (email VARCHAR(190) NOT NULL PRIMARY KEY, created_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_newsletter_meta (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_profile_update_history (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, update_by INT NOT NULL, prev_document VARCHAR(350) NULL, remarks VARCHAR(255) NULL, datetime DATETIME NOT NULL, INDEX idx_profile_history_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_profile_phone_verified (user_id INT NOT NULL PRIMARY KEY, phone VARCHAR(32) NOT NULL, method VARCHAR(20) NOT NULL, verified_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_unique_ids (scope VARCHAR(40) NOT NULL, value VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (scope, value)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_whatsapp_number_cache (phone VARCHAR(32) NOT NULL PRIMARY KEY, is_whatsapp TINYINT(1) NOT NULL DEFAULT 0, checked_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_package_edit_locks (order_id INT NOT NULL PRIMARY KEY, locked_by INT NOT NULL, locked_by_name VARCHAR(150) NULL, locked_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_auth_otp_challenges (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, purpose VARCHAR(20) NOT NULL, channel VARCHAR(20) NOT NULL DEFAULT 'email', code_hash VARCHAR(255) NOT NULL, code_salt VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, max_attempts TINYINT NOT NULL DEFAULT 5, attempts TINYINT NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'pending', metadata TEXT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, INDEX idx_user_purpose_status (user_id, purpose, status), INDEX idx_expires_at (expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_auth_trusted_devices (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, selector VARCHAR(24) NOT NULL UNIQUE, verifier_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL, last_used_at DATETIME NULL, revoked_at DATETIME NULL, INDEX idx_user_expires (user_id, expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_password_reset_sessions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, consumed_at DATETIME NULL, created_at DATETIME NOT NULL, INDEX idx_user_expiry (user_id, expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_api_tokens (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, token_hash VARCHAR(128) NOT NULL, name VARCHAR(100) NULL, expires_at DATETIME NOT NULL, last_used_at DATETIME NULL, created_at DATETIME NOT NULL, revoked_at DATETIME NULL, PRIMARY KEY (id), UNIQUE KEY uq_token_hash (token_hash), KEY idx_user_id (user_id), KEY idx_expires (expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permission actions the code checks that the dump never seeded ---------------
SET @mod := (SELECT MIN(id) FROM cdb_user_module_permissions);
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'approve_client' AS name, 'Approve customer accounts (KYC)' AS descr UNION ALL
    SELECT 'client_virtual_mail_box_addresses', 'Customer: see virtual mailbox addresses' UNION ALL
    SELECT 'edit_client_avatar', 'Edit customer photo' UNION ALL
    SELECT 'edit_client_document', 'Edit customer ID document' UNION ALL
    SELECT 'export_activity_logs', 'Export activity logs' UNION ALL
    SELECT 'export_message_logs', 'Export message logs' UNION ALL
    SELECT 'export_staff_productivity', 'Export staff productivity' UNION ALL
    SELECT 'financial_sheet', 'Billing and finance hub' UNION ALL
    SELECT 'fs_check_payment', 'Check gateway payment status' UNION ALL
    SELECT 'fs_clear_delivery', 'Clear parcels for delivery after payment' UNION ALL
    SELECT 'pay_my_bills', 'Customer: pay bills online' UNION ALL
    SELECT 'push_notifications', 'Send push notifications' UNION ALL
    SELECT 'top_users_air_print', 'Print top air customers' UNION ALL
    SELECT 'top_users_sea_print', 'Print top sea customers' UNION ALL
    SELECT 'view_activity_logs', 'View activity logs' UNION ALL
    SELECT 'view_advanced_shipping_reports', 'View advanced shipping reports' UNION ALL
    SELECT 'view_financial_overview', 'View financial overview' UNION ALL
    SELECT 'view_message_logs', 'View message logs and costs' UNION ALL
    SELECT 'view_my_bills', 'Customer: view my bills' UNION ALL
    SELECT 'view_pickup_aging', 'View pickup aging' UNION ALL
    SELECT 'view_staff_productivity', 'View staff productivity' UNION ALL
    SELECT 'view_system_logs', 'View system logs and security centre' UNION ALL
    SELECT 'view_top_users_air', 'View top air customers' UNION ALL
    SELECT 'view_top_users_sea', 'View top sea customers' UNION ALL
    SELECT 'view_transactions', 'View transactions' UNION ALL
    SELECT 'view_warehouse_delivery', 'Warehouse delivery and hand out' UNION ALL
    SELECT 'warehouse_deliver_package', 'Hand out a package' UNION ALL
    SELECT 'warehouse_deliver_user', 'Hand out all packages of a customer' UNION ALL
    SELECT 'warehouse_undo_delivery', 'Undo a warehouse delivery' UNION ALL
    SELECT 'warehouse_view', 'View the warehouse' UNION ALL
    SELECT 'manage_api_settings', 'Manage API connections' UNION ALL
    SELECT 'manage_api_clients', 'Manage API clients' UNION ALL
    SELECT 'view_api_sessions', 'View API sessions' UNION ALL
    SELECT 'view_api_logs', 'View API traffic' UNION ALL
    SELECT 'manage_loyalty', 'Manage loyalty and referrals' UNION ALL
    SELECT 'manage_automations', 'Manage automations'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
-- Grant the new actions to the super admin (9) and administrator (2) roles.
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.module_id = @mod AND ma.action_name NOT IN ('client_virtual_mail_box_addresses', 'pay_my_bills', 'view_my_bills')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);
-- Customer-facing actions go to the customer role (1).
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT 1, ma.id, 1, NOW() FROM cdb_user_module_actions ma
WHERE ma.action_name IN ('client_virtual_mail_box_addresses', 'pay_my_bills', 'view_my_bills')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = 1 AND p.module_action_id = ma.id);


-- One-time code e-mail templates used by lib/OtpService.php (ids 27 forgot, 28 login, 30 sign-up).
-- Only inserted when missing; an existing template with the same id is never changed.
INSERT INTO cdb_email_templates (id, name, subject, help, body) SELECT 27, 'Password reset code', 'Your [SITE_NAME] password reset code', 'Placeholders: [USERNAME] [SITE_NAME] [PASSWORD] (the code) [IP] [URL] [TTL]', '<p>Hello [USERNAME],</p><p>Use this code to reset your [SITE_NAME] password: <b style="font-size:20px;letter-spacing:3px">[PASSWORD]</b></p><p>The code expires in [TTL]. If you did not ask for it, ignore this e-mail. Request from IP [IP].</p>' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_email_templates WHERE id = 27);
INSERT INTO cdb_email_templates (id, name, subject, help, body) SELECT 28, 'Login code', 'Your [SITE_NAME] sign-in code', 'Placeholders: [USERNAME] [SITE_NAME] [PASSWORD] (the code) [IP] [URL] [TTL]', '<p>Hello [USERNAME],</p><p>Your [SITE_NAME] sign-in code is <b style="font-size:20px;letter-spacing:3px">[PASSWORD]</b></p><p>The code expires in [TTL]. If this was not you, change your password. Request from IP [IP].</p>' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_email_templates WHERE id = 28);
INSERT INTO cdb_email_templates (id, name, subject, help, body) SELECT 30, 'Sign-up verification code', 'Confirm your [SITE_NAME] account', 'Placeholders: [USERNAME] [SITE_NAME] [PASSWORD] (the code) [IP] [URL] [TTL]', '<p>Welcome [USERNAME],</p><p>Enter this code to confirm your [SITE_NAME] account: <b style="font-size:20px;letter-spacing:3px">[PASSWORD]</b></p><p>The code expires in [TTL].</p>' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_email_templates WHERE id = 30);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_legacy_drift', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_legacy_drift');
SELECT 'ok: 2026_11_06_legacy_drift' AS result;


-- >>> migrations/2026_11_04_pickup_codes_handover_sms_mailbox.sql
-- ============================================================================
-- 2026-11-04  Pickup codes in the ready message, Picked up vs Delivered,
--             China virtual mailbox addresses.
--
-- Run once against the live database, e.g.
--   mysql -u USER -p DBNAME < migrations/2026_11_04_pickup_codes_handover_sms_mailbox.sql
-- Every step is safe to run again.
--
-- No step is needed for the SMS change: it is code only (helpers/hubtel_sms.php).
-- ============================================================================

SET NAMES utf8mb4;

-- Guard added 2026-11-06: cdb_countries.iso2 and cdb_virtual_mailbox_addresses
-- are referenced below but do not exist on the vendor baseline dump.
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_countries' AND COLUMN_NAME = 'iso2');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_countries ADD COLUMN iso2 CHAR(2) NULL AFTER iso3', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
CREATE TABLE IF NOT EXISTS cdb_virtual_mailbox_addresses (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cdb_countries_id BIGINT UNSIGNED NULL,
    country          VARCHAR(190) NULL,
    city             VARCHAR(190) NULL,
    postcode         VARCHAR(40) NULL,
    address          TEXT NULL,
    default_address  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 1. Pickup codes (helpers/pickup_code.php)
--    The app creates these tables on first use; this makes sure they exist and
--    adds last_sent_at to tables made before codes went into the ready message.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_pickup_codes (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(10)  NOT NULL,
    module       VARCHAR(8)   NOT NULL,
    owner_id     INT          NOT NULL,
    trackings    VARCHAR(2000) NOT NULL DEFAULT '',
    context      VARCHAR(40)  NOT NULL DEFAULT '',
    status       VARCHAR(12)  NOT NULL DEFAULT 'active',
    attempts     INT          NOT NULL DEFAULT 0,
    channels     VARCHAR(255) NOT NULL DEFAULT '',
    created_by   INT          NULL,
    created_at   DATETIME     NOT NULL,
    expires_at   DATETIME     NOT NULL,
    last_sent_at DATETIME     NULL,
    verified_by  INT          NULL,
    verified_at  DATETIME     NULL,
    PRIMARY KEY (id),
    KEY idx_owner (owner_id),
    KEY idx_status (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_pickup_code_items (
    code_id     INT UNSIGNED NOT NULL,
    module      VARCHAR(8)   NOT NULL,
    order_id    INT          NOT NULL,
    used_at     DATETIME     NULL,
    used_by     INT          NULL,
    PRIMARY KEY (code_id, order_id),
    KEY idx_pkg (module, order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pickup_codes' AND COLUMN_NAME = 'last_sent_at');
SET @sql := IF(@has_col = 0,
               'ALTER TABLE cdb_pickup_codes ADD COLUMN last_sent_at DATETIME NULL AFTER expires_at',
               'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Codes from the old 3-minute flow that were never used are finished.
UPDATE cdb_pickup_codes SET status = 'expired'
WHERE status = 'active' AND expires_at < NOW();

-- ----------------------------------------------------------------------------
-- 2. Picked up and Delivered are two statuses, each named for what it is.
--    15 Picked up = the customer collected it from us.
--    8  Delivered = we took it to the customer.
-- ----------------------------------------------------------------------------
INSERT INTO cdb_styles (id, mod_style, detail, color)
SELECT 15, 'Picked up', 'Picked up package', '#00adf2'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_styles WHERE id = 15);

INSERT INTO cdb_styles (id, mod_style, detail, color)
SELECT 8, 'Delivered', 'Deliveries delivered', '#43bd00'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_styles WHERE id = 8);

UPDATE cdb_styles SET mod_style = 'Picked up', detail = 'Picked up by the customer (collected from us)' WHERE id = 15;
UPDATE cdb_styles SET mod_style = 'Delivered', detail = 'Delivered to the customer (taken to them)'   WHERE id = 8;

-- ----------------------------------------------------------------------------
-- 3. China virtual mailbox addresses (cdb_virtual_mailbox_addresses)
--    The first two China addresses (lowest id first) are replaced, in order:
--      1st -> Guangzhou air warehouse (normal)
--      2nd -> Sea address
--    and the Beijing air express address is added after them.
--    "(LOCKER ID)" is replaced by each customer's locker when shown.
--    As on the existing China rows, city stays 'China' and the postcode
--    field carries the warehouse phone number.
-- ----------------------------------------------------------------------------
SET @cn1 := (SELECT v.id FROM cdb_virtual_mailbox_addresses v
             LEFT JOIN cdb_countries c ON c.id = v.cdb_countries_id
             WHERE c.iso2 = 'CN' OR c.name LIKE '%China%'
             ORDER BY v.id LIMIT 1);
SET @cn2 := (SELECT v.id FROM cdb_virtual_mailbox_addresses v
             LEFT JOIN cdb_countries c ON c.id = v.cdb_countries_id
             WHERE (c.iso2 = 'CN' OR c.name LIKE '%China%') AND v.id <> IFNULL(@cn1, 0)
             ORDER BY v.id LIMIT 1);

UPDATE cdb_virtual_mailbox_addresses
SET address = '广州空运普快地址：GUANGZHOU AIR WAREHOUSE ADDRESS (NORMAL)

广东省佛山市南海区里水镇贤僚村贤僚通道18号航威云仓D233库
SFSWIFT(LOCKER ID)
收件人：SFSWIFT(LOCKER ID)
电话：18122021422',
    city = 'China',
    postcode = '18122021422'
WHERE id = @cn1;

UPDATE cdb_virtual_mailbox_addresses
SET address = 'Sea Address

广东省广州市花都区新雅街道镜湖大道南自编79号
(泽贤汽车检测站内) ACCSWIFT(LOCKER ID)
联系人：ACCSWIFT (LOCKER ID  )
仓库电话：19924601872',
    city = 'China',
    postcode = '19924601872'
WHERE id = @cn2;

-- Beijing: a copy of the first China row (same country and any other columns),
-- with its own address. Skipped when it is already there.
SET @has_bj := (SELECT COUNT(*) FROM cdb_virtual_mailbox_addresses
                WHERE address LIKE '%北京市大兴区空港新苑二区6号院8号楼2-103室%');

SET @new_id := (SELECT IFNULL(MAX(id), 0) + 1 FROM cdb_virtual_mailbox_addresses);

DROP TEMPORARY TABLE IF EXISTS tmp_mailbox_bj;
CREATE TEMPORARY TABLE tmp_mailbox_bj SELECT * FROM cdb_virtual_mailbox_addresses WHERE id = @cn1 AND @has_bj = 0;
UPDATE tmp_mailbox_bj
SET id = @new_id,
    address = '顺丰北京空运快件地址变更为： Beijing Air Express Address

北京市大兴区空港新苑二区6号院8号楼2-103室
SFSWIFT(LOCKER ID )
收件人：SFSWIFT(LOCKER ID )
电话： 17611390952',
    city = 'China',
    postcode = '17611390952',
    default_address = 0;
INSERT INTO cdb_virtual_mailbox_addresses SELECT * FROM tmp_mailbox_bj;
DROP TEMPORARY TABLE IF EXISTS tmp_mailbox_bj;

-- Check: the China addresses as they now stand.
SELECT v.id, c.name AS country, v.city, v.postcode, v.address
FROM cdb_virtual_mailbox_addresses v
LEFT JOIN cdb_countries c ON c.id = v.cdb_countries_id
WHERE c.iso2 = 'CN' OR c.name LIKE '%China%'
ORDER BY v.id;

-- Ledger (added 2026-11-06)
CREATE TABLE IF NOT EXISTS cdb_schema_migrations (name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_04_pickup_codes_handover_sms_mailbox', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_04_pickup_codes_handover_sms_mailbox');


-- >>> migrations/2026_11_04_virtual_mailbox_china.sql
-- ============================================================================
-- 2026-11-04  China virtual mailbox addresses (main-only carve-out).
--
-- This is section 3 of migrations/2026_11_04_pickup_codes_handover_sms_mailbox.sql
-- on the temp branch, shipped to main on its own ahead of the rest of temp.
-- The SQL below is copied unchanged from that file, so running both files
-- (now, and again when temp is merged) leaves the same rows: every step is
-- safe to run again.
--
-- Run once against the live database, e.g.
--   mysql -u USER -p DBNAME < migrations/2026_11_04_virtual_mailbox_china.sql
-- ============================================================================

SET NAMES utf8mb4;

-- Guard added 2026-11-06: cdb_countries.iso2 and cdb_virtual_mailbox_addresses
-- are referenced below but do not exist on the vendor baseline dump.
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_countries' AND COLUMN_NAME = 'iso2');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_countries ADD COLUMN iso2 CHAR(2) NULL AFTER iso3', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
CREATE TABLE IF NOT EXISTS cdb_virtual_mailbox_addresses (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cdb_countries_id BIGINT UNSIGNED NULL,
    country          VARCHAR(190) NULL,
    city             VARCHAR(190) NULL,
    postcode         VARCHAR(40) NULL,
    address          TEXT NULL,
    default_address  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ----------------------------------------------------------------------------
-- 3. China virtual mailbox addresses (cdb_virtual_mailbox_addresses)
--    The first two China addresses (lowest id first) are replaced, in order:
--      1st -> Guangzhou air warehouse (normal)
--      2nd -> Sea address
--    and the Beijing air express address is added after them.
--    "(LOCKER ID)" is replaced by each customer's locker when shown.
--    As on the existing China rows, city stays 'China' and the postcode
--    field carries the warehouse phone number.
-- ----------------------------------------------------------------------------
SET @cn1 := (SELECT v.id FROM cdb_virtual_mailbox_addresses v
             LEFT JOIN cdb_countries c ON c.id = v.cdb_countries_id
             WHERE c.iso2 = 'CN' OR c.name LIKE '%China%'
             ORDER BY v.id LIMIT 1);
SET @cn2 := (SELECT v.id FROM cdb_virtual_mailbox_addresses v
             LEFT JOIN cdb_countries c ON c.id = v.cdb_countries_id
             WHERE (c.iso2 = 'CN' OR c.name LIKE '%China%') AND v.id <> IFNULL(@cn1, 0)
             ORDER BY v.id LIMIT 1);

UPDATE cdb_virtual_mailbox_addresses
SET address = '广州空运普快地址：GUANGZHOU AIR WAREHOUSE ADDRESS (NORMAL)

广东省佛山市南海区里水镇贤僚村贤僚通道18号航威云仓D233库
SFSWIFT(LOCKER ID)
收件人：SFSWIFT(LOCKER ID)
电话：18122021422',
    city = 'China',
    postcode = '18122021422'
WHERE id = @cn1;

UPDATE cdb_virtual_mailbox_addresses
SET address = 'Sea Address

广东省广州市花都区新雅街道镜湖大道南自编79号
(泽贤汽车检测站内) ACCSWIFT(LOCKER ID)
联系人：ACCSWIFT (LOCKER ID  )
仓库电话：19924601872',
    city = 'China',
    postcode = '19924601872'
WHERE id = @cn2;

-- Beijing: a copy of the first China row (same country and any other columns),
-- with its own address. Skipped when it is already there.
SET @has_bj := (SELECT COUNT(*) FROM cdb_virtual_mailbox_addresses
                WHERE address LIKE '%北京市大兴区空港新苑二区6号院8号楼2-103室%');

SET @new_id := (SELECT IFNULL(MAX(id), 0) + 1 FROM cdb_virtual_mailbox_addresses);

DROP TEMPORARY TABLE IF EXISTS tmp_mailbox_bj;
CREATE TEMPORARY TABLE tmp_mailbox_bj SELECT * FROM cdb_virtual_mailbox_addresses WHERE id = @cn1 AND @has_bj = 0;
UPDATE tmp_mailbox_bj
SET id = @new_id,
    address = '顺丰北京空运快件地址变更为： Beijing Air Express Address

北京市大兴区空港新苑二区6号院8号楼2-103室
SFSWIFT(LOCKER ID )
收件人：SFSWIFT(LOCKER ID )
电话： 17611390952',
    city = 'China',
    postcode = '17611390952',
    default_address = 0;
INSERT INTO cdb_virtual_mailbox_addresses SELECT * FROM tmp_mailbox_bj;
DROP TEMPORARY TABLE IF EXISTS tmp_mailbox_bj;

-- Check: the China addresses as they now stand.
SELECT v.id, c.name AS country, v.city, v.postcode, v.address
FROM cdb_virtual_mailbox_addresses v
LEFT JOIN cdb_countries c ON c.id = v.cdb_countries_id
WHERE c.iso2 = 'CN' OR c.name LIKE '%China%'
ORDER BY v.id;

-- Ledger
CREATE TABLE IF NOT EXISTS cdb_schema_migrations (name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_04_virtual_mailbox_china', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_04_virtual_mailbox_china');


-- >>> migrations/2026_11_06_auth_portal.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: authentication, public pages and customer portal
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_auth_portal.sql
-- Every step is safe to run again (guards on information_schema / WHERE NOT EXISTS).
-- Requires 2026_11_06_swiftlane_ui_core.sql (cdb_sl_settings, cdb_user_preferences,
-- cdb_users.password_changed_at, cdb_schema_migrations).
-- =============================================================================
SET NAMES utf8mb4;

-- Per-channel notification preferences of a customer (CustomerNotifications) ---
-- channel: whatsapp | sms | email      event_key: '*' = channel master switch,
-- otherwise one of the keys in views/sl/data/portal.php (sl_notificationEvents()).
CREATE TABLE IF NOT EXISTS cdb_user_notification_prefs (
    user_id     INT NOT NULL,
    channel     VARCHAR(20) NOT NULL,
    event_key   VARCHAR(40) NOT NULL,
    enabled     TINYINT(1) NOT NULL DEFAULT 1,
    updated_at  DATETIME NULL,
    PRIMARY KEY (user_id, channel, event_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Password rotation (PasswordReset board): 0 = off, N = must change every N days.
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
    SELECT 'password_rotation_days', '0', NOW() FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'password_rotation_days');

-- Login page pictures and captions (LoginSettings board) are stored as JSON in
-- cdb_sl_settings.login_slides; the look settings keep their own keys so an
-- operator can edit them by hand.
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
    SELECT 'login_blur', '50', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'login_blur');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
    SELECT 'login_dim', '30', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'login_dim');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
    SELECT 'login_interval', '6', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'login_interval');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
    SELECT 'login_captions', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'login_captions');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
    SELECT 'login_pages', 'login,register,forgot', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'login_pages');

-- Users who never changed their password count from the day the column arrived,
-- so enabling rotation does not lock everybody out at once.
UPDATE cdb_users SET password_changed_at = NOW() WHERE password_changed_at IS NULL;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_auth_portal', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_auth_portal');
SELECT 'ok: 2026_11_06_auth_portal' AS result;


-- >>> migrations/2026_11_06_finance_reports.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: finance, tariffs, reports and control panels
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_finance_reports.sql
-- Every step is safe to run again (guards on information_schema). Never drops.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Financial module ledgers (helpers/fs_payments.php, fs_status.php, fs_reports.php,
-- dashboard_data.php and ajax/reports/financial_sheet_ajax.php). These tables had
-- no DDL in the repository; the columns below are the ones that code reads/writes.
CREATE TABLE IF NOT EXISTS cdb_consolidate_customer_billing (
    consolidate_id  INT NOT NULL,
    sender_id       INT NOT NULL,
    amount_usd      DECIMAL(14,2) NOT NULL DEFAULT 0,
    amount_ghs      DECIMAL(14,2) NULL,
    handling_ghs    DECIMAL(14,2) NULL,
    discount_ghs    DECIMAL(14,2) NULL,
    paid_ghs        DECIMAL(14,2) NULL,
    paid_at         DATETIME NULL,
    paid_by         INT NULL,
    exchange_rate   DECIMAL(12,4) NOT NULL DEFAULT 0,
    billed_by       INT NULL,
    billed_at       DATETIME NULL,
    PRIMARY KEY (consolidate_id, sender_id),
    KEY idx_sender (sender_id),
    KEY idx_billed (billed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_consolidate_billing_notes (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    consolidate_id  INT NOT NULL,
    sender_id       INT NOT NULL,
    note            TEXT NULL,
    created_by      INT NULL,
    created_at      DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cs (consolidate_id, sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_fs_payments (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    consolidate_id       INT NOT NULL DEFAULT 0,
    sender_id            INT NOT NULL,
    amount_ghs           DECIMAL(14,2) NOT NULL DEFAULT 0,
    refunded_ghs         DECIMAL(14,2) NULL,
    refunded_at          DATETIME NULL,
    mode                 VARCHAR(20) NOT NULL DEFAULT 'cash',
    reference            VARCHAR(190) NULL,
    gateway_status       VARCHAR(30) NULL,
    gateway_raw_status   VARCHAR(60) NULL,
    gateway_response     VARCHAR(255) NULL,
    gateway_channel      VARCHAR(60) NULL,
    gateway_currency     VARCHAR(10) NULL,
    gateway_fees_ghs     DECIMAL(14,2) NULL,
    gateway_customer     VARCHAR(190) NULL,
    gateway_paid_at      DATETIME NULL,
    gateway_checked_at   DATETIME NULL,
    gateway_payload      MEDIUMTEXT NULL,
    reversed_at          DATETIME NULL,
    reversal_reason      VARCHAR(255) NULL,
    cleared_for_delivery TINYINT(1) NOT NULL DEFAULT 0,
    cleared_orders       TEXT NULL,
    note                 VARCHAR(500) NULL,
    exchange_rate        DECIMAL(12,4) NOT NULL DEFAULT 0,
    recorded_by          INT NULL,
    recorded_at          DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cs (consolidate_id, sender_id),
    KEY idx_recorded (recorded_at),
    KEY idx_reference (reference),
    KEY idx_status (gateway_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_fs_payment_intents (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference      VARCHAR(190) NOT NULL,
    consolidate_id INT NOT NULL DEFAULT 0,
    sender_id      INT NOT NULL,
    amount_ghs     DECIMAL(14,2) NOT NULL DEFAULT 0,
    exchange_rate  DECIMAL(12,4) NOT NULL DEFAULT 0,
    mode           VARCHAR(20) NOT NULL DEFAULT 'paystack',
    orders         TEXT NULL,
    status         VARCHAR(20) NOT NULL DEFAULT 'pending',
    checkout_url   VARCHAR(500) NULL,
    payment_id     INT UNSIGNED NULL,
    fail_reason    VARCHAR(255) NULL,
    gateway_payload MEDIUMTEXT NULL,
    created_by     INT NULL,
    created_at     DATETIME NOT NULL,
    completed_at   DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reference (reference),
    KEY idx_cs (consolidate_id, sender_id),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_fs_payment_events (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id  INT UNSIGNED NULL,
    reference   VARCHAR(190) NULL,
    source      VARCHAR(40) NOT NULL DEFAULT 'unknown',
    event       VARCHAR(60) NULL,
    old_status  VARCHAR(30) NULL,
    new_status  VARCHAR(30) NULL,
    amount_ghs  DECIMAL(14,2) NULL,
    message     VARCHAR(255) NULL,
    payload     TEXT NULL,
    actor_id    INT NULL,
    created_at  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_payment (payment_id),
    KEY idx_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_fs_discounts (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    consolidate_id INT NOT NULL DEFAULT 0,
    sender_id      INT NOT NULL,
    order_id       INT NULL,
    amount_ghs     DECIMAL(14,2) NOT NULL DEFAULT 0,
    disc_type      VARCHAR(10) NOT NULL DEFAULT 'fixed',
    reason         VARCHAR(255) NULL,
    exchange_rate  DECIMAL(12,4) NOT NULL DEFAULT 0,
    applied_by     INT NULL,
    applied_at     DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_cs (consolidate_id, sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Operating costs (Cost Settings, super admin) ---------------------------------
CREATE TABLE IF NOT EXISTS cdb_operating_costs (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(120) NOT NULL,
    category     VARCHAR(30) NOT NULL DEFAULT 'other',
    amount       DECIMAL(14,2) NOT NULL DEFAULT 0,
    currency     VARCHAR(5) NOT NULL DEFAULT 'GHS',
    frequency    VARCHAR(10) NOT NULL DEFAULT 'monthly',
    unit_label   VARCHAR(40) NULL,
    on_billing   TINYINT(1) NOT NULL DEFAULT 1,
    applies_from DATE NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_by   INT NULL,
    created_at   DATETIME NOT NULL,
    updated_by   INT NULL,
    updated_at   DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_active (is_active, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_operating_cost_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cost_id     INT UNSIGNED NULL,
    cost_name   VARCHAR(120) NOT NULL,
    old_amount  DECIMAL(14,2) NULL,
    new_amount  DECIMAL(14,2) NULL,
    changed_by  INT NULL,
    changed_at  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_changed (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tariff rows: minimum charge and validity window shown by the rate editor -----
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_shipping_fees' AND COLUMN_NAME = 'min_charge');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_shipping_fees ADD COLUMN min_charge DECIMAL(12,2) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_shipping_fees' AND COLUMN_NAME = 'valid_from');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_shipping_fees ADD COLUMN valid_from DATE NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_shipping_fees' AND COLUMN_NAME = 'valid_until');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_shipping_fees ADD COLUMN valid_until DATE NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Settings read by the new pages (finance switch, targets) -------------------
CREATE TABLE IF NOT EXISTS cdb_sl_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'finance_enabled', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'finance_enabled');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'margin_target_pct', '42', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'margin_target_pct');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'price_message_template', 'Hello [NAME], your package [TRACKING] is priced at [PRICE]. Reply to this message or pay online: [URL]', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'price_message_template');

-- Permissions ---------------------------------------------------------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'fs_price_items' AS name, 'Finance: price package items' AS descr UNION ALL
    SELECT 'fs_bill_customer', 'Finance: bill a customer' UNION ALL
    SELECT 'fs_record_payment', 'Finance: record a payment' UNION ALL
    SELECT 'fs_apply_discount', 'Finance: apply or remove a discount' UNION ALL
    SELECT 'view_monetary_values', 'See money figures on dashboards and reports' UNION ALL
    SELECT 'view_money_dashboard', 'See money on the dashboards' UNION ALL
    SELECT 'view_money_finance', 'See money on the financial overview' UNION ALL
    SELECT 'manage_operating_costs', 'Edit operating costs (super admin)' UNION ALL
    SELECT 'send_prices', 'Send package prices to customers' UNION ALL
    SELECT 'manage_finance_switch', 'Switch the finance module on or off' UNION ALL
    SELECT 'view_exec_dashboard', 'View the management dashboard'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('fs_price_items','fs_bill_customer','fs_record_payment','fs_apply_discount','view_monetary_values','view_money_dashboard','view_money_finance','manage_operating_costs','send_prices','manage_finance_switch','view_exec_dashboard')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_finance_reports', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_finance_reports');
SELECT 'ok: 2026_11_06_finance_reports' AS result;


-- >>> migrations/2026_11_06_freight_devops.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: freight operations, last mile, security and the
--             developer console (new capabilities, no legacy equivalent)
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_freight_devops.sql
-- Every step is safe to run again (CREATE IF NOT EXISTS, WHERE NOT EXISTS).
-- Never drops or truncates anything.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Freight partners: airlines, shipping lines, trucking, customs brokers, ... --
CREATE TABLE IF NOT EXISTS cdb_freight_partners (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name           VARCHAR(150) NOT NULL,
    type           VARCHAR(30) NOT NULL DEFAULT 'airline',   -- airline | shipping_line | trucking | customs_broker | ground_handler | us_carrier | insurer
    code           VARCHAR(20) NULL,                          -- IATA / SCAC code
    contact_name   VARCHAR(150) NULL,
    contact_phone  VARCHAR(60) NULL,
    contact_email  VARCHAR(190) NULL,
    lanes          VARCHAR(255) NULL,                         -- e.g. "JFK → ACC, IAD → ACC"
    rate_value     DECIMAL(12,4) NULL,
    rate_unit      VARCHAR(30) NULL,                          -- per kg | per ft3 | per container | per declaration
    rate_currency  VARCHAR(5) NULL,
    contract_ends  DATE NULL,
    api_link       VARCHAR(190) NULL,
    notes          TEXT NULL,
    active         TINYINT(1) NOT NULL DEFAULT 1,
    created_by     INT NULL,
    created_at     DATETIME NOT NULL,
    updated_at     DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_type (type, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Departures and arrivals -----------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_freight_schedules (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    mode              VARCHAR(5) NOT NULL DEFAULT 'air',      -- air | sea
    partner_id        INT UNSIGNED NULL,
    carrier_name      VARCHAR(150) NULL,
    voyage_no         VARCHAR(60) NOT NULL,                   -- flight or vessel number
    origin            VARCHAR(80) NOT NULL,
    destination       VARCHAR(80) NOT NULL,
    cutoff_at         DATETIME NULL,
    departs_at        DATETIME NOT NULL,
    arrives_at        DATETIME NULL,                          -- carrier ETA
    arrived_at        DATETIME NULL,                          -- actual arrival
    status            VARCHAR(20) NOT NULL DEFAULT 'scheduled', -- scheduled | boarding | in_transit | arrived | delayed | cancelled
    capacity_total    DECIMAL(12,2) NULL,
    capacity_booked   DECIMAL(12,2) NOT NULL DEFAULT 0,
    capacity_unit     VARCHAR(10) NOT NULL DEFAULT 'pkgs',    -- pkgs | kg | ft3
    consolidation_ids VARCHAR(500) NULL,                      -- comma separated c_no values
    notes             TEXT NULL,
    created_by        INT NULL,
    created_at        DATETIME NOT NULL,
    updated_at        DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_departs (departs_at, status),
    KEY idx_partner (partner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Master / house waybills and manifests --------------------------------------
CREATE TABLE IF NOT EXISTS cdb_waybills (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind             VARCHAR(10) NOT NULL DEFAULT 'master',   -- master | house
    waybill_no       VARCHAR(60) NOT NULL,
    parent_id        INT UNSIGNED NULL,                       -- house → master
    schedule_id      INT UNSIGNED NULL,
    consolidation_no VARCHAR(100) NULL,
    carrier          VARCHAR(150) NULL,
    origin           VARCHAR(80) NULL,
    destination      VARCHAR(80) NULL,
    status           VARCHAR(12) NOT NULL DEFAULT 'draft',    -- draft | issued | sent | closed
    pieces           INT NOT NULL DEFAULT 0,
    chargeable_kg    DECIMAL(12,2) NOT NULL DEFAULT 0,
    rate_per_kg      DECIMAL(12,4) NOT NULL DEFAULT 0,
    surcharge_per_kg DECIMAL(12,4) NOT NULL DEFAULT 0,
    total_cost       DECIMAL(12,2) NOT NULL DEFAULT 0,
    container_no     VARCHAR(40) NULL,
    seal_no          VARCHAR(40) NULL,
    container_ft3    DECIMAL(12,2) NULL,
    issued_at        DATETIME NULL,
    issued_by        INT NULL,
    sent_at          DATETIME NULL,
    sent_to          VARCHAR(190) NULL,
    notes            TEXT NULL,
    created_by       INT NULL,
    created_at       DATETIME NOT NULL,
    updated_at       DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_no (waybill_no),
    KEY idx_schedule (schedule_id),
    KEY idx_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_waybill_items (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    waybill_id    INT UNSIGNED NOT NULL,
    source        VARCHAR(14) NOT NULL DEFAULT 'shipment',    -- shipment (cdb_add_order) | package (cdb_customers_packages) | consolidation
    order_track   VARCHAR(100) NOT NULL,
    customer_name VARCHAR(190) NULL,
    description   VARCHAR(255) NULL,
    pieces        INT NOT NULL DEFAULT 1,
    weight_kg     DECIMAL(12,2) NOT NULL DEFAULT 0,
    charge        DECIMAL(12,2) NOT NULL DEFAULT 0,
    slot          INT NULL,                                   -- container loading position
    fragile       TINYINT(1) NOT NULL DEFAULT 0,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_waybill (waybill_id),
    KEY idx_track (order_track)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Cargo exceptions (damaged, missing, customs hold, partial, misrouted, hand-over)
CREATE TABLE IF NOT EXISTS cdb_cargo_exceptions (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type            VARCHAR(20) NOT NULL,                     -- damaged | missing | customs_hold | partial | misrouted | delayed | handover
    entity_type     VARCHAR(20) NOT NULL DEFAULT 'shipment',  -- shipment | package | consolidation | schedule | waybill
    entity_ref      VARCHAR(100) NOT NULL,                    -- tracking / c_no / voyage
    title           VARCHAR(190) NOT NULL,
    severity        VARCHAR(10) NOT NULL DEFAULT 'medium',    -- low | medium | high | urgent
    status          VARCHAR(14) NOT NULL DEFAULT 'open',      -- open | in_progress | resolved | closed
    owner_id        INT NULL,
    customer_id     INT NULL,
    pieces_expected INT NULL,
    pieces_arrived  INT NULL,
    handed_from     VARCHAR(150) NULL,
    handed_to       VARCHAR(150) NULL,
    notify_customer TINYINT(1) NOT NULL DEFAULT 1,
    notes           TEXT NULL,
    photos          TEXT NULL,                                -- JSON list of upload paths
    claim_id        INT UNSIGNED NULL,
    created_by      INT NULL,
    created_at      DATETIME NOT NULL,
    updated_at      DATETIME NULL,
    resolved_at     DATETIME NULL,
    resolved_by     INT NULL,
    PRIMARY KEY (id),
    KEY idx_status (status, severity),
    KEY idx_entity (entity_type, entity_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insurance claims ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_insurance_claims (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    claim_no       VARCHAR(20) NOT NULL,
    order_id       INT NULL,
    order_track    VARCHAR(100) NOT NULL,
    customer_id    INT NULL,
    customer_name  VARCHAR(190) NULL,
    type           VARCHAR(10) NOT NULL DEFAULT 'damaged',    -- lost | damaged
    declared_value DECIMAL(12,2) NOT NULL DEFAULT 0,
    insured_value  DECIMAL(12,2) NOT NULL DEFAULT 0,
    claim_amount   DECIMAL(12,2) NOT NULL DEFAULT 0,
    offer_amount   DECIMAL(12,2) NULL,
    status         VARCHAR(12) NOT NULL DEFAULT 'reported',   -- reported | reviewing | approved | paid | rejected
    exception_id   INT UNSIGNED NULL,
    documents      TEXT NULL,                                 -- JSON list of upload paths
    timeline       TEXT NULL,                                 -- JSON list of {at, by, text}
    notes          TEXT NULL,
    created_by     INT NULL,
    created_at     DATETIME NOT NULL,
    updated_at     DATETIME NULL,
    paid_at        DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_claim (claim_no),
    KEY idx_status (status),
    KEY idx_track (order_track)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Last mile: delivery zones matched by recipient city -------------------------
CREATE TABLE IF NOT EXISTS cdb_delivery_zones (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    city_match  VARCHAR(500) NOT NULL,                        -- comma separated city names / keywords
    fee         DECIMAL(12,2) NOT NULL DEFAULT 0,
    rider_id    INT NULL,
    active      TINYINT(1) NOT NULL DEFAULT 1,
    created_by  INT NULL,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Developer console -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_cron_runs (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    job         VARCHAR(80) NOT NULL,
    started_at  DATETIME NOT NULL,
    finished_at DATETIME NULL,
    status      VARCHAR(10) NOT NULL DEFAULT 'running',       -- running | ok | failed
    duration_ms INT NULL,
    message     VARCHAR(500) NULL,
    host        VARCHAR(100) NULL,
    PRIMARY KEY (id),
    KEY idx_job (job, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_dev_changelog (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    version     VARCHAR(40) NOT NULL,
    kind        VARCHAR(12) NOT NULL DEFAULT 'change',        -- feature | fix | change | security | migration
    title       VARCHAR(190) NOT NULL,
    body        TEXT NULL,
    ref         VARCHAR(100) NULL,                            -- commit, PR or ticket
    author      VARCHAR(150) NULL,
    environment VARCHAR(20) NOT NULL DEFAULT 'production',
    released_at DATETIME NOT NULL,
    created_by  INT NULL,
    created_at  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_released (released_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_dev_alert_rules (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rule_key    VARCHAR(40) NOT NULL,
    label       VARCHAR(150) NOT NULL,
    metric      VARCHAR(30) NOT NULL,                         -- disk_pct | failed_cron | failed_logins | queue_backlog | php_errors | otp_failures | cron_stale_min
    comparator  VARCHAR(2) NOT NULL DEFAULT '>',
    threshold   DECIMAL(12,2) NOT NULL DEFAULT 0,
    window_min  INT NOT NULL DEFAULT 60,
    severity    VARCHAR(10) NOT NULL DEFAULT 'warning',       -- warning | critical
    notify      VARCHAR(20) NOT NULL DEFAULT 'email',         -- email | none
    enabled     TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rule (rule_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Alerts: same table the live DevOps dashboard (helpers/devops.php) creates on
-- first use, so both the collector and the rule engine write one list.
CREATE TABLE IF NOT EXISTS cdb_dev_alerts (
    id INT NOT NULL AUTO_INCREMENT, alert_key VARCHAR(80) NOT NULL, severity VARCHAR(12) NOT NULL, service VARCHAR(60) NOT NULL,
    title VARCHAR(160) NOT NULL, detail VARCHAR(500) NULL, context TEXT NULL, status VARCHAR(12) NOT NULL DEFAULT 'active',
    first_seen DATETIME NOT NULL, last_seen DATETIME NOT NULL, resolved_at DATETIME NULL, ack_by INT NULL, ack_at DATETIME NULL,
    PRIMARY KEY (id), KEY idx_key (alert_key, status), KEY idx_status (status, last_seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_issues (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ref          VARCHAR(16) NOT NULL,
    title        VARCHAR(190) NOT NULL,
    type         VARCHAR(10) NOT NULL DEFAULT 'bug',          -- bug | error | request | task
    priority     VARCHAR(4) NOT NULL DEFAULT 'p2',            -- p1 | p2 | p3
    area         VARCHAR(60) NULL,
    page         VARCHAR(120) NULL,
    status       VARCHAR(12) NOT NULL DEFAULT 'open',         -- open | in_progress | review | done
    assignee_id  INT NULL,
    reporter_id  INT NULL,
    steps        TEXT NULL,
    log_excerpt  TEXT NULL,
    fix_version  VARCHAR(40) NULL,
    created_at   DATETIME NOT NULL,
    updated_at   DATETIME NULL,
    closed_at    DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ref (ref),
    KEY idx_status (status, priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_dev_issue_events (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    issue_id   INT UNSIGNED NOT NULL,
    user_id    INT NULL,
    user_name  VARCHAR(150) NULL,
    kind       VARCHAR(10) NOT NULL DEFAULT 'comment',        -- comment | status | assign | create
    body       TEXT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_issue (issue_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Security Centre: flag that makes a user choose a new password ---------------
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'force_password_reset');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_users ADD COLUMN force_password_reset TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Default alert rules (edit on the Alerts page) --------------------------------
INSERT INTO cdb_dev_alert_rules (rule_key, label, metric, comparator, threshold, window_min, severity, notify, enabled, created_at)
SELECT 'disk', 'Disk usage above 85%', 'disk_pct', '>', 85, 0, 'critical', 'email', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_dev_alert_rules WHERE rule_key = 'disk');
INSERT INTO cdb_dev_alert_rules (rule_key, label, metric, comparator, threshold, window_min, severity, notify, enabled, created_at)
SELECT 'failed_cron', 'A cron job failed in the last 24 h', 'failed_cron', '>', 0, 1440, 'warning', 'email', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_dev_alert_rules WHERE rule_key = 'failed_cron');
INSERT INTO cdb_dev_alert_rules (rule_key, label, metric, comparator, threshold, window_min, severity, notify, enabled, created_at)
SELECT 'failed_logins', 'Failed sign-ins above 20 in 10 min', 'failed_logins', '>', 20, 10, 'critical', 'email', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_dev_alert_rules WHERE rule_key = 'failed_logins');
INSERT INTO cdb_dev_alert_rules (rule_key, label, metric, comparator, threshold, window_min, severity, notify, enabled, created_at)
SELECT 'queue_backlog', 'Notification outbox backlog above 200', 'queue_backlog', '>', 200, 0, 'warning', 'email', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_dev_alert_rules WHERE rule_key = 'queue_backlog');
INSERT INTO cdb_dev_alert_rules (rule_key, label, metric, comparator, threshold, window_min, severity, notify, enabled, created_at)
SELECT 'php_errors', 'PHP errors above 50 in 60 min', 'php_errors', '>', 50, 60, 'warning', 'email', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_dev_alert_rules WHERE rule_key = 'php_errors');
INSERT INTO cdb_dev_alert_rules (rule_key, label, metric, comparator, threshold, window_min, severity, notify, enabled, created_at)
SELECT 'cron_stale', 'No cron run recorded for 180 min', 'cron_stale_min', '>', 180, 0, 'warning', 'email', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_dev_alert_rules WHERE rule_key = 'cron_stale');

-- Permissions ------------------------------------------------------------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'FREIGHT_DEVOPS', 'Freight operations, insurance and the developer console' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'FREIGHT_DEVOPS');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'FREIGHT_DEVOPS' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'view_freight' AS name, 'See freight schedules, waybills, exceptions, claims and partners' AS descr UNION ALL
    SELECT 'manage_freight', 'Create and edit schedules, waybills, exceptions and partners' UNION ALL
    SELECT 'manage_insurance', 'Create, review and pay insurance claims' UNION ALL
    SELECT 'view_developer', 'Open the developer console (services, logs, metrics, alerts, issues)'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('view_freight', 'manage_freight', 'manage_insurance', 'view_developer')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_freight_devops', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_freight_devops');
SELECT 'ok: 2026_11_06_freight_devops' AS result;


-- >>> migrations/2026_11_06_messaging_settings.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: messaging, automations, settings and API admin
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_messaging_settings.sql
-- Every step is safe to run again (guards on information_schema).
-- Pages: Notification Center, Compose, Broadcast, Email Builder, Templates,
--        Message Logs / Costs, Comms Hub, Automations, Settings Hub,
--        Shipping Addresses, Module Controller, API Connections / Access /
--        Monitor / Traffic.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_sl_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Notification Center: which system event goes out on which channel ---------
-- One row per (event, channel). Absent row = the channel's default (on for
-- the events the legacy senders already cover). template_id points at
-- cdb_email_templates / cdb_sms_templates / whatsapp_templates by channel.
CREATE TABLE IF NOT EXISTS cdb_notification_rules (
    event_key    VARCHAR(60) NOT NULL,
    channel      VARCHAR(12) NOT NULL,
    enabled      TINYINT(1) NOT NULL DEFAULT 1,
    template_id  INT NULL,
    updated_by   INT NULL,
    updated_at   DATETIME NULL,
    PRIMARY KEY (event_key, channel)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Automations: "when <trigger> [only if <conditions>] then <actions>" --------
CREATE TABLE IF NOT EXISTS cdb_automations (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(150) NOT NULL,
    trigger_key   VARCHAR(60) NOT NULL,
    conditions    TEXT NULL,            -- JSON list [{key,op,value}]
    actions       TEXT NULL,            -- JSON list [{type, ...params}]
    enabled       TINYINT(1) NOT NULL DEFAULT 1,
    run_count     INT UNSIGNED NOT NULL DEFAULT 0,
    last_run_at   DATETIME NULL,
    created_by    INT NULL,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_trigger (trigger_key, enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_automation_runs (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    automation_id  INT UNSIGNED NOT NULL,
    trigger_key    VARCHAR(60) NOT NULL,
    entity_type    VARCHAR(40) NULL,
    entity_id      VARCHAR(64) NULL,
    entity_label   VARCHAR(190) NULL,
    outcome        VARCHAR(12) NOT NULL DEFAULT 'ok',   -- ok | skipped | failed | test
    detail         VARCHAR(500) NULL,
    created_at     DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_auto (automation_id, created_at),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- API connections: state and non-secret config per outside service ----------
-- Secrets of payments / SMS / WhatsApp / AI stay in their own tables
-- (cdb_met_payment, cdb_sms_settings, cdb_settings, cdb_ai_settings); only
-- providers without a legacy home (couriers, maps, Slack) keep a secret here.
CREATE TABLE IF NOT EXISTS cdb_api_connections (
    provider_key      VARCHAR(40) NOT NULL,
    category          VARCHAR(20) NOT NULL DEFAULT 'other',
    enabled           TINYINT(1) NOT NULL DEFAULT 0,
    config            TEXT NULL,          -- JSON of non-secret fields
    secret_value      VARCHAR(500) NULL,  -- only for providers with no legacy column
    environment       VARCHAR(10) NOT NULL DEFAULT 'live',
    last_check_at     DATETIME NULL,
    last_check_ok     TINYINT(1) NULL,
    last_check_ms     INT NULL,
    last_check_detail VARCHAR(255) NULL,
    updated_by        INT NULL,
    updated_at        DATETIME NULL,
    PRIMARY KEY (provider_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- REST API request log (api/v1/index.php writes one lean row per request) ---
CREATE TABLE IF NOT EXISTS cdb_api_request_log (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    created_at   DATETIME NOT NULL,
    direction    VARCHAR(4) NOT NULL DEFAULT 'in',   -- in = our API was called
    method       VARCHAR(8) NOT NULL,
    path         VARCHAR(190) NOT NULL,
    status       SMALLINT NOT NULL DEFAULT 0,
    duration_ms  INT NOT NULL DEFAULT 0,
    user_id      INT NULL,
    token_id     BIGINT UNSIGNED NULL,
    ip           VARCHAR(45) NULL,
    user_agent   VARCHAR(120) NULL,
    error        VARCHAR(190) NULL,
    PRIMARY KEY (id),
    KEY idx_created (created_at),
    KEY idx_path (path(60), created_at),
    KEY idx_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- cdb_api_tokens: the table ApiAuth uses (created on first use by the API) ---
CREATE TABLE IF NOT EXISTS cdb_api_tokens (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id      INT NOT NULL,
    token_hash   VARCHAR(128) NOT NULL,
    name         VARCHAR(100) NULL,
    expires_at   DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    created_at   DATETIME NOT NULL,
    revoked_at   DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_token_hash (token_hash),
    KEY idx_user_id (user_id),
    KEY idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Shipping addresses: columns the admin page adds (label, mode, on/off) -----
CREATE TABLE IF NOT EXISTS cdb_virtual_mailbox_addresses (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    cdb_countries_id BIGINT UNSIGNED NULL,
    country          VARCHAR(190) NULL,
    city             VARCHAR(190) NULL,
    postcode         VARCHAR(40) NULL,
    address          TEXT NULL,
    default_address  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'label');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN label VARCHAR(120) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'shipping_mode');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN shipping_mode VARCHAR(10) NOT NULL DEFAULT ''air''', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'transit_days');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN transit_days VARCHAR(40) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'is_active');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'sort_order');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN sort_order INT NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_virtual_mailbox_addresses' AND COLUMN_NAME = 'updated_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_virtual_mailbox_addresses ADD COLUMN updated_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Permissions -----------------------------------------------------------------
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'CONFIGURACION_GENERAL' LIMIT 1);
SET @mod_api := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'API_ADMINISTRATION' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT a.m, a.name, a.d FROM (
    SELECT IFNULL(@mod, 10) AS m, 'push_notifications' AS name, 'Send push notifications to customers' AS d UNION ALL
    SELECT IFNULL(@mod, 10), 'view_message_logs', 'View message logs and message costs' UNION ALL
    SELECT IFNULL(@mod, 10), 'manage_automations', 'Create and edit automations' UNION ALL
    SELECT IFNULL(@mod, 10), 'manage_notification_rules', 'Switch system notifications on or off per channel' UNION ALL
    SELECT IFNULL(@mod, 10), 'manage_shipping_addresses', 'Manage the warehouse shipping addresses shown to customers' UNION ALL
    SELECT IFNULL(@mod_api, 19), 'manage_api_settings', 'Manage API connections to outside services' UNION ALL
    SELECT IFNULL(@mod_api, 19), 'view_api_logs', 'View API request logs and live traffic' UNION ALL
    SELECT IFNULL(@mod_api, 19), 'use_api_tokens', 'Create and revoke own REST API tokens'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW()
FROM cdb_user_module_actions ma
JOIN (SELECT 9 AS role_id UNION ALL SELECT 2) r
WHERE ma.action_name IN ('push_notifications', 'view_message_logs', 'manage_automations', 'manage_notification_rules',
                         'manage_shipping_addresses', 'manage_api_settings', 'view_api_logs', 'use_api_tokens')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

-- Default notification rules (match what the legacy senders do today) --------
INSERT INTO cdb_notification_rules (event_key, channel, enabled, template_id, updated_at)
SELECT a.k, a.c, a.e, a.t, NOW() FROM (
    SELECT 'shipment.registered' AS k, 'email' AS c, 1 AS e, 16 AS t UNION ALL
    SELECT 'shipment.registered', 'sms', 1, 2 UNION ALL
    SELECT 'shipment.registered', 'whatsapp', 1, 8 UNION ALL
    SELECT 'shipment.tracking', 'email', 1, 10 UNION ALL
    SELECT 'shipment.tracking', 'sms', 0, 4 UNION ALL
    SELECT 'shipment.tracking', 'whatsapp', 1, 6 UNION ALL
    SELECT 'shipment.delivered', 'email', 1, 18 UNION ALL
    SELECT 'shipment.delivered', 'sms', 1, 5 UNION ALL
    SELECT 'shipment.delivered', 'whatsapp', 1, 7 UNION ALL
    SELECT 'package.registered', 'email', 1, 21 UNION ALL
    SELECT 'package.registered', 'sms', 1, 7 UNION ALL
    SELECT 'package.registered', 'whatsapp', 1, 8 UNION ALL
    SELECT 'package.tracking', 'email', 1, 22 UNION ALL
    SELECT 'package.tracking', 'sms', 0, 8 UNION ALL
    SELECT 'package.tracking', 'whatsapp', 1, 6 UNION ALL
    SELECT 'package.delivered', 'email', 1, 23 UNION ALL
    SELECT 'package.delivered', 'sms', 1, 9 UNION ALL
    SELECT 'package.delivered', 'whatsapp', 1, 7 UNION ALL
    SELECT 'pickup.requested', 'email', 1, 24 UNION ALL
    SELECT 'pickup.requested', 'sms', 1, 11 UNION ALL
    SELECT 'pickup.requested', 'whatsapp', 0, NULL UNION ALL
    SELECT 'consolidation.created', 'email', 1, 1 UNION ALL
    SELECT 'consolidation.created', 'sms', 0, 13 UNION ALL
    SELECT 'consolidation.created', 'whatsapp', 0, NULL UNION ALL
    SELECT 'consolidation.tracking', 'email', 1, 19 UNION ALL
    SELECT 'consolidation.tracking', 'sms', 0, NULL UNION ALL
    SELECT 'consolidation.tracking', 'whatsapp', 0, NULL UNION ALL
    SELECT 'consolidation.delivered', 'email', 1, 14 UNION ALL
    SELECT 'consolidation.delivered', 'sms', 0, 17 UNION ALL
    SELECT 'consolidation.delivered', 'whatsapp', 0, NULL UNION ALL
    SELECT 'prealert.created', 'email', 1, 20 UNION ALL
    SELECT 'prealert.created', 'sms', 0, NULL UNION ALL
    SELECT 'prealert.created', 'whatsapp', 0, NULL UNION ALL
    SELECT 'payment.pending', 'email', 0, NULL UNION ALL
    SELECT 'payment.pending', 'sms', 0, NULL UNION ALL
    SELECT 'payment.pending', 'whatsapp', 1, 1 UNION ALL
    SELECT 'account.welcome', 'email', 1, 7 UNION ALL
    SELECT 'account.welcome', 'sms', 0, NULL UNION ALL
    SELECT 'account.welcome', 'whatsapp', 0, NULL UNION ALL
    SELECT 'account.activated', 'email', 1, 17 UNION ALL
    SELECT 'account.activated', 'sms', 0, NULL UNION ALL
    SELECT 'account.activated', 'whatsapp', 0, NULL UNION ALL
    SELECT 'account.password_reset', 'email', 1, 2 UNION ALL
    SELECT 'account.password_reset', 'sms', 0, NULL UNION ALL
    SELECT 'account.password_reset', 'whatsapp', 0, NULL UNION ALL
    SELECT 'admin.new_user', 'email', 1, 13 UNION ALL
    SELECT 'admin.new_user', 'sms', 0, NULL UNION ALL
    SELECT 'admin.new_user', 'whatsapp', 0, NULL UNION ALL
    SELECT 'push.manual', 'email', 1, 29 UNION ALL
    SELECT 'push.manual', 'sms', 1, NULL UNION ALL
    SELECT 'push.manual', 'whatsapp', 1, 12
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_notification_rules r WHERE r.event_key = a.k AND r.channel = a.c);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_messaging_settings', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_messaging_settings');
SELECT 'ok: 2026_11_06_messaging_settings' AS result;


-- >>> migrations/2026_11_06_people_staff.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: people, staff, riders and audit logs
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_people_staff.sql
-- Every step is safe to run again (CREATE TABLE IF NOT EXISTS, guards on
-- information_schema, seeds with WHERE NOT EXISTS). Nothing is dropped.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Departments (permission layer between role and user) -----------------------
-- Columns inferred from ajax/tools/permissions/departments_*_ajax.php,
-- lib/User.php (cdp_getUserPermissions) and ajax/reports/system_logs_ajax.php.
CREATE TABLE IF NOT EXISTS cdb_departments (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(100) NOT NULL,
    description   VARCHAR(255) NULL,
    base_role_id  INT NOT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dept_name (name),
    KEY idx_dept_role (base_role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_department_members (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id  INT UNSIGNED NOT NULL,
    user_id        INT NOT NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dept_user (department_id, user_id),
    KEY idx_dm_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_department_permissions (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id     INT UNSIGNED NOT NULL,
    module_action_id  INT NOT NULL,
    permitted         TINYINT(1) NOT NULL DEFAULT 1,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dept_action (department_id, module_action_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Per-user permission overrides (ajax/users/users_overrides_save_ajax.php) ----
CREATE TABLE IF NOT EXISTS cdb_user_permission_overrides (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           INT NOT NULL,
    module_action_id  INT NOT NULL,
    permitted         TINYINT(1) NOT NULL DEFAULT 1,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_action (user_id, module_action_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Staff presence beacon and productivity settings (helpers/staff_activity.php)
CREATE TABLE IF NOT EXISTS cdb_staff_presence (
    user_id    INT NOT NULL,
    minute_at  DATETIME NOT NULL,
    page       VARCHAR(120) NULL,
    PRIMARY KEY (user_id, minute_at),
    KEY idx_presence_minute (minute_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_staff_productivity_settings (
    setting_key    VARCHAR(40) NOT NULL,
    setting_value  VARCHAR(190) NOT NULL DEFAULT '',
    updated_at     DATETIME NULL,
    updated_by     INT NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Rider fee rules (RiderSettings) and settlements (RiderDetail) --------------
CREATE TABLE IF NOT EXISTS cdb_rider_fee_rules (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rule_key     VARCHAR(40) NOT NULL,
    label        VARCHAR(120) NOT NULL,
    rule_type    VARCHAR(20) NOT NULL DEFAULT 'per_delivery',  -- per_delivery | per_pickup | per_km | bonus | penalty
    amount       DECIMAL(12,2) NOT NULL DEFAULT 0,
    rider_pct    DECIMAL(5,2) NOT NULL DEFAULT 70,              -- rider share of the fee
    condition_json TEXT NULL,
    active       TINYINT(1) NOT NULL DEFAULT 1,
    sort_order   INT NOT NULL DEFAULT 0,
    updated_by   INT NULL,
    updated_at   DATETIME NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rule_key (rule_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_rider_settlements (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    driver_id     INT NOT NULL,
    period_start  DATE NOT NULL,
    period_end    DATE NOT NULL,
    deliveries    INT NOT NULL DEFAULT 0,
    pickups       INT NOT NULL DEFAULT 0,
    gross         DECIMAL(12,2) NOT NULL DEFAULT 0,
    rider_share   DECIMAL(12,2) NOT NULL DEFAULT 0,
    status        VARCHAR(12) NOT NULL DEFAULT 'pending',       -- pending | paid
    paid_at       DATETIME NULL,
    paid_by       INT NULL,
    note          VARCHAR(255) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_settle_driver (driver_id, period_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Rider profile columns on cdb_users ------------------------------------------
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'vehicle_type');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN vehicle_type VARCHAR(20) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'zone');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN zone VARCHAR(80) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'rider_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD COLUMN rider_status VARCHAR(12) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
-- Proof of delivery on orders (DriverApp) -------------------------------------
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'pod_photo');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN pod_photo VARCHAR(350) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'pod_receiver');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN pod_receiver VARCHAR(150) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'pod_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN pod_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'assigned_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD COLUMN assigned_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Default fee rules ------------------------------------------------------------
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'delivery_base', 'Delivery in the city', 'per_delivery', 8.00, 70, 1, 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'delivery_base');
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'pickup_base', 'Pickup from a customer', 'per_pickup', 6.00, 70, 1, 2, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'pickup_base');
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'per_km', 'Distance over 10 km (per km)', 'per_km', 0.50, 100, 1, 3, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'per_km');
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'on_time_bonus', 'On-time bonus (90%+ in a week)', 'bonus', 20.00, 100, 1, 4, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'on_time_bonus');
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'failed_attempt', 'Failed delivery attempt', 'penalty', 2.00, 100, 1, 5, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'failed_attempt');

INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'veh_motorbike', 'Motorbike', 'vehicle', 0, 60, 1, 10, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'veh_motorbike');
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'veh_van', 'Van', 'vehicle', 0, 65, 1, 11, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'veh_van');
INSERT INTO cdb_rider_fee_rules (rule_key, label, rule_type, amount, rider_pct, active, sort_order, created_at)
SELECT 'veh_car', 'Car', 'vehicle', 0, 65, 1, 12, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_rider_fee_rules WHERE rule_key = 'veh_car');

-- Permissions ------------------------------------------------------------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'view_staff_activity' AS name, 'View activity per staff member' AS descr UNION ALL
    SELECT 'dispatch_riders', 'Dispatch board: assign riders to pickups and deliveries' UNION ALL
    SELECT 'view_rider_detail', 'View rider profile, route and settlements' UNION ALL
    SELECT 'manage_rider_fees', 'Manage rider fee rules and settlements' UNION ALL
    SELECT 'manage_departments', 'Manage departments and per-user permission overrides' UNION ALL
    SELECT 'invite_staff', 'Send staff invitation e-mails'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('view_staff_activity', 'dispatch_riders', 'view_rider_detail', 'manage_rider_fees', 'manage_departments', 'invite_staff')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

-- Ledger --------------------------------------------------------------------
INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_people_staff', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_people_staff');
SELECT 'people_staff migration applied' AS result;


-- >>> migrations/2026_11_06_shipments.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: air shipments, tracking, labels and documents
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_shipments.sql
-- Every step is safe to run again (guards on information_schema).
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_sl_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tracking events: where a milestone came from (staff, import, rider, api) ---
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND COLUMN_NAME = 'source');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_courier_track ADD COLUMN source VARCHAR(40) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Status disputes raised from the tracking page --------------------------------
CREATE TABLE IF NOT EXISTS cdb_tracking_disputes (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id    INT NOT NULL,
    order_track VARCHAR(100) NOT NULL,
    reason      VARCHAR(190) NOT NULL,
    note        VARCHAR(500) NULL,
    raised_by   INT NULL,
    raised_at   DATETIME NOT NULL,
    resolved_by INT NULL,
    resolved_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_order (order_id, resolved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Label Studio options and public tracking privacy (cdb_sl_settings) --------
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
SELECT 'label_options', '{"size":"46","sender":1,"fragile":0,"phone":1,"qr":1,"contents":1,"value":1,"customs":0,"code":1,"postage":0,"care":1,"ret":0,"copies":1,"printer":"Default printer"}', NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'label_options');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
SELECT 'label_small_options', '{"use":"locker","size":"17","tag":1,"barcode":1,"code":0}', NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'label_small_options');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at)
SELECT 'tracking_public_privacy', '{"name":0,"address":0,"items":0,"expires":"30"}', NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'tracking_public_privacy');

-- Permissions: package intake (packages module) and documents hub (reports) --
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT 1, 'package_intake', 'Register packages by tracking number (Package Intake)' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions WHERE action_name = 'package_intake');
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT 5, 'view_documents', 'Documents and exports hub' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions WHERE action_name = 'view_documents');
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, a.id, 1, NOW() FROM cdb_user_roles r JOIN cdb_user_module_actions a ON a.action_name IN ('package_intake', 'view_documents')
WHERE r.role_id IN (9, 2) AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = a.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_shipments', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_shipments');
SELECT 'ok: 2026_11_06_shipments' AS result;


-- >>> migrations/2026_11_06_support_ai_loyalty.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: customer service, AI assistant and loyalty
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_support_ai_loyalty.sql
-- Every step is safe to run again (CREATE TABLE IF NOT EXISTS, WHERE NOT EXISTS,
-- guards on information_schema). Nothing is dropped or truncated.
--
-- 1. The helpdesk tables (cdb_cs_*) and the AI assistant tables (cdb_ai_*) are
--    created here so a fresh install does not rely on the lazy creation in
--    helpers/support.php / helpers/ai_assistant.php (which stays as a fallback).
--    The DDL below is a verbatim copy of those helpers.
-- 2. Loyalty, referrals and rewards (helpers/loyalty.php, loyalty_rewards.php).
-- 3. Settings seeds in cdb_sl_settings and the schema ledger.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_sl_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Customer service (copy of helpers/support.php, CDP_CS_SCHEMA 1) -----------

CREATE TABLE IF NOT EXISTS cdb_cs_settings (
    setting_key VARCHAR(64) NOT NULL, setting_value TEXT NULL, updated_by INT NULL, updated_at DATETIME NULL,
    PRIMARY KEY (setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_teams (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, description VARCHAR(255) NULL,
    assign_mode VARCHAR(20) NOT NULL DEFAULT 'manual', timezone VARCHAR(64) NULL, is_default TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_team_members (
    team_id INT NOT NULL, user_id INT NOT NULL, is_lead TINYINT(1) NOT NULL DEFAULT 0,
    capacity INT NOT NULL DEFAULT 20, available TINYINT(1) NOT NULL DEFAULT 1, last_assigned_at DATETIME NULL,
    PRIMARY KEY (team_id, user_id), KEY idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_conversations (
    id INT NOT NULL AUTO_INCREMENT, public_ref VARCHAR(20) NOT NULL, customer_id INT NULL,
    channel VARCHAR(20) NOT NULL DEFAULT 'web', subject VARCHAR(190) NULL,
    owner_state VARCHAR(20) NOT NULL DEFAULT 'ai_active', owner_seq INT NOT NULL DEFAULT 0, owner_user_id INT NULL,
    ticket_id INT NULL, language VARCHAR(12) NULL, ai_turns INT NOT NULL DEFAULT 0, handover_reason VARCHAR(255) NULL,
    handover_at DATETIME NULL, accepted_at DATETIME NULL, resolved_at DATETIME NULL, ai_outcome VARCHAR(20) NULL,
    rating TINYINT NULL, last_customer_at DATETIME NULL, last_message_at DATETIME NULL,
    customer_read_id INT NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_ref (public_ref), KEY idx_customer (customer_id, updated_at),
    KEY idx_state (owner_state, updated_at), KEY idx_ticket (ticket_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_messages (
    id INT NOT NULL AUTO_INCREMENT, conversation_id INT NULL, ticket_id INT NULL,
    author_type VARCHAR(12) NOT NULL, author_id INT NULL, visibility VARCHAR(10) NOT NULL DEFAULT 'public',
    channel VARCHAR(20) NOT NULL DEFAULT 'web', body MEDIUMTEXT NULL, attachments TEXT NULL, meta TEXT NULL,
    client_msg_id VARCHAR(64) NULL, delivery_state VARCHAR(16) NOT NULL DEFAULT 'sent', created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_conv (conversation_id, id), KEY idx_ticket (ticket_id, id),
    UNIQUE KEY uq_client (author_type, author_id, client_msg_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_tickets (
    id INT NOT NULL AUTO_INCREMENT, public_ref VARCHAR(20) NOT NULL, conversation_id INT NULL, customer_id INT NULL,
    contact_name VARCHAR(190) NULL, contact_email VARCHAR(190) NULL, contact_phone VARCHAR(40) NULL,
    subject VARCHAR(190) NOT NULL, description TEXT NULL, category VARCHAR(40) NOT NULL DEFAULT 'general',
    priority VARCHAR(10) NOT NULL DEFAULT 'normal', status VARCHAR(20) NOT NULL DEFAULT 'new',
    disposition VARCHAR(10) NOT NULL DEFAULT 'none', channel VARCHAR(20) NOT NULL DEFAULT 'web',
    language VARCHAR(12) NOT NULL DEFAULT 'en', language_source VARCHAR(10) NULL, team_id INT NULL, assignee_id INT NULL,
    is_internal TINYINT(1) NOT NULL DEFAULT 0, pending_reason VARCHAR(255) NULL, resolution_code VARCHAR(40) NULL,
    resolution_summary TEXT NULL, summary MEDIUMTEXT NULL, merged_into INT NULL, parent_id INT NULL,
    sla_policy VARCHAR(40) NULL, sla_first_due DATETIME NULL, sla_resolve_due DATETIME NULL,
    sla_paused_at DATETIME NULL, sla_paused_minutes INT NOT NULL DEFAULT 0,
    first_breached_at DATETIME NULL, resolve_breached_at DATETIME NULL, sla_warned TINYINT(1) NOT NULL DEFAULT 0,
    first_response_at DATETIME NULL, human_first_response_at DATETIME NULL, resolved_at DATETIME NULL, closed_at DATETIME NULL,
    reopen_count INT NOT NULL DEFAULT 0, csat_score TINYINT NULL, csat_comment TEXT NULL, csat_at DATETIME NULL,
    last_customer_at DATETIME NULL, last_activity_at DATETIME NOT NULL, ack_sent TINYINT(1) NOT NULL DEFAULT 0,
    version INT NOT NULL DEFAULT 1, created_by INT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_ref (public_ref), KEY idx_customer (customer_id, status),
    KEY idx_queue (disposition, status, assignee_id, last_activity_at), KEY idx_team (team_id, status),
    KEY idx_created (created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_ticket_tags (
    ticket_id INT NOT NULL, tag VARCHAR(40) NOT NULL, PRIMARY KEY (ticket_id, tag), KEY idx_tag (tag)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_followers (
    ticket_id INT NOT NULL, user_id INT NOT NULL, PRIMARY KEY (ticket_id, user_id), KEY idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_links (
    id INT NOT NULL AUTO_INCREMENT, ticket_id INT NOT NULL, entity_type VARCHAR(20) NOT NULL, entity_id INT NOT NULL,
    entity_ref VARCHAR(80) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_link (ticket_id, entity_type, entity_id), KEY idx_entity (entity_type, entity_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_tasks (
    id INT NOT NULL AUTO_INCREMENT, ticket_id INT NULL, title VARCHAR(255) NOT NULL, due_at DATETIME NULL,
    assignee_id INT NULL, done_at DATETIME NULL, done_by INT NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ticket (ticket_id), KEY idx_assignee (assignee_id, done_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_events (
    id BIGINT NOT NULL AUTO_INCREMENT, ticket_id INT NULL, conversation_id INT NULL, event_type VARCHAR(40) NOT NULL,
    actor_type VARCHAR(12) NOT NULL DEFAULT 'system', actor_id INT NULL, data TEXT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ticket (ticket_id, id), KEY idx_conv (conversation_id, id), KEY idx_type (event_type, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_rules (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(160) NOT NULL, kind VARCHAR(12) NOT NULL DEFAULT 'automation',
    trigger_event VARCHAR(40) NOT NULL, match_mode VARCHAR(4) NOT NULL DEFAULT 'all', conditions TEXT NULL, actions TEXT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'draft', sort_order INT NOT NULL DEFAULT 100, stop_processing TINYINT(1) NOT NULL DEFAULT 0,
    max_per_ticket INT NOT NULL DEFAULT 1, version INT NOT NULL DEFAULT 1, run_count INT NOT NULL DEFAULT 0,
    fail_count INT NOT NULL DEFAULT 0, last_run_at DATETIME NULL, template_key VARCHAR(40) NULL,
    created_by INT NULL, updated_by INT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_trigger (status, trigger_event, sort_order)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_rule_versions (
    id INT NOT NULL AUTO_INCREMENT, rule_id INT NOT NULL, version INT NOT NULL, snapshot TEXT NOT NULL,
    saved_by INT NULL, saved_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_rule (rule_id, version)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_rule_runs (
    id BIGINT NOT NULL AUTO_INCREMENT, rule_id INT NOT NULL, rule_version INT NOT NULL DEFAULT 1, ticket_id INT NULL,
    event VARCHAR(40) NOT NULL, dedupe_key VARCHAR(120) NULL, outcome VARCHAR(12) NOT NULL, steps TEXT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_rule (rule_id, id), UNIQUE KEY uq_dedupe (rule_id, dedupe_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_canned (
    id INT NOT NULL AUTO_INCREMENT, title VARCHAR(160) NOT NULL, body TEXT NOT NULL, shortcut VARCHAR(40) NULL,
    shared TINYINT(1) NOT NULL DEFAULT 1, created_by INT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_kb (
    id INT NOT NULL AUTO_INCREMENT, title VARCHAR(190) NOT NULL, body MEDIUMTEXT NOT NULL, category VARCHAR(60) NULL,
    audience VARCHAR(10) NOT NULL DEFAULT 'customer', status VARCHAR(12) NOT NULL DEFAULT 'draft', version INT NOT NULL DEFAULT 1,
    owner_id INT NULL, approved_by INT NULL, approved_at DATETIME NULL, review_at DATE NULL, source_ticket_id INT NULL,
    helpful INT NOT NULL DEFAULT 0, not_helpful INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_status (status, audience)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_views (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, name VARCHAR(80) NOT NULL, filters TEXT NOT NULL,
    shared TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL, PRIMARY KEY (id), KEY idx_user (user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_presence (
    ticket_id INT NOT NULL, user_id INT NOT NULL, seen_at DATETIME NOT NULL, typing_at DATETIME NULL,
    PRIMARY KEY (ticket_id, user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_ai_runs (
    id BIGINT NOT NULL AUTO_INCREMENT, conversation_id INT NULL, ticket_id INT NULL, kind VARCHAR(20) NOT NULL,
    provider VARCHAR(20) NULL, model VARCHAR(120) NULL, prompt_version VARCHAR(20) NULL, tokens_in INT NULL, tokens_out INT NULL,
    latency_ms INT NULL, tools TEXT NULL, outcome VARCHAR(30) NOT NULL, detail VARCHAR(255) NULL, user_id INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_kind (kind, created_at), KEY idx_conv (conversation_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_proposals (
    id INT NOT NULL AUTO_INCREMENT, ticket_id INT NOT NULL, kind VARCHAR(30) NOT NULL, details TEXT NOT NULL,
    payload_hash CHAR(64) NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'pending', requested_by_type VARCHAR(12) NOT NULL,
    requested_by INT NULL, decided_by INT NULL, decided_at DATETIME NULL, decision_note TEXT NULL, ticket_version INT NULL,
    expires_at DATETIME NOT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ticket (ticket_id, status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_files (
    id INT NOT NULL AUTO_INCREMENT, token CHAR(32) NOT NULL, uploaded_by INT NOT NULL, stored_name VARCHAR(80) NOT NULL,
    original_name VARCHAR(190) NOT NULL, mime VARCHAR(80) NOT NULL, size_bytes INT NOT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_token (token), KEY idx_user (uploaded_by)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_cs_outbox (
    id BIGINT NOT NULL AUTO_INCREMENT, ticket_id INT NULL, user_id INT NOT NULL, kind VARCHAR(20) NOT NULL,
    channel VARCHAR(12) NOT NULL, subject VARCHAR(190) NULL, body TEXT NOT NULL, dedupe_key VARCHAR(160) NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'queued', attempts INT NOT NULL DEFAULT 0, send_after DATETIME NOT NULL,
    last_error VARCHAR(255) NULL, sent_at DATETIME NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_dedupe (dedupe_key), KEY idx_due (status, send_after), KEY idx_ticket (ticket_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- First-run seeds the helper would otherwise write on first use
INSERT INTO cdb_cs_teams (name, description, assign_mode, is_default, active, created_at)
SELECT 'Customer Support', 'Default team: receives every case no rule routes elsewhere. Add members on Channels & Teams.', 'least_loaded', 1, 1, NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_teams);
INSERT INTO cdb_cs_settings (setting_key, setting_value, updated_at) SELECT 'seeded', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_settings WHERE setting_key = 'seeded');
INSERT INTO cdb_cs_settings (setting_key, setting_value, updated_at) SELECT 'schema_version', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_settings WHERE setting_key = 'schema_version');

-- AI assistant (copy of helpers/ai_assistant.php) ----------------------------

CREATE TABLE IF NOT EXISTS cdb_ai_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_ai_conversations (
    id          INT NOT NULL AUTO_INCREMENT,
    user_id     INT NOT NULL,
    title       VARCHAR(190) NOT NULL DEFAULT 'New chat',
    created_at  DATETIME NOT NULL,
    updated_at  DATETIME NOT NULL,
    is_deleted  TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_user (user_id, is_deleted, updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_ai_messages (
    id              INT NOT NULL AUTO_INCREMENT,
    conversation_id INT NOT NULL,
    role            VARCHAR(16) NOT NULL,
    content         MEDIUMTEXT NULL,
    tools           TEXT NULL,
    provider        VARCHAR(20) NULL,
    model           VARCHAR(120) NULL,
    tokens_in       INT NULL,
    tokens_out      INT NULL,
    created_at      DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_conv (conversation_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_ai_questions (
    id          INT NOT NULL AUTO_INCREMENT,
    user_id     INT NOT NULL,
    role_id     INT NULL,
    role_name   VARCHAR(100) NULL,
    question    TEXT NOT NULL,
    tools_used  VARCHAR(500) NULL,
    outcome     VARCHAR(20) NOT NULL DEFAULT 'answered',
    created_at  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_ai_knowledge (
    id          INT NOT NULL AUTO_INCREMENT,
    note        TEXT NOT NULL,
    source      VARCHAR(20) NOT NULL DEFAULT 'admin',
    active      TINYINT(1) NOT NULL DEFAULT 1,
    created_by  INT NULL,
    created_at  DATETIME NOT NULL,
    PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_ai_page_ideas (
    id                INT NOT NULL AUTO_INCREMENT,
    title             VARCHAR(190) NOT NULL,
    purpose           TEXT NULL,
    audience          VARCHAR(190) NULL,
    data_needed       TEXT NULL,
    rationale         TEXT NULL,
    example_questions TEXT NULL,
    source            VARCHAR(20) NOT NULL DEFAULT 'chat',
    status            VARCHAR(20) NOT NULL DEFAULT 'new',
    votes             INT NOT NULL DEFAULT 1,
    created_by        INT NULL,
    created_at        DATETIME NOT NULL,
    updated_at        DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- Loyalty, referrals and rewards ---------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_loyalty_accounts (
    user_id         INT NOT NULL,
    referral_code   VARCHAR(24) NOT NULL,
    points_balance  INT NOT NULL DEFAULT 0,
    lifetime_points INT NOT NULL DEFAULT 0,
    tier            VARCHAR(12) NOT NULL DEFAULT 'standard',
    referred_by     INT NULL,
    created_at      DATETIME NOT NULL,
    updated_at      DATETIME NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_code (referral_code),
    KEY idx_tier (tier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_loyalty_events (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT NOT NULL,
    kind          VARCHAR(16) NOT NULL,            -- earn | redeem | adjust | referral | expire
    points        INT NOT NULL,                    -- signed
    entity_type   VARCHAR(20) NULL,                -- shipment | package | referral | reward
    entity_id     INT NULL,
    note          VARCHAR(190) NULL,
    created_by    INT NULL,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_once (kind, entity_type, entity_id, user_id),
    KEY idx_user (user_id, id),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_referrals (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    referrer_id   INT NOT NULL,
    referee_id    INT NOT NULL,
    code          VARCHAR(24) NOT NULL,
    status        VARCHAR(12) NOT NULL DEFAULT 'signed_up',  -- signed_up | shipped | rewarded
    channel       VARCHAR(20) NULL,
    rewarded_at   DATETIME NULL,
    created_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_referee (referee_id),
    KEY idx_referrer (referrer_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_rewards (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code          VARCHAR(40) NOT NULL,
    title         VARCHAR(160) NOT NULL,
    kind          VARCHAR(12) NOT NULL DEFAULT 'coupon',    -- coupon | voucher | birthday
    value_type    VARCHAR(8) NOT NULL DEFAULT 'amount',     -- amount | percent
    value_amount  DECIMAL(12,2) NOT NULL DEFAULT 0,
    points_cost   INT NOT NULL DEFAULT 0,                   -- 0 = not redeemable with points
    max_uses      INT NOT NULL DEFAULT 0,                   -- 0 = unlimited
    used_count    INT NOT NULL DEFAULT 0,
    active        TINYINT(1) NOT NULL DEFAULT 1,
    starts_at     DATE NULL,
    ends_at       DATE NULL,
    created_by    INT NULL,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_code (code),
    KEY idx_active (active, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loyalty rules (read by helpers/loyalty.php; edited on loyalty_rewards.php)
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_enabled', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_enabled');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_points_air', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_points_air');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_points_sea', '0.5', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_points_sea');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_redeem_points', '100', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_redeem_points');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_redeem_value', '10', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_redeem_value');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_tier_silver', '1000', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_tier_silver');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'loyalty_tier_gold', '3000', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'loyalty_tier_gold');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'referral_enabled', '1', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'referral_enabled');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'referral_friend_reward', '20 off the first air shipment', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'referral_friend_reward');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'referral_referrer_points', '200', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'referral_referrer_points');

-- Permission: manage_loyalty is created by 2026_11_06_legacy_drift.sql (not duplicated here).

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_support_ai_loyalty', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_support_ai_loyalty');
SELECT 'ok: 2026_11_06_support_ai_loyalty' AS result;


-- >>> migrations/2026_11_06_warehouse_packages.sql
-- =============================================================================
-- 2026-11-06  Swift Lane UI: sea packages, pre-alerts, pickups, consolidations
--             and the warehouse (SeaPackages … LockerSearch artboards)
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_06_warehouse_packages.sql
-- Every step is safe to run again (guards on information_schema).
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pickup codes (helpers/pickup_code.php creates these lazily; the new
-- Warehouse pages read them on every load, so they exist up front) ----------
CREATE TABLE IF NOT EXISTS cdb_pickup_codes (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(10)   NOT NULL,
    module       VARCHAR(8)    NOT NULL,
    owner_id     INT           NOT NULL,
    trackings    VARCHAR(2000) NOT NULL DEFAULT '',
    context      VARCHAR(40)   NOT NULL DEFAULT '',
    status       VARCHAR(12)   NOT NULL DEFAULT 'active',
    attempts     INT           NOT NULL DEFAULT 0,
    channels     VARCHAR(255)  NOT NULL DEFAULT '',
    created_by   INT           NULL,
    created_at   DATETIME      NOT NULL,
    expires_at   DATETIME      NOT NULL,
    last_sent_at DATETIME      NULL,
    verified_by  INT           NULL,
    verified_at  DATETIME      NULL,
    PRIMARY KEY (id),
    KEY idx_owner (owner_id),
    KEY idx_status (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS cdb_pickup_code_items (
    code_id     INT UNSIGNED NOT NULL,
    module      VARCHAR(8)   NOT NULL,
    order_id    INT          NOT NULL,
    used_at     DATETIME     NULL,
    used_by     INT          NULL,
    PRIMARY KEY (code_id, order_id),
    KEY idx_pkg (module, order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pickup_codes' AND COLUMN_NAME = 'last_sent_at');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_pickup_codes ADD COLUMN last_sent_at DATETIME NULL AFTER expires_at', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Warehouse bays: where a parcel sits while it waits (Warehouse, HandOut) ----
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'warehouse_bay');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_add_order ADD COLUMN warehouse_bay VARCHAR(12) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'warehouse_bay');
SET @sql := IF(@has_col = 0, 'ALTER TABLE cdb_customers_packages ADD COLUMN warehouse_bay VARCHAR(12) NULL', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Warehouse scans: the "Recent scans" feed and the receive / move-bay log ----
CREATE TABLE IF NOT EXISTS cdb_warehouse_scans (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    module      VARCHAR(8)   NOT NULL DEFAULT 'air',
    order_id    INT          NOT NULL,
    tracking    VARCHAR(120) NOT NULL DEFAULT '',
    action      VARCHAR(20)  NOT NULL DEFAULT 'receive',
    bay         VARCHAR(12)  NULL,
    note        VARCHAR(255) NULL,
    user_id     INT          NULL,
    created_at  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    KEY idx_created (created_at),
    KEY idx_pkg (module, order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Settings the warehouse pages read (bay capacity) ---------------------------
CREATE TABLE IF NOT EXISTS cdb_sl_settings (
    setting_key   VARCHAR(64) NOT NULL,
    setting_value TEXT NULL,
    updated_by    INT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'warehouse_bays', '50', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'warehouse_bays');
INSERT INTO cdb_sl_settings (setting_key, setting_value, updated_at) SELECT 'warehouse_bay_prefix', 'B-', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_sl_settings WHERE setting_key = 'warehouse_bay_prefix');

-- Permissions the new pages check -------------------------------------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'view_warehouse_pickups' AS name, 'Warehouse: handed-out history' AS descr UNION ALL
    SELECT 'warehouse_receive', 'Warehouse: receive parcels and move bays' UNION ALL
    SELECT 'warehouse_view', 'View the warehouse' UNION ALL
    SELECT 'view_warehouse_delivery', 'Warehouse delivery and hand out' UNION ALL
    SELECT 'warehouse_deliver_package', 'Hand out a package' UNION ALL
    SELECT 'warehouse_deliver_user', 'Hand out all packages of a customer' UNION ALL
    SELECT 'warehouse_undo_delivery', 'Undo a warehouse delivery' UNION ALL
    SELECT 'view_pickup_aging', 'View pickup aging'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('view_warehouse_pickups', 'warehouse_receive', 'warehouse_view', 'view_warehouse_delivery', 'warehouse_deliver_package', 'warehouse_deliver_user', 'warehouse_undo_delivery', 'view_pickup_aging')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_06_warehouse_packages', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_06_warehouse_packages');
SELECT 'ok: 2026_11_06_warehouse_packages' AS result;


-- >>> migrations/2026_11_08_support_rule_templates.sql
-- Support > Automate: 20 ready-made rules for Swift Lane, installed as DRAFTS.
-- Nothing runs until an admin reviews and publishes each rule. Safe to re-run.

INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'SLA nearly missed: tell the leads', 'automation', 'sla.warning', 'all', '[]', '[{"type":"notify_leads","value":"SLA deadline is near"},{"type":"add_tag","value":"sla-risk"}]', 'draft', 100, 0, 1, 1, 0, 0, 'sla_escalate', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'sla_escalate');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Billing questions go to Billing', 'automation', 'ticket.created', 'any', '[{"field":"category","op":"is","value":"billing"},{"field":"message","op":"contains","value":"invoice"},{"field":"message","op":"contains","value":"payment"}]', '[{"type":"set_category","value":"billing"},{"type":"add_tag","value":"billing"}]', 'draft', 100, 0, 1, 1, 0, 0, 'billing_route', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'billing_route');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Missing warehouse reference', 'automation', 'ticket.created', 'any', '[{"field":"category","op":"is","value":"warehouse"},{"field":"message","op":"contains","value":"delivered but"}]', '[{"type":"set_category","value":"warehouse"},{"type":"add_tag","value":"warehouse-check"},{"type":"create_task","value":"Check warehouse receipt against carrier tracking | 24"}]', 'draft', 100, 0, 1, 1, 0, 0, 'warehouse_missing_ref', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'warehouse_missing_ref');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Lost or damaged: high priority', 'automation', 'ticket.created', 'any', '[{"field":"category","op":"is","value":"claim"},{"field":"message","op":"contains","value":"damaged"},{"field":"message","op":"contains","value":"lost"}]', '[{"type":"set_priority","value":"high"},{"type":"add_tag","value":"claim"}]', 'draft', 100, 0, 1, 1, 0, 0, 'claims_priority', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'claims_priority');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Human requested: assign and summarise once', 'automation', 'handover.requested', 'all', '[{"field":"assignee","op":"is","value":"none"}]', '[{"type":"auto_assign","value":"least_loaded"},{"type":"ai_summarize","value":""}]', 'draft', 100, 0, 1, 1, 0, 0, 'handover_route', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'handover_route');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Detect language and suggest tags', 'automation', 'ticket.created', 'all', '[]', '[{"type":"ai_classify","value":""}]', 'draft', 100, 0, 1, 1, 0, 0, 'classify_new', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'classify_new');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'One reminder after 48h without a reply', 'automation', 'schedule.no_reply', 'all', '[{"field":"status","op":"is","value":"pending_customer"},{"field":"hours_since_customer","op":"gt","value":"48"}]', '[{"type":"reply_canned","value":""}]', 'draft', 100, 0, 1, 1, 0, 0, 'no_reply_reminder', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'no_reply_reminder');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Poor rating: supervisor follow-up', 'automation', 'csat.poor', 'all', '[]', '[{"type":"notify_leads","value":"Customer rated support poorly"},{"type":"create_task","value":"Service recovery call | 24"}]', 'draft', 100, 0, 1, 1, 0, 0, 'poor_csat', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'poor_csat');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Where is my parcel: shipment desk', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"where is my"},{"field":"message","op":"contains","value":"tracking"},{"field":"message","op":"contains","value":"not moved"}]', '[{"type":"set_category","value":"shipment"},{"type":"add_tag","value":"tracking"},{"type":"auto_assign","value":"least_loaded"}]', 'draft', 100, 0, 1, 1, 0, 0, 'tracking_question', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'tracking_question');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Charged twice: urgent billing check', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"charged twice"},{"field":"message","op":"contains","value":"double charge"},{"field":"message","op":"contains","value":"refund"}]', '[{"type":"set_category","value":"billing"},{"type":"set_priority","value":"urgent"},{"type":"add_tag","value":"refund-check"},{"type":"create_task","value":"Check payment gateway and Financial Sheet for duplicate payment | 4"}]', 'draft', 100, 0, 1, 1, 0, 0, 'double_charge', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'double_charge');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Pickup requests go to dispatch', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"pickup"},{"field":"message","op":"contains","value":"pick up"},{"field":"message","op":"contains","value":"collect"}]', '[{"type":"set_category","value":"delivery"},{"type":"add_tag","value":"pickup"},{"type":"create_task","value":"Schedule the pickup and confirm a time with the customer | 8"}]', 'draft', 100, 0, 1, 1, 0, 0, 'pickup_request', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'pickup_request');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Wrong delivery address: hold and confirm', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"wrong address"},{"field":"message","op":"contains","value":"change address"},{"field":"message","op":"contains","value":"deliver to"}]', '[{"type":"set_category","value":"delivery"},{"type":"set_priority","value":"high"},{"type":"add_tag","value":"address-change"},{"type":"add_note","value":"Confirm the new address with the customer before the rider leaves."}]', 'draft', 100, 0, 1, 1, 0, 0, 'wrong_address', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'wrong_address');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Customs and duty questions', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"customs"},{"field":"message","op":"contains","value":"duty"},{"field":"message","op":"contains","value":"clearance"}]', '[{"type":"set_category","value":"shipment"},{"type":"add_tag","value":"customs"}]', 'draft', 100, 0, 1, 1, 0, 0, 'customs_duty', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'customs_duty');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'US / UK mailbox address help', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"mailbox"},{"field":"message","op":"contains","value":"shipping address"},{"field":"message","op":"contains","value":"locker"}]', '[{"type":"set_category","value":"account"},{"type":"add_tag","value":"mailbox"},{"type":"reply_canned","value":""}]', 'draft', 100, 0, 1, 1, 0, 0, 'mailbox_address', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'mailbox_address');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Login, OTP or password trouble', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"password"},{"field":"message","op":"contains","value":"otp"},{"field":"message","op":"contains","value":"cannot log"}]', '[{"type":"set_category","value":"technical"},{"type":"add_tag","value":"login"}]', 'draft', 100, 0, 1, 1, 0, 0, 'login_problem', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'login_problem');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Business and bulk shippers: priority', 'automation', 'ticket.created', 'any', '[{"field":"category","op":"is","value":"business"},{"field":"message","op":"contains","value":"bulk"},{"field":"message","op":"contains","value":"container"}]', '[{"type":"set_category","value":"business"},{"type":"set_priority","value":"high"},{"type":"notify_leads","value":"New business / bulk enquiry"}]', 'draft', 100, 0, 1, 1, 0, 0, 'business_account', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'business_account');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Weekend message: set expectations', 'automation', 'ticket.created', 'all', '[{"field":"business_hours","op":"is","value":"no"},{"field":"channel","op":"any_of","value":"web,portal,whatsapp,email"}]', '[{"type":"reply_canned","value":""},{"type":"add_tag","value":"after-hours"}]', 'draft', 100, 0, 1, 1, 0, 0, 'after_hours', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'after_hours');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Reopened twice: escalate to leads', 'automation', 'ticket.reopened', 'all', '[{"field":"reopen_count","op":"gt","value":"1"}]', '[{"type":"set_priority","value":"high"},{"type":"notify_leads","value":"Ticket reopened more than once"},{"type":"ai_summarize","value":""}]', 'draft', 100, 0, 1, 1, 0, 0, 'reopened_escalate', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'reopened_escalate');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'SLA missed: urgent and tagged', 'automation', 'sla.breached', 'all', '[]', '[{"type":"set_priority","value":"urgent"},{"type":"add_tag","value":"sla-breached"},{"type":"notify_leads","value":"SLA deadline missed"}]', 'draft', 100, 0, 1, 1, 0, 0, 'sla_breached', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'sla_breached');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Close after 7 days without a reply', 'automation', 'schedule.no_reply', 'all', '[{"field":"status","op":"is","value":"pending_customer"},{"field":"hours_since_customer","op":"gt","value":"168"}]', '[{"type":"add_note","value":"Closed automatically: no customer reply for 7 days."},{"type":"set_status","value":"resolved"}]', 'draft', 100, 0, 1, 1, 0, 0, 'auto_close_stale', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'auto_close_stale');

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_08_support_rule_templates', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_08_support_rule_templates');
SELECT 'ok: 2026_11_08_support_rule_templates' AS result;


-- >>> migrations/2026_11_11_courier_delivery.sql
-- Customer-approved last-mile deliveries. Additive and re-runnable.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_delivery_config (
 id INT NOT NULL PRIMARY KEY, config_json LONGTEXT NOT NULL, revision INT NOT NULL DEFAULT 1,
 updated_by INT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_delivery_config VALUES (1,'{"enabled":false}',1,NULL,NOW());
CREATE TABLE IF NOT EXISTS cdb_delivery_zone_rules (
 zone_id INT UNSIGNED NOT NULL PRIMARY KEY, priority INT NOT NULL DEFAULT 100,
 polygon_json TEXT NULL, centre_lat DECIMAL(10,7) NULL, centre_lng DECIMAL(10,7) NULL,
 radius_km DECIMAL(10,2) NULL, agency_id INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_delivery_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 customer_id INT NOT NULL, agency_id INT NOT NULL DEFAULT 0, module VARCHAR(8) NOT NULL,
 parcel_json TEXT NOT NULL, address VARCHAR(700) NOT NULL, place_id VARCHAR(255) NOT NULL,
 lat DECIMAL(10,7) NOT NULL, lng DECIMAL(10,7) NOT NULL,
 origin_json TEXT NOT NULL, distance_m INT UNSIGNED NOT NULL,
 zone_id INT UNSIGNED NULL, pricing_mode VARCHAR(20) NOT NULL, currency CHAR(3) NOT NULL,
 amount_cents BIGINT UNSIGNED NOT NULL, rider_cents BIGINT UNSIGNED NOT NULL,
 breakdown_json TEXT NOT NULL, config_revision INT NOT NULL,
 state VARCHAR(20) NOT NULL DEFAULT 'quoted', driver_id INT NULL,
 contact_name VARCHAR(150) NOT NULL, contact_phone VARCHAR(40) NOT NULL, instructions VARCHAR(500) NOT NULL DEFAULT '',
 expires_at DATETIME NOT NULL, approved_at DATETIME NULL, assigned_at DATETIME NULL,
 receiver_name VARCHAR(150) NULL, proof_photo VARCHAR(300) NULL,
 fee_collected TINYINT NOT NULL DEFAULT 0, completed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY delivery_customer (customer_id,created_at), KEY delivery_driver (driver_id,state), KEY delivery_queue (state,agency_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_delivery_items (
 request_id BIGINT UNSIGNED NOT NULL, module VARCHAR(8) NOT NULL, order_id INT NOT NULL,
 tracking VARCHAR(400) NOT NULL, PRIMARY KEY(request_id,module,order_id), KEY delivery_parcel(module,order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- A single active delivery per parcel, enforced even during concurrent approvals.
CREATE TABLE IF NOT EXISTS cdb_delivery_claims (
 module VARCHAR(8) NOT NULL, order_id INT NOT NULL, request_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(module,order_id), KEY delivery_claim(request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_delivery_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, request_id BIGINT UNSIGNED NOT NULL,
 actor_id INT NOT NULL, state VARCHAR(20) NOT NULL, note VARCHAR(700) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY delivery_event(request_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Durable notifications are sent by the CLI worker, never inside a business transaction.
CREATE TABLE IF NOT EXISTS cdb_delivery_outbox (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, event_key VARCHAR(190) NOT NULL,
 recipient_id INT NOT NULL, subject VARCHAR(200) NOT NULL, message TEXT NOT NULL,
 state VARCHAR(20) NOT NULL DEFAULT 'pending', attempts INT NOT NULL DEFAULT 0,
 available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, locked_at DATETIME NULL,
 result_json TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY delivery_message(event_key,recipient_id), KEY delivery_outbox(state,available_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_schema_migrations(name,applied_at) VALUES ('2026_11_11_courier_delivery',NOW());
SELECT 'ok: 2026_11_11_courier_delivery' AS result;


-- >>> migrations/2026_11_21_login_attempts.sql
-- Failed sign-in log used by User::cdp_loginThrottled() (web and API login
-- brute-force protection). lib/User.php also creates it on demand; this file
-- makes the table part of the normal migration run. Idempotent.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_login_attempts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(190) NOT NULL,
 ip VARCHAR(45) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL,
 KEY idx_login_attempt_user (username, created_at),
 KEY idx_login_attempt_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_schema_migrations(name,applied_at) VALUES ('2026_11_21_login_attempts',NOW());
SELECT 'ok: 2026_11_21_login_attempts' AS result;


-- >>> migrations/2026_11_21_tracking_perf_indexes.sql
-- Read-path indexes for the Overview, Live Tracking console, public tracking and
-- the nav badges. cdb_courier_track is looked up by tracking code
-- (sl_trackHistory, the track console, cdp_getTrackEvents, portal) and had no key
-- on order_track, so every lookup was a full scan of the event log.
-- cdb_customers_packages status counts (nav badges, overview) had no key led by
-- status_courier. Additive and re-runnable.
SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND INDEX_NAME = 'idx_track_code');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_courier_track ADD KEY idx_track_code (order_track, t_date)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND INDEX_NAME = 'idx_pkg_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD KEY idx_pkg_status (status_courier)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_21_tracking_perf_indexes', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_21_tracking_perf_indexes');
SELECT 'ok: 2026_11_21_tracking_perf_indexes' AS result;


-- >>> migrations/2026_11_21_warehouse_handover_log.sql
-- Warehouse menu: hand-out log, manager skip of the pickup code, pre-alerts marked received. Additive and re-runnable.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_warehouse_handovers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    module VARCHAR(4) NOT NULL, order_id INT NOT NULL, tracking VARCHAR(80) NOT NULL DEFAULT '',
    sender_id INT NOT NULL DEFAULT 0, status_courier INT NOT NULL DEFAULT 15, handed_by INT NOT NULL DEFAULT 0,
    code_method VARCHAR(12) NOT NULL DEFAULT 'code', skip_reason VARCHAR(255) NULL,
    paid TINYINT(1) NOT NULL DEFAULT 0, weight DECIMAL(12,2) NOT NULL DEFAULT 0, amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    agency INT NOT NULL DEFAULT 0, source VARCHAR(24) NOT NULL DEFAULT 'handout', created_at DATETIME NOT NULL,
    KEY idx_wh_created (created_at), KEY idx_wh_by (handed_by, created_at), KEY idx_wh_pkg (module, order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Backfill past warehouse hand-overs once (only while the log is empty).
SET @empty := (SELECT COUNT(*) = 0 FROM cdb_warehouse_handovers);
INSERT INTO cdb_warehouse_handovers (module, order_id, tracking, sender_id, status_courier, handed_by, code_method, paid, weight, amount, agency, source, created_at)
SELECT 'air', a.order_id, t.order_track, a.sender_id, t.status_courier, COALESCE(t.user_id, 0), 'legacy', a.status_invoice IN (1,19), COALESCE(a.total_weight, 0), COALESCE(a.total_order, 0), COALESCE(a.agency, 0), 'backfill', t.t_date
FROM cdb_courier_track t JOIN cdb_add_order a ON CONCAT(a.order_prefix, a.order_no) = t.order_track
WHERE @empty AND t.status_courier IN (8,15) AND (t.comments LIKE '%(Warehouse)%' OR t.comments LIKE '%via Warehouse Delivery%');
INSERT INTO cdb_warehouse_handovers (module, order_id, tracking, sender_id, status_courier, handed_by, code_method, paid, weight, amount, agency, source, created_at)
SELECT 'sea', p.order_id, t.order_track, p.sender_id, t.status_courier, COALESCE(t.user_id, 0), 'legacy', p.status_invoice IN (1,19), COALESCE(p.total_weight, 0), COALESCE(p.total_order, 0), COALESCE(p.agency, 0), 'backfill', t.t_date
FROM cdb_courier_track t JOIN cdb_customers_packages p ON CONCAT(p.order_prefix, p.order_no) = t.order_track
LEFT JOIN cdb_add_order a ON CONCAT(a.order_prefix, a.order_no) = t.order_track
WHERE @empty AND a.order_id IS NULL AND t.status_courier IN (8,15) AND (t.comments LIKE '%(Warehouse)%' OR t.comments LIKE '%via Warehouse Delivery%');

-- Pre-alert: when and by whom the parcel was keyed in, and the shipment / package it became.
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'received_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN received_at DATETIME NULL, ADD COLUMN received_by INT NULL, ADD COLUMN received_module VARCHAR(4) NULL, ADD COLUMN received_order_id INT NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Permissions -----------------------------------------------------------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'warehouse_skip_pickup_code' AS name, 'Warehouse: hand over without the pickup code (managers)' AS descr UNION ALL
    SELECT 'view_handover_log', 'Warehouse: hand-out log and staff statistics'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('warehouse_skip_pickup_code', 'view_handover_log')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_21_warehouse_handover_log', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_21_warehouse_handover_log');
SELECT 'ok: 2026_11_21_warehouse_handover_log' AS result;


-- >>> migrations/2026_11_22_payment_reference_unique.sql
-- One gateway (non-cash) payment reference may be booked in cdb_fs_payments only
-- once. The app checks for an existing row before inserting (fs_reference_taken),
-- but two concurrent Record Payment / Clear Debt / checkout completions could both
-- pass that check and book the same Paystack/Hubtel payment twice. This unique key
-- makes the database refuse the second insert; the app reports it as
-- 'duplicate_reference'.
--
-- ref_online_key is the reference for online modes and NULL for cash (cash receipt
-- numbers may legitimately repeat; NULLs never collide in a unique key). It uses the
-- table's case-insensitive collation, so references differing only in letter case
-- or trailing spaces count as the same payment.
--
-- If the ledger ALREADY holds duplicate online references, the unique key is not
-- added (it would fail); the last SELECT lists them. Reconcile those rows (e.g. move
-- the reference of the wrong duplicate into its note), then re-run this file.
-- Additive and re-runnable.
SET NAMES utf8mb4;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_fs_payments');

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_fs_payments' AND COLUMN_NAME = 'ref_online_key');
SET @sql := IF(@t = 1 AND @c = 0,
    'ALTER TABLE cdb_fs_payments ADD COLUMN ref_online_key VARCHAR(190) GENERATED ALWAYS AS (IF(mode = ''cash'' OR reference = '''', NULL, reference)) STORED',
    'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @dups := IF(@t = 1, (SELECT COUNT(*) FROM (
    SELECT ref_online_key FROM cdb_fs_payments WHERE ref_online_key IS NOT NULL
    GROUP BY ref_online_key HAVING COUNT(*) > 1) d), 0);
SET @i := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_fs_payments' AND INDEX_NAME = 'uq_fs_ref_online');
SET @sql := IF(@t = 1 AND @i = 0 AND @dups = 0,
    'ALTER TABLE cdb_fs_payments ADD UNIQUE KEY uq_fs_ref_online (ref_online_key)',
    'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Only mark the migration applied once the key really exists.
SET @i := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_fs_payments' AND INDEX_NAME = 'uq_fs_ref_online');
INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_22_payment_reference_unique', NOW() FROM DUAL WHERE @i > 0 AND NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_22_payment_reference_unique');

SET @sql := IF(@t = 1 AND @i = 0,
    'SELECT ref_online_key AS duplicate_reference, COUNT(*) AS rows_booked, GROUP_CONCAT(id ORDER BY id) AS payment_ids FROM cdb_fs_payments WHERE ref_online_key IS NOT NULL GROUP BY ref_online_key HAVING COUNT(*) > 1',
    'SELECT IF(@t = 1, ''ok: 2026_11_22_payment_reference_unique'', ''skipped: cdb_fs_payments not installed yet'') AS result');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;


-- >>> migrations/2026_11_23_consolidation_file_kind.sql
-- Consolidation attachments in cdb_order_files record WHICH consolidation table owns them.
-- order_id holds a consolidate_id of either cdb_consolidate (air) or cdb_consolidate_packages
-- (sea), and the two tables' ids collide. Every consolidation file used to be stored with
-- is_consolidate = 1, so air #N's attachments showed on sea #N (and vice versa) and the
-- delete endpoints could not tell which agency a file belonged to.
--
-- From now on: is_consolidate = 0 shipment file, 1 = air consolidation, 2 = sea consolidation.
-- Backfill: a 1-row whose order_id exists ONLY in cdb_consolidate_packages is a sea file -> 2.
-- Rows whose id exists in both tables (or in neither) are ambiguous and stay 1; the app
-- treats those fail-closed (see ajax/consolidate*/consolidate_files_uploads_delete_ajax.php).
-- The index serves the per-consolidation file lists. Additive and re-runnable.
SET NAMES utf8mb4;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('cdb_order_files', 'cdb_consolidate', 'cdb_consolidate_packages'));

SET @sql := IF(@t = 3,
    'UPDATE cdb_order_files f SET f.is_consolidate = 2 WHERE f.is_consolidate = 1 AND EXISTS (SELECT 1 FROM cdb_consolidate_packages p WHERE p.consolidate_id = f.order_id) AND NOT EXISTS (SELECT 1 FROM cdb_consolidate c WHERE c.consolidate_id = f.order_id)',
    'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @f := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_order_files');
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_order_files' AND INDEX_NAME = 'idx_order_files_order');
SET @sql := IF(@f = 1 AND @c = 0, 'ALTER TABLE cdb_order_files ADD KEY idx_order_files_order (order_id, is_consolidate)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_23_consolidation_file_kind', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_23_consolidation_file_kind');
SELECT 'ok: 2026_11_23_consolidation_file_kind' AS result;


-- >>> migrations/2026_11_26_dev_access_modules.sql
-- Developer console: per-section access and the locked shutdown (helpers/dev_access.php).
--
--   cdb_dev_section_grants   one row per (super admin, developer section) granted. Sections:
--                            overview services logs metrics infrastructure overrides deployments github
--                            database alerts issues modules access shutdown. The owner (first assigned
--                            super admin, cdb_dev_state 'owner_uid') holds every section without rows.
--   cdb_dev_unlock_attempts  every unlock-code attempt (kind 'unlock') and every shutdown password
--                            re-authentication (kind 'password'). Limits: 5 wrong per user per 15 min;
--                            unlock also 10 per address per 15 min and 25 overall per hour (the owner is
--                            exempt from those two). The row is written before the check, so a burst of
--                            parallel requests cannot get past the limit.
--   cdb_dev_state            'console_lock' = {"locked":true,"hash":"<password_hash>",...} while the
--                            console is shut down; recovery: php scripts/dev_unlock.php on the server.
--
-- Module switches need no table: cdb_sl_settings module_<id> = '0' | '1' (absent = on), Financial
-- keeps its existing 'finance_enabled' row. The code creates these tables on first use as well
-- (and adds the 'kind' column to an older cdb_dev_unlock_attempts), and gives developers assigned
-- before this change the observe sections only (overview services logs metrics infrastructure alerts
-- issues deployments github), recorded as one cdb_activity_log row. Owner-only grants: access,
-- shutdown, database.
-- Additive and re-runnable.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_section_grants (
    user_id INT NOT NULL,
    section VARCHAR(32) NOT NULL,
    granted_by INT NULL,
    granted_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_unlock_attempts (
    id BIGINT NOT NULL AUTO_INCREMENT,
    user_id INT NULL,
    ip VARCHAR(45) NULL,
    kind VARCHAR(16) NOT NULL DEFAULT 'unlock',
    ok TINYINT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_user (user_id, created_at),
    KEY idx_ip (ip, created_at),
    KEY idx_at (created_at),
    KEY idx_kind (kind, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_11_26_dev_github.sql
-- Developer console: GitHub (read-only cache), deployment records and database deploy jobs.
-- Used by helpers/dev_github.php (sl_ghEnsureTables creates the same tables on first use, so this
-- file is optional on hosts where the app user may CREATE TABLE). Idempotent.
--   cdb_dev_gh_commits      commits of the tracked branch (change log source)
--   cdb_dev_gh_runs         GitHub Actions workflow runs (+ jobs/steps JSON when fetched)
--   cdb_dev_gh_releases     releases / tags
--   cdb_dev_gh_pulls        recent pull requests
--   cdb_dev_gh_deployments  GitHub deployments (environment, latest status)
--   cdb_dev_deploy_records  deployments recorded by hand on the Deployments page
--   cdb_dev_db_jobs         database backups / uploads / imports with their step log
-- Settings (repository, API base, encrypted token) live in cdb_dev_state under key 'github'.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_gh_commits (
    sha          CHAR(40) NOT NULL,
    branch       VARCHAR(120) NULL,
    title        VARCHAR(255) NOT NULL,
    body         TEXT NULL,
    ctype        VARCHAR(20) NOT NULL DEFAULT 'other',
    cscope       VARCHAR(60) NULL,
    breaking     TINYINT NOT NULL DEFAULT 0,
    is_merge     TINYINT NOT NULL DEFAULT 0,
    author       VARCHAR(120) NULL,
    author_login VARCHAR(120) NULL,
    committed_at DATETIME NULL,
    url          VARCHAR(255) NULL,
    synced_at    DATETIME NOT NULL,
    PRIMARY KEY (sha),
    KEY idx_when (committed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_gh_runs (
    id            BIGINT NOT NULL,
    workflow_id   BIGINT NULL,
    workflow_name VARCHAR(160) NULL,
    title         VARCHAR(255) NULL,
    event         VARCHAR(40) NULL,
    branch        VARCHAR(160) NULL,
    head_sha      CHAR(40) NULL,
    status        VARCHAR(20) NULL,
    conclusion    VARCHAR(20) NULL,
    run_number    INT NULL,
    run_attempt   INT NULL,
    actor         VARCHAR(120) NULL,
    created_at    DATETIME NULL,
    started_at    DATETIME NULL,
    updated_at    DATETIME NULL,
    duration_s    INT NULL,
    url           VARCHAR(255) NULL,
    jobs_json     MEDIUMTEXT NULL,
    jobs_at       DATETIME NULL,
    synced_at     DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_created (created_at),
    KEY idx_branch (branch)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_gh_releases (
    id           BIGINT NOT NULL,
    tag          VARCHAR(120) NOT NULL,
    name         VARCHAR(255) NULL,
    target       VARCHAR(160) NULL,
    draft        TINYINT NOT NULL DEFAULT 0,
    prerelease   TINYINT NOT NULL DEFAULT 0,
    author       VARCHAR(120) NULL,
    published_at DATETIME NULL,
    url          VARCHAR(255) NULL,
    body         TEXT NULL,
    synced_at    DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_pub (published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_gh_pulls (
    number     INT NOT NULL,
    title      VARCHAR(255) NOT NULL,
    state      VARCHAR(12) NOT NULL,
    draft      TINYINT NOT NULL DEFAULT 0,
    author     VARCHAR(120) NULL,
    head_ref   VARCHAR(160) NULL,
    base_ref   VARCHAR(160) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    merged_at  DATETIME NULL,
    closed_at  DATETIME NULL,
    url        VARCHAR(255) NULL,
    synced_at  DATETIME NOT NULL,
    PRIMARY KEY (number),
    KEY idx_upd (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_gh_deployments (
    id          BIGINT NOT NULL,
    environment VARCHAR(80) NULL,
    ref         VARCHAR(160) NULL,
    sha         CHAR(40) NULL,
    task        VARCHAR(60) NULL,
    creator     VARCHAR(120) NULL,
    created_at  DATETIME NULL,
    state       VARCHAR(20) NULL,
    state_at    DATETIME NULL,
    url         VARCHAR(255) NULL,
    synced_at   DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_sha (sha),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_deploy_records (
    id          INT NOT NULL AUTO_INCREMENT,
    environment VARCHAR(40) NOT NULL DEFAULT 'production',
    version     VARCHAR(60) NULL,
    commit_sha  VARCHAR(40) NULL,
    branch      VARCHAR(120) NULL,
    status      VARCHAR(12) NOT NULL DEFAULT 'success',
    duration_s  INT NULL,
    notes       VARCHAR(500) NULL,
    recorded_by INT NULL,
    deployed_at DATETIME NOT NULL,
    created_at  DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_when (deployed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_db_jobs (
    id          INT NOT NULL AUTO_INCREMENT,
    kind        VARCHAR(12) NOT NULL,
    status      VARCHAR(12) NOT NULL,
    mode        VARCHAR(12) NULL,
    file_name   VARCHAR(190) NULL,
    stored_name VARCHAR(120) NULL,
    file_bytes  BIGINT NULL,
    sha256      CHAR(64) NULL,
    tables_n    INT NULL,
    backup_file VARCHAR(190) NULL,
    log         MEDIUMTEXT NULL,
    user_id     INT NULL,
    started_at  DATETIME NOT NULL,
    finished_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_started (started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO cdb_schema_migrations (name, applied_at) VALUES ('2026_11_26_dev_github', NOW());
SELECT 'ok: 2026_11_26_dev_github' AS result;


-- >>> migrations/2026_11_26_dev_request_metrics.sql
-- Developer console: request metrics (helpers/dev_metrics.php).
--
-- loader.php arms a sampled recorder (cdp_reqmArm). At the end of every web request a shutdown
-- function decides whether to keep the request: every 5xx, fatal error and slow request (>= 1 s)
-- is kept with weight 1; other requests are kept with probability CDP_REQ_METRICS_RATE (default
-- 0.5) and weight round(1 / rate), so SUM(w) estimates the real request count without bias.
-- No query string, no user id, no IP is stored: only the script path, method, status and timings.
--
-- Raw rows are kept CDP_REQ_METRICS_DAYS days (default 8); finished days are rolled up into
-- cdb_dev_request_daily (one row per day and route plus a '*' row for the whole site) and kept
-- 400 days. The helper creates both tables on first use too, so this file is for installations
-- that apply migrations by hand.

CREATE TABLE IF NOT EXISTS cdb_dev_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ts DATETIME NOT NULL,
    route VARCHAR(120) NOT NULL,
    method VARCHAR(7) NOT NULL DEFAULT 'GET',
    status SMALLINT UNSIGNED NOT NULL DEFAULT 200,
    ms INT UNSIGNED NOT NULL DEFAULT 0,
    mem_kb INT UNSIGNED NULL,
    w SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    kind VARCHAR(8) NOT NULL DEFAULT 'page',
    fatal TINYINT NOT NULL DEFAULT 0,
    load1 DECIMAL(6,2) NULL,
    mem_pct DECIMAL(5,1) NULL,
    PRIMARY KEY (id),
    KEY idx_ts (ts),
    KEY idx_route_ts (route, ts)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_dev_request_daily (
    day DATE NOT NULL,
    route VARCHAR(120) NOT NULL,
    n INT UNSIGNED NOT NULL DEFAULT 0,
    samples INT UNSIGNED NOT NULL DEFAULT 0,
    err5 INT UNSIGNED NOT NULL DEFAULT 0,
    err4 INT UNSIGNED NOT NULL DEFAULT 0,
    sum_ms BIGINT UNSIGNED NOT NULL DEFAULT 0,
    max_ms INT UNSIGNED NOT NULL DEFAULT 0,
    p50_ms INT UNSIGNED NULL,
    p95_ms INT UNSIGNED NULL,
    mem_kb_max INT UNSIGNED NULL,
    active_min INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (day, route)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_11_26_id_document_back.sql
-- The back of the customer's ID card. cdb_users.document_photo stays the FRONT of the card;
-- document_photo_back holds the photo of the back (same format: a path under assets/, e.g.
-- "uploads/users/document_back_19_....jpg"). Written by ajax/save_profile_document_ajax.php
-- (document_photo_back) and ajax/customers/customers_document_edit_ajax.php (side=back).
-- The app checks for the column before reading or writing it, so it keeps working before this runs.
-- Additive and re-runnable.
SET NAMES utf8mb4;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users');
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'document_photo_back');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_users ADD COLUMN document_photo_back VARCHAR(255) NULL DEFAULT NULL AFTER document_photo', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_26_id_document_back', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_26_id_document_back');
SELECT 'ok: 2026_11_26_id_document_back' AS result;


-- >>> migrations/2026_11_26_passkeys.sql
-- Fingerprint / face sign-in (passkeys, helpers/webauthn.php). The table is also created on
-- first use; this file makes it part of the normal migration run. Idempotent.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_passkeys (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 credential_id VARCHAR(255) NOT NULL,
 public_key TEXT NOT NULL,
 alg INT NOT NULL DEFAULT -7,
 sign_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
 label VARCHAR(120) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL,
 last_used_at DATETIME NULL,
 UNIQUE KEY uq_passkey_cred (credential_id),
 KEY idx_passkey_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_schema_migrations(name,applied_at) VALUES ('2026_11_26_passkeys',NOW());
SELECT 'ok: 2026_11_26_passkeys' AS result;


-- >>> migrations/2026_11_26_pickup_code_skip.sql
-- Pickup code skip at handover (helpers/pickup_code.php cdp_pickupCodeSkip, ajax/sl/warehouse_ajax.php
-- code_skip / skip_customer). Granted to Super admin, Administrator and to roles named like warehouse administrator,
-- district administrator or finance; change it per role in Settings › Permissions. Idempotent.
SET NAMES utf8mb4;
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, 'pickup_code_skip', 'Hand out: skip the pickup code (warehouse / district administrators, finance)' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = 'pickup_code_skip');
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r
  ON (r.role_id IN (9, 2) OR LOWER(r.role_name) LIKE '%warehouse%admin%' OR LOWER(r.role_name) LIKE '%district%admin%' OR LOWER(r.role_name) LIKE '%financ%')
WHERE ma.action_name = 'pickup_code_skip'
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);
INSERT IGNORE INTO cdb_schema_migrations (name, applied_at) VALUES ('2026_11_26_pickup_code_skip', NOW());
SELECT 'ok: 2026_11_26_pickup_code_skip' AS result;


-- >>> migrations/2026_11_26_route_planner.sql
-- Route planner (helpers/route_planner.php, route_planner.php, driver_app.php): vehicle capacity,
-- parcel details, allocation plans, optimised routes with stops and on-board inventory, rider
-- position pings and activity (time on the way / loading / waiting). Idempotent. The same DDL
-- also runs from rp_ensureSchema() so the pages self-install.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_settings (
 id INT NOT NULL PRIMARY KEY,
 settings_json LONGTEXT NOT NULL,
 revision INT NOT NULL DEFAULT 1,
 updated_by INT NULL,
 updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_vehicles (
 driver_id INT NOT NULL PRIMARY KEY,
 vehicle_type VARCHAR(12) NOT NULL DEFAULT 'motorbike',
 plate VARCHAR(20) NOT NULL DEFAULT '',
 make_model VARCHAR(80) NOT NULL DEFAULT '',
 max_kg DECIMAL(8,2) NOT NULL DEFAULT 0,
 max_l DECIMAL(9,2) NOT NULL DEFAULT 0,
 max_parcels SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 cargo_l_cm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 cargo_w_cm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 cargo_h_cm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 can_fragile TINYINT(1) NOT NULL DEFAULT 0,
 can_cold TINYINT(1) NOT NULL DEFAULT 0,
 can_high_value TINYINT(1) NOT NULL DEFAULT 0,
 docs_json TEXT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 updated_by INT NULL,
 updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_parcel_meta (
 module VARCHAR(8) NOT NULL,
 order_id INT NOT NULL,
 length_cm DECIMAL(7,1) NULL,
 width_cm DECIMAL(7,1) NULL,
 height_cm DECIMAL(7,1) NULL,
 weight_kg DECIMAL(8,2) NULL,
 volume_l DECIMAL(9,2) NULL,
 contents VARCHAR(250) NULL,
 handling SET('fragile','cold','high_value','oversize','liquid') NOT NULL DEFAULT '',
 value_cents BIGINT UNSIGNED NULL,
 currency CHAR(3) NULL,
 customer_note VARCHAR(500) NULL,
 window_start TIME NULL,
 window_end TIME NULL,
 priority TINYINT NOT NULL DEFAULT 0,
 updated_by INT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (module, order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_plans (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_date DATE NOT NULL,
 agency_id INT NOT NULL DEFAULT 0,
 status VARCHAR(12) NOT NULL DEFAULT 'draft',
 start_json TEXT NOT NULL,
 params_json TEXT NOT NULL,
 proposal_json LONGTEXT NOT NULL,
 created_by INT NOT NULL,
 confirmed_by INT NULL,
 created_at DATETIME NOT NULL,
 confirmed_at DATETIME NULL,
 KEY idx_rp_plan_date (plan_date, agency_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_routes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id INT UNSIGNED NOT NULL DEFAULT 0,
 driver_id INT NOT NULL,
 route_date DATE NOT NULL,
 locked TINYINT(1) NOT NULL DEFAULT 0,
 status VARCHAR(12) NOT NULL DEFAULT 'planned',
 start_json TEXT NOT NULL,
 provider VARCHAR(12) NOT NULL DEFAULT 'estimate',
 total_m INT UNSIGNED NOT NULL DEFAULT 0,
 total_s INT UNSIGNED NOT NULL DEFAULT 0,
 load_kg DECIMAL(9,2) NOT NULL DEFAULT 0,
 load_l DECIMAL(10,2) NOT NULL DEFAULT 0,
 load_n SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 version INT UNSIGNED NOT NULL DEFAULT 1,
 polyline MEDIUMTEXT NULL,
 started_at DATETIME NULL,
 finished_at DATETIME NULL,
 created_at DATETIME NOT NULL,
 updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_rp_route (driver_id, route_date, plan_id),
 KEY idx_rp_route_date (route_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_stops (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 route_id INT UNSIGNED NOT NULL,
 request_id BIGINT UNSIGNED NOT NULL,
 seq SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 lat DECIMAL(10,7) NOT NULL,
 lng DECIMAL(10,7) NOT NULL,
 address VARCHAR(700) NOT NULL DEFAULT '',
 contact_name VARCHAR(150) NOT NULL DEFAULT '',
 contact_phone VARCHAR(40) NOT NULL DEFAULT '',
 window_start TIME NULL,
 window_end TIME NULL,
 priority TINYINT NOT NULL DEFAULT 0,
 leg_m INT UNSIGNED NOT NULL DEFAULT 0,
 leg_s INT UNSIGNED NOT NULL DEFAULT 0,
 eta DATETIME NULL,
 status VARCHAR(12) NOT NULL DEFAULT 'pending',
 arrived_at DATETIME NULL,
 done_at DATETIME NULL,
 fail_reason VARCHAR(300) NULL,
 KEY idx_rp_stop_route (route_id, seq),
 KEY idx_rp_stop_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_load (
 route_id INT UNSIGNED NOT NULL,
 module VARCHAR(8) NOT NULL,
 order_id INT NOT NULL,
 request_id BIGINT UNSIGNED NOT NULL,
 stop_id INT UNSIGNED NOT NULL,
 tracking VARCHAR(400) NOT NULL DEFAULT '',
 load_state VARCHAR(8) NOT NULL DEFAULT 'pending',
 loaded_at DATETIME NULL,
 loaded_by INT NULL,
 outcome VARCHAR(10) NOT NULL DEFAULT 'onboard',
 outcome_at DATETIME NULL,
 PRIMARY KEY (route_id, module, order_id),
 KEY idx_rp_load_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_pings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 driver_id INT NOT NULL,
 route_id INT UNSIGNED NULL,
 lat DECIMAL(10,7) NOT NULL,
 lng DECIMAL(10,7) NOT NULL,
 accuracy_m SMALLINT UNSIGNED NULL,
 speed_mps DECIMAL(6,2) NULL,
 heading SMALLINT NULL,
 battery TINYINT UNSIGNED NULL,
 recorded_at DATETIME NOT NULL,
 received_at DATETIME NOT NULL,
 KEY idx_rp_ping_driver (driver_id, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_activity (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 driver_id INT NOT NULL,
 route_id INT UNSIGNED NULL,
 state VARCHAR(10) NOT NULL,
 started_at DATETIME NOT NULL,
 ended_at DATETIME NULL,
 KEY idx_rp_activity_driver (driver_id, started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_rp_geocache (
 hash CHAR(40) NOT NULL PRIMARY KEY,
 address VARCHAR(700) NOT NULL,
 lat DECIMAL(10,7) NOT NULL,
 lng DECIMAL(10,7) NOT NULL,
 source VARCHAR(12) NOT NULL DEFAULT 'google',
 created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO cdb_schema_migrations(name,applied_at) VALUES ('2026_11_26_route_planner',NOW());
SELECT 'ok: 2026_11_26_route_planner' AS result;


-- >>> migrations/2026_11_26_trusted_device_details.sql
-- Remembered ("trusted") sign-in devices get the address and browser they were remembered from,
-- so the Security Centre and My account security can describe a device ("Chrome on Windows,
-- 102.176.4.18") instead of showing an anonymous row.
--
--   cdb_auth_trusted_devices.ip          VARCHAR(45)  NULL  address of the last sign-in from the device
--   cdb_auth_trusted_devices.user_agent  VARCHAR(255) NULL  browser of the last sign-in from the device
--
-- lib/OtpService.php writes both when a device is remembered and refreshes them each time the
-- device skips the one-time code. Older rows stay NULL; the pages then fall back to the user's
-- nearest sign-in in cdb_activity_log. The code checks the columns exist, so it works before this
-- runs. The table itself is normally created on demand by OtpService; it is created here too
-- (same definition) so a fresh install can run this file first. Additive and re-runnable.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_auth_trusted_devices (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    selector VARCHAR(24) NOT NULL UNIQUE,
    verifier_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    last_used_at DATETIME NULL,
    revoked_at DATETIME NULL,
    INDEX idx_user_expires (user_id, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_auth_trusted_devices' AND COLUMN_NAME = 'ip');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_auth_trusted_devices ADD COLUMN ip VARCHAR(45) NULL AFTER revoked_at', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_auth_trusted_devices' AND COLUMN_NAME = 'user_agent');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_auth_trusted_devices ADD COLUMN user_agent VARCHAR(255) NULL AFTER ip', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT IGNORE INTO cdb_schema_migrations (name, applied_at) VALUES ('2026_11_26_trusted_device_details', NOW());
SELECT 'ok: 2026_11_26_trusted_device_details' AS result;


-- >>> migrations/2026_11_27_comms_surveys.sql
-- Communications > Surveys (comms_surveys.php, helpers/comms_surveys.php).
--
--   cdb_comm_survey_forms     a survey: questions (JSON: key, type rating|nps|choice|multi|text, label,
--                             required, options), intro, thank-you line, the statuses that send it
--                             (JSON ids; [] = every delivered / picked-up status), delay in hours,
--                             channels (inapp,whatsapp,sms,email), once per customer per N days
--   cdb_comm_survey_answers   one row per answer (a multi-choice answer is one row per option ticked);
--                             the question's type and label are kept as asked
--   cdb_comm_surveys          + form_id, status_id, track_id, entity_type, order_id, rider_id, nps,
--                             prompted_count / last_prompted_at / dismissed_at (the in-app pop-up),
--                             UNIQUE (track_id, user_id) so a status row asks a customer once,
--                             never_ask ("Don't ask me again"), followup_ticket_id (low score -> Customer Care),
--                             KEY idx_sent (sent_at) for the Results period (schema 2)
--   cdb_comm_survey_forms     + archived_at (deleted after it was sent: switched off, answers kept)
--
-- helpers/comms_surveys.php (cdp_surveyEnsure) applies the same change on first use and seeds the
-- default form "How did we do?" (rating + comment), so running this file is optional.
-- Additive and re-runnable: every statement checks first.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_comm_survey_forms (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1,
    questions MEDIUMTEXT NULL, intro VARCHAR(500) NULL, thanks VARCHAR(500) NULL,
    trigger_statuses TEXT NULL, delay_hours INT NOT NULL DEFAULT 2, channels VARCHAR(120) NULL,
    frequency_days INT NOT NULL DEFAULT 7, sort_order INT NOT NULL DEFAULT 0,
    created_by INT NULL, updated_by INT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_active (active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_comm_survey_answers (
    id BIGINT NOT NULL AUTO_INCREMENT, survey_id INT NOT NULL, form_id INT NULL, question_key VARCHAR(20) NOT NULL,
    question_type VARCHAR(10) NOT NULL, question_label VARCHAR(200) NULL, value_num INT NULL, value_text TEXT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_survey (survey_id), KEY idx_form_q (form_id, question_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_comm_surveys (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, entity_ref VARCHAR(80) NULL, channel VARCHAR(12) NULL,
    score TINYINT NULL, comment TEXT NULL, sent_at DATETIME NOT NULL, responded_at DATETIME NULL, branch_id INT NULL,
    PRIMARY KEY (id), KEY idx_user (user_id, sent_at), KEY idx_resp (responded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'form_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN form_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'status_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN status_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'track_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN track_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'entity_type');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN entity_type VARCHAR(20) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'order_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN order_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'rider_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN rider_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'nps');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN nps TINYINT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'prompted_count');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN prompted_count INT NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'last_prompted_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN last_prompted_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'dismissed_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN dismissed_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'never_ask');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN never_ask TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND COLUMN_NAME = 'followup_ticket_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD COLUMN followup_ticket_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_survey_forms' AND COLUMN_NAME = 'archived_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_survey_forms ADD COLUMN archived_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND INDEX_NAME = 'uq_track');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD UNIQUE KEY uq_track (track_id, user_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND INDEX_NAME = 'idx_form');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD KEY idx_form (form_id, sent_at)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
-- Schema 2: the Results period filters on sent_at.
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_surveys' AND INDEX_NAME = 'idx_sent');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_comm_surveys ADD KEY idx_sent (sent_at)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- The default form, only when there is none (inapp plus the channels the old "survey" rule had on are
-- added by cdp_surveyEnsure; here the in-app pop-up only).
INSERT INTO cdb_comm_survey_forms (name, active, questions, intro, thanks, trigger_statuses, delay_hours, channels, frequency_days, sort_order, created_by, created_at, updated_at)
SELECT 'How did we do?', 1,
       '[{"key":"q1","type":"rating","label":"How would you rate your experience with this delivery?","required":true,"options":[]},{"key":"q2","type":"text","label":"Anything you would like to tell us?","required":false,"options":[]}]',
       'Your package has arrived. Tell us in a few seconds how it went.', 'Thank you! Your feedback helps us serve you better.',
       '[]', 2, 'inapp', 7, 0, 0, NOW(), NOW()
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_comm_survey_forms);


-- >>> migrations/2026_11_27_comms_v2.sql
-- Communication Center schema 2 (helpers/comms.php CDP_COMMS_SCHEMA = '2').
--
-- Statuses become their own message triggers (status:<cdb_styles.id>, helpers/comms_triggers.php);
-- the e-mail of a trigger can be built on the drag-and-drop canvas; campaigns carry their own
-- audience and a text per channel.
--
--   cdb_comm_templates.design_json   MEDIUMTEXT NULL   canvas design of a canvas-built e-mail
--   cdb_comm_templates.body          TEXT -> MEDIUMTEXT (compiled e-mails can pass 64 KB)
--   cdb_comm_outbox.body             TEXT -> MEDIUMTEXT
--   cdb_comm_campaigns.mode          VARCHAR(12)  'campaign' (one person / several people are not campaigns)
--   cdb_comm_campaigns.audience      TEXT NULL    audience rules JSON (replaces the saved segment)
--   cdb_comm_campaigns.bodies        MEDIUMTEXT   {"whatsapp": "...", "sms": "...", "email": "<!--sl-html-->..."}
--   cdb_comm_campaigns.design_json   MEDIUMTEXT   canvas design of the campaign e-mail
--   cdb_comm_campaigns.wa_template_name VARCHAR(120)  WhatsApp Cloud API approved template
--   cdb_comm_campaigns.recipients_total INT, launch_cursor INT  queued in passes of 500 by the worker
--   cdb_comm_campaigns.body          TEXT -> MEDIUMTEXT
--
-- The tables are created on demand by cdp_commEnsureTables(); on an install where they do not
-- exist yet every statement below is skipped and the code creates them at the new shape.
-- The DATA part of the change (rules per status, Notification Studio texts, retiring delivery
-- bookings) is the PHP migration cdp_commMigrateV2(), run once by cdp_commEnsureTables() and
-- recorded in cdb_ops_settings (ns 'comms', key 'migrated_v2'). Additive and re-runnable.
SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_templates' AND COLUMN_NAME = 'design_json');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_templates');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_templates ADD COLUMN design_json MEDIUMTEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_templates' AND COLUMN_NAME = 'body' AND DATA_TYPE <> 'mediumtext');
SET @sql := IF(@c = 1, 'ALTER TABLE cdb_comm_templates MODIFY body MEDIUMTEXT NOT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_outbox' AND COLUMN_NAME = 'body' AND DATA_TYPE <> 'mediumtext');
SET @sql := IF(@c = 1, 'ALTER TABLE cdb_comm_outbox MODIFY body MEDIUMTEXT NOT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'mode');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN mode VARCHAR(12) NOT NULL DEFAULT ''campaign''', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'audience');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN audience TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'bodies');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN bodies MEDIUMTEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'design_json');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN design_json MEDIUMTEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'wa_template_name');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN wa_template_name VARCHAR(120) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'recipients_total');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN recipients_total INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'launch_cursor');
SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_comm_campaigns ADD COLUMN launch_cursor INT NOT NULL DEFAULT 0', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_comm_campaigns' AND COLUMN_NAME = 'body' AND DATA_TYPE <> 'mediumtext');
SET @sql := IF(@c = 1, 'ALTER TABLE cdb_comm_campaigns MODIFY body MEDIUMTEXT NOT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;


-- >>> migrations/2026_11_27_consolidation_load_plans.sql
CREATE TABLE IF NOT EXISTS cdb_consolidation_load_plans (
 mode VARCHAR(3) NOT NULL,
 consolidation_id INT NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 0,
 positions_json LONGTEXT NOT NULL,
 updated_by INT NOT NULL,
 updated_at DATETIME NOT NULL,
 PRIMARY KEY (mode,consolidation_id)
) ENGINE=InnoDB;


-- >>> migrations/2026_11_27_message_log_outbox.sql
-- Message log <-> Communication Center outbox (Communications > Outbox, comms_outbox.php).
--
--   cdb_message_log.outbox_id  BIGINT NULL   the cdb_comm_outbox row this attempt delivered
--                                            (cdp_msgLog writes it from the context key outbox_id,
--                                            which cdp_commDeliverContext sets for every outbox send)
--   KEY idx_batch (batch_id)                 campaign / broadcast reports and opens + clicks
--   KEY idx_source (source, created_at)      "sent this month" per trigger, Outbox origin filter
--   KEY idx_entity (entity_type, entity_id)  messages of one shipment / package / consolidation
--   KEY idx_outbox (outbox_id)               the attempts of one outbox row
--
-- helpers/message_log.php (cdp_msgEnsureOutboxColumn) applies the same change on first use, so
-- running this file is optional. Additive and re-runnable: every statement checks first.
SET NAMES utf8mb4;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_message_log');

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_message_log' AND COLUMN_NAME = 'outbox_id');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_message_log ADD COLUMN outbox_id BIGINT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_message_log' AND INDEX_NAME = 'idx_batch');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_message_log ADD KEY idx_batch (batch_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_message_log' AND INDEX_NAME = 'idx_source');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_message_log ADD KEY idx_source (source, created_at)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_message_log' AND INDEX_NAME = 'idx_entity');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_message_log ADD KEY idx_entity (entity_type, entity_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_message_log' AND INDEX_NAME = 'idx_outbox');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_message_log ADD KEY idx_outbox (outbox_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;


-- >>> migrations/2026_11_27_prealerts_automations.sql
-- Pre-alerts: edit, convert / link to a registered package, auto-close after 30 days overdue.
-- Automations: suggested rules (review_status suggested -> approved -> published), scheduled checks
-- (helpers/automations.php cdp_automationsScheduled, cron/automations.php) with editable params.
-- cdb_pre_alert.is_package: 0 open, 1 arrived / linked to a package, 2 closed (not arrived).
-- Additive and re-runnable.
SET NAMES utf8mb4;

-- The automation tables come from 2026_11_06_messaging_settings; create them here too, so this
-- file works on a database where that upgrade was never run (same definitions, IF NOT EXISTS).
CREATE TABLE IF NOT EXISTS cdb_automations (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(150) NOT NULL,
    trigger_key   VARCHAR(60) NOT NULL,
    conditions    TEXT NULL,            -- JSON list [{key,op,value}]
    actions       TEXT NULL,            -- JSON list [{type, ...params}]
    enabled       TINYINT(1) NOT NULL DEFAULT 1,
    run_count     INT UNSIGNED NOT NULL DEFAULT 0,
    last_run_at   DATETIME NULL,
    created_by    INT NULL,
    created_at    DATETIME NOT NULL,
    updated_at    DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_trigger (trigger_key, enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_automation_runs (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    automation_id  INT UNSIGNED NOT NULL,
    trigger_key    VARCHAR(60) NOT NULL,
    entity_type    VARCHAR(40) NULL,
    entity_id      VARCHAR(64) NULL,
    entity_label   VARCHAR(190) NULL,
    outcome        VARCHAR(12) NOT NULL DEFAULT 'ok',   -- ok | skipped | failed | test
    detail         VARCHAR(500) NULL,
    created_at     DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_auto (automation_id, created_at),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'package_ref');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN package_ref VARCHAR(60) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'package_module');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN package_module VARCHAR(10) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'package_id');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN package_id INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'linked_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN linked_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'closed_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN closed_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'closed_reason');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN closed_reason VARCHAR(200) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'updated_at');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN updated_at DATETIME NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND COLUMN_NAME = 'updated_by');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD COLUMN updated_by INT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automations' AND COLUMN_NAME = 'description');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automations ADD COLUMN description VARCHAR(500) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automations' AND COLUMN_NAME = 'origin');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automations ADD COLUMN origin VARCHAR(20) NOT NULL DEFAULT ''custom''', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automations' AND COLUMN_NAME = 'review_status');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automations ADD COLUMN review_status VARCHAR(20) NOT NULL DEFAULT ''published''', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automations' AND COLUMN_NAME = 'suggest_key');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automations ADD COLUMN suggest_key VARCHAR(60) NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automations' AND COLUMN_NAME = 'params');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automations ADD COLUMN params TEXT NULL', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automations' AND INDEX_NAME = 'uq_automation_suggest');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automations ADD UNIQUE KEY uq_automation_suggest (suggest_key)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_pre_alert' AND INDEX_NAME = 'idx_prealert_tracking');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_pre_alert ADD KEY idx_prealert_tracking (tracking(40), is_package)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_automation_runs' AND INDEX_NAME = 'idx_auto_runs_entity');
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_automation_runs ADD KEY idx_auto_runs_entity (automation_id, entity_type, entity_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Permission: edit any pre-alert (customers can always edit their own open ones).
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, 'prealert_edit', 'Pre-alerts: edit, close, reopen and link any pre-alert to a package' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = 'prealert_edit');
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2, 4)
WHERE ma.action_name = 'prealert_edit'
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_27_prealerts_automations', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_27_prealerts_automations');
SELECT 'ok: 2026_11_27_prealerts_automations' AS result;


-- >>> migrations/2026_11_27_rider_app.sql
-- =============================================================================
-- 2026-11-27  Rider app: wallet, quests, shifts, safety and account screens
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_27_rider_app.sql
-- Safe to run again (CREATE TABLE IF NOT EXISTS). Nothing is dropped.
-- Code: helpers/rider_money.php, views/sl/data/rider_money.php, ajax/sl/rider_app_ajax.php.
-- =============================================================================
SET NAMES utf8mb4;

-- A rider asks to be paid; staff approve, decline and mark paid. No money moves by itself.
CREATE TABLE IF NOT EXISTS cdb_rider_payout_requests (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rider_id    INT NOT NULL,
    amount      DECIMAL(12,2) NOT NULL,
    note        VARCHAR(255) NULL,
    status      VARCHAR(12) NOT NULL DEFAULT 'requested',   -- requested | approved | paid | declined | cancelled
    staff_note  VARCHAR(255) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_by  INT NULL,
    decided_at  DATETIME NULL,
    paid_by     INT NULL,
    paid_at     DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_payout_rider (rider_id, status),
    KEY idx_payout_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Staff-defined quests: finish target_trips between starts_at and ends_at, earn reward.
CREATE TABLE IF NOT EXISTS cdb_rider_quests (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title         VARCHAR(120) NOT NULL,
    target_trips  INT UNSIGNED NOT NULL,
    reward        DECIMAL(12,2) NOT NULL DEFAULT 0,
    starts_at     DATETIME NOT NULL,
    ends_at       DATETIME NOT NULL,
    active        TINYINT(1) NOT NULL DEFAULT 1,
    created_by    INT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_quest_window (active, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Availability blocks a rider books for themselves.
CREATE TABLE IF NOT EXISTS cdb_rider_shifts (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rider_id    INT NOT NULL,
    day         DATE NOT NULL,
    start_time  TIME NOT NULL,
    end_time    TIME NOT NULL,
    hub         VARCHAR(120) NOT NULL DEFAULT '',
    status      VARCHAR(12) NOT NULL DEFAULT 'booked',      -- booked | cancelled
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cancelled_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_shift_rider (rider_id, day, status),
    KEY idx_shift_day (day, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Per-rider preferences and details (nav_app, offer_sounds, payout_*, ec_* emergency contact, checklist).
-- rider_id 0 holds site-wide rider app settings (emergency_number).
CREATE TABLE IF NOT EXISTS cdb_rider_prefs (
    rider_id    INT NOT NULL,
    pref_key    VARCHAR(40) NOT NULL,
    pref_value  VARCHAR(500) NOT NULL DEFAULT '',
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (rider_id, pref_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cdb_schema_migrations (name, applied_at)
SELECT '2026_11_27_rider_app', NOW() FROM DUAL
WHERE EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_schema_migrations')
  AND NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_27_rider_app');

SELECT 'ok: 2026_11_27_rider_app' AS result;


-- >>> migrations/2026_11_27_rider_ops.sql
-- Rider app work-flow screens: when a rider went on or off duty, and the parcels a rider ticked off at pickup.
-- The on/off duty flag itself is cdb_users.rider_status (2026_11_06_people_staff). Additive and re-runnable.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_rider_status_log (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, online TINYINT NOT NULL,
 changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY rider_status_user (user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- A checklist only: scanning never changes a parcel or job status.
CREATE TABLE IF NOT EXISTS cdb_rider_scans (
 user_id INT NOT NULL, module VARCHAR(8) NOT NULL, order_id INT NOT NULL, tracking VARCHAR(400) NOT NULL,
 scanned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (user_id,module,order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_schema_migrations(name,applied_at) VALUES ('2026_11_27_rider_ops',NOW());
SELECT 'ok: 2026_11_27_rider_ops' AS result;


-- >>> migrations/2026_11_27_rider_positions.sql
CREATE TABLE IF NOT EXISTS cdb_rider_positions (
 driver_id INT NOT NULL PRIMARY KEY,
 request_id BIGINT UNSIGNED NOT NULL,
 latitude DECIMAL(10,7) NOT NULL,
 longitude DECIMAL(10,7) NOT NULL,
 recorded_at DATETIME NOT NULL,
 INDEX (request_id)
) ENGINE=InnoDB;


-- >>> migrations/2026_11_27_wa_web.sql
-- WhatsApp screen inside the app (whatsapp_web.php, helpers/ultramsg.php).
-- The page reads and writes the linked WhatsApp number through UltraMsg and
-- keeps a local copy so the screen opens fast and history stays when the
-- provider is unreachable. cdp_umEnsureTables() creates the same tables on
-- first use; running this file first is optional and safe (IF NOT EXISTS).

-- Chats of the linked number (one row per WhatsApp chat id: 233...@c.us or ...@g.us).
-- For a one-to-one chat the WhatsApp Inbox conversation (cdb_comm_threads, same
-- phone digits) holds status, assignee and King; status / assignee_id here are
-- used for groups only. Tags are kept here for both.
CREATE TABLE IF NOT EXISTS cdb_wa_chats (
  id INT NOT NULL AUTO_INCREMENT,
  chat_id VARCHAR(80) NOT NULL,
  is_group TINYINT(1) NOT NULL DEFAULT 0,
  name VARCHAR(190) NULL,
  phone VARCHAR(32) NULL,
  user_id INT NULL,
  user_checked TINYINT(1) NOT NULL DEFAULT 0,
  unread INT NOT NULL DEFAULT 0,
  last_ts BIGINT NOT NULL DEFAULT 0,
  last_preview VARCHAR(255) NULL,
  last_from_me TINYINT(1) NOT NULL DEFAULT 0,
  last_ack VARCHAR(12) NULL,
  pinned TINYINT(1) NOT NULL DEFAULT 0,
  muted TINYINT(1) NOT NULL DEFAULT 0,
  archived TINYINT(1) NOT NULL DEFAULT 0,
  status VARCHAR(12) NOT NULL DEFAULT 'open',
  assignee_id INT NULL,
  tags VARCHAR(255) NULL,
  participants INT NULL,
  msgs_synced_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_chat (chat_id),
  KEY idx_last (last_ts),
  KEY idx_user (user_id),
  KEY idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Messages (provider message id is unique, so a webhook and a poll never store one twice).
CREATE TABLE IF NOT EXISTS cdb_wa_messages (
  id BIGINT NOT NULL AUTO_INCREMENT,
  msg_id VARCHAR(190) NOT NULL,
  chat_id VARCHAR(80) NOT NULL,
  from_me TINYINT(1) NOT NULL DEFAULT 0,
  author VARCHAR(80) NULL,
  author_name VARCHAR(150) NULL,
  type VARCHAR(20) NOT NULL DEFAULT 'text',
  body TEXT NULL,
  media_url VARCHAR(1000) NULL,
  thumb MEDIUMTEXT NULL,
  filename VARCHAR(255) NULL,
  ack VARCHAR(12) NULL,
  ts BIGINT NOT NULL DEFAULT 0,
  sent_by INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_msg (msg_id),
  KEY idx_chat (chat_id, ts),
  KEY idx_author (author)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- The phone's address book (from UltraMsg contacts).
CREATE TABLE IF NOT EXISTS cdb_wa_contacts_cache (
  id INT NOT NULL AUTO_INCREMENT,
  wa_id VARCHAR(80) NOT NULL,
  phone VARCHAR(32) NULL,
  name VARCHAR(190) NULL,
  pushname VARCHAR(190) NULL,
  is_business TINYINT(1) NOT NULL DEFAULT 0,
  is_my_contact TINYINT(1) NOT NULL DEFAULT 0,
  synced_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wa (wa_id),
  KEY idx_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Groups and their participants (JSON [{id, phone, admin}]).
CREATE TABLE IF NOT EXISTS cdb_wa_groups (
  chat_id VARCHAR(80) NOT NULL,
  name VARCHAR(190) NULL,
  participants MEDIUMTEXT NULL,
  participant_count INT NOT NULL DEFAULT 0,
  source VARCHAR(12) NOT NULL DEFAULT 'api',
  synced_at DATETIME NOT NULL,
  PRIMARY KEY (chat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Every export and every "save as contacts" (who, what, how many).
-- saved_count: numbers campaigns can reach (saved or updated, minus opted out);
-- opted_out_count: numbers saved as opted out (STOP).
CREATE TABLE IF NOT EXISTS cdb_wa_exports (
  id INT NOT NULL AUTO_INCREMENT,
  kind VARCHAR(20) NOT NULL,
  target VARCHAR(190) NULL,
  format VARCHAR(10) NOT NULL,
  row_count INT NOT NULL DEFAULT 0,
  saved_count INT NOT NULL DEFAULT 0,
  opted_out_count INT NOT NULL DEFAULT 0,
  user_id INT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Contacts saved from WhatsApp (chats, the address book, group participants).
-- The owner chose that campaigns may reach them (consent = 1, with a note);
-- a STOP from the number sets opted_out and nothing ever clears it except a
-- START from the same number. Campaign audiences read this table through
-- helpers/comms_campaigns.php cdp_cmpContactsInfo() (source filter:
-- whatsapp_group:<name>, whatsapp_contacts, whatsapp_chat).
CREATE TABLE IF NOT EXISTS cdb_comm_contacts (
  id INT NOT NULL AUTO_INCREMENT,
  phone VARCHAR(32) NOT NULL,
  name VARCHAR(190) NULL,
  email VARCHAR(190) NULL,
  source VARCHAR(190) NOT NULL,
  sources TEXT NULL,
  opted_out TINYINT(1) NOT NULL DEFAULT 0,
  opted_out_at DATETIME NULL,
  user_id INT NULL,
  consent TINYINT(1) NOT NULL DEFAULT 1,
  consent_note VARCHAR(255) NULL,
  created_by INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_phone (phone),
  KEY idx_source (source),
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Schema 2 (installations that ran the first version of this file):
-- ALTER TABLE cdb_wa_messages ADD KEY idx_author (author);
-- ALTER TABLE cdb_wa_exports ADD COLUMN opted_out_count INT NOT NULL DEFAULT 0 AFTER saved_count;
-- cdp_umEnsureTables() applies both when they are missing.


-- >>> migrations/2026_11_28_smart_routing.sql
-- Smart Routing (smart_routing.php, helpers/smart_routing.php): when a rider's route was saved or sent,
-- staff notes on a stop, and each staff member's starred riders. Idempotent. The same DDL also runs
-- from sr_ensureSchema() so the page installs itself. Routes, stops and vehicles stay in the
-- route planner tables (migrations/2026_11_26_route_planner.sql).
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_sr_route_sends (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 route_id INT UNSIGNED NOT NULL,
 kind VARCHAR(8) NOT NULL DEFAULT 'sent',
 route_version INT UNSIGNED NOT NULL DEFAULT 0,
 stops SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 channels_json TEXT NULL,
 actor_id INT NOT NULL,
 created_at DATETIME NOT NULL,
 KEY idx_sr_send_route (route_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_sr_stop_notes (
 stop_id INT UNSIGNED NOT NULL PRIMARY KEY,
 route_id INT UNSIGNED NOT NULL,
 request_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 note VARCHAR(1000) NOT NULL DEFAULT '',
 updated_by INT NOT NULL,
 updated_at DATETIME NOT NULL,
 KEY idx_sr_note_route (route_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_sr_favourites (
 user_id INT NOT NULL,
 driver_id INT NOT NULL,
 created_at DATETIME NOT NULL,
 PRIMARY KEY (user_id, driver_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_11_29_dev_evidence.sql
-- Append-only evidence revisions. Apply through the existing migration process.
CREATE TABLE IF NOT EXISTS cdb_dev_evidence (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    kind VARCHAR(20) NOT NULL,
    record_key VARCHAR(100) NOT NULL,
    title VARCHAR(190) NOT NULL,
    status VARCHAR(24) NOT NULL,
    severity VARCHAR(12) NOT NULL DEFAULT 'low',
    owner VARCHAR(120) NOT NULL,
    evidence_url VARCHAR(1000) NOT NULL,
    notes TEXT NOT NULL,
    measurements TEXT NOT NULL,
    observed_at DATETIME NOT NULL,
    review_on DATE NULL,
    actor_id INT NOT NULL,
    recorded_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_record (kind, record_key, id),
    KEY idx_observed (kind, observed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_11_29_rider_profiles.sql
-- Riders: licence / vehicle profile and the indexes that make the Riders pages fast.
-- helpers/rider_profile.php and views/sl/data/riders.php also apply these on first use.

CREATE TABLE IF NOT EXISTS cdb_rider_profiles (
    user_id INT NOT NULL,
    licence_no VARCHAR(40) NOT NULL DEFAULT '',
    licence_ref VARCHAR(40) NOT NULL DEFAULT '',
    licence_classes VARCHAR(20) NOT NULL DEFAULT '',      -- e.g. "A,B"
    date_of_birth DATE NULL,
    issue_date DATE NULL,
    expiry_date DATE NULL,
    first_renewal DATE NULL,
    second_renewal DATE NULL,
    nationality VARCHAR(40) NOT NULL DEFAULT 'Ghanaian',
    restrictions VARCHAR(40) NOT NULL DEFAULT '',         -- auto,glasses
    licence_front VARCHAR(255) NULL,                      -- driver_files/...
    licence_back VARCHAR(255) NULL,
    vehicle_make VARCHAR(60) NOT NULL DEFAULT '',
    vehicle_colour VARCHAR(30) NOT NULL DEFAULT '',
    emergency_name VARCHAR(120) NOT NULL DEFAULT '',
    emergency_phone VARCHAR(40) NOT NULL DEFAULT '',
    updated_by INT NULL,
    updated_at DATETIME NULL,
    PRIMARY KEY (user_id),
    KEY idx_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- The rider job query looks up the latest shipping address by tracking number and the time the
-- final status was reached; without these each job scanned the whole table (35 s for 37k jobs).
-- Safe to run again: each index is added only when it is missing (works on MySQL 8 and MariaDB).
SET @ix := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_address_shipments' AND INDEX_NAME = 'idx_as_track');
SET @sql := IF(@ix = 0, 'ALTER TABLE cdb_address_shipments ADD INDEX idx_as_track (order_track)', 'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

SET @ix := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track' AND INDEX_NAME = 'idx_track_order_status');
SET @sql := IF(@ix = 0, 'ALTER TABLE cdb_courier_track ADD INDEX idx_track_order_status (order_id, status_courier, t_date)', 'DO 0');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;


-- >>> migrations/2026_11_29_shield_console.sql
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


-- >>> migrations/2026_11_30_customer_workspace.sql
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


-- >>> migrations/2026_11_30_hrm_payroll.sql
-- =============================================================================
-- 2026-11-30  HR & Payroll (Ghana)
-- Run:  mysql -u USER -p DBNAME < migrations/2026_11_30_hrm_payroll.sql
--
-- Additive only: new cdb_hr_* tables, new permission rows, seed rows. Nothing
-- existing is dropped, renamed or retyped. HR data hangs off the existing
-- staff accounts (cdb_users.id) one-to-one, and reuses the existing branches
-- and countries (cdb_staff_branches / cdb_staff_countries), departments
-- (cdb_departments), shifts (cdb_staff_shifts) and the permission tables.
-- Safe to run again. helpers/hrm.php also applies this file on first use.
-- Rollback: database/rollback_2026_11_30_hrm_payroll.sql
--
-- MONEY: BIGINT pesewas (GHS 1.00 = 100). RATES: basis points or decimal text.
-- STATUTORY SEED DATA MUST BE VERIFIED against the official GRA / SSNIT
-- publications before go-live; every value is admin-editable and effective-dated.
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Employee profile: one row per existing staff account ------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_employees (
    user_id              INT NOT NULL,
    employee_no          VARCHAR(30) NULL,
    ghana_card_enc       TEXT NULL,               -- Ghana Card PIN (also the TIN), encrypted
    ghana_card_last4     VARCHAR(8) NULL,
    ssnit_no_enc         TEXT NULL,
    ssnit_last4          VARCHAR(8) NULL,
    tier2_trustee        VARCHAR(120) NULL,
    date_of_birth        DATE NULL,
    gender               VARCHAR(10) NULL,
    marital_status       VARCHAR(16) NULL,
    dependants           INT NOT NULL DEFAULT 0,
    children             INT NOT NULL DEFAULT 0,
    aged_dependants      INT NOT NULL DEFAULT 0,
    disabled             TINYINT(1) NOT NULL DEFAULT 0,
    next_of_kin          TEXT NULL,               -- JSON {name, relation, phone, address}
    emergency_contact    TEXT NULL,               -- JSON
    beneficiaries        TEXT NULL,               -- JSON [{name, relation, share}]
    hire_date            DATE NULL,
    confirmation_date    DATE NULL,
    probation_end        DATE NULL,
    contract_type        VARCHAR(20) NOT NULL DEFAULT 'permanent',   -- permanent|fixed_term|casual|intern|national_service
    contract_end         DATE NULL,
    grade                VARCHAR(20) NULL,
    step                 VARCHAR(10) NULL,
    job_title            VARCHAR(120) NULL,
    position_id          INT NULL,
    department_id        INT NULL,                -- cdb_departments.id
    branch_id            INT NULL,                -- cdb_staff_branches.id (offices in any country, e.g. a US office)
    cost_centre          VARCHAR(40) NULL,
    line_manager_id      INT NULL,                -- cdb_users.id
    work_location        VARCHAR(120) NULL,
    residency            VARCHAR(14) NOT NULL DEFAULT 'resident',    -- resident|non_resident
    is_junior            TINYINT(1) NOT NULL DEFAULT 0,             -- qualifies for the junior-staff overtime tax
    ssnit_exempt         TINYINT(1) NOT NULL DEFAULT 0,
    pay_group_id         INT NULL,
    pay_type             VARCHAR(10) NOT NULL DEFAULT 'salary',      -- salary|hourly|daily
    basic_salary         BIGINT NOT NULL DEFAULT 0,                  -- monthly, in the salary currency
    hourly_rate          BIGINT NOT NULL DEFAULT 0,                  -- personal default (a branch rate may apply)
    daily_rate           BIGINT NOT NULL DEFAULT 0,
    salary_currency      CHAR(3) NOT NULL DEFAULT 'GHS',             -- GHS|USD (converted per run)
    tier3_employee_bp    INT NOT NULL DEFAULT 0,
    tier3_employer_bp    INT NOT NULL DEFAULT 0,
    pay_method           VARCHAR(10) NOT NULL DEFAULT 'bank',        -- bank|momo|cash
    bank_name            VARCHAR(80) NULL,
    bank_branch          VARCHAR(80) NULL,
    bank_sort_code       VARCHAR(20) NULL,
    account_name         VARCHAR(120) NULL,
    account_no_enc       TEXT NULL,
    account_last4        VARCHAR(8) NULL,
    momo_provider        VARCHAR(20) NULL,                           -- mtn|telecel|at
    momo_no_enc          TEXT NULL,
    momo_last4           VARCHAR(8) NULL,
    status               VARCHAR(12) NOT NULL DEFAULT 'active',      -- active|suspended|exited
    exit_date            DATE NULL,
    exit_reason          VARCHAR(190) NULL,
    created_at           DATETIME NOT NULL,
    updated_at           DATETIME NOT NULL,
    updated_by           INT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_hr_empno (employee_no),
    KEY idx_hr_dept (department_id), KEY idx_hr_branch (branch_id), KEY idx_hr_mgr (line_manager_id), KEY idx_hr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_positions (
    id INT NOT NULL AUTO_INCREMENT, title VARCHAR(120) NOT NULL, department_id INT NULL, branch_id INT NULL, grade VARCHAR(20) NULL,
    headcount INT NOT NULL DEFAULT 1, reports_to INT NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_pos_dept (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_documents (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, doc_type VARCHAR(30) NOT NULL, title VARCHAR(160) NOT NULL, file_path VARCHAR(255) NULL,
    issue_date DATE NULL, expiry_date DATE NULL, reminder_days INT NOT NULL DEFAULT 30, uploaded_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_doc_user (user_id), KEY idx_doc_expiry (expiry_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_history (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, kind VARCHAR(20) NOT NULL,   -- hire|promotion|transfer|salary|acting|rate|status|exit
    effective_date DATE NOT NULL, old_value TEXT NULL, new_value TEXT NULL, note VARCHAR(255) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_hist_user (user_id, effective_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Second-person approvals: salary changes (single and bulk), payment details, profile updates
CREATE TABLE IF NOT EXISTS cdb_hr_change_requests (
    id INT NOT NULL AUTO_INCREMENT, kind VARCHAR(12) NOT NULL,                       -- salary|payment|profile
    user_id INT NOT NULL, batch_ref VARCHAR(30) NULL, payload MEDIUMTEXT NOT NULL,      -- JSON (payment payload encrypted)
    summary VARCHAR(255) NULL, effective_date DATE NULL, status VARCHAR(10) NOT NULL DEFAULT 'pending',
    requested_by INT NOT NULL, decided_by INT NULL, decided_at DATETIME NULL, decision_note VARCHAR(255) NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_cr_status (status, kind), KEY idx_cr_batch (batch_ref), KEY idx_cr_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Statutory tables (effective-dated) --------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_tax_bands (
    id INT NOT NULL AUTO_INCREMENT, table_code VARCHAR(30) NOT NULL, effective_from DATE NOT NULL, effective_to DATE NULL,
    seq INT NOT NULL, band_width BIGINT NULL, rate_bp INT NOT NULL, note VARCHAR(190) NULL, updated_by INT NULL, updated_at DATETIME NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_band (table_code, seq), KEY idx_band_eff (effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_statutory_rates (
    id INT NOT NULL AUTO_INCREMENT, rate_key VARCHAR(40) NOT NULL, label VARCHAR(120) NOT NULL, value VARCHAR(40) NOT NULL,
    unit VARCHAR(8) NOT NULL DEFAULT 'pct',              -- pct|money|count|text
    effective_from DATE NOT NULL, effective_to DATE NULL, note VARCHAR(190) NULL, updated_by INT NULL, updated_at DATETIME NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_rate (rate_key, effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Pay structure ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_pay_groups (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(80) NOT NULL, frequency VARCHAR(10) NOT NULL DEFAULT 'monthly',   -- monthly|weekly|daily
    currency CHAR(3) NOT NULL DEFAULT 'GHS', pay_day INT NOT NULL DEFAULT 25, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_pg_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_pay_elements (
    id INT NOT NULL AUTO_INCREMENT, code VARCHAR(30) NOT NULL, name VARCHAR(80) NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'earning',          -- earning|deduction
    category VARCHAR(12) NOT NULL DEFAULT 'allowance',    -- allowance|overtime|bonus|other|loan|advance|welfare|union|court|savings
    calc VARCHAR(12) NOT NULL DEFAULT 'fixed',            -- fixed|variable|pct_basic
    taxable_bp INT NOT NULL DEFAULT 10000,                -- 10000 fully taxable, 0 exempt, partial in between
    pensionable TINYINT(1) NOT NULL DEFAULT 0, recurring TINYINT(1) NOT NULL DEFAULT 1, on_payslip TINYINT(1) NOT NULL DEFAULT 1,
    priority INT NOT NULL DEFAULT 100, gl_account VARCHAR(30) NULL, active TINYINT(1) NOT NULL DEFAULT 1, is_system TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_el_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_employee_elements (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, element_id INT NOT NULL, amount BIGINT NOT NULL DEFAULT 0, pct_bp INT NOT NULL DEFAULT 0,
    effective_from DATE NOT NULL, effective_to DATE NULL, note VARCHAR(190) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ee_user (user_id, element_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Per-hour pay when a staff member is assigned to a branch / office (any country)
CREATE TABLE IF NOT EXISTS cdb_hr_branch_rates (
    id INT NOT NULL AUTO_INCREMENT, branch_id INT NOT NULL, user_id INT NOT NULL DEFAULT 0,   -- 0 = every staff member working at the branch
    job_title VARCHAR(120) NULL, hourly_rate BIGINT NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'GHS',
    overtime_multiplier_bp INT NOT NULL DEFAULT 15000, weekend_multiplier_bp INT NOT NULL DEFAULT 10000,
    effective_from DATE NOT NULL, effective_to DATE NULL, active TINYINT(1) NOT NULL DEFAULT 1, note VARCHAR(190) NULL,
    created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_br_rate (branch_id, user_id, effective_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_timesheets (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, branch_id INT NULL, work_date DATE NOT NULL,
    hours INT NOT NULL DEFAULT 0, overtime_hours INT NOT NULL DEFAULT 0,      -- hundredths of an hour (7.5 h = 750)
    source VARCHAR(10) NOT NULL DEFAULT 'manual', shift_id INT NULL, status VARCHAR(10) NOT NULL DEFAULT 'pending',
    note VARCHAR(190) NULL, approved_by INT NULL, approved_at DATETIME NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_ts_shift (shift_id), KEY idx_ts_user (user_id, work_date), KEY idx_ts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Leave (Labour Act 2003, Act 651) ------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_leave_types (
    id INT NOT NULL AUTO_INCREMENT, code VARCHAR(20) NOT NULL, name VARCHAR(80) NOT NULL, days_per_year DECIMAL(6,2) NOT NULL DEFAULT 0,
    accrual VARCHAR(10) NOT NULL DEFAULT 'yearly',        -- yearly|monthly|none
    carry_forward_max DECIMAL(6,2) NOT NULL DEFAULT 0, carry_expiry_months INT NOT NULL DEFAULT 3, paid TINYINT(1) NOT NULL DEFAULT 1,
    gender VARCHAR(6) NOT NULL DEFAULT 'any', contract_types VARCHAR(120) NOT NULL DEFAULT 'permanent,fixed_term',
    calendar_days TINYINT(1) NOT NULL DEFAULT 0, needs_document TINYINT(1) NOT NULL DEFAULT 0, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_lt_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_leave_requests (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, leave_type_id INT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL,
    days DECIMAL(6,2) NOT NULL, reason VARCHAR(255) NULL, status VARCHAR(16) NOT NULL DEFAULT 'pending_manager',   -- pending_manager|pending_hr|approved|rejected|cancelled
    manager_id INT NULL, manager_at DATETIME NULL, hr_id INT NULL, hr_at DATETIME NULL, comment VARCHAR(255) NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_lr_user (user_id, start_date), KEY idx_lr_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_leave_adjustments (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, leave_type_id INT NOT NULL, leave_year INT NOT NULL, days DECIMAL(6,2) NOT NULL,
    reason VARCHAR(190) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_la_user (user_id, leave_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_holidays (
    id INT NOT NULL AUTO_INCREMENT, holiday_date DATE NOT NULL, name VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_hol (holiday_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Payroll runs ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_payroll_runs (
    id INT NOT NULL AUTO_INCREMENT, ref VARCHAR(30) NOT NULL, period CHAR(7) NOT NULL, period_start DATE NOT NULL, period_end DATE NOT NULL,
    pay_group_id INT NULL, status VARCHAR(10) NOT NULL DEFAULT 'draft',          -- draft|approved|rejected|locked|reversed
    fx_usd BIGINT NOT NULL DEFAULT 0,                                             -- GHS pesewas per USD 1.00
    headcount INT NOT NULL DEFAULT 0, total_gross BIGINT NOT NULL DEFAULT 0, total_net BIGINT NOT NULL DEFAULT 0, total_paye BIGINT NOT NULL DEFAULT 0,
    total_ssnit BIGINT NOT NULL DEFAULT 0, total_employer BIGINT NOT NULL DEFAULT 0, flagged INT NOT NULL DEFAULT 0,
    notes VARCHAR(255) NULL, prepared_by INT NULL, prepared_at DATETIME NULL, approved_by INT NULL, approved_at DATETIME NULL,
    decision_note VARCHAR(255) NULL, locked_by INT NULL, locked_at DATETIME NULL, reversal_reason VARCHAR(255) NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_run_ref (ref), KEY idx_run_period (period, pay_group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_run_inputs (
    id INT NOT NULL AUTO_INCREMENT, run_id INT NOT NULL, user_id INT NOT NULL, element_id INT NULL, code VARCHAR(30) NOT NULL, name VARCHAR(80) NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'earning', category VARCHAR(12) NOT NULL DEFAULT 'other', amount BIGINT NOT NULL DEFAULT 0, hours INT NOT NULL DEFAULT 0,
    note VARCHAR(190) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_ri_run (run_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_payslips (
    id INT NOT NULL AUTO_INCREMENT, run_id INT NOT NULL, user_id INT NOT NULL, employee_no VARCHAR(30) NULL, employee_name VARCHAR(160) NULL,
    department_id INT NULL, branch_id INT NULL, cost_centre VARCHAR(40) NULL, pay_type VARCHAR(10) NULL, currency CHAR(3) NOT NULL DEFAULT 'GHS',
    hours INT NOT NULL DEFAULT 0, overtime_hours INT NOT NULL DEFAULT 0, hourly_rate BIGINT NOT NULL DEFAULT 0,
    basic BIGINT NOT NULL DEFAULT 0, allowances BIGINT NOT NULL DEFAULT 0, overtime BIGINT NOT NULL DEFAULT 0, bonus BIGINT NOT NULL DEFAULT 0,
    gross BIGINT NOT NULL DEFAULT 0, ssnit_base BIGINT NOT NULL DEFAULT 0, ssnit_employee BIGINT NOT NULL DEFAULT 0, ssnit_employer BIGINT NOT NULL DEFAULT 0, tier1 BIGINT NOT NULL DEFAULT 0,
    tier2 BIGINT NOT NULL DEFAULT 0, tier3_employee BIGINT NOT NULL DEFAULT 0, tier3_employer BIGINT NOT NULL DEFAULT 0, taxable BIGINT NOT NULL DEFAULT 0,
    reliefs BIGINT NOT NULL DEFAULT 0, chargeable BIGINT NOT NULL DEFAULT 0, paye BIGINT NOT NULL DEFAULT 0, overtime_tax BIGINT NOT NULL DEFAULT 0,
    bonus_tax BIGINT NOT NULL DEFAULT 0, other_deductions BIGINT NOT NULL DEFAULT 0, net BIGINT NOT NULL DEFAULT 0, employer_cost BIGINT NOT NULL DEFAULT 0,
    detail MEDIUMTEXT NULL, flags VARCHAR(255) NULL, pay_method VARCHAR(10) NULL, payment_status VARCHAR(10) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_slip (run_id, user_id), KEY idx_slip_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Loans and salary advances ------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_loans (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'loan',   -- loan|advance
    principal BIGINT NOT NULL, interest_bp INT NOT NULL DEFAULT 0, months INT NOT NULL DEFAULT 1, instalment BIGINT NOT NULL DEFAULT 0,
    total_repayable BIGINT NOT NULL DEFAULT 0, balance BIGINT NOT NULL DEFAULT 0, start_period CHAR(7) NULL, reason VARCHAR(255) NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'pending',   -- pending|approved|active|settled|rejected
    requested_by INT NULL, approved_by INT NULL, approved_at DATETIME NULL, disbursed_at DATETIME NULL, settled_at DATETIME NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_loan_user (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_loan_repayments (
    id INT NOT NULL AUTO_INCREMENT, loan_id INT NOT NULL, run_id INT NULL, period CHAR(7) NULL, amount BIGINT NOT NULL, method VARCHAR(10) NOT NULL DEFAULT 'payroll',
    created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_rep_run (loan_id, run_id), KEY idx_rep_loan (loan_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Seeds: pay group, elements, leave types, holidays ------------------------------
INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, created_at) SELECT 'Monthly staff', 'monthly', 'GHS', 25, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_groups WHERE name = 'Monthly staff');
INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, created_at) SELECT 'Hourly / branch staff', 'monthly', 'GHS', 28, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_groups WHERE name = 'Hourly / branch staff');
INSERT INTO cdb_hr_pay_groups (name, frequency, currency, pay_day, created_at) SELECT 'Daily-rated casuals', 'weekly', 'GHS', 5, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_groups WHERE name = 'Daily-rated casuals');

INSERT INTO cdb_hr_pay_elements (code, name, kind, category, calc, taxable_bp, pensionable, recurring, priority, is_system, created_at)
SELECT e.code, e.name, e.kind, e.category, e.calc, e.taxable_bp, e.pensionable, e.recurring, e.priority, e.is_system, NOW() FROM (
    SELECT 'BASIC' code, 'Basic Salary' name, 'earning' kind, 'other' category, 'fixed' calc, 10000 taxable_bp, 1 pensionable, 1 recurring, 1 priority, 1 is_system UNION ALL
    SELECT 'TRANSPORT', 'Transport Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 10, 0 UNION ALL
    SELECT 'HOUSING', 'Housing Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 11, 0 UNION ALL
    SELECT 'FUEL', 'Fuel Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 12, 0 UNION ALL
    SELECT 'UTILITY', 'Utility Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 13, 0 UNION ALL
    SELECT 'RISK', 'Risk Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 14, 0 UNION ALL
    SELECT 'RESPONSIBILITY', 'Responsibility Allowance', 'earning', 'allowance', 'fixed', 10000, 0, 1, 15, 0 UNION ALL
    SELECT 'OVERTIME', 'Overtime', 'earning', 'overtime', 'variable', 10000, 0, 0, 20, 1 UNION ALL
    SELECT 'BONUS', 'Bonus', 'earning', 'bonus', 'variable', 10000, 0, 0, 21, 1 UNION ALL
    SELECT 'LEAVE_ALLOW', 'Leave Allowance', 'earning', 'allowance', 'variable', 10000, 0, 0, 22, 0 UNION ALL
    SELECT 'THIRTEENTH', '13th Month', 'earning', 'bonus', 'variable', 10000, 0, 0, 23, 0 UNION ALL
    SELECT 'ARREARS', 'Salary Arrears', 'earning', 'other', 'variable', 10000, 1, 0, 24, 1 UNION ALL
    SELECT 'ADV_RECOVERY', 'Salary Advance Recovery', 'deduction', 'advance', 'variable', 0, 0, 0, 10, 1 UNION ALL
    SELECT 'LOAN', 'Loan Repayment', 'deduction', 'loan', 'variable', 0, 0, 0, 20, 1 UNION ALL
    SELECT 'COURT', 'Court Order', 'deduction', 'court', 'fixed', 0, 0, 1, 5, 0 UNION ALL
    SELECT 'WELFARE', 'Welfare', 'deduction', 'welfare', 'fixed', 0, 0, 1, 40, 0 UNION ALL
    SELECT 'UNION', 'Union Dues', 'deduction', 'union', 'fixed', 0, 0, 1, 41, 0 UNION ALL
    SELECT 'CREDIT_UNION', 'Credit Union', 'deduction', 'savings', 'fixed', 0, 0, 1, 42, 0
) e WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_pay_elements x WHERE x.code = e.code);

INSERT INTO cdb_hr_leave_types (code, name, days_per_year, accrual, carry_forward_max, paid, gender, contract_types, calendar_days, needs_document, created_at)
SELECT l.code, l.name, l.days, l.accrual, l.carry, l.paid, l.gender, l.ct, l.cal, l.doc, NOW() FROM (
    SELECT 'ANNUAL' code, 'Annual leave' name, 15 days, 'monthly' accrual, 5 carry, 1 paid, 'any' gender, 'permanent,fixed_term' ct, 0 cal, 0 doc UNION ALL
    SELECT 'SICK', 'Sick leave', 12, 'yearly', 0, 1, 'any', 'permanent,fixed_term,casual,intern,national_service', 0, 1 UNION ALL
    SELECT 'MATERNITY', 'Maternity leave (12 weeks)', 84, 'none', 0, 1, 'female', 'permanent,fixed_term,casual,intern,national_service', 1, 1 UNION ALL
    SELECT 'PATERNITY', 'Paternity leave', 5, 'yearly', 0, 1, 'male', 'permanent,fixed_term', 0, 0 UNION ALL
    SELECT 'COMPASSION', 'Compassionate leave', 5, 'yearly', 0, 1, 'any', 'permanent,fixed_term', 0, 0 UNION ALL
    SELECT 'STUDY', 'Study leave', 10, 'yearly', 0, 1, 'any', 'permanent', 0, 1 UNION ALL
    SELECT 'EXAM', 'Exam leave', 5, 'yearly', 0, 1, 'any', 'permanent,fixed_term', 0, 1 UNION ALL
    SELECT 'CASUAL', 'Casual leave', 3, 'yearly', 0, 1, 'any', 'permanent,fixed_term', 0, 0 UNION ALL
    SELECT 'UNPAID', 'Unpaid leave', 30, 'none', 0, 0, 'any', 'permanent,fixed_term,casual,intern,national_service', 0, 0
) l WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_leave_types x WHERE x.code = l.code);

INSERT INTO cdb_hr_holidays (holiday_date, name, created_at)
SELECT h.d, h.n, NOW() FROM (
    SELECT '2026-01-01' d, 'New Year''s Day' n UNION ALL
    SELECT '2026-01-07', 'Constitution Day' UNION ALL
    SELECT '2026-03-06', 'Independence Day' UNION ALL
    SELECT '2026-03-20', 'Eid al-Fitr (verify date)' UNION ALL
    SELECT '2026-04-03', 'Good Friday' UNION ALL
    SELECT '2026-04-06', 'Easter Monday' UNION ALL
    SELECT '2026-05-01', 'May Day' UNION ALL
    SELECT '2026-05-27', 'Eid al-Adha (verify date)' UNION ALL
    SELECT '2026-07-01', 'Republic Day' UNION ALL
    SELECT '2026-08-04', 'Founders'' Day' UNION ALL
    SELECT '2026-09-21', 'Kwame Nkrumah Memorial Day' UNION ALL
    SELECT '2026-12-04', 'Farmers'' Day' UNION ALL
    SELECT '2026-12-25', 'Christmas Day' UNION ALL
    SELECT '2026-12-26', 'Boxing Day'
) h WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_holidays x WHERE x.holiday_date = h.d);

-- Seeds: PAYE monthly bands (VERIFY against the official GRA schedule) -------------
-- 2026 table to 31 Aug 2026 (tax-free GHS 490). Kept so backdated recalculations work.
INSERT INTO cdb_hr_tax_bands (table_code, effective_from, effective_to, seq, band_width, rate_bp, note)
SELECT 'GH_2026A', '2026-01-01', '2026-08-31', b.seq, b.w, b.r, 'Seed: 2024-2026 monthly schedule' FROM (
    SELECT 1 seq, 49000 w, 0 r UNION ALL SELECT 2, 11000, 500 UNION ALL SELECT 3, 13000, 1000 UNION ALL SELECT 4, 316667, 1750 UNION ALL
    SELECT 5, 1600000, 2500 UNION ALL SELECT 6, 3052000, 3000 UNION ALL SELECT 7, NULL, 3500
) b WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_tax_bands x WHERE x.table_code = 'GH_2026A' AND x.seq = b.seq);
-- From 1 Sep 2026, Income Tax (Amendment) Act, 2026 (Act 1178). The 30 % band is
-- quoted as GHS 30,332 or 30,334 by secondary sources; 30,332 makes the top band
-- start exactly at GHS 50,000. Confirm with GRA before go-live.
INSERT INTO cdb_hr_tax_bands (table_code, effective_from, effective_to, seq, band_width, rate_bp, note)
SELECT 'GH_2026B', '2026-09-01', NULL, b.seq, b.w, b.r, 'Seed: Act 1178 monthly schedule (verify)' FROM (
    SELECT 1 seq, 58800 w, 0 r UNION ALL SELECT 2, 8000, 500 UNION ALL SELECT 3, 10000, 1000 UNION ALL SELECT 4, 290000, 1750 UNION ALL
    SELECT 5, 1600000, 2500 UNION ALL SELECT 6, 3033200, 3000 UNION ALL SELECT 7, NULL, 3500
) b WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_tax_bands x WHERE x.table_code = 'GH_2026B' AND x.seq = b.seq);

-- Seeds: statutory rates (VERIFY) ------------------------------------------------
INSERT INTO cdb_hr_statutory_rates (rate_key, label, value, unit, effective_from, note)
SELECT s.k, s.l, s.v, s.u, s.f, s.n FROM (
    SELECT 'ssnit_employee' k, 'SSNIT employee contribution' l, '5.5' v, 'pct' u, '2026-01-01' f, 'Of basic / pensionable pay' n UNION ALL
    SELECT 'ssnit_employer', 'Employer contribution', '13', 'pct', '2026-01-01', 'Not deducted from the employee' UNION ALL
    SELECT 'ssnit_tier1', 'Tier 1 (SSNIT) share of the 18.5%', '13.5', 'pct', '2026-01-01', 'Remainder goes to the Tier 2 trustee' UNION ALL
    SELECT 'ssnit_max_insurable', 'Maximum insurable earnings (monthly)', '69000', 'money', '2026-01-01', 'Max Tier 1 contribution GHS 9,315' UNION ALL
    SELECT 'ssnit_min_insurable', 'Minimum insurable earnings (monthly)', '587.78', 'money', '2026-01-01', 'Gives the GHS 79.35 minimum Tier 1 contribution' UNION ALL
    SELECT 'tier3_relief_cap', 'Tier 3 tax relief cap (of basic)', '16.5', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'nonresident_rate', 'Non-resident flat rate', '25', 'pct', '2026-01-01', 'No reliefs' UNION ALL
    SELECT 'overtime_threshold', 'Overtime low band (of monthly basic)', '50', 'pct', '2026-01-01', 'Qualifying junior staff' UNION ALL
    SELECT 'overtime_low_rate', 'Overtime tax up to the threshold', '5', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'overtime_high_rate', 'Overtime tax above the threshold', '10', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'overtime_junior_cap', 'Junior staff annual income limit', '18000', 'money', '2026-01-01', 'Above this, overtime is taxed as normal pay' UNION ALL
    SELECT 'bonus_threshold', 'Bonus threshold (of annual basic)', '15', 'pct', '2026-01-01', 'Excess joins chargeable income' UNION ALL
    SELECT 'bonus_rate', 'Bonus tax rate', '5', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'casual_mode', 'Casual worker treatment (paye|flat|exempt)', 'paye', 'text', '2026-01-01', '' UNION ALL
    SELECT 'casual_rate', 'Casual worker flat rate', '5', 'pct', '2026-01-01', 'Used when treatment is flat' UNION ALL
    SELECT 'relief_marriage', 'Marriage / responsibility relief (annual)', '1200', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_child', 'Child education relief per child (annual)', '600', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_child_max', 'Children counted for relief', '3', 'count', '2026-01-01', '' UNION ALL
    SELECT 'relief_aged', 'Aged dependant relief per person (annual)', '1000', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_aged_max', 'Aged dependants counted', '2', 'count', '2026-01-01', '' UNION ALL
    SELECT 'relief_old_age', 'Old age relief, 60+ (annual)', '1500', 'money', '2026-01-01', '' UNION ALL
    SELECT 'relief_disability', 'Disability relief (of assessable income)', '25', 'pct', '2026-01-01', '' UNION ALL
    SELECT 'min_wage_daily', 'National daily minimum wage', '21.77', 'money', '2026-01-01', 'Verify the 2026 NTC announcement'
) s WHERE NOT EXISTS (SELECT 1 FROM cdb_hr_statutory_rates x WHERE x.rate_key = s.k AND x.effective_from = s.f);

-- Permissions (existing RBAC tables; granted to Super admin 9 and Administrator 2) --
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'HRM_PAYROLL', 'HR, leave and payroll' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'hr_view' AS name, 'HR: see employees, dashboard and org chart' AS descr UNION ALL
    SELECT 'hr_employee_edit', 'HR: edit employee profiles, documents and history' UNION ALL
    SELECT 'salary_view_sensitive', 'HR: see salaries, bank, Ghana Card and SSNIT numbers unmasked' UNION ALL
    SELECT 'salary_change', 'HR: propose salary changes (single and bulk) and payment detail changes' UNION ALL
    SELECT 'salary_approve', 'HR: approve salary and payment detail changes (second person)' UNION ALL
    SELECT 'payroll_view', 'Payroll: see runs, payslips and reports' UNION ALL
    SELECT 'payroll_prepare', 'Payroll: create and compute runs, enter variable pay' UNION ALL
    SELECT 'payroll_approve', 'Payroll: approve or reject runs (not your own)' UNION ALL
    SELECT 'payroll_lock', 'Payroll: lock and reverse runs' UNION ALL
    SELECT 'leave_approve', 'Leave: approve leave as HR and manage balances' UNION ALL
    SELECT 'loan_approve', 'Loans: approve staff loans and salary advances' UNION ALL
    SELECT 'timesheet_approve', 'Time: approve timesheets and assign branch hourly rates' UNION ALL
    SELECT 'hr_settings', 'HR & Payroll settings, statutory rates and tax bands' UNION ALL
    SELECT 'hr_reports', 'HR & Payroll reports and statutory returns'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('hr_view','hr_employee_edit','salary_view_sensitive','salary_change','salary_approve','payroll_view','payroll_prepare','payroll_approve','payroll_lock','leave_approve','loan_approve','timesheet_approve','hr_settings','hr_reports')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_11_30_hrm_payroll', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_11_30_hrm_payroll');
SELECT 'ok: 2026_11_30_hrm_payroll' AS result;


-- >>> migrations/2026_11_30_internal_chat.sql
CREATE TABLE IF NOT EXISTS cdb_internal_chats (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 kind VARCHAR(8) NOT NULL, direct_key VARCHAR(50) NULL, title VARCHAR(120) NOT NULL DEFAULT '',
 owner_id INT NOT NULL, archived TINYINT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_direct(direct_key), KEY idx_updated(updated_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_members (
 chat_id BIGINT UNSIGNED NOT NULL,user_id INT NOT NULL,joined_at DATETIME NOT NULL,
 last_read_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(chat_id,user_id), KEY idx_user(user_id,chat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_messages (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,chat_id BIGINT UNSIGNED NOT NULL,
 sender_id INT NULL,client_key VARCHAR(64) NULL,kind VARCHAR(12) NOT NULL DEFAULT 'text',
 body TEXT NOT NULL,file_key CHAR(48) NULL,file_name VARCHAR(190) NULL,
 mime VARCHAR(80) NULL,bytes BIGINT UNSIGNED NULL,created_at DATETIME NOT NULL,
 UNIQUE KEY uq_retry(chat_id,sender_id,client_key),KEY idx_chat(chat_id,id),KEY idx_sender_time(sender_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,chat_id BIGINT UNSIGNED NOT NULL,
 actor_id INT NOT NULL,action VARCHAR(30) NOT NULL,detail TEXT NOT NULL,created_at DATETIME NOT NULL,
 KEY idx_chat(chat_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_12_01_accounting.sql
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


-- >>> migrations/2026_12_01_hrm_people_ops.sql
-- =============================================================================
-- 2026-12-01  HR & Payroll, part 2: work sign-in (office geofence), attendance,
-- performance appraisals, training, discipline / grievance cases, exits with
-- final settlement.
-- Run after 2026_11_30_hrm_payroll.sql:
--   mysql -u USER -p DBNAME < migrations/2026_12_01_hrm_people_ops.sql
-- Additive only and safe to run again. helpers/hrm.php also applies it.
-- Rollback: database/rollback_2026_12_01_hrm_people_ops.sql
-- =============================================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name VARCHAR(190) NOT NULL, applied_at DATETIME NOT NULL, PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Office location of each branch (Staff & Branches) for the sign-in geofence
CREATE TABLE IF NOT EXISTS cdb_hr_branch_geo (
    branch_id INT NOT NULL, lat DECIMAL(10,7) NOT NULL, lng DECIMAL(10,7) NOT NULL, radius_m INT NULL,   -- NULL = the default radius setting
    updated_by INT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (branch_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Work sessions: sign-in at the office (location checked) to sign-out / idle logout
CREATE TABLE IF NOT EXISTS cdb_hr_attendance (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, branch_id INT NULL, work_date DATE NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'ok',                 -- ok | denied | exempt
    sign_in_at DATETIME NOT NULL, sign_out_at DATETIME NULL, last_seen_at DATETIME NULL, sign_out_reason VARCHAR(12) NULL,   -- logout | idle | expired | next_login
    lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, accuracy_m INT NULL, distance_m INT NULL, ip VARCHAR(45) NULL, user_agent VARCHAR(190) NULL,
    note VARCHAR(190) NULL, minutes INT NULL, timesheet_id INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_att_user (user_id, work_date), KEY idx_att_open (user_id, sign_out_at), KEY idx_att_date (work_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Performance --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_appraisal_cycles (
    id INT NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, period_start DATE NOT NULL, period_end DATE NOT NULL,
    status VARCHAR(10) NOT NULL DEFAULT 'open', kpi_template TEXT NULL, created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_appraisals (
    id INT NOT NULL AUTO_INCREMENT, cycle_id INT NOT NULL, user_id INT NOT NULL, reviewer_id INT NULL,
    kpis MEDIUMTEXT NULL,                                   -- JSON [{name, weight, target, self, score}]
    self_comment TEXT NULL, reviewer_comment TEXT NULL, score DECIMAL(5,2) NULL, rating VARCHAR(20) NULL,
    increment_pct DECIMAL(5,2) NULL, bonus_amount BIGINT NULL, status VARCHAR(10) NOT NULL DEFAULT 'draft',   -- draft | self | review | final
    updated_by INT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), UNIQUE KEY uq_appr (cycle_id, user_id), KEY idx_appr_rev (reviewer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Training ----------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_trainings (
    id INT NOT NULL AUTO_INCREMENT, title VARCHAR(160) NOT NULL, provider VARCHAR(120) NULL, category VARCHAR(40) NULL,
    start_date DATE NULL, end_date DATE NULL, location VARCHAR(120) NULL, cost BIGINT NOT NULL DEFAULT 0, bond_months INT NOT NULL DEFAULT 0,
    certificate_months INT NOT NULL DEFAULT 0, status VARCHAR(10) NOT NULL DEFAULT 'planned', created_by INT NULL, created_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_tr_start (start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_hr_training_attendees (
    training_id INT NOT NULL, user_id INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'invited',   -- invited | attended | absent | passed | failed
    certificate_expiry DATE NULL, bond_end DATE NULL, note VARCHAR(190) NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (training_id, user_id), KEY idx_ta_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Discipline and grievance ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_cases (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'discipline',   -- discipline | grievance
    category VARCHAR(40) NULL, title VARCHAR(190) NOT NULL, details TEXT NULL, severity VARCHAR(8) NOT NULL DEFAULT 'medium',
    status VARCHAR(14) NOT NULL DEFAULT 'open',               -- open | investigating | hearing | closed
    outcome VARCHAR(190) NULL, sanction VARCHAR(40) NULL, assigned_to INT NULL, notes MEDIUMTEXT NULL,   -- JSON trail [{at, by, text}]
    opened_by INT NULL, opened_at DATETIME NOT NULL, closed_at DATETIME NULL,
    PRIMARY KEY (id), KEY idx_case_user (user_id), KEY idx_case_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Exits and final settlement ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS cdb_hr_exits (
    id INT NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, exit_type VARCHAR(20) NOT NULL,   -- resignation | termination | retirement | end_of_contract | redundancy | death
    notice_date DATE NOT NULL, last_day DATE NOT NULL, reason VARCHAR(255) NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'initiated',          -- initiated | clearance | settlement | completed | cancelled
    clearance MEDIUMTEXT NULL, interview MEDIUMTEXT NULL, settlement MEDIUMTEXT NULL, settlement_run_id INT NULL,
    initiated_by INT NULL, approved_by INT NULL, completed_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
    PRIMARY KEY (id), KEY idx_exit_user (user_id), KEY idx_exit_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Permissions (existing RBAC; granted to Super admin 9 and Administrator 2) ------------
INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'HRM_PAYROLL', 'HR, leave and payroll' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'HRM_PAYROLL' LIMIT 1);
INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'attendance_view' AS name, 'Attendance: see sign-ins, sign-outs and denied attempts' AS descr UNION ALL
    SELECT 'performance_manage', 'Performance: run appraisal cycles and finalise reviews' UNION ALL
    SELECT 'training_manage', 'Training: plan sessions, attendance, certificates and bonds' UNION ALL
    SELECT 'cases_manage', 'Discipline and grievance cases' UNION ALL
    SELECT 'exit_manage', 'Exits: clearance, final settlement and access removal'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('attendance_view','performance_manage','training_manage','cases_manage','exit_manage')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_01_hrm_people_ops', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_01_hrm_people_ops');
SELECT 'ok: 2026_12_01_hrm_people_ops' AS result;


-- >>> migrations/2026_12_01_internal_chat_plus.sql
CREATE TABLE IF NOT EXISTS cdb_internal_chat_polls (
 message_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, chat_id BIGINT UNSIGNED NOT NULL,
 question VARCHAR(300) NOT NULL, options TEXT NOT NULL, multi TINYINT NOT NULL DEFAULT 0,
 closed TINYINT NOT NULL DEFAULT 0, created_by INT NOT NULL, created_at DATETIME NOT NULL, closed_at DATETIME NULL,
 KEY idx_chat(chat_id, message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_votes (
 message_id BIGINT UNSIGNED NOT NULL, user_id INT NOT NULL, option_idx TINYINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
 PRIMARY KEY(message_id, user_id, option_idx)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_prefs (
 user_id INT NOT NULL PRIMARY KEY,
 chat_whatsapp TINYINT NOT NULL DEFAULT 1, chat_email TINYINT NOT NULL DEFAULT 1,
 announce_whatsapp TINYINT NOT NULL DEFAULT 1, announce_email TINYINT NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_notify_log (
 chat_id BIGINT UNSIGNED NOT NULL, user_id INT NOT NULL, at DATETIME NOT NULL,
 PRIMARY KEY(chat_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_12_02_accounting_settings_plus.sql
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
CREATE TABLE IF NOT EXISTS cdb_acc_is_mods (
 account_id INT PRIMARY KEY, label VARCHAR(160) NOT NULL DEFAULT '', grp VARCHAR(80) NOT NULL DEFAULT '', sort INT NOT NULL DEFAULT 0,
 active TINYINT NOT NULL DEFAULT 1, updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_acc_rebill (
 document_id BIGINT PRIMARY KEY, customer_id INT NOT NULL, status VARCHAR(10) NOT NULL DEFAULT 'eligible',
 journal_id BIGINT NULL UNIQUE, billed_run VARCHAR(40) NULL, marked_by INT NOT NULL, marked_at DATETIME NOT NULL,
 billed_by INT NULL, billed_at DATETIME NULL, INDEX(status, customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_12_02_cost_management.sql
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


-- >>> migrations/2026_12_02_file_sharing.sql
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


-- >>> migrations/2026_12_02_invoice_builder.sql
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


-- >>> migrations/2026_12_02_notice_board.sql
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


-- >>> migrations/2026_12_03_attendance.sql
-- Attendance module: ZKTeco ADMS devices, staff mapping, punches (device / app / manual),
-- shifts and rules, consolidated daily records and device commands.
CREATE TABLE IF NOT EXISTS cdb_att_devices (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, serial VARCHAR(64) NOT NULL,
 branch_id INT NULL, ip VARCHAR(64) NULL, firmware VARCHAR(120) NULL, active TINYINT NOT NULL DEFAULT 1,
 last_seen DATETIME NULL, last_log DATETIME NULL, created_by INT NULL, created_at DATETIME NOT NULL,
 UNIQUE KEY uq_serial (serial)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_unknown_devices (
 serial VARCHAR(64) PRIMARY KEY, ip VARCHAR(64) NULL, first_seen DATETIME NOT NULL, last_seen DATETIME NOT NULL, hits INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_device_users (
 device_id INT NOT NULL, pin VARCHAR(32) NOT NULL, name VARCHAR(120) NOT NULL DEFAULT '', privilege INT NOT NULL DEFAULT 0,
 card VARCHAR(64) NULL, updated_at DATETIME NOT NULL, PRIMARY KEY (device_id, pin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_staff_map (
 user_id INT PRIMARY KEY, pin VARCHAR(32) NOT NULL, updated_by INT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_pin (pin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_punches (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, source VARCHAR(8) NOT NULL, source_key CHAR(40) NOT NULL,
 device_id INT NULL, pin VARCHAR(32) NULL, user_id INT NULL, punched_at DATETIME NOT NULL,
 direction VARCHAR(4) NOT NULL DEFAULT 'auto', verify VARCHAR(16) NULL,
 lat DECIMAL(10,7) NULL, lng DECIMAL(10,7) NULL, accuracy_m INT NULL, distance_m INT NULL, branch_id INT NULL,
 note VARCHAR(255) NULL, created_by INT NULL, created_at DATETIME NOT NULL, voided TINYINT NOT NULL DEFAULT 0,
 UNIQUE KEY uq_source (source_key), KEY idx_user_time (user_id, punched_at), KEY idx_pin_time (pin, punched_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_shifts (
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, start_time TIME NOT NULL, end_time TIME NOT NULL,
 break_min INT NOT NULL DEFAULT 60, grace_late_min INT NOT NULL DEFAULT 10, grace_early_min INT NOT NULL DEFAULT 10,
 half_day_pct INT NOT NULL DEFAULT 50, workdays VARCHAR(20) NOT NULL DEFAULT '1,2,3,4,5', is_default TINYINT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO cdb_att_shifts (name, start_time, end_time, break_min, grace_late_min, grace_early_min, half_day_pct, workdays, is_default, created_at)
 SELECT 'Office day (8:00 – 17:00)', '08:00:00', '17:00:00', 60, 10, 10, 50, '1,2,3,4,5', 1, NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_att_shifts);
CREATE TABLE IF NOT EXISTS cdb_att_shift_assign (
 user_id INT PRIMARY KEY, shift_id INT NOT NULL, updated_by INT NULL, updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_daily (
 user_id INT NOT NULL, work_date DATE NOT NULL, shift_id INT NULL, first_in DATETIME NULL, last_out DATETIME NULL,
 punches INT NOT NULL DEFAULT 0, worked_min INT NOT NULL DEFAULT 0, expected_min INT NOT NULL DEFAULT 0,
 late_min INT NOT NULL DEFAULT 0, early_min INT NOT NULL DEFAULT 0, variance_min INT NOT NULL DEFAULT 0,
 status VARCHAR(12) NOT NULL, is_late TINYINT NOT NULL DEFAULT 0, is_early TINYINT NOT NULL DEFAULT 0,
 sources VARCHAR(40) NOT NULL DEFAULT '', computed_at DATETIME NOT NULL,
 PRIMARY KEY (user_id, work_date), KEY idx_date_status (work_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_commands (
 id INT AUTO_INCREMENT PRIMARY KEY, device_id INT NOT NULL, user_id INT NULL, command VARCHAR(500) NOT NULL, kind VARCHAR(20) NOT NULL,
 status VARCHAR(10) NOT NULL DEFAULT 'pending', return_code VARCHAR(20) NULL, created_by INT NULL, created_at DATETIME NOT NULL,
 sent_at DATETIME NULL, executed_at DATETIME NULL, failed_at DATETIME NULL, KEY idx_dev_status (device_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_audit (
 id BIGINT AUTO_INCREMENT PRIMARY KEY, actor INT NULL, action VARCHAR(40) NOT NULL, entity VARCHAR(40) NOT NULL, entity_id VARCHAR(64) NOT NULL,
 detail TEXT NULL, created_at DATETIME NOT NULL, KEY idx_entity (entity, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_att_settings (
 k VARCHAR(60) PRIMARY KEY, v VARCHAR(255) NOT NULL, updated_by INT NULL, updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT IGNORE INTO cdb_att_settings (k, v) VALUES ('app_checkin', '1'), ('radius_m', '20'), ('max_accuracy_m', '50'), ('allow_unassigned_office', '0'), ('min_gap_min', '2');


-- >>> migrations/2026_12_10_delivery_offers.sql
-- Delivery offers: a link sent to a customer whose parcels are ready but who has not asked for door delivery.
-- The link opens delivery_offer.php?t=<token> (no sign-in): choose a location, see the price, approve.
CREATE TABLE IF NOT EXISTS cdb_delivery_offers (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  token char(40) NOT NULL,
  customer_id int(11) NOT NULL,
  parcel_json text NOT NULL,
  channels varchar(60) NOT NULL DEFAULT '',
  sent_by int(11) DEFAULT NULL,
  created_at datetime NOT NULL DEFAULT current_timestamp(),
  expires_at datetime NOT NULL,
  opened_at datetime DEFAULT NULL,
  request_id bigint(20) unsigned DEFAULT NULL,
  declined_at datetime DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY offer_token (token),
  KEY offer_customer (customer_id, created_at),
  KEY offer_request (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- >>> migrations/2026_12_15_forensics.sql
-- Forensics (Insights › Forensics, forensics.php): permissions only. The page reads existing tables and writes nothing.
-- Safe to run more than once.

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);

INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'view_forensics' AS name, 'Forensics: trace packages, staff, customers and days across every log' AS descr UNION ALL
    SELECT 'use_forensics_ai', 'Forensics: ask the AI for written summaries'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);

INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('view_forensics', 'use_forensics_ai')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_15_forensics', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_15_forensics');
SELECT 'ok: 2026_12_15_forensics' AS result;


-- >>> migrations/2026_12_15_log_center.sql
-- Log Center (log_center.php): saved queries with optional alert thresholds, the AI run history,
-- and alerts fired by cron/log_center_alerts.php. helpers/log_intel.php also creates these on first use.
CREATE TABLE IF NOT EXISTS cdb_log_saved_queries (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, source VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL,
  query TEXT NOT NULL, shared TINYINT(1) NOT NULL DEFAULT 0, pinned TINYINT(1) NOT NULL DEFAULT 0,
  alert_threshold INT NULL, alert_window VARCHAR(10) NULL, alert_last_at DATETIME NULL, alert_last_value INT NULL,
  runs INT NOT NULL DEFAULT 0, last_run_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  PRIMARY KEY (id), KEY idx_user (user_id, source), KEY idx_shared (shared, source)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_log_ai_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, source VARCHAR(20) NOT NULL, mode VARCHAR(12) NOT NULL,
  question TEXT NULL, queries TEXT NULL, answer MEDIUMTEXT NULL, ok TINYINT(1) NOT NULL DEFAULT 1, model VARCHAR(100) NULL,
  took_ms INT NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY idx_user (user_id, created_at), KEY idx_source (source, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_log_alerts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, query_id INT UNSIGNED NOT NULL, source VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL,
  value INT NOT NULL, threshold INT NOT NULL, query TEXT NULL, seen TINYINT(1) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL,
  PRIMARY KEY (id), KEY idx_query (query_id, created_at), KEY idx_seen (seen, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cdb_schema_migrations(name,applied_at) SELECT '2026_12_15_log_center',NOW() FROM DUAL
 WHERE NOT EXISTS(SELECT 1 FROM cdb_schema_migrations WHERE name='2026_12_15_log_center');


-- >>> migrations/2026_12_16_main_schema_parity.sql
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


-- >>> migrations/2026_12_17_king_learning.sql
-- Mr. GEE learns from the team (helpers/support_learn.php creates these too, on first use).
CREATE TABLE IF NOT EXISTS cdb_cs_learned (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      question TEXT NOT NULL,
      question_key VARCHAR(191) NOT NULL DEFAULT '',
      answer TEXT NULL,
      status ENUM('unanswered','suggested','approved','dismissed') NOT NULL DEFAULT 'unanswered',
      source ENUM('unanswered','staff_reply','manual') NOT NULL DEFAULT 'unanswered',
      conversation_id INT UNSIGNED NULL, ticket_id INT UNSIGNED NULL, message_id INT UNSIGNED NULL,
      customer_id INT UNSIGNED NULL, answered_by INT UNSIGNED NULL, approved_by INT UNSIGNED NULL,
      times_asked INT UNSIGNED NOT NULL DEFAULT 1, times_used INT UNSIGNED NOT NULL DEFAULT 0,
      helpful INT UNSIGNED NOT NULL DEFAULT 0, not_helpful INT UNSIGNED NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
      KEY idx_status (status, updated_at), KEY idx_key (question_key), KEY idx_conv (conversation_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_cs_king_votes (
      message_id INT UNSIGNED NOT NULL PRIMARY KEY,
      conversation_id INT UNSIGNED NOT NULL, customer_id INT UNSIGNED NOT NULL,
      helpful TINYINT(1) NOT NULL, created_at DATETIME NOT NULL,
      KEY idx_at (created_at)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- >>> migrations/2026_12_17_shipment_type_required.sql
-- Every shipment has a shipment type (cdb_category). Rows saved without one, or with a type that
-- no longer exists, get the default for their table: Air Freight for courier shipments,
-- Ocean Freight for customer packages. Rows that already have a valid type are not touched.
-- New and edited rows are enforced in helpers/querys.php (cdp_shipTypeEnforce / cdp_shipTypeKeep).
UPDATE cdb_add_order a
   SET a.order_item_category = COALESCE((SELECT id FROM cdb_category WHERE id = 26), (SELECT MIN(id) FROM cdb_category WHERE LOWER(name_item) LIKE '%air%'))
 WHERE a.order_item_category IS NULL OR a.order_item_category = 0
    OR a.order_item_category NOT IN (SELECT id FROM cdb_category);

UPDATE cdb_customers_packages p
   SET p.order_item_category = COALESCE((SELECT id FROM cdb_category WHERE id = 27), (SELECT MIN(id) FROM cdb_category WHERE LOWER(name_item) REGEXP 'ocean|sea|marit'))
 WHERE p.order_item_category IS NULL OR p.order_item_category = 0
    OR p.order_item_category NOT IN (SELECT id FROM cdb_category);


-- >>> migrations/2026_12_18_campaign_monitor.sql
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


-- >>> migrations/2026_12_18_promos.sql
-- Promotions shown to customers (ribbon, dashboard hero, calculator and new-shipment prices).
-- The app also creates this table on first use (helpers/promos.php, cdp_promoEnsure).
CREATE TABLE IF NOT EXISTS cdb_promos (
    id INT NOT NULL AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    headline VARCHAR(190) NOT NULL DEFAULT '',
    details TEXT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'percent',
    value DECIMAL(12,2) NOT NULL DEFAULT 0,
    category_id INT NOT NULL DEFAULT 0,
    origin_id INT NOT NULL DEFAULT 0,
    destiny_id INT NOT NULL DEFAULT 0,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    theme VARCHAR(12) NOT NULL DEFAULT 'sunset',
    code VARCHAR(40) NOT NULL DEFAULT '',
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_live (active, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- >>> migrations/2026_12_18_support_message_automations.sql
-- =============================================================================
-- 2026-12-18  Support > Automate: customer-message pack
-- 29 shared saved replies plus 30 more ready-made rules (50 in all with the 20 from
-- 2026_11_08_support_rule_templates.sql). Rules are installed as DRAFTS: nothing runs
-- until an admin reviews and publishes each one. Also points the three older drafts
-- that send a saved reply at a real reply. Safe to run again.
-- Source of truth: helpers/support.php cdp_csSavedReplyTemplates() / cdp_csRuleTemplates().
-- Run: mysql -u USER -p DBNAME < migrations/2026_12_18_support_message_automations.sql
-- =============================================================================
SET NAMES utf8mb4;

-- Saved replies ---------------------------------------------------------------
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'We have your message', 'Hi {first_name}, thanks for contacting {site_name}. We have your message ({ticket_ref}) and a member of the team will reply here shortly. You do not need to send it again.', '/received', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/received');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Weekend: we will reply on Monday', 'Hi {first_name}, thanks for your message ({ticket_ref}). Our support team is away for the weekend and will reply on the next business day. If it is about a shipment, keep your tracking number handy so we can help you quickly.', '/after-hours', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/after-hours');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Are you still there?', 'Hi {first_name}, we are following up on {ticket_ref}. We are waiting for your reply to continue. Just answer this message and we will pick it up from here.', '/still-there', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/still-there');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Closing this request', 'Hi {first_name}, we have not heard back about {ticket_ref}, so we are closing it for now. If you still need help, reply to this message and it will reopen with all the details.', '/closing', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/closing');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Please send your tracking number', 'Hi {first_name}, to check this for you we need the tracking number. You will find it on your receipt, under Track my parcels in your account, and in the message we sent when the package was received.', '/need-tracking', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/need-tracking');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Checking where your parcel is', 'Hi {first_name}, thanks. We are checking the latest scan for your parcel now and will update you here. You can also follow it any time under Track my parcels in your account.', '/where-is-it', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/where-is-it');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Store says delivered, not in your account yet', 'Hi {first_name}, sorry about the worry. Please send us the store''s carrier tracking number (UPS, FedEx, USPS, DHL or Amazon) and a screenshot of the order showing the shipping address. We will check it against what our US warehouse received and get back to you.', '/delivered-not-received', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/delivered-not-received');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Your shipping address abroad', 'Hi {first_name}, your overseas shipping addresses are on your Dashboard when you sign in, each with your locker number. Always copy the address exactly as shown, including the locker number, so the warehouse can match the package to you.', '/mailbox', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/mailbox');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Customs and duty', 'Hi {first_name}, customs duty is set by the Ghana Revenue Authority from the item type and declared value, not by us. We clear the shipment for you and show any duty on your bill before you pay, so there are no surprises at collection.', '/customs', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/customs');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Pickup request received', 'Hi {first_name}, we have your pickup request. Our dispatch team will confirm a time with you shortly. Please have the items packed and labelled with your name and phone number.', '/pickup', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/pickup');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Address change on hold', 'Hi {first_name}, we have put the delivery on hold while we confirm the new address. Please reply with the full address, a landmark and a phone number the rider can call. We will confirm before anything leaves.', '/address-change', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/address-change');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'How to pay your bill', 'Hi {first_name}, you can pay online from My bills: mobile money through Paystack or Hubtel in cedis, or PayPal in US dollars if you are paying from the US. You can also pay by cash, MoMo or card at our office. Your packages are released as soon as the payment is confirmed.', '/how-to-pay', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/how-to-pay');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Checking your payment', 'Hi {first_name}, thanks for paying. We are matching your payment to your bill now. To speed this up, please send the transaction ID or a screenshot of the payment confirmation.', '/payment-check', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/payment-check');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Refund request received', 'Hi {first_name}, we have your refund request ({ticket_ref}). Our billing team is checking the payment and will confirm the amount and timing here. Refunds go back to the method you paid with.', '/refund', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/refund');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Lost or damaged: what we need', 'Hi {first_name}, we are sorry to hear this. Please send photos of the item and the packaging (all sides and the label), the purchase receipt or invoice, and a short description of what happened. We will open a claim as soon as we have them.', '/damage', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/damage');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Items we cannot ship', 'Hi {first_name}, some items cannot go by air or need special handling, for example loose lithium batteries, perfume, aerosols, flammable liquids and some foods and medicines. Tell us exactly what the item is and we will confirm whether it can ship and how.', '/cannot-ship', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/cannot-ship');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Rates and quotes', 'Hi {first_name}, happy to quote. Reply with what the item is, its weight and size (or the store link), and whether you prefer air or sea, and we will send you the price.', '/rates', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/rates');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Air or sea?', 'Hi {first_name}, air freight is the fastest and suits small or urgent items. Sea freight takes longer but is much cheaper for heavy or bulky items. Each shipment shows its expected arrival in your account once it is on the way.', '/air-or-sea', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/air-or-sea');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Combining packages', 'Hi {first_name}, yes, we can combine your packages into one shipment to save on cost. Tell us which tracking numbers to combine and we will hold them at the warehouse until they have all arrived.', '/combine', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/combine');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Collecting your package', 'Hi {first_name}, when your package is ready for collection you will get a message. Please bring your tracking number and a valid ID, and make sure the bill is paid so we can release it straight away.', '/collect', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/collect');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Delivery to your door', 'Hi {first_name}, we can deliver to your address. Once your package is ready, use Request delivery in your account or reply here with the address and a phone number, and we will send you the delivery fee and a time.', '/home-delivery', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/home-delivery');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Login and code help', 'Hi {first_name}, please use Forgot password on the sign-in page to set a new password. If the code does not arrive, check that your phone number and e-mail are correct and wait a minute before asking again. Reply here if it still does not work.', '/login', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/login');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Updating your account', 'Hi {first_name}, you can change most details under My account > Profile. For a new name or phone number on shipments already on the way, reply here with the tracking numbers and the new details and we will update them.', '/account-update', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/account-update');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Business and bulk shipping', 'Hi {first_name}, thanks for your interest in shipping with us as a business. A member of our business team will contact you to understand your volumes and offer the right rates. Feel free to share your usual weights, routes and how often you ship.', '/business', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/business');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'We are sorry', 'Hi {first_name}, we are sorry about your experience. Your message ({ticket_ref}) has gone straight to a team lead, who will look into it and reply to you personally.', '/sorry', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/sorry');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Invoice or receipt copy', 'Hi {first_name}, you can download your invoices and receipts from My bills in your account. If you need one with company details on it, reply with the name and address to show and we will send it.', '/invoice', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/invoice');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Package on hold or in storage', 'Hi {first_name}, we are checking why your package is on hold and will tell you here what is needed to release it. Packages left after they are ready may attract storage charges, so we will let you know straight away.', '/on-hold', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/on-hold');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'Update on a delay', 'Hi {first_name}, sorry for the wait. We are checking the latest status of your shipment with the team and will update you here as soon as we know more.', '/delay', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/delay');
INSERT INTO cdb_cs_canned (title, body, shortcut, shared, created_at, updated_at)
SELECT 'A person is on it', 'Hi {first_name}, a member of our team is taking over your conversation now and will reply here. Thanks for your patience.', '/person', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_canned WHERE shortcut = '/person');

-- Rules (drafts) --------------------------------------------------------------
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Reopened with nobody on it: assign', 'automation', 'ticket.reopened', 'all', '[{"field":"assignee","op":"is","value":"none"}]', '[{"type":"auto_assign","value":"least_loaded"},{"type":"add_tag","value":"reopened"}]', 'draft', 110, 0, 1, 1, 0, 0, 'reopened_assign', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'reopened_assign');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Shipment question without a tracking number: ask for it', 'automation', 'ticket.created', 'all', '[{"field":"category","op":"is","value":"shipment"},{"field":"has_link","op":"is","value":"none"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/need-tracking'), '"},{"type":"add_tag","value":"needs-tracking"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'need_tracking', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'need_tracking');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Where is my parcel: tell them we are checking', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"where is my"},{"field":"message","op":"contains","value":"tracking"},{"field":"message","op":"contains","value":"not moved"},{"field":"message","op":"contains","value":"no update"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/where-is-it'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'tracking_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'tracking_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Store says delivered, not in the account', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"says delivered"},{"field":"message","op":"contains","value":"shows delivered"},{"field":"message","op":"contains","value":"marked delivered"},{"field":"message","op":"contains","value":"amazon delivered"}]', CONCAT('[{"type":"set_category","value":"warehouse"},{"type":"set_priority","value":"high"},{"type":"add_tag","value":"warehouse-check"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/delivered-not-received'), '"},{"type":"create_task","value":"Match the store tracking number against warehouse receipts | 24"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'store_delivered', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'store_delivered');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Customs and duty: send the explainer', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"customs"},{"field":"message","op":"contains","value":"duty"},{"field":"message","op":"contains","value":"clearance"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/customs'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'customs_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'customs_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Pickup request: confirm we have it', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"pickup request"},{"field":"message","op":"contains","value":"request a pickup"},{"field":"message","op":"contains","value":"book a pickup"},{"field":"message","op":"contains","value":"pick up my"},{"field":"message","op":"contains","value":"come and collect"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/pickup'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'pickup_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'pickup_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Address change: hold and ask for details', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"wrong address"},{"field":"message","op":"contains","value":"change address"},{"field":"message","op":"contains","value":"change my address"},{"field":"message","op":"contains","value":"new address"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/address-change'), '"},{"type":"create_task","value":"Hold the delivery until the new address is confirmed | 2"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'address_change_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'address_change_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'How do I pay: send the payment options', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"how to pay"},{"field":"message","op":"contains","value":"how do i pay"},{"field":"message","op":"contains","value":"pay with momo"},{"field":"message","op":"contains","value":"mobile money"},{"field":"message","op":"contains","value":"paypal"},{"field":"message","op":"contains","value":"pay online"}]', CONCAT('[{"type":"set_category","value":"billing"},{"type":"add_tag","value":"payment-help"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/how-to-pay'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'how_to_pay', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'how_to_pay');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Paid but still owing: check the payment', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"paid but"},{"field":"message","op":"contains","value":"payment not showing"},{"field":"message","op":"contains","value":"not reflecting"},{"field":"message","op":"contains","value":"still owing"},{"field":"message","op":"contains","value":"already paid"}]', CONCAT('[{"type":"set_category","value":"billing"},{"type":"set_priority","value":"high"},{"type":"add_tag","value":"payment-check"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/payment-check'), '"},{"type":"create_task","value":"Match the payment to the bill in the Financial Sheet | 4"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'payment_missing', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'payment_missing');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Refund request: billing and leads', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"refund"},{"field":"message","op":"contains","value":"money back"},{"field":"message","op":"contains","value":"reimburse"}]', CONCAT('[{"type":"set_category","value":"billing"},{"type":"add_tag","value":"refund"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/refund'), '"},{"type":"notify_leads","value":"Refund requested"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'refund_request', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'refund_request');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Lost or damaged: ask for photos and receipt', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"damaged"},{"field":"message","op":"contains","value":"broken"},{"field":"message","op":"contains","value":"missing item"},{"field":"message","op":"contains","value":"lost my"},{"field":"message","op":"contains","value":"arrived open"}]', CONCAT('[{"type":"set_category","value":"claim"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/damage'), '"},{"type":"create_task","value":"Open a claim once photos and receipt arrive | 24"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'damage_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'damage_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Can I ship this item?', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"can i ship"},{"field":"message","op":"contains","value":"can you ship"},{"field":"message","op":"contains","value":"allowed to ship"},{"field":"message","op":"contains","value":"battery"},{"field":"message","op":"contains","value":"batteries"},{"field":"message","op":"contains","value":"perfume"},{"field":"message","op":"contains","value":"lithium"},{"field":"message","op":"contains","value":"liquid"}]', CONCAT('[{"type":"add_tag","value":"item-check"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/cannot-ship'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'restricted_items', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'restricted_items');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Price questions: ask for details to quote', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"how much"},{"field":"message","op":"contains","value":"price"},{"field":"message","op":"contains","value":"quote"},{"field":"message","op":"contains","value":"shipping cost"},{"field":"message","op":"contains","value":"cost to ship"},{"field":"message","op":"contains","value":"per kg"},{"field":"message","op":"contains","value":"per pound"}]', CONCAT('[{"type":"add_tag","value":"pricing"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/rates'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'rates_quote', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'rates_quote');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Air or sea, how long: explain the choice', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"air or sea"},{"field":"message","op":"contains","value":"sea or air"},{"field":"message","op":"contains","value":"sea freight"},{"field":"message","op":"contains","value":"air freight"},{"field":"message","op":"contains","value":"how long does"},{"field":"message","op":"contains","value":"how many days"}]', CONCAT('[{"type":"add_tag","value":"transit-time"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/air-or-sea'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'air_or_sea', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'air_or_sea');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Combine packages into one shipment', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"combine"},{"field":"message","op":"contains","value":"consolidate"},{"field":"message","op":"contains","value":"ship together"},{"field":"message","op":"contains","value":"in one box"}]', CONCAT('[{"type":"set_category","value":"warehouse"},{"type":"add_tag","value":"consolidation"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/combine'), '"},{"type":"create_task","value":"Hold the listed packages for consolidation | 24"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'combine_packages', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'combine_packages');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Collecting a package: what to bring', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"ready for pickup"},{"field":"message","op":"contains","value":"ready for collection"},{"field":"message","op":"contains","value":"collect my"},{"field":"message","op":"contains","value":"where is your office"},{"field":"message","op":"contains","value":"opening hours"}]', CONCAT('[{"type":"set_category","value":"delivery"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/collect'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'collect_info', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'collect_info');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Delivery to my door', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"deliver to my"},{"field":"message","op":"contains","value":"home delivery"},{"field":"message","op":"contains","value":"doorstep"},{"field":"message","op":"contains","value":"deliver it to"}]', CONCAT('[{"type":"set_category","value":"delivery"},{"type":"add_tag","value":"delivery-request"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/home-delivery'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'home_delivery', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'home_delivery');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Login or code trouble: send the steps', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"password"},{"field":"message","op":"contains","value":"otp"},{"field":"message","op":"contains","value":"cannot log"},{"field":"message","op":"contains","value":"can''t log"},{"field":"message","op":"contains","value":"verification code"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/login'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'login_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'login_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Change my phone, e-mail or name', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"change my phone"},{"field":"message","op":"contains","value":"change my number"},{"field":"message","op":"contains","value":"update my email"},{"field":"message","op":"contains","value":"change my email"},{"field":"message","op":"contains","value":"change my name"},{"field":"message","op":"contains","value":"update my details"}]', CONCAT('[{"type":"set_category","value":"account"},{"type":"add_tag","value":"account-update"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/account-update'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'account_update', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'account_update');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Business enquiry: thank them and hand to sales', 'automation', 'ticket.created', 'any', '[{"field":"category","op":"is","value":"business"},{"field":"message","op":"contains","value":"bulk"},{"field":"message","op":"contains","value":"wholesale"},{"field":"message","op":"contains","value":"my business"},{"field":"message","op":"contains","value":"for my shop"},{"field":"message","op":"contains","value":"container"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/business'), '"},{"type":"create_task","value":"Call the business customer about volumes and rates | 24"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'business_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'business_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Complaint: apologise and escalate', 'automation', 'ticket.created', 'any', '[{"field":"category","op":"is","value":"complaint"},{"field":"message","op":"contains","value":"complain"},{"field":"message","op":"contains","value":"terrible"},{"field":"message","op":"contains","value":"worst"},{"field":"message","op":"contains","value":"disappointed"},{"field":"message","op":"contains","value":"unacceptable"},{"field":"message","op":"contains","value":"very bad service"}]', CONCAT('[{"type":"set_category","value":"complaint"},{"type":"set_priority","value":"high"},{"type":"add_tag","value":"complaint"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/sorry'), '"},{"type":"notify_leads","value":"Customer complaint"},{"type":"ai_summarize","value":""}]'), 'draft', 110, 0, 1, 1, 0, 0, 'complaint', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'complaint');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Legal or police mention: urgent for leads', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"lawyer"},{"field":"message","op":"contains","value":"take you to court"},{"field":"message","op":"contains","value":"legal action"},{"field":"message","op":"contains","value":"police"}]', '[{"type":"set_priority","value":"urgent"},{"type":"add_tag","value":"legal"},{"type":"notify_leads","value":"Customer mentions legal action or police"},{"type":"ai_summarize","value":""}]', 'draft', 110, 0, 1, 1, 0, 0, 'legal_threat', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'legal_threat');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Invoice or receipt copy', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"invoice copy"},{"field":"message","op":"contains","value":"copy of my invoice"},{"field":"message","op":"contains","value":"receipt"},{"field":"message","op":"contains","value":"send me the invoice"}]', CONCAT('[{"type":"set_category","value":"billing"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/invoice'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'invoice_copy', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'invoice_copy');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Package on hold or storage question', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"on hold"},{"field":"message","op":"contains","value":"storage fee"},{"field":"message","op":"contains","value":"storage charge"},{"field":"message","op":"contains","value":"why is my package held"}]', CONCAT('[{"type":"set_category","value":"warehouse"},{"type":"add_tag","value":"on-hold"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/on-hold'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'on_hold', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'on_hold');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Delay complaint: apologise and check', 'automation', 'ticket.created', 'any', '[{"field":"message","op":"contains","value":"delayed"},{"field":"message","op":"contains","value":"is late"},{"field":"message","op":"contains","value":"taking long"},{"field":"message","op":"contains","value":"still waiting"},{"field":"message","op":"contains","value":"too long"}]', CONCAT('[{"type":"set_category","value":"shipment"},{"type":"add_tag","value":"delay"},{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/delay'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'delay_update', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'delay_update');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Weekend handover: say when a person replies', 'automation', 'handover.requested', 'all', '[{"field":"business_hours","op":"is","value":"no"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/after-hours'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'weekend_handover', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'weekend_handover');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Handover on a weekday: tell them a person is on it', 'automation', 'handover.requested', 'all', '[{"field":"business_hours","op":"is","value":"yes"}]', CONCAT('[{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/person'), '"}]'), 'draft', 110, 0, 1, 1, 0, 0, 'handover_reply', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'handover_reply');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'High priority waiting 4 hours on us: tell the leads', 'automation', 'schedule.no_reply', 'all', '[{"field":"priority","op":"any_of","value":"high,urgent"},{"field":"status","op":"any_of","value":"new,open,pending_internal"},{"field":"hours_since_customer","op":"gt","value":"4"}]', '[{"type":"notify_leads","value":"High-priority customer waiting more than 4 hours"},{"type":"add_tag","value":"waiting-on-us"}]', 'draft', 110, 0, 1, 1, 0, 0, 'high_waiting', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'high_waiting');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'Nobody on it after 2 hours: assign', 'automation', 'schedule.no_reply', 'all', '[{"field":"assignee","op":"is","value":"none"},{"field":"status","op":"any_of","value":"new,open"},{"field":"hours_open","op":"gt","value":"2"}]', '[{"type":"auto_assign","value":"least_loaded"},{"type":"notify_team","value":"New ticket had no owner for 2 hours"}]', 'draft', 110, 0, 1, 1, 0, 0, 'unassigned_2h', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'unassigned_2h');
INSERT INTO cdb_cs_rules (name, kind, trigger_event, match_mode, conditions, actions, status, sort_order, stop_processing, max_per_ticket, version, run_count, fail_count, template_key, created_at, updated_at)
SELECT 'WhatsApp from an unknown number: verify first', 'automation', 'ticket.created', 'all', '[{"field":"channel","op":"is","value":"whatsapp"},{"field":"customer","op":"is","value":"unknown"}]', '[{"type":"add_tag","value":"verify-identity"},{"type":"add_note","value":"Number not linked to an account. Confirm who this is (name, locker number or tracking number) before sharing shipment or payment details."}]', 'draft', 110, 0, 1, 1, 0, 0, 'unknown_whatsapp', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM cdb_cs_rules WHERE template_key = 'unknown_whatsapp');

-- Older drafts that send a saved reply but had none chosen ---------------------
UPDATE cdb_cs_rules SET actions = REPLACE(actions, '{"type":"reply_canned","value":""}', CONCAT('{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/still-there'), '"}'))
WHERE template_key = 'no_reply_reminder' AND actions LIKE '%"type":"reply_canned","value":""%' AND EXISTS (SELECT 1 FROM (SELECT id FROM cdb_cs_canned WHERE shortcut = '/still-there') x);
UPDATE cdb_cs_rules SET actions = REPLACE(actions, '{"type":"reply_canned","value":""}', CONCAT('{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/mailbox'), '"}'))
WHERE template_key = 'mailbox_address' AND actions LIKE '%"type":"reply_canned","value":""%' AND EXISTS (SELECT 1 FROM (SELECT id FROM cdb_cs_canned WHERE shortcut = '/mailbox') x);
UPDATE cdb_cs_rules SET actions = REPLACE(actions, '{"type":"reply_canned","value":""}', CONCAT('{"type":"reply_canned","value":"', (SELECT CAST(MIN(id) AS CHAR) FROM cdb_cs_canned WHERE shortcut = '/after-hours'), '"}'))
WHERE template_key = 'after_hours' AND actions LIKE '%"type":"reply_canned","value":""%' AND EXISTS (SELECT 1 FROM (SELECT id FROM cdb_cs_canned WHERE shortcut = '/after-hours') x);


-- >>> migrations/2026_12_21_recycle_bin.sql
-- Recycle Bin (Insights › Recycle Bin, recycle_bin.php; engine helpers/recycle_bin.php, docs/RECYCLE_BIN.md).
-- Tables for the bin, the append-only deletion log and the trigger ledger, plus three permissions.
-- The capture triggers depend on each table's live columns, so they are installed by PHP, not here:
--   php cron/recycle_bin.php                       (app account needs the TRIGGER privilege)
--   php scripts/recycle_bin_triggers.php > rb.sql  (prints the SQL for a database administrator)
-- Safe to run more than once.

CREATE TABLE IF NOT EXISTS cdb_schema_migrations (
    name        VARCHAR(190) NOT NULL,
    applied_at  DATETIME NOT NULL,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_recycle_bin (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    batch_id VARCHAR(40) NOT NULL,
    table_name VARCHAR(64) NOT NULL,
    row_pk VARCHAR(190) NULL,
    label VARCHAR(190) NULL,
    row_data LONGTEXT NULL,
    capture VARCHAR(10) NOT NULL DEFAULT 'trigger',
    status VARCHAR(10) NOT NULL DEFAULT 'binned',
    deleted_at DATETIME NOT NULL,
    deleted_by INT NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_ip VARCHAR(45) NULL,
    deleted_uri VARCHAR(190) NULL,
    reason VARCHAR(500) NULL,
    restored_at DATETIME NULL, restored_by INT NULL, restored_by_name VARCHAR(150) NULL,
    purged_at DATETIME NULL, purged_by INT NULL, purged_by_name VARCHAR(150) NULL, purge_reason VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY idx_rb_batch (batch_id),
    KEY idx_rb_status (status, deleted_at),
    KEY idx_rb_table (table_name, row_pk),
    KEY idx_rb_actor (deleted_by, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_deletion_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    created_at DATETIME NOT NULL,
    event VARCHAR(12) NOT NULL,
    module VARCHAR(60) NULL,
    entity_type VARCHAR(60) NULL,
    entity_id VARCHAR(64) NULL,
    entity_label VARCHAR(190) NULL,
    summary VARCHAR(500) NULL,
    batch_id VARCHAR(40) NULL,
    rows_count INT NOT NULL DEFAULT 0,
    actor_id INT NULL,
    actor_name VARCHAR(150) NULL,
    role_name VARCHAR(100) NULL,
    ip VARCHAR(45) NULL,
    endpoint VARCHAR(190) NULL,
    reason VARCHAR(500) NULL,
    details TEXT NULL,
    PRIMARY KEY (id),
    KEY idx_dl_event (event, created_at),
    KEY idx_dl_batch (batch_id),
    KEY idx_dl_actor (actor_id, created_at),
    KEY idx_dl_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS cdb_recycle_bin_triggers (
    table_name VARCHAR(64) NOT NULL,
    trigger_name VARCHAR(64) NOT NULL,
    signature CHAR(32) NOT NULL,
    installed_at DATETIME NOT NULL,
    PRIMARY KEY (table_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cdb_user_module_permissions (module_name, description) SELECT 'SWIFTLANE_UI', 'Swift Lane interface, logs, finance and warehouse permissions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI');
SET @mod := (SELECT id FROM cdb_user_module_permissions WHERE module_name = 'SWIFTLANE_UI' LIMIT 1);

INSERT INTO cdb_user_module_actions (module_id, action_name, description_module)
SELECT @mod, a.name, a.descr FROM (
    SELECT 'view_recycle_bin' AS name, 'Recycle bin: see deleted records and the deletion log' AS descr UNION ALL
    SELECT 'restore_recycle_bin', 'Recycle bin: restore deleted records' UNION ALL
    SELECT 'purge_recycle_bin', 'Recycle bin: delete permanently (only takes effect for Administrator rank and above)'
) a WHERE NOT EXISTS (SELECT 1 FROM cdb_user_module_actions x WHERE x.action_name = a.name);

-- Super admin (9) and Administrator (2). Super admins pass every check anyway.
INSERT INTO cdb_user_role_permissions (role_id, module_action_id, permitted, created_at)
SELECT r.role_id, ma.id, 1, NOW() FROM cdb_user_module_actions ma JOIN cdb_user_roles r ON r.role_id IN (9, 2)
WHERE ma.action_name IN ('view_recycle_bin', 'restore_recycle_bin', 'purge_recycle_bin')
  AND NOT EXISTS (SELECT 1 FROM cdb_user_role_permissions p WHERE p.role_id = r.role_id AND p.module_action_id = ma.id);

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_21_recycle_bin', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_21_recycle_bin');
SELECT 'ok: 2026_12_21_recycle_bin' AS result;


-- >>> migrations/2026_12_22_carrier_logos.sql
-- Carrier logos (helpers/carrier_logos.php): which logo each shipping company shows.
-- '' = match the name automatically, 'none' = no logo, otherwise a file in assets/swiftlane/carriers/.
-- An uploaded logo (logo_file) is used before the pack's logo; 'none' hides both.
-- Without this column the logos are still matched from the names.

SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_com' AND COLUMN_NAME = 'logo');
SET @sql := IF(@has = 0, "ALTER TABLE cdb_courier_com ADD COLUMN logo VARCHAR(40) NOT NULL DEFAULT '' AFTER name_com", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- A logo uploaded and fitted in Settings → Carrier logos (assets/uploads/carriers/<logo_file>), and the
-- editor settings (source image, zoom, position, padding, background) to open it again for changes.
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_com' AND COLUMN_NAME = 'logo_file');
SET @sql := IF(@has = 0, "ALTER TABLE cdb_courier_com ADD COLUMN logo_file VARCHAR(120) NOT NULL DEFAULT '' AFTER logo, ADD COLUMN logo_edit TEXT NULL AFTER logo_file", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_22_carrier_logos', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_22_carrier_logos');


-- >>> migrations/2026_12_23_dg_tags.sql
-- Dangerous goods tags (helpers/dg_tags.php): optional short labels such as "Perfume, Power bank" that say
-- what makes a shipment dangerous. Comma separated. Without this column the tags are simply not shown.

SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'dg_tags');
SET @sql := IF(@has = 0, "ALTER TABLE cdb_add_order ADD COLUMN dg_tags VARCHAR(255) NOT NULL DEFAULT ''", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_23_dg_tags', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_23_dg_tags');


-- >>> migrations/2026_12_24_attendance_device_ip.sql
-- Attendance devices: optional address check per device (iclock.php, Attendance > Devices).
-- allowed_ips empty = every address, as before. The other columns only feed the warnings on the Devices screen.
SET @tab := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_att_devices');

SET @has := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_att_devices' AND COLUMN_NAME = 'allowed_ips');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_att_devices ADD COLUMN allowed_ips VARCHAR(255) NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @has := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_att_devices' AND COLUMN_NAME = 'ip_before');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_att_devices ADD COLUMN ip_before VARCHAR(64) NULL, ADD COLUMN ip_changed_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @has := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_att_devices' AND COLUMN_NAME = 'refused_ip');
SET @sql := IF(@has = 0 AND @tab = 1, 'ALTER TABLE cdb_att_devices ADD COLUMN refused_ip VARCHAR(64) NULL, ADD COLUMN refused_at DATETIME NULL', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_attendance_device_ip', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_attendance_device_ip');


-- >>> migrations/2026_12_24_auth_rate_hits.sql
-- Limits on one-time codes, sign-ups and public checks (helpers/security_controls.php sc_limitHit / sc_limitReached).
-- One row per counted event; rows older than a day are removed by the code. Kept apart from cdb_login_attempts, which
-- the security screens report as failed sign-ins and which can block a password sign-in.
-- The code makes the table itself when it is missing.
CREATE TABLE IF NOT EXISTS cdb_auth_rate_hits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    bucket VARCHAR(30) NOT NULL,
    who VARCHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_auth_rate (bucket, who, created_at),
    KEY idx_auth_rate_age (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_auth_rate_hits', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_auth_rate_hits');


-- >>> migrations/2026_12_24_customer_role_staff_grants.sql
-- The customer role (1) held permissions that only staff use (confirm payments, delete, cancel, deliver and assign
-- shipments, add and delete customers). The endpoints now refuse customers (helpers/ajax_guard.php); this switches the
-- rights off as well. Kept on purpose: view_client_list and edit_client (a customer's own profile through the API),
-- view_payment_list and view_payment_shipment_list (their own Payments page), and everything the customer app shows.
-- A permission can be given back in Permissions; running this file again does not take it away.

UPDATE cdb_user_role_permissions rp
  JOIN cdb_user_module_actions ma ON ma.id = rp.module_action_id
   SET rp.permitted = 0
 WHERE rp.role_id = 1
   AND NOT EXISTS (SELECT 1 FROM cdb_schema_migrations m WHERE m.name = '2026_12_24_customer_role_staff_grants')
   AND ma.action_name IN ('verify_payments', 'delete_shipment', 'assign_drivers', 'deliver_shipment', 'cancel_shipment',
      'add_client', 'delete_client', 'send_email_attachment', 'payments_gateways_consolidate_shipment',
      'payments_gateways_package_consolidate', 'view_dashboard_ship', 'view_sales_graph');

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_customer_role_staff_grants', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_customer_role_staff_grants');


-- >>> migrations/2026_12_24_employee_settings_off.sql
-- Ordinary employees (role 4) no longer open or change company settings: general settings, taxes, numbering, offices,
-- statuses, tariffs, payment methods, places and the permission list. They keep the read-only lists (view_*).
-- Administrators are not touched. A permission can be given back in Permissions; running this file again does not take it away.

UPDATE cdb_user_role_permissions rp
  JOIN cdb_user_module_actions ma ON ma.id = rp.module_action_id
   SET rp.permitted = 0
 WHERE rp.role_id = 4
   AND NOT EXISTS (SELECT 1 FROM cdb_schema_migrations m WHERE m.name = '2026_12_24_employee_settings_off')
   AND ma.action_name IN (
      'view_tools', 'configurations_all', 'verify_updates', 'manage_default_shipping_info', 'manage_taxes_and_fees',
      'track_invoices', 'create_branch', 'edit_branch', 'delete_branch', 'create_category',
      'edit_category', 'delete_category', 'create_courier_company', 'edit_courier_company', 'delete_courier_company',
      'create_delivery_time', 'edit_delivery_time', 'delete_delivery_time', 'create_office', 'edit_office',
      'delete_office', 'create_packaging', 'edit_packaging', 'delete_packaging', 'create_shipping_mode',
      'edit_shipping_mode', 'delete_shipping_mode', 'create_status', 'edit_status', 'delete_status',
      'create_shipping_tariff', 'edit_shipping_tariff', 'delete_shipping_tariff', 'create_permission', 'edit_permission',
      'delete_permission', 'manage_payment_methods', 'payment_methods_add', 'payment_methods_edit', 'payment_methods_delete',
      'manage_payment_modes', 'payment_mode_edit', 'manage_cities', 'manage_cities_add', 'manage_cities_edit',
      'manage_cities_delete', 'manage_states', 'manage_states_add', 'manage_states_edit', 'manage_states_delete',
      'manage_countries', 'manage_countries_add', 'manage_countries_edit', 'manage_countries_delete');

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_employee_settings_off', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_employee_settings_off');


-- >>> migrations/2026_12_24_money_decimal_columns.sql
-- Money columns that were FLOAT become exact decimals.
--
-- A FLOAT keeps about 7 digits, so a bill of 12,345.67 read back as 12,345.70. The four
-- parcel tables now store amounts as DECIMAL(14,2) and rates and percentages as
-- DECIMAL(14,4). Weights are left alone.
-- cdb_customers_packages.price_purchase was DOUBLE(5,2): a sea package bought for 1,000 or
-- more could not be saved. It becomes DECIMAL(12,2), as in cdb_add_order.
--
-- Every column keeps its name and stays NULL by default. Only columns that are still FLOAT or
-- DOUBLE are changed, so this can be run again. Each table is rebuilt once: take a backup first
-- and run it at a quiet hour. Cents already lost in rows saved again since cannot come back.
SET NAMES utf8mb4;
SET SESSION group_concat_max_len = 100000;

SET @money := 'total_insured_value,sub_total,total_tax_insurance,total_tax_custom_tariffis,total_tax,total_declared_value,total_fixed_value,total_tax_discount,total_reexp,total_order';
SET @rates := 'tax_value,tax_insurance_value,tax_custom_tariffis_value,value_weight,declared_value,tax_discount';

SET @cols := (SELECT GROUP_CONCAT(CONCAT('MODIFY `', COLUMN_NAME, '` ', CASE WHEN COLUMN_NAME = 'price_purchase' THEN 'DECIMAL(12,2)' WHEN FIND_IN_SET(COLUMN_NAME, @money) THEN 'DECIMAL(14,2)' ELSE 'DECIMAL(14,4)' END, ' NULL DEFAULT NULL') ORDER BY ORDINAL_POSITION SEPARATOR ', ')
    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND DATA_TYPE IN ('float', 'double')
      AND (FIND_IN_SET(COLUMN_NAME, @money) OR FIND_IN_SET(COLUMN_NAME, @rates) OR COLUMN_NAME = 'price_purchase'));
SET @sql := IF(@cols IS NULL, 'SELECT 1', CONCAT('ALTER TABLE cdb_add_order ', @cols));
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @cols := (SELECT GROUP_CONCAT(CONCAT('MODIFY `', COLUMN_NAME, '` ', CASE WHEN COLUMN_NAME = 'price_purchase' THEN 'DECIMAL(12,2)' WHEN FIND_IN_SET(COLUMN_NAME, @money) THEN 'DECIMAL(14,2)' ELSE 'DECIMAL(14,4)' END, ' NULL DEFAULT NULL') ORDER BY ORDINAL_POSITION SEPARATOR ', ')
    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND DATA_TYPE IN ('float', 'double')
      AND (FIND_IN_SET(COLUMN_NAME, @money) OR FIND_IN_SET(COLUMN_NAME, @rates) OR COLUMN_NAME = 'price_purchase'));
SET @sql := IF(@cols IS NULL, 'SELECT 1', CONCAT('ALTER TABLE cdb_customers_packages ', @cols));
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @cols := (SELECT GROUP_CONCAT(CONCAT('MODIFY `', COLUMN_NAME, '` ', CASE WHEN COLUMN_NAME = 'price_purchase' THEN 'DECIMAL(12,2)' WHEN FIND_IN_SET(COLUMN_NAME, @money) THEN 'DECIMAL(14,2)' ELSE 'DECIMAL(14,4)' END, ' NULL DEFAULT NULL') ORDER BY ORDINAL_POSITION SEPARATOR ', ')
    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate' AND DATA_TYPE IN ('float', 'double')
      AND (FIND_IN_SET(COLUMN_NAME, @money) OR FIND_IN_SET(COLUMN_NAME, @rates) OR COLUMN_NAME = 'price_purchase'));
SET @sql := IF(@cols IS NULL, 'SELECT 1', CONCAT('ALTER TABLE cdb_consolidate ', @cols));
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @cols := (SELECT GROUP_CONCAT(CONCAT('MODIFY `', COLUMN_NAME, '` ', CASE WHEN COLUMN_NAME = 'price_purchase' THEN 'DECIMAL(12,2)' WHEN FIND_IN_SET(COLUMN_NAME, @money) THEN 'DECIMAL(14,2)' ELSE 'DECIMAL(14,4)' END, ' NULL DEFAULT NULL') ORDER BY ORDINAL_POSITION SEPARATOR ', ')
    FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages' AND DATA_TYPE IN ('float', 'double')
      AND (FIND_IN_SET(COLUMN_NAME, @money) OR FIND_IN_SET(COLUMN_NAME, @rates) OR COLUMN_NAME = 'price_purchase'));
SET @sql := IF(@cols IS NULL, 'SELECT 1', CONCAT('ALTER TABLE cdb_consolidate_packages ', @cols));
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_money_decimal_columns', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_money_decimal_columns');
SELECT 'ok: 2026_12_24_money_decimal_columns' AS result;


-- >>> migrations/2026_12_24_money_guards.sql
-- Money guards.
--
-- 1. cdb_request_tokens: the one-time value of a payment form. The unique key makes the
--    database refuse a form that is sent twice; the repeat gets the first answer back
--    (helpers/money_guard.php). Without this table the forms save as before.
-- 2. cdb_fs_payment_intents.claimed_at: when a checkout started to be confirmed, so one
--    whose confirming process died can be confirmed again after a few minutes
--    (helpers/fs_payments.php).
-- Additive and re-runnable.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_request_tokens (
    token_key CHAR(64) NOT NULL,
    action VARCHAR(60) NOT NULL,
    user_id INT NOT NULL DEFAULT 0,
    fields_hash CHAR(64) NOT NULL,
    result TEXT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (token_key),
    KEY idx_rt_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_fs_payment_intents');
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_fs_payment_intents' AND COLUMN_NAME = 'claimed_at');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_fs_payment_intents ADD COLUMN claimed_at DATETIME NULL AFTER created_at', 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_money_guards', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_money_guards');
SELECT 'ok: 2026_12_24_money_guards' AS result;


-- >>> migrations/2026_12_24_monitor_light.sql
-- Activity monitor (helpers/heatmap.php): when somebody last looked at a live visit in the console. Such a visit is
-- recorded while it is watched, although only a share of the visits is recorded by default. Additive and re-runnable.
SET NAMES utf8mb4;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_hm_sessions');
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_hm_sessions' AND COLUMN_NAME = 'watch_at');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_hm_sessions ADD COLUMN watch_at DATETIME NULL AFTER state_at', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_monitor_light', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_monitor_light');
SELECT 'ok: 2026_12_24_monitor_light' AS result;


-- >>> migrations/2026_12_24_speed_indexes.sql
-- Indexes for the lookups that run on every signed-in request (cdb_users by username / email) and on every parcel,
-- load and address list. These tables had the primary key only, so each lookup read the whole table.
-- Ordinary indexes, never UNIQUE: live data can hold empty or repeated e-mails. An index that already leads with the
-- column, under any name, is left alone. Additive and re-runnable; run it at a quiet time.
SET NAMES utf8mb4;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'username' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD KEY idx_users_username (username(64))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users' AND COLUMN_NAME = 'email' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_users ADD KEY idx_users_email (email)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'receiver_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order ADD KEY idx_order_receiver (receiver_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order_item' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_add_order_item ADD KEY idx_item_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_address_shipments' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_address_shipments ADD KEY idx_as_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_customers_packages' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_customers_packages ADD KEY idx_pkg_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_detail' AND COLUMN_NAME = 'consolidate_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_detail ADD KEY idx_cd_consolidate (consolidate_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_detail' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_detail ADD KEY idx_cd_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_detail' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_detail ADD KEY idx_cd_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages_detail' AND COLUMN_NAME = 'consolidate_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages_detail ADD KEY idx_cpd_consolidate (consolidate_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages_detail' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages_detail ADD KEY idx_cpd_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_consolidate_packages_detail' AND COLUMN_NAME = 'order_no' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_consolidate_packages_detail ADD KEY idx_cpd_order_no (order_no(32))', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_recipients' AND COLUMN_NAME = 'sender_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_recipients ADD KEY idx_rec_sender (sender_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_recipients_addresses' AND COLUMN_NAME = 'recipient_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_recipients_addresses ADD KEY idx_ra_recipient (recipient_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_senders_addresses' AND COLUMN_NAME = 'user_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_senders_addresses ADD KEY idx_sa_user (user_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_charges_order' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_charges_order ADD KEY idx_co_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @c := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_order_user_history' AND COLUMN_NAME = 'order_id' AND SEQ_IN_INDEX = 1);
SET @sql := IF(@c = 0, 'ALTER TABLE cdb_order_user_history ADD KEY idx_ouh_order (order_id)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_speed_indexes', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_speed_indexes');
SELECT 'ok: 2026_12_24_speed_indexes' AS result;


-- >>> migrations/2026_12_24_user_sessions.sql
-- Signed-in devices (helpers/user_sessions.php, sessions.php): one row per signed-in browser or app, so a person can
-- see where their account is open and sign the others out. Only a hash of the session's own token is kept.
-- Without this table sign-in works as before; the screen then has nothing to list.
CREATE TABLE IF NOT EXISTS cdb_user_sessions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    user_agent VARCHAR(255) NULL,
    ip VARCHAR(45) NULL,
    app VARCHAR(12) NULL,
    created_at DATETIME NOT NULL,
    last_seen_at DATETIME NOT NULL,
    ended_at DATETIME NULL,
    end_reason VARCHAR(20) NULL,
    UNIQUE KEY uq_us_token (token_hash),
    KEY idx_us_user (user_id, ended_at, last_seen_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_user_sessions', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_user_sessions');

