<?php
/** Data for the staff customer 360 (CustomerProfile.dc.html). */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';
require_once CDP_ROOT . '/views/sl/data/user_360.php';
require_once CDP_ROOT . '/views/sl/data/account_edit.php'; // ID card front / back (sl_idDocState)

/** Is the viewer allowed to see this customer (agency scope)? */
function sl_cpInScope(int $agencyId): bool
{
    if (!function_exists('cdp_getAgencyContext')) return true;
    $ctx = cdp_getAgencyContext();
    return empty($ctx['is_restricted']) || (int) ($ctx['agency_id'] ?? 0) === $agencyId;
}

function sl_cpAddresses(int $uid): array
{
    return array_map(fn($a) => ['id' => (int) $a->id_addresses, 'line' => trim(implode(', ', array_filter([$a->address, $a->city_name, $a->state_name, $a->country_name, $a->zip_code]))), 'used' => (int) $a->used],
        sl_rows('SELECT a.*, ci.name AS city_name, st.name AS state_name, co.name AS country_name,
            (SELECT COUNT(*) FROM cdb_add_order o WHERE o.sender_address_id = a.id_addresses) + (SELECT COUNT(*) FROM cdb_customers_packages p WHERE p.sender_address_id = a.id_addresses) AS used
            FROM cdb_senders_addresses a LEFT JOIN cdb_cities ci ON ci.id = a.city LEFT JOIN cdb_states st ON st.id = a.state LEFT JOIN cdb_countries co ON co.id = a.country WHERE a.user_id = :u ORDER BY a.id_addresses', [':u' => $uid]));
}

function sl_customerProfileData($user, $core, int $id): ?array
{
    $u = sl_row('SELECT * FROM cdb_users WHERE id = :id AND userlevel = 1', [':id' => $id]);
    if (!$u || !sl_cpInScope((int) $u->agency_id)) return null;
    $finance = cdp_financeEnabled();
    $name = trim($u->fname . ' ' . $u->lname) ?: $u->username;
    $block = sl_tableExists('cdb_customer_blocks') ? sl_row('SELECT b.*, CONCAT(x.fname, " ", x.lname) AS by_name FROM cdb_customer_blocks b LEFT JOIN cdb_users x ON x.id = b.blocked_by WHERE b.user_id = :u AND b.unblocked_at IS NULL ORDER BY b.id DESC', [':u' => $id]) : null;
    $blocked = $block || !(int) $u->active;
    $approve = isset($u->approve) ? (int) $u->approve : 1;
    $phoneV = sl_tableExists('cdb_profile_phone_verified') ? sl_row('SELECT * FROM cdb_profile_phone_verified WHERE user_id = :u', [':u' => $id]) : null;
    $nShip = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0', [':u' => $id]);
    $nPkg = (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u', [':u' => $id]);
    $spend = (float) sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21', [':u' => $id]) + (float) sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier <> 21', [':u' => $id]);
    $due = (float) sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_invoice = 23 AND status_courier <> 21', [':u' => $id]) + (float) sl_scalar('SELECT COALESCE(SUM(total_order),0) FROM cdb_customers_packages WHERE sender_id = :u AND status_invoice = 23 AND status_courier <> 21', [':u' => $id]);
    $waiting = (int) sl_scalar('SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u AND status_courier IN (4,6,32)', [':u' => $id]);
    $tab = (string) ($_GET['tab'] ?? 'all');
    $canPrint = $user->cdp_hasPermission('print_package') || $user->cdp_hasPermission('print_label');
    if (!in_array($tab, ['all', 'ship', 'pkg', 'pay', 'msg', 'recip', 'print'], true) || ($tab === 'print' && !$canPrint)) $tab = 'all';
    $printRows = [];
    if ($tab === 'print') {
        // Same picker as the customer's own print centre (partials/print_picker.php)
        require_once __DIR__ . '/portal.php';
        require_once __DIR__ . '/print_batch.php';
        $pMode = in_array($_GET['pmode'] ?? '', ['air', 'sea'], true) ? $_GET['pmode'] : 'all';
        $pPay = in_array($_GET['ppay'] ?? '', ['paid', 'due'], true) ? $_GET['ppay'] : 'all';
        $printRows = sl_printPickerRows($id, mb_substr(trim((string) ($_GET['pq'] ?? '')), 0, 100), 'all', $pMode, $pPay);
    }
    $page = max(1, (int) ($_GET['page'] ?? 1)); $per = 15; $off = ($page - 1) * $per;
    $rows = []; $count = 0;
    $timeline = null;
    if ($tab === 'all') {
        $timeline = sl_u360Timeline(sl_u360Events($id, 'staff'), 'staff', (string) ($_GET['k'] ?? ''), max(40, min(1000, (int) ($_GET['n'] ?? 40))));
    } elseif ($tab === 'ship') {
        $count = $nShip;
        foreach (sl_rows("SELECT o.order_id, o.order_prefix, o.order_no, o.order_date, o.total_weight, o.total_order, o.status_courier, s.mod_style, (SELECT ci.name FROM cdb_recipients_addresses ra LEFT JOIN cdb_cities ci ON ci.id = ra.city WHERE ra.recipient_id = o.receiver_id LIMIT 1) AS dest FROM cdb_add_order o LEFT JOIN cdb_styles s ON s.id = o.status_courier WHERE o.sender_id = :u AND o.is_deleted = 0 ORDER BY o.order_id DESC LIMIT $off, $per", [':u' => $id]) as $r)
            $rows[] = ['href' => sl_route('ShipmentDetail', ['id' => $r->order_id]), 'trk' => $r->order_prefix . $r->order_no, 'date' => sl_date($r->order_date, 'M j'), 'dest' => $r->dest ?: '—', 'kg' => sl_weight($r->total_weight), 'amt' => $finance ? sl_money($r->total_order) : '', 'st' => $r->mod_style, 'cls' => sl_statusClass($r->status_courier)];
    } elseif ($tab === 'pkg') {
        $count = $nPkg;
        foreach (sl_rows("SELECT p.order_id, p.order_prefix, p.order_no, p.order_date, p.total_weight, p.total_order, p.status_courier, p.warehouse_bay, s.mod_style FROM cdb_customers_packages p LEFT JOIN cdb_styles s ON s.id = p.status_courier WHERE p.sender_id = :u ORDER BY p.order_id DESC LIMIT $off, $per", [':u' => $id]) as $r)
            $rows[] = ['href' => sl_route('PackageDetail', ['id' => $r->order_id]), 'trk' => $r->order_prefix . $r->order_no, 'date' => sl_date($r->order_date, 'M j'), 'dest' => $r->warehouse_bay ? 'Bay ' . $r->warehouse_bay : '—', 'kg' => sl_weight($r->total_weight), 'amt' => $finance ? sl_money($r->total_order) : '', 'st' => $r->mod_style, 'cls' => sl_statusClass($r->status_courier)];
    } elseif ($tab === 'pay') {
        $count = (int) sl_scalar('SELECT (SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21) + (SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u2 AND status_courier <> 21)', [':u' => $id, ':u2' => $id]);
        foreach (sl_rows("SELECT * FROM (SELECT 'ship' AS k, order_id, order_prefix, order_no, order_date, payment_date, total_order, status_invoice FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21 UNION ALL SELECT 'pkg', order_id, order_prefix, order_no, order_date, payment_date, total_order, status_invoice FROM cdb_customers_packages WHERE sender_id = :u2 AND status_courier <> 21) x ORDER BY order_date DESC, k, order_id DESC LIMIT $off, $per", [':u' => $id, ':u2' => $id]) as $r) {
            $paid = in_array((int) $r->status_invoice, [1, 19], true) || ($r->payment_date && (int) $r->status_invoice !== 23);
            $rows[] = ['href' => $r->k === 'ship' ? sl_route('ShipmentDetail', ['id' => $r->order_id]) : sl_route('PackageDetail', ['id' => $r->order_id]), 'trk' => $r->order_prefix . $r->order_no, 'date' => sl_date($r->order_date, 'M j'), 'dest' => $r->payment_date ? 'Paid ' . sl_date($r->payment_date, 'M j') : '—', 'kg' => '', 'amt' => $finance ? sl_money($r->total_order) : '', 'st' => (int) $r->status_invoice === 23 ? 'Pending payment' : ($paid ? 'Paid' : 'Invoiced'), 'cls' => (int) $r->status_invoice === 23 ? 'pending' : 'paid'];
        }
    } elseif ($tab === 'msg') {
        if (sl_tableExists('cdb_message_log')) {
            $count = (int) sl_scalar('SELECT COUNT(*) FROM cdb_message_log WHERE recipient_user_id = :u', [':u' => $id]);
            foreach (sl_rows("SELECT created_at, channel, subject, body, status, source_label FROM cdb_message_log WHERE recipient_user_id = :u ORDER BY id DESC LIMIT $off, $per", [':u' => $id]) as $r)
                $rows[] = ['href' => sl_route('MessageLogs', ['q' => $u->email]), 'trk' => strtoupper((string) $r->channel), 'date' => sl_date($r->created_at, 'M j H:i'), 'dest' => mb_strimwidth(strip_tags((string) ($r->subject ?: $r->body)), 0, 70, '…'), 'kg' => '', 'amt' => $r->source_label ?: '', 'st' => ucfirst((string) $r->status), 'cls' => $r->status === 'sent' || $r->status === 'delivered' ? 'delivered' : ($r->status === 'failed' ? 'overdue' : 'plain')];
        }
    } else {
        $count = (int) sl_scalar('SELECT COUNT(*) FROM cdb_recipients WHERE sender_id = :u', [':u' => $id]);
        foreach (sl_rows("SELECT r.*, (SELECT COUNT(*) FROM cdb_add_order o WHERE o.receiver_id = r.id AND o.is_deleted = 0) AS n FROM cdb_recipients r WHERE r.sender_id = :u ORDER BY r.id DESC LIMIT $off, $per", [':u' => $id]) as $r)
            $rows[] = ['href' => 'recipients_edit.php?recipient=' . (int) $r->id, 'trk' => trim($r->fname . ' ' . $r->lname), 'date' => '', 'dest' => $r->phone ?: '—', 'kg' => $r->email, 'amt' => (int) $r->n . ' shipments', 'st' => 'Recipient', 'cls' => 'plain'];
    }
    // activity per month (6)
    $act = [];
    $map = [];
    foreach (sl_rows("SELECT DATE_FORMAT(d, '%Y-%m') AS ym, COUNT(*) AS n FROM (SELECT order_date AS d FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 UNION ALL SELECT order_date FROM cdb_customers_packages WHERE sender_id = :u2) x WHERE d >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY ym", [':u' => $id, ':u2' => $id]) as $r) $map[$r->ym] = (int) $r->n;
    $mx = max(1, max($map ?: [0]));
    for ($i = 5; $i >= 0; $i--) { $ym = date('Y-m', strtotime("first day of -$i months")); $act[] = ['l' => date('M', strtotime($ym . '-01')), 'h' => 'height:' . max(3, sl_pct($map[$ym] ?? 0, $mx)) . '%', 'n' => $map[$ym] ?? 0, 'hi' => $i === 0 ? 'hi' : '']; }
    $doc = sl_idDocState($u);
    $docUrl = $doc['front'];
    $hist = sl_tableExists('cdb_profile_update_history') ? sl_rows('SELECT h.*, CONCAT(x.fname, " ", x.lname) AS by_name FROM cdb_profile_update_history h LEFT JOIN cdb_users x ON x.id = h.update_by WHERE h.user_id = :u ORDER BY h.id DESC LIMIT 3', [':u' => $id]) : [];
    // Account and engagement facts for the side panel.
    $lastAuth = sl_tableExists('cdb_activity_log') ? sl_row("SELECT created_at, ip, user_agent FROM cdb_activity_log WHERE user_id = :u AND module = 'auth' AND outcome = 'success' ORDER BY id DESC", [':u' => $id]) : null;
    $failed30 = sl_tableExists('cdb_activity_log') ? (int) sl_scalar("SELECT COUNT(*) FROM cdb_activity_log WHERE module = 'auth' AND outcome <> 'success' AND (user_id = :u OR actor_username = :n) AND created_at >= NOW() - INTERVAL 30 DAY", [':u' => $id, ':n' => (string) $u->username]) : 0;
    $devices = sl_tableExists('cdb_auth_trusted_devices') ? (int) sl_scalar('SELECT COUNT(*) FROM cdb_auth_trusted_devices WHERE user_id = :u AND revoked_at IS NULL AND expires_at > ' . Conexion::appNow() . '', [':u' => $id]) : 0;
    $loyal = sl_tableExists('cdb_loyalty_accounts') ? sl_row('SELECT points_balance, lifetime_points, tier, referral_code FROM cdb_loyalty_accounts WHERE user_id = :u', [':u' => $id]) : null;
    $openTickets = sl_tableExists('cdb_cs_tickets') ? (int) sl_scalar("SELECT COUNT(*) FROM cdb_cs_tickets WHERE customer_id = :u AND status NOT IN ('resolved', 'closed')", [':u' => $id]) : 0;
    $nMsg = sl_tableExists('cdb_message_log') ? (int) sl_scalar('SELECT COUNT(*) FROM cdb_message_log WHERE recipient_user_id = :u', [':u' => $id]) : 0;
    $nRecip = (int) sl_scalar('SELECT COUNT(*) FROM cdb_recipients WHERE sender_id = :u', [':u' => $id]);
    $lastShip = sl_scalar('SELECT MAX(d) FROM (SELECT MAX(order_date) AS d FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 UNION ALL SELECT MAX(order_date) FROM cdb_customers_packages WHERE sender_id = :u2) x', [':u' => $id, ':u2' => $id], '');
    $lastSeen = max((string) ($u->lastlogin ?? ''), (string) ($lastAuth->created_at ?? ''));
    if (strpos($lastSeen, '0000') === 0) $lastSeen = '';
    $return = ['id' => $id, 'name' => $name, 'ini' => sl_initials($name), 'locker' => $u->locker ?: '—', 'since' => sl_date($u->created, 'M Y'), 'city' => $u->city ?? '', 'mail' => $u->email, 'phone' => $u->phone ?: '—', 'username' => $u->username,
        'company' => $u->company ?? '', 'docType' => $doc['typeLabel'], 'docNo' => $u->document_number, 'docUrl' => $docUrl, 'doc' => $doc, 'canDocument' => $user->cdp_hasPermission('edit_client_document'), 'approve' => $approve, 'phoneV' => (bool) $phoneV, 'newsletter' => (int) $u->newsletter, 'notes' => $u->notes,
        'blocked' => $blocked, 'block' => $block ? ['reason' => $block->reason, 'by' => trim((string) $block->by_name) ?: 'staff', 'at' => sl_ago($block->blocked_at)] : null,
        'st' => $blocked ? ['Blocked', 'overdue'] : (!$approve ? ['Awaiting approval', 'pending'] : ['Active', 'delivered']),
        'nShip' => $nShip, 'nPkg' => $nPkg, 'spend' => $finance ? sl_money($spend) : '—', 'due' => $finance ? sl_money($due) : '—', 'dueN' => $due, 'waiting' => $waiting, 'finance' => $finance,
        'tab' => $tab, 'canPrint' => $canPrint, 'printRows' => $printRows, 'rows' => $rows, 'count' => $count, 'page' => $page, 'per' => $per, 'act' => $act, 'addresses' => sl_cpAddresses($id), 'hist' => array_map(fn($h) => ['by' => trim((string) $h->by_name), 'at' => sl_date($h->datetime), 'why' => $h->remarks], $hist),
        'countries' => sl_rows('SELECT id, name FROM cdb_countries WHERE is_active = 1 ORDER BY name LIMIT 300'),
        'timeline' => $timeline, 'moving' => sl_u360InMotion($id), 'heat' => sl_u360Heatmap($id),
        'tabCounts' => ['ship' => $nShip, 'pkg' => $nPkg, 'pay' => null, 'msg' => $nMsg, 'recip' => $nRecip],
        'lastLogin' => $lastSeen ? sl_ago($lastSeen) : 'Never', 'lastLoginAt' => $lastSeen ? sl_date($lastSeen, 'j M Y, H:i') : '',
        'lastIp' => $lastAuth->ip ?? ($u->lastip ?? ''), 'lastDevice' => $lastAuth ? sl_u360Device((string) $lastAuth->user_agent) : '', 'failed30' => $failed30, 'devices' => $devices,
        'loyalty' => $loyal ? ['pts' => (int) $loyal->points_balance, 'life' => (int) $loyal->lifetime_points, 'tier' => ucfirst((string) $loyal->tier), 'code' => (string) $loyal->referral_code] : null,
        'openTickets' => $openTickets, 'lastShip' => $lastShip ? sl_ago($lastShip) : 'Never', 'created' => sl_date($u->created, 'j M Y'),
        'canEdit' => $user->cdp_hasPermission('edit_client'), 'canApprove' => isset($u->approve) && $user->cdp_hasPermission(['approve_client', 'edit_client']), 'canDelete' => $user->cdp_hasPermission('delete_client'), 'canShip' => $user->cdp_hasPermission('add_shipment'), 'canRecip' => $user->cdp_hasPermission('recipients_add'), 'canViewAs' => function_exists('cdp_canViewAs') && cdp_canViewAs((int) $user->userlevel, 1) && $user->cdp_hasPermission('edit_client')];
    // Dashboard-style header and live tracking console (same look as the customer's own home page)
    $avatar = !empty($u->avatar) && $u->avatar !== 'uploads/blank.png' ? 'assets/' . ltrim((string) $u->avatar, '/') : '';
    $yStart = date('Y-01-01');
    $yearN = (int) sl_scalar('SELECT (SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21 AND order_date >= :y) + (SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u2 AND status_courier <> 21 AND order_date >= :y2)', [':u' => $id, ':y' => $yStart, ':u2' => $id, ':y2' => $yStart]);
    $doneN = (int) sl_scalar('SELECT (SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (8,15) AND order_date >= :y) + (SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u2 AND status_courier IN (8,15) AND order_date >= :y2)', [':u' => $id, ':y' => $yStart, ':u2' => $id, ':y2' => $yStart]);
    $readyN = (int) sl_scalar('SELECT (SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (6,32)) + (SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u2 AND status_courier IN (6,32))', [':u' => $id, ':u2' => $id]);
    $wayN = (int) sl_scalar('SELECT (SELECT COUNT(*) FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier NOT IN (6,32,8,15,21,12)) + (SELECT COUNT(*) FROM cdb_customers_packages WHERE sender_id = :u2 AND status_courier NOT IN (4,6,32,8,15,21,12))', [':u' => $id, ':u2' => $id]);
    $act = [];
    for ($i = 13; $i >= 0; $i--) $act[date('Y-m-d', strtotime("-$i days"))] = 0;
    foreach (sl_rows('SELECT d, COUNT(*) AS n FROM (SELECT DATE(order_date) AS d FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND order_date >= CURDATE() - INTERVAL 13 DAY UNION ALL SELECT DATE(order_date) FROM cdb_customers_packages WHERE sender_id = :u2 AND order_date >= CURDATE() - INTERVAL 13 DAY) x GROUP BY d', [':u' => $id, ':u2' => $id]) as $r) {
        if (isset($act[$r->d])) $act[$r->d] = (int) $r->n;
    }
    $tracking = ['items' => []];
    try {
        require_once __DIR__ . '/track_console.php';
        $tracking = sl_trackConsoleData($user, $core, 'all', 8, ['sender' => $id]);
    } catch (Throwable $e) {
    }
    $return += ['avatar' => $avatar, 'first' => trim((string) $u->fname) ?: $name, 'year' => $yearN, 'deliveredYear' => $doneN, 'ready' => $readyN, 'onWay' => $wayN, 'parcelActivity' => $act, 'tracking' => $tracking];
    require_once CDP_ROOT . '/helpers/customer_actions.php';
    $return['nextActions'] = sl_customerActions($user, $core, $id);
    return $return;
}
