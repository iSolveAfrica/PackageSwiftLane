<?php
/**
 * Daily figures behind the phone charts (views/sl/phone/_charts.php): a year of days for each.
 * Counts only, never names or message text. A chart the viewer may not see, or whose
 * table is not installed, is left out. Shipments keep the viewer's own branch scope.
 */
require_once CDP_ROOT . '/views/sl/data/phone_home.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';

/** Days a day grid shows: 52 weeks that begin on a Monday and end today. */
function sl_phoneDayGridDays(): int
{
    return 51 * 7 + (int) date('N');
}

/** @param string[] $ids charts wanted, in the order they are shown */
function sl_phoneCharts($user, array $ids): array
{
    $can = fn($p) => $user->cdp_hasPermission($p);
    $agency = sl_navAgencyWhere('a');
    $open = fn(string $u) => $u !== '' && sl_phoneMayOpen($u) ? $u : '';
    $day = fn(string $sql) => array_values(sl_phHomeDaily($sql, sl_phoneDayGridDays()));
    $air = $can('view_shipment_list');
    $sea = $can('view_package_list') && sl_moduleEnabled('sea');
    $make = [
        'ship' => function () use ($air, $sea, $agency, $day, $open) {
            $s = [];
            if ($air) $s[] = ['Air', 1, $day("SELECT DATE(a.order_date) d, COUNT(*) n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 0 AND a.order_date >= :from $agency GROUP BY DATE(a.order_date)")];
            if ($sea) $s[] = ['Sea', 2, $day("SELECT DATE(a.order_date) d, COUNT(*) n FROM cdb_customers_packages a WHERE a.order_date >= :from $agency GROUP BY DATE(a.order_date)")];
            return $s ? ['icon' => 'box', 'title' => 'Shipments', 'type' => 'grid', 'big' => true, 'series' => $s, 'href' => $open($air ? sl_route('AirShipments') : sl_route('SeaPackages'))] : null;
        },
        'delivered' => function () use ($air, $agency, $day, $open) {
            if (!$air) return null;
            $join = $agency !== '' ? ' JOIN cdb_add_order a ON t.order_track = CONCAT(a.order_prefix, a.order_no)' : '';
            return ['icon' => 'check', 'title' => 'Delivered', 'type' => 'grid', 'series' => [['Delivered', 3, $day("SELECT DATE(t.t_date) d, COUNT(DISTINCT t.order_track) n FROM cdb_courier_track t$join WHERE t.status_courier IN (8,15) AND t.t_date >= :from $agency GROUP BY DATE(t.t_date)")]], 'href' => $open(sl_route('DeliveryTracking')), 'half' => true];
        },
        'prealerts' => function () use ($can, $day, $open) {
            if (!$can('prealert_list') || sl_navAgencyWhere('a') !== '') return null;
            return ['icon' => 'inbox', 'title' => 'Pre-alerts', 'type' => 'grid', 'series' => [['Pre-alerts', 1, $day('SELECT DATE(prealert_date) d, COUNT(*) n FROM cdb_pre_alert WHERE prealert_date >= :from GROUP BY DATE(prealert_date)')]], 'href' => $open(sl_route('PreAlerts')), 'half' => true];
        },
        'money' => function () use ($user, $day, $open) {
            if (!cdp_financeEnabled() || !function_exists('cdp_canViewMoney') || !cdp_canViewMoney($user, 'dashboard') || !sl_tableExists('cdb_fs_payments') || sl_navAgencyWhere('a') !== '') return null;
            return ['icon' => 'dollar', 'title' => 'Revenue', 'type' => 'grid', 'pre' => 'GH₵', 'series' => [['Paid', 1, $day('SELECT DATE(recorded_at) d, SUM(amount_ghs) n FROM cdb_fs_payments WHERE recorded_at >= :from AND refunded_at IS NULL GROUP BY DATE(recorded_at)')]], 'href' => $open(sl_route('FinancialOverview')), 'half' => true];
        },
        'customers' => function () use ($can, $day, $open) {
            if (!$can('view_client_list') || sl_navAgencyWhere('a') !== '') return null;
            return ['icon' => 'users', 'title' => 'New customers', 'type' => 'grid', 'series' => [['Joined', 2, $day('SELECT DATE(created) d, COUNT(*) n FROM cdb_users WHERE userlevel = 1 AND created >= :from GROUP BY DATE(created)')]], 'href' => $open(sl_route('Customers')), 'half' => true];
        },
        'support' => function () use ($day, $open) {
            if (!sl_navAllowed('cs:agent', []) || !sl_tableExists('cdb_cs_tickets')) return null;
            $n = (int) sl_scalar("SELECT COUNT(*) FROM cdb_cs_tickets WHERE status NOT IN ('resolved','closed') AND merged_into IS NULL", [], 0);
            return ['icon' => 'ticket', 'title' => 'Support', 'type' => 'grid', 'all' => false, 'pill' => $n ? [sl_num($n) . ' open', 'pending'] : ['All answered', 'delivered'], 'series' => [
                ['New tickets', 1, $day('SELECT DATE(created_at) d, COUNT(*) n FROM cdb_cs_tickets WHERE created_at >= :from GROUP BY DATE(created_at)')],
                ['Solved', 2, $day('SELECT DATE(resolved_at) d, COUNT(*) n FROM cdb_cs_tickets WHERE resolved_at >= :from GROUP BY DATE(resolved_at)')]], 'href' => $open(sl_route('CsInbox'))];
        },
        'people' => function () use ($day) {
            if (($u = sl_deskPage('attendance')) === '' || !sl_tableExists('cdb_hr_attendance')) return null;
            return ['icon' => 'user', 'title' => 'At work', 'type' => 'grid', 'avg' => true, 'series' => [['Signed in', 4, $day('SELECT work_date d, COUNT(DISTINCT user_id) n FROM cdb_hr_attendance WHERE work_date >= :from AND sign_in_at IS NOT NULL GROUP BY work_date')]], 'href' => $u, 'half' => true];
        },
        'system' => function () use ($can, $day) {
            if (!$can('view_system_logs') || !sl_tableExists('cdb_dev_request_daily')) return null;
            return ['icon' => 'activity', 'title' => 'System errors', 'type' => 'grid', 'good' => 'down', 'series' => [['Errors', 5, $day('SELECT day d, SUM(err5) n FROM cdb_dev_request_daily WHERE day >= :from GROUP BY day')]], 'href' => sl_deskPage('logcenter'), 'half' => true];
        },
        'chats' => function () use ($day, $open) {
            $s = [];
            if (sl_navAllowed('cs:agent', []) && sl_tableExists('cdb_cs_messages')) $s[] = ['Customers', 1, $day("SELECT DATE(created_at) d, COUNT(*) n FROM cdb_cs_messages WHERE created_at >= :from AND visibility <> 'internal' GROUP BY DATE(created_at)")];
            if (sl_navAllowed('internal:chat', []) && sl_tableExists('cdb_internal_chat_messages')) $s[] = ['Team', 2, $day('SELECT DATE(created_at) d, COUNT(*) n FROM cdb_internal_chat_messages WHERE created_at >= :from GROUP BY DATE(created_at)')];
            return $s ? ['icon' => 'message', 'title' => 'Chat messages', 'type' => 'grid', 'series' => $s, 'href' => $open(sl_route('CsInbox'))] : null;
        },
        'notices' => function () use ($can, $day, $open) {
            if (!$can('view_message_logs') || !sl_tableExists('cdb_message_log')) return null;
            $q = fn(string $w) => $day("SELECT DATE(created_at) d, COUNT(*) n FROM cdb_message_log WHERE created_at >= :from AND status $w GROUP BY DATE(created_at)");
            return ['icon' => 'bell', 'title' => 'Notifications sent', 'type' => 'grid', 'series' => [['Sent', 2, $q("NOT IN ('failed','error','skipped','cancelled')")], ['Failed', 5, $q("IN ('failed','error')")]], 'href' => $open(sl_route('MessageLogs'))];
        },
        'stages' => function () use ($air, $agency, $open) {
            if (!$air) return null;
            $n = [];
            foreach (sl_rows("SELECT a.status_courier s, COUNT(*) n FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.is_pickup = 0 AND a.status_courier NOT IN (8,12,15,21) $agency GROUP BY a.status_courier") as $r) $n[(int) $r->s] = (int) $r->n;
            $sum = fn(array $k) => array_sum(array_intersect_key($n, array_flip($k)));
            // 34 = arrived in Accra, being cleared
            $rows = [['Registered', 0, $sum([1]), 1], ['On the way', 1, $sum([3, 5]), 3], ['Arrived, in the warehouse', 2, $sum([2, 4, 34]), 4], ['Ready to collect', 3, $sum([6, 32]), 6], ['Out for delivery', 4, $sum([7]), 7]];
            $rest = array_sum($n) - array_sum(array_column($rows, 2));
            if ($rest > 0) $rows[] = ['Other', 0, $rest, 0];
            foreach ($rows as &$r) $r[3] = $r[3] ? $open(sl_route('AirShipments', ['status' => $r[3]])) : $open(sl_route('AirShipments'));
            return ['icon' => 'route', 'title' => 'Where they are now', 'type' => 'parts', 'rows' => $rows, 'total' => array_sum($n), 'href' => $open(sl_route('LiveTracking'))];
        },
    ];
    $out = [];
    foreach ($ids as $id) {
        try {
            if (isset($make[$id]) && ($c = $make[$id]())) $out[] = ['id' => $id] + $c;
        } catch (Throwable $e) { // an older table without that column: leave this chart out, keep the screen
            error_log('phone chart ' . $id . ': ' . $e->getMessage());
        }
    }
    return $out;
}
