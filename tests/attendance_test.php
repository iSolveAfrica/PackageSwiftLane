<?php
/**
 * Attendance tests.
 *   php tests/attendance_test.php                          → pure engine tests (no database)
 *   ATT_TEST_DB=acc_test ATT_TEST_USER=acct ATT_TEST_PASS=acct php tests/attendance_test.php
 *                                                          → also the database flow (throwaway database: tables are dropped)
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('CDP_ROOT', dirname(__DIR__));
$pass = 0; $fail = 0;
function ok($c, $n) { global $pass, $fail; if ($c) { $pass++; echo "  ok   $n\n"; } else { $fail++; echo "  FAIL $n\n"; } }
$db = getenv('ATT_TEST_DB') ?: '';
if ($db !== '') {
    class Conexion { public $dbh; public function __construct() { $this->dbh = new PDO('mysql:host=' . (getenv('ATT_TEST_HOST') ?: '127.0.0.1') . ';dbname=' . getenv('ATT_TEST_DB') . ';charset=utf8mb4', getenv('ATT_TEST_USER') ?: 'root', getenv('ATT_TEST_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]); } }
}
require CDP_ROOT . '/helpers/attendance.php';

$shift = ['id' => 1, 'name' => 'Day', 'start_time' => '08:00:00', 'end_time' => '17:00:00', 'break_min' => 60, 'grace_late_min' => 10, 'grace_early_min' => 10, 'half_day_pct' => 50, 'workdays' => '1,2,3,4,5'];
$mon = '2026-11-30'; $sat = '2026-12-05'; $late = '2026-12-31 23:00:00';

echo "Consolidation\n";
$c = att_consolidate(["$mon 07:55:00", "$mon 17:05:00"], $shift, $mon, false, $late);
ok($c['status'] === 'present' && !$c['is_late'] && !$c['is_early'], 'on time in and out = present');
ok($c['worked_min'] === 490 && $c['expected_min'] === 480 && $c['variance_min'] === 10, 'worked 9h10 − 1h break = 8h10, +10m variance (' . $c['worked_min'] . ')');
$c = att_consolidate(["$mon 08:09:00", "$mon 17:00:00"], $shift, $mon, false, $late);
ok(!$c['is_late'] && $c['late_min'] === 9, 'arriving 9 min late is inside the 10 min grace');
$c = att_consolidate(["$mon 08:25:00", "$mon 17:00:00"], $shift, $mon, false, $late);
ok($c['is_late'] && $c['late_min'] === 25 && $c['status'] === 'present', 'arriving 25 min late is flagged late, still present');
$c = att_consolidate(["$mon 08:00:00", "$mon 16:30:00"], $shift, $mon, false, $late);
ok($c['is_early'] && $c['early_min'] === 30, 'leaving 30 min early is flagged an early exit');
$c = att_consolidate(["$mon 08:00:00", "$mon 11:00:00"], $shift, $mon, false, $late);
ok($c['status'] === 'half_day' && $c['worked_min'] === 180, 'three hours of an eight-hour day = half day');
$c = att_consolidate(["$mon 08:00:00", "$mon 12:05:00"], $shift, $mon, false, $late);
ok($c['status'] === 'half_day' && $c['worked_min'] === 185, '4h05 span minus the 1h break = 185 min, under half of 8h = half day');
$c = att_consolidate(["$mon 08:00:00", "$mon 13:30:00"], $shift, $mon, false, $late);
ok($c['status'] === 'present' && $c['worked_min'] === 270 && $c['is_early'], '5h30 span − break = 270 min (over half) = present with an early exit');
$c = att_consolidate([], $shift, $mon, false, $late);
ok($c['status'] === 'absent' && $c['variance_min'] === -480, 'no punch on a workday = absent, −8h');
$c = att_consolidate([], $shift, $mon, true, $late);
ok($c['status'] === 'leave' && $c['variance_min'] === 0, 'no punch on approved leave = leave');
$c = att_consolidate([], $shift, $sat, false, $late);
ok($c['status'] === 'off', 'Saturday without punches = day off');
$c = att_consolidate(["$sat 09:00:00", "$sat 13:00:00"], $shift, $sat, false, $late);
ok($c['status'] === 'extra' && $c['variance_min'] === $c['worked_min'], 'worked Saturday = worked day off, all hours are plus');
$c = att_consolidate(["$mon 08:00:00"], $shift, $mon, false, "$mon 11:00:00");
ok($c['status'] === 'working', 'checked in, day not over = at work');
$c = att_consolidate(["$mon 08:00:00", "$mon 12:00:00"], $shift, $mon, false, "$mon 13:00:00");
ok($c['status'] === 'out', 'left at noon while the day is still running = checked out (becomes half day after the shift)');
$c = att_consolidate(["$mon 08:00:00"], $shift, $mon, false, $late);
ok($c['status'] === 'incomplete', 'checked in, never out, day over = no check-out');
$c = att_consolidate([], $shift, $mon, false, "$mon 07:30:00");
ok($c['status'] === 'pending', 'before the shift starts nobody is absent yet');
$c = att_consolidate(["$mon 08:00:00", "$mon 08:01:00"], $shift, $mon, false, $late, 2);
ok($c['last_out'] === null, 'a second tap within the minimum gap is not a check-out');
$c = att_consolidate(["$mon 17:04:00", "$mon 07:58:00", "$mon 12:30:00"], $shift, $mon, false, $late);
ok($c['first_in'] === "$mon 07:58:00" && $c['last_out'] === "$mon 17:04:00" && $c['punches'] === 3, 'first in and last out taken from unordered punches');
$night = ['start_time' => '22:00:00', 'end_time' => '06:00:00', 'break_min' => 30, 'grace_late_min' => 5, 'grace_early_min' => 5, 'half_day_pct' => 50, 'workdays' => '1,2,3,4,5,6,7'];
$c = att_consolidate(["$mon 21:58:00", "2026-12-01 06:02:00"], $night, $mon, false, $late);
ok($c['status'] === 'present' && $c['expected_min'] === 450 && $c['worked_min'] === 454, 'overnight shift 22:00–06:00 counts across midnight');
[$wf, $wt] = att_window($night, $mon);
ok($wf === "$mon 18:00:00" && $wt === '2026-12-01 14:00:00', 'overnight window runs into the next morning');

echo "ADMS parsing\n";
$log = "1\t2026-11-30 07:58:12\t0\t1\t0\t0\n2\t2026-11-30 08:20:00\t0\t15\n\nbad line\n3\t2026-11-30 17:01\t1\t1\n";
$p = att_parseAttlog($log);
ok(count($p) === 3 && $p[0] === ['1', '2026-11-30 07:58:12', 0, '1'] && $p[2][1] === '2026-11-30 17:01:00' && $p[2][2] === 1, 'ATTLOG lines parsed, bad line skipped, short time padded');
$u = att_parseUsers("USER PIN=101\tName=Ama Mensah\tPri=0\tPasswd=\tCard=123\tGrp=1\nOPLOG 4\t0\t2026-11-30 08:00:00\nUSER PIN=bad pin\tName=x\n");
ok(count($u) === 1 && $u[0] === ['101', 'Ama Mensah', 0, '123'], 'USER lines parsed from OPERLOG, invalid PIN ignored');
ok(att_userCommand(7, '101', "Ama\tMensah") === "C:7:DATA UPDATE USERINFO PIN=101\tName=Ama Mensah\tPri=0\tPasswd=\tCard=\tGrp=1\tTZ=0000000100000000\tVerify=0", 'push-user command format (tabs in names removed)');
ok(att_punchKey('device', 'SN1:1', '2026-11-30 07:58:12') === att_punchKey('device', 'SN1:1', '2026-11-30 07:58:12') && att_punchKey('device', 'SN1:1', 'x') !== att_punchKey('device', 'SN2:1', 'x'), 'punch key is stable and device-specific');

echo "Phone check-in decision\n";
$office = [['branch_id' => 1, 'name' => 'Accra HQ', 'lat' => 5.6037, 'lng' => -0.1870, 'radius_m' => 200]];
$r = att_geoDecide($office, 5.60375, -0.18705, 8, 20, 50);
ok($r['ok'] && $r['distance_m'] < 20, 'within 20 m of the office is accepted (' . $r['distance_m'] . ' m)');
$r = att_geoDecide($office, 5.6040, -0.1870, 5, 20, 50);
ok(!$r['ok'] && $r['distance_m'] > 30 && str_contains($r['reason'], 'within 20 m'), 'about 33 m away is refused with the distance (office radius of 200 m is ignored)');
$r = att_geoDecide($office, 5.60375, -0.18705, 80, 20, 50);
ok(!$r['ok'] && str_contains($r['reason'], 'accurate'), 'a reading worse than the accuracy limit is refused');
ok(!att_geoDecide([], 5.6, -0.18, 5, 20, 50)['ok'], 'no assigned office = refused');
ok(!att_geoDecide($office, null, null, 5, 20, 50)['ok'], 'no location = refused');

echo "Report totals\n";
$rows = [['user_id' => 1, 'name' => 'A', 'status' => 'present', 'is_late' => 1, 'late_min' => 20, 'is_early' => 0, 'worked_min' => 480, 'expected_min' => 480, 'variance_min' => 0],
    ['user_id' => 1, 'name' => 'A', 'status' => 'absent', 'is_late' => 0, 'late_min' => 0, 'is_early' => 0, 'worked_min' => 0, 'expected_min' => 480, 'variance_min' => -480],
    ['user_id' => 2, 'name' => 'B', 'status' => 'half_day', 'is_late' => 0, 'late_min' => 0, 'is_early' => 1, 'worked_min' => 200, 'expected_min' => 480, 'variance_min' => -280]];
$s = array_column(att_summarise($rows), null, 'user_id');
ok($s[1]['days'] === 2 && $s[1]['present'] === 1 && $s[1]['absent'] === 1 && $s[1]['late'] === 1 && $s[1]['rate'] === 50.0, 'per-staff summary counts and rate');
ok($s[2]['half_day'] === 1 && $s[2]['early'] === 1 && $s[2]['variance'] === -280, 'half day and early exit counted');
ok(array_sum(array_column($s, 'days')) === count($rows), 'summary days equal the source rows');

if ($db !== '') {
    echo "Database flow\n";
    $pdo = (new Conexion())->dbh;
    foreach ($pdo->query("SHOW TABLES LIKE 'cdb_att_%'")->fetchAll(PDO::FETCH_COLUMN) as $t) $pdo->exec("DROP TABLE `$t`");
    foreach (['cdb_users', 'cdb_user_roles', 'cdb_user_module_permissions', 'cdb_user_module_actions', 'cdb_user_role_permissions', 'cdb_hr_leave_requests', 'cdb_staff_branches', 'cdb_hr_branch_geo'] as $t) $pdo->exec("DROP TABLE IF EXISTS `$t`");
    $pdo->exec("CREATE TABLE cdb_users (id INT PRIMARY KEY, fname VARCHAR(60), lname VARCHAR(60), avatar VARCHAR(100) DEFAULT '', userlevel INT, active TINYINT DEFAULT 1)");
    $pdo->exec("INSERT INTO cdb_users VALUES (1,'Ada','Admin','',9,1),(10,'Ama','Mensah','',2,1),(11,'Kofi','Boateng','',2,1),(50,'Cust','Omer','',1,1)");
    $pdo->exec("CREATE TABLE cdb_user_roles (role_id INT PRIMARY KEY, role_name VARCHAR(60))"); $pdo->exec("INSERT INTO cdb_user_roles VALUES (1,'Customer'),(2,'Admin'),(9,'Super Admin')");
    $pdo->exec("CREATE TABLE cdb_user_module_permissions (id INT AUTO_INCREMENT PRIMARY KEY, module_name VARCHAR(60), description VARCHAR(200))");
    $pdo->exec("CREATE TABLE cdb_user_module_actions (id INT AUTO_INCREMENT PRIMARY KEY, module_id INT, action_name VARCHAR(60), description_module VARCHAR(200))");
    $pdo->exec("CREATE TABLE cdb_user_role_permissions (role_id INT, module_action_id INT, permitted TINYINT, created_at DATETIME)");
    $pdo->exec("CREATE TABLE cdb_hr_leave_requests (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, start_date DATE, end_date DATE, status VARCHAR(16))");
    $pdo->exec("INSERT INTO cdb_hr_leave_requests(user_id,start_date,end_date,status) VALUES (11,'2026-11-30','2026-11-30','approved')");
    function cdp_roleFlagsMap() { return [1 => [], 2 => [], 9 => []]; }
    function cdp_roleIsClient($id) { return (int) $id === 1; }
    function cdp_roleHasFlag($id, $f) { return false; }
    function cdp_roleRankById($id) { return (int) $id === 1 ? 0 : 3; }
    att_db();
    ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_user_module_actions WHERE action_name='attendance_manage'")->fetchColumn() === 1, 'install registers the attendance_manage permission');
    $pdo->exec("INSERT INTO cdb_att_devices(name,serial,created_at) VALUES('K40 HQ','GED7241800001',NOW())");
    $dev = (int) $pdo->lastInsertId();
    $body = "101\t2026-11-30 08:20:00\t0\t1\n101\t2026-11-30 17:03:00\t1\t1\n";
    foreach (att_parseAttlog($body) as [$pin, $time]) att_recordPunch(['source' => 'device', 'key' => att_punchKey('device', 'GED7241800001:' . $pin, $time), 'device_id' => $dev, 'pin' => $pin, 'time' => $time]);
    ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_att_punches WHERE pin='101' AND user_id IS NULL")->fetchColumn() === 2, 'punches from an unmapped PIN are kept without a staff member');
    foreach (att_parseAttlog($body) as [$pin, $time]) att_recordPunch(['source' => 'device', 'key' => att_punchKey('device', 'GED7241800001:' . $pin, $time), 'device_id' => $dev, 'pin' => $pin, 'time' => $time]);
    ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_att_punches")->fetchColumn() === 2, 'the device re-sending the same log adds nothing');
    $pdo->exec("INSERT INTO cdb_att_staff_map(user_id,pin,updated_at) VALUES(10,'101',NOW())");
    att_relinkPin('101', 10);
    $day = $pdo->query("SELECT * FROM cdb_att_daily WHERE user_id=10 AND work_date='2026-11-30'")->fetch(PDO::FETCH_ASSOC);
    ok($day && $day['status'] === 'present' && (int) $day['is_late'] === 1 && (int) $day['late_min'] === 20 && $day['first_in'] === '2026-11-30 08:20:00', 'mapping the PIN links earlier punches and the day becomes present, 20 min late');
    att_recordPunch(['source' => 'app', 'key' => att_punchKey('app', '10', '2026-12-01 07:59:00'), 'user_id' => 10, 'time' => '2026-12-01 07:59:00', 'lat' => 5.6037, 'lng' => -0.187, 'distance_m' => 6]);
    att_recordPunch(['source' => 'app', 'key' => att_punchKey('app', '10', '2026-12-01 12:00:00'), 'user_id' => 10, 'time' => '2026-12-01 12:00:00']);
    $day2 = $pdo->query("SELECT * FROM cdb_att_daily WHERE user_id=10 AND work_date='2026-12-01'")->fetch(PDO::FETCH_ASSOC);
    ok($day2 && $day2['sources'] === 'app' && $day2['status'] === 'half_day', 'phone punches build the day: 4h of 8h = half day (' . ($day2['status'] ?? '?') . ')');
    att_recomputeRange('2026-11-30', '2026-11-30');
    $k = $pdo->query("SELECT status FROM cdb_att_daily WHERE user_id=11 AND work_date='2026-11-30'")->fetchColumn();
    $a = $pdo->query("SELECT status FROM cdb_att_daily WHERE user_id=1 AND work_date='2026-11-30'")->fetchColumn();
    ok($k === 'leave' && $a === 'absent', 'staff on approved leave show leave; staff with no punch show absent; customers are not listed');
    ok(!$pdo->query("SELECT 1 FROM cdb_att_daily WHERE user_id=50")->fetchColumn(), 'customers never get attendance records');
    $rows = $pdo->query("SELECT d.*, CONCAT(u.fname,' ',u.lname) name FROM cdb_att_daily d JOIN cdb_users u ON u.id=d.user_id WHERE work_date BETWEEN '2026-11-30' AND '2026-12-01'")->fetchAll(PDO::FETCH_ASSOC);
    $sum = att_summarise($rows);
    ok(array_sum(array_column($sum, 'days')) === count($rows) && array_sum(array_column($sum, 'late')) === (int) $pdo->query("SELECT COUNT(*) FROM cdb_att_daily WHERE is_late=1 AND work_date BETWEEN '2026-11-30' AND '2026-12-01'")->fetchColumn(), 'report totals equal the filtered daily rows');
    $pdo->exec("UPDATE cdb_att_punches SET voided=1 WHERE user_id=10 AND punched_at='2026-12-01 12:00:00'");
    att_recomputeDay(10, '2026-12-01');
    ok($pdo->query("SELECT status FROM cdb_att_daily WHERE user_id=10 AND work_date='2026-12-01'")->fetchColumn() === 'incomplete', 'voiding the check-out recalculates the day as no check-out');
}
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
