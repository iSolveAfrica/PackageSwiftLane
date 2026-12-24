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
