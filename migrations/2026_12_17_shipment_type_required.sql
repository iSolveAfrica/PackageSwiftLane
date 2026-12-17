-- Every shipment has a shipment type (cdb_category). Rows saved without one, or with a type that
-- no longer exists, get the default for their table: Air Freight for courier shipments,
-- Ocean Freight for customer packages. Rows that already have a valid type are not touched.
-- New and edited rows are enforced in helpers/querys.php (cdp_shipTypeEnforce / cdp_shipTypeKeep).
UPDATE cdb_add_order a
   SET a.order_item_category = COALESCE((SELECT id FROM cdb_category WHERE id = 26), (SELECT MIN(id) FROM cdb_category WHERE LOWER(name_item) LIKE '%air%'))
 WHERE a.order_item_category IS NULL OR a.order_item_category = 0
    OR a.order_item_category NOT IN (SELECT id FROM cdb_category);

UPDATE cdb_customers_packages p
   SET p.order_item_category = COALESCE((SELECT id FROM cdb_category WHERE id = 27), (SELECT MIN(id) FROM cdb_category WHERE LOWER(name_item) REGEXP 'ocean|sea|marit'))
 WHERE p.order_item_category IS NULL OR p.order_item_category = 0
    OR p.order_item_category NOT IN (SELECT id FROM cdb_category);
