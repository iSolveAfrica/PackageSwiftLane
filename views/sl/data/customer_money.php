<?php
/**
 * Customer money screens: the receipt of one bill (M-CReceipt, my_bills.php?receipt=order:ID | consol:ID)
 * and the customer's own payment history (M-CPayments, my_payments.php). Every query is scoped to the
 * signed-in customer's id; a bill of another customer reads as "not found".
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';
if (is_file(CDP_ROOT . '/helpers/fs_payments.php')) require_once CDP_ROOT . '/helpers/fs_payments.php';

/** GHS money as the design prints it (GH₵1,234.00). */
function sl_cmGhs($v): string
{
    return 'GH₵' . number_format((float) $v, 2);
}

/** The receipt of one bill, or null when it is not this customer's. $ref = "order:12" | "consol:7". */
function sl_cmReceiptData(int $uid, string $ref, $core): ?array
{
    [$kind, $id] = array_pad(explode(':', $ref, 2), 2, '');
    $id = (int) $id;
    if ($id <= 0 || !in_array($kind, ['order', 'consol'], true)) return null;
    $u = sl_row('SELECT id, fname, lname, locker, phone, email FROM cdb_users WHERE id = :u', [':u' => $uid]);
    $addr = sl_row('SELECT sa.address, c.name AS city, s.name AS state FROM cdb_senders_addresses sa LEFT JOIN cdb_cities c ON c.id = sa.city LEFT JOIN cdb_states s ON s.id = sa.state WHERE sa.user_id = :u ORDER BY sa.id_addresses', [':u' => $uid]);
    $site = (string) ($core->site_name ?? 'Swift Lane');
    $r = [
        'kind' => $kind, 'id' => $id, 'site' => $site, 'logo' => mb_strtoupper(mb_substr(preg_replace('/[^A-Za-z]/', '', $site) ?: 'SL', 0, 2)),
        'billTo' => ['Locker' => (string) ($u->locker ?? ''), 'Name' => trim(($u->fname ?? '') . ' ' . ($u->lname ?? '')), 'Location' => $addr ? trim(implode(', ', array_filter([(string) $addr->city, (string) $addr->state]))) : '', 'Phone' => (string) ($u->phone ?? '')],
        'shipment' => [], 'items' => [], 'charges' => [], 'payment' => [], 'rateNote' => '', 'payHref' => '', 'detailHref' => '',
    ];
    $ghs = fn(float $usd, float $rate) => $rate > 0 ? sl_cmGhs($usd * $rate) : sl_money($usd);
    if ($kind === 'order') {
        $o = sl_row('SELECT a.*, cc.name_com AS courier_name, ca.name_item AS category_name FROM cdb_add_order a LEFT JOIN cdb_courier_com cc ON cc.id = a.order_courier LEFT JOIN cdb_category ca ON ca.id = a.order_item_category WHERE a.order_id = :id AND a.sender_id = :u AND a.is_deleted = 0', [':id' => $id, ':u' => $uid]);
        if (!$o) return null;
        $paid = in_array((int) $o->status_invoice, [1, 19], true);
        $cons = (int) $o->is_consolidate > 0 ? sl_row('SELECT c.c_prefix, c.c_no FROM cdb_consolidate_detail co JOIN cdb_consolidate c ON c.consolidate_id = co.consolidate_id WHERE co.order_id = :id', [':id' => $id]) : null;
        $r['paid'] = $paid;
        $r['no'] = (string) $o->order_prefix . $o->order_no;
        $r['date'] = sl_date($o->order_date, 'j M Y');
        $r['shipment'] = ['Courier' => (string) ($o->courier_name ?: $site), 'Category' => (string) ($o->category_name ?: ((int) $o->order_item_category === 27 ? 'Sea freight' : 'Air freight')), 'Tracking #' => $r['no'], 'Consolidation' => $cons ? (string) $cons->c_prefix . $cons->c_no : '—'];
        foreach (sl_rows('SELECT order_item_description, order_item_quantity, order_item_weight FROM cdb_add_order_item WHERE order_id = :id', [':id' => $id]) as $it) {
            $q = (float) $it->order_item_quantity;
            $r['items'][] = ['qty' => $q == (int) $q ? (string) (int) $q : (string) $q, 'desc' => (string) $it->order_item_description, 'w' => (float) $it->order_item_weight > 0 ? number_format((float) $it->order_item_weight, 1) . ' ' . ($core->weight_p ?? 'kg') : '—'];
        }
        $lines = [];
        if ((float) $o->total_weight > 0) $lines[] = ['Original weight', number_format((float) $o->total_weight, 1) . ' ' . ($core->weight_p ?? 'kg')];
        if ((float) $o->sub_total != 0) $lines[] = ['Freight', sl_moneyDue($o->sub_total)];
        foreach ([['total_tax_insurance', 'Insurance'], ['total_tax_custom_tariffis', 'Customs tariff'], ['total_tax', 'Tax'], ['total_declared_value', 'Declared value fee'], ['total_fixed_value', 'Handling'], ['total_reexp', 'Re-shipping']] as [$col, $lab]) {
            if ((float) ($o->$col ?? 0) != 0) $lines[] = [$lab, sl_moneyDue($o->$col)];
        }
        if ((float) ($o->total_tax_discount ?? 0) != 0) $lines[] = ['Discount', '−' . sl_moneyDue($o->total_tax_discount)];
        $r['charges'] = $lines;
        $r['total'] = sl_moneyDue($o->total_order);
        $r['totalRaw'] = (float) $o->total_order;
        $r['detailHref'] = sl_route('ShipmentDetail', ['id' => $id]);
        if ($paid) {
            $pay = function_exists('cdp_fsPaymentForOrder') ? cdp_fsPaymentForOrder($id) : null;
            $chg = sl_row('SELECT c.charge_date, c.total, c.number_reference, pm.label FROM cdb_charges_order c LEFT JOIN cdb_payment_methods pm ON pm.id = c.payment_type WHERE c.order_id = :id ORDER BY c.id_charge DESC', [':id' => $id]);
            $gw = sl_row('SELECT gateway, type_transaccition_courier, payment_transaction, date_payment FROM cdb_payments_gateway WHERE order_track = :t AND order_track_customer_id = :u ORDER BY id DESC', [':t' => $r['no'], ':u' => $uid]);
            if ($pay) {
                $r['payment'] = ['Method' => ucfirst((string) ($pay->gateway_channel ?: $pay->mode)), 'Reference' => (string) ($pay->reference ?: 'FS-' . $pay->id), 'Paid on' => sl_date($pay->gateway_paid_at ?: $pay->recorded_at, 'j M Y · H:i'), 'Received by' => $pay->mode === 'cash' ? 'At the office' : 'Online'];
                if ((float) $pay->exchange_rate > 0) $r['rateNote'] = '$1 = GH₵' . number_format((float) $pay->exchange_rate, 2) . ' on the payment date';
            } elseif ($gw) {
                $r['payment'] = ['Method' => ucfirst((string) $gw->gateway), 'Reference' => (string) $gw->payment_transaction, 'Paid on' => sl_date($gw->date_payment, 'j M Y · H:i'), 'Received by' => 'Online'];
            } elseif ($chg) {
                $r['payment'] = ['Method' => (string) ($chg->label ?: 'At the office'), 'Reference' => (string) ($chg->number_reference ?: '—'), 'Paid on' => sl_date($chg->charge_date, 'j M Y'), 'Received by' => 'Our team'];
            } else {
                $r['payment'] = ['Method' => '—', 'Reference' => '—', 'Paid on' => sl_date($o->payment_date, 'j M Y') ?: '—', 'Received by' => 'Our team'];
            }
        }
        return $r;
    }
    // consolidated bill (GHS)
    if (!sl_tableExists('cdb_consolidate_customer_billing')) return null;
    $b = sl_row('SELECT b.*, c.c_prefix, c.c_no, c.c_date, c.total_weight, c.order_item_category, cc.name_com AS courier_name, ca.name_item AS category_name FROM cdb_consolidate_customer_billing b LEFT JOIN cdb_consolidate c ON c.consolidate_id = b.consolidate_id LEFT JOIN cdb_courier_com cc ON cc.id = c.order_courier LEFT JOIN cdb_category ca ON ca.id = c.order_item_category WHERE b.consolidate_id = :id AND b.sender_id = :u', [':id' => $id, ':u' => $uid]);
    if (!$b) return null;
    $paidSum = 0.0; $pay = null;
    if (sl_tableExists('cdb_fs_payments')) {
        $expr = function_exists('cdp_fsMoneyExpr') ? cdp_fsMoneyExpr('p') : 'p.amount_ghs';
        $filter = function_exists('cdp_fsMoneySqlFilter') ? cdp_fsMoneySqlFilter('p') : '1=1';
        $paidSum = (float) sl_scalar("SELECT COALESCE(SUM($expr),0) FROM cdb_fs_payments p WHERE p.consolidate_id = :c AND p.sender_id = :u AND $filter", [':c' => $id, ':u' => $uid]);
        $pay = sl_row("SELECT p.* FROM cdb_fs_payments p WHERE p.consolidate_id = :c AND p.sender_id = :u AND $filter ORDER BY p.id DESC", [':c' => $id, ':u' => $uid]);
    }
    $disc = (float) ($b->discount_ghs ?? 0) + (sl_tableExists('cdb_fs_discounts') ? (float) sl_scalar('SELECT COALESCE(SUM(amount_ghs),0) FROM cdb_fs_discounts WHERE consolidate_id = :c AND sender_id = :u', [':c' => $id, ':u' => $uid]) : 0);
    $net = max(0, round((float) $b->amount_ghs - $disc, 2));
    $bal = max(0, round($net - $paidSum, 2));
    $r['paid'] = $bal <= 0.005;
    $r['no'] = trim((string) $b->c_prefix . (string) $b->c_no) ?: 'Bill ' . $id;
    $r['date'] = sl_date($b->billed_at ?: $b->c_date, 'j M Y');
    $r['shipment'] = ['Courier' => (string) ($b->courier_name ?: $site), 'Category' => (string) ($b->category_name ?: 'Consolidated shipment'), 'Tracking #' => $r['no'], 'Consolidation' => $r['no']];
    foreach (sl_rows('SELECT a.order_prefix, a.order_no, a.total_weight, a.provider_purchase FROM cdb_consolidate_detail co JOIN cdb_add_order a ON a.order_id = co.order_id WHERE co.consolidate_id = :c AND a.sender_id = :u', [':c' => $id, ':u' => $uid]) as $it) {
        $r['items'][] = ['qty' => '1', 'desc' => trim($it->order_prefix . $it->order_no . ($it->provider_purchase ? ' · ' . $it->provider_purchase : '')), 'w' => (float) $it->total_weight > 0 ? number_format((float) $it->total_weight, 1) . ' ' . ($core->weight_p ?? 'kg') : '—'];
    }
    $lines = [];
    if ((float) $b->total_weight > 0) $lines[] = ['Original weight', number_format((float) $b->total_weight, 1) . ' ' . ($core->weight_p ?? 'kg')];
    $freight = (float) $b->amount_ghs - (float) ($b->handling_ghs ?? 0);
    $lines[] = ['Freight', sl_cmGhs($freight)];
    if ((float) ($b->handling_ghs ?? 0) != 0) $lines[] = ['Handling', sl_cmGhs($b->handling_ghs)];
    if ($disc > 0) $lines[] = ['Discount', '−' . sl_cmGhs($disc)];
    if (!$r['paid'] && $paidSum > 0) $lines[] = ['Already paid', '−' . sl_cmGhs($paidSum)];
    $r['charges'] = $lines;
    $r['total'] = sl_cmGhs($r['paid'] ? $net : $bal);
    $r['totalRaw'] = $r['paid'] ? $net : $bal;
    if ((float) $b->exchange_rate > 0) $r['rateNote'] = '$1 = GH₵' . number_format((float) $b->exchange_rate, 2) . ' on the invoice date';
    $r['detailHref'] = sl_route('ConsolidationDetail', ['id' => $id]);
    if ($r['paid'] && $pay) {
        $r['payment'] = ['Method' => ucfirst((string) ($pay->gateway_channel ?: $pay->mode)), 'Reference' => (string) ($pay->reference ?: 'FS-' . $pay->id), 'Paid on' => sl_date($pay->gateway_paid_at ?: $pay->recorded_at, 'j M Y · H:i'), 'Received by' => $pay->mode === 'cash' ? 'At the office' : 'Online'];
    } elseif ($r['paid']) {
        $r['payment'] = ['Method' => '—', 'Reference' => '—', 'Paid on' => sl_date($b->paid_at, 'j M Y') ?: '—', 'Received by' => 'Our team'];
    }
    if (!$r['paid'] && $GLOBALS['user']->cdp_hasPermission('pay_my_bills') && function_exists('cdp_fsGatewayConfigured') && cdp_fsGatewayConfigured('paystack')) {
        $r['payHref'] = sl_route('PayCheckout', ['cid' => $id]);
    }
    return $r;
}

