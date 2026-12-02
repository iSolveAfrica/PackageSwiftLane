<?php
/**
 * Navigation registry for the Swift Lane shell.
 *
 * Groups and items follow the approved design (sidebar of Main.dc.html and
 * ClientDashboard.dc.html). Every item carries the permission(s) that unlock it
 * and, where the design shows a counter, a callback that computes the live
 * figure from the database. Unknown permission keys hide the item for everyone
 * except the super admin, so a module that is not yet licensed to a role
 * never appears in its menu.
 */
require_once __DIR__ . '/sl_view.php';

/**
 * Lightweight count helper used by nav counters (errors return 0).
 * The shell renders ~20 of these on every page, so results are kept in the
 * session for a short time (per user + query) instead of re-querying each click.
 */
function sl_navCount(string $sql, array $binds = []): int
{
    $ttl = 45;
    $key = null;
    if (session_status() === PHP_SESSION_ACTIVE) {
        global $user;
        $key = md5((int) ($user->uid ?? 0) . '|' . $sql . '|' . json_encode($binds));
        $hit = $_SESSION['sl_nav_counts'][$key] ?? null;
        if (is_array($hit) && ($hit[0] ?? 0) > time() - $ttl) {
            return (int) $hit[1];
        }
    }
    try {
        $n = (int) sl_scalar($sql, $binds, 0);
    } catch (Throwable $e) {
        return 0;
    }
    if ($key !== null) {
        $cache = is_array($_SESSION['sl_nav_counts'] ?? null) ? $_SESSION['sl_nav_counts'] : [];
        // drop stale entries so the session does not grow without bound
        $cache = array_filter($cache, fn($v) => is_array($v) && ($v[0] ?? 0) > time() - $ttl);
        $cache[$key] = [time(), $n];
        $_SESSION['sl_nav_counts'] = $cache;
    }
    return $n;
}

function sl_navAgencyWhere(string $alias = 'a'): string
{
    if (!function_exists('cdp_getAgencyContext')) {
        return '';
    }
    $ctx = cdp_getAgencyContext();
    if (!empty($ctx['is_restricted']) && !empty($ctx['agency_id'])) {
        return " AND {$alias}.agency = " . (int) $ctx['agency_id'];
    }
    return '';
}

