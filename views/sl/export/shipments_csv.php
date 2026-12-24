<?php
/** CSV export of the filtered air shipment list (same filters as the page). */
require_once CDP_ROOT . '/helpers/activity_log.php';
// In batches of 1,000, so that a list of thousands does not have to fit in memory at once.
$_GET['page'] = 1;
$d = sl_airShipmentsData($user, $core);
if (function_exists('cdp_activityLogDocument')) {
    cdp_activityLogDocument();
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // a long export must not hold up this person's other pages
set_time_limit(300);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="shipments-' . date('Ymd') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Tracking', 'Carrier tracking', 'Date & time', 'Sender', 'Locker', 'Recipient', 'ETA', 'Weight', 'Total', 'Payment', 'Status']);
for ($p = 1, $n = 0; $d['rows']; $p++) {
    foreach ($d['rows'] as $r) {
        fputcsv($out, [$r['track'], $r['carrier'], $r['date'] . ($r['time'] ? ' ' . $r['time'] : ''), $r['sender'], $r['from'], $r['name'], $r['eta'], $r['kg'], $r['total'], $r['pay'], $r['st']]);
    }
    $n += count($d['rows']);
    if (count($d['rows']) < $d['per'] || $n >= SL_EXPORT_MAX) break;
    $_GET['page'] = $p + 1;
    $d = sl_airShipmentsData($user, $core);
}
sl_exportLeftOut($out, $d['count'], $n);
fclose($out);
