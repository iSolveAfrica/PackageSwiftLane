<?php
// Work sign-in, activity ping and idle sign-out (helpers/hr_access.php).
require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/hr_access.php');
require_login();

$out = function (array $b, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($b);
    exit;
};
$action = (string) ($_GET['action'] ?? '');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $out(['ok' => false, 'error' => 'Use POST.'], 405);
}
[$rank, $agency] = hr_accessRank();
$cfg = hr_accessConfig(true);
$applies = hr_accessApplies($rank, $agency, $cfg);

switch ($action) {
    case 'check':
        if (!$cfg['geo'] || !$applies) {
            $_SESSION['hr_geo_ok'] = 'exempt';
            $out(['ok' => true, 'redirect' => 'index.php', 'message' => 'Signed in.']);
        }
        $offices = hr_accessOffices((int) $_SESSION['userid'], $cfg);
        $lat = $_POST['lat'] ?? null;
        $lng = $_POST['lng'] ?? null;
        $acc = (int) ($_POST['accuracy'] ?? 0);
        $dec = hr_geoDecide($offices, $lat, $lng, $acc, $cfg);
        $rec = ['branch_id' => $dec['branch_id'], 'lat' => is_numeric($lat) ? (float) $lat : null, 'lng' => is_numeric($lng) ? (float) $lng : null, 'accuracy_m' => $acc ?: null, 'distance_m' => $dec['distance_m']];
        if (!$dec['ok']) {
            $rec['status'] = 'denied';
            $rec['note'] = $dec['reason'];
            // denied attempts are kept for the attendance report, but do not close an open session
            require_once __DIR__ . '/../../helpers/ops_db.php';
            cdp_opsX("INSERT INTO cdb_hr_attendance (user_id, branch_id, work_date, status, sign_in_at, lat, lng, accuracy_m, distance_m, ip, user_agent, note, created_at)
                      VALUES (:u, :b, CURDATE(), 'denied', NOW(), :lat, :lng, :acc, :d, :ip, :ua, :n, NOW())", [':u' => (int) $_SESSION['userid'], ':b' => $rec['branch_id'], ':lat' => $rec['lat'],
                ':lng' => $rec['lng'], ':acc' => $rec['accuracy_m'], ':d' => $rec['distance_m'], ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                ':ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 190), ':n' => $dec['reason']]);
            $msg = [
                'outside' => 'You are about ' . ($dec['distance_m'] >= 1000 ? round($dec['distance_m'] / 1000, 1) . ' km' : $dec['distance_m'] . ' m') . ' from ' . $dec['office'] . '. Sign in when you are within ' . ($dec['radius_m'] ?? $cfg['radius_m']) . ' m of the office.',
                'low_accuracy' => 'Your location is not precise enough (about ' . (int) ($dec['accuracy_m'] ?? $acc) . ' m). Turn on GPS / precise location, step near a window and try again.',
                'no_location' => 'Your location could not be read. Allow location for this site and try again.',
                'no_office' => 'No office location is set for you yet. Ask HR to assign your office.',
            ][$dec['reason']] ?? 'Not signed in.';
            $out(['ok' => false, 'error' => $msg, 'reason' => $dec['reason'], 'distance_m' => $dec['distance_m']], 403);
        }
        $rec['status'] = $dec['reason'] === 'no_office' ? 'exempt' : 'ok';
        hr_accessOpen($rec);
        $_SESSION['hr_geo_ok'] = 'office:' . (int) $dec['branch_id'];
        $_SESSION['hr_last_active'] = time();
        require_once __DIR__ . '/../../helpers/activity_log.php';
        if (function_exists('cdp_activityLog')) {
            cdp_activityLog(['module' => 'hrm', 'verb' => 'login', 'action' => 'hrm.attendance.signin', 'summary' => 'Signed in for work at ' . ($dec['office'] ?: 'office') . ($dec['distance_m'] !== null ? ' (' . $dec['distance_m'] . ' m)' : ''),
                'entity_type' => 'user', 'entity_id' => (int) $_SESSION['userid']]);
        }
        $next = (string) ($_SESSION['hr_signin_next'] ?? '');
        unset($_SESSION['hr_signin_next']);
        $next = ($next !== '' && preg_match('~^/[A-Za-z0-9_./?=&%-]*$~', $next) && strpos($next, '//') === false && strpos($next, 'hr_signin') === false) ? $next : 'index.php';
        $out(['ok' => true, 'redirect' => $next, 'message' => 'Signed in for work at ' . ($dec['office'] ?: 'the office') . '.']);

    case 'ping':
        $_SESSION['hr_last_active'] = time();
        if (!empty($_SESSION['hr_attendance_id'])) {
            require_once __DIR__ . '/../../helpers/ops_db.php';
            cdp_opsX("UPDATE cdb_hr_attendance SET last_seen_at = NOW() WHERE id = :id AND sign_out_at IS NULL", [':id' => (int) $_SESSION['hr_attendance_id']]);
        }
        $out(['ok' => true]);

    case 'idle':
        if ($applies && $cfg['idle']) {
            hr_accessEnd('idle', (int) ($_SESSION['hr_last_active'] ?? time()));
        }
        $out(['ok' => true, 'redirect' => 'login.php?idle=1']);
}
$out(['ok' => false, 'error' => 'Unknown action.'], 400);
