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
