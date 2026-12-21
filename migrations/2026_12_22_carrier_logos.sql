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
