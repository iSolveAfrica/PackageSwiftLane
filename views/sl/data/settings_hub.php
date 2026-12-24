<?php
/** Data for the Settings hub (SettingsHub.dc.html): cdb_settings and the index of every settings page (messaging lives in comms_settings.php). */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/querys.php';
require_once CDP_ROOT . '/helpers/sl_nav.php';

/** Every settings page outside this hub, grouped (also the source of the settings search). */
function sl_settingsCatalog($user): array
{
    return [
        ['label' => 'Company and system', 'icon' => 'i-cog', 'items' => [
            ['Company and system', 'Name, address, sign-up rules, lockers', 'settings_form.php?f=system', 'view_tools'], ['Language, currency and rate', 'Language, time zone, money format, USD rate', 'tools.php#language', 'view_tools'],
            ['Rider help numbers', 'Who riders call, and what SOS calls', 'settings_form.php?f=phones', 'view_tools'],
            ['Logo and images', 'Logo, web logo, favicon', 'settings_form.php?f=logo', 'view_tools'], ['Search and sharing (SEO)', 'Meta description, keywords, share card', 'settings_form.php?f=seo', 'view_tools'], ['Maps & addresses', 'Google Maps or OpenStreetMap, API keys, map look, address search', 'maps_settings.php', 'view_tools'], ['Taxes and fees', 'Tax, insurance, declared value, weight units', 'taxesadnfees.php', 'view_tools'],
            ['Tracking and invoice numbers', 'Prefixes, digits, terms and signatures', 'track_invoice.php', 'view_tools'], ['New shipment defaults', 'Default service, packaging, courier, payment', 'info_ship_default.php', 'view_tools'],
            ['Backup', 'Download a database backup', 'backup.php', 'view_tools'],
            ...((int)$user->userlevel === 9 && defined('CDP_DB_IMPORT_ENABLED') && CDP_DB_IMPORT_ENABLED === true ? [['Database import', 'Upload and check a main database export', 'backup.php', 'view_tools']] : [])]],
        ['label' => 'Messaging', 'icon' => 'i-message', 'items' => [
            ['WhatsApp provider', 'UltraMsg or Meta Cloud API, link the phone by QR, webhook', 'comms_settings.php#cs-whatsapp', 'ops:admin'], ['SMS providers', 'Hubtel, mNotify, default and fallback', 'comms_settings.php#cs-sms', 'ops:admin'],
            ['E-mail server', 'SMTP or PHP mail, from address, check the server', 'comms_settings.php#cs-email', 'ops:admin'], ['Sending rules', 'Master switch, who sends status messages, quiet hours, reminders', 'comms_settings.php#cs-rules', 'ops:admin'],
            ['Consent and opt-out', 'STOP keywords and customer choices', 'comms_settings.php#cs-consent', 'ops:admin'], ['Test send', 'One WhatsApp, SMS or e-mail with the saved settings', 'comms_settings.php#cs-test', 'ops:admin'],
            ['Automations', 'Everything that sends a message, per channel', 'comms_automations.php', 'ops:staff'],
            ['SMS (legacy Nexmo / Twilio)', 'Older SMS gateways', 'config_sms.php', 'view_tools'], ['Twilio', 'Twilio account', 'config_twilio.php', 'view_tools']]],
        ['label' => 'Logistics lists', 'icon' => 'i-truck', 'items' => [
            ['Offices', 'Offices and hubs', 'offices_list.php', 'view_tools'], ['Branch offices', 'Agencies and branches', 'branchoffices_list.php', 'view_tools'], ['Courier companies', 'Carriers you work with', 'courier_company_list.php', 'view_tools'], ['Carrier logos', 'Upload and fit each carrier\'s logo', 'carrier_logo_settings.php', 'view_courier_companies'],
            ['Packaging', 'Box and bag types', 'packaging_list.php', 'view_tools'], ['Shipping modes', 'Air, sea, express…', 'shipping_mode_list.php', 'view_tools'], ['Delivery times', 'Service levels', 'delivery_time_list.php', 'view_tools'],
            ['Shipment statuses', 'Names and colours of statuses', 'status_courier_list.php', 'view_tools'], ['Item categories', 'What customers ship', 'category_list.php', 'view_tools'], ['Incoterms', 'Trade terms', 'incoterms_list.php', 'view_tools'],
            ['Shipping lines', 'Sea carriers', 'shipline_list.php', 'view_tools'], ['Shipping addresses', 'Warehouse addresses customers ship to', 'shipping_addresses.php', 'view_tools']]],
        ['label' => 'Payments', 'icon' => 'i-card', 'items' => [
            ['Payment gateways', 'Stripe, PayPal, Paystack, Hubtel, wire', 'payment_mode_list.php', 'view_tools'], ['Payment methods', 'Cash, card, mobile money…', 'payment_methods_list.php', 'view_tools'], ['Gateway keys', 'Masked keys and live checks', 'api_connections.php?p=stripe', 'manage_api_settings']]],
        ['label' => 'Places', 'icon' => 'i-globe', 'items' => [
            ['Countries', 'Country list', 'countries_list.php', 'view_tools'], ['States and regions', 'State list', 'states_list.php', 'view_tools'], ['Cities', 'City list', 'cities_list.php', 'view_tools']]],
        ['label' => 'Templates', 'icon' => 'i-file', 'items' => [
            ['Status messages', 'WhatsApp, SMS and e-mail text for every shipment status', 'comms_statuses.php', 'ops:staff'],
            ['Other message templates', 'Sign-up, pickup code, payments and the other triggers', 'comms_automations.php?tab=other', 'ops:staff'],
            ['E-mail builder', 'Drag-and-drop e-mails and campaigns', 'comms_send.php?mode=campaign&channel=email', 'manage_newsletter']]],
    ];
}

