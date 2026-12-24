<?php
/**
 * One parcel of the signed-in customer as a card, the same in every list: My parcels, Air parcels, Sea parcels and Live tracking.
 *   foreach (sl_custParcels(['a12', 'p5']) as $r) echo sl_custParcel($r);      a = shipment (cdb_add_order), p = package (cdb_customers_packages)
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
if (!function_exists('sl_custParcel')) {
    /** Facts of the customer's own parcels, in the order of the keys. A parcel of someone else is left out. */
    function sl_custParcels(array $keys): array
    {
        $uid = (int) ($_SESSION['userid'] ?? 0);
        $fin = cdp_financeEnabled();
        $air = cdp_shipCategoryIds('air');
        $found = [];
        foreach (['a' => ['cdb_add_order', ' AND x.is_deleted = 0'], 'p' => ['cdb_customers_packages', '']] as $k => [$table, $more]) {
            $ids = array_filter(array_map(fn($v) => $v[0] === $k ? (int) substr($v, 1) : 0, array_filter($keys)));
            if (!$ids) continue;
            $rows = sl_rows("SELECT x.order_id, x.order_prefix, x.order_no, x.total_weight, x.total_order, x.status_courier, x.status_invoice, x.order_item_category, o.name_off
                FROM $table x LEFT JOIN cdb_offices o ON o.id = x.origin_off WHERE x.sender_id = :u$more AND x.order_id IN (" . implode(',', $ids) . ')', [':u' => $uid]);
            cdp_prefetchConsolidations(array_map(fn($r) => $r->order_no, $rows), $k === 'p');
            foreach ($rows as $r) {
                $st = sl_shownStatus($r->order_no, $r->status_courier, $k === 'p');
                $sea = $k === 'a' ? cdp_isSeaCategory($r->order_item_category) : !in_array((int) $r->order_item_category, $air, true);
                $owes = $fin && (int) $r->status_invoice === 2 && (float) $r->total_order > 0 && !in_array($st, [12, 21], true);
                $found[$k . (int) $r->order_id] = [
                    'trk' => $r->order_prefix . $r->order_no, 'stId' => $st, 'sea' => $sea,
                    'href' => sl_route($k === 'a' ? 'ShipmentDetail' : 'PackageDetail', ['id' => (int) $r->order_id]),
                    'office' => trim((string) $r->name_off), 'w' => (float) $r->total_weight > 0 ? sl_weight($r->total_weight) : '',
                    'total' => $fin && (float) $r->total_order > 0 ? sl_moneyDue($r->total_order) : '',
                    'pay' => $owes ? ($k === 'a' ? 'add_payment_gateways_courier.php' : 'add_payment_gateways_package.php') . '?id_order=' . (int) $r->order_id : '',
                ];
            }
        }
        $out = [];
        foreach ($keys as $k) if (isset($found[$k])) $out[$k] = $found[$k];
        return $out;
    }

    /** Keys of the customer's parcels for one page of a list: ready first, then the ones to pay, then the rest, newest first. */
    function sl_custParcelKeys(int $uid, string $q, string $filter, int $offset, int $limit): array
    {
        $bind = [':u' => $uid, ':u2' => $uid];
        $w = ['a' => '', 'p' => ''];
        if ($q !== '') {
            $w['a'] = ' AND (CONCAT(a.order_prefix,a.order_no) LIKE :q OR a.provider_purchase LIKE :q OR a.tracking_purchase LIKE :q OR ' . sl_shipmentCarrierLikeSql('a', 'qc') . ')';
            $w['p'] = ' AND (CONCAT(p.order_prefix,p.order_no) LIKE :q2 OR p.provider_purchase LIKE :q2 OR p.tracking_purchase LIKE :q2)';
            $bind += [':q' => '%' . $q . '%', ':qc' => '%' . $q . '%', ':q2' => '%' . $q . '%'];
        }
        $rank = fn($a, $sea) => '(CASE WHEN ' . sl_shownStatusSql($a, $sea) . " IN (6,32) THEN 0 WHEN $a.status_invoice = 2 AND $a.status_courier NOT IN (8,12,15,21) THEN 1 ELSE 2 END)";
        $rows = sl_rows("SELECT k FROM (
            SELECT CONCAT('a', a.order_id) AS k, a.order_id AS id, a.order_date AS dt, " . $rank('a', false) . " AS r FROM cdb_add_order a WHERE a.sender_id = :u AND a.is_deleted = 0 {$w['a']}" . sl_portalFilterSql($filter, 'a.') . "
            UNION ALL
            SELECT CONCAT('p', p.order_id), p.order_id, p.order_date, " . $rank('p', true) . " FROM cdb_customers_packages p WHERE p.sender_id = :u2 {$w['p']}" . sl_portalFilterSql($filter, 'p.') . "
        ) x ORDER BY r, dt DESC, id DESC LIMIT " . max(0, $offset) . ', ' . max(1, $limit), $bind);
        return array_map(fn($r) => $r->k, $rows);
    }

    /** Where a parcel is on the short road Received, Flying, Landed, Ready: 0-3, 4 when it is handed over, -1 before we have it, null when it is not travelling. */
    function sl_custStep(int $st): ?int
    {
        if (in_array($st, [12, 16, 21, 25], true)) return null;
        if (in_array($st, [8, 15], true)) return 4;
        if (in_array($st, [6, 32], true)) return 3;
        if (in_array($st, [1, 11, 14, 17, 18], true)) return -1;
        $p = sl_customerProgress($st);
        return $p >= 75 ? 2 : ($p >= 50 ? 1 : 0);
    }

    /** $r as sl_custParcels() gives it. 'note' => a last word on the second line, 'late' => true for a red Delayed, 'icon' and 'st' for a consolidation. */
    function sl_custParcel(array $r): string
    {
        static $css = false;
        $o = $css ? '' : '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) . '">';
        $css = true;
        $st = (int) $r['stId'];
        $at = sl_custStep($st);
        $o .= '<article class="cpc"><a class="cpc-m" href="' . h($r['href']) . '"><span class="cpc-h"><span class="mx-li"><i class="ic i-' . h($r['icon'] ?? ($r['sea'] ? 'ship' : 'plane')) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($r['trk']) . '</b><small>'
            . h(implode(' · ', array_filter([$r['office'], $r['w'], $r['total'], $r['note'] ?? '']))) . '</small></span><span class="b1-st ' . (!empty($r['late']) ? 'bad' : sl_customerTone($st)) . '">' . h(!empty($r['late']) ? 'Delayed' : ($r['st'] ?? sl_customerStatus($st)['label'])) . '</span></span>';
        if ($at !== null) {
            $steps = ['Received', $r['sea'] ? 'At sea' : 'Flying', 'Landed', 'Ready'];
            $o .= '<span class="cpc-l" role="img" aria-label="' . h($at < 0 ? 'Not with us yet' : ($at > 3 ? 'Handed over' : $steps[$at])) . '">';
            foreach ($steps as $i => $s) $o .= '<span class="' . ($i < $at ? 'dn' : ($i === $at ? 'at' : '')) . ($at >= 3 ? ' ok' : '') . '"><i></i><small>' . $s . '</small></span>';
            $o .= '</span>';
        }
        $o .= '</a>';
        $act = ($r['pay'] !== '' ? '<a class="mx-btn or pay" href="' . h($r['pay']) . '">Pay ' . h($r['total']) . '</a>' : '')
            . (in_array($st, [6, 32], true) ? '<a class="mx-btn sec" href="' . h(sl_route('PickupCodes')) . '">Show code</a>' : '');
        return $o . ($act !== '' ? '<div class="cpc-a">' . $act . '</div>' : '') . '</article>';
    }
}
