<?php
/**
 * Phone-only extras of the air and sea control towers (M-AirTower / M-SeaTower): the daily intake heat-map
 * (18 weeks), the latest containers (sea), and the saved cargo positions of the consolidation the selected
 * shipment travels in (shades the aircraft / ship figure). Web pages do not use this file.
 */

/** Packages received per day for the last 18 weeks, as the design's Mon–Sun columns. */
function sl_phoneIntakeGrid(string $table, string $extra): array
{
    $weeks = 18;
    $monday = new DateTimeImmutable('monday this week');
    $start = $monday->modify('-' . ($weeks - 1) . ' weeks');
    $scope = sl_opsScope('a');
    $rows = sl_rows("SELECT DATE(a.order_date) AS d, COUNT(*) AS n FROM $table a WHERE a.order_date >= :s $extra $scope GROUP BY d", [':s' => $start->format('Y-m-d')]);
    $byDay = [];
    foreach ($rows as $r) $byDay[(string) $r->d] = (int) $r->n;
    $peak = max(1, ...array_values($byDay ?: [0]));
    $cells = []; $months = []; $wd = array_fill(1, 7, [0, 0]); $sum = 0; $days = 0;
    $today = date('Y-m-d');
    for ($w = 0; $w < $weeks; $w++) {
        $wk = $start->modify("+$w weeks");
        $m = $wk->format('M');
        if ($wk->format('j') <= 7 || $w === 0) $months[$w + 1] = $m;
        for ($i = 0; $i < 7; $i++) {
            $day = $wk->modify("+$i days");
            $k = $day->format('Y-m-d');
            $n = $byDay[$k] ?? 0;
            if ($k > $today) { $cells[] = ['cls' => 'nb-fut', 'tip' => '']; continue; }
            $lvl = $n <= 0 ? 0 : max(1, min(4, (int) ceil($n / $peak * 4)));
            $cells[] = ['cls' => 'h' . $lvl . ($k === $today ? ' nb-today' : ''), 'tip' => $day->format('D j M') . ' · ' . $n];
            if ($n > 0) { $wd[$i + 1][0] += $n; $wd[$i + 1][1]++; $sum += $n; $days++; }
        }
    }
    $best = 1; $bestAvg = 0;
    foreach ($wd as $i => [$t, $c]) if ($c > 0 && $t / $c > $bestAvg) { $bestAvg = $t / $c; $best = $i; }
    $names = [1 => 'Mondays', 'Tuesdays', 'Wednesdays', 'Thursdays', 'Fridays', 'Saturdays', 'Sundays'];
    // Month labels: grid-column = week index + 1 (column 1 holds the weekday names).
    $labels = []; $prev = null; $from = null;
    for ($w = 1; $w <= $weeks; $w++) {
        $m = $start->modify('+' . ($w - 1) . ' weeks')->format('M');
        if ($m !== $prev) { if ($prev !== null) $labels[] = ['m' => $prev, 'from' => $from, 'span' => $w - $from]; $prev = $m; $from = $w; }
    }
    if ($prev !== null) $labels[] = ['m' => $prev, 'from' => $from, 'span' => $weeks + 1 - $from];
    return ['cells' => $cells, 'labels' => $labels, 'peak' => $sum > 0 ? max($byDay) : 0, 'avg' => $days ? round($sum / $days) : 0,
        'busiest' => $sum > 0 ? $names[$best] : '', 'busiestAvg' => round($bestAvg), 'total' => $sum, 'weeks' => $weeks];
}

/** Latest containers (sea consolidations) for the sea tower's "Containers" card. */
function sl_phoneSeaContainers($user, int $limit = 3): array
{
    if (!$user->cdp_hasPermission(['view_consolidate_package', 'view_consolidate_package_list']) || !sl_tableExists('cdb_consolidate_packages')) return ['rows' => [], 'open' => 0, 'sea' => 0, 'packing' => 0, 'none' => true];
    $scope = sl_opsScope('c');
    $rows = sl_rows("SELECT c.consolidate_id, c.c_prefix, c.c_no, c.status_courier, c.c_date, c.estimated_eta, c.order_courier, c.total_weight,
            (SELECT COUNT(*) FROM cdb_consolidate_packages_detail d WHERE d.consolidate_id = c.consolidate_id) AS n
        FROM cdb_consolidate_packages c WHERE c.status_courier <> 21 $scope ORDER BY c.status_courier IN (8,12,15), c.status_courier NOT IN (3,5,7), c.consolidate_id DESC LIMIT $limit");
    $lines = [];
    foreach (sl_rows('SELECT id, name_com FROM cdb_courier_com') as $l) $lines[(int) $l->id] = (string) $l->name_com;
    $out = [];
    foreach ($rows as $c) {
        $stage = sl_stageOf((int) $c->status_courier);
        $out[] = ['id' => (int) $c->consolidate_id, 'code' => $c->c_prefix . $c->c_no, 'line' => $lines[(int) $c->order_courier] ?? '', 'n' => (int) $c->n,
            'st' => sl_statusLabel($c->status_courier), 'cls' => sl_statusClass((int) $c->status_courier), 'stage' => $stage,
            'eta' => $c->estimated_eta ? sl_date($c->estimated_eta) : '', 'date' => sl_date($c->c_date), 'w' => (float) $c->total_weight > 0 ? sl_weight($c->total_weight, 0) : '',
            'icon' => $stage >= 4 ? 'warehouse' : ($stage === 3 ? 'ship' : 'box'), 'status' => (int) $c->status_courier, 'rawDate' => (string) $c->c_date, 'rawEta' => (string) ($c->estimated_eta ?? '')];
    }
    $n = fn(string $w) => (int) sl_scalar("SELECT COUNT(*) FROM cdb_consolidate_packages c WHERE c.status_courier <> 21 $scope $w");
    return ['rows' => $out, 'open' => $n('AND c.status_courier NOT IN (8,15,21,12)'), 'sea' => $n('AND c.status_courier IN (3,5,7,13)'), 'packing' => $n('AND c.status_courier IN (1,2,4,10)'), 'none' => false];
}

/** Saved cargo positions of one consolidation: [bay => packages], and which bay holds $orderId. */
function sl_phoneBaysOf(string $mode, int $consolId, int $orderId = 0): array
{
    if (!$consolId || !sl_tableExists('cdb_consolidation_load_plans')) return ['bays' => [], 'sel' => 0, 'positions' => []];
    $stored = sl_row('SELECT positions_json FROM cdb_consolidation_load_plans WHERE mode = :m AND consolidation_id = :id', [':m' => $mode, ':id' => $consolId]);
    $positions = json_decode($stored->positions_json ?? '[]', true) ?: [];
    $bays = []; $sel = 0; $map = [];
    foreach ($positions as $p) {
        $b = (int) ($p['bay'] ?? 0);
        if ($b < 1) continue;
        $bays[$b] = ($bays[$b] ?? 0) + 1;
        $map[(int) ($p['id'] ?? 0)] = $p;
        if ($orderId && (int) ($p['id'] ?? 0) === $orderId) $sel = $b;
    }
    return ['bays' => $bays, 'sel' => $sel, 'positions' => $map];
}
