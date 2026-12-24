<?php
/**
 * Evidence for docs/SECURITY_PERFORMANCE_CONTROLS.md, run against a disposable
 * database that holds the application schema (database/fresh_install_schema.sql).
 *
 *   SL_TEST_DSN='mysql:host=127.0.0.1;dbname=controls_test' SL_TEST_DB_PASSWORD=… \
 *     php scripts/check_security_controls_db.php
 *
 * Checks, each against the real database engine:
 *   1. append-only triggers install; audit rows can be added but not changed or deleted
 *   2. accounting still posts, reverses and voids with the triggers on; a posted
 *      journal and its lines cannot be edited or deleted; drafts stay editable
 *   3. indexes install and the per-request user lookup uses them
 *   4. default monitoring alerts are seeded once
 *   5. a password change ends the account's other sessions (View as keeps working)
 *   6. the change-request rate limit
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// A real PHP session for checks 5 and 6, opened before any output.
ini_set('session.use_cookies', '0');
ini_set('session.save_path', sys_get_temp_dir());
session_id('sccheck' . bin2hex(random_bytes(4)));
session_start();

$dsn = getenv('SL_TEST_DSN');
if (!$dsn || strpos($dsn, 'test') === false) {
    fwrite(STDERR, "Use an isolated test database with 'test' in its DSN (SL_TEST_DSN).\n");
    exit(2);
}
preg_match('/host=([^;]+)/', $dsn, $h);
preg_match('/port=(\d+)/', $dsn, $p);
preg_match('/dbname=([^;]+)/', $dsn, $n);
define('CDP_ROOT', dirname(__DIR__));
define('CDP_DB_HOST', ($h[1] ?? '127.0.0.1') . (!empty($p[1]) ? ':' . $p[1] : ''));
define('CDP_DB_NAME', $n[1] ?? '');
define('CDP_DB_USER', getenv('SL_TEST_DB_USER') ?: 'root');
define('CDP_DB_PASS', getenv('SL_TEST_DB_PASSWORD') ?: '');

require CDP_ROOT . '/lib/Conexion.php';
require CDP_ROOT . '/helpers/security_controls.php';
require CDP_ROOT . '/helpers/accounting.php';

$pass = 0;
$fail = 0;
function ok($cond, $name) {
    global $pass, $fail;
    if ($cond) { $pass++; echo "PASS  $name\n"; } else { $fail++; echo "FAIL  $name\n"; }
}
function refused(PDO $db, $sql, array $args = []) {
    try { $st = $db->prepare($sql); $st->execute($args); return false; }
    catch (PDOException $e) { return strpos($e->getMessage(), '45000') !== false || stripos($e->getMessage(), 'cannot') !== false; }
}

$pdo = sc_pdo();

// The accounting tables come from acc_install (as in production).
acc_install($pdo);
if (!sc_tableExists('cdb_activity_log')) {
    $pdo->exec("CREATE TABLE cdb_activity_log (id BIGINT AUTO_INCREMENT PRIMARY KEY, created_at DATETIME NOT NULL,
        user_id INT NULL, module VARCHAR(40) NULL, verb VARCHAR(20) NULL, outcome VARCHAR(20) NULL, summary TEXT NULL)");
}

// ---- 1. append-only audit trail -------------------------------------------
$res = sc_installAppendOnly();
ok(!array_filter($res, fn($s) => strpos($s, 'failed') === 0), 'append-only triggers install: ' . json_encode($res));
ok(!array_filter(sc_installAppendOnly(), fn($s) => $s !== 'present' && $s !== 'no table'), 'second install is a no-op');

$pdo->exec("INSERT INTO cdb_activity_log (created_at, user_id, module, verb, outcome, summary) VALUES (NOW(), 1, 'access', 'update', 'ok', 'test row')");
$logId = (int) $pdo->lastInsertId();
ok($logId > 0, 'audit row can be added');
ok(refused($pdo, 'UPDATE cdb_activity_log SET summary = ? WHERE id = ?', ['tampered', $logId]), 'audit row cannot be changed');
ok(refused($pdo, 'DELETE FROM cdb_activity_log WHERE id = ?', [$logId]), 'audit row cannot be deleted');
ok($pdo->query("SELECT summary FROM cdb_activity_log WHERE id = $logId")->fetchColumn() === 'test row', 'audit row unchanged');

// ---- 2. accounting with the triggers on -----------------------------------
$s = new SwiftAccounting($pdo, 1);
$key = bin2hex(random_bytes(6));
$today = date('Y-m-d');
$s->query('INSERT INTO cdb_acc_accounts(code,name,type,detail_type,created_at) VALUES(?,?,?,?,NOW())', ['sc-' . $key, 'SC bank', 'asset', 'bank']);
$bank = (int) $pdo->lastInsertId();
$income = $s->code('4000');

$posted = $s->journal($today, 'Posted at once', [['account' => $bank, 'debit' => 5000], ['account' => $income, 'credit' => 5000]], 'manual:sc-posted-' . $key, true);
ok($posted > 0, 'a journal posted on creation still saves (lines written after the posted header)');
$draft = $s->journal($today, 'Draft', [['account' => $bank, 'debit' => 700], ['account' => $income, 'credit' => 700]], 'manual:sc-draft-' . $key, false);
ok(!refused($pdo, 'UPDATE cdb_acc_lines SET memo = ? WHERE journal_id = ?', ['draft memo', $draft]), 'draft journal lines stay editable');
$s->post($draft);
ok($pdo->query("SELECT status FROM cdb_acc_journals WHERE id = $draft")->fetchColumn() === 'posted', 'draft can be posted');
ok(refused($pdo, 'UPDATE cdb_acc_lines SET debit = debit + 1 WHERE journal_id = ?', [$posted]), 'posted lines cannot be changed');
ok(refused($pdo, 'DELETE FROM cdb_acc_lines WHERE journal_id = ?', [$posted]), 'posted lines cannot be deleted');
ok(refused($pdo, 'UPDATE cdb_acc_journals SET description = ? WHERE id = ?', ['edited', $posted]), 'posted journal text cannot be changed');
ok(refused($pdo, 'UPDATE cdb_acc_journals SET entry_date = DATE_SUB(entry_date, INTERVAL 1 DAY) WHERE id = ?', [$posted]), 'posted journal date cannot be changed');
ok(refused($pdo, "UPDATE cdb_acc_journals SET status = 'draft' WHERE id = ?", [$posted]), 'posted journal cannot be un-posted');
ok(refused($pdo, 'DELETE FROM cdb_acc_journals WHERE id = ?', [$posted]), 'posted journal cannot be deleted');
$rev = $s->reverse($posted, $today, 'controls check');
ok($rev > 0 && (int) $pdo->query("SELECT reversal_of FROM cdb_acc_journals WHERE id = $rev")->fetchColumn() === $posted,
    'correction by linked reversal still works');
$auditId = (int) $pdo->query('SELECT MAX(id) FROM cdb_acc_audit')->fetchColumn();
ok($auditId > 0 && refused($pdo, 'UPDATE cdb_acc_audit SET action = ? WHERE id = ?', ['x', $auditId]), 'accounting audit row cannot be changed');
ok(refused($pdo, 'DELETE FROM cdb_acc_audit WHERE id = ?', [$auditId]), 'accounting audit row cannot be deleted');

// ---- 3. indexes ------------------------------------------------------------
$idx = sc_ensureIndexes(true);
ok(!array_filter($idx, fn($v) => strpos($v, 'failed') === 0), 'indexes install: ' . count(array_filter($idx, fn($v) => $v === 'created')) . ' created');
ok(!array_filter(sc_ensureIndexes(false), fn($v) => $v === 'missing'), 'no planned index missing afterwards');
if (sc_tableExists('cdb_users')) {
    // A realistic table: on an empty one the optimiser never needs an index.
    $cols = array_column($pdo->query("SELECT COLUMN_NAME, IS_NULLABLE, COLUMN_DEFAULT, DATA_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_users'")->fetchAll(PDO::FETCH_ASSOC), null, 'COLUMN_NAME');
    for ($i = 0; $i < 400; $i++) {
        $row = ['username' => 'scuser' . $i . $key, 'email' => 'sc' . $i . $key . '@example.test', 'password' => 'x', 'userlevel' => 1];
        foreach ($cols as $c => $meta) {
            if (!isset($row[$c]) && $meta['IS_NULLABLE'] === 'NO' && $meta['COLUMN_DEFAULT'] === null && $c !== 'id') {
                $row[$c] = in_array($meta['DATA_TYPE'], ['int', 'tinyint', 'smallint', 'bigint', 'decimal', 'double', 'float'], true) ? 0
                    : (in_array($meta['DATA_TYPE'], ['date', 'datetime', 'timestamp'], true) ? date('Y-m-d H:i:s') : '');
            }
        }
        $st = $pdo->prepare('INSERT INTO cdb_users (`' . implode('`,`', array_keys($row)) . '`) VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')');
        $st->execute(array_values($row));
    }
    $pdo->query('ANALYZE TABLE cdb_users')->fetchAll();
    $plan = $pdo->query("EXPLAIN SELECT * FROM cdb_users WHERE username = 'nobody' OR email = 'nobody'")->fetchAll(PDO::FETCH_ASSOC);
    $keys = implode(',', array_map(fn($r) => (string) $r['key'], $plan));
    ok(preg_match('/idx_(sc_)?users/i', $keys) === 1 || stripos((string) ($plan[0]['Extra'] ?? ''), 'no matching') !== false || stripos((string) ($plan[0]['Extra'] ?? ''), 'Impossible') !== false,
        'per-request user lookup can use an index (' . $keys . ')');
}

// ---- 4. monitoring alerts -------------------------------------------------
$pdo->exec("CREATE TABLE IF NOT EXISTS cdb_log_saved_queries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT, user_id INT NOT NULL, source VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL,
    query TEXT NOT NULL, shared TINYINT(1) NOT NULL DEFAULT 0, pinned TINYINT(1) NOT NULL DEFAULT 0,
    alert_threshold INT NULL, alert_window VARCHAR(10) NULL, alert_last_at DATETIME NULL, alert_last_value INT NULL,
    runs INT NOT NULL DEFAULT 0, last_run_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NULL, PRIMARY KEY (id))");
sc_seedAlerts();
sc_seedAlerts();
$n = (int) $pdo->query("SELECT COUNT(*) FROM cdb_log_saved_queries WHERE name LIKE 'Security:%' OR name LIKE 'Integrity:%' OR name LIKE 'Finance:%'")->fetchColumn();
ok($n === count(sc_alertPlan()), "default alerts seeded exactly once ($n)");

// ---- 5. sessions: password change ends other sessions ----------------------
$_SERVER['REQUEST_METHOD'] = 'GET';
$alice = (object) ['id' => 7, 'password' => password_hash('first', PASSWORD_DEFAULT)];
$bob   = (object) ['id' => 8, 'password' => password_hash('bob', PASSWORD_DEFAULT)];
$_SESSION = [];
sc_sessionPasswordStart($alice);
ok(sc_sessionPasswordGuard($alice) === true, 'session keeps working while the password is unchanged');
$_SESSION_other = $_SESSION;
ok(sc_sessionPasswordGuard($bob) === true, 'View as another account starts its own baseline');
ok(sc_sessionPasswordGuard($alice) === true, 'returning from View as keeps the session');
$alice2 = (object) ['id' => 7, 'password' => password_hash('second', PASSWORD_DEFAULT)];
ok(sc_sessionPasswordGuard($alice2) === false, 'after a password change the other session is ended');
$_SESSION = [];
ok(sc_sessionPasswordGuard($alice2) === true, 'a session from before this control is not signed out by the upgrade');

// ---- 6. rate limit ---------------------------------------------------------
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SESSION['sc_wr'] = null;
$max = sc_writeRateLimitMax();
$allowed = 0;
for ($i = 0; $i < $max; $i++) { $allowed += sc_writeRateLimit() ? 1 : 0; }
ok($allowed === $max, "$max change requests in a minute are allowed");
ok(sc_writeRateLimit() === false, 'the next one is refused');
$_SESSION['sc_wr'][0] = time() - 61;
ok(sc_writeRateLimit() === true, 'a new minute starts a new allowance');
$_SERVER['REQUEST_METHOD'] = 'GET';
ok(sc_writeRateLimit() === true, 'reads are never limited');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
