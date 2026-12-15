<?php
/**
 * Delivery offer link (no sign-in): delivery_offer.php?t=<token> from a WhatsApp / SMS / e-mail / in-app message.
 * The customer picks the parcels and the drop-off point, sees the price (zone pricing) or waits for the
 * office's price (direct pricing), then approves. Token rules: helpers/delivery_offers.php.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/delivery_service.php';
require_once 'helpers/delivery_storage.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex');
$token = (string) ($_GET['t'] ?? '');
$o = dl_offerByToken($token);
$c = dl_config();
$d = ['token' => $token, 'offer' => $o, 'state' => 'invalid', 'config' => $c, 'site' => $core->site_name ?? 'Swift Lane', 'parcels' => [], 'request' => null, 'customer' => null];
if ($o) {
    if (!$o->opened_at) (new DeliveryService())->sql('UPDATE cdb_delivery_offers SET opened_at = NOW() WHERE id = ?', [(int) $o->id]);
    $d['customer'] = sl_row('SELECT id, fname, lname, phone FROM cdb_users WHERE id = :u', [':u' => (int) $o->customer_id]);
    $r = $o->request_id ? sl_row('SELECT * FROM cdb_delivery_requests WHERE id = :r AND customer_id = :u', [':r' => (int) $o->request_id, ':u' => (int) $o->customer_id]) : null;
    if ($r && !in_array($r->state, ['cancelled'], true) && !($r->state === 'quoted' && strtotime((string) $r->expires_at) <= time() && $r->pricing_mode !== 'direct')) {
        $d['request'] = $r;
        $d['state'] = 'request';
    } elseif (strtotime((string) $o->expires_at) <= time()) {
        $d['state'] = 'expired';
    } elseif ($o->declined_at) {
        $d['state'] = 'declined';
    } elseif (empty($c['enabled'])) {
        $d['state'] = 'paused';
    } else {
        // parcels of the offer that are still ready and still without a delivery
        $want = json_decode((string) $o->parcel_json, true) ?: [];
        $cand = dl_offerCandidates([(int) $o->customer_id], '', 500)[(int) $o->customer_id]['parcels'] ?? [];
        foreach ($cand as $p) if (in_array($p['id'], array_map('intval', $want[$p['module']] ?? []), true)) $d['parcels'][$p['module']][] = $p;
        $d['state'] = $d['parcels'] ? 'choose' : 'gone';
    }
}
sl_render('DeliveryOffer', ['id' => 'deliveryoffer', 'title' => 'Delivery to your door', 'board' => 'DeliveryOffer', 'plain' => true, 'scripts' => ['dataJs/sl/delivery.js']], $d);
