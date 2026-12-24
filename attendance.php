<?php
/**
 * Attendance module (HR & Payroll › Attendance): today, daily log, reports, punches, devices (ZKTeco ADMS),
 * staff mapping, shifts & rules, settings, and "My check-in" (phone check-in inside the office radius).
 * Logic: helpers/attendance.php. View: views/sl/pages/Attendance.php. Device endpoint: iclock.php.
 * Everyone on the staff gets "My check-in"; attendance_view (or hr_view / admin) sees everyone's
 * attendance; attendance_manage (or admin) manages devices, mapping, shifts, settings and corrections.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/rbac.php';
require_once 'helpers/attendance.php';
sl_gate();
if (sl_userIs('client')) { header('Location: error403.php'); exit; }

$uid = (int) $_SESSION['userid'];
$canView = att_can($user, 'view');
$canManage = att_can($user, 'manage');
try { att_db(); $ready = true; } catch (Throwable $e) { error_log('Attendance install: ' . $e->getMessage()); $ready = false; }

$sections = ['me' => 'My check-in'];
if ($canView) $sections = ['today' => 'Today', 'daily' => 'Daily log', 'reports' => 'Reports', 'punches' => 'Punches'] + $sections;
if ($canManage) $sections += ['devices' => 'Devices', 'mapping' => 'Staff mapping', 'shifts' => 'Shifts & rules', 'settings' => 'Settings'];
$view = (string) ($_GET['view'] ?? '');
if (!isset($sections[$view])) $view = $canView ? 'today' : 'me';
$flash = $_SESSION['att_flash'] ?? '';
unset($_SESSION['att_flash']);
$error = '';
$back = fn(string $v, array $q = []) => 'attendance.php?' . http_build_query(['view' => $v] + $q);
$dateOk = fn($v, $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? (string) $v : $d;

/* ------------------------------------------------------------------ actions */
if ($ready && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        if (!cdp_csrf_validate_request()) throw new DomainException('Your form expired. Reload the page and try again.');
        if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO) throw new DomainException('Changes are disabled in demo mode.');
        $op = (string) ($_POST['op'] ?? '');
        if (!$canManage) { http_response_code(403); throw new DomainException('Your role cannot change attendance set-up.'); }
        $txt = function (string $k, int $max, bool $req = false) { $v = trim((string) ($_POST[$k] ?? '')); if ($req && $v === '') throw new DomainException('Fill in ' . str_replace('_', ' ', $k) . '.'); if (mb_strlen($v) > $max) throw new DomainException(ucfirst(str_replace('_', ' ', $k)) . ' is too long.'); return $v; };
        $ret = $view;
        switch ($op) {
            case 'device_save':
                $id = (int) ($_POST['id'] ?? 0);
                $name = $txt('name', 120, true);
                $serial = strtoupper($txt('serial', 64, true));
                if (!preg_match('/^[A-Z0-9_-]{4,64}$/', $serial)) throw new DomainException('A serial number is 4–64 letters and numbers, as on the device label.');
                $branch = (int) ($_POST['branch_id'] ?? 0) ?: null;
                if ($id) {
                    att_q('UPDATE cdb_att_devices SET name=?, serial=?, branch_id=?, active=? WHERE id=?', [$name, $serial, $branch, !empty($_POST['active']) ? 1 : 0, $id]);
                } else {
                    if (att_val('SELECT id FROM cdb_att_devices WHERE serial=?', [$serial])) throw new DomainException('A device with serial ' . $serial . ' is already registered.');
                    att_q('INSERT INTO cdb_att_devices(name,serial,branch_id,created_by,created_at) VALUES(?,?,?,?,NOW())', [$name, $serial, $branch, $uid]);
                    $id = (int) att_db()->lastInsertId();
                    att_q('DELETE FROM cdb_att_unknown_devices WHERE serial=?', [$serial]);
                }
                att_audit($uid, 'device_saved', 'device', $id, ['name' => $name, 'serial' => $serial]);
                $_SESSION['att_flash'] = 'Device saved. Point it to this server in ADMS mode; it appears online at its next contact.';
                break;
            case 'device_ip':
                $id = (int) ($_POST['id'] ?? 0);
                $dev = att_q('SELECT * FROM cdb_att_devices WHERE id=?', [$id])->fetch(PDO::FETCH_ASSOC);
                if (!$dev) throw new DomainException('Device not found. Refresh the page.');
                if (!array_key_exists('allowed_ips', $dev)) throw new DomainException('This needs the database update 2026_12_24_attendance_device_ip.');
                $ips = att_ipListClean((string) ($_POST['allowed_ips'] ?? ''));
                att_q('UPDATE cdb_att_devices SET allowed_ips=?, refused_ip=NULL, refused_at=NULL, ip_before=NULL, ip_changed_at=NULL WHERE id=?', [$ips !== '' ? $ips : null, $id]);
                att_audit($uid, 'device_addresses', 'device', $id, ['serial' => $dev['serial'], 'from' => $dev['allowed_ips'], 'to' => $ips]);
                $_SESSION['att_flash'] = $ips === '' ? 'Saved. ' . $dev['name'] . ' is accepted from any address.'
                    : 'Saved. ' . $dev['name'] . ' is accepted only from ' . $ips . '.' . ($dev['ip'] && !att_ipAllowed($dev['ip'], $ips) ? ' It last connected from ' . $dev['ip'] . ', which is not in the list: it will be refused until you add that address.' : '');
                break;
            case 'device_delete':
                $id = (int) ($_POST['id'] ?? 0);
                $n = (int) att_val('SELECT COUNT(*) FROM cdb_att_punches WHERE device_id=?', [$id]);
                if ($n) {
                    att_q('UPDATE cdb_att_devices SET active=0 WHERE id=?', [$id]);
                    $_SESSION['att_flash'] = 'The device has ' . $n . ' punches on record, so it was switched off instead of deleted. Its logs are kept.';
                } else {
                    att_q('DELETE FROM cdb_att_devices WHERE id=?', [$id]);
                    $_SESSION['att_flash'] = 'Device deleted.';
                }
                att_audit($uid, 'device_deleted', 'device', $id, ['punches' => $n]);
                break;
            case 'push_users':
                $dev = att_q('SELECT * FROM cdb_att_devices WHERE id=? AND active=1', [(int) ($_POST['device_id'] ?? 0)])->fetch(PDO::FETCH_ASSOC);
                $devices = $dev ? [$dev] : att_rows('SELECT * FROM cdb_att_devices WHERE active=1');
                if (!$devices) throw new DomainException('Register an active device first.');
                $ids = array_map('intval', (array) ($_POST['users'] ?? []));
                if (!$ids) throw new DomainException('Choose at least one staff member to send.');
                $people = att_rows('SELECT m.user_id, m.pin, u.fname, u.lname FROM cdb_att_staff_map m JOIN cdb_users u ON u.id=m.user_id WHERE m.user_id IN (' . implode(',', $ids) . ')');
                if (!$people) throw new DomainException('Only mapped staff (with a device PIN) can be sent. Map them first.');
                $n = 0;
                foreach ($devices as $dv) foreach ($people as $pp) {
                    att_q("INSERT INTO cdb_att_commands(device_id,user_id,command,kind,status,created_by,created_at) VALUES(?,?,'','CREATEUSER','pending',?,NOW())", [$dv['id'], $pp['user_id'], $uid]);
                    $cid = (int) att_db()->lastInsertId();
                    att_q('UPDATE cdb_att_commands SET command=? WHERE id=?', [att_userCommand($cid, $pp['pin'], trim($pp['fname'] . ' ' . $pp['lname'])), $cid]);
                    $n++;
                }
                att_audit($uid, 'push_users', 'device', $dev['id'] ?? 'all', ['commands' => $n]);
                $_SESSION['att_flash'] = $n . ' command(s) queued. Each device collects them on its next check-in (usually within a minute); existing PINs on the device are overwritten.';
                break;
            case 'map_save':
                $target = (int) ($_POST['user_id'] ?? 0);
                $pin = $txt('pin', 32);
                if (!att_val('SELECT 1 FROM cdb_users WHERE id=? AND active=1', [$target])) throw new DomainException('Choose an active staff member.');
                if ($pin === '') {
                    att_q('DELETE FROM cdb_att_staff_map WHERE user_id=?', [$target]);
                    att_audit($uid, 'map_cleared', 'user', $target);
                    $_SESSION['att_flash'] = 'Mapping removed.';
                    break;
                }
                if (!preg_match('/^[A-Za-z0-9_-]{1,32}$/', $pin)) throw new DomainException('A device PIN is letters and numbers only, as on the device.');
                $other = att_val('SELECT user_id FROM cdb_att_staff_map WHERE pin=? AND user_id<>?', [$pin, $target]);
                if ($other) throw new DomainException('PIN ' . $pin . ' already belongs to another staff member. Each person needs a unique PIN.');
                att_q('INSERT INTO cdb_att_staff_map(user_id,pin,updated_by,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE pin=VALUES(pin),updated_by=VALUES(updated_by),updated_at=NOW()', [$target, $pin, $uid]);
                $days = att_relinkPin($pin, $target);
                att_audit($uid, 'mapped', 'user', $target, ['pin' => $pin, 'days_relinked' => $days]);
                $_SESSION['att_flash'] = 'Mapped to device PIN ' . $pin . ($days ? '. ' . $days . ' earlier day(s) of device punches were linked and recalculated.' : '.');
                break;
            case 'shift_save':
                $id = (int) ($_POST['id'] ?? 0);
                $name = $txt('name', 80, true);
                $st = $txt('start_time', 5, true); $en = $txt('end_time', 5, true);
                if (!preg_match('/^\d{2}:\d{2}$/', $st) || !preg_match('/^\d{2}:\d{2}$/', $en) || $st === $en) throw new DomainException('Enter a start and an end time (HH:MM) that differ.');
                $nums = [];
                foreach (['break_min' => [0, 240], 'grace_late_min' => [0, 240], 'grace_early_min' => [0, 240], 'half_day_pct' => [10, 90]] as $k => [$lo, $hi]) {
                    $v = (int) ($_POST[$k] ?? 0);
                    if ($v < $lo || $v > $hi) throw new DomainException(ucfirst(str_replace('_', ' ', $k)) . " must be between $lo and $hi.");
                    $nums[$k] = $v;
                }
                $days = array_values(array_intersect(array_map('intval', (array) ($_POST['workdays'] ?? [])), range(1, 7)));
                if (!$days) throw new DomainException('Choose at least one working day.');
                $default = !empty($_POST['is_default']) ? 1 : 0;
                if ($default) att_q('UPDATE cdb_att_shifts SET is_default=0');
                $vals = [$name, $st . ':00', $en . ':00', $nums['break_min'], $nums['grace_late_min'], $nums['grace_early_min'], $nums['half_day_pct'], implode(',', $days), $default];
                if ($id) att_q('UPDATE cdb_att_shifts SET name=?,start_time=?,end_time=?,break_min=?,grace_late_min=?,grace_early_min=?,half_day_pct=?,workdays=?,is_default=? WHERE id=?', array_merge($vals, [$id]));
                else { att_q('INSERT INTO cdb_att_shifts(name,start_time,end_time,break_min,grace_late_min,grace_early_min,half_day_pct,workdays,is_default,created_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())', $vals); $id = (int) att_db()->lastInsertId(); }
                if (!att_val('SELECT COUNT(*) FROM cdb_att_shifts WHERE is_default=1')) att_q('UPDATE cdb_att_shifts SET is_default=1 WHERE id=?', [$id]);
                att_audit($uid, 'shift_saved', 'shift', $id, ['values' => $vals]);
                $_SESSION['att_flash'] = 'Shift saved. New rules apply to days recalculated from now on; use “Recalculate” for earlier dates.';
                break;
            case 'shift_delete':
                $id = (int) ($_POST['id'] ?? 0);
                if ((int) att_val('SELECT is_default FROM cdb_att_shifts WHERE id=?', [$id])) throw new DomainException('Make another shift the default before deleting this one.');
                att_q('DELETE FROM cdb_att_shift_assign WHERE shift_id=?', [$id]);
                att_q('DELETE FROM cdb_att_shifts WHERE id=?', [$id]);
                att_audit($uid, 'shift_deleted', 'shift', $id);
                $_SESSION['att_flash'] = 'Shift deleted; its staff now follow the default shift.';
                break;
            case 'shift_assign':
                $sid = (int) ($_POST['shift_id'] ?? 0);
                if (!att_val('SELECT 1 FROM cdb_att_shifts WHERE id=?', [$sid])) throw new DomainException('Choose a shift.');
                $ids = array_map('intval', (array) ($_POST['users'] ?? []));
                if (!$ids) throw new DomainException('Choose at least one staff member.');
                foreach ($ids as $u) att_q('INSERT INTO cdb_att_shift_assign(user_id,shift_id,updated_by,updated_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE shift_id=VALUES(shift_id),updated_by=VALUES(updated_by),updated_at=NOW()', [$u, $sid, $uid]);
                att_audit($uid, 'shift_assigned', 'shift', $sid, ['users' => $ids]);
                $_SESSION['att_flash'] = count($ids) . ' staff member(s) assigned.';
                break;
            case 'settings_save':
                $r = (int) ($_POST['radius_m'] ?? 20); $acc = (int) ($_POST['max_accuracy_m'] ?? 50); $gap = (int) ($_POST['min_gap_min'] ?? 2);
                if ($r < 5 || $r > 1000) throw new DomainException('The check-in radius must be between 5 and 1,000 metres.');
                if ($acc < 5 || $acc > 500) throw new DomainException('The accuracy limit must be between 5 and 500 metres.');
                if ($gap < 0 || $gap > 120) throw new DomainException('The minimum gap must be between 0 and 120 minutes.');
                $old = ['radius_m' => att_setting('radius_m'), 'app_checkin' => att_setting('app_checkin')];
                foreach (['app_checkin' => !empty($_POST['app_checkin']) ? '1' : '0', 'radius_m' => (string) $r, 'max_accuracy_m' => (string) $acc, 'allow_unassigned_office' => !empty($_POST['allow_unassigned_office']) ? '1' : '0', 'min_gap_min' => (string) $gap] as $k => $v) att_settingSet($k, $v, $uid);
                att_audit($uid, 'settings', 'settings', 'attendance', ['before' => $old, 'radius_m' => $r]);
                $_SESSION['att_flash'] = 'Settings saved. Phone check-in now needs to be within ' . $r . ' m of an office.';
                break;
            case 'punch_add':
                $target = (int) ($_POST['user_id'] ?? 0);
                $time = str_replace('T', ' ', $txt('time', 19, true));
                if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $time)) throw new DomainException('Enter a date and time.');
                if ($time > date('Y-m-d H:i')) throw new DomainException('A punch cannot be in the future.');
                $note = $txt('note', 255, true);
                att_recordPunch(['source' => 'manual', 'key' => att_punchKey('manual', (string) $target, $time . ':00', bin2hex(random_bytes(6))), 'user_id' => $target, 'time' => $time . ':00', 'note' => $note, 'by' => $uid]);
                att_audit($uid, 'punch_added', 'user', $target, ['time' => $time, 'note' => $note]);
                $_SESSION['att_flash'] = 'Punch added and the day recalculated.';
                break;
            case 'punch_void':
                $id = (int) ($_POST['id'] ?? 0);
                $reason = $txt('reason', 255, true);
                $p = att_q('SELECT * FROM cdb_att_punches WHERE id=?', [$id])->fetch(PDO::FETCH_ASSOC);
                if (!$p) throw new DomainException('Punch not found.');
                att_q('UPDATE cdb_att_punches SET voided=1, note=CONCAT(COALESCE(note,""), " · voided: ", ?) WHERE id=?', [$reason, $id]);
                if ($p['user_id']) att_recomputeDay((int) $p['user_id'], att_workDateFor((int) $p['user_id'], $p['punched_at']));
                att_audit($uid, 'punch_voided', 'punch', $id, ['reason' => $reason, 'punch' => $p]);
                $_SESSION['att_flash'] = 'Punch voided (kept on record) and the day recalculated.';
                break;
            case 'recompute':
                $f = $dateOk($_POST['from'] ?? '', date('Y-m-d')); $t = $dateOk($_POST['to'] ?? '', date('Y-m-d'));
                if ($f > $t) [$f, $t] = [$t, $f];
                if ((new DateTime($f))->diff(new DateTime($t))->days > 92) throw new DomainException('Recalculate at most 93 days at a time.');
                $n = att_recomputeRange($f, $t);
                att_audit($uid, 'recompute', 'range', $f . '..' . $t, ['records' => $n]);
                $_SESSION['att_flash'] = $n . ' daily records recalculated.';
                break;
            default:
                throw new DomainException('Unknown action.');
        }
        header('Location: ' . $back($ret, array_intersect_key($_GET, array_flip(['from', 'to', 'staff', 'status', 'date']))), true, 303);
        exit;
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Attendance action: ' . $e->getMessage());
        $error = 'That could not be saved. Please try again.';
    }
}

