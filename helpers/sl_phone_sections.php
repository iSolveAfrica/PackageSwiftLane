<?php
/**
 * The bottom bar of a staff screen follows the section the screen belongs to: finance pages get finance places, support
 * pages get support places, and so on. Menu is always the last place. One table for all of it:
 *   'tabs'  home, left, middle (raised), right, then spares. A place the person may not open is replaced by the next spare.
 *           [label, icon, url, rule]. Rule: null = the rule of that page in the computer menu; true = everybody;
 *           a permission or list of permissions; or a name in sl_phoneTabOpen(), for pages stricter than their menu entry.
 *   'pages' every page of the section. 'page.php' => 'tab.php' lights the tab the page was opened from.
 * A page in no section (home, queue, menu, alerts, your profile) keeps the person's own bar (sl_phoneTabs()).
 */
function sl_phoneSections(): array
{
    static $all = null;
    if ($all !== null) return $all;
    $king = function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE';
    return $all = [
        'shipments' => ['name' => 'Shipments', 'tabs' => [
            ['Shipments', 'box', 'admin_operations.php', 'manager'], ['Air', 'plane', 'courier_list.php', null], ['Track', 'route', 'live_tracking.php', null], ['Sea', 'ship', 'customer_packages_list.php', null],
            ['Pre-alerts', 'inbox', 'prealert_list.php', null], ['Loads', 'layers', 'consolidate_list.php', null], ['Find', 'search', 'locker_search.php', null]],
            'pages' => ['admin_operations.php', 'courier_list.php', 'live_tracking.php', 'customer_packages_list.php', 'prealert_list.php', 'locker_search.php', 'control_panels.php', 'documents.php', 'consolidate_list.php',
                'courier_view.php' => 'courier_list.php', 'courier_add.php' => 'courier_list.php', 'courier_edit.php' => 'courier_list.php', 'courier_accept.php' => 'courier_list.php', 'courier_add_multiple.php' => 'courier_list.php', 'courier_add_client.php' => 'courier_list.php',
                'courier_shipment_tracking.php' => 'live_tracking.php', 'consolidate_shipment_tracking.php' => 'live_tracking.php', 'consolidate_package_shipment_tracking.php' => 'live_tracking.php', 'customer_package_tracking.php' => 'live_tracking.php',
                'customer_packages_view.php' => 'customer_packages_list.php', 'customer_packages_add.php' => 'customer_packages_list.php', 'customer_packages_multiple.php' => 'customer_packages_list.php', 'customer_package_edit.php' => 'customer_packages_list.php', 'customer_packages_add_from_prealert.php' => 'prealert_list.php', 'prealert_add.php' => 'prealert_list.php',
                'consolidate_package_list.php' => 'consolidate_list.php', 'consolidate_view.php' => 'consolidate_list.php', 'consolidate_add.php' => 'consolidate_list.php', 'consolidate_edit.php' => 'consolidate_list.php', 'consolidate_package_edit.php' => 'consolidate_list.php', 'load_check.php' => 'consolidate_list.php', 'unload.php' => 'consolidate_list.php', 'packing_list.php' => 'consolidate_list.php', 'shipping_label.php']],
        'warehouse' => ['name' => 'Warehouse', 'tabs' => [
            ['Warehouse', 'warehouse', 'warehouse.php', null], ['Intake', 'inbox', 'package_intake.php', null], ['Hand out', 'key', 'pickup_client.php', null], ['Ready', 'check', 'handover_ready.php', ['warehouse_view', 'view_warehouse_delivery']],
            ['Pickups', 'box', 'warehouse_pickups.php', null], ['Print', 'print', 'print_jobs.php', ['print_label', 'print_package']], ['Scan', 'scan', 'scan.php', true]],
            'pages' => ['warehouse.php', 'package_intake.php', 'pickup_client.php', 'handover_ready.php', 'warehouse_pickups.php', 'scan.php', 'print_jobs.php', 'warehouse_print.php' => 'print_jobs.php', 'warehouse_delivery.php' => 'pickup_client.php', 'warehouse_delivery_consolidation.php' => 'pickup_client.php',
                'handover_log.php' => 'pickup_client.php', 'pickup_aging.php' => 'handover_ready.php', 'custody.php' => 'pickup_client.php', 'courier_deliver_shipment.php' => 'pickup_client.php', 'customer_package_deliver.php' => 'pickup_client.php', 'consolidate_deliver_shipment.php' => 'pickup_client.php', 'consolidate_package_deliver_shipment.php' => 'pickup_client.php']],
        'delivery' => ['name' => 'Delivery and riders', 'tabs' => [
            ['Riders', 'wheel', 'drivers_list.php', null], ['Live', 'pin', 'rider_tracking.php', null], ['Dispatch', 'route', 'rider_dispatch.php', null], ['Pickups', 'truck', 'pickup_list.php', null],
            ['Requests', 'inbox', 'delivery_dispatch.php', null], ['Deliveries', 'track', 'delivery_tracking.php', null], ['Last mile', 'truck', 'last_mile.php', null]],
            'pages' => ['drivers_list.php', 'rider_tracking.php', 'rider_dispatch.php', 'pickup_list.php', 'delivery_dispatch.php', 'delivery_tracking.php', 'last_mile.php', 'dispatch_queues.php' => 'rider_dispatch.php', 'rider_sla.php' => 'rider_dispatch.php', 'rider_detail.php' => 'drivers_list.php', 'drivers_edit.php' => 'drivers_list.php',
                'driver_app.php' => 'drivers_list.php', 'rider_settings.php' => 'drivers_list.php', 'smart_routing.php' => 'rider_dispatch.php', 'route_planner.php' => 'rider_dispatch.php', 'pickup_add.php' => 'pickup_list.php', 'pickup_add_full.php' => 'pickup_list.php', 'pickup_accept.php' => 'pickup_list.php', 'pickup_view.php' => 'pickup_list.php',
                'delivery_offers.php' => 'delivery_dispatch.php', 'delivery_prices.php' => 'delivery_dispatch.php', 'delivery_pricing.php' => 'delivery_dispatch.php', 'delivery_zones.php' => 'delivery_dispatch.php', 'delivery_settings.php' => 'delivery_dispatch.php', 'delivery_job.php' => 'delivery_dispatch.php', 'delivery_done.php' => 'delivery_dispatch.php', 'delivery_request.php' => 'delivery_dispatch.php']],
        'freight' => ['name' => 'Freight', 'tabs' => [
            ['Freight', 'plane', 'freight_hub.php', null], ['Schedule', 'calendar', 'freight_schedule.php', null], ['Problems', 'alert', 'cargo_exceptions.php', null], ['Waybills', 'file', 'waybills.php', null], ['Claims', 'shield', 'insurance_claims.php', null], ['Partners', 'users', 'freight_partners.php', null]],
            'pages' => ['freight_hub.php', 'freight_schedule.php', 'cargo_exceptions.php', 'waybills.php', 'insurance_claims.php', 'freight_partners.php', 'agent_portal.php', 'exception.php' => 'cargo_exceptions.php']],
        'manage' => ['name' => 'Manage', 'tabs' => [
            ['Manage', 'sliders', 'admin_controls.php', 'manager'], ['People', 'users', 'admin_people.php', 'manager'], ['Approvals', 'check', 'approvals.php', 'approve'], ['Reports', 'chart', 'reports.php', null],
            ['Overview', 'gauge', 'exec_dashboard.php', null], ['Data', 'globe', 'data_center.php', null], ['Activity', 'clock', 'activity_logs.php', null]],
            'pages' => ['admin_controls.php', 'approvals.php', 'reports.php', 'report_view.php' => 'reports.php', 'master_report.php' => 'reports.php', 'exec_dashboard.php', 'master_view.php', 'data_center.php', 'loyalty_rewards.php', 'promos.php']],
        'people' => ['name' => 'People', 'tabs' => [
            ['People', 'users', 'admin_people.php', 'manager'], ['Attendance', 'clock', 'attendance.php', null], ['Staff', 'warehouse', 'staff_hub.php', null], ['HR', 'calendar', 'hrm.php', null],
            ['Roles', 'shield', 'users_list.php', null], ['Activity', 'activity', 'staff_activity.php', null], ['Approvals', 'check', 'approvals.php', 'approve']],
            'pages' => ['admin_people.php', 'attendance.php', 'staff_hub.php', 'hrm.php', 'users_list.php', 'staff_activity.php', 'staff_productivity.php' => 'staff_hub.php', 'staff_profile.php' => 'staff_hub.php', 'users_add.php' => 'users_list.php', 'users_edit.php' => 'users_list.php', 'my_hr.php' => 'hrm.php', 'departments.php' => 'users_list.php',
                'manage_permissions.php' => 'users_list.php', 'user_permissions.php' => 'users_list.php', 'permission_catalogue.php' => 'users_list.php']],
        'customers' => ['name' => 'Customers', 'tabs' => [
            ['Customers', 'users', 'customers_list.php', null], ['Recipients', 'pin', 'recipients_admin_list.php', null], ['Add', 'plus', 'customers_add.php', 'add_client'], ['Support', 'ticket', 'support_inbox.php', null], ['WhatsApp', 'whatsapp', 'comms_inbox.php', null], ['Air', 'plane', 'courier_list.php', null]],
            'pages' => ['customers_list.php', 'recipients_admin_list.php', 'customers_add.php', 'recipients_list.php' => 'recipients_admin_list.php', 'recipients_add.php' => 'recipients_admin_list.php', 'recipients_edit.php' => 'recipients_admin_list.php', 'customer_view.php' => 'customers_list.php', 'customers_edit.php' => 'customers_list.php', 'customer_workspace.php' => 'customers_list.php', 'client_virtual_mail_box_addresses.php' => 'customers_list.php']],
        'support' => ['name' => 'Support', 'tabs' => [
            ['Care', 'help', 'support_hub.php', null], ['WhatsApp', 'whatsapp', 'comms_inbox.php', null], ['Inbox', 'ticket', 'support_inbox.php', null], ['Playbooks', 'book', 'support_playbook.php', null], ['Customers', 'users', 'customers_list.php', null], ['Reports', 'chart', 'support_reports.php', null]],
            'pages' => ['support_hub.php', 'comms_inbox.php', 'support_inbox.php', 'support_playbook.php', 'support_reports.php' => 'support_hub.php', 'support_ticket.php' => 'support_inbox.php', 'support_customer.php' => 'support_inbox.php', 'support_records.php' => 'support_hub.php', 'support_rules.php' => 'support_hub.php', 'support_channels.php' => 'support_hub.php', 'support_automations.php' => 'support_hub.php', 'support_ai.php' => 'support_hub.php',
                'whatsapp_web.php' => 'comms_inbox.php', 'comms_customers.php' => 'support_inbox.php']],
        'messages' => ['name' => 'Notifications and messages', 'tabs' => [
            ['Messages', 'bell', 'comms_hub.php', null], ['Outbox', 'archive', 'comms_outbox.php', null], ['Send', 'send', 'comms_send.php', null], ['Automatic', 'bolt', 'comms_automations.php', null], ['Statuses', 'track', 'comms_statuses.php', null], ['Surveys', 'star', 'comms_surveys.php', null]],
            'pages' => ['comms_hub.php', 'comms_outbox.php', 'comms_send.php', 'comms_automations.php', 'comms_statuses.php' => 'comms_automations.php', 'comms_surveys.php' => 'comms_hub.php', 'comms_center.php' => 'comms_hub.php', 'comms_settings.php' => 'comms_hub.php', 'message_logs.php' => 'comms_outbox.php', 'compose_message.php' => 'comms_send.php', 'campaigns.php' => 'comms_send.php', 'campaign.php' => 'comms_send.php',
                'push_notifications.php' => 'comms_send.php', 'push_notifications_consolidation.php' => 'comms_send.php', 'newsletter.php' => 'comms_send.php', 'templates_sms.php' => 'comms_automations.php', 'templates_whatsapp.php' => 'comms_automations.php', 'templates_email.php' => 'comms_automations.php', 'notification_center.php' => 'comms_hub.php', 'notify_studio.php' => 'comms_automations.php', 'notifications.php' => 'comms_hub.php']],
        'team' => ['name' => 'Team', 'tabs' => [
            ['Notices', 'bell', 'notice_board.php', null], ['Files', 'folder', 'file_sharing.php', 'files'], ['Chat', 'message', 'internal_chat.php', null], ['Upload', 'upload', 'file_upload.php', 'upload'], ['Queue', 'layers', 'my_queue.php', true]],
            'pages' => ['notice_board.php', 'file_sharing.php', 'internal_chat.php', 'file_upload.php', 'file_access.php' => 'file_sharing.php', 'share.php' => 'file_sharing.php']],
        'finance' => ['name' => 'Finance', 'tabs' => [
            ['Finance', 'chart', 'financial_overview.php', null], ['Owed', 'receipt', 'accounts_receivable.php', null], ['Payments', 'dollar', 'transactions.php', null], ['Books', 'book', 'accounting.php', 'books'],
            ['Billing', 'card', 'financial_sheet.php', null], ['Prices', 'send', 'send_prices.php', null], ['Costs', 'gauge', 'cost_management.php', null], ['Invoices', 'file', 'invoice_builder.php', null]],
            'pages' => ['financial_overview.php', 'accounts_receivable.php', 'transactions.php', 'accounting.php', 'financial_sheet.php', 'send_prices.php', 'cost_management.php', 'invoice_builder.php', 'accounting_banking.php' => 'accounting.php', 'accounting_expenses.php' => 'accounting.php', 'accounting_reports.php' => 'accounting.php', 'accounting_bills.php' => 'accounting.php', 'expenses_bills.php' => 'accounting.php', 'cost_settings.php' => 'cost_management.php', 'report_customers_balance_detail.php' => 'accounts_receivable.php', 'financial_sheet_consolidation.php' => 'financial_sheet.php', 'global_payments_gateways.php' => 'transactions.php', 'payments_verify.php' => 'transactions.php',
                'add_payment_gateways_courier.php' => 'transactions.php', 'add_payment_gateways_package.php' => 'transactions.php', 'add_payment_gateways_consolidate.php' => 'transactions.php', 'add_payment_gateways_consolidate_package.php' => 'transactions.php', 'rate_bands.php' => 'send_prices.php', 'bill_change.php' => 'financial_sheet.php']],
        'ai' => ['name' => $king, 'tabs' => [
            ['Centre', 'gauge', 'ai_center.php', null], ['Voice', 'phone', 'gee_voice.php', 'ai'], [$king, 'ai', 'ai_assistant.php', null], ['Models', 'cpu', 'ai_models.php', 'ai:manage'], ['Customers', 'help', 'support_ai.php', null], ['Support', 'ticket', 'support_inbox.php', null]],
            'pages' => ['ai_center.php', 'gee_voice.php', 'ai_models.php', 'ai_studio.php' => 'ai_center.php', 'gee_sources.php' => 'ai_center.php']],
        'checks' => ['name' => 'Checks', 'tabs' => [
            ['Security', 'shield', 'security_center.php', 'view_system_logs'], ['Live', 'eye', 'monitor.php', null], ['Forensics', 'search', 'forensics.php', null], ['Logs', 'activity', 'log_center.php', null], ['Activity', 'clock', 'activity_logs.php', null], ['Bin', 'trash', 'recycle_bin.php', null]],
            'pages' => ['security_center.php', 'monitor.php', 'forensics.php', 'log_center.php', 'activity_logs.php' => 'log_center.php', 'system_logs.php' => 'log_center.php', 'recycle_bin.php', 'package_forensics.php' => 'forensics.php', 'number_audit.php' => 'forensics.php']],
        'settings' => ['name' => 'Settings', 'tabs' => [
            ['Settings', 'cog', 'tools.php', null], ['Rates', 'dollar', 'shipping_tariffs.php', null], ['Find', 'search', 'settings_search.php', true], ['Modules', 'sliders', 'module_controller.php', null], ['Rules', 'bolt', 'automations.php', null], ['Labels', 'print', 'label_studio.php', null], ['Access', 'key', 'manage_permissions.php', null]],
            'pages' => ['tools.php', 'shipping_tariffs.php', 'settings_search.php', 'automations.php', 'label_studio.php', 'module_controller.php', 'settings_form.php' => 'tools.php', 'api_connections.php' => 'tools.php', 'api_access.php' => 'tools.php', 'api_monitor.php' => 'tools.php', 'api_traffic.php' => 'tools.php', 'maps_settings.php' => 'tools.php', 'shipping_addresses.php' => 'tools.php',
                'login_settings.php' => 'tools.php', 'status_pictures.php' => 'label_studio.php', 'app_screens.php' => 'tools.php', 'receipt_studio.php' => 'label_studio.php', 'carrier_logo_settings.php' => 'tools.php', 'catalog.php' => 'tools.php', 'backup.php' => 'tools.php', 'design_system.php' => 'tools.php']],
    ];
}

