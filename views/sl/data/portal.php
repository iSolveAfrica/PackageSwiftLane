<?php
/**
 * Data for the public pages and the customer portal:
 * PublicTracking, QuoteCalculator, ClientDashboard, UserHome, MyBills, PayCheckout,
 * CustomerNotifications, AiStudio.
 * Customers only ever see rows with sender_id = $_SESSION['userid'].
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_auth.php';
require_once CDP_ROOT . '/helpers/sl_charts.php';
require_once CDP_ROOT . '/helpers/querys.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';
require_once CDP_ROOT . '/helpers/air_journey.php';

/* ------------------------------------------------------------------ tracking */

/** Five customer-facing steps used by the PublicTracking and ClientDashboard boards. */
function sl_trackSteps(int $statusId, bool $air): array
{
    $steps = [
        ['l' => 'Registered', 'i' => 'i-newdoc'],
        ['l' => $air ? 'Approved and packed' : 'Packed in container', 'i' => 'i-warehouse'],
        ['l' => 'In transit', 'i' => $air ? 'i-plane' : 'i-ship'],
        ['l' => 'In Accra', 'i' => 'i-pin'],
        ['l' => 'Delivered', 'i' => 'i-truck'],
    ];
    // Grouped from the 10 summary steps of the shipment page (helpers/air_journey.php), so both agree.
    require_once CDP_ROOT . '/helpers/air_journey.php';
    $n = cdp_summaryStep($statusId, (string) (sl_row('SELECT mod_style FROM cdb_styles WHERE id = :i', [':i' => $statusId])->mod_style ?? ''));
    $idx = $n >= 9 ? 4 : ($n >= 6 ? 3 : ($n === 5 ? 2 : ($n >= 2 ? 1 : 0)));
    foreach ($steps as $i => &$s) {
        $s['cls'] = $i === $idx ? 'now' : '';
        $s['w'] = $i > $idx ? 'w' : '';
        $s['done'] = $i <= $idx;
    }
    return ['steps' => $steps, 'index' => $idx, 'pct' => (int) round($idx / 4 * 100)];
}

