<?php
/**
 * Delivery offers: ask customers whose parcels are ready (and who have not asked for door delivery)
 * whether they want them delivered. Each offer is a unique link (delivery_offer.php?t=…) sent on every
 * channel chosen (in-app bell, WhatsApp, e-mail, SMS). The link needs no sign-in: the customer drops a
 * pin, sees the zone price (or waits for the office's direct price) and approves.
 * Table: cdb_delivery_offers (migrations/2026_12_10_delivery_offers.sql).
 */
require_once __DIR__ . '/delivery_service.php';

const DL_OFFER_DAYS = 14;
const DL_OFFER_CHANNELS = ['app' => 'In-app', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail', 'sms' => 'SMS'];

function dl_offerReady(): bool
{
    return sl_tableExists('cdb_delivery_offers') && sl_tableExists('cdb_delivery_requests');
}

function dl_offerUrl(string $token): string
{
    global $core;
    $base = defined('CDP_APP_URL') ? CDP_APP_URL : ($core->site_url ?? '');
    return rtrim((string) $base, '/') . '/delivery_offer.php?t=' . rawurlencode($token);
}

/** Status ids that count as "ready" for delivery (configured ids plus statuses named "Ready for …"). */
function dl_offerReadyIds(array $config): array
{
    $ids = [];
    foreach (sl_rows('SELECT id, mod_style FROM cdb_styles') as $st) {
        if (dl_ready((object) ['status_courier' => (int) $st->id, 'status_name' => (string) $st->mod_style], $config)) $ids[] = (int) $st->id;
    }
    return $ids ?: [6, 32];
}

/**
 * Ready parcels with no delivery asked for, grouped by customer.
 * $only = customer ids to limit to. Returns [customer_id => ['id','name','phone','email','locker','parcels'=>[…],'offer'=>row|null]].
 */
function dl_offerCandidates(array $only = [], string $q = '', int $limit = 400): array
{
    $c = dl_config();
    $ready = implode(',', dl_offerReadyIds($c));
    $agency = dl_agency();
    $out = [];
    $busy = [];
    // parcels already in a request waiting for our price
    foreach (sl_rows("SELECT module, parcel_json FROM cdb_delivery_requests WHERE state IN ('awaiting_price','quoted')") as $r) {
        foreach (json_decode((string) $r->parcel_json, true) ?: [] as $pid) $busy[$r->module . ':' . (int) $pid] = true;
    }
    $onlySql = $only ? ' AND o.sender_id IN (' . implode(',', array_map('intval', $only)) . ')' : '';
    $qSql = '';
    $binds = [];
    if ($q !== '') {
        $qSql = " AND (CONCAT(o.order_prefix, o.order_no) LIKE :q OR o.sender_id IN (SELECT id FROM cdb_users WHERE CONCAT(fname,' ',lname) LIKE :q2 OR locker LIKE :q3 OR phone LIKE :q4))";
        $binds = [':q' => "%$q%", ':q2' => "%$q%", ':q3' => "%$q%", ':q4' => "%$q%"];
    }
    foreach (['air' => 'cdb_add_order', 'sea' => 'cdb_customers_packages'] as $module => $table) {
        if (!sl_tableExists($table)) continue;
        $pick = sl_columnExists($table, 'is_pickup') ? ' AND COALESCE(o.is_pickup, 0) = 0' : '';
        $rows = sl_rows("SELECT o.order_id, o.order_prefix, o.order_no, o.sender_id, o.status_courier, o.order_date
            FROM $table o WHERE o.status_courier IN ($ready)" . ($module === 'air' ? ' AND o.is_deleted = 0' : '') . "
              AND COALESCE(o.driver_id, 0) = 0$pick AND o.sender_id > 0
              AND NOT EXISTS (SELECT 1 FROM cdb_delivery_claims dc WHERE dc.module = '$module' AND dc.order_id = o.order_id)"
            . ($agency ? ' AND o.agency = ' . (int) $agency : '') . $onlySql . $qSql . " ORDER BY o.order_id LIMIT $limit", $binds);
        foreach ($rows as $p) {
            if (isset($busy[$module . ':' . (int) $p->order_id])) continue;
            $out[(int) $p->sender_id]['parcels'][] = ['module' => $module, 'id' => (int) $p->order_id, 'trk' => $p->order_prefix . $p->order_no, 'since' => (string) $p->order_date];
        }
    }
    if (!$out) return [];
    $ids = implode(',', array_keys($out));
    foreach (sl_rows("SELECT id, fname, lname, phone, email, locker FROM cdb_users WHERE id IN ($ids)") as $u) {
        $out[(int) $u->id] += ['id' => (int) $u->id, 'name' => trim($u->fname . ' ' . $u->lname) ?: 'Customer #' . $u->id, 'first' => ucfirst(mb_strtolower((string) strtok(trim((string) $u->fname), ' '))), 'phone' => (string) $u->phone, 'email' => (string) $u->email, 'locker' => (string) $u->locker];
    }
    if (dl_offerReady()) {
        foreach (sl_rows("SELECT o.* FROM cdb_delivery_offers o JOIN (SELECT customer_id, MAX(id) AS id FROM cdb_delivery_offers WHERE customer_id IN ($ids) GROUP BY customer_id) l ON l.id = o.id") as $o) {
            $out[(int) $o->customer_id]['offer'] = $o;
        }
    }
    foreach ($out as $k => $v) {
        if (!isset($v['id'])) { unset($out[$k]); continue; }
        $out[$k]['offer'] = $v['offer'] ?? null;
    }
    uasort($out, fn($a, $b) => count($b['parcels']) <=> count($a['parcels']) ?: strcmp($a['name'], $b['name']));
    return $out;
}

/**
 * Send delivery offers. $parcels (optional) = ['air' => [ids], 'sea' => [ids]] limits the offer to those parcels
 * (one customer only). Returns ['sent' => n customers, 'skipped' => [names], 'outbox' => [ids]].
 */
function dl_offerSend(array $customerIds, array $channels, int $actor, array $parcels = []): array
{
    if (!dl_offerReady()) throw new DomainException('Run the delivery offers migration first.');
    $c = dl_config();
    if (empty($c['enabled'])) throw new DomainException('Turn on customer delivery requests in Delivery settings first.');
    $channels = array_values(array_intersect(array_keys(DL_OFFER_CHANNELS), $channels));
    if (!$channels) throw new DomainException('Choose at least one channel.');
    $customerIds = array_values(array_unique(array_filter(array_map('intval', $customerIds))));
    if (!$customerIds || count($customerIds) > 200) throw new DomainException('Choose 1 to 200 customers.');
    $s = new DeliveryService();
    $cand = dl_offerCandidates($customerIds, '', 2000);
    $sent = 0; $skipped = []; $outbox = [];
    foreach ($customerIds as $cid) {
        $cu = $cand[$cid] ?? null;
        $list = $cu['parcels'] ?? [];
        if ($parcels) {
            $want = [];
            foreach ($parcels as $m => $ids) foreach ((array) $ids as $pid) $want[$m . ':' . (int) $pid] = true;
            $list = array_values(array_filter($list, fn($p) => isset($want[$p['module'] . ':' . $p['id']])));
        }
        if (!$cu || !$list) { $skipped[] = $cu['name'] ?? ('#' . $cid); continue; }
        $token = bin2hex(random_bytes(20));
        $json = [];
        foreach ($list as $p) $json[$p['module']][] = $p['id'];
        $s->sql('INSERT INTO cdb_delivery_offers(token,customer_id,parcel_json,channels,sent_by,expires_at) VALUES (?,?,?,?,?,DATE_ADD(NOW(),INTERVAL ' . DL_OFFER_DAYS . ' DAY))',
            [$token, $cid, json_encode($json), implode(',', $channels), $actor]);
        $offerId = (int) $s->db->lastInsertId();
        $n = count($list);
        $trk = implode(', ', array_slice(array_column($list, 'trk'), 0, 4)) . ($n > 4 ? ' and ' . ($n - 4) . ' more' : '');
        $text = 'Hi ' . ($cu['first'] ?: 'there') . ', your ' . ($n === 1 ? 'parcel ' : $n . ' parcels ') . $trk . ($n === 1 ? ' is' : ' are')
            . ' ready at Swift Lane. Would you like ' . ($n === 1 ? 'it' : 'them') . ' delivered to your door? Tap the link, choose your location and see the delivery price before you approve: '
            . dl_offerUrl($token);
        $id = $s->messageTo(0, 'offer:' . $offerId, $cid, $text, $channels);
        if ($id) $outbox[] = $id;
        $sent++;
    }
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog(['module' => 'last_mile', 'action' => 'delivery.offer', 'action_label' => 'Sent delivery offers', 'verb' => 'send', 'outcome' => 'ok',
            'summary' => "Delivery offer sent to $sent customer(s) by " . implode(', ', $channels), 'entity_type' => 'delivery_offer', 'entity_label' => $sent . ' customers']);
    }
    // send the first ones now; the minute job (scripts/delivery_notifications.php) sends the rest and retries
    $send = array_values(array_diff($channels, ['app']));
    if ($outbox && $send) dl_outboxRun(10, array_slice($outbox, 0, 10));
    return ['sent' => $sent, 'skipped' => $skipped, 'outbox' => $outbox];
}

