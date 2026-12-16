<?php
/**
 * Data Center: one control tower over the whole operation, built from live records.
 *   KPIs (period vs the period before): active shipments, quotes issued, AI conversations, delayed
 *   shipments, quote-to-booking conversion, revenue.
 *   Trends: quotes vs bookings, shipment volume by mode (Sea / Air / Road), revenue by mode.
 *   Pipeline: open shipments by stage. Lanes: busiest routes. AI & care. Exceptions.
 *   Tracking console (light): searchable list, world map and live transit card (track_console partial).
 *
 * Definitions (shown on the page):
 *   Quote    = a road delivery price issued (cdb_delivery_requests) or a shipment saved as a quotation (status 17/18)
 *   Booking  = a shipment or sea package booked, or a delivery price the customer approved
 *   Delayed  = not yet arrived and past its ETA
 */
require_once __DIR__ . '/ops_common.php';
require_once __DIR__ . '/track_console.php';

/** Safe scalar: 0 when a table or column is missing on older installs. */
function dc_n(string $sql, array $b = []): float
{
    try { return (float) sl_scalar($sql, $b); } catch (Throwable $e) { return 0; }
}

/** Rows by month key 'Y-m' => value. */
function dc_monthly(string $sql, array $b = []): array
{
    $o = [];
    try { foreach (sl_rows($sql, $b) as $r) $o[(string) $r->m] = (float) $r->v; } catch (Throwable $e) {}
    return $o;
}

/** Rows by day key 'Y-m-d' => value. */
function dc_daily(string $sql, array $b = []): array
{
    $o = [];
    try { foreach (sl_rows($sql, $b) as $r) $o[(string) $r->d] = (float) $r->v; } catch (Throwable $e) {}
    return $o;
}

function dc_delta(float $now, float $prev): ?float
{
    if ($prev <= 0) return $now > 0 ? 100.0 : null;
    return ($now - $prev) / $prev * 100;
}

/** Sum several keyed series. */
function dc_add(array ...$sets): array
{
    $o = [];
    foreach ($sets as $s) foreach ($s as $k => $v) $o[$k] = ($o[$k] ?? 0) + $v;
    return $o;
}

