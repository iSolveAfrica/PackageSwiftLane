-- STEP 2 of 2 · run on TEMP / STAGING (phpMyAdmin of this application). Needs no access to main's database.
--
-- The Developer > Deployments > Database > "Postal tracking numbers from main" tool does the same with a
-- preview and an undo; use this file when you prefer plain SQL.
--
-- 1. Run PART A below once: it creates the table _main_postal.
-- 2. In phpMyAdmin open the table _main_postal > Import > choose the CSV from STEP 1 > Format CSV >
--    "Skip this number of queries (for SQL) starting from the first one" = 1 (the header line) >
--    Columns separated with "," (or ";" if you exported "CSV for MS Excel") > Go.
-- 3. Run PART B. It reports first, then only ADDS postal numbers a shipment here does not have and fills
--    BLANK fields. Nothing filled in here is overwritten. Running it again adds nothing.
--
-- A shipment here is matched with main's only when the Swift tracking number (prefix + number, spaces
-- removed, upper case) AND the order date are the same, and only one shipment on each side has that number.
-- IDs differ between main and here, and a number given out after the copy can be a different shipment on
-- each side, so neither IDs nor the number alone are trusted.

-- ============================================================== PART A (once, before the CSV import)
CREATE TABLE IF NOT EXISTS _main_postal (
  order_id   VARCHAR(40)   NULL,
  swift      VARCHAR(160)  NOT NULL,
  order_date VARCHAR(30)   NULL,
  kind       VARCHAR(10)   NOT NULL,
  value      VARCHAR(1000) NULL,
  eta        VARCHAR(30)   NULL,
  KEY (swift)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================== PART B (after the CSV import)
-- tidy what was imported: keys normalised, "NULL" text and blanks dropped
UPDATE _main_postal SET swift = UPPER(REPLACE(TRIM(swift), ' ', '')), kind = LOWER(TRIM(kind)),
  value = TRIM(REPLACE(REPLACE(REPLACE(value, CHAR(9), ' '), CHAR(13), ' '), CHAR(10), ' ')),
  order_date = IF(TRIM(order_date) REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' AND LEFT(TRIM(order_date), 4) > '1900', LEFT(TRIM(order_date), 10), NULL),
  eta = IF(TRIM(eta) REGEXP '^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$', TRIM(eta), NULL);
DELETE FROM _main_postal WHERE swift = '' OR COALESCE(value, '') IN ('', '0', 'NULL') OR kind NOT IN ('postal', 'purchase', 'legacy');

-- shipments here by Swift number; a number used twice here, or twice on main, is skipped
DROP TABLE IF EXISTS _ps_m_here;
CREATE TABLE _ps_m_here (swift VARCHAR(160) NOT NULL, id BIGINT NOT NULL, odate DATE NULL, KEY (swift)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SELECT UPPER(REPLACE(TRIM(CONVERT(CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, '')) USING utf8mb4) COLLATE utf8mb4_general_ci), ' ', '')) AS swift,
       order_id AS id, IF(YEAR(order_date) > 1900, DATE(order_date), NULL) AS odate
FROM cdb_add_order WHERE COALESCE(TRIM(order_no), '') <> '' AND CHAR_LENGTH(CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, ''))) <= 160;
DROP TABLE IF EXISTS _ps_m_mdup;
CREATE TABLE _ps_m_mdup (swift VARCHAR(160) NOT NULL PRIMARY KEY) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SELECT swift FROM _main_postal GROUP BY swift HAVING COUNT(DISTINCT order_id) > 1;
DROP TABLE IF EXISTS _ps_m_one;
CREATE TABLE _ps_m_one (swift VARCHAR(160) NOT NULL PRIMARY KEY, id BIGINT NOT NULL, odate DATE NULL, KEY (id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SELECT h.swift, MIN(h.id) AS id, MIN(h.odate) AS odate FROM _ps_m_here h
WHERE NOT EXISTS (SELECT 1 FROM _ps_m_mdup d WHERE d.swift = h.swift)
GROUP BY h.swift HAVING COUNT(*) = 1;

-- Does this database have the old-system column cdb_add_order.tracking_num? If not, main's values from
-- that column are added as postal numbers (the app reads those), otherwise they fill the blank column.
SET @legacy_col := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_num');
-- longest value each column here takes (longer ones are skipped, never cut)
SET @len_ptn := (SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_package_tracking_number' AND COLUMN_NAME = 'tracking_number');
SET @len_pur := (SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_purchase');
SET @len_leg := (SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_num');

-- postal numbers to add: one row per shipment and number (compared without case, spaces or line breaks)
DROP TABLE IF EXISTS _ps_m_add;
CREATE TABLE _ps_m_add (order_id BIGINT NOT NULL, nkey VARCHAR(400) NOT NULL, value VARCHAR(1000) NOT NULL, eta DATE NULL, PRIMARY KEY (order_id, nkey)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT IGNORE INTO _ps_m_add (order_id, nkey, value, eta)
SELECT o.id, LEFT(UPPER(REPLACE(m.value, ' ', '')), 400), m.value, m.eta
FROM _main_postal m JOIN _ps_m_one o ON o.swift = m.swift AND o.odate <=> m.order_date
WHERE (m.kind = 'postal' OR (m.kind = 'legacy' AND @legacy_col = 0))
  AND CHAR_LENGTH(m.value) <= COALESCE(@len_ptn, 120)
  AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t
                   WHERE t.order_id = o.id
                     AND UPPER(REPLACE(REPLACE(REPLACE(REPLACE(CONVERT(t.tracking_number USING utf8mb4) COLLATE utf8mb4_general_ci, ' ', ''), CHAR(9), ''), CHAR(13), ''), CHAR(10), ''))
                       = UPPER(REPLACE(m.value, ' ', '')))
ORDER BY m.kind = 'postal' DESC;

-- REPORT 1: overview
SELECT
  (SELECT COUNT(DISTINCT swift) FROM _main_postal) AS swift_numbers_from_main,
  (SELECT COUNT(DISTINCT m.swift) FROM _main_postal m JOIN _ps_m_one o ON o.swift = m.swift AND o.odate <=> m.order_date) AS matched_here_same_date,
  (SELECT COUNT(DISTINCT m.swift) FROM _main_postal m WHERE NOT EXISTS (SELECT 1 FROM _ps_m_here h WHERE h.swift = m.swift)) AS only_on_main,
  (SELECT COUNT(*) FROM _ps_m_mdup) AS used_twice_on_main_skipped,
  (SELECT COUNT(*) FROM _ps_m_add) AS postal_numbers_to_add,
  (SELECT COUNT(DISTINCT order_id) FROM _ps_m_add) AS shipments_getting_one;

-- REPORT 2: same Swift number but a different order date = a different shipment on each side (not touched)
SELECT m.swift, MIN(m.order_date) AS date_on_main, MIN(h.odate) AS date_here
FROM _main_postal m JOIN _ps_m_here h ON h.swift = m.swift
WHERE NOT (h.odate <=> m.order_date)
GROUP BY m.swift ORDER BY m.swift DESC LIMIT 200;

-- REPORT 3: the first 500 that will be added
SELECT CONCAT(COALESCE(a.order_prefix, ''), a.order_no) AS swift, x.value AS postal_from_main
FROM _ps_m_add x JOIN cdb_add_order a ON a.order_id = x.order_id ORDER BY x.order_id DESC LIMIT 500;

-- WRITE 1: postal numbers
INSERT INTO cdb_package_tracking_number (order_id, tracking_number, estimated_eta)
SELECT order_id, value, eta FROM _ps_m_add ORDER BY order_id;

-- WRITE 2: purchase tracking where it is blank here
UPDATE cdb_add_order a
JOIN _ps_m_one o ON o.id = a.order_id
JOIN (SELECT swift, order_date, MIN(value) AS value FROM _main_postal WHERE kind = 'purchase' AND CHAR_LENGTH(value) <= COALESCE(@len_pur, 300) GROUP BY swift, order_date) m
  ON m.swift = o.swift AND m.order_date <=> o.odate
SET a.tracking_purchase = m.value
WHERE COALESCE(TRIM(a.tracking_purchase), '') IN ('', '0');

-- WRITE 3: old-system postal column where it is blank here (only if this database has it)
SET @sql := IF(@legacy_col > 0,
  'UPDATE cdb_add_order a JOIN _ps_m_one o ON o.id = a.order_id
     JOIN (SELECT swift, order_date, MIN(value) AS value FROM _main_postal WHERE kind = ''legacy'' AND CHAR_LENGTH(value) <= COALESCE(@len_leg, 100) GROUP BY swift, order_date) m
       ON m.swift = o.swift AND m.order_date <=> o.odate
      SET a.tracking_num = m.value WHERE COALESCE(TRIM(a.tracking_num), '''') IN ('''', ''0'')',
  'SELECT ''no tracking_num column here: main''''s old-system numbers were added as postal numbers'' AS note');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- REPORT 4: shipments here that still have no postal or purchase number (newest 200)
SELECT CONCAT(COALESCE(a.order_prefix, ''), a.order_no) AS swift, a.order_id, a.order_date
FROM cdb_add_order a
WHERE COALESCE(TRIM(a.tracking_purchase), '') IN ('', '0')
  AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t WHERE t.order_id = a.order_id AND COALESCE(TRIM(t.tracking_number), '') NOT IN ('', '0'))
ORDER BY a.order_id DESC LIMIT 200;

DROP TABLE IF EXISTS _ps_m_add;
DROP TABLE IF EXISTS _ps_m_one;
DROP TABLE IF EXISTS _ps_m_mdup;
DROP TABLE IF EXISTS _ps_m_here;
-- Keep _main_postal until you have checked the result; then: DROP TABLE _main_postal;
