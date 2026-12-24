<?php
/** The customer's home, phone and tablet: what is ready, what needs them, and the address to ship to. From $d = sl_clientDashboardData(). */
$uid = (int) ($d['uid'] ?? 0);
$unread = (int) sl_scalar('SELECT COUNT(*) FROM cdb_notifications_users JOIN cdb_notifications USING (notification_id) WHERE cdb_notifications_users.user_id = :u AND notification_read = 0', [':u' => $uid]);
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
// The parcels waiting at the hub (own rows only): the first one is the card at the top.
$readyN = (int) ($d['ready'] ?? 0);
$ready = $readyN > 0 ? sl_portalShipments($uid, 1, 0, '', 'ready')[0] ?? null : null;
// The same colour for a status as in the parcel lists (sl_customerTone); the rows carry its words only.
$tones = [];
for ($i = 32; $i > 0; $i--) if (($l = sl_customerStatus($i)['label']) !== 'Unknown') $tones[$l] = ['sky' => 'air', 'ok' => 'ok', 'bad' => 'bad', 'gr' => 'gr', '' => 'am'][sl_customerTone($i)];
$st = fn(array $r): string => $tones[$r['st']] ?? 'gr';
$act = (array) ($d['parcelActivity'] ?? []);
$week = array_slice($act, -7, 7, true);
$weekTop = max(5, ...array_values($week ?: [0]));
$weekSum = array_sum($week);
$prevSum = array_sum(array_slice($act, 0, 7));
$rate = (float) ($core->exchange_rate ?? 0);
$addrs = (array) ($d['addresses'] ?? []);
$addr = $addrs[0] ?? null;
$ship = $d['mobileRows'][0] ?? null; // newest parcel still on its way
// What needs the customer: parcels to collect, then bills, deliveries and pre-alerts (helpers/customer_actions.php).
$todo = !empty($d['nextActions']['allowed']) ? array_values((array) $d['nextActions']['items']) : [];
$needs = $readyN + count($todo);
$first = $ready ? null : array_shift($todo);
$where = function (array $r) use ($d): array {
    // Four plain steps for the journey dots, from the parcel's own status.
    if (stripos($r['st'], 'ready') !== false) return [['Received', 'Landed', 'Ready', 'Collected'], 2];
    $row = sl_row('SELECT status_courier FROM ' . ($r['src'] === 'air' ? 'cdb_add_order' : 'cdb_customers_packages') . ' WHERE order_id = :id AND sender_id = :u', [':id' => $r['oid'], ':u' => (int) $d['uid']]);
    $i = (int) (sl_trackSteps((int) ($row->status_courier ?? 1), $r['mode'] === 'Air')['index'] ?? 0);
    return [['Registered', 'Packed', 'In transit', 'In Accra', 'Delivered'], $i];
};
// The greeting uses one word: the first part of the first name, in normal case (HENRY NTIAKO AYI -> Henry).
$cuteFirst = (string) (preg_split('/\s+/u', trim((string) ($d['first'] ?? '')))[0] ?? '');
$cuteFirst = $cuteFirst !== '' ? mb_convert_case(mb_strtolower($cuteFirst), MB_CASE_TITLE, 'UTF-8') : 'there';
$rows = (array) ($d['mobileRows'] ?? []);
if (!$rows) $rows = array_slice((array) ($d['rows'] ?? []), 0, 3);
$fields = [];
if ($addr) {
    $city = trim($addr['city'] . ' ' . $addr['zip']); $fields = array_filter([
    'Name' => $addr['recipient'] . ($addr['hasLocker'] || ($d['locker'] ?? '') === '' ? '' : ' (' . $d['locker'] . ')'),
    'Address' => trim(implode(', ', array_filter($addr['lines'], fn($l) => $l !== $city)), " ·\u{00B7}"),
    'Suite' => $addr['hasLocker'] || ($d['locker'] ?? '') === '' ? '' : 'Suite ' . $d['locker'],
    'City and ZIP' => $city, 'Phone' => $addr['phone'],
], fn($v) => trim((string) $v) !== '');
}
