<?php
/** Lock existing bills before changing a shipment's persisted total. */
function cdp_fsLockShipmentBills(PDO $pdo, int $orderId): array
{
    $query = $pdo->prepare("SELECT b.* FROM cdb_consolidate_customer_billing b
        WHERE EXISTS (
            SELECT 1 FROM cdb_consolidate_detail d
            JOIN cdb_add_order a ON a.order_id = (
                SELECT a2.order_id FROM cdb_add_order a2
                WHERE a2.order_prefix = d.order_prefix AND a2.order_no = d.order_no
                ORDER BY (a2.order_id = CAST(d.order_id AS UNSIGNED)) DESC, a2.order_id ASC LIMIT 1
            )
            WHERE d.consolidate_id = b.consolidate_id AND a.sender_id = b.sender_id
              AND a.order_id = ?
        ) ORDER BY b.consolidate_id, b.sender_id FOR UPDATE");
    $query->execute([$orderId]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/** Recalculate existing bills, retaining their dated exchange rate and payments. */
function cdp_fsSyncShipmentBills(PDO $pdo, array $bills, int $orderId): void
{
    foreach ($bills as $bill) {
        $rate = (float) $bill['exchange_rate'];
        if ($rate <= 0) {
            throw new DomainException('This bill has no recorded exchange rate. Correct its rate before changing prices.');
        }
        $rows = cdp_getConsolidationFinancialRows((int) $bill['consolidate_id'], true);
        $usd = 0.0;
        $ghs = 0.0;
        foreach ($rows as $row) {
            if ((int) $row->sender_id === (int) $bill['sender_id']) {
                $usd += (float) $row->total_order;
                $ghs += round((float) $row->total_order * $rate, 2);
            }
        }
        $usd = round($usd, 2);
        $fee = round(cdp_handlingFeeGhs($ghs), 2);
        $total = round($ghs + $fee, 2);
        if (round((float) $bill['amount_usd'], 2) === $usd
            && $bill['amount_ghs'] !== null && round((float) $bill['amount_ghs'], 2) === $total
            && round((float) $bill['handling_ghs'], 2) === $fee) {
            continue;
        }
        $update = $pdo->prepare('UPDATE cdb_consolidate_customer_billing
            SET amount_usd = ?, amount_ghs = ?, handling_ghs = ?
            WHERE consolidate_id = ? AND sender_id = ?');
        $update->execute([$usd, $total, $fee, $bill['consolidate_id'], $bill['sender_id']]);
        $note = sprintf('Automatic price synchronization for shipment #%d: USD %.2f → %.2f; GHS %.2f → %.2f; rate %.4f.',
            $orderId, $bill['amount_usd'], $usd, $bill['amount_ghs'], $total, $rate);
        $audit = $pdo->prepare('INSERT INTO cdb_consolidate_billing_notes
            (consolidate_id, sender_id, note, created_by, created_at) VALUES (?, ?, ?, ?, NOW())');
        $audit->execute([$bill['consolidate_id'], $bill['sender_id'], $note, (int) ($_SESSION['userid'] ?? 0)]);
        require_once __DIR__ . '/accounting_sync.php';
        acc_queueSource($pdo,(int)$bill['consolidate_id'],(int)$bill['sender_id']);
    }
    unset($_SESSION['sl_nav_counts']);
}