/** A valid (unexpired) offer for a link token. */
function dl_offerByToken(string $token): ?object
{
    if (!preg_match('/^[a-f0-9]{40}$/', $token) || !dl_offerReady()) return null;
    $o = sl_row('SELECT * FROM cdb_delivery_offers WHERE token = :t', [':t' => $token]);
    return $o ?: null;
}

/** Link of the offer a request came from ('' when the customer asked from the app). */
function dl_offerLinkFor(int $requestId): string
{
    if (!dl_offerReady()) return '';
    $t = sl_scalar('SELECT token FROM cdb_delivery_offers WHERE request_id = :r ORDER BY id DESC LIMIT 1', [':r' => $requestId]);
    return $t ? dl_offerUrl((string) $t) : '';
}

/**
 * Send queued delivery messages (all channels or the ones the offer chose). Used by the minute job and,
 * for the first few, straight after an offer is sent. Returns the number processed.
 */
function dl_outboxRun(int $limit = 25, array $ids = []): int
{
    $s = new DeliveryService();
    if (!(int) $s->sql("SELECT GET_LOCK('swiftlane_delivery_messages',0)")->fetchColumn()) return 0;
    try {
        require_once CDP_ROOT . '/helpers/push_notify.php';
        $settings = cdp_getSettingsCourier();
        $s->sql("UPDATE cdb_delivery_outbox SET state='pending',locked_at=NULL WHERE state='sending' AND locked_at<DATE_SUB(NOW(),INTERVAL 15 MINUTE)");
        $where = $ids ? ' AND id IN (' . implode(',', array_map('intval', $ids)) . ')' : ' AND available_at<=NOW()';
        $rows = $s->sql("SELECT * FROM cdb_delivery_outbox WHERE state='pending' AND attempts<5 $where ORDER BY id LIMIT " . max(1, $limit))->fetchAll(PDO::FETCH_OBJ);
        foreach ($rows as $m) {
            $s->sql("UPDATE cdb_delivery_outbox SET state='sending',locked_at=NOW(),attempts=attempts+1 WHERE id=?", [$m->id]);
            try {
                $recipient = $s->sql('SELECT * FROM cdb_users WHERE id=? AND active=1', [$m->recipient_id])->fetch(PDO::FETCH_OBJ);
                if (!$recipient) throw new RuntimeException('Recipient inactive or missing');
                $previous = json_decode($m->result_json ?: '{}', true) ?: [];
                $only = isset($previous['_channels']) ? (array) $previous['_channels'] : null;
                // retry only channels not yet sent, and only the channels this message was meant for
                $channels = array_values(array_filter(['whatsapp', 'email', 'sms'], fn($ch) => (($previous[$ch]['status'] ?? '') !== 'sent') && ($only === null || in_array($ch, $only, true))));
                if (!$channels) { $s->sql("UPDATE cdb_delivery_outbox SET state='sent',locked_at=NULL WHERE id=?", [$m->id]); continue; }
                $result = cdp_pushNotifyUser($recipient, $m->subject, $m->message, $settings, ['source' => 'delivery_request', 'batch_id' => 'delivery-outbox-' . $m->id], implode(',', $channels));
                foreach ($result as $channel => $r) if (in_array($channel, $channels, true)) $previous[$channel] = $r;
                $st = array_intersect_key($previous, array_flip(['whatsapp', 'email', 'sms']));
                $sent = array_filter($st, fn($r) => ($r['status'] ?? '') === 'sent');
                $failed = array_filter($st, fn($r) => ($r['status'] ?? '') === 'failed');
                $state = $failed ? ((int) $m->attempts + 1 >= 5 ? 'failed' : 'pending') : ($sent ? 'sent' : 'failed');
                $s->sql('UPDATE cdb_delivery_outbox SET state=?,result_json=?,locked_at=NULL,available_at=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=?', [$state, json_encode($previous), $m->id]);
            } catch (Throwable $e) {
                $s->sql("UPDATE cdb_delivery_outbox SET state=?,result_json=?,locked_at=NULL,available_at=DATE_ADD(NOW(),INTERVAL 5 MINUTE) WHERE id=?", [(int) $m->attempts + 1 >= 5 ? 'failed' : 'pending', json_encode(['error' => 'Notification attempt failed; inspect Message Logs'] + (json_decode($m->result_json ?: '{}', true) ?: [])), $m->id]);
                error_log('delivery notification #' . $m->id . ': ' . $e->getMessage());
            }
        }
        return count($rows);
    } finally {
        $s->sql("SELECT RELEASE_LOCK('swiftlane_delivery_messages')");
    }
}