function sl_settingsIndex($user): array
{
    $g = sl_settingsCatalog($user);
    $q = trim((string) ($_GET['sq'] ?? ''));
    $grp = (string) ($_GET['grp'] ?? '');
    $out = [];
    $all = 0;
    $chips = [];
    foreach ($g as $x) {
        $items = [];
        foreach ($x['items'] as $i) {
            // ops:* (rank gates of Notifications & Messages) and the other nav rules; plain permissions otherwise.
            if (!(strpos($i[3], ':') !== false ? sl_navAllowed($i[3], []) : $user->cdp_hasPermission($i[3]))) continue;
            $all++;
            if ($q !== '' && stripos($i[0] . ' ' . $i[1], $q) === false) continue;
            $items[] = ['t' => $i[0], 'd' => $i[1], 'href' => $i[2]];
        }
        $chips[] = ['label' => $x['label'], 'icon' => $x['icon'], 'n' => count($items), 'cls' => $grp === $x['label'] ? 'on' : '', 'href' => sl_url(['grp' => $grp === $x['label'] ? null : $x['label']]) . '#all'];
        if ($items && ($grp === '' || $grp === $x['label'])) $out[] = ['label' => $x['label'], 'icon' => $x['icon'], 'items' => $items];
    }
    return ['sets' => $out, 'grps' => $chips, 'allN' => $all, 'sq' => $q, 'noSets' => !$out];
}

/**
 * Search index for the Settings search box (views/sl/pages/SettingsHub.php, dataJs/sl/settings_search.js):
 * the Settings menu pages, other settings pages people look for, and the settings catalogue.
 * Fields on the hub page itself are indexed in the browser. Only what this user may open.
 */
function sl_settingsSearchIndex($user): array
{
    // Extra words people type for each Settings menu page.
    $kw = [
        'general' => 'company name address phone email language currency exchange rate time zone units appearance theme otp security insurance',
        'apis' => 'integrations api keys connections webhooks providers', 'apitraffic' => 'api logs requests calls monitor',
        'costs' => 'server sms whatsapp email cost price budget', 'maps' => 'google maps openstreetmap geocoding address autocomplete',
        'addr' => 'warehouse us uk china dubai address customers ship to', 'loginpg' => 'login register forgot password otp pictures background images branding sign in',
        'tariffs' => 'rates prices per kg pound cbm freight charges fees taxes tariff', 'promos' => 'promotion discount promo code offer ribbon',
        'statuspics' => 'status images pictures icons', 'screens' => 'mobile app phone screens pwa',
        'devmod' => 'modules switch on off features enable disable', 'perm' => 'roles permissions access staff who can',
        'permcat' => 'permission list catalogue every action', 'lblstudio' => 'label print printer 4x6 barcode qr',
        'rcptstudio' => 'receipt invoice layout print', 'auto' => 'workflow automation rules triggers',
        'rfees' => 'rider driver fees delivery pay', 'cschan' => 'support channels customer service sla tickets',
    ];
    $out = [];
    foreach (sl_navStaff() as $g) {
        foreach ($g['items'] as $it) {
            $isSettings = $g['label'] === 'Settings' || isset($kw[$it['id']]);
            if (!$isSettings || $it['id'] === 'general' || !sl_navAllowed($it['perm'] ?? null, $it)) continue;
            if (function_exists('sl_navItemEnabled') && !sl_navItemEnabled($it['id'])) continue;
            $out[] = ['t' => $it['label'], 'd' => $g['label'] === 'Settings' ? 'Settings page' : $g['label'], 'href' => $it['href'] ?? sl_route($it['board']),
                'g' => 'Pages', 'icon' => 'i-' . $it['icon'], 'kw' => $kw[$it['id']] ?? ''];
        }
    }
    foreach (sl_settingsCatalog($user) as $x) {
        foreach ($x['items'] as $i) {
            if (!(strpos($i[3], ':') !== false ? sl_navAllowed($i[3], []) : $user->cdp_hasPermission($i[3]))) continue;
            $out[] = ['t' => $i[0], 'd' => $i[1], 'href' => $i[2], 'g' => $x['label'], 'icon' => $x['icon'], 'kw' => ''];
        }
    }
    return $out;
}

function sl_settingsHubData($user, $core): array
{
    $s = cdp_getSettingsCourier();
    $d = sl_settingsIndex($user);
    $d['s'] = $s;
    $d['timezones'] = DateTimeZone::listIdentifiers();
    $d['languages'] = ['en' => 'English', 'es' => 'Español', 'fr' => 'Français', 'ar' => 'العربية'];
    $d['formats'] = [1 => '1234.56', 2 => '1,234.56', 3 => '1234,56', 4 => '1.234,56'];
    $d['countries'] = sl_rows('SELECT name FROM cdb_countries ORDER BY name');
    $d['rateLog'] = sl_tableExists('cdb_exchange_rate_log') ? array_map(fn($r) => ['what' => number_format((float) $r->old_rate, 2) . ' → ' . number_format((float) $r->new_rate, 2), 'who' => trim((string) $r->who) ?: 'System', 'when' => sl_ago($r->changed_at)],
        sl_rows("SELECT l.*, CONCAT(u.fname, ' ', u.lname) who FROM cdb_exchange_rate_log l LEFT JOIN cdb_users u ON u.id = l.changed_by ORDER BY l.id DESC LIMIT 5")) : [];
    $d['canComms'] = sl_navAllowed('ops:admin', []);
    $d['canEdit'] = $user->cdp_hasPermission('view_tools');
    $d['searchIndex'] = sl_settingsSearchIndex($user);
    return $d;
}