/** Public lookup of one tracking number (courier shipment first, then customer package). Only a verified sender receives parcel details. */
function sl_trackData(string $code, $core, int $viewer = 0): array
{
    $code = preg_replace('/[^A-Za-z0-9-]/', '', $code);
    $d = ['code' => $code, 'found' => false, 'searched' => $code !== ''];
    if ($code === '') {
        return $d;
    }
    $t = null;
    foreach (['cdb_add_order', 'cdb_customers_packages'] as $table) {
        $isPkg = $table === 'cdb_customers_packages';
        $visible = $isPkg ? '' : ' AND a.is_deleted = 0 AND a.status_courier <> 14';
        $t = sl_row("SELECT a.order_id, a.order_no, a.order_prefix, a.order_date, a.order_item_category,
                    a.status_courier, a.order_deli_time, a.is_consolidate, a.sender_id, s.mod_style
                FROM $table a INNER JOIN cdb_styles s ON s.id = a.status_courier
                WHERE CONCAT(a.order_prefix,a.order_no) = :code $visible", [':code' => $code]);
        if ($t) break;
    }
    if (!$t) return $d;
    $meta = $t;
    // Courier shipments: sea only when marked Ocean/Sea freight (same rule as the staff pages); customer packages keep their category rule.
    $air = $isPkg ? ($meta && in_array((int) $meta->order_item_category, cdp_shipCategoryIds('air'), true)) : !($meta && cdp_isSeaCategory($meta->order_item_category));
    $eff = cdp_getEffectiveTrackStatus($t->order_no, (int) $t->status_courier, (int) ($meta->is_consolidate ?? 0), $isPkg);
    $statusId = (int) ($eff->status_id ?: $t->status_courier);
    $st = sl_customerStatus($statusId, (string) ($eff->mod_style ?: $t->mod_style));
    $addr = sl_row('SELECT sender_city, sender_country, recipient_city, recipient_country FROM cdb_address_shipments WHERE order_track = :t', [':t' => (string) $t->order_prefix . (string) $t->order_no]);
    $codes = [$code, (string) $t->order_prefix . (string) $t->order_no];
    if (!empty($eff->consolidate_code)) {
        $codes[] = (string) $eff->consolidate_code;
    }
    $events = array_reverse(cdp_getTrackEvents($codes));
    $ev = [];
    foreach ($events as $i => $e) {
        $s = sl_customerStatus((int) $e->status_courier, (string) $e->mod_style);
        $where = trim(implode(', ', array_filter([(string) ($e->t_city ?? ''), (string) ($e->t_dest ?? '')])));
        $ev[] = [
            'cls' => $i === 0 ? 'sl-tl-i now' : 'sl-tl-i done',
            'sty' => 'animation-delay:' . number_format(0.1 * $i, 1) . 's',
            'w' => $i === 0 ? '' : 'w',
            'ic' => $i === 0 ? 'i-route' : 'i-check',
            't' => $s['label'],
            's' => trim(sl_date($e->t_date, 'M j, Y · g:i A') . ($where !== '' ? ' · ' . $where : '') . (!empty($e->flight_no) ? ' · Flight ' . $e->flight_no : '')),
        ];
    }
    $steps = sl_trackSteps($statusId, $air);
    // Predicted delivery: the consolidation's ETA while the shipment is in one, its own otherwise.
    $etaRaw = $meta ? (string) cdp_getEffectiveEta((int) $t->order_id, (string) $t->order_no, $meta->order_deli_time ?? null, $meta->is_consolidate ?? null, $isPkg) : '';
    $etaTs = ($etaRaw !== '' && $etaRaw !== 'N/A') ? strtotime($etaRaw) : false;
    $etaText = $etaTs ? date('M j, Y', $etaTs) : (($etaRaw !== '' && $etaRaw !== 'N/A') ? $etaRaw : 'Not set');
    // Air map: the direct JFK -> Accra lane with the plane at its journey stage.
    $map = null;
    if ($air) {
        $j = cdp_airJourney($statusId, (string) ($eff->mod_style ?: $t->mod_style), array_reverse($events), $core->site_name ?? '');
        $route = $j['route'];
        $span = max(1, (int) $j['count'] - 1);
        $map = [
            'from' => ['lat' => $route['origin']['lat'], 'lon' => $route['origin']['lon'], 'label' => $route['origin']['label']],
            'to' => ['lat' => $route['destination']['lat'], 'lon' => $route['destination']['lon'], 'label' => $route['destination']['label']],
            'frac' => round(cdp_isHandedOver($statusId) ? 1 : min(1, max(0, $j['index'] / $span)), 4),
        ];
    }
    $from = $addr ? trim(implode(', ', array_filter([(string) $addr->sender_city, (string) $addr->sender_country]))) : '';
    $to = $addr ? trim(implode(', ', array_filter([(string) $addr->recipient_city, (string) $addr->recipient_country]))) : '';
    $d['found'] = true;
    $d += [
        'number' => (string) $t->order_prefix . (string) $t->order_no,
        'st' => $st['label'], 'cls' => $st['cls'],
        // status picture: air parcels show the air drawings, sea parcels the sea ones (helpers/parcel_scene.php)
        'scene' => (function () use ($air, $statusId, $eff, $t) { require_once CDP_ROOT . '/helpers/parcel_scene.php'; return sl_parcelScene($air ? 'air' : 'sea', $statusId, (string) ($eff->mod_style ?: $t->mod_style)); })(),
        'air' => $air, 'mode' => $air ? 'Air freight' : 'Sea freight',
        'from' => $from ?: '—', 'to' => $to ?: '—',
        'eta' => $etaText,
        'map' => $map,
        'steps' => $steps['steps'], 'pct' => $steps['pct'], 'stepIndex' => $steps['index'],
        'events' => $ev,
        'registered' => sl_date($t->order_date ?? ($meta->order_date ?? ''), 'M j, Y'),
        'flight' => !empty($events[0]->flight_no) ? (string) $events[0]->flight_no : '',
    ];
    if ($viewer <= 0 || $viewer !== (int) $t->sender_id) return $d;
    $meta = sl_row("SELECT total_weight, tracking_purchase, provider_purchase, status_invoice,
            receiver_id, recipient_type FROM $table WHERE order_id = :id AND sender_id = :viewer",
        [':id' => (int) $t->order_id, ':viewer' => $viewer]);
    if (!$meta) return $d;
    $itemsTable = $isPkg ? 'cdb_customers_packages_detail' : 'cdb_add_order_item';
    $items = sl_tableExists($itemsTable) ? sl_rows("SELECT order_item_description AS n, order_item_quantity AS q, order_item_weight AS w, order_item_length AS l, order_item_width AS wd, order_item_height AS ht FROM $itemsTable WHERE order_id = :id", [':id' => (int) $t->order_id]) : [];
    $dims = '';
    $wt = 0.0;
    foreach ($items as $it) {
        $wt += (float) $it->w * max(1, (int) $it->q);
        if ($dims === '' && (float) $it->l > 0) {
            $dims = rtrim(rtrim(number_format((float) $it->l, 1), '0'), '.') . ' × ' . rtrim(rtrim(number_format((float) $it->wd, 1), '0'), '.') . ' × ' . rtrim(rtrim(number_format((float) $it->ht, 1), '0'), '.') . ' ' . ($core->units ?? 'cm');
        }
    }
    if ($wt <= 0 && $meta) {
        $wt = (float) $meta->total_weight;
    }
    $recipient = null;
    if ($meta && $meta->receiver_id) {
        $recipient = ($meta->recipient_type ?? '') === 'user'
            ? sl_row('SELECT fname, lname FROM cdb_users WHERE id = :id', [':id' => (int) $meta->receiver_id])
            : sl_row('SELECT fname, lname FROM cdb_recipients WHERE id = :id', [':id' => (int) $meta->receiver_id]);
    }
    $mask = fn($s) => $s !== '' ? mb_substr($s, 0, 1) . '••••' : '';
    $pay = $meta ? (in_array((int) $meta->status_invoice, [1, 19], true) ? ['Paid', 'delivered'] : ((int) $meta->status_invoice === 23 || (int) $meta->status_invoice === 2 ? ['Payment due', 'pending'] : ['Not billed yet', 'plain'])) : ['—', 'plain'];
    $d += [
        'owner' => true,
        'contents' => $items ? (string) $items[0]->n . (count($items) > 1 ? ' and ' . (count($items) - 1) . ' more' : '') : '—',
        'store' => (string) ($meta->provider_purchase ?? '') ?: '—',
        'carrierNo' => $isPkg ? trim((string) ($meta->tracking_purchase ?? '')) : sl_shipmentCarrierNo((int) $t->order_id, (string) ($meta->tracking_purchase ?? '')),
        'weight' => $wt > 0 ? number_format($wt, 1) . ' ' . ($core->weight_p ?? 'kg') : '—',
        'dims' => $dims ?: '—',
        'pieces' => count($items) ? array_sum(array_map(fn($i) => max(1, (int) $i->q), $items)) . ' piece(s)' : '—',
        'consolidation' => (string) ($eff->consolidate_code ?? '') ?: '—',
        'recipient' => $recipient ? trim($mask((string) $recipient->fname) . ' ' . $mask((string) $recipient->lname)) : '—',
        'pay' => $pay[0], 'payCls' => $pay[1],
        'items' => array_map(fn($i) => ['n' => (string) $i->n, 'q' => max(1, (int) $i->q), 'w' => (float) $i->w > 0 ? number_format((float) $i->w, 1) . ' ' . ($core->weight_p ?? 'kg') : ''], array_slice($items, 0, 8)),
    ];
    return $d;
}

/* ------------------------------------------------------------------ quote */

function sl_quoteData($core): array
{
    // The routes we ship: from the US, Canada or the UK, to Ghana or Nigeria. Weight in lbs, size in inches.
    $pick = function (array $names) {
        $out = [];
        foreach ($names as $n) {
            $r = sl_row('SELECT id, name FROM cdb_countries WHERE name = :n ORDER BY is_active DESC, id LIMIT 1', [':n' => $n]);
            if ($r) $out[] = $r;
        }
        return $out;
    };
    $origins = $pick(['United States', 'Canada', 'United Kingdom']);
    $dests = $pick(['Ghana', 'Nigeria']);
    $cats = sl_rows('SELECT id, name_item FROM cdb_category ORDER BY id');
    $d = ['countries' => $origins, 'origins' => $origins, 'dests' => $dests, 'cats' => $cats, 'result' => null, 'error' => '', 'rate' => (float) ($core->exchange_rate ?? 0), 'unit' => 'lbs', 'dimUnit' => 'in'];
    $in = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
    $d['origin'] = (int) ($in['origin'] ?? 0);
    $d['destiny'] = (int) ($in['destiny'] ?? 0);
    // only the routes above
    if (!in_array($d['origin'], array_map(fn($c) => (int) $c->id, $origins), true)) $d['origin'] = 0;
    if (!in_array($d['destiny'], array_map(fn($c) => (int) $c->id, $dests), true)) $d['destiny'] = 0;
    $d['weight'] = (float) ($in['weight'] ?? 0);
    $d['cat'] = (int) ($in['cat'] ?? 0);
    $d['l'] = (float) ($in['l'] ?? 0); $d['w'] = (float) ($in['w'] ?? 0); $d['h'] = (float) ($in['h'] ?? 0);
    $d['value'] = (float) ($in['value'] ?? 0);
    $d['asked'] = isset($in['weight']);
    if (!$d['asked']) {
        return $d;
    }
    if ($d['origin'] <= 0 || $d['destiny'] <= 0 || $d['weight'] <= 0) {
        $d['error'] = 'Please choose the origin, the destination and the weight.';
        return $d;
    }
    $fee = function (float $weight, int $cat) use ($d) {
        $sql = 'SELECT id, initial_range, final_range, price, volumetric_percentage, order_item_category FROM cdb_shipping_fees
                WHERE origin = :o AND destiny = :d AND (client_id = 0 OR client_id IS NULL) AND :w BETWEEN initial_range AND final_range'
            . ($cat > 0 ? ' AND (order_item_category = :c OR order_item_category = 0 OR order_item_category IS NULL)' : '')
            . ' ORDER BY ' . ($cat > 0 ? '(order_item_category = :c2) DESC, ' : '') . 'id DESC';
        $b = [':o' => $d['origin'], ':d' => $d['destiny'], ':w' => $weight];
        if ($cat > 0) { $b[':c'] = $cat; $b[':c2'] = $cat; }
        return sl_row($sql, $b);
    };
    $first = $fee($d['weight'], $d['cat']);
    // No route price for this route and weight: quote the standard freight price from Settings (the price the
    // shipment forms start from), with the system's volumetric divisor. Said plainly on the result.
    $stdPrice = (float) ($core->value_weight ?? 0);
    // lbs and inches: the usual air divisor is 166 (cubic inches per lb); a tariff's own divisor is used when it is an inch one
    $volPct = $first && (int) $first->volumetric_percentage > 0 && (int) $first->volumetric_percentage <= 400 ? (int) $first->volumetric_percentage : 166;
    $vol = ($d['l'] > 0 && $d['w'] > 0 && $d['h'] > 0) ? round($d['l'] * $d['w'] * $d['h'] / $volPct, 2) : 0;
    $charge = max($d['weight'], $vol);
    $row = $charge !== $d['weight'] ? ($fee($charge, $d['cat']) ?: $first) : $first;
    if (!$row && $stdPrice <= 0) {
        $d['error'] = 'No price is set for this route and weight yet. Create an account and we will quote you.';
        return $d;
    }
    $standard = !$row;
    $perUnit = $standard ? $stdPrice : (float) $row->price;
    $freight = round($perUnit * $charge, 2);
    $min = $standard ? 0.0 : (float) ($row->min_charge ?? 0);
    if ($min > $freight) $freight = round($min, 2);
    // A running promo for this route and service (helpers/promos.php): quote the promo price, keep the usual one to show it crossed out.
    $promo = null;
    try {
        require_once CDP_ROOT . '/helpers/promos.php';
        $best = cdp_promoBest($d['origin'], $d['destiny'], $d['cat'], $perUnit);
        if ($best) {
            $now = round($best['now'] * $charge, 2);
            if ($min > $now) $now = round($min, 2);
            if ($now < $freight) {
                $th = cdp_promoThemes();
                $t = $th[$best['promo']->theme] ?? $th['sunset'];
                $promo = ['headline' => (string) ($best['promo']->headline !== '' ? $best['promo']->headline : $best['promo']->title), 'offer' => cdp_promoOffer($best['promo'], rtrim($d['unit'], 's'), (string) (($core->for_symbol ?? '') ?: '$')),
                    'was' => sl_moneyExact($freight), 'now' => sl_moneyExact($now), 'save' => sl_moneyExact($freight - $now), 'perWas' => sl_moneyExact($perUnit), 'perNow' => sl_moneyExact($best['now']),
                    'code' => (string) $best['promo']->code, 'ends' => date('j M Y', strtotime((string) $best['promo']->ends_at)), 'from' => $t[1], 'to' => $t[2],
                    'local' => $d['rate'] > 0 ? 'GH₵' . number_format($now * $d['rate'], 2) : ''];
                $freightNow = $now;
            }
        }
    } catch (Throwable $e) {
        $promo = null;
    }
    $d['result'] = [
        'tariff' => $standard ? 0 : (int) $row->id,
        'standard' => $standard,
        'perUnit' => sl_moneyExact($perUnit),
        'freight' => sl_moneyExact($freight),
        'total' => sl_moneyExact($promo ? $freightNow : $freight),
        'promo' => $promo,
        'minApplied' => $min > 0 && $freight === round($min, 2),
        'local' => $d['rate'] > 0 ? 'GH₵' . number_format($freight * $d['rate'], 2) . ' at $1 = GH₵' . number_format($d['rate'], 2) : '',
        'charge' => rtrim(rtrim(number_format($charge, 2), '0'), '.'),
        'declared' => $d['value'] > 0 ? sl_moneyExact($d['value']) : '',
        'vol' => rtrim(rtrim(number_format($vol, 2), '0'), '.'),
        'band' => $standard ? 'Standard rate' : rtrim(rtrim(number_format((float) $row->initial_range, 2), '0'), '.') . '–' . rtrim(rtrim(number_format((float) $row->final_range, 2), '0'), '.'),
        'fill' => $standard ? 100 : sl_pct($charge, max(1, (float) $row->final_range)),
    ];
    // price by weight chart, 1..max(12, weight): route price where one exists, else the standard price
    $max = (int) max(4, min(50, ceil($d['weight'])));
    $vals = [];
    for ($w = 1; $w <= $max; $w++) {
        $r = $fee((float) $w, $d['cat']);
        $vals[] = $r ? round(max((float) $r->price * $w, (float) ($r->min_charge ?? 0)), 2) : round($stdPrice * $w, 2);
    }
    $top = max(1, max($vals));
    $d['chart'] = ['values' => $vals, 'weights' => range(1, count($vals)), 'path' => sl_svgLinePath($vals, 1030, 170, 12, $top, 44), 'max' => $max, 'top' => $top, 'labels' => [1, (int) round($max / 3), (int) round($max * 2 / 3), $max]];
    return $d;
}

/* ------------------------------------------------------------------ customer portal */

function sl_portalBase($userData, $core): array
{
    $uid = (int) $_SESSION['userid'];
    $name = trim(($userData->fname ?? '') . ' ' . ($userData->lname ?? ''));
    $finance = cdp_financeEnabled();
    // the same bills as My bills: shipped-together bills are in cedis, the others in the money of the site
    require_once CDP_ROOT . '/helpers/customer_bill_records.php';
    $owe = $finance ? array_filter(sl_customerBillRecords($uid, $core), fn($b) => !$b['settled']) : [];
    $usd = (float) array_sum(array_map(fn($b) => $b['ghs'] ? 0 : $b['balance'], $owe));
    $ghs = (float) array_sum(array_map(fn($b) => $b['ghs'] ? $b['balance'] : 0, $owe));
    $dueDate = $owe ? sl_scalar('SELECT MIN(due_date) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND total_order > 0 AND status_invoice IN (2,23) AND status_courier <> 21', [':u' => $uid]) : null;
    $readyA = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (6,32)', [':u' => $uid]);
    $readyP = (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier IN (6,32)', [':u' => $uid]);
    return [
        'uid' => $uid,
        'name' => $name ?: (string) ($userData->username ?? ''),
        'first' => (string) ($userData->fname ?: $name),
        'ini' => sl_initials($name ?: 'U'),
        'locker' => (string) ($userData->locker ?? ''),
        'finance' => $finance,
        'dueN' => count($owe),
        'dueAmt' => $usd,
        'dueShort' => $usd > 0 || !$ghs ? ($usd < 1000 ? sl_moneyDue($usd) : sl_money($usd)) : 'GH₵' . number_format($ghs, $ghs < 1000 ? 2 : 0), // for the narrow tile: from 1,000 without cents
        'dueMoney' => $usd > 0 || !$ghs ? sl_moneyDue($usd) : 'GH₵' . number_format($ghs, 2),
        'dueAlso' => $usd > 0 && $ghs > 0 ? 'and GH₵' . number_format($ghs, 2) : '',
        'dueDate' => $dueDate ? sl_date($dueDate, 'M j') : '',
        'ready' => $readyA + $readyP,
        'addresses' => sl_customerAddresses($userData, $core),
        'canShip' => $GLOBALS['user']->cdp_hasPermission('courier_add_client'),
        'canPrealert' => $GLOBALS['user']->cdp_hasPermission('prealert_add') || $GLOBALS['user']->cdp_hasPermission('prealert_list'),
    ];
}

/** Shared search and owner bindings for lists, tab counts and phone card keys. */
function sl_portalSearch(int $uid, string $q): array
{
    $bind = [':u' => $uid, ':u2' => $uid];
    $w1 = $w2 = '';
    if ($q !== '') {
        $carrier = sl_shipmentCarrierLikeSql('a', 'qc');
        $w1 = " AND (CONCAT(a.order_prefix,a.order_no) LIKE :q OR a.provider_purchase LIKE :q OR a.tracking_purchase LIKE :q OR $carrier)";
        if ($carrier !== '0') $bind[':qc'] = '%' . $q . '%';
        $w2 = " AND (CONCAT(p.order_prefix,p.order_no) LIKE :q2 OR p.provider_purchase LIKE :q2 OR p.tracking_purchase LIKE :q2)";
        $bind[':q'] = '%' . $q . '%';
        $bind[':q2'] = '%' . $q . '%';
    }
    return [$bind, $w1, $w2];
}

/** One aggregate row per source, independent of the number of parcels. */
function sl_portalCounts(int $uid, string $q = ''): array
{
    [$bind, $air, $sea] = sl_portalSearch($uid, $q);
    $counts = ['all' => 0, 'active' => 0, 'ready' => 0, 'delivered' => 0];
    $columns = 'COUNT(*) AS total';
    foreach (['active', 'ready', 'delivered'] as $key) {
        $where = sl_portalFilterSql($key);
        $columns .= ", COUNT(CASE WHEN 1=1 $where THEN 1 END) AS $key";
    }
    $rows = sl_rows("SELECT $columns FROM cdb_add_order a WHERE a.sender_id = :u AND a.is_deleted = 0 $air
        UNION ALL SELECT $columns FROM cdb_customers_packages p WHERE p.sender_id = :u2 $sea", $bind);
    foreach ($rows as $row) {
        $counts['all'] += (int) $row->total;
        foreach (['active', 'ready', 'delivered'] as $key) $counts[$key] += (int) $row->$key;
    }
    return $counts;
}

/** Recent shipments and packages of the customer, newest first. */
function sl_portalShipments(int $uid, int $limit = 6, int $offset = 0, string $q = '', string $filter = 'all'): array
{
    [$bind, $w1, $w2] = sl_portalSearch($uid, $q);
    $w1 .= sl_portalFilterSql($filter, 'a.'); $w2 .= sl_portalFilterSql($filter, 'p.');
    $sql = "SELECT * FROM (
        SELECT 'air' AS src, a.order_id AS id, CONCAT(a.order_prefix,a.order_no) AS trk, a.order_no, a.order_date, a.total_weight, a.total_order, a.status_courier, a.provider_purchase, a.order_item_category, a.status_invoice, " . sl_postalSql('a') . " AS postal FROM cdb_add_order a WHERE a.sender_id = :u AND a.is_deleted = 0 $w1
        UNION ALL
        SELECT 'pkg', p.order_id, CONCAT(p.order_prefix,p.order_no), p.order_no, p.order_date, p.total_weight, p.total_order, p.status_courier, p.provider_purchase, p.order_item_category, p.status_invoice, p.tracking_purchase FROM cdb_customers_packages p WHERE p.sender_id = :u2 $w2
    ) x ORDER BY order_date DESC, id DESC, src ASC LIMIT " . (int) $offset . ', ' . (int) $limit;
    $air = cdp_shipCategoryIds('air');
    $out = [];
    require_once __DIR__ . '/ops_common.php';
    $rows = sl_rows($sql, $bind);
    foreach (['air' => false, 'pkg' => true] as $src => $sea) cdp_prefetchConsolidations(array_map(fn($r) => $r->order_no, array_filter($rows, fn($r) => $r->src === $src)), $sea);
    foreach ($rows as $r) {
        $r->status_courier = sl_shownStatus($r->order_no, $r->status_courier, $r->src === 'pkg'); // as Track shows it
        $st = sl_customerStatus((int) $r->status_courier);
        $isAir = $r->src === 'air' ? !cdp_isSeaCategory($r->order_item_category) : in_array((int) $r->order_item_category, $air, true);
        $out[] = [
            'id' => $r->trk, 'oid' => (int) $r->id, 'src' => $r->src,
            'href' => $r->src === 'air' ? sl_route('ShipmentDetail', ['id' => (int) $r->id]) : sl_route('PackageDetail', ['id' => (int) $r->id]),
            'from' => (string) $r->provider_purchase ?: '—',
            'postal' => trim((string) $r->postal),
            'mode' => $isAir ? 'Air' : 'Sea',
            'w' => (float) $r->total_weight > 0 ? number_format((float) $r->total_weight, 1) . ' ' . ($GLOBALS['core']->weight_p ?? 'kg') : '—',
            'c' => (float) $r->total_order > 0 ? sl_moneyDue($r->total_order) : '—',
            'st' => $st['label'], 'cls' => $st['cls'], 'sid' => (int) $r->status_courier,
            'pg' => 'width:' . sl_customerProgress((int) $r->status_courier) . '%',
            'date' => sl_date($r->order_date),
            'paid' => function_exists('sl_shipPaid') ? sl_shipPaid($r->status_invoice) : in_array((int) $r->status_invoice, [1, 19], true),
            'key' => ($r->src === 'air' ? 'a' : 'p') . (int) $r->id,
            'day' => $r->order_date ? date('Y-m-d', strtotime((string) $r->order_date)) : '',
        ];
    }
    return $out;
}

function sl_portalCount(int $uid, string $q = '', string $filter = 'all'): int
{
    [$bind, $air, $sea] = sl_portalSearch($uid, $q);
    $air .= sl_portalFilterSql($filter, 'a.');
    $sea .= sl_portalFilterSql($filter, 'p.');
    return (int) sl_scalar("SELECT
        (SELECT COUNT(*) FROM cdb_add_order a WHERE a.sender_id = :u AND a.is_deleted = 0 $air)
        + (SELECT COUNT(*) FROM cdb_customers_packages p WHERE p.sender_id = :u2 $sea)", $bind);
}

/** ClientDashboard board. */
function sl_clientDashboardData($user, $core, $userData): array
{
    $d = sl_portalBase($userData, $core);
    $uid = $d['uid'];
    $d['active'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier NOT IN (8,15,21)', [':u' => $uid])
        + (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier NOT IN (8,15,21)', [':u' => $uid]);
    $d['year'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND YEAR(order_date) = YEAR(CURDATE())', [':u' => $uid])
        + (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND YEAR(order_date) = YEAR(CURDATE())', [':u' => $uid]);
    $d['atWh'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (2,4,10)', [':u' => $uid])
        + (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier IN (2,4,10)', [':u' => $uid]);
    $today = new DateTimeImmutable('today');
    $activity = [];
    for ($day = $today->modify('-13 days'); $day <= $today; $day = $day->modify('+1 day')) {
        $activity[$day->format('Y-m-d')] = 0;
    }
    $registrations = sl_rows(
        'SELECT registered_day, SUM(parcel_count) AS parcel_count FROM (
            SELECT DATE(order_date) AS registered_day, COUNT(*) AS parcel_count FROM cdb_add_order
            WHERE sender_id = :air_user AND is_deleted = 0 AND is_pickup = 0
                AND order_date >= :air_start AND order_date < :air_end
            GROUP BY DATE(order_date)
            UNION ALL
            SELECT DATE(order_date) AS registered_day, COUNT(*) AS parcel_count FROM cdb_customers_packages
            WHERE sender_id = :sea_user AND order_date >= :sea_start AND order_date < :sea_end
            GROUP BY DATE(order_date)
        ) AS parcels GROUP BY registered_day',
        [
            ':air_user' => $uid, ':sea_user' => $uid,
            ':air_start' => array_key_first($activity), ':sea_start' => array_key_first($activity),
            ':air_end' => $today->modify('+1 day')->format('Y-m-d'), ':sea_end' => $today->modify('+1 day')->format('Y-m-d'),
        ]
    );
    foreach ($registrations as $registration) {
        $activity[$registration->registered_day] = (int) $registration->parcel_count;
    }
    $d['parcelActivity'] = $activity;
    // Overview range picker: parcels registered per day this month, and per month this year (plus the
    // previous month / year totals, so the chart can say "12 vs 9" for any range).
    $regBy = function (string $expr, string $start, string $end) use ($uid): array {
        $out = [];
        foreach (sl_rows(
            "SELECT k, SUM(n) AS n FROM (
                SELECT $expr AS k, COUNT(*) AS n FROM cdb_add_order
                WHERE sender_id = :au AND is_deleted = 0 AND is_pickup = 0 AND order_date >= :as AND order_date < :ae GROUP BY k
                UNION ALL
                SELECT $expr, COUNT(*) FROM cdb_customers_packages
                WHERE sender_id = :su AND order_date >= :ss AND order_date < :se GROUP BY k
            ) x GROUP BY k",
            [':au' => $uid, ':su' => $uid, ':as' => $start, ':ss' => $start, ':ae' => $end, ':se' => $end]
        ) as $r) {
            $out[(string) $r->k] = (int) $r->n;
        }
        return $out;
    };
    $tomorrow = $today->modify('+1 day')->format('Y-m-d');
    $monthStart = $today->modify('first day of this month');
    $month = [];
    for ($day = $monthStart; $day <= $today; $day = $day->modify('+1 day')) {
        $month[$day->format('Y-m-d')] = 0;
    }
    foreach ($regBy('DATE(order_date)', $monthStart->format('Y-m-d'), $tomorrow) as $k => $n) {
        if (isset($month[$k])) $month[$k] = $n;
    }
    $yearStart = $today->modify('first day of january');
    $yearMonths = [];
    for ($m = $yearStart; $m <= $today; $m = $m->modify('+1 month')) {
        $yearMonths[$m->format('Y-m')] = 0;
    }
    foreach ($regBy("DATE_FORMAT(order_date, '%Y-%m')", $yearStart->format('Y-m-d'), $tomorrow) as $k => $n) {
        if (isset($yearMonths[$k])) $yearMonths[$k] = $n;
    }
    $d['actMonth'] = $month;
    $d['actYear'] = $yearMonths;
    $d['actPrevMonth'] = array_sum($regBy('1', $monthStart->modify('-1 month')->format('Y-m-d'), $monthStart->format('Y-m-d')));
    $d['actPrevYear'] = array_sum($regBy('1', $yearStart->modify('-1 year')->format('Y-m-d'), $yearStart->format('Y-m-d')));
    $billed = $d['finance'] ? (float) sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21', [':u' => $uid]) : 0;
    $d['duePct'] = sl_pct($d['dueAmt'], max(1, $billed));
    $d['rows'] = sl_portalShipments($uid, 6);
    $d['mobileRows'] = sl_portalShipments($uid, 3, 0, '', 'active');
    // latest tracked parcel
    $latest = $d['rows'][0] ?? null;
    $d['latest'] = $latest;
    $d['mobileDelivery'] = sl_tableExists('cdb_delivery_requests') ? sl_row("SELECT r.id,r.state,r.address,u.fname AS rider_name,u.phone AS rider_phone FROM cdb_delivery_requests r LEFT JOIN cdb_users u ON u.id=r.driver_id AND u.active=1 WHERE r.customer_id=:u AND r.state IN ('pending','assigned','onroute','failed') ORDER BY r.id DESC LIMIT 1", [':u'=>$uid]) : null;
    $d['tl'] = [];
    if ($latest) {
        $ev = array_reverse(cdp_getTrackEvents([$latest['id']]));
        foreach (array_slice($ev, 0, 5) as $i => $e) {
            $s = sl_customerStatus((int) $e->status_courier, (string) $e->mod_style);
            $d['tl'][] = ['c' => $i === 0 ? 'now' : 'done', 't' => $s['label'], 'w' => sl_date($e->t_date, 'M j, H:i') . ($e->t_city ? ' · ' . $e->t_city : '')];
        }
        $row = sl_row('SELECT status_courier, order_item_category FROM ' . ($latest['src'] === 'air' ? 'cdb_add_order' : 'cdb_customers_packages') . ' WHERE order_id = :id', [':id' => $latest['oid']]);
        $d['latestSteps'] = sl_trackSteps((int) ($row->status_courier ?? 1), $latest['mode'] === 'Air');
    }
    $d['aiOn'] = function_exists('cdp_aiConfigured') && cdp_aiConfigured();
    require_once __DIR__ . '/track_console.php';
    $d['tracking'] = sl_trackConsoleData($user, $core, 'mine', 8);
    // header card: delivered this year and how long they have shipped with us
    $d['deliveredYear'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (8,15) AND YEAR(order_date) = YEAR(CURDATE())', [':u' => $uid])
        + (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier IN (8,15) AND YEAR(order_date) = YEAR(CURDATE())', [':u' => $uid]);
    $d['since'] = !empty($userData->created) && $userData->created !== '0000-00-00 00:00:00' ? sl_date($userData->created, 'M Y') : '';
    $d['onWay'] = max(0, $d['active'] - $d['atWh'] - $d['ready']);
    $d['canBills'] = $d['finance'] && $user->cdp_hasPermission('view_my_bills');
    $d['cc'] = sl_clientCardsData($uid, $d);
    require_once CDP_ROOT . '/helpers/customer_actions.php';
    $d['nextActions'] = sl_customerActions($user, $core, $uid);
    return $d;
}

/** UserHome (My account) board. */
function sl_userHomeData($user, $core, $userData): array
{
    $d = sl_portalBase($userData, $core);
    $uid = $d['uid'];
    $q = trim((string) ($_GET['q'] ?? ''));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $per = 5;
    $d['q'] = $q;
    $d['page'] = $page;
    $d['per'] = $per;
    $d['count'] = sl_portalCount($uid, $q);
    $d['rows'] = sl_portalShipments($uid, $per, ($page - 1) * $per, $q);
    $u = sl_row('SELECT u.*, (SELECT COUNT(*) FROM cdb_recipients r WHERE r.sender_id = u.id) AS recips FROM cdb_users u WHERE u.id = :u', [':u' => $uid]);
    $d['email'] = (string) ($u->email ?? '');
    $d['phone'] = (string) ($u->phone ?? '');
    $d['created'] = sl_date($u->created ?? '', 'j M Y');
    $d['since'] = !empty($u->created) ? sl_date($u->created, 'F Y') : '';
    $d['addresses'] = function_exists('sl_customerAddresses') ? sl_customerAddresses($userData, $core) : [];
    $d['tier'] = '';
    $d['points'] = null;
    require_once CDP_ROOT . '/helpers/loyalty.php';
    if (function_exists('sl_loyaltyEnabled') && sl_loyaltyEnabled() && sl_loyaltySettings()['loyalty_enabled'] === '1') {
        $acc = sl_loyaltyAccount($uid, false);
        if ($acc) { $d['tier'] = sl_loyaltyTierLabel($acc->tier); $d['points'] = (int) $acc->points_balance; }
    }
    $d['lastLogin'] = $u && $u->lastlogin ? sl_ago($u->lastlogin) : '—';
    $d['recips'] = (int) ($u->recips ?? 0);
    $d['avatar'] = !empty($u->avatar) && strpos((string) $u->avatar, 'blank') === false ? cdp_avatarUrl($u->avatar) : '';
    $addr = sl_row('SELECT sa.address, sa.zip_code, c.name AS city, s.name AS state FROM cdb_senders_addresses sa LEFT JOIN cdb_cities c ON c.id = sa.city LEFT JOIN cdb_states s ON s.id = sa.state WHERE sa.user_id = :u ORDER BY sa.id_addresses', [':u' => $uid]);
    $d['address'] = $addr ? trim((string) $addr->address) : '';
    $d['addressCity'] = $addr ? trim(implode(', ', array_filter([(string) $addr->city, (string) $addr->state]))) : '';
    $hasDoc = !empty($u->document_number);
    $hasPhone = !empty($u->phone);
    $hasAddr = (bool) $addr;
    $hasPhoto = $d['avatar'] !== '';
    // ID photos: the front (document_photo) and, once migrations/2026_11_26_id_document_back.sql added it,
    // the back (document_photo_back). With the back column each side is half of the "ID photo" step.
    $idSet = fn($p) => !empty($p) && stripos((string) $p, 'blank') === false;
    $hasIdPhoto = $idSet($u->document_photo ?? '');
    $backCol = sl_columnExists('cdb_users', 'document_photo_back');
    $hasIdBack = $backCol && $idSet($u->document_photo_back ?? '');
    $idStep = $backCol ? (($hasIdPhoto ? 0.5 : 0) + ($hasIdBack ? 0.5 : 0)) : ($hasIdPhoto ? 1 : 0);
    $d['complete'] = (int) round((($hasDoc ? 1 : 0) + ($hasPhone ? 1 : 0) + ($hasAddr ? 1 : 0) + ($hasPhoto ? 1 : 0) + $idStep + 1) / 6 * 100);
    $d['idVerified'] = ($hasIdPhoto && (!$backCol || $hasIdBack)) || (int) ($u->approve ?? 0) === 1;
    $d['idFront'] = $hasIdPhoto;
    $d['idBack'] = $backCol ? $hasIdBack : null;
    $d['phoneMasked'] = sl_maskPhone($d['phone']);
    $last = sl_scalar('SELECT MAX(order_date) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0', [':u' => $uid], '');
    $d['lastShip'] = $last ? sl_date($last, 'M j') : '—';
    $notif = sl_tableExists('cdb_user_notification_prefs') ? sl_rows("SELECT channel, enabled FROM cdb_user_notification_prefs WHERE user_id = :u AND event_key = '*'", [':u' => $uid]) : [];
    $off = array_map(fn($r) => $r->channel, array_filter($notif, fn($r) => !(int) $r->enabled));
    $chs = array_diff(['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'], []);
    $on = [];
    foreach (['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'] as $k => $l) {
        if (!in_array($k, $off, true)) $on[] = $l;
    }
    $d['alerts'] = $on ? implode(', ', $on) : 'All off';
    // KPIs
    $d['total'] = $d['count'];
    $d['month'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", [':u' => $uid])
        + (int) sl_scalar("SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", [':u' => $uid]);
    $d['prevMonth'] = (int) sl_scalar("SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND order_date < DATE_FORMAT(CURDATE(), '%Y-%m-01')", [':u' => $uid]);
    $d['monthKg'] = number_format((float) sl_scalar("SELECT COALESCE(SUM(total_weight),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')", [':u' => $uid]), 1);
    $d['totalKg'] = number_format((float) sl_scalar('SELECT COALESCE(SUM(total_weight),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0', [':u' => $uid])
        + (float) sl_scalar('SELECT COALESCE(SUM(total_weight),0) FROM cdb_customers_packages WHERE sender_id = :u', [':u' => $uid]), 1);
    $d['atWh'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (2,4,10)', [':u' => $uid])
        + (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier IN (2,4,10)', [':u' => $uid]);
    $d['invoiced'] = $d['dueN'];
    $d['delivered'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (8,15)', [':u' => $uid])
        + (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier IN (8,15)', [':u' => $uid]);
    $d['lastDelivered'] = sl_date(sl_scalar('SELECT MAX(order_date) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (8,15)', [':u' => $uid], ''), 'M j');
    $d['billed'] = $d['finance'] ? sl_money(sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21', [':u' => $uid])) : '—';
    $d['paid'] = $d['finance'] ? sl_money(sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_invoice IN (1,19)', [':u' => $uid])) : '—';
    $d['preShip'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_pre_alert WHERE customer_id = :u AND is_package = 0', [':u' => $uid]);
    $d['prePkg'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_pre_alert WHERE customer_id = :u AND is_package = 1', [':u' => $uid]);
    $d['pickups'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND is_pickup = 1', [':u' => $uid]);
    // heatmap: 52 weeks × 7 days
    $daily = [];
    foreach (sl_rows("SELECT DATE(order_date) AS d, COUNT(*) AS n FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= CURDATE() - INTERVAL 364 DAY GROUP BY DATE(order_date)", [':u' => $uid]) as $r) {
        $daily[$r->d] = (int) $r->n;
    }
    $peak = $daily ? max($daily) : 0;
    $peakDay = $peak ? array_search($peak, $daily, true) : '';
    $start = strtotime('-363 days');
    $start -= (int) date('w', $start) * 86400;
    $heat = [];
    for ($i = 0; $i < 364; $i++) {
        // grid fills column by column (week), 7 rows
        $day = date('Y-m-d', $start + $i * 86400);
        $heat[] = ['c' => sl_heatLevel($daily[$day] ?? 0, $peak), 't' => $day . ': ' . ($daily[$day] ?? 0) . ' shipments'];
    }
    // the CSS grid places items row by row: reorder to day-major
    $grid = [];
    for ($r = 0; $r < 7; $r++) {
        for ($w = 0; $w < 52; $w++) {
            $grid[] = $heat[$w * 7 + $r] ?? ['c' => ''];
        }
    }
    $d['heat'] = $grid;
    $d['peak'] = $peak ? $peak . ' a day (' . sl_date($peakDay, 'M j') . ')' : 'no shipments yet';
    $months = [];
    for ($i = 11; $i >= 0; $i--) {
        $months[] = date('M', strtotime("first day of -$i months"));
    }
    $d['months'] = $months;
    // activity
    $act = [];
    foreach (sl_rows('SELECT t.order_track, t.t_date, t.status_courier, s.mod_style, t.t_city FROM cdb_courier_track t JOIN cdb_styles s ON s.id = t.status_courier
            WHERE t.order_track IN (SELECT CONCAT(order_prefix,order_no) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0)
            ORDER BY t.t_date DESC LIMIT 6', [':u' => $uid]) as $e) {
        $s = sl_customerStatus((int) $e->status_courier, (string) $e->mod_style);
        $act[] = ['icon' => 'i-route', 'trk' => $e->order_track, 'st' => $s['label'], 'cls' => $s['cls'], 'at' => sl_date($e->t_date, 'M j, H:i'), 'sub' => (string) $e->t_city];
    }
    foreach (sl_rows('SELECT tracking, provider_shop, purchase_price, estimated_date, prealert_date FROM cdb_pre_alert WHERE customer_id = :u ORDER BY prealert_date DESC LIMIT 2', [':u' => $uid]) as $p) {
        $act[] = ['icon' => 'i-inbox', 'pre' => true, 'trk' => $p->tracking, 'shop' => (string) $p->provider_shop, 'price' => sl_money($p->purchase_price), 'eta' => sl_date($p->estimated_date, 'M j'), 'at' => sl_date($p->prealert_date, 'M j, H:i')];
    }
    $d['activity'] = $act;
    // Everything about this customer on one page (views/sl/data/user_360.php).
    require_once CDP_ROOT . '/views/sl/data/user_360.php';
    $d['moving'] = sl_u360InMotion($uid);
    $d['timeline'] = sl_u360Timeline(sl_u360Events($uid, 'customer'), 'customer', (string) ($_GET['k'] ?? ''), max(25, min(1000, (int) ($_GET['n'] ?? 25))));
    return $d;
}

/* ------------------------------------------------------------------ bills */

/**
 * Bills for MyBills / PayCheckout. Two sources:
 *   - consolidated bills (cdb_consolidate_customer_billing, the legacy my_bills flow; Paystack checkout via ajax/customer/my_bills_ajax.php)
 *   - unpaid single shipments (cdb_add_order.status_invoice 2/23)
 */
function sl_billsData($user, $core, $userData): array
{
    $d = sl_portalBase($userData, $core);
    $uid = $d['uid'];
    $filter = (string) ($_GET['filter'] ?? 'owing');
    $d['filter'] = in_array($filter, ['all', 'owing', 'settled'], true) ? $filter : 'owing';
    $period = (string) ($_GET['period'] ?? 'year');
    $d['period'] = in_array($period, ['month', 'year'], true) ? $period : 'year';
    $d['canPay'] = $user->cdp_hasPermission('pay_my_bills');
    $d['consolidated'] = sl_tableExists('cdb_consolidate_customer_billing');
    $d['gateway'] = false;
    if (is_file(CDP_ROOT . '/helpers/fs_payments.php')) {
        require_once CDP_ROOT . '/helpers/fs_payments.php';
        $d['gateways'] = function_exists('cdp_fsGatewayConfigured')
            ? array_values(array_filter(['paystack', 'hubtel', 'paypal'], 'cdp_fsGatewayConfigured')) : [];
        $d['gateway'] = (bool) $d['gateways'];
    }
    require_once CDP_ROOT . '/helpers/customer_bill_records.php';
    $bills = sl_customerBillRecords($uid, $core);
    $fmt = fn($b, $v) => $b['ghs'] ? sl_moneyFmt($v, 'GHS') : sl_moneyDue($v);
    $owing = 0.0; $owingN = 0; $paidY = 0.0; $billedY = 0.0; $settledN = 0;
    $inPeriod = fn(string $date): bool => $d['period'] === 'month' ? substr($date, 0, 7) === date('Y-m') : substr($date, 0, 4) === date('Y');
    foreach ($bills as &$b) {
        $b['money'] = $fmt($b, $b['amount']);
        $b['balMoney'] = $fmt($b, $b['balance']);
        if (!$b['settled']) { $owing += $b['ghs'] ? 0 : $b['balance']; $owingN++; }
        if ($inPeriod($b['date']) && !$b['ghs']) { $billedY += $b['amount']; $paidY += $b['amount'] - $b['balance']; if ($b['settled']) $settledN++; }
    }
    unset($b);
    $d['owingN'] = $owingN;
    $d['owing'] = sl_moneyDue($owing);
    $d['owingGhs'] = array_sum(array_map(fn($b) => $b['ghs'] && !$b['settled'] ? $b['balance'] : 0, $bills));
    $d['paidY'] = sl_money($paidY);
    $d['billedY'] = sl_money($billedY);
    $d['paidPct'] = sl_pct($paidY, max(1, $billedY));
    $d['settledN'] = $settledN;
    $d['bills'] = array_values(array_filter($bills, fn($b) => $d['filter'] === 'all' || ($d['filter'] === 'owing' ? !$b['settled'] : $b['settled'])));
    // monthly spend 12 months
    $map = [];
    foreach (sl_rows("SELECT DATE_FORMAT(order_date,'%Y-%m') ym, SUM(total_order) s FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21 AND order_date >= DATE_FORMAT(CURDATE() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY ym", [':u' => $uid]) as $r) {
        $map[$r->ym] = (float) $r->s;
    }
    $vals = []; $labels = [];
    for ($i = 11; $i >= 0; $i--) {
        $ym = date('Y-m', strtotime("first day of -$i months"));
        $vals[] = $map[$ym] ?? 0;
        $labels[] = date('M', strtotime($ym . '-01'));
    }
    $top = max(1, max($vals));
    $bars = [];
    foreach ($vals as $i => $v) {
        $h = round($v / $top * 146, 1);
        $bars[] = ['x' => round(72 + $i * 82.2, 1), 'y' => round(170 - $h, 1), 'h' => $h, 'l' => $labels[$i], 'v' => sl_money($v), 'now' => $i === 11];
    }
    $d['bars'] = $bars;
    $d['top'] = sl_money($top);
    $d['mid'] = sl_money($top / 2);
    $d['avg'] = sl_money(array_sum($vals) / 12);
    return $d;
}

/* ------------------------------------------------------------------ notifications */

function sl_notifPrefsData($user, $core, $userData): array
{
    $uid = (int) $_SESSION['userid'];
    $events = sl_notificationEvents();
    $has = sl_tableExists('cdb_user_notification_prefs');
    $stored = [];
    if ($has) {
        foreach (sl_rows('SELECT channel, event_key, enabled FROM cdb_user_notification_prefs WHERE user_id = :u', [':u' => $uid]) as $r) {
            $stored[$r->channel][$r->event_key] = (int) $r->enabled;
        }
    }
    $prefs = sl_prefs($uid);
    $paused = ($prefs['notif_paused'] ?? '0') === '1';
    $chMeta = [
        'whatsapp' => ['WhatsApp', 'i-whatsapp', (string) ($userData->phone ?? ''), 2],
        'sms' => ['SMS', 'i-sms', (string) ($userData->phone ?? ''), 3],
        'email' => ['Email', 'i-mail', (string) ($userData->email ?? ''), 4],
    ];
    $chans = [];
    foreach ($chMeta as $k => $m) {
        $on = ($stored[$k]['*'] ?? 1) === 1;
        $chans[] = ['key' => $k, 'label' => $m[0], 'icon' => $m[1], 'addr' => $m[2] !== '' ? $m[2] : 'Not on file', 'ver' => $m[2] === '' ? 'Add it in your profile' : ($on ? '✓ On' : 'Off'), 'cls' => $on ? 'on' : '', 'aria' => $on ? 'true' : 'false', 'off' => $on ? '' : 'off'];
    }
    $evs = [];
    $smsN = 0;
    foreach ($events as $key => $e) {
        $row = ['key' => $key, 'n' => $e[0], 'd' => $e[1]];
        foreach (['whatsapp' => [2, 'wa'], 'sms' => [3, 'sms'], 'email' => [4, 'em']] as $ch => [$idx, $short]) {
            $on = ($stored[$ch][$key] ?? $e[$idx]) === 1;
            if ($ch === 'sms' && $on) $smsN++;
            $row[$short] = $on ? 'on' : '';
            $row[$short . 'A'] = $on ? 'true' : 'false';
        }
        $evs[] = $row;
    }
    $recent = [];
    if (sl_tableExists('cdb_message_log')) {
        foreach (sl_rows('SELECT channel, subject, body, created_at FROM cdb_message_log WHERE recipient_user_id = :u ORDER BY created_at DESC LIMIT 4', [':u' => $uid]) as $r) {
            $icon = ['whatsapp' => 'i-whatsapp', 'sms' => 'i-sms', 'email' => 'i-mail'][strtolower((string) $r->channel)] ?? 'i-bell';
            $recent[] = ['icon' => $icon, 't' => mb_strimwidth(trim((string) ($r->subject ?: strip_tags((string) $r->body))), 0, 70, '…'), 'w' => sl_ago($r->created_at)];
        }
    }
    if (!$recent) {
        foreach (sl_rows('SELECT n.notification_description, n.notification_date FROM cdb_notifications_users nu JOIN cdb_notifications n ON n.notification_id = nu.notification_id WHERE nu.user_id = :u ORDER BY n.notification_date DESC LIMIT 4', [':u' => $uid]) as $r) {
            $recent[] = ['icon' => 'i-bell', 't' => mb_strimwidth(strip_tags((string) $r->notification_description), 0, 70, '…'), 'w' => sl_ago($r->notification_date)];
        }
    }
    $mk = function (string $prefKey, array $opts, string $def) use ($prefs) {
        $cur = $prefs[$prefKey] ?? $def;
        return array_map(fn($o) => ['v' => $o[0], 'label' => $o[1], 'cls' => $cur === $o[0] ? 'on' : ''], $opts);
    };
    return [
        'communicationHistory' => sl_userIs('client') && sl_tableExists('cdb_activity_log') ? sl_rows("SELECT user_id,summary,created_at FROM cdb_activity_log WHERE user_id=:u AND entity_type='user' AND entity_id=:entity AND action='prefs.update' ORDER BY id DESC LIMIT 50",[':u'=>$uid,':entity'=>(string)$uid]) : [],
        'ready' => $has,
        'chans' => $chans,
        'evs' => $evs,
        'costNote' => $smsN . ' SMS updates per parcel · free for you',
        'quiet' => ($prefs['notif_quiet'] ?? '1') === '1',
        'quietFrom' => $prefs['notif_quiet_from'] ?? '21:00',
        'quietTo' => $prefs['notif_quiet_to'] ?? '07:00',
        'langs' => $mk('notif_lang', [['en', 'English'], ['tw', 'Twi'], ['fr', 'French']], 'en'),
        'digs' => $mk('notif_digest', [['week', 'Weekly'], ['month', 'Monthly'], ['off', 'Off']], 'week'),
        'promo' => ($prefs['notif_promo'] ?? '1') === '1',
        'news' => (string) ($userData->newsletter ?? '0') === '1',
        'paused' => $paused,
        'pauseLabel' => $paused ? 'Resume all messages' : 'Pause all messages',
        'recent' => $recent,
        'canTest' => !empty($userData->email),
    ];
}

/* ------------------------------------------------------------------ profile studio */

function sl_profileStudioData($user, $core, $userData): array
{
    $uid = (int) $_SESSION['userid'];
    $u = sl_row('SELECT id, fname, lname, email, phone, avatar, locker, userlevel FROM cdb_users WHERE id = :id', [':id' => $uid]);
    $name = trim(($u->fname ?? '') . ' ' . ($u->lname ?? ''));
    $prefs = sl_prefs($uid);
    $icon = $prefs['avatar_style'] ?? 'init';
    $ini = sl_initials($name ?: 'U');
    $avatar = !empty($u->avatar) && strpos((string) $u->avatar, 'blank') === false ? cdp_avatarUrl($u->avatar) : '';
    $fix = function (string $n): string {
        $n = preg_replace('/\s+/', ' ', trim($n));
        return mb_convert_case(mb_strtolower($n), MB_CASE_TITLE, 'UTF-8');
    };
    $icons = [
        ['init', $ini, 'Initials', 'background:var(--ink);color:var(--inverse)'],
        ['ring', $ini, 'Initials with ring', 'background:var(--active);box-shadow:inset 0 0 0 3px var(--ink)'],
    ];
    if ($avatar) {
        $icons[] = ['photo', '', 'From photo', 'background-image:url(' . $avatar . ');background-size:cover;background-position:center'];
    }
    $iconsOut = [];
    $cur = $icons[0];
    foreach ($icons as $i) {
        if ($i[0] === $icon) $cur = $i;
        $iconsOut[] = ['key' => $i[0], 'txt' => $i[1], 'label' => $i[2], 'sty' => $i[3], 'cls' => $i[0] === $icon ? 'on' : ''];
    }
    require_once CDP_ROOT . '/helpers/ai_assistant.php';
    $aiOn = function_exists('cdp_aiConfigured') && cdp_aiConfigured();
    return [
        'uid' => $uid,
        'fname' => (string) ($u->fname ?? ''),
        'lname' => (string) ($u->lname ?? ''),
        'name' => $name,
        'phone' => (string) ($u->phone ?? ''),
        'email' => (string) ($u->email ?? ''),
        'suggest' => $fix($name),
        'labelName' => mb_strtoupper($fix($name)),
        'avatar' => $avatar,
        'ini' => $ini,
        'icons' => $iconsOut,
        'iconLabel' => $cur[2],
        'curIconSty' => $cur[3],
        'curIconTxt' => $cur[1],
        'sub' => sl_userIs('client') ? 'Locker ' . ($u->locker ?? '') : (sl_userIs('driver') ? 'Rider' : (string) sl_scalar('SELECT role_name FROM cdb_user_roles WHERE role_id = :r', [':r' => (int) $u->userlevel], '')),
        'aiOn' => $aiOn,
        'isClient' => sl_userIs('client'),
        'canEditPhone' => !sl_userIs('client'),
        'avatarEndpoint' => sl_userIs('client') ? 'ajax/customers/customers_avatar_edit_ajax.php' : 'ajax/users/users_avatar_edit_ajax.php',
        'isAdmin' => sl_userIs('admin') || sl_userIs('superadmin'),
    ];
}

/** Server-selected status filters; caller input never enters SQL. */
function sl_portalFilterSql(string $filter,string $alias=''): string
{
    if($filter==='active')return " AND {$alias}status_courier NOT IN (8,15,21,12,16)";
    if($filter==='delivered')return " AND {$alias}status_courier IN (8,15)";
    if($filter==='ready'){
        static $ready = null;
        if ($ready === null) {
            require_once CDP_ROOT . '/helpers/delivery_service.php';
            $config = dl_config();
            $ids = [];
            foreach (sl_rows('SELECT id, mod_style FROM cdb_styles') as $status) {
                if (dl_ready((object) ['status_courier' => $status->id, 'status_name' => $status->mod_style], $config)) {
                    $ids[] = (int) $status->id;
                }
            }
            $ready = implode(',', $ids ?: [6, 32]);
        }
        return " AND {$alias}status_courier IN ($ready)";
    }
    return '';
}

/**
 * Customer dashboard cards (same look as the staff control panel): parcels, pickup and delivery,
 * bills, pre-alerts, plus the 12-month view, what they ship most and where their parcels are now.
 * Everything is the signed-in customer's own air shipments (cdb_add_order) and sea packages
 * (cdb_customers_packages).
 */
function sl_clientCardsData(int $uid, array $d): array
{
    require_once CDP_ROOT . '/helpers/sl_chart_interactions.php';
    $u = [':u' => $uid];
    $air = "FROM cdb_add_order a WHERE a.sender_id = :u AND a.is_deleted = 0 AND a.status_courier <> 21";
    $sea = "FROM cdb_customers_packages p WHERE p.sender_id = :u AND p.status_courier <> 21";
    $both = fn(string $wa, string $wp) => (int) sl_scalar("SELECT COUNT(*) $air $wa", $u) + (int) sl_scalar("SELECT COUNT(*) $sea $wp", $u);
    $mStart = "DATE_FORMAT(CURDATE(), '%Y-%m-01')";

    // 14-day axis
    $today = new DateTimeImmutable('today');
    $days = [];
    for ($day = $today->modify('-13 days'); $day <= $today; $day = $day->modify('+1 day')) $days[$day->format('Y-m-d')] = 0;
    $dayLabels = array_map(fn($x) => date('D j M', strtotime($x)), array_keys($days));

    // 1. parcels
    $airMonth = (int) sl_scalar("SELECT COUNT(*) $air AND a.order_date >= $mStart", $u);
    $seaMonth = (int) sl_scalar("SELECT COUNT(*) $sea AND p.order_date >= $mStart", $u);
    $lastMonth = $both(" AND a.order_date >= $mStart - INTERVAL 1 MONTH AND a.order_date < $mStart", " AND p.order_date >= $mStart - INTERVAL 1 MONTH AND p.order_date < $mStart");
    $reg = array_values($d['parcelActivity'] ?? $days);
    $cards = [];
    $cards[] = ['tone' => 'blue', 'icon' => 'i-box', 'eyebrow' => 'My parcels this month', 'href' => sl_route('MyParcels'),
        'big' => sl_num($airMonth + $seaMonth), 'lede' => 'registered in ' . date('F') . ' · ' . sl_num($lastMonth) . ' last month',
        'sub' => [['n' => sl_num($airMonth), 'l' => 'Air'], ['n' => sl_num($seaMonth), 'l' => 'Sea'], ['n' => sl_num($d['atWh']), 'l' => 'At warehouse']],
        'bars' => sl_sparkBars($reg, 4, $dayLabels), 'barsL' => '14 days · ' . sl_num(array_sum($reg)) . ' in', 'barsR' => 'avg ' . sl_num(array_sum($reg) / 14, 1) . ' a day'];

    // (pickup and pre-alert cards were dropped: the dashboard shows the locker addresses in their place)

    // 3. bills
    $spentYear = 0.0;
    if ($d['finance']) {
        $months = [];
        for ($i = 11; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0.0;
        foreach (sl_rows("SELECT DATE_FORMAT(a.order_date, '%Y-%m') AS m, COALESCE(SUM(a.total_order), 0) AS v $air AND a.order_date >= $mStart - INTERVAL 11 MONTH GROUP BY DATE_FORMAT(a.order_date, '%Y-%m')", $u) as $r) {
            if (isset($months[$r->m])) $months[$r->m] = (float) $r->v;
        }
        $spentYear = (float) sl_scalar("SELECT COALESCE(SUM(a.total_order), 0) $air AND YEAR(a.order_date) = YEAR(CURDATE())", $u);
        $paidMonth = (float) sl_scalar("SELECT COALESCE(SUM(a.total_order), 0) $air AND a.status_invoice NOT IN (2,23) AND a.order_date >= $mStart", $u);
        $overdue = (int) sl_scalar("SELECT COUNT(*) $air AND a.status_invoice IN (2,23) AND a.total_order > 0 AND a.due_date IS NOT NULL AND a.due_date < CURDATE()", $u);
        $nYear = max(1, (int) sl_scalar("SELECT COUNT(*) $air AND YEAR(a.order_date) = YEAR(CURDATE())", $u));
        $cards[] = ['tone' => 'amber', 'icon' => 'i-card', 'eyebrow' => 'My bills', 'href' => sl_route('MyBills'),
            'alert' => $overdue ? $overdue . ' bill' . ($overdue === 1 ? '' : 's') . ' overdue' : '',
            'big' => $d['dueMoney'], 'lede' => $d['dueN'] ? ($d['dueAlso'] !== '' ? $d['dueAlso'] . ' · ' : '') . $d['dueN'] . ' unpaid bill' . ($d['dueN'] === 1 ? '' : 's') . ($d['dueDate'] ? ' · first due ' . $d['dueDate'] : '') : 'Nothing to pay · thank you',
            'sub' => [['n' => sl_num($d['dueN']), 'l' => 'Unpaid'], ['n' => sl_money($paidMonth), 'l' => 'Paid ' . date('M')], ['n' => sl_money($spentYear), 'l' => 'This year'], ['n' => sl_money($spentYear / $nYear), 'l' => 'Per parcel']],
            'bars' => sl_sparkBars(array_values($months), 4, array_map(fn($k) => date('M Y', strtotime($k . '-01')), array_keys($months))), 'barsL' => 'Billed per month, 12 months', 'barsR' => sl_money(array_sum($months))];
    }

    // 12 months, air and sea
    $mAir = $mSea = [];
    for ($i = 11; $i >= 0; $i--) { $k = date('Y-m', strtotime("first day of -$i month")); $mAir[$k] = 0; $mSea[$k] = 0; }
    foreach (sl_rows("SELECT DATE_FORMAT(a.order_date, '%Y-%m') AS m, COUNT(*) AS n $air AND a.order_date >= $mStart - INTERVAL 11 MONTH GROUP BY DATE_FORMAT(a.order_date, '%Y-%m')", $u) as $r) if (isset($mAir[$r->m])) $mAir[$r->m] = (int) $r->n;
    foreach (sl_rows("SELECT DATE_FORMAT(p.order_date, '%Y-%m') AS m, COUNT(*) AS n $sea AND p.order_date >= $mStart - INTERVAL 11 MONTH GROUP BY DATE_FORMAT(p.order_date, '%Y-%m')", $u) as $r) if (isset($mSea[$r->m])) $mSea[$r->m] = (int) $r->n;
    $weightYear = (float) sl_scalar("SELECT COALESCE(SUM(a.total_weight), 0) $air AND YEAR(a.order_date) = YEAR(CURDATE())", $u)
        + (float) sl_scalar("SELECT COALESCE(SUM(p.total_weight), 0) $sea AND YEAR(p.order_date) = YEAR(CURDATE())", $u);

    // what I ship most (12 months)
    $items = [];
    foreach (sl_rows("SELECT LOWER(TRIM(i.order_item_description)) AS k, MAX(i.order_item_description) AS label, COALESCE(SUM(i.order_item_quantity), 0) AS q
        FROM cdb_add_order_item i INNER JOIN cdb_add_order a ON a.order_id = i.order_id
        WHERE a.sender_id = :u AND a.is_deleted = 0 AND a.order_date >= CURDATE() - INTERVAL 12 MONTH AND TRIM(COALESCE(i.order_item_description, '')) <> ''
        GROUP BY LOWER(TRIM(i.order_item_description)) ORDER BY q DESC LIMIT 6", $u) as $r) {
        $items[] = ['label' => ucfirst(trim((string) $r->label)), 'q' => (float) $r->q];
    }
    // where my parcels are now (not yet delivered)
    $where = [];
    foreach ([['At the warehouse abroad', [1, 2, 4, 10, 13], 'var(--ch-4)'], ['In transit to Ghana', [3, 25], 'var(--ch-2)'], ['Held / at customs', [28, 29, 30], 'var(--red)'],
              ['Ready for pickup', [6, 32], 'var(--green)'], ['Out with a rider', [5, 7], 'var(--ch-5)']] as [$l, $ids, $c]) {
        $in = implode(',', $ids);
        $where[] = ['l' => $l, 'n' => $both(" AND a.status_courier IN ($in)", " AND p.status_courier IN ($in)"), 'c' => $c];
    }
    return [
        'cards' => $cards,
        'year' => ['air' => $mAir, 'sea' => $mSea, 'weight' => $weightYear, 'spent' => $spentYear],
        'items' => $items, 'where' => $where,
    ];
}

/**
 * Insights for one mode of the signed-in customer's parcels: sea packages (cdb_customers_packages) or
 * air shipments (cdb_add_order). Used by the My parcels hub (two cards: sea, then air) and at the top of the
 * customer's SeaPackages / AirShipments lists (views/sl/pages/partials/client_mode_insights.php).
 */
function sl_clientModeInsights(int $uid, string $mode): array
{
    require_once CDP_ROOT . '/helpers/sl_chart_interactions.php';
    require_once __DIR__ . '/ops_common.php';
    $sea = $mode === 'sea';
    $t = $sea ? 'cdb_customers_packages' : 'cdb_add_order';
    $it = $sea ? 'cdb_customers_packages_detail' : 'cdb_add_order_item';
    $w = "FROM $t a WHERE a.sender_id = :u AND a.status_courier <> 21" . ($sea ? '' : ' AND a.is_deleted = 0');
    $u = [':u' => $uid];
    // status groups (same as the dashboard's "Where my parcels are now")
    $groups = [
        'wh' => ['At the warehouse', [1, 2, 4, 10, 13], 'var(--ch-4)', 'i-warehouse'],
        'transit' => [$sea ? 'At sea / in transit' : 'In the air / in transit', [3, 25], 'var(--ch-2)', $sea ? 'i-ship' : 'i-plane'],
        'customs' => ['Held / at customs', [28, 29, 30], 'var(--red)', 'i-shield'],
        'ready' => ['Ready for pickup', [6, 32], 'var(--green)', 'i-key'],
        'rider' => ['Out with a rider', [5, 7], 'var(--ch-5)', 'i-truck'],
    ];
    $byStatus = [];
    foreach (sl_rows("SELECT a.status_courier AS s, COUNT(*) AS n $w GROUP BY a.status_courier", $u) as $r) $byStatus[(int) $r->s] = (int) $r->n;
    $where = [];
    $active = 0;
    foreach ($groups as $k => [$l, $ids, $c, $ic]) {
        $n = 0;
        foreach ($ids as $id) $n += $byStatus[$id] ?? 0;
        $where[$k] = ['l' => $l, 'n' => $n, 'c' => $c, 'ic' => $ic];
        $active += $n;
    }
    $delivered = ($byStatus[8] ?? 0) + ($byStatus[15] ?? 0);
    $total = array_sum($byStatus);
    // last 12 months: parcels and weight
    $months = [];
    for ($i = 11; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = ['n' => 0, 'w' => 0.0];
    foreach (sl_rows("SELECT DATE_FORMAT(a.order_date, '%Y-%m') AS m, COUNT(*) AS n, COALESCE(SUM(a.total_weight), 0) AS w $w AND a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') - INTERVAL 11 MONTH GROUP BY DATE_FORMAT(a.order_date, '%Y-%m')", $u) as $r) {
        if (isset($months[$r->m])) $months[$r->m] = ['n' => (int) $r->n, 'w' => (float) $r->w];
    }
    $n12 = array_sum(array_column($months, 'n'));
    $w12 = array_sum(array_column($months, 'w'));
    $year = sl_row("SELECT COUNT(*) AS n, COALESCE(SUM(a.total_weight), 0) AS w $w AND YEAR(a.order_date) = YEAR(CURDATE())", $u);
    $busy = $n12 ? array_search(max(array_column($months, 'n')), array_column($months, 'n'), true) : false;
    $items = [];
    foreach (sl_rows("SELECT MAX(i.order_item_description) AS label, COALESCE(SUM(i.order_item_quantity), 0) AS q FROM $it i INNER JOIN $t a ON a.order_id = i.order_id
            WHERE a.sender_id = :u AND a.order_date >= CURDATE() - INTERVAL 12 MONTH AND TRIM(COALESCE(i.order_item_description, '')) <> ''" . ($sea ? '' : ' AND a.is_deleted = 0') . "
            GROUP BY LOWER(TRIM(i.order_item_description)) ORDER BY q DESC LIMIT 5", $u) as $r) {
        $items[] = ['l' => ucfirst(trim((string) $r->label)), 'q' => (float) $r->q];
    }
    $last = sl_row("SELECT a.order_id, a.order_prefix, a.order_no, a.order_date, a.status_courier, a.total_weight $w ORDER BY a.order_id DESC LIMIT 1", $u);
    $mk = array_keys($months);
    return [
        'mode' => $sea ? 'sea' : 'air', 'sea' => $sea,
        'title' => $sea ? 'Sea shipments' : 'Air shipments', 'icon' => $sea ? 'i-ship' : 'i-plane',
        'href' => sl_route($sea ? 'SeaPackages' : 'AirShipments'),
        'total' => $total, 'active' => $active, 'delivered' => $delivered,
        'yearN' => (int) ($year->n ?? 0), 'yearW' => (float) ($year->w ?? 0),
        'n12' => $n12, 'w12' => $w12, 'avgW' => $n12 ? $w12 / $n12 : 0.0,
        'busy' => $busy !== false ? date('M Y', strtotime($mk[$busy] . '-01')) : '',
        'where' => $where, 'items' => $items,
        'bars' => sl_sparkBars(array_column($months, 'n'), 4, array_map(fn($k) => date('F Y', strtotime($k . '-01')), $mk)),
        'axis' => array_map(fn($k) => date('M', strtotime($k . '-01')), $mk),
        'last' => $last ? ['id' => $last->order_prefix . $last->order_no, 'date' => sl_date($last->order_date), 'st' => sl_statusLabel($last->status_courier), 'cls' => sl_customerStatus((int) $last->status_courier)['cls'],
            'w' => sl_weight($last->total_weight), 'href' => sl_route($sea ? 'PackageDetail' : 'ShipmentDetail', ['id' => (int) $last->order_id])] : null,
    ];
}
