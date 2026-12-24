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
