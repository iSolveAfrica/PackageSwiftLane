<?php
/**
 * Data for the air shipment pages: AirShipments, ShipmentDetail, ShipmentTracking,
 * DeliveryTracking and NewShipment (views/sl/pages/*). Read only; writes live in
 * ajax/sl/shipment_action_ajax.php and the legacy ajax/courier/* endpoints.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
require_once CDP_ROOT . '/helpers/air_journey.php';
require_once CDP_ROOT . '/helpers/track_progress.php';

/** Paid? Legacy rows use status_invoice 1, imported/seeded rows the cdb_styles id 19 (Invoiced, paid). */
function sl_shipPaid($statusInvoice): bool
{
    return in_array((int) $statusInvoice, [1, 19], true);
}

/**
 * Payment pill for an air shipment. New shipments start unpaid (status_invoice 2,
 * see ajax/courier/add_courier_ajax.php), so 0 and 2 read "Unpaid" here; the
 * other states follow sl_payPill (19 counts as paid, see sl_shipPaid).
 */
function sl_shipPayPill($statusInvoice): array
{
    if (sl_shipPaid($statusInvoice)) {
        return ['Paid', 'paid'];
    }
    if (in_array((int) $statusInvoice, [0, 2], true)) {
        return ['Unpaid', 'pending'];
    }
    return sl_payPill($statusInvoice);
}

/** Date and time the shipment pages print: "Nov 21, 2026 · 3:05 PM". */
function sl_shipDateTime($value): string
{
    return sl_date($value, 'M j, Y · g:i A');
}

/**
 * One line from an activity-log "changes" value (JSON or array):
 * "field: old → new · field: value", at most 12 parts. Empty when there is nothing readable.
 */
function sl_activityChanges($raw): string
{
    $c = is_string($raw) ? json_decode($raw, true) : $raw;
    if (!is_array($c)) {
        return '';
    }
    $show = fn($x) => $x === null || $x === '' ? '—' : (is_bool($x) ? ($x ? 'yes' : 'no') : (string) $x);
    $parts = [];
    foreach ($c as $k => $v) {
        if (is_array($v) && count($v) === 2 && array_key_exists(0, $v) && array_key_exists(1, $v) && !is_array($v[0]) && !is_array($v[1])) {
            $parts[] = $k . ': ' . $show($v[0]) . ' → ' . $show($v[1]);
        } elseif (!is_array($v)) {
            $parts[] = $k . ': ' . $show($v);
        }
    }
    return implode(' · ', array_slice($parts, 0, 12));
}

/** Which filter an activity-log row belongs to on the shipment page. */
function sl_activityKind(string $entityType, string $action): string
{
    if ($entityType === 'pickup_code' || strpos($action, 'pickup_code.') === 0) {
        return 'Pickup code';
    }
    return $entityType === 'customer' ? 'Customer' : 'Shipment';
}

/** Carrier tracking numbers for a set of order ids (cdb_package_tracking_number, legacy column fallback). */
function sl_carrierTrackingFor(array $orderIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds))));
    if (!$ids) {
        return [];
    }
    $out = [];
    if (sl_tableExists('cdb_package_tracking_number')) {
        foreach (sl_rows('SELECT order_id, tracking_number, estimated_eta FROM cdb_package_tracking_number WHERE order_id IN (' . implode(',', $ids) . ') ORDER BY id') as $r) {
            $out[(int) $r->order_id] = $r;
        }
    }
    if (sl_columnExists('cdb_add_order', 'tracking_num')) {
        foreach (sl_rows('SELECT order_id, tracking_num FROM cdb_add_order WHERE order_id IN (' . implode(',', $ids) . ') AND tracking_num IS NOT NULL AND tracking_num <> ""') as $r) {
            if (empty($out[(int) $r->order_id]->tracking_number)) {
                $out[(int) $r->order_id] = (object) ['order_id' => $r->order_id, 'tracking_number' => $r->tracking_num, 'estimated_eta' => $out[(int) $r->order_id]->estimated_eta ?? null];
            }
        }
    }
    foreach (sl_postalNos($ids) as $id => $nos) {
        if (!isset($out[$id])) $out[$id] = (object) ['order_id' => $id, 'tracking_number' => $nos[0], 'estimated_eta' => null];
        elseif (in_array(trim((string) $out[$id]->tracking_number), ['', '0'], true)) $out[$id]->tracking_number = $nos[0];
    }
    return $out;
}

/** Recipient display rows (cdb_recipients or cdb_users when recipient_type = user) keyed by order id. */
function sl_recipientsFor(array $orders): array
{
    $users = $recips = [];
    foreach ($orders as $o) {
        $t = $o->recipient_type ?? 'recipient';
        if ($t === 'user') $users[] = (int) $o->receiver_id; else $recips[] = (int) $o->receiver_id;
    }
    $umap = sl_usersById($users);
    $rmap = [];
    $recips = array_values(array_unique(array_filter($recips)));
    if ($recips) {
        foreach (sl_rows('SELECT id, fname, lname, email, phone FROM cdb_recipients WHERE id IN (' . implode(',', $recips) . ')') as $r) {
            $rmap[(int) $r->id] = $r;
        }
    }
    $out = [];
    foreach ($orders as $o) {
        $t = $o->recipient_type ?? 'recipient';
        $out[(int) $o->order_id] = $t === 'user' ? ($umap[(int) $o->receiver_id] ?? null) : ($rmap[(int) $o->receiver_id] ?? null);
    }
    return $out;
}

/** The row actions the legacy list offered, filtered by permission and state. */
function sl_shipmentActions($user, object $o, bool $client): array
{
    $id = (int) $o->order_id;
    $st = (int) $o->status_courier;
    $handed = cdp_isHandedOver($st);
    $acts = [];
    if ($client || $user->cdp_hasPermission('view_shipment_details')) {
        $acts[] = ['href' => sl_route('ShipmentDetail', ['id' => $id]), 'icon' => 'i-eye', 'label' => 'View details', 'cls' => ''];
    }
    if ($client && (int) $o->status_invoice === 2) {
        $acts[] = ['href' => 'add_payment_gateways_courier.php?id_order=' . $id, 'icon' => 'i-dollar', 'label' => 'Pay now', 'cls' => 'pri'];
    }
    if (!$client && (int) $o->status_invoice === 3 && $user->cdp_hasPermission('verify_payments')) {
        $acts[] = ['href' => sl_route('ShipmentDetail', ['id' => $id]) . '#payment', 'icon' => 'i-dollar', 'label' => 'Verify payment', 'cls' => ''];
    }
    if (!$client && (int) $o->order_incomplete === 0 && !(int) $o->is_pickup && $user->cdp_hasPermission('complete_client_shipment')) {
        $acts[] = ['href' => 'courier_accept.php?id=' . $id, 'icon' => 'i-check', 'label' => 'Accept shipment', 'cls' => ''];
    }
    if (!$client && (int) $o->order_incomplete === 1 && !$handed && $user->cdp_hasPermission('edit_shipment')) {
        $acts[] = ['href' => 'courier_edit.php?id=' . $id, 'icon' => 'i-edit', 'label' => 'Edit', 'cls' => ''];
    }
    if (!$client && $st !== 21 && $st !== 12 && $user->cdp_hasPermission('track_shipment')) {
        $acts[] = ['href' => sl_route('ShipmentTracking', ['id' => $id]), 'icon' => 'i-route', 'label' => 'Update status / track', 'cls' => ''];
    }
    if ($user->cdp_hasPermission('print_label')) {
        $acts[] = ['href' => sl_route('Label4x6', ['id' => $id]), 'icon' => 'i-print', 'label' => 'Print label', 'cls' => '', 'blank' => true];
    }
    if ($user->cdp_hasPermission('print_shipment')) {
        $acts[] = ['href' => 'print_inv_ship.php?id=' . $id, 'icon' => 'i-receipt', 'label' => 'Invoice', 'cls' => '', 'blank' => true];
        $acts[] = ['href' => sl_route('ReceiptPaid', ['id' => $id, 'type' => 'air']), 'icon' => 'i-receipt', 'label' => 'Receipt', 'cls' => '', 'blank' => true];
    }
    if (!$client && $st !== 21 && $st !== 12 && !$handed && $user->cdp_hasPermission('assign_drivers')) {
        $acts[] = ['href' => '#', 'icon' => 'i-wheel', 'label' => 'Assign rider', 'cls' => '', 'dialog' => 'driver'];
    }
    if (!$client && $user->cdp_hasPermission('send_email_attachment')) {
        $acts[] = ['href' => sl_route('ComposeMessage', ['order' => $o->order_prefix . $o->order_no, 'user' => (int) $o->sender_id]), 'icon' => 'i-mail', 'label' => 'Send email', 'cls' => ''];
    }
    if (!$client && $user->cdp_hasPermission('deliver_shipment')) {
        $acts[] = ['href' => 'courier_deliver_shipment.php?id=' . $id, 'icon' => 'i-box', 'label' => 'Deliver package', 'cls' => ''];
    }
    if (!$client && $st !== 21 && $st !== 12 && $user->cdp_hasPermission('cancel_shipment')) {
        $acts[] = ['href' => '#', 'icon' => 'i-x', 'label' => 'Cancel shipment', 'cls' => 'danger', 'action' => 'cancel'];
    }
    if (!$client && !(int) $o->is_consolidate && !$handed && $user->cdp_hasPermission('delete_shipment')) {
        $acts[] = ['href' => '#', 'icon' => 'i-trash', 'label' => 'Delete', 'cls' => 'danger', 'action' => 'delete'];
    }
    return $acts;
}

