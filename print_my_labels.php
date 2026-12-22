<?php
/**
 * Print labels for several parcels at once, air and sea mixed (customer batch printing, my_print.php).
 * ?items=a12,p5 (or items[]=...) · &size=46|12 · &copies=1..10 · &nophone=1. Max 100 parcels.
 * Customers get only their own parcels (sl_labelFor scope); staff need print_label.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(sl_userIs('client') ? null : 'print_label');
require_once 'helpers/activity_log.php';
require_once 'views/sl/data/print_batch.php';
$items = sl_printItems($_GET['items'] ?? '');
// keep the query compact so the "Small label" link (sl_url) carries the selection
if (is_array($_GET['items'] ?? null)) $_GET['items'] = sl_printItemsQuery($items);
$opt = sl_labelOptions();
$size = (string) ($_GET['size'] ?? ($opt['big']['size'] === '12' ? '12' : '46')) === '12' ? '12' : '46';
$d = sl_printBatchLabels($items, $size);
if (!empty($_GET['nophone'])) $d['o']['phone'] = 0; // the person printing left the phone number off these copies
if ($d['labels']) {
    cdp_activityLogDocument();
    $done = [];
    foreach ($d['labels'] as $l) {
        if (isset($done[$l['type'] . $l['id']])) continue;
        $done[$l['type'] . $l['id']] = true;
        cdp_activityLog(['module' => 'shipments', 'verb' => 'print', 'action' => 'label.print',
            'entity_type' => $l['type'] === 'sea' ? 'package' : 'shipment', 'entity_id' => (int) $l['id'],
            'summary' => 'Label opened for printing (' . ($size === '12' ? '1 × 2 in' : '4 × 6 in') . ', batch)']);
    }
}
$board = $size === '12' ? 'Label1x2' : 'Label4x6';
sl_render($board, ['id' => 'parcels', 'title' => count($d['labels']) . ' labels', 'board' => $board, 'plain' => true], $d);
