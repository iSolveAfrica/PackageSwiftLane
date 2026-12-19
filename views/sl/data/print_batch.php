<?php
/**
 * Batch printing for customers (my_print.php): pick parcels, then print their receipts or
 * labels in one go. Items are written "a<order_id>" for an air shipment (cdb_add_order) and
 * "p<order_id>" for a package (cdb_customers_packages). Ownership is enforced downstream by
 * sl_labelFor() / sl_shipmentLoad() through sl_opsInScope(): a customer only gets their own.
 */
require_once __DIR__ . '/labels.php';

const SL_PRINT_BATCH_MAX = 100;

/** Parse items[] or "a12,p5" into ['air' => [ids], 'sea' => [ids], 'order' => [[type,id]...]]. */
function sl_printItems($raw): array
{
    $tokens = is_array($raw) ? $raw : explode(',', (string) $raw);
    $out = ['air' => [], 'sea' => [], 'order' => []];
    $seen = [];
    foreach ($tokens as $t) {
        if (!is_string($t) || !preg_match('/^\s*([ap])(\d{1,10})\s*$/', $t, $m)) continue;
        $type = $m[1] === 'a' ? 'air' : 'sea';
        $id = (int) $m[2];
        if ($id <= 0 || isset($seen[$type . $id])) continue;
        $seen[$type . $id] = true;
        $out[$type][] = $id;
        $out['order'][] = [$type, $id];
        if (count($out['order']) >= SL_PRINT_BATCH_MAX) break;
    }
    return $out;
}

/** Turn parsed items back into the compact query form ("a12,p5"). */
function sl_printItemsQuery(array $items): string
{
    return implode(',', array_map(fn($x) => ($x[0] === 'air' ? 'a' : 'p') . $x[1], $items['order']));
}

/** Labels for a mixed air / sea selection, in the order the customer picked them. */
function sl_printBatchLabels(array $items, string $size): array
{
    $d = sl_labelPrintData([], $size, 'air');
    $labels = [];
    foreach ($items['order'] as [$type, $id]) {
        $one = sl_labelPrintData([$id], $size, $type);
        foreach ($one['labels'] as $l) $labels[] = $l;
    }
    $d['labels'] = $labels;
    return $d;
}

/** Receipts for a mixed selection; anything missing or not the customer's is skipped. */
function sl_printBatchReceipts(array $items): array
{
    $out = [];
    foreach ($items['order'] as [$type, $id]) {
        $r = sl_receiptData($id, $type);
        if ($r) $out[] = $r;
    }
    return $out;
}

/** Rows for the print picker: every parcel the customer owns, newest first. */
function sl_printPickerRows(int $uid, string $q, string $filter, string $mode, string $pay): array
{
    $rows = sl_portalShipments($uid, 400, 0, $q, $filter);
    return array_values(array_filter($rows, function ($r) use ($mode, $pay) {
        if ($mode !== 'all' && strtolower($r['mode']) !== $mode) return false;
        if ($pay === 'paid' && empty($r['paid'])) return false;
        if ($pay === 'due' && !empty($r['paid'])) return false;
        return true;
    }));
}