function sl_airShipmentsData($user, $core): array
{
    $client = sl_userIs('client');
    $forExport = ($_GET['export'] ?? '') === 'csv';
    $scope = sl_opsScope('a');
    $base = "FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 14 $scope";
    $month = (int) sl_scalar("SELECT COUNT(*) $base AND a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $all = (int) sl_scalar("SELECT COUNT(*) $base");
    $open = (int) sl_scalar("SELECT COUNT(*) $base AND a.status_courier NOT IN (8,15,16,21,12)");
    $delivered = (int) sl_scalar("SELECT COUNT(*) $base AND a.status_courier IN (8,15)");
    $unpaid = (int) sl_scalar("SELECT COUNT(*) $base AND a.status_invoice IN (2,23) AND a.status_courier <> 21");
    $consol = (int) sl_scalar("SELECT COUNT(*) $base AND a.is_consolidate = 1");
    $customs = (int) sl_scalar("SELECT COUNT(*) $base AND a.status_courier IN (28,29,30)");
    $noCarrier = sl_tableExists('cdb_package_tracking_number') ? (int) sl_scalar("SELECT COUNT(*) $base AND a.status_courier NOT IN (8,15,21,12) AND COALESCE(NULLIF(TRIM(a.tracking_purchase), '0'), '') = '' AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number p WHERE p.order_id = a.order_id AND p.tracking_number <> '')") : 0;
    $d = [
        'month' => $month, 'all' => $all,
        'metrics' => [
            ['label' => 'Open / in progress', 'v' => $open, 'cls' => 'y'],
            ['label' => 'Delivered', 'v' => $delivered, 'cls' => ''],
            ['label' => 'Awaiting payment', 'v' => $unpaid, 'cls' => 'r'],
            ['label' => 'In consolidations', 'v' => $consol, 'cls' => 'v'],
        ],
        'attention' => $customs + $unpaid + $noCarrier, 'customs' => $customs, 'unpaid' => $unpaid, 'noCarrier' => $noCarrier,
        'client' => $client,
    ];
    if ($client && !$forExport) { // the customer's own insights + the sea | air switch
        require_once __DIR__ . '/portal.php';
        $d['mi'] = sl_clientModeInsights((int) $_SESSION['userid'], 'air');
        $d['miOther'] = $user->cdp_hasPermission('view_package_list') ? sl_clientModeInsights((int) $_SESSION['userid'], 'sea') : null;
    }
    if (!$client && !$forExport) {
        $d['ins'] = sl_shipmentInsightsData((string) ($_GET['ins'] ?? '12m'));
        require_once CDP_ROOT . '/helpers/ai_assistant.php';
        $d['aiOn'] = function_exists('cdp_aiCanUse') && cdp_aiCanUse($user) && cdp_aiConfigured();
    }

    // list
    $q = trim((string) ($_GET['q'] ?? ''));
    $status = (int) ($_GET['status'] ?? 0);
    $driver = (int) ($_GET['driver'] ?? 0);
    $period = (string) ($_GET['period'] ?? 'all');
    $filter = (string) ($_GET['filter'] ?? 'all');
    $goods = in_array($_GET['goods'] ?? '', ['dg', 'normal'], true) ? (string) $_GET['goods'] : ''; // dangerous goods, non-dangerous goods, or both
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $per = in_array((int) ($_GET['per'] ?? 25), [25, 50, 100], true) ? (int) ($_GET['per'] ?? 25) : 25;
    if ($forExport) $per = 1000; // views/sl/export/shipments_csv.php walks through these batches
    $where = "a.is_deleted = 0 AND a.status_courier <> 14 $scope";
    if ($goods !== '') $where .= ' AND COALESCE(a.is_dangerous_good, 0) = ' . ($goods === 'dg' ? 1 : 0);
    $binds = [];
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where .= " AND (CONCAT(a.order_prefix, a.order_no) LIKE :q1 OR a.order_no LIKE :q2"
            . " OR a.sender_id IN (SELECT id FROM cdb_users WHERE CONCAT(fname,' ',lname) LIKE :q3 OR locker LIKE :q4 OR email LIKE :q5)"
            . " OR a.receiver_id IN (SELECT id FROM cdb_recipients WHERE CONCAT(fname,' ',lname) LIKE :q6) OR a.tracking_purchase LIKE :q8"
            . " OR " . sl_shipmentCarrierLikeSql('a', 'q7') . ')';
        foreach ([1, 2, 3, 4, 5, 6, 8] as $i) $binds[":q$i"] = $like;
        if (sl_tableExists('cdb_package_tracking_number') || sl_columnExists('cdb_add_order', 'tracking_num')) $binds[':q7'] = $like;
    }
    if ($status > 0) {
        $where .= ' AND ' . cdp_effectiveStatusSql('a') . ' = ' . $status;
    }
    if ($driver > 0) {
        $where .= ' AND a.driver_id = ' . $driver;
    }
    switch ($period) {
        case 'today': $where .= ' AND a.order_date = CURDATE()'; break;
        case '7d': $where .= ' AND a.order_date >= CURDATE() - INTERVAL 7 DAY'; break;
        case '30d': $where .= ' AND a.order_date >= CURDATE() - INTERVAL 30 DAY'; break;
    }
    switch ($filter) {
        case 'open': $where .= ' AND a.status_courier NOT IN (8,15,16,21,12)'; break;
        case 'delivered': $where .= ' AND a.status_courier IN (8,15)'; break;
        case 'unpaid': $where .= ' AND a.status_invoice IN (2,23) AND a.status_courier <> 21'; break;
        case 'consol': $where .= ' AND a.is_consolidate = 1'; break;
        case 'pickup': $where .= ' AND a.is_pickup = 1'; break;
        case 'customs': $where .= ' AND a.status_courier IN (28,29,30)'; break;
        case 'warehouse': $where .= ' AND a.status_courier IN (1,2,4,10)'; break; // same groups as sl_opsModesData() (control tower pipeline)
        case 'transit': $where .= ' AND a.status_courier IN (3,5,7,13,28,29,30)'; break;
        case 'ready': $where .= ' AND a.status_courier IN (6,32)'; break;
        case 'nocarrier': if (sl_tableExists('cdb_package_tracking_number')) $where .= " AND a.status_courier NOT IN (8,15,21,12) AND COALESCE(NULLIF(TRIM(a.tracking_purchase), '0'), '') = '' AND NOT EXISTS (SELECT 1 FROM cdb_package_tracking_number p WHERE p.order_id = a.order_id AND p.tracking_number <> '')"; break;
    }
    $count = (int) sl_scalar("SELECT COUNT(*) FROM cdb_add_order a WHERE $where", $binds);
    $rows = sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.tracking_purchase, a.order_date, a.order_datetime, a.order_deli_time, a.sender_id, a.receiver_id, a.recipient_type, a.status_courier, a.status_invoice, a.total_order, a.total_weight, a.driver_id, a.is_pickup, a.is_consolidate, a.order_incomplete, a.is_dangerous_good, a.agency, a.order_pay_mode, a.order_payment_method
        FROM cdb_add_order a WHERE $where ORDER BY a.order_id DESC LIMIT " . (($page - 1) * $per) . ", $per", $binds);
    $senders = sl_usersById(array_map(fn($r) => $r->sender_id, $rows));
    $recips = sl_recipientsFor($rows);
    $carriers = sl_carrierTrackingFor(array_map(fn($r) => $r->order_id, $rows));
    $origNos = sl_postalNos(array_map(fn($r) => $r->order_id, $rows)); // the shop/courier numbers the package came in with (FedEx, UPS, Amazon ...)
    $tracks = [];
    foreach ($rows as $r) $tracks[] = $r->order_prefix . $r->order_no;
    $addr = [];
    if ($tracks) {
        $in = implode(',', array_map(fn($t) => "'" . str_replace("'", "''", $t) . "'", $tracks));
        foreach (sl_rows("SELECT order_track, sender_country, sender_city, recipient_country, recipient_city FROM cdb_address_shipments WHERE order_track IN ($in)") as $a) {
            $addr[$a->order_track] = $addr[$a->order_track] ?? $a;
        }
    }
    $pay = [];
    foreach (sl_rows('SELECT id, label FROM cdb_payment_methods') as $p) $pay[(int) $p->id] = $p->label;
    $statusMap = sl_statusMap();
    cdp_prefetchConsolidations(array_map(fn($r) => $r->order_no, $rows));
    $eta = [];
    if ($forExport && $rows && sl_tableExists('cdb_package_tracking_number')) { // same choice of row as cdp_getPackageTracking(): the best one is read last
        foreach (sl_rows("SELECT order_id, estimated_eta FROM cdb_package_tracking_number WHERE order_id IN (" . implode(',', array_map(fn($r) => (int) $r->order_id, $rows)) . ") ORDER BY (COALESCE(TRIM(tracking_number), '') = '') DESC, id") as $e) $eta[(int) $e->order_id] = $e->estimated_eta;
    }
    $list = [];
    foreach ($rows as $r) {
        $track = $r->order_prefix . $r->order_no;
        $eff = sl_shownEff($r->order_no, $r->status_courier, $r->is_consolidate);
        $s = $senders[(int) $r->sender_id] ?? null;
        $rc = $recips[(int) $r->order_id] ?? null;
        $a = $addr[$track] ?? null;
        $dest = $a ? trim(($r->recipient_type === 'user' ? $a->sender_city : $a->recipient_city) . ', ' . ($r->recipient_type === 'user' ? $a->sender_country : $a->recipient_country), ', ') : '—';
        [$payLabel, $payCls] = sl_shipPayPill($r->status_invoice);
        $badges = [];
        if ((int) $r->is_pickup) $badges[] = 'Pick-up';
        if ($eff->in_consolidation) $badges[] = 'Consolidated ' . $eff->consolidate_code;
        if ((int) $r->is_dangerous_good) $badges[] = 'Dangerous goods';
        if ((int) $r->order_incomplete === 0 && !(int) $r->is_pickup) $badges[] = $client ? 'Awaiting acceptance' : 'Customer booking';
        $list[] = [
            'id' => (int) $r->order_id, 'track' => $track, 'carrier' => $carriers[(int) $r->order_id]->tracking_number ?? '', 'orig' => implode(', ', $origNos[(int) $r->order_id] ?? []), 'date' => sl_date($r->order_datetime ?? null) ?: sl_date($r->order_date), 'time' => sl_date($r->order_datetime ?? null, 'g:i A'),
            // ETA is no longer a column; only the CSV export still carries it.
            'eta' => !$forExport ? '' : (($con = cdp_getConsolidationOf($r->order_no)) ? cdp_getConsolidationEta($con) : cdp_etaOrDelivery($eta[(int) $r->order_id] ?? null, $r->order_deli_time ?? null)),
            'sender' => sl_userName($s), 'from' => $s->locker ?? '', 'sender_id' => (int) $r->sender_id,
            'name' => $rc ? trim(($rc->fname ?? '') . ' ' . ($rc->lname ?? '')) : sl_userName($s) . ' (self)', 'ini' => sl_initials($rc ? ($rc->fname . ' ' . $rc->lname) : sl_userName($s)),
            'dest' => $dest, 'kg' => (float) $r->total_weight > 0 ? sl_weight($r->total_weight) : '—', 'total' => (float) $r->total_order > 0 ? sl_money($r->total_order) : 'No price yet',
            'pay' => $payLabel, 'payCls' => $payCls, 'payMethod' => $pay[(int) $r->order_payment_method] ?? '',
            'st' => str_replace('_', ' ', $eff->mod_style ?: ($statusMap[(int) $r->status_courier]->mod_style ?? '—')), 'stCls' => sl_statusClass($eff->status_id), 'stColor' => $eff->color, 'stId' => (int) $eff->status_id,
            'badges' => $badges, 'dg' => (int) $r->is_dangerous_good === 1, 'selectable' => !cdp_isHandedOver($r->status_courier) && (int) $r->status_courier !== 21,
            'driver_id' => (int) $r->driver_id, 'stId' => (int) $eff->status_id, 'day' => (string) $r->order_date,
            'acts' => $forExport ? [] : sl_shipmentActions($user, $r, $client),
        ];
    }
    $d['rows'] = $list;
    $d['count'] = $count; $d['page'] = $page; $d['per'] = $per; $d['q'] = $q; $d['status'] = $status; $d['driver'] = $driver; $d['period'] = $period; $d['filter'] = $filter; $d['goods'] = $goods;
    $d['goodsTabs'] = ['' => 'All goods', 'dg' => 'Dangerous', 'normal' => 'Non-dangerous'];
    $d['statuses'] = sl_rows('SELECT id, mod_style FROM cdb_styles ORDER BY mod_style');
    $d['drivers'] = $client ? [] : sl_rows('SELECT id, fname, lname FROM cdb_users WHERE userlevel = 3 AND active = 1 ORDER BY fname');
    $d['filters'] = [['f' => 'all', 'label' => 'All'], ['f' => 'open', 'label' => 'Open'], ['f' => 'delivered', 'label' => 'Delivered'], ['f' => 'unpaid', 'label' => 'Unpaid'], ['f' => 'consol', 'label' => 'Consolidated'], ['f' => 'pickup', 'label' => 'Pick-ups']];
    if (!cdp_financeEnabled()) $d['filters'] = array_values(array_filter($d['filters'], fn($f) => $f['f'] !== 'unpaid')); // no bills when finance is switched off
    $d['canSelect'] = !$client && $user->cdp_hasPermission('select_multiple_courier');
    $d['canAssign'] = !$client && $user->cdp_hasPermission('assign_drivers');
    $d['canStatus'] = !$client && $user->cdp_hasPermission('track_shipment');
    $d['canLabel'] = $user->cdp_hasPermission('print_label');
    $d['canAdd'] = $client ? $user->cdp_hasPermission('courier_add_client') : $user->cdp_hasPermission('add_shipment');
    $d['canImport'] = !$client && $user->cdp_hasPermission('add_multiple_shipments');
    $d['canExport'] = sl_userIs('admin') || sl_userIs('superadmin');
    return $d;
}