function sl_dataCenterData($user, $core): array
{
    $days = (int) ($_GET['days'] ?? 30);
    if (!in_array($days, [7, 30, 90, 365], true)) $days = 30;
    $now = date('Y-m-d 23:59:59');
    $from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
    $pFrom = date('Y-m-d 00:00:00', strtotime('-' . (2 * $days - 1) . ' days'));
    $pTo = date('Y-m-d 23:59:59', strtotime('-' . $days . ' days'));
    $cur = [':f' => $from, ':t' => $now];
    $prv = [':f' => $pFrom, ':t' => $pTo];
    $money = function_exists('cdp_canViewMoney') ? cdp_canViewMoney($user) : true;

    $seaCats = sl_tcSeaCategories();
    $seaIn = $seaCats ? implode(',', $seaCats) : '';
    $airOnly = $seaIn ? " AND COALESCE(a.order_item_category,0) NOT IN ($seaIn)" : '';
    $airSea = $seaIn ? " AND a.order_item_category IN ($seaIn)" : ' AND 1=0';
    $scopeA = sl_opsScope('a');
    $open = 'a.status_courier NOT IN (8,15,21,12)';
    $hasDr = sl_tableExists('cdb_delivery_requests');
    $pkEta = sl_columnExists('cdb_customers_packages', 'estimated_eta');
    $orEta = sl_columnExists('cdb_add_order', 'estimated_eta');

    // ---------- KPIs ----------
    $activeAir = dc_n("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND $open$airOnly$scopeA");
    $activeSea = dc_n("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND $open$airSea$scopeA")
        + dc_n("SELECT COUNT(*) FROM cdb_customers_packages a WHERE $open$scopeA");
    $activeRoad = $hasDr ? dc_n("SELECT COUNT(*) FROM cdb_delivery_requests WHERE state IN ('approved','assigned','picked_up','in_transit','en_route')") : 0;
    $active = $activeAir + $activeSea + $activeRoad;
    $newIn = fn($b) => dc_n("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date BETWEEN :f AND :t$scopeA", $b)
        + dc_n("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.order_date BETWEEN :f AND :t$scopeA", $b);

    $quotes = fn($b) => ($hasDr ? dc_n("SELECT COUNT(*) FROM cdb_delivery_requests WHERE created_at BETWEEN :f AND :t AND (amount_cents > 0 OR state IN ('quoted','approved','assigned','completed'))", $b) : 0)
        + dc_n("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (17,18) AND a.order_date BETWEEN :f AND :t$scopeA", $b);
    $approved = fn($b) => $hasDr ? dc_n("SELECT COUNT(*) FROM cdb_delivery_requests WHERE approved_at BETWEEN :f AND :t", $b) : 0;
    $bookings = fn($b) => $newIn($b) + $approved($b);
    $qN = $quotes($cur); $qP = $quotes($prv);
    $bN = $bookings($cur); $bP = $bookings($prv);
    // conversion: approved quotes / quotes issued; with no road quotes, booked shipments / (booked + open quotations)
    $conv = function ($b) use ($quotes, $approved, $newIn) {
        $q = $quotes($b);
        if ($q <= 0) return null;
        return min(100, $approved($b) / $q * 100);
    };
    $cN = $conv($cur); $cP = $conv($prv);

    $aiStaff = fn($b) => dc_n('SELECT COUNT(*) FROM cdb_ai_conversations WHERE created_at BETWEEN :f AND :t', $b);
    $aiCust = fn($b) => dc_n('SELECT COUNT(*) FROM cdb_swiftai_conversations WHERE created_at BETWEEN :f AND :t', $b);
    $aiCare = fn($b) => dc_n('SELECT COUNT(*) FROM cdb_cs_conversations WHERE ai_turns > 0 AND created_at BETWEEN :f AND :t', $b);
    $aiN = $aiStaff($cur) + $aiCust($cur) + $aiCare($cur);
    $aiP = $aiStaff($prv) + $aiCust($prv) + $aiCare($prv);

    $lateAir = $orEta ? dc_n("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (6,32,8,15,21,12) AND a.estimated_eta IS NOT NULL AND a.estimated_eta < CURDATE()$scopeA") : 0;
    $lateSea = $pkEta ? dc_n("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_courier NOT IN (6,32,8,15,21,12) AND a.estimated_eta IS NOT NULL AND a.estimated_eta < CURDATE()$scopeA") : 0;
    $held = dc_n("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (28,29)$scopeA")
        + dc_n("SELECT COUNT(*) FROM cdb_customers_packages a WHERE a.status_courier IN (28,29)$scopeA");
    $late = $lateAir + $lateSea;

    $rev = fn($b) => dc_n("SELECT COALESCE(SUM(a.total_order),0) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (21,12,17,18) AND a.order_date BETWEEN :f AND :t$scopeA", $b)
        + dc_n("SELECT COALESCE(SUM(a.total_order),0) FROM cdb_customers_packages a WHERE a.status_courier NOT IN (21,12) AND a.order_date BETWEEN :f AND :t$scopeA", $b)
        + ($hasDr ? dc_n("SELECT COALESCE(SUM(amount_cents),0)/100 FROM cdb_delivery_requests WHERE approved_at BETWEEN :f AND :t AND state <> 'cancelled'", $b) : 0);
    $rN = $rev($cur); $rP = $rev($prv);

    // daily sparklines over the period (max 30 points)
    $spDays = min($days, 30);
    $spFrom = date('Y-m-d', strtotime('-' . ($spDays - 1) . ' days'));
    $dayKeys = [];
    for ($i = $spDays - 1; $i >= 0; $i--) $dayKeys[] = date('Y-m-d', strtotime("-$i days"));
    $sp = fn(array $m) => array_map(fn($k) => (float) ($m[$k] ?? 0), $dayKeys);
    $spB = [':f' => $spFrom . ' 00:00:00'];
    $dBook = dc_add(
        dc_daily("SELECT DATE(a.order_date) d, COUNT(*) v FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= :f$scopeA GROUP BY d", $spB),
        dc_daily("SELECT DATE(a.order_date) d, COUNT(*) v FROM cdb_customers_packages a WHERE a.order_date >= :f$scopeA GROUP BY d", $spB));
    $dQuote = dc_add(
        $hasDr ? dc_daily("SELECT DATE(created_at) d, COUNT(*) v FROM cdb_delivery_requests WHERE created_at >= :f GROUP BY d", $spB) : [],
        dc_daily("SELECT DATE(a.order_date) d, COUNT(*) v FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (17,18) AND a.order_date >= :f$scopeA GROUP BY d", $spB));
    $dAi = dc_add(
        dc_daily('SELECT DATE(created_at) d, COUNT(*) v FROM cdb_ai_conversations WHERE created_at >= :f GROUP BY d', $spB),
        dc_daily('SELECT DATE(created_at) d, COUNT(*) v FROM cdb_swiftai_conversations WHERE created_at >= :f GROUP BY d', $spB),
        dc_daily('SELECT DATE(created_at) d, COUNT(*) v FROM cdb_cs_conversations WHERE ai_turns > 0 AND created_at >= :f GROUP BY d', $spB));
    $dRev = dc_add(
        dc_daily("SELECT DATE(a.order_date) d, SUM(a.total_order) v FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (21,12,17,18) AND a.order_date >= :f$scopeA GROUP BY d", $spB),
        dc_daily("SELECT DATE(a.order_date) d, SUM(a.total_order) v FROM cdb_customers_packages a WHERE a.status_courier NOT IN (21,12) AND a.order_date >= :f$scopeA GROUP BY d", $spB));

    $kpis = [
        ['id' => 'active', 'icon' => 'box', 'tone' => 'blue', 'l' => 'Active shipments', 'v' => sl_num($active),
         'sub' => sl_num($activeAir) . ' air · ' . sl_num($activeSea) . ' sea · ' . sl_num($activeRoad) . ' road', 'delta' => dc_delta($newIn($cur), $newIn($prv)), 'deltaL' => 'new vs prior', 'up' => true, 'spark' => $sp($dBook), 'href' => sl_route('LiveTracking')],
        ['id' => 'quotes', 'icon' => 'file', 'tone' => 'violet', 'l' => 'Quotes generated', 'v' => sl_num($qN),
         'sub' => sl_num($bN) . ' bookings in the period', 'delta' => dc_delta($qN, $qP), 'up' => true, 'spark' => $sp($dQuote), 'href' => sl_route('DeliveryDispatch')],
        ['id' => 'ai', 'icon' => 'ai', 'tone' => 'green', 'l' => 'AI conversations', 'v' => sl_num($aiN),
         'sub' => sl_num($aiCust($cur)) . ' Mr. GEE · ' . sl_num($aiStaff($cur)) . ' staff AI · ' . sl_num($aiCare($cur)) . ' care', 'delta' => dc_delta($aiN, $aiP), 'up' => true, 'spark' => $sp($dAi), 'href' => sl_route('AiCenter')],
        ['id' => 'late', 'icon' => 'alert', 'tone' => 'orange', 'l' => 'Delayed shipments', 'v' => sl_num($late),
         'sub' => $active > 0 ? sl_pct($late, $active) . '% of active · ' . sl_num($held) . ' on hold' : sl_num($held) . ' on hold', 'delta' => null, 'up' => false, 'spark' => [], 'href' => sl_route('LiveTracking') . '?filter=late'],
        ['id' => 'conv', 'icon' => 'chart', 'tone' => 'amber', 'l' => 'Conversion rate', 'v' => $cN === null ? '—' : number_format($cN, 1) . '%',
         'sub' => 'quotes the customer approved', 'delta' => ($cN !== null && $cP !== null) ? $cN - $cP : null, 'deltaPts' => true, 'up' => true, 'spark' => [], 'href' => ''],
    ];
    if ($money) $kpis[] = ['id' => 'rev', 'icon' => 'card', 'tone' => 'pink', 'l' => 'Revenue impact', 'v' => sl_money($rN),
        'sub' => ($rN - $rP >= 0 ? '+' : '−') . sl_money(abs($rN - $rP)) . ' vs prior period', 'delta' => dc_delta($rN, $rP), 'up' => true, 'spark' => $sp($dRev), 'href' => sl_route('Accounting')];

    // ---------- 6-month trends ----------
    $mKeys = []; $mLabels = [];
    for ($i = 5; $i >= 0; $i--) { $t = strtotime(date('Y-m-01') . " -$i months"); $mKeys[] = date('Y-m', $t); $mLabels[] = date('M', $t); }
    $mB = [':f' => $mKeys[0] . '-01 00:00:00'];
    $mm = fn(array $m) => array_map(fn($k) => (float) ($m[$k] ?? 0), $mKeys);
    $mQuotes = $mm(dc_add(
        $hasDr ? dc_monthly("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) v FROM cdb_delivery_requests WHERE created_at >= :f GROUP BY m", $mB) : [],
        dc_monthly("SELECT DATE_FORMAT(a.order_date,'%Y-%m') m, COUNT(*) v FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (17,18) AND a.order_date >= :f$scopeA GROUP BY m", $mB)));
    $mAir = $mm(dc_monthly("SELECT DATE_FORMAT(a.order_date,'%Y-%m') m, COUNT(*) v FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (17,18,21,12) AND a.order_date >= :f$airOnly$scopeA GROUP BY m", $mB));
    $mSea = $mm(dc_add(
        dc_monthly("SELECT DATE_FORMAT(a.order_date,'%Y-%m') m, COUNT(*) v FROM cdb_customers_packages a WHERE a.status_courier NOT IN (21,12) AND a.order_date >= :f$scopeA GROUP BY m", $mB),
        dc_monthly("SELECT DATE_FORMAT(a.order_date,'%Y-%m') m, COUNT(*) v FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (17,18,21,12) AND a.order_date >= :f$airSea$scopeA GROUP BY m", $mB)));
    $mRoad = $mm($hasDr ? dc_monthly("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) v FROM cdb_delivery_requests WHERE state <> 'cancelled' AND created_at >= :f GROUP BY m", $mB) : []);
    $mApproved = $mm($hasDr ? dc_monthly("SELECT DATE_FORMAT(approved_at,'%Y-%m') m, COUNT(*) v FROM cdb_delivery_requests WHERE approved_at >= :f GROUP BY m", $mB) : []);
    $mBook = array_map(fn($i) => $mAir[$i] + $mSea[$i] + $mApproved[$i], array_keys($mKeys));

    // ---------- pipeline (open shipments by stage) ----------
    $stages = [1 => ['Booked / at origin', 0], 2 => ['Consolidated', 0], 3 => ['In transit', 0], 4 => ['Ready for pickup', 0], 5 => ['Delivered (period)', 0]];
    try {
        foreach (['cdb_add_order' => ' AND a.is_deleted = 0', 'cdb_customers_packages' => ''] as $tbl => $del) {
            foreach (sl_rows("SELECT a.status_courier st, COUNT(*) n FROM $tbl a WHERE a.status_courier NOT IN (21,12,17,18)$del$scopeA AND (a.status_courier NOT IN (8,15) OR a.order_date BETWEEN :f AND :t) GROUP BY a.status_courier", $cur) as $r) {
                $s = sl_stageOf((int) $r->st);
                $stages[$s][1] += (int) $r->n;
            }
        }
    } catch (Throwable $e) {}

    // ---------- busiest lanes (destination city on the last tracking event) ----------
    $lanes = [];
    try {
        foreach (sl_rows("SELECT COALESCE(NULLIF(t.t_city,''), NULLIF(t.t_dest,''), 'Unknown') city, COUNT(DISTINCT t.order_track) n
                FROM cdb_courier_track t WHERE t.t_date BETWEEN :f AND :t GROUP BY city ORDER BY n DESC LIMIT 6", $cur) as $r) $lanes[] = [(string) $r->city, (int) $r->n];
    } catch (Throwable $e) {}

    // ---------- AI & customer care ----------
    $care = [
        'open' => dc_n("SELECT COUNT(*) FROM cdb_cs_conversations WHERE resolved_at IS NULL"),
        'new' => dc_n('SELECT COUNT(*) FROM cdb_cs_conversations WHERE created_at BETWEEN :f AND :t', $cur),
        'handover' => dc_n('SELECT COUNT(*) FROM cdb_cs_conversations WHERE handover_at BETWEEN :f AND :t', $cur),
        'resolved' => dc_n('SELECT COUNT(*) FROM cdb_cs_conversations WHERE resolved_at BETWEEN :f AND :t', $cur),
        'rating' => dc_n('SELECT AVG(rating) FROM cdb_cs_conversations WHERE rating > 0 AND created_at BETWEEN :f AND :t', $cur),
        'gee' => $aiCust($cur), 'staff' => $aiStaff($cur), 'carebot' => $aiCare($cur),
        'aiMsgs' => dc_n('SELECT COUNT(*) FROM cdb_ai_messages WHERE created_at BETWEEN :f AND :t', $cur)
            + dc_n('SELECT COUNT(*) FROM cdb_swiftai_messages WHERE created_at BETWEEN :f AND :t', $cur),
    ];
    $care['selfServe'] = $care['new'] > 0 ? max(0, 100 - $care['handover'] / $care['new'] * 100) : null;

    // ---------- exceptions ----------
    $exc = [
        ['Past ETA', $late, 'alert', 'orange', sl_route('LiveTracking') . '?filter=late'],
        ['On hold', $held, 'lock', 'amber', sl_route('CargoExceptions')],
        ['Open claims', dc_n("SELECT COUNT(*) FROM cdb_insurance_claims WHERE paid_at IS NULL AND COALESCE(status,'') NOT IN ('paid','rejected','closed','settled','declined')"), 'shield', 'pink', sl_route('InsuranceClaims')],
        ['Tracking disputes', dc_n('SELECT COUNT(*) FROM cdb_tracking_disputes WHERE resolved_at IS NULL'), 'flag', 'violet', ''],
        ['Road quotes waiting', $hasDr ? dc_n("SELECT COUNT(*) FROM cdb_delivery_requests WHERE state IN ('awaiting_price','quoted')") : 0, 'clock', 'blue', sl_route('DeliveryDispatch')],
    ];

    // ---------- tracking console ----------
    $tc = sl_trackConsoleData($user, $core, 'shipments', 12, ['q' => (string) ($_GET['q'] ?? '')]);

    return [
        'days' => $days, 'from' => $from, 'money' => $money, 'kpis' => $kpis, 'updated' => date('H:i'),
        'months' => $mLabels, 'mQuotes' => $mQuotes, 'mBook' => $mBook, 'mAir' => $mAir, 'mSea' => $mSea, 'mRoad' => $mRoad,
        'mix' => ['Sea' => $activeSea, 'Air' => $activeAir, 'Road' => $activeRoad],
        'stages' => $stages, 'lanes' => $lanes, 'care' => $care, 'exc' => $exc, 'tc' => $tc,
        'totals' => ['q' => $qN, 'b' => $bN],
    ];
}

/** Line chart of counts: [[name, values, colour], …]. */
function dc_svgLines(array $labels, array $series, string $title, int $h = 230): string
{
    $n = count($labels);
    $all = [];
    foreach ($series as $s) foreach ($s[1] as $v) $all[] = (float) $v;
    if (!$n || !array_filter($all)) return '<div class="dc-empty"><i class="ic i-chart" aria-hidden="true"></i><span>No activity in the last six months yet.</span></div>';
    $W = 560; $L = 34; $R = 14; $T = 14; $B = 28; $ih = $h - $T - $B; $iw = $W - $L - $R;
    $max = max(1, max($all));
    $mag = pow(10, floor(log10($max))); $max = ceil($max / $mag * 2) / 2 * $mag; if ($max < 4) $max = 4;
    $y = fn($v) => $T + $ih - $v / $max * $ih;
    $x = fn($i) => $L + ($n > 1 ? $iw * $i / ($n - 1) : $iw / 2);
    $o = '';
    for ($k = 0; $k <= 4; $k++) {
        $val = $max * $k / 4; $yy = round($y($val), 1);
        $o .= '<line class="dc-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/><text class="dc-ax" x="' . ($L - 8) . '" y="' . ($yy + 4) . '" text-anchor="end">' . h((string) round($val)) . '</text>';
    }
    foreach ($labels as $i => $lb) $o .= '<text class="dc-ax" x="' . round($x($i), 1) . '" y="' . ($h - 8) . '" text-anchor="middle">' . h($lb) . '</text>';
    foreach ($series as $j => [$name, $vals, $col]) {
        $pts = [];
        foreach ($vals as $i => $v) $pts[] = round($x($i), 1) . ',' . round($y((float) $v), 1);
        if ($j === 0) $o .= '<path class="dc-area" d="M' . implode(' L', $pts) . ' L' . round($x($n - 1), 1) . ',' . ($T + $ih) . ' L' . $L . ',' . ($T + $ih) . ' Z" fill="' . h($col) . '"/>';
        $o .= '<polyline class="dc-line" points="' . implode(' ', $pts) . '" stroke="' . h($col) . '"' . ($j > 0 ? ' stroke-dasharray="0"' : '') . '/>';
        foreach ($pts as $p) { [$px, $py] = explode(',', $p); $o .= '<circle class="dc-dot" cx="' . $px . '" cy="' . $py . '" r="3.5" stroke="' . h($col) . '"/>'; }
    }
    $attrs = function_exists('sl_chartAttrs') ? sl_chartAttrs(array_map(fn($s) => ['name' => $s[0], 'values' => array_map('floatval', $s[1])], $series), $labels, $title, $L, $W - $R) : '';
    return '<svg class="dc-svg" viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="' . h($title) . '" ' . $attrs . '>' . $o . '</svg>';
}

/** Grouped bars of counts: [[name, values, colour], …]. */
function dc_svgBars(array $labels, array $series, string $title, int $h = 230): string
{
    $n = count($labels);
    $all = [];
    foreach ($series as $s) foreach ($s[1] as $v) $all[] = (float) $v;
    if (!$n || !array_filter($all)) return '<div class="dc-empty"><i class="ic i-chart" aria-hidden="true"></i><span>No shipments in the last six months yet.</span></div>';
    $W = 560; $L = 34; $R = 10; $T = 14; $B = 28; $ih = $h - $T - $B; $iw = $W - $L - $R;
    $max = max(1, max($all));
    $mag = pow(10, floor(log10($max))); $max = ceil($max / $mag * 2) / 2 * $mag; if ($max < 4) $max = 4;
    $y = fn($v) => $T + $ih - $v / $max * $ih;
    $o = '';
    for ($k = 0; $k <= 4; $k++) {
        $val = $max * $k / 4; $yy = round($y($val), 1);
        $o .= '<line class="dc-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/><text class="dc-ax" x="' . ($L - 8) . '" y="' . ($yy + 4) . '" text-anchor="end">' . h((string) round($val)) . '</text>';
    }
    $step = $iw / $n; $g = count($series); $bw = min(18, $step * .72 / $g);
    for ($i = 0; $i < $n; $i++) {
        $cx = $L + $step * ($i + .5);
        foreach ($series as $j => [$name, $vals, $col]) {
            $v = (float) ($vals[$i] ?? 0); $y0 = $y($v); $bx = $cx - $g * $bw / 2 + $j * $bw;
            $o .= '<rect class="dc-col" x="' . round($bx + 1, 1) . '" y="' . round($y0, 1) . '" width="' . round($bw - 2, 1) . '" height="' . round(max(1, $T + $ih - $y0), 1) . '" rx="' . round(min(5, $bw / 3), 1) . '" fill="' . h($col) . '"><title>' . h($name . ' · ' . $labels[$i] . ': ' . (int) $v) . '</title></rect>';
        }
        $o .= '<text class="dc-ax" x="' . round($cx, 1) . '" y="' . ($h - 8) . '" text-anchor="middle">' . h($labels[$i]) . '</text>';
    }
    $attrs = function_exists('sl_chartAttrs') ? sl_chartAttrs(array_map(fn($s) => ['name' => $s[0], 'values' => array_map('floatval', $s[1])], $series), $labels, $title, $L + $step / 2, $W - $R - $step / 2) : '';
    return '<svg class="dc-svg" viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="' . h($title) . '" ' . $attrs . '>' . $o . '</svg>';
}

/** Small sparkline. */
function dc_spark(array $values, string $colour): string
{
    $n = count($values);
    if ($n < 2 || !array_filter($values)) return '<svg class="dc-spark" viewBox="0 0 120 36" aria-hidden="true"><line x1="2" x2="118" y1="30" y2="30" stroke="' . h($colour) . '" stroke-opacity=".35" stroke-width="2" stroke-dasharray="3 4"/></svg>';
    $max = max($values) ?: 1;
    $pts = [];
    foreach ($values as $i => $v) $pts[] = round(2 + 116 * $i / ($n - 1), 1) . ',' . round(3 + 29 * (1 - $v / $max), 1);
    return '<svg class="dc-spark" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true"><path d="M' . implode(' L', $pts) . ' L118,34 L2,34 Z" fill="' . h($colour) . '" opacity=".14"/><polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . h($colour) . '" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"/></svg>';
}