/* --------------------------------------------------------------------- data */
$d = ['ready' => $ready, 'view' => $view, 'sections' => $sections, 'flash' => $flash, 'error' => $error, 'canView' => $canView, 'canManage' => $canManage, 'uid' => $uid];
if ($ready) {
    $today = date('Y-m-d');
    $from = $dateOk($_GET['from'] ?? '', date('Y-m-01'));
    $to = $dateOk($_GET['to'] ?? '', $today);
    if ($from > $to) [$from, $to] = [$to, $from];
    if ((new DateTime($from))->diff(new DateTime($to))->days > 92) $from = date('Y-m-d', strtotime($to . ' -92 days'));
    $d += ['from' => $from, 'to' => $to, 'shifts' => att_shifts()];
    $staffFilter = (int) ($_GET['staff'] ?? 0);
    $statusFilter = (string) ($_GET['status'] ?? '');
    $d['staffFilter'] = $staffFilter; $d['statusFilter'] = $statusFilter;

    switch ($view) {
        case 'today':
            $date = $dateOk($_GET['date'] ?? '', $today);
            $d['date'] = $date;
            $d['staff'] = att_today($date);
            $d['recent'] = att_rows("SELECT p.*, CONCAT(u.fname,' ',u.lname) name, u.avatar, dv.name device FROM cdb_att_punches p LEFT JOIN cdb_users u ON u.id=p.user_id LEFT JOIN cdb_att_devices dv ON dv.id=p.device_id WHERE p.voided=0 AND DATE(p.punched_at)=? ORDER BY p.punched_at DESC LIMIT 25", [$date]);
            $d['hourly'] = array_column(att_rows("SELECT HOUR(first_in) h, COUNT(*) n FROM cdb_att_daily WHERE work_date=? AND first_in IS NOT NULL GROUP BY h", [$date]), 'n', 'h');
            $d['devices'] = att_rows('SELECT * FROM cdb_att_devices WHERE active=1 ORDER BY name');
            break;
        case 'daily':
        case 'reports':
            att_recomputeRange($from, $to);
            $w = 'd.work_date BETWEEN ? AND ?'; $a = [$from, $to];
            if ($staffFilter) { $w .= ' AND d.user_id=?'; $a[] = $staffFilter; }
            $statusSql = ['late' => ' AND d.is_late=1', 'early' => ' AND d.is_early=1'];
            if (isset($statusSql[$statusFilter])) $w .= $statusSql[$statusFilter];
            elseif ($statusFilter !== '') { $w .= ' AND d.status=?'; $a[] = $statusFilter; }
            $staffIds = array_map('intval', array_column(att_staff(), 'id')) ?: [0];
            $w .= ' AND d.user_id IN (' . implode(',', $staffIds) . ')';
            $d['rows'] = att_rows("SELECT d.*, CONCAT(u.fname,' ',u.lname) name, u.avatar, s.name shift FROM cdb_att_daily d JOIN cdb_users u ON u.id=d.user_id LEFT JOIN cdb_att_shifts s ON s.id=d.shift_id WHERE $w ORDER BY d.work_date DESC, u.fname", $a);
            $d['staffList'] = att_staff();
            if (($_GET['export'] ?? '') === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="attendance-' . $view . '-' . $from . '-to-' . $to . '.csv"');
                $o = fopen('php://output', 'w');
                $safe = fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v;
                if ($view === 'daily') {
                    fputcsv($o, ['Date', 'Staff', 'Shift', 'First in', 'Last out', 'Worked (min)', 'Expected (min)', 'Variance (min)', 'Late (min)', 'Early exit (min)', 'Status', 'Late', 'Early exit', 'Sources']);
                    foreach ($d['rows'] as $r) fputcsv($o, array_map($safe, [$r['work_date'], $r['name'], $r['shift'], $r['first_in'], $r['last_out'], $r['worked_min'], $r['expected_min'], $r['variance_min'], $r['late_min'], $r['early_min'], att_statusLabel($r['status'])[0], $r['is_late'] ? 'Yes' : 'No', $r['is_early'] ? 'Yes' : 'No', $r['sources']]));
                } else {
                    fputcsv($o, ['Staff', 'Days', 'Present', 'Late', 'Early exits', 'Half days', 'Absent', 'Leave', 'No check-out', 'Worked (h)', 'Expected (h)', 'Variance (h)', 'Attendance %']);
                    foreach (att_summarise($d['rows']) as $r) fputcsv($o, array_map($safe, [$r['name'], $r['days'], $r['present'], $r['late'], $r['early'], $r['half_day'], $r['absent'], $r['leave'], $r['incomplete'], round($r['worked'] / 60, 2), round($r['expected'] / 60, 2), round($r['variance'] / 60, 2), $r['rate']]));
                }
                exit;
            }
            break;
        case 'punches':
            $w = 'p.punched_at BETWEEN ? AND ?'; $a = [$from . ' 00:00:00', $to . ' 23:59:59'];
            if ($staffFilter) { $w .= ' AND p.user_id=?'; $a[] = $staffFilter; }
            $src = (string) ($_GET['source'] ?? '');
            if (in_array($src, ['device', 'app', 'manual'], true)) { $w .= ' AND p.source=?'; $a[] = $src; }
            $d['source'] = $src;
            $d['rows'] = att_rows("SELECT p.*, CONCAT(u.fname,' ',u.lname) name, u.avatar, dv.name device, b.name office FROM cdb_att_punches p LEFT JOIN cdb_users u ON u.id=p.user_id LEFT JOIN cdb_att_devices dv ON dv.id=p.device_id LEFT JOIN cdb_staff_branches b ON b.id=p.branch_id WHERE $w ORDER BY p.punched_at DESC LIMIT 1000", $a);
            $d['unmapped'] = att_rows("SELECT p.pin, COUNT(*) n, MAX(p.punched_at) last, dv.name device FROM cdb_att_punches p LEFT JOIN cdb_att_devices dv ON dv.id=p.device_id WHERE p.user_id IS NULL AND p.pin IS NOT NULL GROUP BY p.pin, dv.name ORDER BY last DESC LIMIT 50");
            $d['staffList'] = att_staff();
            break;
        case 'devices':
            $d['devices'] = att_rows('SELECT dv.*, b.name branch, (SELECT COUNT(*) FROM cdb_att_punches p WHERE p.device_id=dv.id) punches, (SELECT COUNT(*) FROM cdb_att_device_users x WHERE x.device_id=dv.id) users FROM cdb_att_devices dv LEFT JOIN cdb_staff_branches b ON b.id=dv.branch_id ORDER BY dv.name');
            $d['unknown'] = att_rows('SELECT * FROM cdb_att_unknown_devices ORDER BY last_seen DESC LIMIT 20');
            $d['commands'] = att_rows("SELECT c.*, dv.name device, dv.serial, CONCAT(u.fname,' ',u.lname) name, u.avatar FROM cdb_att_commands c JOIN cdb_att_devices dv ON dv.id=c.device_id LEFT JOIN cdb_users u ON u.id=c.user_id ORDER BY c.id DESC LIMIT 100");
            $d['branches'] = att_branches();
            $d['staffList'] = att_staff();
            $d['host'] = (string) ($_SERVER['HTTP_HOST'] ?? 'your-domain');
            $d['https'] = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            break;
        case 'mapping':
            $d['staffList'] = att_staff();
            $d['deviceUsers'] = att_rows('SELECT x.pin, x.name, dv.name device FROM cdb_att_device_users x JOIN cdb_att_devices dv ON dv.id=x.device_id ORDER BY x.pin');
            $d['lastPunch'] = array_column(att_rows('SELECT user_id, MAX(punched_at) last FROM cdb_att_punches WHERE user_id IS NOT NULL AND source="device" GROUP BY user_id'), 'last', 'user_id');
            break;
        case 'shifts':
            $d['staffList'] = att_staff();
            break;
        case 'settings':
            $d['offices'] = att_branches();
            $d['audit'] = att_rows("SELECT a.*, CONCAT(u.fname,' ',u.lname) who FROM cdb_att_audit a LEFT JOIN cdb_users u ON u.id=a.actor ORDER BY a.id DESC LIMIT 40");
            break;
        case 'me':
            att_recomputeRange(date('Y-m-d', strtotime('-13 days')), $today, [$uid]);
            $d['history'] = att_rows('SELECT d.*, s.name shift FROM cdb_att_daily d LEFT JOIN cdb_att_shifts s ON s.id=d.shift_id WHERE d.user_id=? AND d.work_date>=? ORDER BY d.work_date DESC', [$uid, date('Y-m-d', strtotime('-13 days'))]);
            $d['todayPunches'] = att_rows('SELECT p.*, dv.name device, b.name office FROM cdb_att_punches p LEFT JOIN cdb_att_devices dv ON dv.id=p.device_id LEFT JOIN cdb_staff_branches b ON b.id=p.branch_id WHERE p.user_id=? AND p.voided=0 AND DATE(p.punched_at)=? ORDER BY p.punched_at', [$uid, $today]);
            $d['myOffices'] = att_officesFor($uid);
            break;
    }
}

sl_render('Attendance', ['id' => 'attendance', 'title' => ($sections[$view] ?? 'Attendance') . ' · Attendance', 'board' => 'Attendance', 'wide' => true, 'navCollapsed' => $view !== 'me',
    'styles' => ['assets/swiftlane/accounting.css'], 'scripts' => ['dataJs/sl/attendance.js']], $d);