/** One shipment with everything the detail, tracking and label pages need; null when missing or out of scope. */
function sl_shipmentLoad(int $id): ?array
{
    $o = sl_row('SELECT * FROM cdb_add_order WHERE order_id = :id AND is_deleted = 0', [':id' => $id]);
    if (!$o || !sl_opsInScope($o)) {
        return null;
    }
    $track = $o->order_prefix . $o->order_no;
    $sender = sl_row('SELECT id, fname, lname, email, phone, locker, avatar FROM cdb_users WHERE id = :id', [':id' => (int) $o->sender_id]);
    $rtype = $o->recipient_type ?? 'recipient';
    $recip = $rtype === 'user'
        ? sl_row('SELECT id, fname, lname, email, phone, locker FROM cdb_users WHERE id = :id', [':id' => (int) $o->receiver_id])
        : sl_row('SELECT id, fname, lname, email, phone FROM cdb_recipients WHERE id = :id', [':id' => (int) $o->receiver_id]);
    if (!$recip) {
        // Imported / legacy rows without a recipient ship to the sender's own address.
        $recip = $sender;
        $rtype = 'user';
    }
    $addr = sl_row('SELECT * FROM cdb_address_shipments WHERE order_track = :t', [':t' => $track]);
    $items = sl_rows('SELECT * FROM cdb_add_order_item WHERE order_id = :id', [':id' => $id]);
    $events = sl_rows('SELECT t.*, s.mod_style, s.color, o.name_off FROM cdb_courier_track t LEFT JOIN cdb_styles s ON s.id = t.status_courier LEFT JOIN cdb_offices o ON o.id = t.office_id WHERE t.order_track = :t ORDER BY t.t_date ASC, t.id ASC', [':t' => $track]);
    $carrier = sl_carrierTrackingFor([$id])[$id] ?? null;
    $eff = sl_shownEff($o->order_no, $o->status_courier, $o->is_consolidate);
    $driver = (int) $o->driver_id > 0 ? sl_row('SELECT id, fname, lname, phone, vehiclecode, enrollment, avatar FROM cdb_users WHERE id = :id', [':id' => (int) $o->driver_id]) : null;
    $files = sl_rows('SELECT id, url, name, date_file, file_type FROM cdb_order_files WHERE order_id = :id AND is_consolidate = 0 ORDER BY id DESC', [':id' => $id]);
    $courier = sl_row('SELECT name_com FROM cdb_courier_com WHERE id = :id', [':id' => (int) $o->order_courier]);
    $deli = sl_row('SELECT delitime FROM cdb_delivery_time WHERE id = :id', [':id' => (int) $o->order_deli_time]);
    $payLabel = sl_row('SELECT label FROM cdb_payment_methods WHERE id = :id', [':id' => (int) $o->order_payment_method]);
    $payMode = sl_row('SELECT name_pay FROM cdb_met_payment WHERE id = :id', [':id' => (int) $o->order_pay_mode]);
    $office = sl_row('SELECT name_off, city FROM cdb_offices WHERE id = :id', [':id' => (int) $o->origin_off]);
    $charge = sl_row('SELECT * FROM cdb_charges_order WHERE order_id = :id ORDER BY id_charge DESC', [':id' => $id]);
    $gateway = sl_row('SELECT * FROM cdb_payments_gateway WHERE order_track = :t ORDER BY id DESC', [':t' => $track]);
    $eta = cdp_getEffectiveEta($id, $o->order_no, $o->order_deli_time, $o->is_consolidate);
    return compact('o', 'track', 'sender', 'recip', 'rtype', 'addr', 'items', 'events', 'carrier', 'eff', 'driver', 'files', 'courier', 'deli', 'payLabel', 'payMode', 'office', 'charge', 'gateway', 'eta');
}

/** Which of the 10 summary steps (helpers/air_journey.php cdp_summarySteps) a status belongs to. */
function sl_shipmentStep(int $statusId, string $statusName): int
{
    require_once CDP_ROOT . '/helpers/air_journey.php';
    return cdp_summaryStep($statusId, $statusName);
}

/**
 * The shipment's current step. A hold, cancel or reject does not move the shipment: it stays on the
 * step of the last real status in its history (Registered when there is none).
 */
function sl_shipmentStepNow(int $statusId, string $statusName, array $events): int
{
    require_once CDP_ROOT . '/helpers/air_journey.php';
    if (!cdp_summaryIsPause($statusId, $statusName)) return cdp_summaryStep($statusId, $statusName);
    foreach (array_reverse($events) as $e) {
        $n = str_replace('_', ' ', (string) ($e->mod_style ?? ''));
        if ((int) $e->status_courier > 0 && !cdp_summaryIsPause((int) $e->status_courier, $n)) return cdp_summaryStep((int) $e->status_courier, $n);
    }
    return 1;
}

/**
 * A country, stored as a cdb_countries id, a 2/3-letter code or a name, as
 * ['iso' => 'gh', 'name' => 'Ghana'], or null when it can't be resolved.
 */
function sl_countryInfo($value): ?array
{
    static $cache = [];
    $v = trim((string) $value);
    if ($v === '' || $v === '0') {
        return null;
    }
    $key = strtolower($v);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $alias = ['usa' => 'US', 'u.s.' => 'US', 'u.s.a.' => 'US', 'united states of america' => 'US', 'america' => 'US', 'uk' => 'GB', 'great britain' => 'GB', 'england' => 'GB'];
    $row = null;
    if (ctype_digit($v)) {
        $row = sl_row('SELECT name, iso2, iso3 FROM cdb_countries WHERE id = :v', [':v' => (int) $v]);
    } elseif (isset($alias[$key])) {
        $v = $alias[$key];
        $row = sl_row('SELECT name, iso2, iso3 FROM cdb_countries WHERE iso2 = :v', [':v' => $v]);
    } elseif (strlen($v) === 2) {
        $row = sl_row('SELECT name, iso2, iso3 FROM cdb_countries WHERE iso2 = :v', [':v' => strtoupper($v)]);
    } elseif (strlen($v) === 3) {
        $row = sl_row('SELECT name, iso2, iso3 FROM cdb_countries WHERE iso3 = :v', [':v' => strtoupper($v)]);
    }
    if (!$row) {
        $row = sl_row('SELECT name, iso2, iso3 FROM cdb_countries WHERE name = :v', [':v' => $v]);
    }
    if (!$row && strlen($v) === 2) {
        // iso2 is often empty in cdb_countries: find the row through its iso3.
        require_once CDP_ROOT . '/helpers/country_iso.php';
        foreach (sl_rows('SELECT name, iso2, iso3 FROM cdb_countries WHERE iso3 IS NOT NULL') as $r) {
            if (cdp_iso3to2((string) $r->iso3) === strtoupper($v)) { $row = $r; break; }
        }
    }
    $iso = '';
    if ($row) {
        $iso = strtolower((string) $row->iso2);
        if ($iso === '' && (string) $row->iso3 !== '') {
            require_once CDP_ROOT . '/helpers/country_iso.php';
            $iso = strtolower(cdp_iso3to2((string) $row->iso3));
        }
    } elseif (isset($alias[$key])) {
        $iso = strtolower($alias[$key]);
    }
    $name = $row ? (string) $row->name : ($iso === 'us' ? 'United States' : '');
    return $cache[$key] = preg_match('/^[a-z]{2}$/', $iso) ? ['iso' => $iso, 'name' => $name] : null;
}

/** The country of an office: the branch set up for it (Staff ops → Branches), else a US "ST 12345" city. */
function sl_officeCountry(int $officeId, string $city = ''): ?array
{
    if ($officeId > 0) {
        $b = sl_row('SELECT c.iso2, c.name FROM cdb_staff_branches b JOIN cdb_staff_countries c ON c.id = b.country_id WHERE b.office_id = :o AND b.active = 1 ORDER BY b.id', [':o' => $officeId]);
        if ($b && ($c = sl_countryInfo($b->iso2 ?: $b->name))) {
            return $c;
        }
    }
    if (preg_match('/\b[A-Z]{2}\s+\d{5}(-\d{4})?\b/', $city)) {
        return sl_countryInfo('US');
    }
    return null;
}

/**
 * Origin and destination countries for the route header. Origin: the sender's
 * address, the origin office's branch, else the company country. Destination: the
 * recipient's address, their saved address, else CDP_DEFAULT_DEST_COUNTRY (Ghana).
 */
function sl_shipmentRouteCountries(array $s): array
{
    $o = $s['o'];
    $toUser = $s['rtype'] === 'user';
    $from = $s['addr'] ? sl_countryInfo($s['addr']->sender_country) : null;
    $from = $from ?: sl_officeCountry((int) $o->origin_off, (string) ($s['office']->city ?? ''));
    $from = $from ?: sl_countryInfo(sl_scalar('SELECT c_country FROM cdb_settings', [], ''));
    $to = $s['addr'] ? sl_countryInfo($toUser ? $s['addr']->sender_country : $s['addr']->recipient_country) : null;
    if (!$to && !$toUser && (int) $o->receiver_address_id > 0) {
        $to = sl_countryInfo(sl_scalar('SELECT country FROM cdb_recipients_addresses WHERE id_addresses = :id', [':id' => (int) $o->receiver_address_id], ''));
    }
    $assumed = false;
    if (!$to) {
        $to = sl_countryInfo(defined('CDP_DEFAULT_DEST_COUNTRY') ? CDP_DEFAULT_DEST_COUNTRY : 'GH');
        $assumed = (bool) $to;
    }
    return ['from' => $from, 'to' => $to, 'toAssumed' => $assumed];
}

function sl_shipmentDetailData($user, $core, int $id): array
{
    $s = sl_shipmentLoad($id);
    if (!$s) {
        return ['missing' => true];
    }
    $o = $s['o'];
    $client = sl_userIs('client');
    $statusName = str_replace('_', ' ', $s['eff']->mod_style);
    $step = sl_shipmentStepNow((int) $s['eff']->status_id, $statusName, $s['events']);
    $from = $s['addr'] ? trim($s['addr']->sender_city . ', ' . $s['addr']->sender_country, ', ') : ($s['office']->city ?? '');
    $to = $s['addr'] ? trim(($s['rtype'] === 'user' ? $s['addr']->sender_city : $s['addr']->recipient_city) . ', ' . ($s['rtype'] === 'user' ? $s['addr']->sender_country : $s['addr']->recipient_country), ', ') : '';
    // Countries saved as a cdb_countries id read as their name.
    $route = sl_shipmentRouteCountries($s);
    $from = preg_replace('/(^|,\s*)\d+$/', '$1' . addcslashes($route['from']['name'] ?? '', '\\$'), $from);
    $to = preg_replace('/(^|,\s*)\d+$/', '$1' . addcslashes($route['to']['name'] ?? '', '\\$'), $to);
    $from = trim($from, ', ');
    $to = trim($to, ', ');
    $items = [];
    $kg = 0;
    foreach ($s['items'] as $it) {
        $kg += (float) $it->order_item_weight * max(1, (float) $it->order_item_quantity);
        $items[] = ['qty' => (float) $it->order_item_quantity == (int) $it->order_item_quantity ? (int) $it->order_item_quantity : (float) $it->order_item_quantity, 'desc' => $it->order_item_description, 'kg' => (float) $it->order_item_weight > 0 ? sl_weight($it->order_item_weight, 2) : '—', 'custom' => (float) ($it->custom_price ?? 0) > 0 ? sl_money($it->custom_price) : '—', 'val' => sl_money($it->order_item_declared_value)];
    }
    $events = [];
    $rev = array_reverse($s['events']);
    foreach ($rev as $i => $e) {
        $events[] = ['cls' => $i === 0 ? 'now' : 'done', 'ic' => $i === 0 ? 'i-pin' : 'i-check', 't' => str_replace('_', ' ', $e->mod_style ?: 'Update'), 's' => sl_shipDateTime($e->t_date) . ($e->name_off ? ' · ' . $e->name_off : '') . ($e->comments ? ' · ' . $e->comments : '')];
    }
    [$payLabel, $payCls] = sl_shipPayPill($o->status_invoice);
    $d = [
        'id' => $id, 'track' => $s['track'], 'status' => $statusName, 'statusId' => (int) $s['eff']->status_id, 'stCls' => sl_statusClass($s['eff']->status_id), 'stColor' => $s['eff']->color,
        'mode' => cdp_isSeaCategory($o->order_item_category) ? 'Sea' : 'Air', 'carrier' => $s['courier']->name_com ?? '', 'carrierId' => $s['courier'] ? (int) $o->order_courier : 0, 'carrierNo' => $s['carrier']->tracking_number ?? '', 'postal' => implode(', ', sl_postalNos([$id])[$id] ?? []),
        'recipient' => $s['recip'] ? trim($s['recip']->fname . ' ' . $s['recip']->lname) : '—', 'from' => $from ?: '—', 'to' => $to ?: '—', 'route' => $route,
        'eta' => $s['eta'] !== 'N/A' && $s['eta'] !== '' ? (strtotime($s['eta']) ? sl_date($s['eta']) : $s['eta']) : 'Not set',
        'step' => $step, 'steps' => array_column(cdp_summarySteps(cdp_isSeaCategory($o->order_item_category) ? 'sea' : 'air'), 0),
        'items' => $items, 'kg' => (float) $o->total_weight > 0 ? sl_weight($o->total_weight) : sl_weight($kg),
        'sender' => ['name' => sl_userName($s['sender']), 'ini' => sl_initials(sl_userName($s['sender'])), 'mail' => $s['sender']->email ?? '', 'phone' => $s['sender']->phone ?? '—', 'locker' => $s['sender']->locker ?? '', 'id' => (int) $o->sender_id, 'addr' => $s['addr'] ? trim(implode(', ', array_filter([$s['addr']->sender_address, $s['addr']->sender_city, $s['addr']->sender_state])), ', ') : '—'],
        'recip' => ['name' => $s['recip'] ? trim($s['recip']->fname . ' ' . $s['recip']->lname) : '—', 'ini' => sl_initials($s['recip'] ? $s['recip']->fname . ' ' . $s['recip']->lname : '?'), 'mail' => $s['recip']->email ?? '', 'phone' => $s['recip']->phone ?? '—', 'addr' => $s['addr'] ? trim(implode(', ', array_filter($s['rtype'] === 'user' ? [$s['addr']->sender_address, $s['addr']->sender_city, $s['addr']->sender_state] : [$s['addr']->recipient_address, $s['addr']->recipient_city, $s['addr']->recipient_state])), ', ') : '—'],
        // Staff only: customers never see the code card or the activity panel.
        'pickup' => $client ? ['assigned' => false] : sl_pickupInfo($id),
        'activity' => $client ? ['rows' => [], 'counts' => []] : sl_shipmentActivity($id, (string) $s['track'], (int) $o->sender_id),
        'files' => array_map(fn($f) => ['name' => $f->name, 'url' => $f->url, 'img' => in_array(strtolower((string) $f->file_type), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)], $s['files']),
        'total' => sl_moneyDue($o->total_order), 'pay' => $payLabel, 'payCls' => $payCls, 'payMethod' => $s['payMode']->name_pay ?? ($s['payLabel']->label ?? '—'), 'terms' => $s['payLabel']->label ?? '',
        'payRef' => $s['gateway']->payment_transaction ?? ($s['charge']->number_reference ?? '—'), 'paidOn' => $o->payment_date ? sl_date($o->payment_date) : ($s['charge'] ? sl_date($s['charge']->charge_date) : '—'), 'due' => $o->due_date ? sl_date($o->due_date) : '—',
        'events' => $events, 'eventCount' => count($events),
        'driver' => $s['driver'] ? ['name' => sl_userName($s['driver']), 'ini' => sl_initials(sl_userName($s['driver'])), 'veh' => trim(($s['driver']->vehiclecode ?? '') . ' ' . ($s['driver']->enrollment ?? '')) ?: 'No vehicle on file', 'phone' => $s['driver']->phone ?? '', 'id' => (int) $s['driver']->id] : null,
        'notes' => (string) ($o->notes ?: ($o->courier_notes ?? '')), 'dangerous' => (int) ($o->is_dangerous_good ?? 0) === 1, 'dgTags' => (int) ($o->is_dangerous_good ?? 0) === 1 ? (string) ($o->dg_tags ?? '') : '',
        'consol' => $s['eff']->in_consolidation ? ['code' => $s['eff']->consolidate_code, 'id' => $s['eff']->consolidate_id] : null,
        'pickupCode' => sl_pickupCodeInfo('air', [$id]),
        'client' => $client,
        'canTrack' => !$client && $user->cdp_hasPermission('track_shipment') && !in_array((int) $o->status_courier, [21, 12], true),
        'canEdit' => !$client && (int) $o->order_incomplete === 1 && !cdp_isHandedOver($o->status_courier) && $user->cdp_hasPermission('edit_shipment'),
        'canLabel' => $user->cdp_hasPermission('print_label'), 'canPrint' => $user->cdp_hasPermission('print_shipment'),
        'canVerify' => !$client && (int) $o->status_invoice === 3 && $user->cdp_hasPermission('verify_payments'),
        'canPay' => $client && (int) $o->status_invoice === 2,
        'canClear' => !$client && !cdp_fsIsCleared($o->fs_cleared_for_delivery ?? 0) && !cdp_isHandedOver($o->status_courier) && !in_array((int) $o->status_courier, [12, 21], true) && $user->cdp_hasPermission('fs_clear_delivery'),
        'canAssign' => !$client && $user->cdp_hasPermission('assign_drivers'),
        'statuses' => $client ? [] : sl_rows('SELECT id, mod_style FROM cdb_styles ORDER BY mod_style'),
        'offices' => $client ? [] : sl_rows('SELECT id, name_off FROM cdb_offices ORDER BY name_off'),
        'countries' => $client ? [] : sl_rows('SELECT id, name FROM cdb_countries ORDER BY name'),
        'drivers' => $client ? [] : sl_rows('SELECT id, fname, lname FROM cdb_users WHERE userlevel = 3 AND active = 1 ORDER BY fname'),
        'office' => (int) $o->origin_off, 'shownId' => (int) $s['eff']->status_id, 'inherits' => !empty($s['eff']->inherits), 'charge' => (float) $o->total_order, 'statusId' => $client ? (int) $s['eff']->status_id : (int) $o->status_courier, // staff: its own, for the status form
        'publicUrl' => 'track.php?order_track=' . rawurlencode($s['track']),
    ];
    return $d + sl_shipmentDetailCharts($s, $step);
}

