<?php
/**
 * Print several receipts at once (customer batch printing, my_print.php).
 * ?items=a12,p5 or items[]=a12&items[]=p5 — a = air shipment, p = package. Max 100.
 * Customers get only their own parcels (sl_labelFor scope); staff need print_package.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(sl_userIs('client') ? null : 'print_package');
require_once 'helpers/activity_log.php';
require_once 'views/sl/data/print_batch.php';
$items = sl_printItems($_GET['items'] ?? '');
$receipts = sl_printBatchReceipts($items);
if ($receipts) {
    cdp_activityLogDocument();
    foreach ($receipts as $r) {
        cdp_activityLog(['module' => 'shipments', 'verb' => 'print', 'action' => 'receipt.print',
            'entity_type' => $r['type'] === 'sea' ? 'package' : 'shipment', 'entity_id' => (int) $r['id'],
            'summary' => 'Receipt opened for printing (batch of ' . count($receipts) . ')']);
    }
}
$q = sl_printItemsQuery($items);
sl_render('ReceiptBatch', ['id' => 'parcels', 'title' => count($receipts) . ' receipts', 'board' => 'ReceiptBatch', 'plain' => true,
    'styles' => ['assets/swiftlane/pages/ReceiptPaid.css']], [
    'receipts' => $receipts, 'skipped' => count($items['order']) - count($receipts),
    'labelsUrl' => 'print_my_labels.php?items=' . rawurlencode($q),
    'backUrl' => sl_userIs('client') ? sl_route('MyPrint') : 'javascript:history.back()',
]);
