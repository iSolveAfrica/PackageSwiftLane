-- Dangerous goods tags (helpers/dg_tags.php): optional short labels such as "Perfume, Power bank" that say
-- what makes a shipment dangerous. Comma separated. Without this column the tags are simply not shown.

SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'dg_tags');
SET @sql := IF(@has = 0, "ALTER TABLE cdb_add_order ADD COLUMN dg_tags VARCHAR(255) NOT NULL DEFAULT ''", 'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_23_dg_tags', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_23_dg_tags');
