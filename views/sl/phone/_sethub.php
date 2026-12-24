<?php
/** Settings on phones and tablets: every group with the pages this person may open. Needs $d and $user. */
$can = fn($p) => $user->cdp_hasPermission($p);
$super = function_exists('sl_userIs') && sl_userIs('superadmin');
@include_once CDP_ROOT . '/helpers/devops.php';
@include_once CDP_ROOT . '/helpers/dev_access.php';
$modulesOk = function_exists('cdp_devSectionAllowed') ? cdp_devSectionAllowed($user, 'modules') : $super;
$groups = [
    'Business' => [
        ['i-warehouse', 'Company', 'Name, logo, addresses, sign-up rules', 'settings_form.php?f=system', $can('view_tools')],
        ['i-sliders', 'Modules', 'Air, sea, finance, Mr. GEE, loyalty on/off', sl_route('ModuleController'), $modulesOk],
        ['i-tag', 'Rates & tariffs', 'Freight price, taxes and route prices', sl_route('Tariffs'), true],
        ['i-pin', 'Shipping addresses', 'Warehouses customers ship to', sl_route('ShippingAddresses'), $can(['manage_shipping_addresses', 'view_tools'])],
        ['i-bell', 'Notifications', 'When and how customers hear', sl_route('NotificationCenter'), $can(['manage_notification_rules', 'view_tools'])],
        ['i-message', 'Message templates', 'WhatsApp, SMS, email', sl_route('MessageTemplates'), $can(['list_sms_templates', 'view_tools'])],
    ],
    'Running the app' => [
        ['i-key', 'Staff & permissions', '', sl_route('StaffPermissions'), $can('view_role_assignment')],
        ['i-image', 'Login page', 'Pictures, texts, sign-in methods', sl_route('LoginSettings'), $can('view_tools')],
        ['i-print', 'Labels', 'Sizes and printers', sl_route('LabelStudio'), $can(['print_label', 'view_tools'])],
        ['i-bolt', 'Automations', '', sl_route('Automations'), $can('manage_automations')],
        ['i-dollar', 'Operating costs', '', sl_route('CostSettings'), $finOn && ($super || $can(['manage_operating_costs', 'view_tools']))],
        ['i-pin', 'Maps & addresses', 'Google Maps or OpenStreetMap', sl_route('MapsSettings'), $can('view_tools')],
        ['i-image', 'Status pictures', 'Air and sea pictures per status', sl_route('StatusPictures'), $can('view_tools')],
        ['i-receipt', 'Receipt layout', '', sl_route('ReceiptStudio'), $can('view_tools')],
        ['i-book', 'All permissions', 'Every action, per role', sl_route('PermissionCatalogue'), $can(['view_role_assignment', 'view_permission_list', 'view_module_permissions'])],
        ['i-phone', 'App screens', 'Phone screen directory', sl_route('AppScreens'), $can('view_tools')],
    ],
    'Connections' => [
        ['i-link', 'API connections', '', sl_route('ApiConnections'), $can('manage_api_settings')],
        ['i-activity', 'Live API traffic', '', sl_route('ApiTraffic'), $can(['view_api_logs', 'manage_api_settings'])],
        ['i-mail', 'Email, SMS and WhatsApp setup', 'SMTP, Hubtel, WhatsApp', sl_route('ApiConnections', ['p' => 'smtp']), $can('manage_api_settings')],
        ['i-globe', 'SEO and app icon', 'Meta description, share card', 'settings_form.php?f=seo', $can('view_tools')],
        ['i-database', 'Backups', 'Download a database backup', 'backup.php', (bool) $user->cdp_is_Admin()],
    ],
    'Find and tidy' => [
        ['i-image', 'Carrier logos', 'Logos on tracking pages', sl_route('CarrierLogos'), $can('view_courier_companies')],
        ['i-image', 'Login pictures', 'One per page', 'login_settings.php?pics=1', $can('view_tools')],
    ],
];
// "Everything else" comes from the shared settings list: leave out rows whose page asks for another permission.
foreach ($d['sets'] as $k => $g) {
    $d['sets'][$k]['items'] = array_values(array_filter($g['items'], fn($i) => sl_phoneMayOpen($i['href'])));
    if (!$d['sets'][$k]['items']) unset($d['sets'][$k]);
}
$d['allN'] = array_sum(array_map(fn($g) => count($g['items']), $d['sets']));
