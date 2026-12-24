<?php
/**
 * Phone screens that are not in the computer menu (helpers/sl_nav.php), for the phone menu, its search and the app screen list.
 * Every row repeats the rule of its own page, so nobody sees a link that would be refused. The page still checks for itself.
 * Row: [group, id, label, icon, url, words people type].
 */
require_once __DIR__ . '/sl_view.php';
require_once __DIR__ . '/sl_modules.php';

function sl_phoneTools($user): array
{
    if (sl_userIs('client') || sl_userIs('driver')) return [];
    require_once __DIR__ . '/sl_nav.php';
    require_once __DIR__ . '/support_king.php';
    require_once __DIR__ . '/ai_assistant.php';
    require_once __DIR__ . '/finance_switch.php';
    require_once __DIR__ . '/file_sharing.php';
    require_once CDP_ROOT . '/views/sl/data/phone_admin.php';
    require_once CDP_ROOT . '/views/sl/data/dispatch_screens.php';
    require_once CDP_ROOT . '/views/sl/data/pay_verify.php';
    $p = fn($perm) => (bool) $user->cdp_hasPermission($perm);
    $on = fn(string $m) => sl_moduleEnabled($m);
    $dispatch = $on('delivery') && $p(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']);
    $door = $on('delivery') && dl_manager($user);
    $wh = $on('warehouse');
    $rows = [
        [true, 'Daily work', 'queue', 'My queue', 'layers', 'my_queue.php', 'tasks work waiting'],
        [true, 'Daily work', 'scan', 'Scan', 'scan', 'scan.php', 'barcode camera find'],
        [pa_mayApprove($user), 'Daily work', 'approvals', 'Approvals', 'check', 'approvals.php', 'decide leave payroll requests'],
        [$wh && $p(['warehouse_view', 'view_warehouse_delivery']), 'Daily work', 'ready', 'Ready to hand over', 'key', 'handover_ready.php', 'collection pickup'],
        [$p(['print_label', 'print_package']), 'Daily work', 'printjobs', 'Print jobs', 'print', 'print_jobs.php', 'labels receipts printer'],
        [$wh && $p('warehouse_view'), 'Daily work', 'printmany', 'Print many', 'tag', 'warehouse_print.php', 'labels bulk'],
        [cdp_financeEnabled() && sl_pvAllowed($user), 'Daily work', 'payverify', 'Payments to check', 'dollar', 'payments_verify.php', 'verify transfer momo'],
        [$dispatch || $door, 'Riders and last mile', 'dispatchq', 'Dispatch queues', 'route', 'dispatch_queues.php', 'new out late failed'],
        [$dispatch, 'Riders and last mile', 'ridersla', 'Running late', 'clock', 'rider_sla.php', 'delay sla'],
        [$door, 'Riders and last mile', 'delivoffers', 'Offer home delivery', 'truck', 'delivery_offers.php', 'door'],
        [$door, 'Riders and last mile', 'delivprices', 'Price delivery requests', 'tag', 'delivery_prices.php', 'door quote'],
        [$door && !dl_agency() && $p(['manage_freight', 'manage_rider_fees']), 'Riders and last mile', 'delivzones', 'Delivery zones', 'pin', 'delivery_zones.php', 'area fee'],
        [cdp_mgmtCanView($user) && $on('centers'), 'Reports and checks', 'masterrep', 'Master report', 'chart', 'master_report.php', 'branches company'],
        [$on('audit') && pa_mayNumbers($user), 'Reports and checks', 'numberaudit', 'Number audit', 'search', 'number_audit.php', 'missing tracking numbers'],
        [$on('ai') && (cdp_aiCanUse($user) || cdp_aiCanManage($user)), 'Mr. GEE and support', 'geevoice', 'Talk to ' . cdp_kingName(), 'phone', 'gee_voice.php', 'voice speak ai'],
        [$on('ai') && (cdp_aiCanManage($user) || cdp_aiCanSeeInsights($user)), 'Mr. GEE and support', 'aimodels', 'Mr. GEE models', 'ai', 'ai_models.php', 'provider'],
        [$on('support') && cdp_csIsAgent($user), 'Mr. GEE and support', 'supauto', 'Support automations', 'refresh', 'support_automations.php', 'rules'],
        [$on('hrm') && cdp_opsRank($user) >= 1, 'Mine', 'myhr', 'My HR', 'calendar', 'my_hr.php', 'leave payslip shift'],
        [$on('workplace') && fs_can('view') && fs_can('upload'), 'Mine', 'upload', 'Upload files', 'upload', 'file_upload.php', 'share document'],
        [true, 'Mine', 'photo', 'Photo and name', 'image', 'my_photo.php', 'avatar picture'],
        [true, 'Mine', 'setfind', 'Find a setting', 'sliders', 'settings_search.php', 'configure options'],
    ];
    return array_values(array_map(fn($r) => array_slice($r, 1), array_filter($rows, fn($r) => $r[0])));
}

/** The screen with everything this person may open: customers and riders have their own, never the staff menu. */
function sl_phoneMenuUrl(): string
{
    if (sl_userIs('client')) return 'customer_menu.php';
    return sl_userIs('driver') ? sl_route('RiderAccount') : 'menu.php';
}

/** Where this person asks for help: customers support, riders their office chat, agents the desk, other staff the team chat. '' = nowhere (signed out). */
function sl_phoneHelpUrl(): string
{
    global $user;
    if (empty($_SESSION['userid'])) return '';
    if (sl_userIs('client')) return 'support.php';
    if (sl_userIs('driver')) return 'rider_chat.php';
    require_once __DIR__ . '/sl_nav.php';
    if (sl_navAllowed('cs:agent', []) && sl_moduleEnabled('support')) return sl_route('CsInbox');
    return sl_navAllowed('internal:chat', []) ? sl_route('InternalChat') : sl_route('Main');
}

/**
 * May this person open that address? For links that come from shared lists (home screens, settings, control panels), so a phone
 * screen never shows a row that ends on "No access". Each line repeats the rule of its own page, plus its module switch;
 * a page that is not listed is shown, and every page still checks for itself. Values: permission names (any of them),
 * a rule of the menu such as 'ops:admin' (sl_navAllowed), or a function.
 */
function sl_phoneMayOpen(string $href): bool
{
    global $user;
    static $rules = null, $seen = [];
    $page = basename((string) parse_url($href, PHP_URL_PATH));
    // Data exports are for administrators (helpers/export_guard.php, the same signs in the address).
    if (preg_match('/[?&](export=(?!0?(&|$))|(format|fmt)=(csv|xlsx?|excel)|(op|action|do)=export)/i', $href) || preg_match('/(_excel|_export_ajax|_csv)\.php$/i', $page)) {
        require_once __DIR__ . '/export_guard.php';
        if (!cdp_canExportData()) return false;
    }
    if ($page === '') return true;
    if (isset($seen[$page])) return $seen[$page];
    require_once __DIR__ . '/sl_nav.php';
    if ($rules === null) {
        $staff = fn() => !sl_userIs('client') && !sl_userIs('driver');
        $has = fn($perm) => (bool) $user->cdp_hasPermission($perm);
        $dev = fn(string $section) => $has('view_developer'); // the section itself is checked below, as sl_moduleGuardRequest() does
        $devAny = function () use ($user) { require_once __DIR__ . '/devops.php'; return cdp_devLocked() ? cdp_devAssigned($user) : cdp_devCanUse($user); };
        $rules = [
            // warehouse, delivery, riders
            'warehouse.php' => 'warehouse_view', 'warehouse_pickups.php' => ['view_warehouse_pickups', 'view_warehouse_delivery'], 'warehouse_delivery.php' => 'view_warehouse_delivery',
            'pickup_client.php' => fn() => !sl_userIs('client') && $has(['view_warehouse_delivery', 'warehouse_deliver_package', 'view_shipment_list']), 'pickup_aging.php' => 'view_pickup_aging',
            'last_mile.php' => fn() => $staff() && $has('view_pickup_list'), 'rider_dispatch.php' => fn() => $staff() && $has(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']),
            'drivers_list.php' => fn() => $staff() && $has('view_user_list'), 'rider_detail.php' => ['view_rider_detail', 'view_user_list'],
            'delivery_dispatch.php' => function () use ($user, $staff) { require_once __DIR__ . '/delivery_service.php'; return $staff() && dl_manager($user); },
            'delivery_settings.php' => function () use ($user, $has) { require_once __DIR__ . '/delivery_service.php'; return dl_manager($user) && !dl_agency() && $has(['manage_freight', 'manage_rider_fees']); },
            'courier_shipment_tracking.php' => 'track_shipment', 'customer_packages_list.php' => 'view_package_list', 'courier_list.php' => fn() => sl_userIs('client') || $has('view_shipment_list'),
            'courier_view.php' => fn() => sl_userIs('client') || $has('view_shipment_details'), 'customer_packages_view.php' => ['view_package_details', 'view_package_list'],
            // people
            'customers_list.php' => fn() => $staff() && $has('view_client_list'), 'customer_view.php' => ['view_client_list', 'edit_client'], 'users_list.php' => fn() => $staff() && $has(['view_user_list', 'view_role_assignment']),
            'manage_permissions.php' => 'view_role_assignment', 'permission_catalogue.php' => ['view_role_assignment', 'view_permission_list', 'view_module_permissions'],
            // money
            'accounts_receivable.php' => 'view_receivable_accounts', 'financial_overview.php' => 'view_financial_overview', 'transactions.php' => 'view_transactions', 'send_prices.php' => ['send_prices', 'push_notifications'],
            'financial_sheet.php' => fn() => sl_userIs('superadmin') || $has(['financial_sheet', 'manage_finance_switch']),
            'accounting.php' => function () use ($user) { require_once __DIR__ . '/accounting.php'; return acc_allowed($user); },
            // messages, support, AI
            'message_costs.php' => 'view_message_logs', 'comms_settings.php' => 'ops:admin', 'comms_center.php' => ['ops:staff', 'push_notifications', 'manage_newsletter', 'view_message_logs'], 'support_inbox.php' => 'cs:agent',
            'ai_center.php' => function () use ($user) { require_once __DIR__ . '/ai_assistant.php'; return cdp_aiCanManage($user) || cdp_aiCanSeeInsights($user); }, 'ai_assistant.php' => 'ai:use',
            'file_sharing.php' => function () { require_once __DIR__ . '/file_sharing.php'; $c = fs_ctx(); return $c['client'] || $c['admin'] || $c['audit'] || fs_can('view'); },
            // settings, records, developer
            'tools.php' => 'view_tools', 'api_connections.php' => 'manage_api_settings', 'config_sms.php' => 'manage_api_settings', 'config_twilio.php' => 'manage_api_settings', 'payment_mode_list.php' => 'manage_api_settings',
            'api_traffic.php' => ['view_api_logs', 'manage_api_settings'], 'backup.php' => fn() => $user->cdp_is_Admin(), 'client_virtual_mail_box_addresses.php' => 'client_virtual_mail_box_addresses',
            'activity_logs.php' => 'view_activity_logs', 'system_logs.php' => 'view_system_logs', 'security_center.php' => 'view_system_logs', 'reports.php' => 'view_general_reports',
            'exec_dashboard.php' => fn() => $staff() && $has(['main_dashboard_index', 'view_exec_dashboard']), 'data_center.php' => fn() => $staff() && $has(['main_dashboard_index', 'view_exec_dashboard', 'view_dashboard']),
            'control_panels.php' => fn() => $staff() && $has(['view_dashboard_ship', 'view_dashboard_pack', 'view_dashboard_pick', 'view_dashboard_shipments', 'view_dashboard_packages', 'view_dashboard', 'warehouse_view', 'view_warehouse_delivery', 'main_dashboard_index']),
            // the remaining staff screens (App screens list); each value is the page's own first check
            'freight_hub.php' => 'view_freight', 'freight_schedule.php' => 'view_freight', 'cargo_exceptions.php' => 'view_freight', 'waybills.php' => 'view_freight', 'insurance_claims.php' => 'view_freight', 'freight_partners.php' => 'view_freight',
            'loyalty_rewards.php' => 'manage_loyalty', 'push_notifications.php' => 'push_notifications', 'automations.php' => 'manage_automations', 'user_permissions.php' => 'edit_user', 'monitor.php' => 'view_system_logs', 'recycle_bin.php' => 'view_recycle_bin', 'forensics.php' => 'view_forensics',
            'staff_activity.php' => ['view_staff_activity', 'view_staff_productivity'], 'staff_productivity.php' => 'view_staff_productivity', 'handover_ready.php' => ['warehouse_view', 'view_warehouse_delivery'],
            'handover_log.php' => fn() => $staff() && $has(['view_handover_log', 'view_warehouse_delivery', 'warehouse_deliver_package', 'view_staff_activity']), 'my_deliveries.php' => fn() => sl_userIs('client'),
            'agent_portal.php' => function () use ($user) { require_once __DIR__ . '/staffops.php'; return cdp_staffJobRole($user) === 'agent' || cdp_opsRank($user) >= 3; },
            'invoice_builder.php' => function () { require_once CDP_ROOT . '/helpers/invoice_builder.php'; return ib_canManage() || ib_canBuild(); },
            'warehouse_print.php' => 'warehouse_view',
            'cost_management.php' => function () use ($user) { require_once __DIR__ . '/cost_management.php'; return cm_canView($user); },
            'ai_models.php' => function () use ($user) { require_once __DIR__ . '/ai_assistant.php'; return cdp_aiCanManage($user) || cdp_aiCanSeeInsights($user); },
            'delivery_zones.php' => function () use ($user, $has) { require_once __DIR__ . '/delivery_service.php'; return dl_manager($user) && !dl_agency() && $has(['manage_freight', 'manage_rider_fees']); },
            'file_upload.php' => function () { require_once __DIR__ . '/file_sharing.php'; $c = fs_ctx(); return !$c['client'] && fs_can('view') && fs_can('upload'); },
            'package_forensics.php' => fn() => $user->cdp_is_Admin() && $has('view_activity_logs'),
            'accounting_banking.php' => function () use ($user) { require_once __DIR__ . '/accounting.php'; return acc_allowed($user); }, 'accounting_expenses.php' => function () use ($user) { require_once __DIR__ . '/accounting.php'; return acc_allowed($user); }, 'accounting_reports.php' => function () use ($user) { require_once __DIR__ . '/accounting.php'; return acc_allowed($user); }, 'expenses_bills.php' => function () use ($user) { require_once __DIR__ . '/accounting.php'; return acc_allowed($user); },
            'master_view.php' => function () use ($user) { require_once __DIR__ . '/mgmt.php'; return cdp_mgmtCanView($user); }, 'master_report.php' => function () use ($user) { require_once __DIR__ . '/mgmt.php'; return cdp_mgmtCanView($user); },
            'admin_operations.php' => function () { require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; return pa_isManager(); }, 'admin_people.php' => function () { require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; return pa_isManager(); }, 'admin_controls.php' => function () { require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; return pa_isManager(); },
            'approvals.php' => function () use ($user) { require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; return pa_mayApprove($user); }, 'number_audit.php' => function () use ($user) { require_once CDP_ROOT . '/views/sl/data/phone_admin.php'; return pa_mayNumbers($user); },
            'dev_access.php' => $devAny, 'dev_more.php' => $devAny, 'dev_release.php' => $devAny, 'dev_performance.php' => $devAny, 'dev_voice.php' => $devAny, 'iso_readiness.php' => $devAny,
            'dev_overview.php' => fn() => $dev('overview'), 'dev_services.php' => fn() => $dev('services'), 'dev_metrics.php' => fn() => $dev('metrics'), 'dev_logs.php' => fn() => $dev('logs'),
            'dev_alerts.php' => fn() => $dev('alerts'), 'dev_issues.php' => fn() => $dev('issues'), 'dev_deployments.php' => fn() => $dev('deployments'), 'module_controller.php' => fn() => $dev('modules'),
        ];
    }
    $r = $rules[$page] ?? null;
    $ok = $r === null || ($r instanceof Closure ? (bool) $r() : sl_navAllowed($r, []));
    if ($ok) {
        require_once __DIR__ . '/sl_modules.php';
        $ok = sl_moduleOffFor($page) === '';
        $section = sl_moduleDevPages()[$page] ?? '';
        if ($ok && $section !== '') {
            require_once __DIR__ . '/devops.php';
            // a locked console sends its developers to the unlock screen, everyone else to "No access"
            $ok = cdp_devLocked() ? cdp_devAssigned($user) : (cdp_devCanUse($user) && cdp_devSectionAllowed($user, $section));
        }
    }
    return $seen[$page] = $ok;
}

/** Rows of a "..." sheet without the ones this person may not open. */
function sl_phoneMayRows(array $rows): array
{
    return array_values(array_filter($rows, fn($r) => $r && (($r['href'] ?? '') === '' || sl_phoneMayOpen((string) $r['href']))));
}

/** Opening tag content for a row: a link when this person may open the page, a plain box when not. Close it with sl_phoneTagEnd(). */
function sl_phoneTag(string $href): string
{
    return $href !== '' && sl_phoneMayOpen($href) ? 'a href="' . h($href) . '"' : 'div';
}

function sl_phoneTagEnd(string $href): string
{
    return $href !== '' && sl_phoneMayOpen($href) ? 'a' : 'div';
}

/** The settings of your profile (views/sl/phone/Workspace.php): sl_phoneOwnTools() plus account security. */
function sl_phoneProfileTools(): array
{
    return array_merge(sl_phoneOwnTools(), [['Account security', 'Password and fingerprint', 'lock', sl_route('AccountSecurity'), 'password fingerprint sign-in']]);
}

/** The Settings group of the menu for the signed-in person: [label, icon, url]. */
function sl_phoneCompanySettings(): array
{
    require_once __DIR__ . '/sl_phone_sections.php';
    $open = sl_phoneOpenPages();
    $rows = [];
    foreach (sl_navStaff() as $g) if ($g['label'] === 'Settings') foreach ($g['items'] as $it) {
        $u = $it['href'] ?? sl_route($it['board']);
        if (isset($open[(string) strtok($u, '?#')])) $rows[] = [$it['label'], $it['icon'], $u];
    }
    return $rows;
}

/** Rows every signed-in person has: how the app looks, reads and keeps up. [label, note, icon, url, words] */
function sl_phoneOwnTools(): array
{
    return [
        ['Reading and comfort', 'Text size, movement, contrast', 'eye', 'comfort.php', 'accessibility large font'],
        ['Appearance', 'Light, dark or match the device', 'moon', 'appearance.php', 'theme dark night'],
        ['Offline and sync', 'What is saved and what is waiting', 'refresh', 'sync.php', 'connection internet'],
        ['Signed-in devices', 'Sign out a phone or computer you do not use', 'monitor', 'sessions.php', 'security sessions'],
        ['Switch workspace', 'Role, branch or app', 'users', 'switch_workspace.php', 'change role account'],
    ];
}
