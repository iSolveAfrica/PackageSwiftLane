-- The customer role (1) held permissions that only staff use (confirm payments, delete, cancel, deliver and assign
-- shipments, add and delete customers). The endpoints now refuse customers (helpers/ajax_guard.php); this switches the
-- rights off as well. Kept on purpose: view_client_list and edit_client (a customer's own profile through the API),
-- view_payment_list and view_payment_shipment_list (their own Payments page), and everything the customer app shows.
-- A permission can be given back in Permissions; running this file again does not take it away.

UPDATE cdb_user_role_permissions rp
  JOIN cdb_user_module_actions ma ON ma.id = rp.module_action_id
   SET rp.permitted = 0
 WHERE rp.role_id = 1
   AND NOT EXISTS (SELECT 1 FROM cdb_schema_migrations m WHERE m.name = '2026_12_24_customer_role_staff_grants')
   AND ma.action_name IN ('verify_payments', 'delete_shipment', 'assign_drivers', 'deliver_shipment', 'cancel_shipment',
      'add_client', 'delete_client', 'send_email_attachment', 'payments_gateways_consolidate_shipment',
      'payments_gateways_package_consolidate', 'view_dashboard_ship', 'view_sales_graph');

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_customer_role_staff_grants', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_customer_role_staff_grants');
