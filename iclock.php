<?php
/**
 * ZKTeco ADMS push endpoint (Attendance module). Devices in ADMS / Cloud Server mode call:
 *   GET  /iclock/cdata?SN=…&options=all      → device options (handshake)
 *   POST /iclock/cdata?SN=…&table=ATTLOG     → attendance logs (PIN, time, status, verify)
 *   POST /iclock/cdata?SN=…&table=OPERLOG    → operation log incl. USER lines (device users)
 *   POST /iclock/cdata?SN=…&table=USERINFO   → device users
 *   GET  /iclock/getrequest?SN=…             → next queued command (or OK)
 *   POST /iclock/devicecmd?SN=…              → command results (ID=…&Return=…&CMD=…)
 * The rewrite in .htaccess maps /iclock/<op> to iclock.php?op=<op>. Only devices whose serial
 * number is registered (Attendance › Devices) are accepted; unknown serials are listed for the
 * administrator and their logs are refused, so the device keeps them and re-sends once added.
 * A device can be limited to its office's addresses (allowed_ips); empty means any address.
 * Punches are idempotent: the same log line sent twice stores one punch.
 */
require_once __DIR__ . '/loader.php';
require_once __DIR__ . '/helpers/attendance.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
if (function_exists('cdp_reqmSkip')) cdp_reqmSkip();

$op = strtolower((string) ($_GET['op'] ?? ''));
if ($op === '') {
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (preg_match('~/iclock/([a-z]+)~i', $path, $m)) $op = strtolower($m[1]);
}
$sn = trim((string) ($_GET['SN'] ?? $_GET['sn'] ?? ''));
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
if ($sn === '' || !preg_match('/^[A-Za-z0-9_-]{4,64}$/', $sn)) { http_response_code(400); exit('Missing serial number'); }

try {
    $dev = att_q('SELECT * FROM cdb_att_devices WHERE serial=?', [$sn])->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('iclock: ' . $e->getMessage());
    http_response_code(503); exit('Unavailable');
}
if (!$dev || !(int) $dev['active']) {
    att_q('INSERT INTO cdb_att_unknown_devices(serial,ip,first_seen,last_seen) VALUES(?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE ip=VALUES(ip),last_seen=NOW(),hits=hits+1', [$sn, $ip]);
    http_response_code(403);
    exit('Device not registered');
}
// Optional address check, set per device on Attendance > Devices. The connection's own address is used, as everywhere
// else in the app: a forwarded-for header can be written by the caller. A refused device keeps its logs and sends them again.
if (array_key_exists('allowed_ips', $dev)) {
    if (!att_ipAllowed($ip, $dev['allowed_ips'])) {
        // devices call every few seconds: one log line per address and hour
        if ($dev['refused_ip'] !== $ip || !att_val('SELECT refused_at > NOW() - INTERVAL 1 HOUR FROM cdb_att_devices WHERE id=?', [$dev['id']])) {
            att_audit(0, 'device_refused_address', 'device', $dev['id'], ['serial' => $sn, 'ip' => $ip]);
            error_log('iclock: device ' . $sn . ' refused, address ' . $ip . ' is not in its allowed list');
            att_q('UPDATE cdb_att_devices SET refused_ip=?, refused_at=NOW() WHERE id=?', [$ip, $dev['id']]);
        }
        http_response_code(403);
        exit('Address not allowed');
    }
    if ((string) $dev['ip'] !== '' && $dev['ip'] !== $ip) {
        att_q('UPDATE cdb_att_devices SET ip_before=ip, ip_changed_at=NOW() WHERE id=?', [$dev['id']]);
        att_audit(0, 'device_address_changed', 'device', $dev['id'], ['serial' => $sn, 'from' => $dev['ip'], 'to' => $ip]);
    }
}
att_q('UPDATE cdb_att_devices SET last_seen=NOW(), ip=? WHERE id=?', [$ip, $dev['id']]);
$body = (string) file_get_contents('php://input');
if (strlen($body) > 2000000) { http_response_code(413); exit('Too large'); }

switch ($op) {
    case 'cdata':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            if (!empty($_GET['pushver']) || isset($_GET['options'])) {
                $fw = trim((string) ($_GET['pushver'] ?? ''));
                if ($fw !== '') att_q('UPDATE cdb_att_devices SET firmware=? WHERE id=?', [mb_substr($fw, 0, 120), $dev['id']]);
            }
            echo "GET OPTION FROM: {$sn}\nATTLOGStamp=None\nOPERLOGStamp=9999\nATTPHOTOStamp=None\nErrorDelay=30\nDelay=10\nTransTimes=00:00;14:05\nTransInterval=1\nTransFlag=TransData AttLog OpLog EnrollUser ChgUser\nTimeZone=0\nRealtime=1\nEncrypt=None\n";
            exit;
        }
        $table = strtoupper((string) ($_GET['table'] ?? ''));
        if ($table === 'ATTLOG') {
            $n = 0;
            foreach (att_parseAttlog($body) as [$pin, $time, $status, $verify]) {
                $dir = in_array($status, [0, 3, 4], true) ? 'in' : (in_array($status, [1, 2, 5], true) ? 'out' : 'auto');
                if (att_recordPunch(['source' => 'device', 'key' => att_punchKey('device', $sn . ':' . $pin, $time), 'device_id' => (int) $dev['id'], 'pin' => $pin, 'time' => $time, 'direction' => $dir, 'verify' => (string) $verify])) $n++;
            }
            att_q('UPDATE cdb_att_devices SET last_log=NOW() WHERE id=?', [$dev['id']]);
            echo 'OK: ' . count(att_parseAttlog($body));
            exit;
        }
        if ($table === 'OPERLOG' || $table === 'USERINFO') {
            foreach (att_parseUsers($body) as [$pin, $name, $pri, $card]) {
                att_q('INSERT INTO cdb_att_device_users(device_id,pin,name,privilege,card,updated_at) VALUES(?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE name=VALUES(name),privilege=VALUES(privilege),card=VALUES(card),updated_at=NOW()', [$dev['id'], $pin, $name, $pri, $card]);
            }
            echo 'OK: ' . max(1, substr_count($body, "\n"));
            exit;
        }
        echo 'OK';
        exit;

    case 'getrequest':
        $cmd = att_q("SELECT * FROM cdb_att_commands WHERE device_id=? AND status='pending' ORDER BY id LIMIT 1", [$dev['id']])->fetch(PDO::FETCH_ASSOC);
        if (!$cmd) { echo 'OK'; exit; }
        att_q("UPDATE cdb_att_commands SET status='sent', sent_at=NOW() WHERE id=? AND status='pending'", [$cmd['id']]);
        echo $cmd['command'] . "\n";
        exit;

    case 'devicecmd':
        foreach (preg_split('/\r\n|\r|\n/', trim($body)) as $line) {
            parse_str(str_replace('&amp;', '&', trim($line)), $r);
            $id = (int) ($r['ID'] ?? 0);
            if (!$id) continue;
            $ok = (string) ($r['Return'] ?? '') === '0';
            att_q('UPDATE cdb_att_commands SET status=?, return_code=?, ' . ($ok ? 'executed_at' : 'failed_at') . '=NOW() WHERE id=? AND device_id=?', [$ok ? 'executed' : 'failed', mb_substr((string) ($r['Return'] ?? ''), 0, 20), $id, $dev['id']]);
        }
        echo 'OK';
        exit;

    default:
        echo 'OK';
}