/**
 * Charts on the shipment view: time spent in each of the 5 journey steps (from the tracking events),
 * days on the way against recent deliveries of the same mode, the charges split, item weight shares,
 * the sender's last 12 months, plus the tracking barcode and QR.
 */
function sl_shipmentDetailCharts(array $s, int $step): array
{
    global $core;
    require_once CDP_ROOT . '/views/sl/data/labels.php';
    $o = $s['o'];
    $now = time();
    $start = strtotime((string) ($o->order_datetime ?: $o->order_date)) ?: $now;
    $done = cdp_isHandedOver($o->status_courier);
    // time in each step: from each event to the next one (the last one runs until now, unless delivered)
    $stage = array_fill(1, 10, 0);
    $ev = array_values(array_filter($s['events'], fn($e) => strtotime((string) $e->t_date)));
    $marks = [];
    $prevT = $start;
    $prevStep = 1;
    foreach ($ev as $e) {
        $t = max($start, strtotime((string) $e->t_date));
        $en = str_replace('_', ' ', (string) ($e->mod_style ?? ''));
        $st = cdp_summaryIsPause((int) $e->status_courier, $en) ? $prevStep : sl_shipmentStep((int) $e->status_courier, $en); // a hold keeps the step
        $stage[$prevStep] += max(0, $t - $prevT);
        $marks[] = ['t' => $t, 'label' => str_replace('_', ' ', (string) ($e->mod_style ?: 'Update')), 'when' => sl_date($e->t_date, 'M j, H:i'), 'step' => $st];
        $prevT = $t;
        $prevStep = $st;
    }
    $endT = $done ? $prevT : $now;
    if (!$done) $stage[$prevStep] += max(0, $now - $prevT);
    $span = max(1, $endT - $start);
    $days = round(($endT - $start) / 86400, 1);
    // stage dates: first time each step was reached
    $reached = [1 => $start];
    foreach ($marks as $m) if (!isset($reached[$m['step']])) $reached[$m['step']] = $m['t'];
    // usual days for the same mode (delivered in the last 6 months)
    $lane = sl_row("SELECT AVG(x.d) AS avg, COUNT(*) AS n FROM (SELECT DATEDIFF(MIN(t.t_date), a.order_date) AS d FROM cdb_add_order a
        INNER JOIN cdb_courier_track t ON t.order_id = a.order_id AND t.status_courier IN (8,15)
        WHERE a.is_deleted = 0 AND a.order_item_category = :c AND a.order_date >= CURDATE() - INTERVAL 6 MONTH AND a.order_id <> :id
        GROUP BY a.order_id ORDER BY a.order_id DESC LIMIT 300) x WHERE x.d >= 0", [':c' => (int) $o->order_item_category, ':id' => (int) $o->order_id]);
    // charges
    $charges = [];
    if ((float) $o->sub_total != 0) $charges[] = ['l' => 'Freight', 'v' => (float) $o->sub_total];
    foreach ([['total_tax_insurance', 'Insurance'], ['total_tax_custom_tariffis', 'Customs tariff'], ['total_tax', 'Tax'], ['total_declared_value', 'Declared value fee'], ['total_fixed_value', 'Handling'], ['total_reexp', 'Re-shipping']] as [$col, $lab]) {
        if (isset($o->$col) && (float) $o->$col > 0) $charges[] = ['l' => $lab, 'v' => (float) $o->$col];
    }
    $discount = (float) ($o->total_tax_discount ?? 0);
    // item weight shares
    $iw = [];
    foreach ($s['items'] as $it) $iw[] = (float) $it->order_item_weight * max(1, (float) $it->order_item_quantity);
    $iwTotal = array_sum($iw);
    // the sender's last 12 months
    $months = [];
    for ($i = 11; $i >= 0; $i--) $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
    foreach (sl_rows("SELECT DATE_FORMAT(order_date, '%Y-%m') AS m, COUNT(*) AS n FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= DATE_FORMAT(CURDATE() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY DATE_FORMAT(order_date, '%Y-%m')", [':u' => (int) $o->sender_id]) as $r) {
        if (isset($months[$r->m])) $months[$r->m] = (int) $r->n;
    }
    $senderAll = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0', [':u' => (int) $o->sender_id]);
    $senderNo = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_id <= :id', [':u' => (int) $o->sender_id, ':id' => (int) $o->order_id]);
    $pieces = (int) array_sum(array_map(fn($it) => max(1, (int) $it->order_item_quantity), $s['items']));
    $declared = array_sum(array_map(fn($it) => (float) $it->order_item_declared_value * max(1, (float) $it->order_item_quantity), $s['items']));
    $url = rtrim((string) ($core->site_url ?? ''), '/') . '/track.php?order_track=' . rawurlencode($s['track']);
    return [
        'scene' => sl_shipmentScene($s),
        'ch' => [
            'stage' => $stage, 'span' => $span, 'days' => $days, 'done' => $done, 'reached' => array_map(fn($t) => date('M j', $t), $reached), 'marks' => $marks,
            'startLabel' => date('M j, Y', $start), 'endLabel' => $done ? date('M j, Y', $endT) : 'now',
            'laneAvg' => $lane && (int) $lane->n >= 3 ? round((float) $lane->avg, 1) : null, 'laneN' => (int) ($lane->n ?? 0),
            'charges' => $charges, 'discount' => $discount, 'chargeTotal' => (float) $o->total_order,
            'iw' => $iw, 'iwTotal' => $iwTotal,
            'months' => $months, 'senderAll' => $senderAll, 'senderNo' => $senderNo,
            'pieces' => $pieces, 'declared' => $declared, 'rate' => (float) ($o->value_weight ?? 0),
            'bc' => sl_barcodeSvg($s['track'], 300, 58), 'qr' => sl_qrSvg($url, 96, 'Scan to open tracking'),
        ],
    ];
}

/** Picture for the shipment's status: sea-freight shipments (category 27) get sea drawings, the rest air (helpers/parcel_scene.php). */
function sl_shipmentScene(array $s): array
{
    require_once CDP_ROOT . '/helpers/parcel_scene.php';
    return sl_parcelScene(cdp_isSeaCategory($s['o']->order_item_category) ? 'sea' : 'air', (int) $s['eff']->status_id, (string) $s['eff']->mod_style,
        sl_shipmentStepNow((int) $s['eff']->status_id, str_replace('_', ' ', (string) $s['eff']->mod_style), $s['events']));
}