/** Staff navigation (admin, employee, agency, driver). */
function sl_navStaff(): array
{
    $w = sl_navAgencyWhere('a');
    return [
        // Operations is the cross-mode desk only; air, sea and warehouse work live in their own groups.
        ['label' => 'Chat', 'items' => [
            ['id' => 'internalchat', 'label' => 'Chat', 'icon' => 'message', 'board' => 'InternalChat', 'perm' => 'internal:chat',
                'count' => fn() => sl_tableExists('cdb_internal_chat_messages') ? sl_navCount('SELECT COUNT(*) FROM cdb_internal_chat_messages msg JOIN cdb_internal_chat_members m ON m.chat_id=msg.chat_id WHERE m.user_id=:u AND msg.id>m.last_read_id AND (msg.sender_id IS NULL OR msg.sender_id<>:sender)', [':u'=>(int)($_SESSION['userid']??0),':sender'=>(int)($_SESSION['userid']??0)]) : 0],
            ['id' => 'noticeboard', 'label' => 'Notice Board', 'icon' => 'bell', 'board' => 'NoticeBoard', 'perm' => null,
                'count' => fn() => sl_tableExists('cdb_notices') ? sl_navCount("SELECT COUNT(*) FROM cdb_notices n WHERE n.deleted=0 AND n.audience='staff' AND n.created_at > NOW() - INTERVAL 14 DAY AND NOT EXISTS (SELECT 1 FROM cdb_notice_reads r WHERE r.notice_id=n.id AND r.user_id=:u)", [':u' => (int) ($_SESSION['userid'] ?? 0)]) : 0],
            ['id' => 'filesharing', 'label' => 'File Sharing', 'icon' => 'folder', 'board' => 'FileSharing', 'href' => 'file_sharing.php', 'perm' => null],
        ]],
        ['label' => 'Operations', 'items' => [
            ['id' => 'dash', 'label' => 'Overview', 'icon' => 'grid', 'board' => 'Main', 'perm' => null],
            ['id' => 'panels', 'label' => 'Control Panels', 'icon' => 'gauge', 'board' => 'ControlPanels', 'perm' => ['view_dashboard_ship', 'view_dashboard_pack', 'view_dashboard_pick', 'view_dashboard_shipments', 'view_dashboard']],
            ['id' => 'locker', 'label' => 'Smart Search', 'icon' => 'search', 'board' => 'LockerSearch', 'perm' => ['view_shipment_list', 'view_package_list', 'view_client_list', 'view_consolidate_list', 'prealert_list', 'view_user_list']],
            ['id' => 'docs', 'label' => 'Documents', 'icon' => 'file', 'board' => 'Documents', 'perm' => ['view_documents', 'view_general_reports']],
            ['id' => 'shiptrack', 'label' => 'Shipment Tracking', 'icon' => 'track', 'board' => 'ShipmentTracking', 'perm' => 'track_shipment'],
            ['id' => 'livetrack', 'label' => 'Live Tracking', 'icon' => 'route', 'board' => 'LiveTracking', 'perm' => ['view_shipment_list', 'view_general_shipments', 'view_package_list', 'view_general_package_records', 'view_consolidate_list', 'view_consolidate_package_list']],
        ]],
        ['label' => 'Air Shipping', 'items' => [
            ['id' => 'air', 'label' => 'Air Shipments', 'icon' => 'plane', 'board' => 'AirShipments', 'perm' => 'view_shipment_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (8,15,21) $w")],
            ['id' => 'prealert', 'label' => 'Pre-Alerts', 'icon' => 'inbox', 'board' => 'PreAlerts', 'perm' => 'prealert_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_pre_alert WHERE is_package = 0")],
            ['id' => 'airloads', 'label' => 'Air Consolidations', 'icon' => 'layers', 'board' => 'Consolidations', 'href' => sl_route('Consolidations', ['mode' => 'air']), 'perm' => 'view_consolidate_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_consolidate WHERE status_courier NOT IN ('8','15','21')")],
            ['id' => 'airnewcon', 'label' => 'Create Air Consolidation', 'icon' => 'plus', 'board' => 'NewConsolidation', 'href' => sl_route('NewConsolidation', ['type' => 'air']), 'perm' => 'add_consolidate_shipment'],
            ['id' => 'airtrack', 'label' => 'Track Air Shipments', 'icon' => 'route', 'board' => 'LiveTracking', 'href' => sl_route('LiveTracking', ['f' => 'air']), 'perm' => 'view_shipment_list'],
        ]],
        ['label' => 'Sea Shipping', 'items' => [
            ['id' => 'sea', 'label' => 'Sea Packages', 'icon' => 'ship', 'board' => 'SeaPackages', 'perm' => 'view_package_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_courier NOT IN (8,15,21) $w")],
            ['id' => 'seatower', 'label' => 'Sea Control Tower', 'icon' => 'gauge', 'board' => 'SeaPackages', 'href' => sl_route('SeaPackages', ['panel' => 'tower']), 'perm' => 'view_package_list'],
            ['id' => 'sealoads', 'label' => 'Sea Consolidations', 'icon' => 'layers', 'board' => 'Consolidations', 'href' => sl_route('Consolidations', ['mode' => 'sea']), 'perm' => 'view_consolidate_package_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_consolidate_packages WHERE status_courier NOT IN ('8','15','21')")],
            ['id' => 'seanewcon', 'label' => 'Create Sea Consolidation', 'icon' => 'plus', 'board' => 'NewConsolidation', 'href' => sl_route('NewConsolidation', ['type' => 'sea']), 'perm' => 'add_consolidate_package'],
            ['id' => 'seatrack', 'label' => 'Track Sea Shipments', 'icon' => 'route', 'board' => 'SeaPackages', 'href' => sl_route('SeaPackages', ['panel' => 'tracking']), 'perm' => 'view_package_list'],
        ]],
        ['label' => 'Warehouse', 'items' => [
            ['id' => 'warehouse', 'label' => 'Warehouse', 'icon' => 'warehouse', 'board' => 'Warehouse', 'perm' => ['warehouse_view', 'view_warehouse_delivery']],
            ['id' => 'intake', 'label' => 'Package Intake', 'icon' => 'scan', 'board' => 'PackageIntake', 'perm' => ['package_intake', 'add_package']],
            ['id' => 'whpick', 'label' => 'Warehouse Pickups', 'icon' => 'check', 'board' => 'WarehousePickups', 'perm' => ['view_warehouse_pickups', 'view_warehouse_delivery']],
            ['id' => 'handout', 'label' => 'Hand Out Packages', 'icon' => 'box', 'board' => 'HandOut', 'perm' => ['view_warehouse_delivery', 'warehouse_deliver_package'],
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) $w")],
        ]],
        ['label' => 'Delivery & Riders', 'items' => [
            ['id' => 'pickup', 'label' => 'Home Pickups', 'icon' => 'truck', 'board' => 'Pickups', 'perm' => 'view_pickup_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_pickup = 1 AND a.is_deleted = 0 AND a.status_courier IN (1,14) $w"),
                'count2' => fn() => '/ ' . sl_navCount("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_pickup = 1 AND a.is_deleted = 0 AND a.order_date >= CURDATE() AND a.order_date < CURDATE() + INTERVAL 1 DAY $w")],
            ['id' => 'drivers', 'label' => 'Riders', 'icon' => 'wheel', 'board' => 'Drivers', 'perm' => 'view_user_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_users WHERE userlevel = 3 AND active = 1"),
                'count2' => fn() => '/ ' . sl_navCount("SELECT COUNT(*) FROM cdb_users WHERE userlevel = 3")],
            ['id' => 'deliverydispatch', 'label' => 'Delivery Requests', 'icon' => 'truck', 'board' => 'DeliveryDispatch', 'perm' => ['manage_freight','dispatch_riders','assign_drivers','manage_rider_fees']],
            ['id' => 'dispatch', 'label' => 'Dispatch Board', 'icon' => 'route', 'board' => 'RiderDispatch', 'perm' => 'dispatch_riders'],
            ['id' => 'ridertrack', 'label' => 'Rider Live Tracking', 'icon' => 'route', 'board' => 'RiderTracking', 'perm' => ['dispatch_riders', 'assign_drivers', 'view_shipment_list']],
            ['id' => 'dtrack', 'label' => 'Delivery Tracking', 'icon' => 'route', 'board' => 'DeliveryTracking', 'perm' => 'view_shipment_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 7 $w")],
            ['id' => 'lastmile', 'label' => 'Last-Mile Delivery', 'icon' => 'truck', 'board' => 'LastMile', 'perm' => ['view_freight', 'view_pickup_list']],
            ['id' => 'smartrouting', 'label' => 'Smart Routing', 'icon' => 'route', 'board' => 'SmartRouting', 'perm' => ['dispatch_riders', 'assign_drivers']],
            ['id' => 'routeplanner', 'label' => 'Route Planner', 'icon' => 'route', 'board' => 'RoutePlanner', 'perm' => ['dispatch_riders', 'assign_drivers']],
            ['id' => 'drvapp', 'label' => 'Rider App', 'icon' => 'phone', 'board' => 'DriverApp', 'perm' => ['view_user_list', 'driver:self']],
            ['id' => 'rfees', 'label' => 'Rider Fees', 'icon' => 'truck', 'board' => 'RiderSettings', 'perm' => ['manage_rider_fees', 'view_tools']],
        ]],
        ['label' => 'Command Centers', 'items' => [
            ['id' => 'execdash', 'label' => 'Management Center', 'icon' => 'chart', 'board' => 'ExecDashboard', 'perm' => ['main_dashboard_index', 'view_exec_dashboard']],
            ['id' => 'masterview', 'label' => 'Gerald Master View', 'icon' => 'gauge', 'board' => 'MasterView', 'perm' => 'ops:mgmt'],
            ['id' => 'aicenter', 'label' => 'AI Automation Center', 'icon' => 'ai', 'board' => 'AiCenter', 'perm' => 'ai:manage'],
            ['id' => 'pay', 'label' => 'Payment Gateways', 'icon' => 'card', 'board' => 'Payments', 'perm' => 'view_global_payments', 'finance' => true],
            ['id' => 'loyalty', 'label' => 'Loyalty & Referrals', 'icon' => 'star', 'board' => 'LoyaltyRewards', 'perm' => 'manage_loyalty'],
            ['id' => 'supporthub', 'label' => 'Customer Care', 'icon' => 'ticket', 'board' => 'SupportHub', 'perm' => 'cs:agent'],
            // One Notifications area: the item opens a sub-menu of every messaging page (sl_navCommsChildren).
            // The badge is the WhatsApp conversations waiting for a person (shown while the sub-menu is closed).
            ['id' => 'commshub', 'label' => 'Notifications & Messages', 'icon' => 'message', 'board' => 'CommsHub',
                'perm' => ['ops:staff', 'push_notifications', 'manage_newsletter', 'view_message_logs'],
                'count' => fn() => sl_navCommsWaiting(), 'children' => sl_navCommsChildren()],
            ['id' => 'security', 'label' => 'Security Center', 'icon' => 'shield', 'board' => 'SecurityCenter', 'perm' => 'view_system_logs'],
            ['id' => 'accountsec', 'label' => 'My Account Security', 'icon' => 'lock', 'board' => 'AccountSecurity', 'perm' => 'customers_profile_edit'],
        ]],
        ['label' => 'Developer', 'items' => [
            ['id' => 'devconsole', 'label' => 'Developer Console', 'icon' => 'shield', 'board' => 'DevConsole', 'perm' => 'view_developer'],
            ['id' => 'devov', 'label' => 'DevOps Overview', 'icon' => 'terminal', 'board' => 'DevOverview', 'perm' => 'view_developer'],
            ['id' => 'deveng', 'label' => 'Engineering Health', 'icon' => 'chart', 'board' => 'DevEngineering', 'perm' => 'view_developer'],
            ['id' => 'devsec', 'label' => 'ISO 27001 Security', 'icon' => 'shield', 'board' => 'DevSecurity', 'perm' => 'view_developer'],
            ['id' => 'devsvc', 'label' => 'Services', 'icon' => 'server', 'board' => 'DevServices', 'perm' => 'view_developer'],
            ['id' => 'devlogs', 'label' => 'Logs', 'icon' => 'activity', 'board' => 'DevLogs', 'perm' => 'view_developer'],
            ['id' => 'devmet', 'label' => 'Metrics', 'icon' => 'cpu', 'board' => 'DevMetrics', 'perm' => 'view_developer'],
            ['id' => 'devtrace', 'label' => 'Traces', 'icon' => 'activity', 'board' => 'DevTraces', 'perm' => 'view_developer'],
            ['id' => 'devinfra', 'label' => 'Infrastructure', 'icon' => 'cloud', 'board' => 'DevInfrastructure', 'perm' => 'view_developer'],
            ['id' => 'devdep', 'label' => 'Deployments', 'icon' => 'rocket', 'board' => 'DevDeployments', 'perm' => 'view_developer'],
            ['id' => 'devalert', 'label' => 'Alerts', 'icon' => 'alert', 'board' => 'DevAlerts', 'perm' => 'view_developer',
                'count' => fn() => sl_tableExists('cdb_dev_alerts') ? sl_navCount("SELECT COUNT(*) FROM cdb_dev_alerts WHERE status = 'active'") : 0],
            ['id' => 'devissues', 'label' => 'Issues & Change Log', 'icon' => 'bug', 'board' => 'DevIssues', 'perm' => 'view_developer',
                'count' => fn() => sl_tableExists('cdb_dev_issues') ? sl_navCount("SELECT COUNT(*) FROM cdb_dev_issues WHERE status IN ('open','in_progress')") : 0],
            ['id' => 'devaccess', 'label' => 'Developer Access', 'icon' => 'lock', 'board' => 'DevAccess', 'perm' => 'view_developer'],
            ['id' => 'devbilling', 'label' => 'Message Costs', 'icon' => 'dollar', 'board' => 'DevBilling', 'perm' => ['view_developer', 'view_message_logs']],
            ['id' => 'devint', 'label' => 'Integrations', 'icon' => 'puzzle', 'board' => 'DevIntegrations', 'perm' => 'view_developer'],
        ]],
        ['label' => 'Support', 'items' => [
            ['id' => 'tickets', 'label' => 'Support Desk', 'icon' => 'ticket', 'board' => 'CsInbox', 'perm' => 'cs:agent',
                'count' => fn() => sl_tableExists('cdb_cs_tickets') ? sl_num(sl_navCount("SELECT COUNT(*) FROM cdb_cs_tickets WHERE status NOT IN ('closed','resolved')")) : 0],
            ['id' => 'servicepanel', 'label' => 'Service Panel', 'icon' => 'grid', 'board' => 'SupportHub', 'perm' => 'cs:agent'],
            ['id' => 'csrep', 'label' => 'Service Reports', 'icon' => 'chart', 'board' => 'CsReports', 'perm' => 'cs:manage'],
            ['id' => 'playbook', 'label' => 'Playbooks', 'icon' => 'book', 'board' => 'CsPlaybook', 'perm' => 'cs:agent'],
            ['id' => 'knowledge', 'label' => 'Knowledge Base', 'icon' => 'file', 'board' => 'CsPlaybook', 'href' => sl_route('CsPlaybook') . '#knowledge-base', 'perm' => 'cs:agent'],
            ['id' => 'cschan', 'label' => 'Support Settings', 'icon' => 'sliders', 'board' => 'CsChannels', 'perm' => 'cs:manage'],
            ['id' => 'csrules', 'label' => 'Ticket Rules', 'icon' => 'filter', 'board' => 'CsRules', 'perm' => 'cs:manage'],
            ['id' => 'csai', 'label' => 'Ask King', 'icon' => 'ai', 'board' => 'StaffAI', 'perm' => 'ai:use'],
            ['id' => 'cssupai', 'label' => 'AI for Customers', 'icon' => 'spark', 'board' => 'CsAI', 'perm' => 'cs:manage'],
        ]],
        ['label' => 'Freight', 'items' => [
            ['id' => 'frhub', 'label' => 'Freight Hub', 'icon' => 'plane', 'board' => 'FreightHub', 'perm' => 'view_freight'],
            ['id' => 'frsched', 'label' => 'Departures & Arrivals', 'icon' => 'calendar', 'board' => 'FreightSchedule', 'perm' => 'view_freight',
                'count' => fn() => sl_tableExists('cdb_freight_schedules') ? sl_navCount("SELECT COUNT(*) FROM cdb_freight_schedules WHERE status NOT IN ('arrived','cancelled','completed')") : 0],
            ['id' => 'frwb', 'label' => 'Waybills & Manifests', 'icon' => 'file', 'board' => 'Waybills', 'perm' => 'view_freight'],
            ['id' => 'frex', 'label' => 'Cargo Exceptions', 'icon' => 'alert', 'board' => 'CargoExceptions', 'perm' => 'view_freight',
                'count' => fn() => sl_tableExists('cdb_cargo_exceptions') ? sl_navCount("SELECT COUNT(*) FROM cdb_cargo_exceptions WHERE status = 'open'") : 0],
            ['id' => 'frins', 'label' => 'Insurance & Claims', 'icon' => 'shield', 'board' => 'InsuranceClaims', 'perm' => 'view_freight',
                'count' => fn() => sl_tableExists('cdb_insurance_claims') ? sl_navCount("SELECT COUNT(*) FROM cdb_insurance_claims WHERE status IN ('open','review')") : 0],
            ['id' => 'frpart', 'label' => 'Freight Partners', 'icon' => 'users', 'board' => 'FreightPartners', 'perm' => 'view_freight'],
        ]],
        ['label' => 'People', 'items' => [
            ['id' => 'cust', 'label' => 'Customers', 'icon' => 'users', 'board' => 'Customers', 'perm' => 'view_client_list',
                'count' => fn() => sl_num(sl_navCount("SELECT COUNT(*) FROM cdb_users WHERE userlevel = 1"))],
            ['id' => 'recip', 'label' => 'Recipients', 'icon' => 'pin', 'board' => 'Recipients', 'perm' => 'view_recipients'],
            ['id' => 'staffact', 'label' => 'Staff Activity', 'icon' => 'clock', 'board' => 'StaffActivity', 'perm' => 'view_staff_activity'],
            ['id' => 'staff', 'label' => 'Staff & Roles', 'icon' => 'shield', 'board' => 'StaffRoles', 'perm' => ['view_user_list', 'view_role_assignment']],
            ['id' => 'staffhub', 'label' => 'Staff & Branches', 'icon' => 'warehouse', 'board' => 'StaffHub', 'perm' => 'ops:staff'],
            ['id' => 'workspace', 'label' => 'My Workspace', 'icon' => 'grid', 'board' => 'Workspace', 'perm' => 'ops:member'],
            ['id' => 'agentportal', 'label' => 'Partner Portal', 'icon' => 'users', 'board' => 'AgentPortal', 'perm' => 'ops:agent'],
        ]],
        // HR & Payroll: its own section (hrm.php?view=…); every staff member gets My HR, the rest follows the HRM_PAYROLL permissions.
        ['label' => 'HR & Payroll', 'items' => [
            ['id' => 'hrm_dashboard', 'label' => 'Dashboard', 'icon' => 'grid', 'board' => 'HrmHub', 'href' => 'hrm.php?view=dashboard', 'perm' => ['hr_view', 'payroll_view']],
            ['id' => 'hrm_employees', 'label' => 'Employees', 'icon' => 'users', 'board' => 'HrmHub', 'href' => 'hrm.php?view=employees', 'perm' => 'hr_view'],
            ['id' => 'hrm_attendance', 'label' => 'Attendance & sign-in', 'icon' => 'pin', 'board' => 'HrmHub', 'href' => 'hrm.php?view=attendance', 'perm' => ['attendance_view', 'hr_view']],
            ['id' => 'hrm_leave', 'label' => 'Leave', 'icon' => 'calendar', 'board' => 'HrmHub', 'href' => 'hrm.php?view=leave', 'perm' => ['leave_approve', 'hr_view'],
                'count' => fn() => sl_tableExists('cdb_hr_leave_requests') ? sl_navCount("SELECT COUNT(*) FROM cdb_hr_leave_requests WHERE status IN ('pending_manager','pending_hr')") : 0],
            ['id' => 'hrm_time', 'label' => 'Time & hourly rates', 'icon' => 'clock', 'board' => 'HrmHub', 'href' => 'hrm.php?view=time', 'perm' => ['timesheet_approve', 'salary_view_sensitive']],
            ['id' => 'hrm_payroll', 'label' => 'Payroll', 'icon' => 'dollar', 'board' => 'HrmHub', 'href' => 'hrm.php?view=payroll', 'perm' => ['payroll_view', 'payroll_prepare', 'payroll_approve', 'payroll_lock'],
                'count' => fn() => sl_tableExists('cdb_hr_payroll_runs') ? sl_navCount("SELECT COUNT(*) FROM cdb_hr_payroll_runs WHERE status IN ('draft','approved')") : 0],
            ['id' => 'hrm_approvals', 'label' => 'Approvals', 'icon' => 'check', 'board' => 'HrmHub', 'href' => 'hrm.php?view=approvals', 'perm' => ['salary_change', 'salary_approve', 'hr_employee_edit', 'loan_approve'],
                'count' => fn() => sl_tableExists('cdb_hr_change_requests') ? sl_navCount("SELECT COUNT(*) FROM cdb_hr_change_requests WHERE status = 'pending'") + sl_navCount("SELECT COUNT(*) FROM cdb_hr_loans WHERE status = 'pending'") : 0],
            ['id' => 'hrm_loans', 'label' => 'Loans & advances', 'icon' => 'card', 'board' => 'HrmHub', 'href' => 'hrm.php?view=loans', 'perm' => ['loan_approve', 'payroll_view']],
            ['id' => 'hrm_performance', 'label' => 'Performance', 'icon' => 'star', 'board' => 'HrmHub', 'href' => 'hrm.php?view=performance', 'perm' => ['performance_manage', 'hr_view']],
            ['id' => 'hrm_training', 'label' => 'Training', 'icon' => 'book', 'board' => 'HrmHub', 'href' => 'hrm.php?view=training', 'perm' => ['training_manage', 'hr_view']],
            ['id' => 'hrm_cases', 'label' => 'Discipline & grievance', 'icon' => 'flag', 'board' => 'HrmHub', 'href' => 'hrm.php?view=cases', 'perm' => 'cases_manage'],
            ['id' => 'hrm_exits', 'label' => 'Exits & settlement', 'icon' => 'logout', 'board' => 'HrmHub', 'href' => 'hrm.php?view=exits', 'perm' => 'exit_manage'],
            ['id' => 'hrm_insights', 'label' => 'Insights & anomalies', 'icon' => 'spark', 'board' => 'HrmHub', 'href' => 'hrm.php?view=insights', 'perm' => ['hr_view', 'payroll_view']],
            ['id' => 'hrm_reports', 'label' => 'Reports & returns', 'icon' => 'chart', 'board' => 'HrmHub', 'href' => 'hrm.php?view=reports', 'perm' => 'hr_reports'],
            ['id' => 'hrm_settings', 'label' => 'HR settings', 'icon' => 'cog', 'board' => 'HrmHub', 'href' => 'hrm.php?view=settings', 'perm' => 'hr_settings'],
            ['id' => 'hrm_my', 'label' => 'My HR', 'icon' => 'user', 'board' => 'HrmHub', 'href' => 'hrm.php?view=my', 'perm' => 'ops:member'],
        ]],
        ['label' => 'Finance & Accounting', 'finance' => true, 'items' => [
            ['id' => 'accounting', 'label' => 'Accounting', 'icon' => 'dollar', 'board' => 'Accounting', 'perm' => ['accounting_view', 'view_financial_overview'], 'children' => sl_navAccountingChildren()],
            ['id' => 'invoicebuilder', 'label' => 'Invoice Builder', 'icon' => 'receipt', 'board' => 'InvoiceBuilder', 'href' => 'invoice_builder.php?view=built', 'perm' => ['view_financial_overview', 'manage_finance_switch'], 'children' => [
                ['id' => 'invoicebuilt', 'label' => 'Built invoices', 'icon' => 'receipt', 'board' => 'InvoiceBuilder', 'href' => 'invoice_builder.php?view=built', 'perm' => ['view_financial_overview', 'manage_finance_switch']],
                ['id' => 'invoicetemplates', 'label' => 'Templates', 'icon' => 'file', 'board' => 'InvoiceBuilder', 'href' => 'invoice_builder.php?view=templates', 'perm' => 'manage_finance_switch'],
            ]],
            ['id' => 'billhub', 'label' => 'Billing & Finance', 'icon' => 'dollar', 'board' => 'BillingHub', 'perm' => ['financial_sheet', 'manage_finance_switch']],
            ['id' => 'trans', 'label' => 'Shipping transactions', 'icon' => 'activity', 'board' => 'Transactions', 'perm' => 'view_transactions'],
            ['id' => 'sendp', 'label' => 'Send Prices', 'icon' => 'send', 'board' => 'SendPrices', 'perm' => 'send_prices'],
            ['id' => 'ar', 'label' => 'Accounts Receivable', 'icon' => 'receipt', 'board' => 'AccountsReceivable', 'perm' => 'view_receivable_accounts'],
            ['id' => 'fin', 'label' => 'Financial Overview', 'icon' => 'dollar', 'board' => 'FinancialOverview', 'perm' => 'view_financial_overview', 'ok' => true,
                'count' => fn() => sl_money(sl_navCount("SELECT COALESCE(SUM(a.total_order),0) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND a.order_date < DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 1 MONTH $w"))],
        ]],
        ['label' => 'Insights', 'items' => [
            ['id' => 'reports', 'label' => 'Reports', 'icon' => 'chart', 'board' => 'Reports', 'perm' => 'view_general_reports'],
            ['id' => 'activity', 'label' => 'Activity Logs', 'icon' => 'clock', 'board' => 'ActivityLogs', 'perm' => 'view_activity_logs'],
            // Message logs live in Notifications & Messages > Outbox (one messaging area, no second entry here).
        ]],
        ['label' => 'Settings', 'items' => [
            ['id' => 'general', 'label' => 'General', 'icon' => 'cog', 'board' => 'SettingsHub', 'perm' => 'view_tools'],
            ['id' => 'apis', 'label' => 'API Connections', 'icon' => 'link', 'board' => 'ApiConnections', 'perm' => 'manage_api_settings',
                'count' => fn() => sl_tableExists('cdb_api_connections') ? sl_navCount("SELECT COUNT(*) FROM cdb_api_connections") : 0],
            ['id' => 'apitraffic', 'label' => 'Live API Traffic', 'icon' => 'activity', 'board' => 'ApiTraffic', 'perm' => 'view_api_logs'],
            ['id' => 'costs', 'label' => 'Operating Costs', 'icon' => 'dollar', 'board' => 'CostSettings', 'perm' => 'superadmin'],
            ['id' => 'maps', 'label' => 'Maps & Addresses', 'icon' => 'map', 'board' => 'MapsSettings', 'perm' => 'view_tools'],
            ['id' => 'addr', 'label' => 'Shipping Addresses', 'icon' => 'pin', 'board' => 'ShippingAddresses', 'perm' => 'view_tools'],
            ['id' => 'loginpg', 'label' => 'Login Page', 'icon' => 'image', 'board' => 'LoginSettings', 'perm' => 'view_tools'],
            ['id' => 'tariffs', 'label' => 'Rates & Tariffs', 'icon' => 'dollar', 'board' => 'Tariffs', 'perm' => ['manage_taxes_and_fees', 'view_tools', 'manage_freight']],
            ['id' => 'statuspics', 'label' => 'Status Pictures', 'icon' => 'image', 'board' => 'StatusPictures', 'perm' => 'view_tools'],
            ['id' => 'screens', 'label' => 'App Screens', 'icon' => 'phone', 'board' => 'AppScreens', 'perm' => 'view_tools'],
            ['id' => 'devmod', 'label' => 'Modules', 'icon' => 'sliders', 'board' => 'ModuleController', 'perm' => 'superadmin'],
            ['id' => 'perm', 'label' => 'Permissions', 'icon' => 'key', 'board' => 'StaffPermissions', 'perm' => 'view_role_assignment'],
            ['id' => 'lblstudio', 'label' => 'Label Printing', 'icon' => 'print', 'board' => 'LabelStudio', 'perm' => ['view_tools', 'print_label']],
            ['id' => 'rcptstudio', 'label' => 'Receipt Layout', 'icon' => 'receipt', 'board' => 'ReceiptStudio', 'perm' => 'view_tools'],
            // Rule-based workflows (automations.php); message triggers are in Notifications & Messages > Automations.
            ['id' => 'auto', 'label' => 'Workflow rules', 'icon' => 'bolt', 'board' => 'Automations', 'perm' => 'manage_automations'],
        ]],
    ];
}

/**
 * The Notifications & Messages sub-menu: one list for the sidebar
 * (children of 'commshub') and the page tabs (views/sl/pages/partials/comms_tabs.php).
 * 'perm' uses the same rules as the pages themselves: rank 2+ staff (ops:staff),
 * the Outbox also for view_message_logs, Settings for administrators (ops:admin).
 */
/** Accounting pages (accounting*.php): one entry with every book-keeping page under it. */
function sl_navAccountingChildren(): array
{
    $p = ['accounting_view', 'view_financial_overview'];
    $rows = [
        ['accdash', 'Dashboard', 'grid', 'accounting.php'],
        ['accbank', 'Banking & feeds', 'dollar', 'accounting_banking.php'],
        ['acctrans', 'Transactions & mapping', 'activity', 'accounting_transactions.php'],
        ['accreg', 'Registers', 'book', 'accounting_register.php'],
        ['accbills', 'Bills', 'receipt', 'accounting_bills.php'],
        ['accchecks', 'Checks', 'file', 'accounting_checks.php'],
        ['accjournal', 'Journal entries', 'book', 'accounting_journals.php'],
        ['acctransfer', 'Transfers', 'refresh', 'accounting_transfers.php'],
        ['acccoa', 'Chart of accounts', 'layers', 'accounting_accounts.php'],
        ['accrecon', 'Reconcile', 'check', 'accounting_reconcile.php'],
        ['accrules', 'Banking rules', 'filter', 'accounting_rules.php'],
        ['accbudget', 'Budgets', 'calendar', 'accounting_budgets.php'],
        ['accexp', 'Expenses', 'receipt', 'accounting_expenses.php'],
        ['accreports', 'Reports', 'chart', 'accounting_reports.php'],
        ['accset', 'Settings', 'cog', 'accounting_settings.php'],
    ];
    return array_map(fn($r) => ['id' => $r[0], 'label' => $r[1], 'icon' => $r[2], 'board' => 'Accounting', 'href' => $r[3], 'perm' => $p], $rows);
}

function sl_navCommsChildren(): array
{
    return [
        ['id' => 'commsoverview', 'label' => 'Overview', 'icon' => 'grid', 'board' => 'CommsHub', 'perm' => ['ops:staff', 'push_notifications', 'manage_newsletter', 'view_message_logs']],
        ['id' => 'commsautomations', 'label' => 'Automations', 'icon' => 'bolt', 'board' => 'CommsAutomations', 'perm' => 'ops:staff'],
        ['id' => 'commsstatuses', 'label' => 'Status messages', 'icon' => 'track', 'board' => 'CommsStatuses', 'perm' => 'ops:staff'],
        ['id' => 'commssend', 'label' => 'Send', 'icon' => 'send', 'board' => 'CommsSend', 'perm' => 'ops:staff'],
        ['id' => 'commsoutbox', 'label' => 'Outbox', 'icon' => 'archive', 'board' => 'CommsOutbox', 'perm' => ['ops:staff', 'view_message_logs']],
        ['id' => 'commsinbox', 'label' => 'WhatsApp', 'icon' => 'message', 'board' => 'CommsInbox', 'perm' => 'ops:staff',
            'count' => fn() => sl_navCommsWaiting()],
        // The company's WhatsApp number inside the app (whatsapp_web.php gates on rank 2+, as ops:staff).
        ['id' => 'commswaweb', 'label' => 'WhatsApp Web', 'icon' => 'message', 'board' => 'WhatsAppWeb', 'perm' => 'ops:staff'],
        ['id' => 'commscustomers', 'label' => 'Customer history', 'icon' => 'user', 'board' => 'CommsCustomers', 'perm' => 'ops:staff'],
        ['id' => 'commssurveys', 'label' => 'Surveys', 'icon' => 'star', 'board' => 'CommsSurveys', 'perm' => 'ops:staff'],
        ['id' => 'commssettings', 'label' => 'Settings', 'icon' => 'cog', 'board' => 'CommsSettings', 'perm' => 'ops:admin'],
    ];
}

/** WhatsApp conversations waiting for a person: cdp_commWaitingCount() when comms.php is loaded, else one cached COUNT. */
function sl_navCommsWaiting(): int
{
    if (function_exists('cdp_commWaitingCount')) {
        return (int) cdp_commWaitingCount();
    }
    return sl_tableExists('cdb_comm_threads') ? sl_navCount("SELECT COUNT(*) FROM cdb_comm_threads WHERE status = 'open'") : 0;
}

/** Customer navigation (ClientDashboard.dc.html sidebar). */
function sl_navCustomer(): array
{
    $uid = (int) ($_SESSION['userid'] ?? 0);
    return [
        ['label' => 'My shipping', 'items' => [
            ['id' => 'dash', 'label' => 'Dashboard', 'icon' => 'grid', 'board' => 'Main', 'perm' => null],
            // Air shipments, then sea shipments: each opens the customer's own list with its insights on top.
            ['id' => 'air', 'label' => 'Air shipments', 'icon' => 'plane', 'board' => 'AirShipments', 'perm' => 'view_shipment_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier NOT IN (8,15,21)", [':u' => $uid])],
            ['id' => 'sea', 'label' => 'Sea shipments', 'icon' => 'ship', 'board' => 'SeaPackages', 'perm' => 'view_package_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier NOT IN (8,15,21)", [':u' => $uid])],
            ['id' => 'customerworkspace', 'label' => 'Account details & contacts', 'icon' => 'users', 'board' => 'CustomerWorkspace', 'perm' => null],
            ['id' => 'account', 'label' => 'My account', 'icon' => 'user', 'board' => 'MyAccount', 'perm' => null],
            ['id' => 'prealert', 'label' => 'Pre-Alerts', 'icon' => 'inbox', 'board' => 'PreAlerts', 'perm' => 'prealert_list',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_pre_alert WHERE customer_id = :u AND is_package = 0", [':u' => $uid])],
            ['id' => 'deliveries', 'label' => 'Request delivery', 'icon' => 'truck', 'board' => 'DeliveryRequest', 'perm' => null],
            ['id' => 'mydeliveries', 'label' => 'My deliveries', 'icon' => 'truck', 'board' => 'DeliveryDone', 'perm' => null],
            ['id' => 'delprices', 'label' => 'Delivery prices', 'icon' => 'dollar', 'board' => 'DeliveryPricing', 'perm' => null],
            ['id' => 'codes', 'label' => 'Pickup codes', 'icon' => 'key', 'board' => 'PickupCodes', 'perm' => null],
            ['id' => 'notifprefs', 'label' => 'Notification preferences', 'icon' => 'bell', 'board' => 'NotificationPrefs', 'perm' => null],
            ['id' => 'livetrack', 'label' => 'Track my parcels', 'icon' => 'route', 'board' => 'LiveTracking', 'perm' => null],
            ['id' => 'track', 'label' => 'Track a parcel', 'icon' => 'route', 'board' => 'PublicTracking', 'perm' => null],
            ['id' => 'pickup', 'label' => 'My pickups', 'icon' => 'truck', 'board' => 'Pickups', 'perm' => ['view_pickup_list', 'pickup_add']],
        ]],
        ['label' => 'Account', 'items' => [
            ['id' => 'recip', 'label' => 'Recipients', 'icon' => 'user', 'board' => 'RecipientsMine', 'perm' => 'view_recipients',
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_recipients WHERE sender_id = :u", [':u' => $uid])],
            ['id' => 'pay', 'label' => 'Payments', 'icon' => 'card', 'board' => 'Payments', 'perm' => 'view_payment_shipment_list'],
            ['id' => 'profile', 'label' => 'Profile', 'icon' => 'sliders', 'board' => 'AiStudio', 'perm' => null],
            ['id' => 'mybills', 'label' => 'My bills', 'icon' => 'receipt', 'board' => 'MyBills', 'perm' => 'view_my_bills', 'finance' => true],
            ['id' => 'noticeboard', 'label' => 'Notice Board', 'icon' => 'bell', 'board' => 'NoticeBoard', 'perm' => null],
            ['id' => 'myfiles', 'label' => 'Shared files', 'icon' => 'folder', 'board' => 'FileSharing', 'href' => 'file_sharing.php?view=mine', 'perm' => null],
            ['id' => 'notif', 'label' => 'Notifications', 'icon' => 'bell', 'board' => 'MyNotifications', 'perm' => null,
                'count' => fn() => sl_navCount("SELECT COUNT(*) FROM cdb_notifications_users WHERE user_id = :u AND notification_read = 0", [':u' => $uid])],
            ['id' => 'rewards', 'label' => 'Rewards', 'icon' => 'star', 'board' => 'MyRewards', 'perm' => null, 'loyalty' => true],
            ['id' => 'notifset', 'label' => 'Notification settings', 'icon' => 'sliders', 'board' => 'CustomerNotifications', 'perm' => null],
        ]],
    ];
}

/** Permission test used by the nav. Special keys: ai:use, ai:manage, cs:agent, cs:manage, superadmin, driver:self, finance flags. */
function sl_navAllowed($perm, array $ctx): bool
{
    global $user;
    if ($perm === null) {
        return true;
    }
    foreach ((array) $perm as $p) {
        switch ($p) {
            case 'superadmin':
                if (sl_userIs('superadmin')) return true;
                break;
            case 'ai:use':
                if ((function_exists('cdp_aiCanUse') && cdp_aiCanUse($user)) || (function_exists('cdp_aiCanManage') && cdp_aiCanManage($user))) return true;
                break;
            case 'ai:manage':
                if (function_exists('cdp_aiCanManage') && cdp_aiCanManage($user)) return true;
                break;
            case 'cs:agent':
                if (function_exists('cdp_csIsAgent') && cdp_csIsAgent($user)) return true;
                break;
            case 'cs:manage':
                if (sl_userIs('admin')) return true;
                break;
            case 'internal:chat':
                require_once CDP_ROOT . '/helpers/internal_chat.php';
                if (ic_canUse($user)) return true;
                break;
            case 'ops:staff':   // Notifications & Messages pages, Staff & Branches (rank 2+)
            case 'ops:admin':   // Notifications & Messages settings (administrators, rank 3+)
            case 'ops:member':  // My Workspace (staff, drivers, agents: rank 1+)
            case 'ops:mgmt':    // Gerald Master View
            case 'ops:agent':   // Partner Portal
                require_once CDP_ROOT . '/helpers/staffops.php';
                $rk = cdp_opsRank($user);
                if ($p === 'ops:staff' && $rk >= 2) return true;
                if ($p === 'ops:admin' && $rk >= 3) return true;
                if ($p === 'ops:member' && $rk >= 1) return true;
                if ($p === 'ops:agent' && cdp_staffJobRole($user) === 'agent') return true;
                if ($p === 'ops:mgmt') {
                    require_once CDP_ROOT . '/helpers/mgmt.php';
                    if (cdp_mgmtCanView($user)) return true;
                }
                break;
            case 'driver:self':
                if (sl_userIs('driver')) return true;
                break;
            default:
                if ($user->cdp_hasPermission($p)) return true;
        }
    }
    return false;
}

/** Resolve the navigation for the current user into renderable groups. */
function sl_navResolve(string $activeId): array
{
    global $user;
    require_once CDP_ROOT . '/helpers/finance_switch.php';
    if (function_exists('cdp_aiCanUse')) {
        // helpers already loaded elsewhere
    } else {
        @include_once CDP_ROOT . '/helpers/ai_assistant.php';
        @include_once CDP_ROOT . '/helpers/support.php';
    }
    if (is_file(CDP_ROOT . '/helpers/sl_modules.php')) {
        require_once CDP_ROOT . '/helpers/sl_modules.php';
    }
    $groups = sl_userIs('client') ? sl_navCustomer() : sl_navStaff();
    if (!sl_userIs('client')) {
        $activeId = sl_navModeActive($activeId);
    }
    $finance = cdp_financeEnabled();
    $out = [];
    foreach ($groups as $g) {
        if (!empty($g['finance']) && !$finance) {
            continue;
        }
        $items = [];
        foreach ($g['items'] as $it) {
            if (!empty($it['finance']) && !$finance) {
                continue;
            }
            if (!empty($it['loyalty']) && !(is_file(CDP_ROOT . '/helpers/loyalty.php') && (require_once CDP_ROOT . '/helpers/loyalty.php') && sl_loyaltyEnabled())) {
                continue;
            }
            if (!sl_navAllowed($it['perm'], $it)) {
                continue;
            }
            if (function_exists('sl_navItemEnabled') && !sl_navItemEnabled($it['id'])) {
                continue;
            }
            // A parent with children (sub-menu) shows only when at least one child may be opened.
            $kids = [];
            if (!empty($it['children'])) {
                $kids = sl_navResolveChildren($it['children'], $activeId);
                if (!$kids && empty($it['hub'])) {
                    continue;
                }
                if (!empty($it['hub'])) { // the hub page itself is the first entry of its sub-menu
                    array_unshift($kids, ['id' => $it['id'], 'href' => sl_route($it['board']), 'label' => 'Overview', 'icon' => 'i-grid',
                        'cls' => $it['id'] === $activeId ? 'is-active' : '', 'ok' => '', 'c1' => '', 'c2' => '']);
                }
            }
            $c1 = isset($it['count']) ? (string) $it['count']() : '';
            $c2 = isset($it['count2']) ? (string) $it['count2']() : '';
            if ($c1 === '0') {
                $c1 = '';
                $c2 = '';
            }
            $kidActive = $kids && in_array('is-active', array_column($kids, 'cls'), true);
            $items[] = [
                'id' => $it['id'],
                // a hub parent ('hub' => true) opens its own page; otherwise a parent opens its first child
                'href' => $kids && empty($it['hub']) ? $kids[0]['href'] : ($it['href'] ?? sl_route($it['board'])),
                'label' => $it['label'],
                'icon' => 'i-' . $it['icon'],
                'cls' => (!$kids || !empty($it['hub'])) && $it['id'] === $activeId ? 'is-active' : '',
                'ok' => !empty($it['ok']) ? 'ok' : '',
                'c1' => $c1,
                'c2' => $c2,
                'children' => $kids,
                // the sub-menu starts open on its own pages
                'open' => $kids && ($kidActive || $it['id'] === $activeId),
                'act' => $it['id'] === $activeId || $kidActive,
            ];
        }
        if ($items) {
            $out[] = ['label' => $g['label'], 'items' => $items, 'open' => in_array(true, array_column($items, 'act'), true)];
        }
    }
    // one group open at a time: the first that holds the current page, or the first group
    $seen = false;
    foreach ($out as &$o) { $o['open'] = $o['open'] && !$seen; $seen = $seen || $o['open']; }
    unset($o);
    if (!$seen && $out) $out[0]['open'] = true;
    return $out;
}

/**
 * Staff pages name a shared nav id (consol, livetrack, sea); the menu is split
 * by mode, so pick the air or sea entry from the request.
 */
function sl_navModeActive(string $activeId): string
{
    $self = sl_self();
    $sea = ($_GET['type'] ?? '') === 'sea' || ($_GET['mode'] ?? '') === 'sea' || str_contains($self, 'package');
    if ($activeId === 'consol') {
        if ($self === 'consolidate_add.php') {
            return $sea ? 'seanewcon' : 'airnewcon';
        }
        return $sea ? 'sealoads' : 'airloads';
    }
    if ($activeId === 'livetrack' && ($_GET['f'] ?? '') === 'air') {
        return 'airtrack';
    }
    if ($activeId === 'sea') {
        $panel = (string) ($_GET['panel'] ?? '');
        return $panel === 'tower' ? 'seatower' : ($panel === 'tracking' ? 'seatrack' : 'sea');
    }
    return $activeId;
}

/**
 * Children of a nav item (sub-menu), filtered like the items themselves. A
 * child is current when the page passed its id or when the page being served
 * is the child's own script (the sub-pages render with their parent's id).
 */
function sl_navResolveChildren(array $children, string $activeId): array
{
    $self = sl_self();
    $out = [];
    $hit = false;
    foreach ($children as $ch) {
        if (!sl_navAllowed($ch['perm'] ?? null, $ch)) {
            continue;
        }
        if (function_exists('sl_navItemEnabled') && !sl_navItemEnabled($ch['id'])) {
            continue;
        }
        $href = $ch['href'] ?? sl_route($ch['board']);
        $c1 = isset($ch['count']) ? (string) $ch['count']() : '';
        $on = !$hit && ($ch['id'] === $activeId || strtok($href, '?#') === $self);
        $hit = $hit || $on;
        $out[] = ['id' => $ch['id'], 'href' => $href, 'label' => $ch['label'], 'icon' => 'i-' . ($ch['icon'] ?? 'grid'),
            'cls' => $on ? 'is-active' : '', 'ok' => '', 'c1' => $c1 === '0' ? '' : $c1, 'c2' => ''];
    }
    return $out;
}

/** Board name served by the current script (reverse of sl_route), or ''. */
function sl_boardForScript(?string $script = null): string
{
    $script = $script ?? sl_self();
    foreach (sl_routes() as $board => $url) {
        if (strtok($url, '?') === $script) {
            return $board;
        }
    }
    return '';
}

/** Navigation item id that links to a board, or ''. */
function sl_navIdForBoard(string $board): string
{
    if ($board === '') {
        return '';
    }
    $groups = sl_userIs('client') ? sl_navCustomer() : sl_navStaff();
    foreach ($groups as $g) {
        foreach ($g['items'] as $it) {
            if ($it['board'] === $board) {
                return $it['id'];
            }
            foreach ($it['children'] ?? [] as $ch) {
                if ($ch['board'] === $board) {
                    return $ch['id'];
                }
            }
        }
    }
    return '';
}
