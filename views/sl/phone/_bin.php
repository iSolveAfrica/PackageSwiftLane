<?php
/** Bin on phones and tablets: the list, its icons, names and dates. Needs $d and $user. */
$f = $d['f']; $st = $d['stats']; $k = in_array($f['status'], ['restored', 'purged'], true) ? $f['status'] : 'binned';
$list = $d['list'] ?: rb_listBatches($user, ['status' => $k] + $f);
if ($f['status'] === 'all') $list = rb_listBatches($user, ['status' => 'binned'] + $f);
$url = fn(array $p) => 'recycle_bin.php?' . http_build_query(array_filter($p + ['status' => $k, 'q' => $f['q']], fn($v) => $v !== '' && $v !== null));
$icon = function (string $t): string {
    foreach (['add_order' => 'plane', 'courier' => 'plane', 'customers_packages' => 'ship', 'consolidate' => 'layers', 'pre_alert' => 'bell', 'message' => 'message', 'conversation' => 'message', 'campaign' => 'send', 'setting' => 'sliders', 'scan' => 'scan', 'waybill' => 'file', 'exception' => 'alert', 'quer' => 'search', 'zone' => 'pin', 'pickup_code' => 'key', 'users' => 'user', 'recipient' => 'user', 'employee' => 'user', 'hr_' => 'users', 'payment' => 'receipt', 'charge' => 'receipt',
        'invoice' => 'receipt', 'delivery' => 'truck', 'rider' => 'truck', 'ticket' => 'ticket', 'address' => 'pin', 'office' => 'warehouse', 'branch' => 'warehouse', 'warehouse' => 'warehouse', 'file' => 'file', 'notif' => 'bell', 'notice' => 'bell', 'news' => 'news', 'promo' => 'tag'] as $m => $i) if (strpos($t, $m) !== false) return $i;
    return 'box';
};
$who = fn($n) => trim((string) $n) !== '' && stripos((string) $n, 'database:') !== 0 ? explode(' ', trim((string) $n))[0] : 'the system';
$when = fn($t) => $t ? (date('Y-m-d', strtotime($t)) === date('Y-m-d') ? date('H:i', strtotime($t)) : (strtotime($t) > time() - 6 * 86400 ? date('D H:i', strtotime($t)) : sl_date($t, 'M j, Y'))) : '';
$plural = fn(string $w, int $n) => $n === 1 ? $w : (preg_match('/(s|x|history|tracking|staff|news)$/i', $w) ? $w : (preg_match('/[^aeiou]y$/i', $w) ? substr($w, 0, -1) . 'ies' : $w . 's'));
$back = function (array $r) use ($plural, &$names): string { // "2 shipment items and 1 charge / payment"
    $a = [];
    foreach ($r['parts'] as $p) { $n = $p['n'] - ($p['table'] === $r['main_table'] ? 1 : 0); if ($n > 0) $a[] = $n . ' ' . (strpos($l = $names[$p['table']] ?? $p['label'], 'Mr.') === 0 ? $plural($l, $n) : lcfirst($plural($l, $n))); }
    $last = array_pop($a);
    return $a ? implode(', ', $a) . ' and ' . $last : (string) $last;
};
// Plain names for records rb_tableLabel() only knows by their table
$names = ['cdb_users' => 'Account', 'cdb_ai_messages' => 'Mr. GEE message', 'cdb_ai_conversations' => 'Mr. GEE chat', 'cdb_cs_messages' => 'Support message', 'cdb_cs_tasks' => 'Support follow-up', 'cdb_cs_rules' => 'Support rule', 'cdb_cs_kb' => 'Help article', 'cdb_comm_campaigns' => 'Campaign', 'cdb_sl_settings' => 'Setting',
    'cdb_log_saved_queries' => 'Saved log search', 'cdb_hr_payslips' => 'Payslip', 'cdb_warehouse_scans' => 'Warehouse scan', 'cdb_rider_scans' => 'Rider scan', 'cdb_delivery_offers' => 'Delivery offer', 'cdb_delivery_events' => 'Delivery step', 'cdb_delivery_zones' => 'Delivery area', 'cdb_pickup_code_items' => 'Pickup code parcel',
    'cdb_cargo_exceptions' => 'Cargo exception', 'cdb_department_members' => 'Department member', 'cdb_staff_branches' => 'Staff branch'];
$name = function (array $r) use ($names): string {
    $l = trim((string) $r['label']);
    if ($r['main_table'] === 'cdb_sl_settings') $l = ucfirst(str_replace('_', ' ', ltrim($l, '#')));
    return trim(($names[$r['main_table']] ?? preg_replace('/^Hr /', 'HR ', $r['type'])) . ' ' . $l);
};
