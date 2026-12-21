-- STEP 1 of 2 · run on MAIN (phpMyAdmin of the main application > SQL). Only reads.
--
-- Lists every postal (courier) tracking number main has, with the shipment's ID, Swift tracking number and
-- order date (the date is how a shipment is confirmed to be the same one on both sides):
--   postal   = cdb_package_tracking_number (what the old list showed under TRACKING)
--   purchase = cdb_add_order.tracking_purchase
--   legacy   = cdb_add_order.tracking_num (old-system column)
--
-- Then, under the results: Export > Format CSV > tick "Put columns names in the first row" > Go
-- (the export takes all rows, not only the page shown).
-- Upload that CSV on Developer > Deployments > Database > "Postal tracking numbers from main"
-- (recommended: preview, then apply, can be undone), or use STEP 2 (postal_2_apply_on_temp.sql).
--
-- "Unknown column 'tracking_num'": delete the last UNION ALL block (3 lines).
-- "Unknown column 'p.estimated_eta'": write NULL instead of p.estimated_eta.

SELECT a.order_id, CONVERT(CONCAT(COALESCE(a.order_prefix, ''), COALESCE(a.order_no, '')) USING utf8mb4) COLLATE utf8mb4_general_ci AS swift, DATE(a.order_date) AS order_date, 'postal' AS kind,
  CONVERT(TRIM(p.tracking_number) USING utf8mb4) COLLATE utf8mb4_general_ci AS value, p.estimated_eta AS eta
FROM cdb_package_tracking_number p JOIN cdb_add_order a ON a.order_id = p.order_id
WHERE COALESCE(TRIM(p.tracking_number), '') NOT IN ('', '0') AND COALESCE(TRIM(a.order_no), '') <> '' AND CHAR_LENGTH(CONCAT(COALESCE(a.order_prefix, ''), COALESCE(a.order_no, ''))) <= 160
UNION ALL
SELECT order_id, CONVERT(CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, '')) USING utf8mb4) COLLATE utf8mb4_general_ci, DATE(order_date), 'purchase', CONVERT(TRIM(tracking_purchase) USING utf8mb4) COLLATE utf8mb4_general_ci, NULL
FROM cdb_add_order WHERE COALESCE(TRIM(tracking_purchase), '') NOT IN ('', '0') AND COALESCE(TRIM(order_no), '') <> '' AND CHAR_LENGTH(CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, ''))) <= 160
UNION ALL
SELECT order_id, CONVERT(CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, '')) USING utf8mb4) COLLATE utf8mb4_general_ci, DATE(order_date), 'legacy', CONVERT(TRIM(tracking_num) USING utf8mb4) COLLATE utf8mb4_general_ci, NULL
FROM cdb_add_order WHERE COALESCE(TRIM(tracking_num), '') NOT IN ('', '0') AND COALESCE(TRIM(order_no), '') <> '' AND CHAR_LENGTH(CONCAT(COALESCE(order_prefix, ''), COALESCE(order_no, ''))) <= 160;
