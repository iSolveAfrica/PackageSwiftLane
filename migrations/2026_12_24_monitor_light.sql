-- Activity monitor (helpers/heatmap.php): when somebody last looked at a live visit in the console. Such a visit is
-- recorded while it is watched, although only a share of the visits is recorded by default. Additive and re-runnable.
SET NAMES utf8mb4;

SET @t := (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_hm_sessions');
SET @c := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_hm_sessions' AND COLUMN_NAME = 'watch_at');
SET @sql := IF(@t = 1 AND @c = 0, 'ALTER TABLE cdb_hm_sessions ADD COLUMN watch_at DATETIME NULL AFTER state_at', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_monitor_light', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_monitor_light');
SELECT 'ok: 2026_12_24_monitor_light' AS result;
