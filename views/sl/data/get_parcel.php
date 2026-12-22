<?php
/**
 * One ready parcel of the signed-in customer and the ways to get it (get_parcel.php, board M-CChoose), and the facts
 * of one live pickup code (pickup_codes.php?code=, board M-CCodeView). Every read is scoped to the customer's own id.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/sl_auth.php';
require_once CDP_ROOT . '/helpers/handover.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';

/** The customer's own parcel, normalised, or null. $type: air (cdb_add_order) | sea (cdb_customers_packages). */
function sl_ownParcel(int $uid, int $id, string $type): ?array
{
    if ($uid <= 0 || $id <= 0 || !in_array($type, ['air', 'sea'], true)) return null;
    $air = $type === 'air';
    $p = $air
        ? sl_row('SELECT o.*, s.mod_style AS status_name FROM cdb_add_order o LEFT JOIN cdb_styles s ON s.id = o.status_courier WHERE o.order_id = :id AND o.sender_id = :u AND o.is_deleted = 0', [':id' => $id, ':u' => $uid])
        : sl_row('SELECT o.*, s.mod_style AS status_name FROM cdb_customers_packages o LEFT JOIN cdb_styles s ON s.id = o.status_courier WHERE o.order_id = :id AND o.sender_id = :u', [':id' => $id, ':u' => $uid]);
    if (!$p) return null;
    $n = (int) sl_scalar('SELECT COUNT(*) FROM ' . ($air ? 'cdb_add_order_item' : 'cdb_customers_packages_detail') . ' WHERE order_id = :id', [':id' => $id]);
    return [
        'row' => $p, 'id' => $id, 'type' => $type, 'trk' => $p->order_prefix . $p->order_no, 'boxes' => $n,
        'weight' => (float) $p->total_weight > 0 ? sl_weight($p->total_weight) : '', 'st' => (int) $p->status_courier,
        'label' => sl_customerStatus((int) $p->status_courier, (string) $p->status_name)['label'],
        'sea' => !$air || (function_exists('cdp_isSeaCategory') && cdp_isSeaCategory($p->order_item_category)),
        'href' => $air ? sl_route('ShipmentDetail', ['id' => $id]) : sl_route('PackageDetail', ['id' => $id]),
    ];
}

/**
 * Where and since when a parcel is ready: the office on its latest tracking event for the status it has now.
 * Nothing recorded = empty values; the screens then say so instead of guessing.
 */
function sl_readyPlace(string $track, int $status): array
{
    $e = sl_row('SELECT t.t_date, o.name_off, o.address, o.city, o.phone_off FROM cdb_courier_track t LEFT JOIN cdb_offices o ON o.id = t.office_id WHERE t.order_track = :t AND t.status_courier = :s ORDER BY t.t_date DESC, t.id DESC LIMIT 1', [':t' => $track, ':s' => $status]);
    return ['since' => (string) ($e->t_date ?? ''), 'office' => trim((string) ($e->name_off ?? '')), 'address' => trim(implode(', ', array_filter([(string) ($e->address ?? ''), (string) ($e->city ?? '')]))), 'phone' => (string) ($e->phone_off ?? '')];
}

