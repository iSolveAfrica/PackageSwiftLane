<?php
/**
 * M-CShipDone: the screen after courier_add_client.php creates a shipment (?done=ID).
 * Same record as the shipment page (sl_shipmentDetailData, scope enforced in sl_shipmentLoad) plus the pricing
 * lines, the cedi equivalent (Core exchange_rate) and the pre-alert the shipment was created from, if any.
 */
require_once __DIR__ . '/shipments.php';

function sl_shipmentDoneData($user, $core, int $id): array
{
    $d = sl_shipmentDetailData($user, $core, $id);
    if (!empty($d['missing'])) {
        return $d;
    }
    $o = sl_row('SELECT order_item_category, order_deli_time, total_order, total_weight, value_weight, sub_total, total_tax_insurance, total_declared_value FROM cdb_add_order WHERE order_id = :id', [':id' => $id]);
    $deli = $o ? sl_row('SELECT delitime FROM cdb_delivery_time WHERE id = :id', [':id' => (int) $o->order_deli_time]) : null;
    $rate = (float) ($core->exchange_rate ?? 0);
    $total = (float) ($o->total_order ?? 0);
    $d['service'] = trim(($d['mode'] ?? 'Air') . (($deli->delitime ?? '') !== '' ? ' ' . strtolower((string) $deli->delitime) : ''));
    $d['route'] = trim(($d['from'] !== '—' ? $d['from'] : '') . ($d['to'] !== '—' && $d['to'] !== '' ? ' → ' . $d['to'] : ''), ' →');
    // Pricing lines, in the order of the design; a line is left out when the shipment has no figure for it.
    $lines = [];
    $lines[] = ['box', 'Chargeable weight', (string) $d['kg']];
    if ((float) ($o->value_weight ?? 0) > 0) $lines[] = ['dollar', 'Price per ' . rtrim((string) ($core->weight_p ?? 'lb'), 's'), sl_money($o->value_weight)];
    if ((float) ($o->sub_total ?? 0) > 0) $lines[] = ['info', 'Freight', sl_money($o->sub_total)];
    if ((float) ($d['declared'] ?? 0) > 0) $lines[] = ['tag', 'Declared value', sl_money($d['declared'])];
    if ((float) ($o->total_tax_insurance ?? 0) > 0) $lines[] = ['shield', 'Insurance', sl_money($o->total_tax_insurance)];
    foreach ((array) ($d['charges'] ?? []) as $c) {
        if (!in_array($c['l'], ['Freight', 'Insurance'], true) && (float) $c['v'] > 0) $lines[] = ['info', (string) $c['l'], sl_money($c['v'])];
    }
    $lines[] = ['dollar', 'Total', sl_money($total)];
    if ($rate > 0 && $total > 0) $lines[] = ['info', 'GHS', 'GH₵' . number_format($total * $rate, 2)];
    $d['lines'] = $lines;
    $d['weighed'] = (float) ($o->total_weight ?? 0) > 0;
    // The pre-alert this shipment was created from (prealert_id on the add form) or matched to later.
    $d['prealert'] = null;
    if (sl_columnExists('cdb_pre_alert', 'package_id')) {
        $pa = sl_row("SELECT pre_alert_id, tracking, provider_shop FROM cdb_pre_alert WHERE package_module = 'air' AND package_id = :id ORDER BY pre_alert_id DESC", [':id' => $id]);
        if ($pa) $d['prealert'] = ['id' => (int) $pa->pre_alert_id, 'tracking' => (string) $pa->tracking, 'shop' => (string) $pa->provider_shop];
    }
    require_once CDP_ROOT . '/views/sl/data/labels.php';
    $d['labelSize'] = sl_labelOptions()['big']['size'] === '12' ? '12' : '46';
    $d['labelUrl'] = 'shipping_label.php?id=' . $id;
    $d['printUrl'] = 'print_label_ship.php?id=' . $id;
    return $d;
}
