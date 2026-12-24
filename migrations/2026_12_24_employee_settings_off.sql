-- Ordinary employees (role 4) no longer open or change company settings: general settings, taxes, numbering, offices,
-- statuses, tariffs, payment methods, places and the permission list. They keep the read-only lists (view_*).
-- Administrators are not touched. A permission can be given back in Permissions; running this file again does not take it away.

UPDATE cdb_user_role_permissions rp
  JOIN cdb_user_module_actions ma ON ma.id = rp.module_action_id
   SET rp.permitted = 0
 WHERE rp.role_id = 4
   AND NOT EXISTS (SELECT 1 FROM cdb_schema_migrations m WHERE m.name = '2026_12_24_employee_settings_off')
   AND ma.action_name IN (
      'view_tools', 'configurations_all', 'verify_updates', 'manage_default_shipping_info', 'manage_taxes_and_fees',
      'track_invoices', 'create_branch', 'edit_branch', 'delete_branch', 'create_category',
      'edit_category', 'delete_category', 'create_courier_company', 'edit_courier_company', 'delete_courier_company',
      'create_delivery_time', 'edit_delivery_time', 'delete_delivery_time', 'create_office', 'edit_office',
      'delete_office', 'create_packaging', 'edit_packaging', 'delete_packaging', 'create_shipping_mode',
      'edit_shipping_mode', 'delete_shipping_mode', 'create_status', 'edit_status', 'delete_status',
      'create_shipping_tariff', 'edit_shipping_tariff', 'delete_shipping_tariff', 'create_permission', 'edit_permission',
      'delete_permission', 'manage_payment_methods', 'payment_methods_add', 'payment_methods_edit', 'payment_methods_delete',
      'manage_payment_modes', 'payment_mode_edit', 'manage_cities', 'manage_cities_add', 'manage_cities_edit',
      'manage_cities_delete', 'manage_states', 'manage_states_add', 'manage_states_edit', 'manage_states_delete',
      'manage_countries', 'manage_countries_add', 'manage_countries_edit', 'manage_countries_delete');

INSERT INTO cdb_schema_migrations (name, applied_at) SELECT '2026_12_24_employee_settings_off', NOW() FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cdb_schema_migrations WHERE name = '2026_12_24_employee_settings_off');
