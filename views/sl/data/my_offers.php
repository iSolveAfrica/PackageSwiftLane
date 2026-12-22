<?php
/** Data for my_offers.php: running promotions with their price per weight unit and a worked example from the customer's own last air shipment. */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/promos.php';
require_once CDP_ROOT . '/helpers/querys.php';

function sl_myOffersData(int $uid, $user, $core): array
{
    $unit = rtrim(strtolower((string) (($core->weight_p ?? '') ?: 'lb')), 's') ?: 'lb';
    $sym = (string) (($core->for_symbol ?? '') ?: '$');
    // The standard price per unit is the air shipment price new shipments start from (sl_newShipmentData()).
    $settings = cdp_getSettingsCourier();
    $usual = (float) ($settings->value_weight ?? 0);
    $last = sl_row('SELECT total_weight, order_prefix, order_no FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND total_weight > 0 ORDER BY order_date DESC, order_id DESC LIMIT 1', [':u' => $uid]);
    $themes = cdp_promoThemes();
    $rows = [];
    foreach (cdp_promoLive() as $p) {
        $sea = (int) $p->category_id > 0 && cdp_isSeaCategory((int) $p->category_id);
        $now = $usual > 0 && !$sea ? cdp_promoPrice($p, $usual) : null;
        if ($now !== null && $now >= $usual) $now = null;
        $rows[] = [
            'id' => (int) $p->id, 'headline' => (string) ($p->headline !== '' ? $p->headline : $p->title), 'details' => trim((string) $p->details),
            'offer' => cdp_promoOffer($p, $unit, $sym), 'scope' => cdp_promoScope($p), 'code' => trim((string) $p->code), 'sea' => $sea,
            'route' => (int) $p->origin_id > 0 || (int) $p->destiny_id > 0, 'from' => (string) $p->starts_at, 'ends' => (string) $p->ends_at, 'endsTs' => strtotime((string) $p->ends_at),
            'was' => $now !== null ? $usual : null, 'now' => $now, 'theme' => $themes[$p->theme] ?? $themes['sunset'],
        ];
    }
    return ['offers' => $rows, 'unit' => $unit, 'sym' => $sym, 'weight' => $last ? (float) $last->total_weight : 0.0, 'weightOf' => $last ? $last->order_prefix . $last->order_no : '',
        'rate' => (float) ($core->exchange_rate ?? 0), 'canShip' => (bool) $user->cdp_hasPermission('courier_add_client')];
}
