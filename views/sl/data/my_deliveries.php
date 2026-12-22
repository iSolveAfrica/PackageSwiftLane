<?php
/**
 * M-CDeliveries / M-CDelivView (my_deliveries.php): the customer's door-delivery requests (cdb_delivery_requests, same
 * DeliveryService the request and status pages use) and one finished request with its events, proof and fee lines.
 */
require_once __DIR__ . '/customer_app.php';
require_once __DIR__ . '/ops_common.php';
require_once CDP_ROOT . '/helpers/ops_db.php';

/** Label and pill class of a request state, as the design names them. */
function sl_dlStateLabel(string $s): array
{
    return ['awaiting_price' => ['Price coming', 'am'], 'quoted' => ['Quoted', ''], 'pending' => ['Pending', ''], 'assigned' => ['Assigned', 'am'], 'onroute' => ['On the way', 'am'],
        'delivered' => ['Delivered', 'ok'], 'failed' => ['Failed', 'bad'], 'cancelled' => ['Cancelled', '']][$s] ?? [ucfirst($s), ''];
}

function sl_myDeliveriesData(int $uid, string $filter): array
{
    $d = sl_caDeliveryBase() + ['rows' => [], 'active' => [], 'past' => [], 'counts' => ['all' => 0, 'active' => 0, 'delivered' => 0, 'failed' => 0], 'todayOnWay' => 0, 'monthFees' => '', 'lastMonthFees' => 0, 'monthCents' => 0, 'filter' => $filter, 'paused' => false];
    $d['currency'] = (string) ($d['config']['currency'] ?? 'GHS');
    $d['monthFees'] = dl_money(0, $d['currency']);
    if (!$d['ready']) {
        return $d;
    }
    $s = new DeliveryService();
    $rows = $s->sql("SELECT r.*, u.fname, u.lname FROM cdb_delivery_requests r LEFT JOIN cdb_users u ON u.id = r.driver_id WHERE r.customer_id = ? AND r.state <> 'quoted' ORDER BY r.id DESC LIMIT 100", [$uid])->fetchAll(PDO::FETCH_OBJ);
    $quoted = $s->sql("SELECT r.*, NULL AS fname, NULL AS lname FROM cdb_delivery_requests r WHERE r.customer_id = ? AND r.state = 'quoted' AND r.expires_at > NOW() ORDER BY r.id DESC LIMIT 5", [$uid])->fetchAll(PDO::FETCH_OBJ);
    $rows = array_merge($quoted, $rows);
    $cur = (string) ($d['config']['currency'] ?? 'GHS');
    $monthCents = 0; $lastCents = 0;
    foreach ($rows as $r) {
        $n = count(json_decode((string) $r->parcel_json, true) ?: []);
        [$lab, $cls] = sl_dlStateLabel((string) $r->state);
        $active = in_array($r->state, ['awaiting_price', 'quoted', 'pending', 'assigned', 'onroute'], true);
        $when = $r->completed_at ?: ($r->updated_at ?: $r->created_at);
        $row = [
            'id' => (int) $r->id, 'ref' => 'DL-' . (int) $r->id, 'state' => (string) $r->state, 'st' => $lab, 'cls' => $cls, 'active' => $active,
            'n' => $n, 'address' => (string) $r->address, 'amount' => $r->state === 'awaiting_price' ? 'Price coming' : dl_money((int) $r->amount_cents, (string) $r->currency), 'cents' => (int) $r->amount_cents,
            'sub' => in_array($r->state, ['awaiting_price', 'quoted'], true) ? $n . ' parcel' . ($n === 1 ? '' : 's') . ($r->state === 'quoted' ? ' · approve the price' : ' · waiting for our price') : $n . ' parcel' . ($n === 1 ? '' : 's') . ' · ' . sl_caModeLabel((string) $r->pricing_mode),
            'when' => sl_date($when, 'j M'), 'rider' => trim((string) ($r->fname ?? '') . ' ' . (string) ($r->lname ?? '')),
            'receiver' => (string) ($r->receiver_name ?? ''), 'failNote' => '',
            'href' => in_array($r->state, ['awaiting_price', 'quoted'], true) ? sl_route('DeliveryRequest', ['id' => (int) $r->id]) : ($active || $r->state === 'failed' ? sl_route('DeliveryDone', ['id' => (int) $r->id]) : 'my_deliveries.php?id=' . (int) $r->id),
        ];
        if ($r->state === 'failed') {
            $ev = $s->sql("SELECT note FROM cdb_delivery_events WHERE request_id = ? AND state = 'failed' ORDER BY id DESC LIMIT 1", [(int) $r->id])->fetch(PDO::FETCH_OBJ);
            $row['failNote'] = (string) ($ev->note ?? '');
        }
        $d['rows'][] = $row;
        $d['counts']['all']++;
        if ($active) $d['counts']['active']++;
        if ($r->state === 'delivered') $d['counts']['delivered']++;
        if ($r->state === 'failed') $d['counts']['failed']++;
        if ($r->state === 'onroute' && substr((string) $r->updated_at, 0, 10) === date('Y-m-d')) $d['todayOnWay']++;
        if ($r->state === 'delivered' && $r->completed_at) {
            if (substr($r->completed_at, 0, 7) === date('Y-m')) $monthCents += (int) $r->amount_cents;
            if (substr($r->completed_at, 0, 7) === date('Y-m', strtotime('first day of last month'))) $lastCents += (int) $r->amount_cents;
        }
    }
    $d['monthCents'] = $monthCents; $d['monthFees'] = dl_money($monthCents, $cur); $d['lastMonthFees'] = $lastCents;
    $keep = fn(array $r) => $filter === 'active' ? $r['active'] : ($filter === 'delivered' ? $r['state'] === 'delivered' : ($filter === 'failed' ? $r['state'] === 'failed' : true));
    $shown = array_values(array_filter($d['rows'], $keep));
    $d['active'] = array_values(array_filter($shown, fn($r) => $r['active']));
    $d['past'] = array_values(array_filter($shown, fn($r) => !$r['active']));
    $d['paused'] = !empty($d['ready']) && empty($d['config']['enabled']);
    return $d;
}

