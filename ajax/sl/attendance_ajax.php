<?php
/**
 * Attendance › My check-in (phone or computer, no device needed).
 *   POST op=checkin  lat, lng, accuracy, direction (in|out)  → records a punch when the person is
 *        within the Attendance radius (Settings, default 20 m) of one of their offices.
 *   GET  op=status   → today's record for the signed-in person.
 * CSRF on POST. The location and the distance to the office are stored with the punch.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/attendance.php';
require_login();
header('Cache-Control: no-store');
if (sl_userIs('client')) sl_json(['success' => false, 'message' => 'Staff only.'], 403);
$uid = (int) $_SESSION['userid'];
$op = (string) ($_POST['op'] ?? $_GET['op'] ?? '');
try {
    att_db();
    if ($op === 'status') {
        $r = att_recomputeDay($uid, date('Y-m-d'));
        [$label] = att_statusLabel($r['status']);
        sl_json(['success' => true, 'status' => $r['status'], 'label' => $label, 'first_in' => $r['first_in'], 'last_out' => $r['last_out'], 'worked' => att_fmtMin((int) $r['worked_min'])]);
    }
    if ($op !== 'checkin' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') sl_json(['success' => false, 'message' => 'Unknown request.'], 400);
    if (!cdp_csrf_validate_request()) sl_json(['success' => false, 'message' => 'Your page expired. Reload and try again.'], 419);
    if (att_setting('app_checkin', '1') !== '1') sl_json(['success' => false, 'message' => 'Phone check-in is switched off. Use the office device.'], 403);
    $num = fn($k) => isset($_POST[$k]) && is_numeric($_POST[$k]) ? (float) $_POST[$k] : null;
    $lat = $num('lat'); $lng = $num('lng'); $acc = $num('accuracy');
    $dir = ($_POST['direction'] ?? 'in') === 'out' ? 'out' : 'in';
    $radius = max(5, (int) att_setting('radius_m', '20'));
    $dec = att_geoDecide(att_officesFor($uid), $lat, $lng, $acc, $radius, max(5, (int) att_setting('max_accuracy_m', '50')));
    if (!$dec['ok']) {
        att_audit($uid, 'checkin_denied', 'user', $uid, ['reason' => $dec['reason'], 'distance_m' => $dec['distance_m'], 'accuracy' => $acc]);
        sl_json(['success' => false, 'message' => $dec['reason'], 'distance_m' => $dec['distance_m']], 422);
    }
    $recent = att_val('SELECT punched_at FROM cdb_att_punches WHERE user_id=? AND voided=0 AND punched_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE) ORDER BY punched_at DESC LIMIT 1', [$uid]);
    if ($recent) sl_json(['success' => false, 'message' => 'You just checked ' . $dir . ' at ' . date('H:i', strtotime($recent)) . '.'], 409);
    $now = date('Y-m-d H:i:s');
    att_recordPunch(['source' => 'app', 'key' => att_punchKey('app', (string) $uid, $now), 'user_id' => $uid, 'time' => $now, 'direction' => $dir,
        'lat' => round($lat, 7), 'lng' => round($lng, 7), 'accuracy_m' => $acc === null ? null : (int) round($acc), 'distance_m' => $dec['distance_m'], 'branch_id' => $dec['office']['branch_id'] ?? null, 'by' => $uid]);
    $r = att_recomputeDay($uid, att_workDateFor($uid, $now));
    [$label] = att_statusLabel($r['status']);
    sl_json(['success' => true, 'message' => 'Checked ' . $dir . ' at ' . date('H:i') . ' · ' . ($dec['office']['name'] ?? 'office') . ' (' . $dec['distance_m'] . ' m away).' . ($dir === 'in' && $r['is_late'] ? ' You are ' . att_fmtMin((int) $r['late_min']) . ' late.' : ''),
        'status' => $r['status'], 'label' => $label, 'first_in' => $r['first_in'], 'last_out' => $r['last_out'], 'worked' => att_fmtMin((int) $r['worked_min'])]);
} catch (Throwable $e) {
    error_log('Attendance ajax: ' . $e->getMessage());
    sl_json(['success' => false, 'message' => 'Attendance is temporarily unavailable. Please try again.'], 503);
}
