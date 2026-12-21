-- Carrier logos (helpers/carrier_logos.php): which logo each shipping company shows.
-- '' = match the name automatically, 'none' = no logo, otherwise a file in assets/swiftlane/carriers/.
-- Without this column the logos are still matched from the names.

SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_com' AND COLUMN_NAME = 'logo');
SET @sql := IF(@has = 0, "ALTER TABLE cdb_courier_com ADD COLUMN logo VARCHAR(40) NOT NULL DEFAULT '' AFTER name_com", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_22_carrier_logos', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_22_carrier_logos');
