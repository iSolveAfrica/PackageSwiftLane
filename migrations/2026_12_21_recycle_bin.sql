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