function sl_deliveryViewData(int $uid, int $id): array
{
    $d = sl_caDeliveryDoneData($uid, $id);
    $r = $d['request'];
    if (!$r) {
        return $d;
    }
    [$d['st'], $d['cls']] = sl_dlStateLabel((string) $r->state);
    $d['ref'] = 'DL-' . (int) $r->id;
    $d['money'] = fn(int $c) => dl_money($c, (string) $r->currency);
    // Parcels with weight, for the "Parcels included" rows
    $ids = array_map('intval', json_decode((string) $r->parcel_json, true) ?: []);
    $table = $r->module === 'air' ? 'cdb_add_order' : 'cdb_customers_packages';
    $d['parcels'] = [];
    if ($ids) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $s = new DeliveryService();
        foreach ($s->sql("SELECT o.order_id, o.order_prefix, o.order_no, o.total_weight, (SELECT i.order_item_description FROM " . ($r->module === 'air' ? 'cdb_add_order_item' : 'cdb_customers_packages_detail') . " i WHERE i.order_id = o.order_id LIMIT 1) AS what FROM $table o WHERE o.sender_id = ? AND o.order_id IN ($ph) ORDER BY o.order_id", array_merge([$uid], $ids))->fetchAll(PDO::FETCH_OBJ) as $p) {
            $d['parcels'][] = ['trk' => $p->order_prefix . $p->order_no, 'what' => (string) ($p->what ?? ''), 'kg' => (float) $p->total_weight > 0 ? sl_weight($p->total_weight) : '', 'href' => sl_route($r->module === 'air' ? 'ShipmentDetail' : 'PackageDetail', ['id' => (int) $p->order_id])];
        }
    }
    // History, newest first, from the event log plus the request's own timestamps
    $hist = [];
    $icons = ['pending' => 'clock', 'assigned' => 'truck', 'onroute' => 'truck', 'failed' => 'alert', 'delivered' => 'check', 'cancelled' => 'x'];
    $labels = ['pending' => 'Requested', 'assigned' => 'Rider assigned', 'onroute' => 'On the way', 'failed' => 'Attempt failed', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
    foreach (array_reverse($d['events']) as $e) {
        $hist[] = ['ic' => $icons[$e->state] ?? 'info', 't' => $labels[$e->state] ?? ucfirst((string) $e->state), 'when' => sl_date($e->created_at, 'D j M · H:i'), 'em' => (string) $e->note];
    }
    if ($r->approved_at) $hist[] = ['ic' => 'card', 't' => 'Price approved', 'when' => sl_date($r->approved_at, 'D j M · H:i'), 'em' => $d['money']((int) $r->amount_cents)];
    $hist[] = ['ic' => 'clock', 't' => 'Requested', 'when' => sl_date($r->created_at, 'D j M · H:i'), 'em' => 'Phone app'];
    $d['history'] = $hist;
    $d['km'] = number_format($r->distance_m / 1000, 1);
    $d['mapUrl'] = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode((string) $r->address);
    $d['proofUrl'] = $r->proof_photo ? 'delivery_proof.php?id=' . (int) $r->id : '';
    $d['codeInfo'] = $ids ? sl_pickupCodeInfo($r->module, $ids) : ['verified' => false, 'live' => null];
    // The satisfaction survey sent for one of these parcels (cdb_comm_surveys), if the comms engine issued one.
    $d['surveyUrl'] = '';
    $trks = array_column($d['parcels'], 'trk');
    if ($trks && $r->state === 'delivered' && sl_tableExists('cdb_comm_surveys')) {
        $binds = [':u' => $uid];
        foreach ($trks as $i => $t) $binds[':t' . $i] = $t;
        $sv = sl_row('SELECT id, responded_at, score FROM cdb_comm_surveys WHERE user_id = :u AND entity_ref IN (' . implode(',', array_keys(array_slice($binds, 1, null, true))) . ') ORDER BY id DESC', $binds);
        if ($sv) {
            $d['surveyDone'] = !empty($sv->responded_at); $d['surveyScore'] = (int) ($sv->score ?? 0);
            $d['surveyUrl'] = 'survey.php?t=' . rawurlencode(cdp_opsSign('survey', (int) $sv->id, 30));
        }
    }
    $d['helpUrl'] = 'support.php?about=' . ($r->module === 'air' ? 'shipment' : 'package') . ':' . (int) ($ids[0] ?? 0);
    $d['receiptUrl'] = $ids ? 'print_invoice_package.php?type=' . ($r->module === 'air' ? 'air' : 'sea') . '&id=' . (int) $ids[0] : '';
    return $d;
}