/** Data of get_parcel.php; ['missing' => true] when the parcel is not this customer's. */
function sl_getParcelData(int $uid, int $id, string $type): array
{
    require_once CDP_ROOT . '/views/sl/data/customer_app.php';
    require_once CDP_ROOT . '/views/sl/data/pickup_codes.php';
    require_once CDP_ROOT . '/helpers/handover.php';
    $p = sl_ownParcel($uid, $id, $type);
    if (!$p) return ['missing' => true];
    $base = sl_caDeliveryBase();
    $d = ['missing' => false, 'p' => $p, 'done' => cdp_isHandedOver($p['st']), 'ready' => (bool) dl_ready($p['row'], $base['config']), 'place' => sl_readyPlace($p['trk'], $p['st']),
        'code' => null, 'collectBy' => '', 'delivery' => ['on' => $base['available'], 'free' => false, 'direct' => ($base['config']['default_mode'] ?? '') === 'direct', 'request' => null, 'address' => null, 'estimate' => null, 'zone' => '', 'km' => null, 'currency' => (string) $base['config']['currency']]];
    foreach (sl_pickupCodesData($uid)['codes'] as $c) {
        if ($c->module === $type && in_array($p['trk'], array_map('trim', explode(',', (string) $c->parcels)), true)) { $d['code'] = $c; break; }
    }
    // Air parcels that wait at the hub are chased after CDP_PA_READY_DAYS (helpers/pickup_aging.php).
    if ($d['ready'] && $type === 'air' && $p['st'] === 32) {
        require_once CDP_ROOT . '/helpers/pickup_aging.php';
        $at = sl_tableExists('cdb_package_pickup_aging') ? (string) sl_scalar('SELECT ready_at FROM cdb_package_pickup_aging WHERE order_id = :id AND sender_id = :u', [':id' => $id, ':u' => $uid], '') : '';
        $at = $at !== '' ? $at : $d['place']['since'];
        if ($at !== '') $d['collectBy'] = date('Y-m-d H:i:s', strtotime($at . ' +' . CDP_PA_READY_DAYS . ' days'));
    }
    if ($base['ready']) {
        // A delivery already asked for: either a claim (approved) or a request still waiting for its price or approval.
        $rid = (int) sl_scalar('SELECT request_id FROM cdb_delivery_claims WHERE module = :m AND order_id = :o', [':m' => $type, ':o' => $id], 0);
        foreach (sl_rows("SELECT id, state, address, parcel_json, currency, amount_cents, expires_at, pricing_mode FROM cdb_delivery_requests WHERE customer_id = :u AND module = :m AND state NOT IN ('cancelled','delivered') ORDER BY id DESC LIMIT 50", [':u' => $uid, ':m' => $type]) as $r) {
            if ($r->state === 'quoted' && strtotime((string) $r->expires_at) <= time()) continue;
            if ((int) $r->id === $rid || in_array($id, array_map('intval', (array) json_decode((string) $r->parcel_json, true)), true)) { $d['delivery']['request'] = $r; break; }
        }
        $d['delivery']['free'] = $rid === 0 && (int) ($p['row']->driver_id ?? 0) === 0;
        $saved = sl_tableExists('cdb_customer_locations') ? sl_row("SELECT address, instructions FROM cdb_customer_locations WHERE customer_id = :u AND active = 1 AND purpose = 'shipping' ORDER BY is_default DESC, id DESC LIMIT 1", [':u' => $uid]) : null;
        $last = sl_row('SELECT address, instructions FROM cdb_delivery_requests WHERE customer_id = :u ORDER BY id DESC LIMIT 1', [':u' => $uid]);
        $d['delivery']['address'] = $saved ?: $last;
        if (!$saved && $last && $base['available']) { // the estimate belongs to the last delivery address, so only with it
            $pr = sl_caDeliveryPricingData($uid);
            $d['delivery']['estimate'] = $d['delivery']['direct'] ? null : ($pr['estimate']['cents'] ?? null);
            $d['delivery']['zone'] = (string) ($pr['last']['zone'] ?? '');
            $d['delivery']['km'] = $pr['last']['km'] ?? null;
        }
    }
    return $d;
}

/**
 * One of the customer's own live pickup codes with its parcels (?code=ID on pickup_codes.php), or null: another
 * customer's, a used, replaced or expired code reads as "not found". Same rules as sl_pickupCodesData().
 */
function sl_pickupCodeView(int $uid, int $codeId): ?array
{
    require_once CDP_ROOT . '/views/sl/data/pickup_codes.php';
    $c = null;
    foreach (sl_pickupCodesData($uid)['codes'] as $r) if ((int) $r->id === $codeId) { $c = $r; break; }
    if (!$c) return null;
    $row = sl_row('SELECT status, created_at FROM cdb_pickup_codes WHERE id = :id AND owner_id = :u', [':id' => $codeId, ':u' => $uid]);
    $parcels = [];
    foreach (sl_rows('SELECT order_id FROM cdb_pickup_code_items WHERE code_id = :c AND module = :m AND used_at IS NULL ORDER BY order_id', [':c' => $codeId, ':m' => $c->module]) as $i) {
        $p = sl_ownParcel($uid, (int) $i->order_id, (string) $c->module);
        if ($p) $parcels[] = $p;
    }
    $offices = [];
    foreach ($parcels as $p) $offices[] = sl_readyPlace($p['trk'], $p['st'])['office'];
    $offices = array_values(array_unique($offices));
    return ['code' => $c, 'status' => (string) ($row->status ?? ''), 'parcels' => $parcels, 'office' => count($offices) === 1 ? $offices[0] : ''];
}
