-- Postal (courier) tracking numbers from the main database into this (temp / staging) database.
--
-- Why: main and temp have both created shipments since temp was copied, so the same order_id can be a
-- different shipment on each side. Copying by ID mixes shipments or skips them; this script matches on the
-- Swift tracking number (order_prefix + order_no) instead.
--
-- How:
--   1. Load main's dump into its own schema on the same server, e.g.
--        CREATE DATABASE swiftlane_main;   then import the main .sql into swiftlane_main
--      (if you use another name, replace every `swiftlane_main` below).
--   2. Run this file while connected to the temp database (USE <temp db>;).
--   3. Steps A and B only report. Steps C to E change data: they only ADD postal numbers a shipment here does
--      not have yet and fill BLANK fields; nothing filled in here is overwritten. Safe to run again.
--
-- The same matching also runs automatically on Developer > Deployments > upload a database file,
-- "Add what is missing".

-- One shipment here per Swift number (a number used twice here is left out: it cannot be told apart).
-- A plain work table (a temporary one cannot be read twice in one query); dropped at the end.
DROP TABLE IF EXISTS _postal_here;
CREATE TABLE _postal_here (swift VARCHAR(120) NOT NULL, here_id BIGINT NOT NULL, KEY (swift))
SELECT CONCAT(COALESCE(order_prefix, ''), order_no) AS swift, order_id AS here_id
FROM cdb_add_order WHERE COALESCE(TRIM(order_no), '') <> '';

DROP TABLE IF EXISTS _postal_map;
CREATE TABLE _postal_map (main_id BIGINT NOT NULL PRIMARY KEY, here_id BIGINT NOT NULL, swift VARCHAR(120), KEY (here_id))
SELECT m.order_id AS main_id, MIN(h.here_id) AS here_id, MIN(h.swift) AS swift
FROM swiftlane_main.cdb_add_order m
JOIN _postal_here h ON h.swift = CONCAT(COALESCE(m.order_prefix, ''), m.order_no)
WHERE COALESCE(TRIM(m.order_no), '') <> ''
GROUP BY m.order_id
HAVING COUNT(DISTINCT h.here_id) = 1;
DROP TABLE IF EXISTS _postal_here;

-- A. Overview: shipments in both, how many have the same ID, how many postal numbers are missing here.
SELECT
  (SELECT COUNT(*) FROM _postal_map) AS shipments_in_both,
  (SELECT COUNT(*) FROM _postal_map WHERE main_id <> here_id) AS same_shipment_different_id,
  (SELECT COUNT(*) FROM swiftlane_main.cdb_package_tracking_number p
     JOIN _postal_map x ON x.main_id = p.order_id
    WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0')
      AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t
                       WHERE t.order_id = x.here_id AND UPPER(TRIM(t.tracking_number)) = UPPER(TRIM(p.tracking_number)))
  ) AS postal_numbers_missing_here;

-- B. The list, newest first: Swift number, postal number on main, what this database shows now.
SELECT x.swift, x.main_id, x.here_id, TRIM(p.tracking_number) AS postal_on_main,
       (SELECT GROUP_CONCAT(TRIM(t.tracking_number) SEPARATOR ', ') FROM cdb_package_tracking_number t WHERE t.order_id = x.here_id) AS postal_here
FROM swiftlane_main.cdb_package_tracking_number p
JOIN _postal_map x ON x.main_id = p.order_id
WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0')
  AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t
                   WHERE t.order_id = x.here_id AND UPPER(TRIM(t.tracking_number)) = UPPER(TRIM(p.tracking_number)))
ORDER BY x.here_id DESC
LIMIT 500;

-- C. Add main's postal numbers to the matching shipment here (one row per number, no repeats).
INSERT INTO cdb_package_tracking_number (order_id, user_id, tracking_number, estimated_eta)
SELECT x.here_id, MAX(p.user_id), MAX(TRIM(p.tracking_number)), MAX(p.estimated_eta)
FROM swiftlane_main.cdb_package_tracking_number p
JOIN _postal_map x ON x.main_id = p.order_id
WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0')
  AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t
                   WHERE t.order_id = x.here_id AND UPPER(TRIM(t.tracking_number)) = UPPER(TRIM(p.tracking_number)))
GROUP BY x.here_id, UPPER(TRIM(p.tracking_number));

-- D. Purchase (shop) tracking number on the shipment, only where it is blank here.
UPDATE cdb_add_order h
JOIN _postal_map x ON x.here_id = h.order_id
JOIN swiftlane_main.cdb_add_order m ON m.order_id = x.main_id
SET h.tracking_purchase = TRIM(m.tracking_purchase)
WHERE COALESCE(TRIM(h.tracking_purchase), '') IN ('', '0')
  AND COALESCE(TRIM(m.tracking_purchase), '') NOT IN ('', '0');

-- E. Old-system postal column cdb_add_order.tracking_num, only if both databases have it.
--    (Prepared so the script still runs where the column does not exist.)
SET @has := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'swiftlane_main' AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_num')
          * (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_num');
SET @sql := IF(@has > 0,
  'UPDATE cdb_add_order h JOIN _postal_map x ON x.here_id = h.order_id JOIN swiftlane_main.cdb_add_order m ON m.order_id = x.main_id
      SET h.tracking_num = TRIM(m.tracking_num)
    WHERE COALESCE(TRIM(h.tracking_num), '''') IN ('''', ''0'') AND COALESCE(TRIM(m.tracking_num), '''') NOT IN ('''', ''0'')',
  'SELECT ''no tracking_num column: step E skipped'' AS note');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- Shipments here that still have no postal number anywhere (to check by hand; often created only on temp).
SELECT CONCAT(COALESCE(h.order_prefix, ''), h.order_no) AS swift, h.order_id, h.order_date
FROM cdb_add_order h
WHERE COALESCE(TRIM(h.tracking_purchase), '') IN ('', '0')
  AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number t WHERE t.order_id = h.order_id AND COALESCE(TRIM(t.tracking_number), '') NOT IN ('', '0'))
ORDER BY h.order_id DESC
LIMIT 200;

DROP TABLE IF EXISTS _postal_map;