/** The customer's own payments (every source, as the finance Transactions page unions them). */
function sl_cmPaymentsData($user, $core): array
{
    require_once CDP_ROOT . '/views/sl/data/finance.php';
    $uid = (int) $_SESSION['userid'];
    $range = (string) ($_GET['range'] ?? '90d');
    if (!in_array($range, ['30d', '90d', '1y'], true)) $range = '90d';
    $days = ['30d' => 30, '90d' => 90, '1y' => 365][$range];
    $from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
    $prevFrom = date('Y-m-d 00:00:00', strtotime($from . " -$days days"));
    $u = sl_finPaymentsSql();
    $okSt = "x.status IN ('success','manual','completed','approved','paid')";
    $q = trim((string) ($_GET['q'] ?? ''));
    $gwF = trim((string) ($_GET['gateway'] ?? ''));
    $type = (string) ($_GET['type'] ?? '');
    $where = 'x.sender_id = :u AND x.at >= :f';
    $binds = [':u' => $uid, ':f' => $from];
    if ($q !== '') { $where .= ' AND (x.ref LIKE :q OR x.pkgs LIKE :q OR x.gw_ref LIKE :q)'; $binds[':q'] = "%$q%"; }
    if ($gwF !== '') { $where .= ' AND x.gateway = :g'; $binds[':g'] = $gwF; }
    if (in_array($type, ['shipment', 'package', 'consolidation'], true)) { $where .= ' AND x.entity = :e'; $binds[':e'] = $type; }
    $money = function ($r) {
        // GHS payments print in GHS, USD-priced rows in the installation currency.
        return (string) $r->currency === 'GHS' ? sl_cmGhs($r->amount_raw) : sl_money($r->usd);
    };
    $rows = [];
    $paidN = 0; $paidUsd = 0.0; $refN = 0; $refUsd = 0.0;
    foreach (sl_rows("SELECT x.* FROM $u x WHERE $where ORDER BY x.at DESC LIMIT 200", $binds) as $r) {
        [$st, $cls] = sl_finStatus($r->src, $r->status, (float) $r->refunded);
        $pk = (string) $r->pkgs;
        $ids = json_decode($pk, true);
        if (is_array($ids)) $pk = count($ids) ? count($ids) . ' pkg' . (count($ids) > 1 ? 's' : '') : '';
        $kind = $r->entity === 'consolidation' ? 'consol' : 'order';
        $eid = (int) $r->entity_id;
        $href = '';
        if ($r->entity === 'consolidation' && $eid > 0) $href = sl_route('MyBills', ['receipt' => 'consol:' . $eid]);
        elseif ($r->entity === 'shipment' && $eid > 0) $href = sl_route('MyBills', ['receipt' => 'order:' . $eid]);
        elseif ($r->entity === 'shipment' && $pk !== '' && !is_array($ids)) {
            $oid = (int) sl_scalar('SELECT order_id FROM cdb_add_order WHERE CONCAT(order_prefix, order_no) = :t AND sender_id = :u', [':t' => $pk, ':u' => $uid]);
            if ($oid > 0) $href = sl_route('MyBills', ['receipt' => 'order:' . $oid]);
        }
        $isPaid = $cls === 'paid';
        if ($isPaid) { $paidN++; $paidUsd += (float) $r->usd; }
        if ($cls === 'refunded') { $refN++; $refUsd += (float) $r->usd; }
        $rows[] = ['ref' => (string) ($r->gw_ref ?: $r->ref), 'inv' => $pk, 'method' => ucfirst((string) $r->method), 'amt' => $money($r), 'at' => sl_date($r->at, 'j M'), 'st' => $st, 'cls' => $cls, 'href' => $href, 'date' => (string) $r->at];
    }
    $prev = sl_row("SELECT COUNT(*) AS n, COALESCE(SUM(x.usd),0) AS s FROM $u x WHERE x.sender_id = :u AND x.at >= :a AND x.at < :b AND $okSt", [':u' => $uid, ':a' => $prevFrom, ':b' => $from]);
    $prevUsd = (float) ($prev->s ?? 0); $prevN = (int) ($prev->n ?? 0);
    $pct = $prevUsd > 0 ? (int) round(($paidUsd - $prevUsd) / $prevUsd * 100) : null;
    $label = ['30d' => '30 days', '90d' => '90 days', '1y' => 'Year'][$range];
    return [
        'range' => $range, 'rangeLabel' => $label, 'days' => $days,
        'ranges' => [['30d', '30 days'], ['90d', '90 days'], ['1y', 'Year']],
        'period' => sl_date($from, 'j M') . ' – ' . date('j M'),
        'paid' => sl_money($paidUsd), 'paidN' => $paidN,
        'paidTrend' => $pct === null ? ($paidUsd > 0 ? 'first payments in this period' : 'nothing in the prior ' . $label) : (($pct >= 0 ? '↑ ' : '↓ ') . abs($pct) . '%'),
        'countTrend' => $prevN === 0 ? ($paidN ? 'none in the prior ' . $label : '—') : (($paidN >= $prevN ? '↑ ' : '↓ ') . abs($paidN - $prevN)),
        'refunded' => sl_money($refUsd), 'refundedN' => $refN,
        'rows' => $rows, 'q' => $q, 'gateway' => $gwF, 'type' => $type,
        'gateways' => array_values(array_filter(array_map(fn($r) => (string) $r->k, sl_rows("SELECT DISTINCT x.gateway AS k FROM $u x WHERE x.sender_id = :u ORDER BY k", [':u' => $uid])), fn($k) => $k !== '')),
        'types' => ['shipment' => 'Air shipments', 'package' => 'Sea packages', 'consolidation' => 'Consolidations'],
    ];
}
