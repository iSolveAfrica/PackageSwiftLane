<?php
/**
 * Air control tower (courier_list.php?panel=tower|tracking): KPI strip, registration and volume
 * cohorts, the scoped shipment detail for the live-transit panel, and the air + sea operations
 * overview shared with the sea tower (sl_opsModesData).
 */
require_once CDP_ROOT . '/helpers/sl_charts.php';
require_once CDP_ROOT . '/helpers/sl_chart_interactions.php';

function sl_airTowerData($user, $core, array $shipments): array
{
    $months = (int) ($_GET['months'] ?? 6);
    if (!in_array($months, [3, 6, 12], true)) $months = 6;
    $start = (new DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');
    $scope = sl_opsScope('a');
    $bind = [':start' => $start->format('Y-m-01'), ':end' => date('Y-m-d', strtotime('tomorrow'))];
    $period = "a.order_date >= :start AND a.order_date < :end $scope";
    $keys = $labels = [];
    for ($i = 0; $i < $months; $i++) {
        $date = $start->modify("+$i months");
        $keys[] = $date->format('Y-m');
        $labels[] = $date->format('M Y');
    }
    $series = static function ($rows, $field, $name, $color) use ($keys) {
        $values = array_fill_keys($keys, 0);
        foreach ($rows as $row) if (isset($values[$row->month_id])) $values[$row->month_id] = (int) $row->$field;
        return ['name' => $name, 'color' => $color, 'values' => array_values($values)];
    };
    // Air only on the air control tower: shipments registered, now delivered, and with a pre-alert.
    $base = "FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 14";
    $groups = sl_rows("SELECT DATE_FORMAT(a.order_date,'%Y-%m') AS month_id, COUNT(*) AS registered,
        SUM(CASE WHEN a.status_courier IN (8,15) THEN 1 ELSE 0 END) AS delivered,
        SUM(CASE WHEN a.is_pickup = 1 THEN 1 ELSE 0 END) AS pickups,
        SUM(CASE WHEN a.is_consolidate = 1 THEN 1 ELSE 0 END) AS consolidated
        $base AND $period GROUP BY month_id", $bind);
    $modes = [
        $series($groups, 'registered', 'Air shipments', '#518ac6'),
        $series($groups, 'pickups', 'Home pickups', '#c98a2b'),
        $series($groups, 'consolidated', 'In consolidations', '#7a5fbf'),
    ];
    $charts = [
        ['title' => 'Registered vs delivered', 'series' => [$series($groups, 'registered', 'Registered', '#518ac6'), $series($groups, 'delivered', 'Now delivered', '#21877c')]],
        ['title' => 'Air volume by type', 'series' => $modes],
    ];

    // KPI strip (the control-tower header figures). Money only for eyes allowed to see it.
    $money = !function_exists('cdp_canViewMoney') || cdp_canViewMoney($user, 'dashboard');
    $mStart = date('Y-m-01');
    $prevStart = date('Y-m-01', strtotime('first day of last month'));
    $all = "$base $scope";
    $active = (int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier NOT IN (8,15,16,21,12)");
    $monthN = (int) sl_scalar("SELECT COUNT(*) $all AND a.order_date >= '$mStart'");
    $prevN = (int) sl_scalar("SELECT COUNT(*) $all AND a.order_date >= '$prevStart' AND a.order_date < '$mStart'");
    $deliveredM = (int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier IN (8,15) AND a.order_date >= '$mStart'");
    $unpaid = (int) sl_scalar("SELECT COUNT(*) $all AND a.status_invoice IN (2,23) AND a.status_courier <> 21");
    $customs = (int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier IN (28,29,30)");
    $overdue = (int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier NOT IN (8,15,21,12) AND a.due_date IS NOT NULL AND a.due_date < CURDATE()");
    $revenue = $money ? (float) sl_scalar("SELECT COALESCE(SUM(a.total_order),0) $all AND a.status_courier <> 21 AND a.order_date >= '$mStart'") : 0;
    $vs = static fn(int $now, int $before): string => $before > 0 ? ($now >= $before ? '↑ ' : '↓ ') . abs(round(($now - $before) / $before * 100)) . '% vs last month' : 'first month on record';
    $kpis = [
        ['icon' => 'i-plane', 'label' => 'Active shipments', 'v' => sl_num($active), 's' => sl_num($monthN) . ' registered this month', 'href' => sl_url(['filter' => 'all', 'page' => null]), 'cls' => ''],
        ['icon' => 'i-box', 'label' => 'Registered (month)', 'v' => sl_num($monthN), 's' => $vs($monthN, $prevN), 'href' => sl_url(['period' => 'month', 'page' => null]), 'cls' => ''],
        ['icon' => 'i-check', 'label' => 'Delivered (month)', 'v' => sl_num($deliveredM), 's' => sl_num((int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier IN (8,15)")) . ' all time', 'href' => sl_url(['filter' => 'delivered', 'page' => null]), 'cls' => ''],
        ['icon' => 'i-alert', 'label' => 'Requires attention', 'v' => sl_num($unpaid + $customs + $overdue), 's' => trim(implode(' · ', array_filter([$unpaid ? $unpaid . ' unpaid' : '', $customs ? $customs . ' customs' : '', $overdue ? $overdue . ' overdue' : '']))) ?: 'Nothing flagged', 'href' => sl_url(['filter' => 'unpaid', 'page' => null]), 'cls' => $unpaid + $customs + $overdue > 0 ? 'bad' : ''],
        ['icon' => 'i-warehouse', 'label' => 'At warehouse', 'v' => sl_num((int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier IN (1,2,4,10)")), 's' => sl_num((int) sl_scalar("SELECT COUNT(*) $all AND a.status_courier IN (6,32)")) . ' ready for pickup', 'href' => sl_url(['filter' => 'warehouse', 'page' => null]), 'cls' => ''],
    ];
    if ($money) {
        $kpis[] = ['icon' => 'i-dollar', 'label' => 'Revenue (month)', 'v' => sl_money($revenue), 's' => $monthN > 0 ? sl_money($revenue / max(1, $monthN)) . ' per shipment' : 'No shipments yet', 'href' => sl_route('Reports'), 'cls' => ''];
    }

    $selected = (int) ($_GET['cargo'] ?? 0);
    $ids = array_map(fn($r) => (int) $r['id'], $shipments['rows'] ?? []);
    if (!in_array($selected, $ids, true)) $selected = $ids[0] ?? 0;
    $detail = $selected ? sl_shipmentDetailData($user, $core, $selected) : null;
    if ($detail && !empty($detail['missing'])) $detail = null;
    $place = null;
    if ($detail) {
        $a = sl_row('SELECT sender_city, sender_country, recipient_city, recipient_country FROM cdb_address_shipments WHERE order_track = :t ORDER BY id DESC LIMIT 1', [':t' => $detail['track']]);
        if ($a) {
            $city = trim((string) ($a->recipient_city ?: $a->sender_city));
            $country = trim((string) ($a->recipient_country ?: $a->sender_country));
            $place = (object) ['city' => $city, 'country' => $country];
        }
    }
    $ops = sl_opsModesData($user);
    return compact('months', 'labels', 'charts', 'kpis', 'selected', 'detail', 'place', 'ops');
}

/**
 * Operations overview for BOTH modes, shared by the air and sea control towers: the live pipeline
 * (warehouse → transit → ready → delivered), what needs attention, this month's volume and revenue,
 * and the busiest live statuses. Each mode only for eyes with its permission.
 */
function sl_opsModesData($user): array
{
    $money = !function_exists('cdp_canViewMoney') || cdp_canViewMoney($user, 'dashboard');
    $mStart = date('Y-m-01');
    $out = [];
    $modes = [
        'air' => ['label' => 'Air freight', 'icon' => 'i-plane', 'perm' => 'view_shipment_list', 'table' => 'cdb_add_order', 'extra' => ' AND a.is_deleted = 0 AND a.status_courier <> 14', 'href' => sl_route('AirShipments'), 'tower' => sl_route('AirShipments') . '?panel=tower'],
        'sea' => ['label' => 'Sea freight', 'icon' => 'i-ship', 'perm' => 'view_package_list', 'table' => 'cdb_customers_packages', 'extra' => '', 'href' => sl_route('SeaPackages'), 'tower' => sl_route('SeaPackages') . '?panel=tower'],
    ];
    foreach ($modes as $key => $m) {
        if (!$user->cdp_hasPermission($m['perm'])) continue;
        $scope = sl_opsScope('a');
        $base = "FROM {$m['table']} a WHERE 1 = 1{$m['extra']} $scope";
        $n = fn(string $w) => (int) sl_scalar("SELECT COUNT(*) $base $w");
        $open = $n('AND a.status_courier NOT IN (8,15,16,21,12)');
        $pipe = [
            ['At warehouse', $n('AND a.status_courier IN (1,2,4,10)'), 'warehouse'],
            ['In transit', $n('AND a.status_courier IN (3,5,7,13,28,29,30)'), 'transit'],
            ['Ready for pickup', $n('AND a.status_courier IN (6,32)'), 'ready'],
            ['Delivered', $n('AND a.status_courier IN (8,15)'), 'delivered'],
        ];
        $peak = max(1, ...array_column($pipe, 1));
        $statuses = array_map(fn($r) => ['label' => str_replace('_', ' ', (string) $r->mod_style), 'n' => (int) $r->n],
            sl_rows("SELECT s.mod_style, COUNT(*) AS n FROM {$m['table']} a JOIN cdb_styles s ON s.id = a.status_courier
                WHERE 1 = 1{$m['extra']} $scope AND a.status_courier NOT IN (8,15,21,12,16) GROUP BY s.mod_style ORDER BY n DESC LIMIT 6"));
        $out[$key] = [
            'label' => $m['label'], 'icon' => $m['icon'], 'href' => $m['href'], 'tower' => $m['tower'],
            'open' => $open,
            'month' => $n("AND a.order_date >= '$mStart'"),
            'attn' => $n("AND a.status_invoice IN (2,23) AND a.status_courier <> 21"),
            'revenue' => $money ? sl_money((float) sl_scalar("SELECT COALESCE(SUM(a.total_order),0) $base AND a.status_courier <> 21 AND a.order_date >= '$mStart'")) : '',
            'pipe' => array_map(fn($p) => ['label' => $p[0], 'n' => $p[1], 'pct' => (int) round($p[1] / $peak * 100), 'f' => $p[2]], $pipe),
            'statuses' => $statuses,
        ];
    }
    return $out;
}