/** Shipment tracking (advanced) page. $id = 0 shows the finder with recent shipments. */
function sl_shipmentTrackingData($user, $core, int $id, string $q = ''): array
{
    $d = ['q' => $q, 'id' => 0, 'flash' => ''];
    if ($id <= 0 && $q !== '') {
        $scope = sl_opsScope('a');
        $like = '%' . $q . '%';
        $hit = sl_row("SELECT a.order_id FROM cdb_add_order a WHERE a.is_deleted = 0 $scope AND (CONCAT(a.order_prefix, a.order_no) LIKE :q1 OR a.order_no LIKE :q2"
            . (sl_tableExists('cdb_package_tracking_number') ? ' OR EXISTS (SELECT 1 FROM cdb_package_tracking_number p WHERE p.order_id = a.order_id AND p.tracking_number LIKE :q3)' : '')
            . ' OR EXISTS (SELECT 1 FROM cdb_courier_track t WHERE t.order_track = CONCAT(a.order_prefix, a.order_no) AND (t.awb_no LIKE :q4 OR t.flight_no LIKE :q5))) ORDER BY a.order_id DESC',
            sl_tableExists('cdb_package_tracking_number') ? [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like, ':q5' => $like] : [':q1' => $like, ':q2' => $like, ':q4' => $like, ':q5' => $like]);
        if ($hit) {
            $id = (int) $hit->order_id;
        } else {
            $d['flash'] = 'No shipment matches "' . $q . '".';
        }
    }
    $scope = sl_opsScope('a');
    $recent = sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.status_courier, a.order_date, a.sender_id FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier NOT IN (8,15,21) $scope ORDER BY a.order_id DESC LIMIT 8");
    $senders = sl_usersById(array_map(fn($r) => $r->sender_id, $recent));
    $d['recent'] = array_map(fn($r) => ['id' => (int) $r->order_id, 'track' => $r->order_prefix . $r->order_no, 'st' => sl_statusLabel($r->status_courier), 'pc' => sl_statusClass($r->status_courier), 'who' => sl_userName($senders[(int) $r->sender_id] ?? null), 'date' => sl_date($r->order_date)], $recent);
    if ($id <= 0) {
        require_once __DIR__ . '/track_console.php';
        $d['tracking'] = sl_trackConsoleData($user, $core, 'shipments', 14);
        // on this page "open" means the status timeline of the shipment, not its detail page
        foreach ($d['tracking']['items'] as &$it) {
            if ($it['mode'] === 'air') $it['href'] = sl_route('ShipmentTracking', ['id' => $it['id']]);
        }
        unset($it);
        return $d;
    }
    $s = sl_shipmentLoad($id);
    if (!$s) {
        $d['flash'] = 'Shipment not found.';
        return $d;
    }
    $o = $s['o'];
    $d['id'] = $id;
    $d['track'] = $s['track'];
    $statusName = str_replace('_', ' ', $s['eff']->mod_style);
    $journey = cdp_airJourney((int) $s['eff']->status_id, $statusName, $s['events'], $core->site_name ?? '');
    $idx = (int) $journey['index'];
    $isSea = cdp_isSeaCategory($o->order_item_category);
    // The same 10 summary steps as the shipment page (helpers/air_journey.php)
    $sumStep = sl_shipmentStepNow((int) $s['eff']->status_id, $statusName, $s['events']);
    $sumSteps = cdp_summarySteps($isSea ? 'sea' : 'air');
    $d['sumStep'] = $sumStep;
    $d['sumLabel'] = $sumSteps[$sumStep][0];
    $d['sumText'] = $sumSteps[$sumStep][1];
    $d['mode'] = $isSea ? 'Sea' : 'Air';
    $d['route'] = $s['addr'] ? trim(($s['addr']->sender_city ?? '') . ' → ' . (($s['rtype'] === 'user' ? $s['addr']->sender_city : $s['addr']->recipient_city) ?? ''), ' →') : '';
    $d['status'] = $statusName;
    $d['stCls'] = sl_statusClass($s['eff']->status_id);
    $last = $s['events'] ? end($s['events']) : null;
    $d['ago'] = $last ? sl_ago($last->t_date) : 'no events yet';
    $d['cust'] = sl_userName($s['sender']);
    $d['custId'] = (int) $o->sender_id;
    $d['recipient'] = $s['recip'] ? trim($s['recip']->fname . ' ' . $s['recip']->lname) : '—';
    // Sibling packages: same sender, still open.
    $sib = sl_rows('SELECT order_id, order_prefix, order_no, status_courier, total_weight FROM cdb_add_order WHERE sender_id = :s AND is_deleted = 0 AND status_courier NOT IN (8,15,21) ORDER BY order_id DESC LIMIT 6', [':s' => (int) $o->sender_id]);
    $sib = array_values(array_filter($sib, fn($p) => (int) $p->order_id !== $id)); // the one being viewed has its own block
    $d['pkgs'] = array_map(fn($p) => ['id' => (int) $p->order_id, 'track' => $p->order_prefix . $p->order_no, 'cls' => (int) $p->order_id === $id ? 'on' : '', 'what' => (float) $p->total_weight > 0 ? sl_weight($p->total_weight) : 'weight pending', 'st' => sl_statusLabel($p->status_courier), 'pc' => sl_statusClass($p->status_courier)], $sib);
    $d['pkN'] = count($sib);
    $d['consol'] = $s['eff']->in_consolidation ? $s['eff']->consolidate_code : '';
    // ETA and risk
    $etaRaw = $s['eta'];
    $etaTs = ($etaRaw !== 'N/A' && $etaRaw !== '') ? strtotime($etaRaw) : false;
    $d['eta'] = $etaTs ? date('D, M j', $etaTs) : ($etaRaw !== 'N/A' && $etaRaw !== '' ? $etaRaw : 'Not set');
    $delivered = cdp_isHandedOver($o->status_courier);
    if ($delivered) { $d['risk'] = 'None'; $d['riskSty'] = 'color:var(--green-ink)'; $d['riskWhy'] = 'Handed over to the customer'; $d['conf'] = 100; }
    elseif ($etaTs && $etaTs < strtotime('today')) { $d['risk'] = 'High'; $d['riskSty'] = 'color:var(--red-ink)'; $d['riskWhy'] = 'ETA passed ' . floor((strtotime('today') - $etaTs) / 86400) . ' days ago'; $d['conf'] = 35; }
    elseif ($last && strtotime($last->t_date) < strtotime('-5 days') && !$delivered) { $d['risk'] = 'Medium'; $d['riskSty'] = 'color:var(--yellow-ink, #8a6d00)'; $d['riskWhy'] = 'No scan for ' . sl_ago($last->t_date); $d['conf'] = 60; }
    else { $d['risk'] = 'Low'; $d['riskSty'] = 'color:var(--green-ink)'; $d['riskWhy'] = 'Moving as planned'; $d['conf'] = 85; }
    $d['confW'] = 'width:' . (int) $d['conf'] . '%';
    // Lane statistics for "from N past shipments on this lane"
    $d['laneN'] = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE is_deleted = 0 AND status_courier IN (8,15) AND order_item_category = :c', [':c' => (int) $o->order_item_category]);
    $sources = sl_tableExists('cdb_courier_track') && sl_columnExists('cdb_courier_track', 'source') ? sl_rows('SELECT DISTINCT COALESCE(NULLIF(source, ""), "staff") AS src FROM cdb_courier_track WHERE order_track = :t', [':t' => $s['track']]) : [];
    $d['syncN'] = max(1, count($sources));
    $d['syncList'] = $sources ? implode(', ', array_map(fn($r) => ucfirst($r->src), $sources)) : 'Staff updates';
    $d['syncAgo'] = $d['ago'];
    // Legs
    $legs = [];
    if ($isSea) {
        $p = cdp_trackProgress((int) $s['eff']->status_id, $statusName);
        foreach ($p['steps'] as $i => $st) {
            $legs[] = ['t' => $st['label'], 'icon' => $i < 2 ? 'i-warehouse' : ($i < 3 ? 'i-ship' : ($i < 5 ? 'i-layers' : 'i-box')), 'cls' => $i < $p['index'] ? 'ok' : ($i === $p['index'] ? 'warn' : '')];
        }
        $d['legNote'] = 'Sea freight · ' . $p['steps'][$p['index']]['label'];
    } else {
        // Direct flight: warehouse, flight to Accra, customs, collection (by the summary step).
        $groups = [
            ['t' => 'US warehouse', 'icon' => 'i-warehouse', 'from' => 1, 'to' => 4],
            ['t' => 'Flight to Accra', 'icon' => 'i-plane', 'from' => 5, 'to' => 5],
            ['t' => 'Customs and clearance', 'icon' => 'i-layers', 'from' => 6, 'to' => 6],
            ['t' => 'Collection', 'icon' => 'i-box', 'from' => 7, 'to' => 10],
        ];
        foreach ($groups as $g) {
            $cls = $delivered || $sumStep > $g['to'] ? 'ok' : (($sumStep >= $g['from'] && $sumStep <= $g['to']) ? 'warn' : '');
            $legs[] = ['t' => $g['t'], 'icon' => $g['icon'], 'cls' => $cls];
        }
        $d['legNote'] = 'Air · ' . $d['sumLabel'];
    }
    $d['legs'] = $legs;
    require_once CDP_ROOT . '/helpers/parcel_scene.php';
    $d['scene'] = sl_parcelScene($isSea ? 'sea' : 'air', (int) $s['eff']->status_id, (string) $s['eff']->mod_style, $sumStep);
    $d['sceneDone'] = $delivered;
    // Map: the direct lane, JFK to Accra, with the plane at its stage along the route.
    $d['map'] = null;
    if (!$isSea) {
        $route = $journey['route'];
        $span = max(1, (int) $journey['count'] - 1);
        $frac = $delivered ? 1.0 : min(1.0, max(0.0, $idx / $span));
        $d['map'] = [
            'from' => ['lat' => $route['origin']['lat'], 'lon' => $route['origin']['lon'], 'label' => $route['origin']['label']],
            'to' => ['lat' => $route['destination']['lat'], 'lon' => $route['destination']['lon'], 'label' => $route['destination']['label']],
            'frac' => round($frac, 4),
        ];
    }
    $d['vIcon'] = $isSea ? 'i-ship' : ($idx >= 8 || $delivered ? 'i-truck' : ($idx >= 5 ? 'i-plane' : 'i-warehouse'));
    $d['vName'] = $journey['flights'] ? 'Flight ' . implode(' / ', array_slice(array_unique(array_filter($journey['flights'])), 0, 2)) : ($journey['awb'] ? 'AWB ' . $journey['awb'] : ($s['courier']->name_com ?? 'Carrier'));
    $d['vSub'] = $s['carrier']->tracking_number ?? 'No postal number yet';
    $d['vNow'] = $d['sumLabel'];
    // Milestones
    $ms = [];
    foreach (array_reverse($s['events']) as $i => $e) {
        $ms[] = ['cls' => $i === 0 ? 'now' : 'done', 'icon' => $i === 0 ? 'i-pin' : 'i-check', 'date' => sl_date($e->t_date), 'time' => sl_date($e->t_date, 'g:i A'), 't' => cdp_airEventLabel($e, $core->site_name ?? ''), 'where' => trim(implode(' · ', array_filter([$e->name_off, $e->t_city, $e->t_dest, $e->comments, $e->flight_no ? 'Flight ' . $e->flight_no : '', $e->awb_no ? 'AWB ' . $e->awb_no : '']))) ?: '—', 'src' => ucfirst((string) ($e->source ?? '') ?: 'staff')];
    }
    $d['ms'] = $ms;
    $d['msN'] = count($ms);
    // Customs
    // Customs is automatic: once the shipment is past customs (Arrived at Accra office or later) every
    // customs step is ticked; while it is at customs, "Arrived" is done and the rest are in progress.
    $cusSteps = [['t' => 'Arrived in Ghana', 'first' => true], ['t' => 'Documents lodged'], ['t' => 'Inspection / duties'], ['t' => 'Cleared / released']];
    $d['cus'] = array_map(fn($c) => ['t' => $c['t'], 'cls' => $delivered || $sumStep >= 7 || ($sumStep === 6 && !empty($c['first'])) ? 'done' : ($sumStep === 6 ? 'now' : '')], $cusSteps);
    $d['cusNote'] = $delivered || $sumStep >= 7 ? 'Cleared automatically: the shipment has passed customs and reached the Accra office.' : ($sumStep === 6 ? 'At customs now. It is marked cleared automatically when it reaches the Accra office.' : 'Customs starts when the shipment lands in Ghana and is cleared automatically.');
    $priv = json_decode((string) sl_slSetting('tracking_public_privacy', '{}'), true) ?: [];
    $d['cusVis'] = !empty($priv['customs']);
    // Proof of delivery
    $pod = $delivered;
    $d['podSt'] = $pod ? 'Delivered' : 'Pending';
    $d['podPc'] = $pod ? 'delivered' : 'pending';
    $d['podWho'] = $pod ? ('Received by ' . ($o->person_receives ?: 'the customer') . ($o->pod_at ?? null ? ' · ' . sl_date($o->pod_at, 'M j, H:i') : '')) : 'Signature captured at hand-over';
    $d['podPhoto'] = $pod && !empty($o->photo_delivered) ? $o->photo_delivered : (!empty($o->pod_photo ?? '') ? $o->pod_photo : '');
    $pc = sl_pickupCodeInfo('air', [$id]);
    // The parcel's 6-digit pickup code is shown as numbers. Every parcel has one from registration (older parcels
    // get theirs here, for staff); the customer is only messaged it when the parcel is ready, so customers see the
    // digits once the parcel is ready / the code was sent.
    $d['pcDigits'] = '';
    try {
        require_once CDP_ROOT . '/helpers/pickup_code.php';
        if (!$delivered && empty($pc['verified']) && sl_tableExists('cdb_pickup_codes')) {
            $live = cdp_pickupCodeLiveFor('air', [$id]);
            $row = $live[0] ?? null;
            $code = $row && ctype_digit((string) $row->code) ? (string) $row->code : '';
            if (!$row && cdp_pickupCodeCanUse($user)) {
                $made = cdp_pickupCodeIssue('air', [$id], 'created', (int) $_SESSION['userid']);
                $code = !empty($made['success']) ? (string) ($made['code'] ?? '') : '';
            }
            $readyNow = in_array((int) $o->status_courier, [6, 32], true);
            $d['pcDigits'] = sl_userIs('client') && !$readyNow && empty($row->last_sent_at) ? '' : $code;
        }
    } catch (Throwable $e) {
        error_log('[tracking pickup code] ' . $e->getMessage());
    }
    $d['qrNote'] = !empty($pc['verified']) ? 'Pickup code verified at hand-over' : ($d['pcDigits'] !== '' ? (in_array((int) $o->status_courier, [6, 32], true) ? 'Sent to the customer: the parcel is ready' : 'Sent to the customer only when the parcel is ready') : 'Pickup code is sent when the parcel is ready');
    // Alerts
    $alerts = [];
    if ($d['risk'] === 'High') $alerts[] = ['lvl' => 'bad', 'icon' => 'i-alert', 't' => 'Past the estimated arrival', 'd' => $d['riskWhy']];
    if (in_array((int) $o->status_invoice, [2, 23], true) && !$delivered) $alerts[] = ['lvl' => 'warn', 'icon' => 'i-dollar', 't' => 'Payment outstanding', 'd' => sl_moneyDue($o->total_order) . ' due' . ($o->due_date ? ' by ' . sl_date($o->due_date) : '')];
    if (empty($s['carrier']->tracking_number)) $alerts[] = ['lvl' => 'warn', 'icon' => 'i-tag', 't' => 'No postal tracking number', 'd' => 'Add it from the detail page so carrier scans can be matched'];
    if (in_array((int) $o->status_courier, [28, 29], true)) $alerts[] = ['lvl' => 'bad', 'icon' => 'i-ban', 't' => 'On hold', 'd' => (int) $o->status_courier === 29 ? 'Customer account on hold' : 'Held at the warehouse'];
    if ((int) ($o->is_dangerous_good ?? 0) === 1) $alerts[] = ['lvl' => 'warn', 'icon' => 'i-alert', 't' => 'Dangerous goods' . (($o->dg_tags ?? '') !== '' ? ': ' . $o->dg_tags : ''), 'd' => 'Needs an approved declaration before the flight'];
    $disputes = sl_tableExists('cdb_tracking_disputes') ? sl_rows('SELECT reason, raised_at FROM cdb_tracking_disputes WHERE order_id = :id AND resolved_at IS NULL ORDER BY id DESC', [':id' => $id]) : [];
    foreach ($disputes as $x) $alerts[] = ['lvl' => 'warn', 'icon' => 'i-message', 't' => 'Disputed: ' . $x->reason, 'd' => 'Raised ' . sl_ago($x->raised_at)];
    if (!$alerts) $alerts[] = ['lvl' => 'ok', 'icon' => 'i-check', 't' => 'No exceptions', 'd' => 'Nothing needs attention on this shipment'];
    $d['alerts'] = $alerts;
    // Delivery attempts: events with On Route / No Picked up / Delivered
    $tries = [];
    foreach (array_reverse($s['events']) as $e) {
        if (in_array((int) $e->status_courier, [7, 16, 8, 15], true)) {
            $ok = in_array((int) $e->status_courier, [8, 15], true);
            $tries[] = ['st' => $ok ? 'Delivered' : ((int) $e->status_courier === 16 ? 'Failed' : 'Out for delivery'), 'pc' => $ok ? 'delivered' : ((int) $e->status_courier === 16 ? 'overdue' : 'onway'), 't' => sl_date($e->t_date, 'M j, H:i'), 'd' => $e->comments ?: ($e->name_off ?: '')];
        }
    }
    $d['tries'] = $tries;
    // Notifications sent
    $notifs = [];
    if (sl_tableExists('cdb_message_log')) {
        foreach (sl_rows('SELECT channel, subject, created_at, status FROM cdb_message_log WHERE entity_type IN ("shipment","order") AND entity_id = :id ORDER BY id DESC LIMIT 8', [':id' => (string) $id]) as $m) {
            $notifs[] = ['cls' => $m->status === 'sent' ? 'ok' : 'warn', 'icon' => $m->channel === 'email' ? 'i-mail' : ($m->channel === 'whatsapp' ? 'i-whatsapp' : 'i-phone'), 't' => ucfirst($m->channel) . ($m->subject ? ' · ' . $m->subject : ''), 'at' => sl_ago($m->created_at)];
        }
    }
    foreach (sl_rows('SELECT n.notification_description, n.notification_date FROM cdb_notifications n WHERE n.order_id = :id AND n.shipping_type = 1 ORDER BY n.notification_id DESC LIMIT 6', [':id' => $id]) as $n) {
        $notifs[] = ['cls' => 'ok', 'icon' => 'i-bell', 't' => $n->notification_description, 'at' => sl_ago($n->notification_date)];
    }
    $d['notifs'] = $notifs;
    // Public link and privacy
    $d['pubUrl'] = rtrim((string) ($core->site_url ?? ''), '/') . '/track.php?order_track=' . rawurlencode($s['track']);
    $d['priv'] = [
        ['k' => 'name', 't' => 'Recipient name', 'on' => !empty($priv['name'])],
        ['k' => 'address', 't' => 'Delivery address', 'on' => !empty($priv['address'])],
        ['k' => 'items', 't' => 'Items and value', 'on' => !empty($priv['items'])],
        ['k' => 'customs', 't' => 'Customs stage', 'on' => !empty($priv['customs'])],
    ];
    $d['exps'] = array_map(fn($x) => ['v' => $x, 'label' => $x === 'never' ? 'Never' : $x . ' days', 'cls' => (string) ($priv['expires'] ?? '30') === $x ? 'on' : ''], ['7', '30', '90', 'never']);
    $d['dis'] = ['Not delivered', 'Wrong status', 'Damaged', 'Wrong recipient', 'Other'];
    $d['client'] = sl_userIs('client');
    $d['canTrack'] = !$d['client'] && $user->cdp_hasPermission('track_shipment') && !in_array((int) $o->status_courier, [21, 12], true);
    $d['canManage'] = !$d['client'] && $user->cdp_hasPermission('view_tools');
    $d['statuses'] = $d['canTrack'] ? sl_rows('SELECT id, mod_style FROM cdb_styles ORDER BY mod_style') : [];
    $d['offices'] = $d['canTrack'] ? sl_rows('SELECT id, name_off FROM cdb_offices ORDER BY name_off') : [];
    $d['countries'] = $d['canTrack'] ? sl_rows('SELECT id, name FROM cdb_countries ORDER BY name') : [];
    $d['office'] = (int) $o->origin_off;
    $d['statusId'] = (int) $o->status_courier;
    $d['cov'] = ['Live status from every scan', 'Predicted delivery date', 'Delay risk', 'Flight and AWB numbers', 'Customs stage', 'Proof of delivery', 'Delivery attempts', 'Notifications log', 'Public tracking link', 'Privacy controls', 'Status disputes', 'Sibling packages', 'Pickup code state', 'Exceptions and holds', 'Carrier number check'];
    return $d;
}