/** [section key, the tab page to light] of a page, or ['', '']. */
function sl_phoneSectionOf(string $page): array
{
    static $map = null;
    if ($map === null) {
        $map = [];
        foreach (sl_phoneSections() as $k => $s) foreach ($s['pages'] as $p => $tab) {
            if (is_int($p)) $p = $tab;
            $map[$p] ??= [$k, $tab];
        }
    }
    return $map[$page] ?? ['', ''];
}

/** Pages the signed-in person finds in the computer menu, by address. The menu's own rules, without its counts. */
function sl_phoneOpenPages(): array
{
    static $open = null;
    if ($open !== null) return $open;
    global $user;
    $open = [];
    require_once __DIR__ . '/sl_nav.php';
    require_once __DIR__ . '/finance_switch.php';
    require_once __DIR__ . '/sl_modules.php';
    require_once __DIR__ . '/ai_assistant.php';
    require_once __DIR__ . '/support.php';
    require_once __DIR__ . '/secops.php';
    $finance = cdp_financeEnabled();
    foreach (sl_navStaff() as $g) {
        if (!empty($g['finance']) && !$finance) continue;
        foreach ($g['items'] as $it) {
            if ((!empty($it['finance']) && !$finance) || !sl_navAllowed($it['perm'], $it) || !sl_navItemEnabled($it['id']) || (!empty($it['gate']) && !sl_navItemEnabled($it['gate']))) continue;
            if (isset($it['shield']) && ($it['shield'] === 'only') !== sl_shieldOpenable($user)) continue;
            $open[(string) strtok($it['href'] ?? sl_route($it['board']), '?#')] = true;
        }
    }
    return $open;
}

