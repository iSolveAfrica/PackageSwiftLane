<?php
/** Shared read model for My bills and customer next actions. Caller must authorize the customer ID. */
function sl_customerBillRecords(int $uid, $core): array
{
    if (is_file(CDP_ROOT . '/helpers/fs_payments.php')) require_once CDP_ROOT . '/helpers/fs_payments.php';
    $bills = [];
    if (sl_tableExists('cdb_consolidate_customer_billing')) {
        $moneyExpr = function_exists('cdp_fsMoneyExpr') ? cdp_fsMoneyExpr('p') : 'p.amount_ghs';
        $moneyFilter = function_exists('cdp_fsMoneySqlFilter') ? cdp_fsMoneySqlFilter('p') : '1=1';
        $hasPay = sl_tableExists('cdb_fs_payments');
        $hasDisc = sl_tableExists('cdb_fs_discounts');
        foreach (sl_rows("SELECT b.consolidate_id, b.amount_ghs, b.billed_at, c.c_prefix, c.c_no, c.agency,
                " . ($hasPay ? "COALESCE((SELECT SUM($moneyExpr) FROM cdb_fs_payments p WHERE p.consolidate_id = b.consolidate_id AND p.sender_id = b.sender_id AND $moneyFilter),0)" : '0') . " AS paid,
                " . ($hasDisc ? 'COALESCE((SELECT SUM(x.amount_ghs) FROM cdb_fs_discounts x WHERE x.consolidate_id = b.consolidate_id AND x.sender_id = b.sender_id),0)' : '0') . " AS disc
            FROM cdb_consolidate_customer_billing b LEFT JOIN cdb_consolidate c ON c.consolidate_id = b.consolidate_id WHERE b.sender_id = :u ORDER BY b.billed_at DESC", [':u' => $uid]) as $r) {
            $net = max(0, round((float) $r->amount_ghs - (float) $r->disc, 2));
            $bal = max(0, round($net - (float) $r->paid, 2));
            $bills[] = ['agency' => (int) $r->agency, 'kind' => 'consol', 'cid' => (int) $r->consolidate_id, 'no' => trim((string) $r->c_prefix . (string) $r->c_no) ?: 'Bill ' . (int) $r->consolidate_id,
                'sub' => sl_date($r->billed_at) . ' · consolidated shipment', 'amount' => $net, 'balance' => $bal, 'settled' => $bal <= 0.005, 'date' => (string) $r->billed_at, 'ghs' => true];
        }
    }
    foreach (sl_rows("SELECT agency, order_id, order_prefix, order_no, order_date, due_date, total_order, total_weight, status_invoice, provider_purchase, payment_date FROM cdb_add_order
            WHERE sender_id = :u AND is_deleted = 0 AND status_courier <> 21 AND total_order > 0 AND status_invoice IN (1,2,19,23) ORDER BY order_date DESC LIMIT 200", [':u' => $uid]) as $r) {
        $paid = in_array((int) $r->status_invoice, [1, 19], true);
        $bills[] = ['agency' => (int) $r->agency, 'kind' => 'order', 'oid' => (int) $r->order_id, 'no' => $r->order_prefix . $r->order_no,
            'sub' => sl_date($r->order_date) . ($r->provider_purchase ? ' · ' . $r->provider_purchase : '') . ((float) $r->total_weight > 0 ? ' · ' . number_format((float) $r->total_weight, 1) . ' ' . ($core->weight_p ?? 'kg') : ''),
            'amount' => (float) $r->total_order, 'balance' => $paid ? 0 : (float) $r->total_order, 'settled' => $paid,
            'due' => !$paid && $r->due_date ? sl_date($r->due_date, 'M j') : '', 'date' => (string) $r->order_date, 'ghs' => false];
    }
    return $bills;
}