/** Pickup code state for one air shipment: assigned when created, sent when ready for pickup. */
function sl_pickupInfo(int $id): array
{
    $none = ['assigned' => false];
    if (!is_file(CDP_ROOT . '/helpers/pickup_code.php')) {
        return $none;
    }
    require_once CDP_ROOT . '/helpers/pickup_code.php';
    if (!function_exists('cdp_pickupCodeLiveFor') || !cdp_pickupCodeEnsureTables()) {
        return $none;
    }
    $rows = cdp_pickupCodeLiveFor('air', [$id]);
    if (!$rows) {
        return $none;
    }
    $r = $rows[0];
    return [
        'assigned' => true,
        'code' => (string) $r->code,
        'created' => sl_shipDateTime($r->created_at),
        'sent' => $r->last_sent_at ? sl_shipDateTime($r->last_sent_at) : '',
        'channels' => trim((string) $r->channels),
        'verified' => !empty($r->verified_at) ? sl_shipDateTime($r->verified_at) : '',
    ];
}

/**
 * Everything that happened on one shipment, newest first: the shipment's own
 * activity (edits, status, views, prints, pickup codes), the customer's
 * activity, and the package history (who changed what, and every scan).
 */
function sl_shipmentActivity(int $id, string $track, int $senderId): array
{
    $rows = [];
    $ts = fn($v) => $v ? (int) strtotime((string) $v) : 0;
    $fmt = fn($v) => sl_shipDateTime($v);
    if (sl_tableExists('cdb_activity_log')) {
        // Pickup code events are logged against the shipment (helpers/pickup_code.php::cdp_pickupCodeLog).
        $sql = "SELECT created_at, actor_name, action, action_label, summary, outcome, entity_type, changes FROM cdb_activity_log
                WHERE (entity_type = 'shipment' AND entity_id = :id) OR (entity_type = 'customer' AND entity_id = :s)
                ORDER BY id DESC LIMIT 300";
        foreach (sl_rows($sql, [':id' => (string) $id, ':s' => (string) $senderId]) as $r) {
            $rows[] = [
                'ts' => $ts($r->created_at), 'when' => $fmt($r->created_at), 'who' => $r->actor_name ?: 'System',
                'kind' => sl_activityKind((string) $r->entity_type, (string) $r->action),
                'what' => $r->summary ?: $r->action_label, 'detail' => sl_activityChanges($r->changes), 'outcome' => (string) $r->outcome,
            ];
        }
    }
    if (sl_tableExists('cdb_order_user_history')) {
        foreach (sl_rows('SELECT h.date_history, h.action, u.fname, u.lname FROM cdb_order_user_history h LEFT JOIN cdb_users u ON u.id = h.user_id WHERE h.order_id = :id ORDER BY h.date_history DESC LIMIT 300', [':id' => $id]) as $r) {
            $who = trim(($r->fname ?? '') . ' ' . ($r->lname ?? ''));
            $rows[] = ['ts' => $ts($r->date_history), 'when' => $fmt($r->date_history), 'who' => $who !== '' ? $who : 'System', 'kind' => 'Package', 'what' => (string) $r->action, 'detail' => '', 'outcome' => ''];
        }
    }
    foreach (sl_rows('SELECT t.t_date, t.t_city, t.t_dest, t.comments, s.mod_style, u.fname, u.lname FROM cdb_courier_track t LEFT JOIN cdb_styles s ON s.id = t.status_courier LEFT JOIN cdb_users u ON u.id = t.user_id WHERE t.order_track = :t ORDER BY t.t_date DESC LIMIT 300', [':t' => $track]) as $r) {
        $where = trim(implode(', ', array_filter([(string) $r->t_city, (string) $r->t_dest])));
        $who = trim(($r->fname ?? '') . ' ' . ($r->lname ?? ''));
        $rows[] = ['ts' => $ts($r->t_date), 'when' => $fmt($r->t_date), 'who' => $who !== '' ? $who : 'System', 'kind' => 'Package',
            'what' => 'Status: ' . str_replace('_', ' ', (string) ($r->mod_style ?: 'Update')),
            'detail' => trim(implode(' · ', array_filter([$where, (string) $r->comments]))), 'outcome' => ''];
    }
    usort($rows, fn($a, $b) => $b['ts'] <=> $a['ts']);
    $rows = array_slice($rows, 0, 400);
    $counts = ['all' => count($rows), 'Shipment' => 0, 'Package' => 0, 'Customer' => 0, 'Pickup code' => 0];
    foreach ($rows as $r) {
        $counts[$r['kind']] = ($counts[$r['kind']] ?? 0) + 1;
    }
    return ['rows' => $rows, 'counts' => $counts];
}