/** May the signed-in person open this place? Every page still checks for itself. */
function sl_phoneTabOpen(string $url, $rule): bool
{
    global $user;
    $open = sl_phoneOpenPages();
    if ($rule === true || $url === basename(strtok((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '?'))) return true; // the page they are on
    $dev = sl_moduleDevPages()[$url] ?? ''; // pages of the developer side ask for developer access on top of the permission
    if ($dev !== '' && !sl_secopsDevAllowed($user, $dev)) return false;
    if ($rule === null) return isset($open[$url]);
    if ($rule === 'manager') return sl_userIs('superadmin') || sl_userIs('admin');
    if ($rule === 'approve') { require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; return pa_mayApprove($user); }
    if ($rule === 'ai') return isset($open['ai_assistant.php']);
    if ($rule === 'ai:manage') return isset($open['ai_center.php']);
    if ($rule === 'books') { require_once __DIR__ . '/accounting.php'; return isset($open[$url]) && acc_allowed($user); }
    if ($rule === 'files') { require_once __DIR__ . '/file_sharing.php'; return isset($open[$url]) && fs_can('view'); }
    if ($rule === 'upload') { require_once __DIR__ . '/file_sharing.php'; return sl_moduleEnabled('workplace') && fs_can('view') && fs_can('upload'); }
    if (strpos($url, 'handover_') === 0 && !sl_moduleEnabled('warehouse')) return false;
    return (bool) $user->cdp_hasPermission($rule);
}

/** The bar of a section for the signed-in person: [label, icon, url, kind] x 4, then Menu. [] = fewer than three places are open to them. */
function sl_phoneSectionTabs(string $key): array
{
    static $made = [];
    if (isset($made[$key])) return $made[$key];
    $tabs = sl_phoneSections()[$key]['tabs'] ?? [];
    $slot = array_slice($tabs, 0, 4);
    $spare = array_slice($tabs, 4);
    $bar = [];
    foreach ([0, 2, 1, 3] as $i) { // the home and the middle are filled first
        $t = isset($slot[$i]) && sl_phoneTabOpen($slot[$i][2], $slot[$i][3]) ? $slot[$i] : null;
        while (!$t && $spare) { $s = array_shift($spare); if (sl_phoneTabOpen($s[2], $s[3])) $t = $s; }
        if ($t) $bar[$i] = [$t[0], $t[1], $t[2], $i === 2 ? 'mid' : ''];
    }
    if (count($bar) < 3) return $made[$key] = [];
    ksort($bar);
    if (count($bar) === 3) $bar = array_merge([['Home', 'home', sl_route('Main'), '']], array_values($bar));
    $bar = array_values($bar);
    foreach ($bar as $i => $t) $bar[$i][3] = $i === 2 ? 'mid' : '';
    $bar[] = ['Menu', 'menu', 'menu.php', 'menu'];
    return $made[$key] = $bar;
}
