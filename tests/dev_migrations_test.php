<?php
/**
 * Migration runner tests (helpers/dev_migrations.php).
 *   php tests/dev_migrations_test.php                       → pure checks
 *   DMG_TEST_DB=acc_test DMG_TEST_USER=acct DMG_TEST_PASS=acct DMG_FIXTURE=/some/empty/dir php tests/dev_migrations_test.php
 *        → also runs fixture migrations against a throwaway database (fixture dir gets migrations/ and private/).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$fixture = getenv('DMG_FIXTURE') ?: '';
define('CDP_ROOT', $fixture !== '' ? $fixture : dirname(__DIR__));
$pass = 0; $fail = 0;
function ok($c, $n) { global $pass, $fail; if ($c) { $pass++; echo "  ok   $n\n"; } else { $fail++; echo "  FAIL $n\n"; } }
require dirname(__DIR__) . '/helpers/database_import.php';
require dirname(__DIR__) . '/helpers/dev_migrations.php';

echo "Pure\n";
ok(dmg_tablesCreated("CREATE TABLE IF NOT EXISTS cdb_a (x INT);\ncreate table `cdb_b` (y int);\nALTER TABLE cdb_c ADD z INT;") === ['cdb_a', 'cdb_b'], 'tables created are found (not altered ones)');
ok(dmg_classify('abc', null, false, ['t'], []) === 'looks_applied', 'unrecorded file whose tables all exist = looks applied');
ok(dmg_classify('abc', null, false, ['t'], ['t']) === 'pending', 'unrecorded file with a missing table = pending');
ok(dmg_classify('abc', null, false, [], []) === 'pending', 'unrecorded change-only file = pending');
ok(dmg_classify('abc', null, true, ['t'], ['t']) === 'applied', 'recorded in cdb_schema_migrations = applied');
ok(dmg_classify('abc', ['status' => 'applied', 'checksum' => 'abc'], false, [], []) === 'applied', 'run with the same checksum = applied');
ok(dmg_classify('abd', ['status' => 'applied', 'checksum' => 'abc'], false, [], []) === 'changed', 'file edited after it ran = changed');
ok(dmg_classify('abc', ['status' => 'failed', 'checksum' => 'abc'], true, [], []) === 'failed', 'last run failed = failed');
ok(dmg_safeName('Add Loyalty Points!.SQL', '2026_12_03') === '2026_12_03_add_loyalty_points.sql', 'upload name made safe and dated');
ok(dmg_safeName('../../etc/2026_12_01_fix.sql') === '2026_12_01_fix.sql', 'path parts dropped, existing date kept');
ok(dmg_protectedHits('INSERT INTO cdb_dev_access VALUES (1); UPDATE `cdb_activity_log` SET x=1; INSERT INTO cdb_users VALUES (2);') === ['cdb_dev_access', 'cdb_activity_log'], 'console tables and the activity log are detected');
ok(dmg_protectedHits('CREATE TABLE cdb_devices (id INT);') === [], 'a table merely starting with cdb_dev… but not cdb_dev_ is allowed');

$db = getenv('DMG_TEST_DB') ?: '';
if ($db !== '' && $fixture !== '') {
    echo "Database\n";
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=' . $db . ';charset=utf8mb4', getenv('DMG_TEST_USER') ?: 'root', getenv('DMG_TEST_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    foreach (['cdb_dev_migrations', 'cdb_schema_migrations', 'cdb_dev_db_jobs', 'cdb_mig_a', 'cdb_mig_b', 'cdb_mig_c', 'cdb_users'] as $t) $pdo->exec("DROP TABLE IF EXISTS `$t`");
    $pdo->exec('CREATE TABLE cdb_dev_db_jobs (id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(20), status VARCHAR(20), mode VARCHAR(20), file_name VARCHAR(190), stored_name VARCHAR(190), file_bytes BIGINT, sha256 CHAR(64), user_id INT, started_at DATETIME, finished_at DATETIME, log MEDIUMTEXT)');
    $pdo->exec('CREATE TABLE cdb_users (id INT PRIMARY KEY, fname VARCHAR(40), lname VARCHAR(40))');
    function cdp_devQ($sql, array $b = []) { global $pdo; $q = $pdo->prepare($sql); $q->execute($b); return $q->fetchAll(PDO::FETCH_OBJ); }
    function cdp_devX($sql, array $b = []) { global $pdo; $q = $pdo->prepare($sql); $q->execute($b); return $q->rowCount(); }
    function sl_ghPrivateDir() { return CDP_ROOT . '/private'; }
    function sl_dbPdo() { global $pdo; return $pdo; }
    function sl_dbJobStart($k, $f = []) { global $pdo; $pdo->prepare('INSERT INTO cdb_dev_db_jobs(kind,status,file_name,user_id,started_at,log) VALUES(?,?,?,?,NOW(),"")')->execute([$k, 'running', $f['file_name'] ?? null, $f['user_id'] ?? null]); return (int) $pdo->lastInsertId(); }
    function sl_dbJobLog($id, $l) { global $pdo; $pdo->prepare('UPDATE cdb_dev_db_jobs SET log=CONCAT(log,?) WHERE id=?')->execute([$l . "\n", $id]); }
    function sl_dbJobEnd($id, $s, $f = []) { global $pdo; $pdo->prepare('UPDATE cdb_dev_db_jobs SET status=?, finished_at=NOW() WHERE id=?')->execute([$s, $id]); }
    function sl_dbBackupNow($r, $j) { return ['ok' => true, 'message' => 'test backup']; }
    @mkdir(CDP_ROOT . '/migrations', 0700, true); @mkdir(CDP_ROOT . '/private/migrations', 0700, true);
    array_map('unlink', glob(CDP_ROOT . '/migrations/*.sql') ?: []); array_map('unlink', glob(CDP_ROOT . '/private/migrations/*.sql') ?: []);
    file_put_contents(CDP_ROOT . '/migrations/2026_12_01_good.sql', "-- adds two tables\nCREATE TABLE IF NOT EXISTS cdb_mig_a (id INT PRIMARY KEY, note VARCHAR(20));\nINSERT IGNORE INTO cdb_mig_a VALUES (1, 'semi;colon');\nCREATE TABLE IF NOT EXISTS cdb_mig_b (id INT);\nSELECT 'ok' AS result;\n");
    file_put_contents(CDP_ROOT . '/migrations/2026_12_02_bad.sql', "CREATE TABLE IF NOT EXISTS cdb_mig_c (id INT);\nINSERT INTO cdb_missing_table VALUES (1);\nCREATE TABLE cdb_never (id INT);\n");
    file_put_contents(CDP_ROOT . '/private/migrations/2026_12_03_sneaky.sql', "DELETE FROM cdb_dev_access;\n");
    $l = dmg_list();
    ok($l['2026_12_01_good']['status'] === 'pending' && $l['2026_12_02_bad']['status'] === 'pending' && $l['2026_12_03_sneaky']['source'] === 'upload', 'new files are pending; uploads are listed with their source');
    $r = dmg_run('2026_12_01_good', 1, true);
    ok($r['ok'] && $r['statements'] === 4, 'good migration runs all 4 statements (quoted ; kept intact): ' . $r['message']);
    ok($pdo->query("SELECT note FROM cdb_mig_a WHERE id=1")->fetchColumn() === 'semi;colon', 'data with a semicolon inside quotes inserted correctly');
    ok((bool) $pdo->query("SELECT 1 FROM cdb_schema_migrations WHERE name='2026_12_01_good'")->fetchColumn(), 'recorded in cdb_schema_migrations');
    ok(dmg_list()['2026_12_01_good']['status'] === 'applied', 'status becomes applied');
    $r2 = dmg_run('2026_12_01_good', 1, false);
    ok($r2['ok'], 'an idempotent file can be re-run safely');
    $r = dmg_run('2026_12_02_bad', 1, true);
    ok(!$r['ok'] && str_contains($r['message'], '#2'), 'broken migration stops at statement #2: ' . mb_strimwidth($r['message'], 0, 90, '…'));
    ok((bool) $pdo->query("SHOW TABLES LIKE 'cdb_mig_c'")->fetchColumn() && !$pdo->query("SHOW TABLES LIKE 'cdb_never'")->fetchColumn(), 'statements before the error stay applied, statements after it never run');
    ok(dmg_list()['2026_12_02_bad']['status'] === 'failed', 'status becomes failed with the error kept');
    $job = $pdo->query("SELECT * FROM cdb_dev_db_jobs WHERE kind='migration' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    ok($job['status'] === 'failed' && str_contains($job['log'], 'FAILED') && str_contains($job['log'], 'test backup'), 'job log shows the backup, each step and the failure');
    $r = dmg_run('2026_12_03_sneaky', 1, false);
    ok(!$r['ok'] && str_contains($r['message'], 'cdb_dev_access'), 'an uploaded migration touching console tables is refused');
    file_put_contents(CDP_ROOT . '/migrations/2026_12_01_good.sql', "\n-- edited later\n", FILE_APPEND);
    ok(dmg_list()['2026_12_01_good']['status'] === 'changed', 'editing an applied file shows it as changed');
    file_put_contents(CDP_ROOT . '/migrations/2026_12_04_known.sql', "CREATE TABLE IF NOT EXISTS cdb_mig_b (id INT);\n");
    ok(dmg_list()['2026_12_04_known']['status'] === 'looks_applied', 'a file whose tables already exist shows as looks applied');
    $m = dmg_mark('2026_12_04_known', 1, 'installed by the module');
    ok($m['ok'] && dmg_list()['2026_12_04_known']['status'] === 'applied', 'mark as applied records it without running');
    ok(!dmg_run('nope', 1)['ok'], 'unknown migration name is refused');
}
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