/** Delivery tracking board: shipments out for delivery (status 7) with driver and last scan. */
function sl_deliveryTrackingData($user, $core, int $sel, string $filter, string $q): array
{
    $scope = sl_opsScope('a');
    $where = "a.is_deleted = 0 $scope";
    $binds = [];
    switch ($filter) {
        case 'today': $where .= ' AND a.status_courier IN (8,15) AND EXISTS (SELECT 1 FROM cdb_courier_track t WHERE t.order_track = CONCAT(a.order_prefix, a.order_no) AND t.status_courier IN (8,15) AND DATE(t.t_date) = CURDATE())'; break;
        case 'unassigned': $where .= ' AND a.status_courier IN (6,32,7) AND a.driver_id = 0'; break;
        case 'ready': $where .= ' AND a.status_courier IN (6,32)'; break;
        case 'failed': $where .= ' AND a.status_courier = 16'; break;
        default: $where .= ' AND a.status_courier = 7';
    }
    if ($q !== '') {
        $where .= " AND (CONCAT(a.order_prefix, a.order_no) LIKE :q1 OR a.sender_id IN (SELECT id FROM cdb_users WHERE CONCAT(fname,' ',lname) LIKE :q2 OR locker LIKE :q3) OR a.driver_id IN (SELECT id FROM cdb_users WHERE CONCAT(fname,' ',lname) LIKE :q4))";
        $binds = [':q1' => "%$q%", ':q2' => "%$q%", ':q3' => "%$q%", ':q4' => "%$q%"];
    }
    $rows = sl_rows("SELECT a.order_id, a.order_prefix, a.order_no, a.sender_id, a.receiver_id, a.recipient_type, a.status_courier, a.driver_id, a.total_order, a.total_weight, a.order_courier, a.order_item_category, a.assigned_at FROM cdb_add_order a WHERE $where ORDER BY a.assigned_at DESC, a.order_id DESC LIMIT 40", $binds);
    $outN = (int) sl_scalar("SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 7 $scope");
    $d = ['q' => $q, 'filter' => $filter, 'outN' => $outN, 'client' => sl_userIs('client')];
    $d['filters'] = [['f' => 'route', 'label' => 'On route', 'cls' => $filter === 'route' ? 'on' : ''], ['f' => 'ready', 'label' => 'Ready to go', 'cls' => $filter === 'ready' ? 'on' : ''], ['f' => 'unassigned', 'label' => 'No rider', 'cls' => $filter === 'unassigned' ? 'on' : ''], ['f' => 'today', 'label' => 'Delivered today', 'cls' => $filter === 'today' ? 'on' : ''], ['f' => 'failed', 'label' => 'Failed', 'cls' => $filter === 'failed' ? 'on' : '']];
    $senders = sl_usersById(array_map(fn($r) => $r->sender_id, $rows));
    $drivers = sl_usersById(array_map(fn($r) => $r->driver_id, $rows));
    $recips = sl_recipientsFor($rows);
    $tracks = array_map(fn($r) => $r->order_prefix . $r->order_no, $rows);
    $lastScan = $addr = [];
    if ($tracks) {
        $in = implode(',', array_map(fn($t) => "'" . str_replace("'", "''", $t) . "'", $tracks));
        foreach (sl_rows("SELECT t.order_track, t.t_date, t.comments, t.t_city, s.mod_style FROM cdb_courier_track t LEFT JOIN cdb_styles s ON s.id = t.status_courier WHERE t.order_track IN ($in) ORDER BY t.t_date DESC, t.id DESC") as $t) {
            $lastScan[$t->order_track] = $lastScan[$t->order_track] ?? $t;
        }
        foreach (sl_rows("SELECT * FROM cdb_address_shipments WHERE order_track IN ($in)") as $a) $addr[$a->order_track] = $addr[$a->order_track] ?? $a;
    }
    if ($sel <= 0 && $rows) $sel = (int) $rows[0]->order_id;
    $cards = [];
    foreach ($rows as $r) {
        $track = $r->order_prefix . $r->order_no;
        $rc = $recips[(int) $r->order_id] ?? null;
        $s = $senders[(int) $r->sender_id] ?? null;
        $a = $addr[$track] ?? null;
        $ls = $lastScan[$track] ?? null;
        $to = $a ? trim(($r->recipient_type === 'user' ? $a->sender_address : $a->recipient_address) . ', ' . ($r->recipient_type === 'user' ? $a->sender_city : $a->recipient_city), ', ') : '—';
        $st = (int) $r->status_courier;
        $open = (int) $r->order_id === $sel;
        $stage = $st === 7 ? 2 : (in_array($st, [8, 15], true) ? 3 : ($st === 16 ? 2 : 1));
        $w = [1 => 15, 2 => 60, 3 => 100][$stage];
        $cards[] = [
            'id' => (int) $r->order_id, 'track' => $track, 'cls' => $open ? 'on' : '', 'open' => $open, 'closed' => !$open,
            'st' => sl_statusLabel($st), 'pc' => sl_statusClass($st),
            'eta' => $ls ? date('H:i', strtotime($ls->t_date)) : '—', 'etaLabel' => $ls ? 'Last scan' : 'No scan yet', 'left' => $ls ? sl_ago($ls->t_date) : '',
            'pcls' => $st === 7 ? 'moving' : (in_array($st, [8, 15], true) ? 'done' : ($st === 16 ? 'idle' : 'todo')), 'w' => 'width:' . $w . '%', 'l' => 'left:' . $w . '%', 'tkIcon' => $st === 7 ? 'i-truck' : 'i-box', 'pAria' => 'Stage ' . $stage . ' of 3',
            'from' => $core->site_name ?? 'Hub', 'fromSub' => $a ? trim($a->sender_city . ', ' . $a->sender_country, ', ') : 'Warehouse', 'to' => $rc ? trim($rc->fname . ' ' . $rc->lname) : '—', 'toSub' => $to, 'toShort' => $a ? ($r->recipient_type === 'user' ? $a->sender_city : $a->recipient_city) : '—',
            'cust' => sl_userName($s), 'custId' => (int) $r->sender_id, 'locker' => $s->locker ?? '—', 'phone' => $rc->phone ?? ($s->phone ?? ''),
            'driver' => sl_userName($drivers[(int) $r->driver_id] ?? null),
        ];
    }
    $d['cards'] = $cards;
    $d['ago'] = 'just now';
    if ($sel > 0) {
        $s = sl_shipmentLoad($sel);
        if ($s) {
            $o = $s['o'];
            $steps = [];
            $n = count($s['events']);
            foreach (array_reverse($s['events']) as $i => $e) {
                $steps[] = ['cls' => $i === 0 ? 'now' : 'done', 'icon' => $i === 0 ? 'i-pin' : 'i-check', 'date' => sl_date($e->t_date), 'time' => date('H:i', strtotime($e->t_date)), 'what' => str_replace('_', ' ', $e->mod_style ?: 'Update'), 'where' => trim(implode(' · ', array_filter([$e->name_off, $e->t_city, $e->comments]))) ?: '—'];
            }
            if (!cdp_isHandedOver($o->status_courier)) {
                $steps = array_merge([['cls' => 'todo', 'icon' => 'i-box', 'date' => 'Next', 'time' => '', 'what' => 'Delivered to the customer', 'where' => 'Pickup code or signature at the door']], $steps);
            }
            $pc = sl_pickupCodeInfo('air', [$sel]);
            $dr = $s['driver'];
            $todayN = $dr ? (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE driver_id = :d AND status_courier IN (8,15) AND is_deleted = 0 AND EXISTS (SELECT 1 FROM cdb_courier_track t WHERE t.order_track = CONCAT(order_prefix, order_no) AND t.status_courier IN (8,15) AND DATE(t.t_date) = CURDATE())', [':d' => (int) $dr->id]) : 0;
            $openN = $dr ? (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE driver_id = :d AND status_courier = 7 AND is_deleted = 0', [':d' => (int) $dr->id]) : 0;
            $lastDr = $s['events'] ? end($s['events']) : null;
            $d['sel'] = [
                'id' => $s['track'], 'oid' => $sel, 'courier' => $s['courier']->name_com ?? '—', 'type' => cdp_isSeaCategory($o->order_item_category) ? 'Sea freight' : 'Air freight', 'pcs' => max(1, array_sum(array_map(fn($i) => (int) $i->order_item_quantity, $s['items']))), 'kg' => (float) $o->total_weight > 0 ? sl_weight($o->total_weight) : '—', 'fee' => sl_money($o->total_order),
                'code' => !empty($pc['verified']) ? 'Verified' : (!empty($pc['live']) ? 'Sent to customer' : 'Not issued'),
                'rider' => $dr ? sl_userName($dr) : 'Unassigned', 'rini' => $dr ? sl_initials(sl_userName($dr)) : '?', 'rid' => $dr ? (int) $dr->id : 0, 'rstat' => $openN ? $openN . ' parcels on route' : 'No parcels on route', 'veh' => $dr->vehiclecode ?? '—', 'plate' => $dr->enrollment ?? '—', 'today' => $todayN . ' delivered', 'phone' => $dr->phone ?? '',
                'mode' => 'Last scan ' . ($lastDr ? sl_ago($lastDr->t_date) : 'never') . ' · ' . count($s['events']) . ' events', 'status' => str_replace('_', ' ', $s['eff']->mod_style),
            ];
            $d['steps'] = $steps;
            $d['stops'] = max(0, $openN - 1);
            $d['km'] = '—';
            $d['kmh'] = '—';
            $d['ago'] = $lastDr ? sl_ago($lastDr->t_date) : 'no scans';
            $frac = cdp_isHandedOver($o->status_courier) ? 1 : ((int) $o->status_courier === 7 ? .6 : .15);
            $pts = [[80, 360], [300, 160], [520, 120], [820, 60]];
            $all = implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $pts));
            $done = [];
            $segs = count($pts) - 1;
            $reach = $frac * $segs;
            for ($i = 0; $i <= $segs; $i++) {
                if ($i <= $reach) { $done[] = $pts[$i][0] . ',' . $pts[$i][1]; }
                else { $k = $i - 1; $t = $reach - $k; $x = $pts[$k][0] + ($pts[$i][0] - $pts[$k][0]) * $t; $y = $pts[$k][1] + ($pts[$i][1] - $pts[$k][1]) * $t; $done[] = round($x) . ',' . round($y); break; }
            }
            $d['routeAll'] = $all;
            $d['routeDone'] = implode(' ', $done);
            [$d['rx'], $d['ry']] = explode(',', end($done));
            [$d['sx'], $d['sy']] = $pts[0];
            [$d['ex'], $d['ey']] = $pts[3];
            $d['drivers'] = !sl_userIs('client') && $user->cdp_hasPermission('assign_drivers') ? sl_rows('SELECT id, fname, lname FROM cdb_users WHERE userlevel = 3 AND active = 1 ORDER BY fname') : [];
            $d['canDeliver'] = !sl_userIs('client') && $user->cdp_hasPermission('deliver_shipment');
        }
    }
    return $d;
}

/** Catalogues, defaults and next number for the New Shipment form (staff and customer modes). */
function sl_newShipmentData($user, $core, bool $client): array
{
    global $lang;
    require_once CDP_ROOT . '/helpers/unique_ids.php';
    $settings = cdp_getSettingsCourier();
    $info = cdp_getInfoShipDefault();
    $ctx = cdp_getAgencyContext();
    $uid = (int) $_SESSION['userid'];
    $look = sl_opsLookups();
    $mode = 'air'; // Sea packages use their dedicated registration flow.
    $d = [
        'client' => $client, 'mode' => $mode,
        'prefix' => (string) ($settings->prefix ?? 'SL-'), 'nextNo' => (string) ($client ? cdp_uidNext('order_no') : cdp_uidHold('order_no', $uid)),   // staff: the number is issued to them (helpers/unique_ids.php)
        'unsavedNos' => $client ? [] : array_slice(cdp_uidUnsavedFor('order_no', $uid), 1, 5),
        'numberCountries' => sl_rows('SELECT name, iso2, iso3 FROM cdb_countries WHERE is_active = 1 AND iso2 <> "" ORDER BY name'),
        'agencies' => $look['agencies'], 'offices' => $look['offices'], 'couriers' => $look['couriers'], 'packaging' => $look['packaging'], 'delitimes' => $look['delitimes'], 'services' => $look['services'],
        'statuses' => $core->cdp_getStatusByType(1) ?: $look['statuses'], 'payTerms' => sl_rows('SELECT id, label, days FROM cdb_payment_methods ORDER BY id'), 'payModes' => $look['payments'],
        'drivers' => $client ? [] : $look['drivers'], 'categories' => $core->cdp_getCategoriesById(27) ?: $look['categories'],
        'defaults' => [
            'agency' => !empty($ctx['is_restricted']) && !empty($ctx['agency_id']) ? (int) $ctx['agency_id'] : (int) ($look['agencies'][0]->id ?? 0),
            'origin_off' => (int) ($look['offices'][0]->id ?? 0), 'order_package' => (int) ($info->packaging_default2 ?? 0), 'order_courier' => (int) ($info->courier_default3 ?? 0),
            'order_service_options' => (int) ($info->service_default4 ?? 0), 'order_deli_time' => (int) ($info->time_default5 ?? 0), 'order_pay_mode' => (int) ($info->pay_default6 ?? 0),
            'order_payment_method' => (int) ($info->payment_default7 ?? 0), 'status_courier' => (int) ($info->status_default8 ?? 0), 'order_item_category' => $mode === 'sea' ? 27 : 26,
        ],
        'agencyLocked' => !empty($ctx['is_restricted']) && !empty($ctx['agency_id']),
        'rates' => ['price_lb' => (float) ($settings->value_weight ?? 0), 'tax' => 0, 'insurance' => (float) ($settings->insurance ?? 0), 'insurance_mode' => sl_slSetting('shipment_insurance_mode', 'percentage'), 'insurance_fixed' => (float) sl_slSetting('shipment_insurance_fixed', 0), 'tariffs' => 0, 'declared' => 0, 'min_tax' => 0, 'min_declared' => 0, 'meter' => (float) ($settings->meter ?? 0), 'rate' => (float) ($core->exchange_rate ?? 0), 'currency' => (string) ($core->currency ?? 'USD'), 'weight' => (string) ($core->weight_p ?? 'lbs')],
        'today' => date('Y-m-d'),
        'endpoint' => $client ? 'ajax/courier/add_courier_client_ajax.php' : 'ajax/courier/add_courier_ajax.php',
        'me' => null, 'prealert' => null,
        'notify' => ['whatsapp' => (int) ($settings->active_whatsapp ?? 0) === 1, 'sms' => (int) ($settings->active_sms ?? 0) === 1, 'email' => true],
    ];
    if ($client) {
        $me = sl_row('SELECT id, fname, lname, email, phone, locker FROM cdb_users WHERE id = :id', [':id' => $uid]);
        $d['me'] = ['id' => $uid, 'name' => sl_userName($me), 'ini' => sl_initials(sl_userName($me)), 'locker' => $me->locker ?? '', 'phone' => $me->phone ?? '', 'email' => $me->email ?? ''];
        $d['myAddresses'] = sl_opsAddresses($uid);
    }
    $pa = (int) ($_GET['prealert_id'] ?? 0);
    if ($pa > 0) {
        $row = sl_row('SELECT p.*, c.name_com, u.fname, u.lname, u.locker FROM cdb_pre_alert p LEFT JOIN cdb_courier_com c ON c.id = p.courier_com LEFT JOIN cdb_users u ON u.id = p.customer_id WHERE p.pre_alert_id = :id', [':id' => $pa]);
        if ($row && (!$client || (int) $row->customer_id === $uid)) {
            $d['prealert'] = ['id' => $pa, 'tracking' => $row->tracking, 'shop' => $row->provider_shop, 'courier' => $row->name_com ?: '', 'courier_id' => (int) $row->courier_com, 'customer_id' => (int) $row->customer_id, 'customer' => trim($row->fname . ' ' . $row->lname), 'locker' => $row->locker, 'desc' => $row->package_description, 'price' => (float) $row->purchase_price];
        }
    }
    $pending = $client ? [] : sl_rows('SELECT p.pre_alert_id, p.tracking, p.provider_shop, p.customer_id, p.courier_com, p.package_description, p.purchase_price, u.fname, u.lname, u.locker FROM cdb_pre_alert p LEFT JOIN cdb_users u ON u.id = p.customer_id WHERE p.is_package = 0 ORDER BY p.pre_alert_id DESC LIMIT 30');
    $d['prealerts'] = array_map(fn($p) => ['id' => (int) $p->pre_alert_id, 'label' => $p->tracking . ' · ' . trim($p->fname . ' ' . $p->lname), 'tracking' => $p->tracking, 'customer_id' => (int) $p->customer_id, 'customer' => trim($p->fname . ' ' . $p->lname), 'locker' => $p->locker, 'courier_id' => (int) $p->courier_com, 'desc' => $p->package_description, 'price' => (float) $p->purchase_price], $pending);
    $d['prefs'] = json_decode((string) sl_slSetting('new_shipment_defaults_' . $uid, ''), true) ?: [];
    // A running promo (helpers/promos.php): one for every route, or for this service, sets the starting price per
    // weight unit; promos for one route only are listed for staff to apply by hand when the route matches.
    $d['promo'] = null;
    $d['promoRoutes'] = [];
    try {
        require_once CDP_ROOT . '/helpers/promos.php';
        $usual = (float) $d['rates']['price_lb'];
        $sym = (string) (($core->for_symbol ?? '') ?: '$');
        $best = $usual > 0 ? cdp_promoBest(-1, -1, (int) $d['defaults']['order_item_category'], $usual) : null;
        if ($best) {
            $d['rates']['price_lb'] = $best['now'];
            $d['promo'] = ['headline' => (string) ($best['promo']->headline !== '' ? $best['promo']->headline : $best['promo']->title), 'offer' => cdp_promoOffer($best['promo'], 'lb', $sym),
                'was' => $usual, 'now' => $best['now'], 'ends' => date('j M Y', strtotime((string) $best['promo']->ends_at)), 'code' => (string) $best['promo']->code];
        }
        foreach (cdp_promoLive() as $p) {
            if ((int) $p->origin_id || (int) $p->destiny_id) {
                $d['promoRoutes'][] = ($p->headline !== '' ? $p->headline : $p->title) . ' — ' . cdp_promoOffer($p, 'lb', $sym) . ' (' . cdp_promoScope($p) . ')';
            }
        }
    } catch (Throwable $e) {
        $d['promo'] = null;
    }
    return $d;
}

/**
 * Shipment insights for the Air Shipments page (staff): registrations this month by day, the last
 * 12 months, status mix, top shippers and the most shipped items. Same scope as the list.
 * $range limits status mix, shippers and items: 30d | 90d | 12m | all.
 */
function sl_shipmentInsightsData(string $range): array
{
    $range = in_array($range, ['30d', '90d', '12m', 'all'], true) ? $range : '12m';
    $scope = sl_opsScope('a');
    $base = "FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier <> 14 $scope";
    $rangeSql = ['30d' => ' AND a.order_date >= CURDATE() - INTERVAL 30 DAY', '90d' => ' AND a.order_date >= CURDATE() - INTERVAL 90 DAY',
        '12m' => ' AND a.order_date >= CURDATE() - INTERVAL 12 MONTH', 'all' => ''][$range];
    $rangeLabel = ['30d' => 'Last 30 days', '90d' => 'Last 90 days', '12m' => 'Last 12 months', 'all' => 'All time'][$range];

    // this month, day by day, against the same days of last month
    $today = (int) date('j');
    $daysIn = (int) date('t');
    $byDay = array_fill(1, $daysIn, 0);
    foreach (sl_rows("SELECT DAY(a.order_date) AS d, COUNT(*) AS n $base AND a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') GROUP BY DAY(a.order_date)") as $r) {
        $byDay[(int) $r->d] = (int) $r->n;
    }
    $month = array_sum($byDay);
    $lastSame = (int) sl_scalar("SELECT COUNT(*) $base AND a.order_date >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND a.order_date < DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') + INTERVAL $today DAY");
    $lastFull = (int) sl_scalar("SELECT COUNT(*) $base AND a.order_date >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND a.order_date < DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $monthWeight = (float) sl_scalar("SELECT COALESCE(SUM(a.total_weight), 0) $base AND a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
    $monthValue = (float) sl_scalar("SELECT COALESCE(SUM(a.total_order), 0) $base AND a.order_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");

    // last 12 months
    $months = [];
    for ($i = 11; $i >= 0; $i--) {
        $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
    }
    foreach (sl_rows("SELECT DATE_FORMAT(a.order_date, '%Y-%m') AS m, COUNT(*) AS n $base AND a.order_date >= DATE_FORMAT(CURDATE() - INTERVAL 11 MONTH, '%Y-%m-01') GROUP BY DATE_FORMAT(a.order_date, '%Y-%m')") as $r) {
        if (isset($months[$r->m])) $months[$r->m] = (int) $r->n;
    }
    $all = (int) sl_scalar("SELECT COUNT(*) $base");
    $allWeight = (float) sl_scalar("SELECT COALESCE(SUM(a.total_weight), 0) $base");
    $customers = (int) sl_scalar("SELECT COUNT(DISTINCT a.sender_id) $base");

    // status mix in range
    $names = [];
    foreach (sl_rows('SELECT id, mod_style FROM cdb_styles') as $s) $names[(int) $s->id] = ucwords(strtolower(str_replace('_', ' ', (string) $s->mod_style)));
    $status = [];
    foreach (sl_rows("SELECT a.status_courier AS s, COUNT(*) AS n $base $rangeSql GROUP BY a.status_courier ORDER BY n DESC") as $r) {
        $status[] = ['id' => (int) $r->s, 'label' => $names[(int) $r->s] ?? ('Status ' . (int) $r->s), 'n' => (int) $r->n];
    }
    if (count($status) > 7) { // keep the chart readable: the rest folds into "Other"
        $other = array_sum(array_map(fn($x) => $x['n'], array_slice($status, 6)));
        $status = array_slice($status, 0, 6);
        $status[] = ['id' => 0, 'label' => 'Other statuses', 'n' => $other];
    }
    $rangeTotal = array_sum(array_map(fn($x) => $x['n'], $status));

    // top shippers in range
    $shippers = [];
    $rows = sl_rows("SELECT a.sender_id, COUNT(*) AS n, COALESCE(SUM(a.total_weight), 0) AS w, COALESCE(SUM(a.total_order), 0) AS v $base $rangeSql GROUP BY a.sender_id ORDER BY n DESC, w DESC LIMIT 8");
    $users = $rows ? sl_usersById(array_map(fn($r) => $r->sender_id, $rows)) : [];
    foreach ($rows as $r) {
        $u = $users[(int) $r->sender_id] ?? null;
        $shippers[] = ['id' => (int) $r->sender_id, 'name' => $u ? ucwords(strtolower(trim($u->fname . ' ' . $u->lname))) : 'Customer #' . (int) $r->sender_id,
            'locker' => (string) ($u->locker ?? ''), 'n' => (int) $r->n, 'w' => (float) $r->w, 'v' => (float) $r->v];
    }

    // most shipped items in range (descriptions grouped case- and space-insensitively)
    $items = [];
    foreach (sl_rows("SELECT LOWER(TRIM(i.order_item_description)) AS k, MAX(i.order_item_description) AS label, COALESCE(SUM(i.order_item_quantity), 0) AS q, COUNT(DISTINCT i.order_id) AS n
        FROM cdb_add_order_item i INNER JOIN cdb_add_order a ON a.order_id = i.order_id
        WHERE a.is_deleted = 0 AND a.status_courier <> 14 $scope $rangeSql AND TRIM(COALESCE(i.order_item_description, '')) <> ''
        GROUP BY LOWER(TRIM(i.order_item_description)) ORDER BY q DESC, n DESC LIMIT 8") as $r) {
        $items[] = ['label' => ucfirst(trim((string) $r->label)), 'q' => (float) $r->q, 'n' => (int) $r->n];
    }

    // daily intake grid: one square per day for the rolling year, weeks as columns (Sunday on top)
    require_once CDP_ROOT . '/helpers/sl_charts.php';
    $end = new DateTimeImmutable('today');
    $start = $end->modify('-364 days');
    $start = $start->modify('-' . (int) $start->format('w') . ' days'); // back to Sunday
    $heatMap = [];
    foreach (sl_rows("SELECT DATE(a.order_date) AS d, COUNT(*) AS n $base AND a.order_date >= :from GROUP BY DATE(a.order_date)", [':from' => $start->format('Y-m-d')]) as $r) {
        $heatMap[$r->d] = (int) $r->n;
    }
    $heatPeak = max(1, max($heatMap ?: [0]));
    $heat = [];
    $heatMonths = [];
    $weekday = array_fill(0, 7, 0);
    $activeDays = 0;
    $col = 0;
    for ($day = $start; $day <= $end; $day = $day->modify('+1 day')) {
        $n = $heatMap[$day->format('Y-m-d')] ?? 0;
        $w = (int) $day->format('w');
        if ($w === 0 || $day == $start) {
            $col = intdiv((int) $start->diff($day)->days, 7);
            if ((int) $day->format('j') <= 7 || $day == $start) $heatMonths[$col] = $day->format('M');
        }
        $heat[] = ['c' => sl_heatLevel($n, $heatPeak), 't' => $day->format('D, M j, Y') . ': ' . number_format($n) . ' package' . ($n === 1 ? '' : 's') . ' registered', 'today' => $day == $end];
        $weekday[$w] += $n;
        if ($n > 0) $activeDays++;
    }
    $heatTotal = array_sum($heatMap);
    arsort($heatMap);
    $peakDay = key($heatMap);
    $heatWeeks = $col + 1;

    return [
        'heat' => $heat, 'heatWeeks' => $heatWeeks, 'heatMonths' => $heatMonths, 'heatTotal' => $heatTotal, 'heatPeak' => $heatMap ? (int) reset($heatMap) : 0,
        'heatPeakDay' => $peakDay ? date('D, M j, Y', strtotime($peakDay)) : '', 'heatActive' => $activeDays,
        'heatAvg' => $activeDays ? round($heatTotal / $activeDays, 1) : 0, 'weekday' => $weekday,
        'range' => $range, 'rangeLabel' => $rangeLabel, 'rangeTotal' => $rangeTotal,
        'month' => $month, 'monthName' => date('F'), 'today' => $today, 'byDay' => $byDay, 'lastSame' => $lastSame, 'lastFull' => $lastFull,
        'change' => $lastSame > 0 ? (int) round(100 * ($month - $lastSame) / $lastSame) : null,
        'monthWeight' => $monthWeight, 'monthValue' => $monthValue,
        'months' => $months, 'all' => $all, 'allWeight' => $allWeight, 'customers' => $customers,
        'status' => $status, 'shippers' => $shippers, 'items' => $items,
    ];
}
