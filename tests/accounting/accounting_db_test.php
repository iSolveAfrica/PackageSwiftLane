<?php
/**
 * Accounting ledger acceptance test against a throwaway MySQL/MariaDB database.
 *
 *   ACC_TEST_DB=acc_test ACC_TEST_USER=acct ACC_TEST_PASS=acct php tests/accounting/accounting_db_test.php
 *
 * Covers: unbalanced journal rejected; repeat posting with the same source key is idempotent and a
 * changed retry is refused; two imported bank lines of the same amount with different references need
 * distinct matches and the statement reconciles; reversal posts an explicit reversing journal;
 * expense rebilling bills a line once and a second billing run excludes it; income statement
 * modification relabels profit and loss lines without changing totals; denied action permission map.
 * The database is emptied first: never point this at a real database.
 */
$db = getenv('ACC_TEST_DB') ?: '';
if ($db === '') { fwrite(STDERR, "Set ACC_TEST_DB (a throwaway database) to run this test.\n"); exit(0); }
define('CDP_ROOT', dirname(__DIR__, 2));
$pdo = new PDO('mysql:host=' . (getenv('ACC_TEST_HOST') ?: '127.0.0.1') . ';dbname=' . $db . ';charset=utf8mb4', getenv('ACC_TEST_USER') ?: 'root', getenv('ACC_TEST_PASS') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

// minimal host app
if (!function_exists('h')) { function h($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } }
require CDP_ROOT . '/helpers/accounting_currency.php';
require CDP_ROOT . '/helpers/accounting.php';
require CDP_ROOT . '/helpers/accounting_reports.php';
require CDP_ROOT . '/helpers/accounting_actions.php';

foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) { $pdo->exec('SET FOREIGN_KEY_CHECKS=0'); $pdo->exec("DROP TABLE `$t`"); }
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$pdo->exec("CREATE TABLE cdb_users (id INT PRIMARY KEY, fname VARCHAR(60), lname VARCHAR(60), locker VARCHAR(30), userlevel INT, active TINYINT DEFAULT 1)");
$pdo->exec("INSERT INTO cdb_users VALUES (1,'Ada','Admin','',9,1),(50,'Kofi','Mensah','SL100',1,1)");
$pdo->exec("CREATE TABLE cdb_user_roles (role_id INT PRIMARY KEY, role_name VARCHAR(60))");
$pdo->exec("INSERT INTO cdb_user_roles VALUES (2,'Admin'),(9,'Super Admin')");
$pdo->exec("CREATE TABLE cdb_user_module_permissions (id INT AUTO_INCREMENT PRIMARY KEY, module_name VARCHAR(60), description VARCHAR(200))");
$pdo->exec("CREATE TABLE cdb_user_module_actions (id INT AUTO_INCREMENT PRIMARY KEY, module_id INT, action_name VARCHAR(60), description_module VARCHAR(200))");
$pdo->exec("CREATE TABLE cdb_user_role_permissions (role_id INT, module_action_id INT, permitted TINYINT, created_at DATETIME)");
$pdo->exec("CREATE TABLE cdb_consolidate_customer_billing (consolidate_id INT, sender_id INT, billed_by INT, amount_ghs DECIMAL(12,2), discount_ghs DECIMAL(12,2), paid_ghs DECIMAL(12,2))");
$pdo->exec("CREATE TABLE cdb_fs_payments (id INT AUTO_INCREMENT PRIMARY KEY, consolidate_id INT, sender_id INT, recorded_by INT)");
acc_install($pdo);
acc_plusInstall($pdo);

$s = new SwiftAccounting($pdo, 1);
$pass = 0; $fail = 0;
function ok($cond, $name) { global $pass, $fail; if ($cond) { $pass++; echo "  ok   $name\n"; } else { $fail++; echo "  FAIL $name\n"; } }
function throws(callable $f, string $needle, $name) { try { $f(); ok(false, $name . ' (no exception)'); } catch (Throwable $e) { ok(stripos($e->getMessage(), $needle) !== false, $name . ' — ' . $e->getMessage()); } }
$key = fn() => bin2hex(random_bytes(16));
$act = function (string $action, array $v) use ($s, $key) { return acc_dispatch($s, $action, $v + ['request_key' => $key()]); };

$bank = $s->code('1010'); $cash = $s->code('1000'); $income = $s->code('4000'); $ar = $s->code('1100');
$expense = (int) $pdo->query("SELECT id FROM cdb_acc_accounts WHERE type='expense' ORDER BY code LIMIT 1")->fetchColumn();
$today = date('Y-m-d');

echo "Journals\n";
throws(fn() => $s->journal($today, 'Unbalanced', [['account' => $bank, 'debit' => 10000], ['account' => $income, 'credit' => 9000]], 'manual:unbal-1', true), 'balance', 'unbalanced journal rejected');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_acc_journals")->fetchColumn() === 0, 'nothing written by the unbalanced journal');
$j1 = $s->journal($today, 'Sale', [['account' => $bank, 'debit' => 50000], ['account' => $income, 'credit' => 50000]], 'manual:sale-1', true);
$j1b = $s->journal($today, 'Sale', [['account' => $bank, 'debit' => 50000], ['account' => $income, 'credit' => 50000]], 'manual:sale-1', true);
ok($j1 === $j1b, 'repeat posting with the same source key returns the same journal');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_acc_journals WHERE source_key='manual:sale-1'")->fetchColumn() === 1, 'repeat posting writes one journal');
throws(fn() => $s->journal($today, 'Sale', [['account' => $bank, 'debit' => 60000], ['account' => $income, 'credit' => 60000]], 'manual:sale-1', true), 'different values', 'changed retry with the same key refused');
$rev = $s->reverse($j1, $today, 'Customer cancelled');
ok($rev > 0 && (int) $pdo->query("SELECT COALESCE(SUM(l.debit-l.credit),0) FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id WHERE j.status='posted' AND l.account_id=$bank")->fetchColumn() === 0, 'reversal posts an explicit reversing journal that nets the bank to zero');

echo "Bank import, distinct matches, reconciliation\n";
$j2 = $s->journal($today, 'Receipt A', [['account' => $bank, 'debit' => 25000], ['account' => $income, 'credit' => 25000]], 'manual:rcpt-a', true);
$j3 = $s->journal($today, 'Receipt B', [['account' => $bank, 'debit' => 25000], ['account' => $income, 'credit' => 25000]], 'manual:rcpt-b', true);
$imported = $s->importBank($bank, [
    ['date' => $today, 'reference' => 'REF-A', 'description' => 'Deposit A', 'amount' => '250.00'],
    ['date' => $today, 'reference' => 'REF-B', 'description' => 'Deposit B', 'amount' => '250.00'],
]);
ok($imported === 2, 'two bank lines with the same amount and different references imported');
$again = $s->importBank($bank, [['date' => $today, 'reference' => 'REF-A', 'description' => 'Deposit A', 'amount' => '250.00']]);
ok($again === 0, 're-importing the same reference adds nothing');
[$b1, $b2] = $pdo->query("SELECT id FROM cdb_acc_bank_lines ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
$l2 = (int) $pdo->query("SELECT id FROM cdb_acc_lines WHERE journal_id=$j2 AND account_id=$bank")->fetchColumn();
$l3 = (int) $pdo->query("SELECT id FROM cdb_acc_lines WHERE journal_id=$j3 AND account_id=$bank")->fetchColumn();
$s->matchBank((int) $b1, $l2);
throws(fn() => $s->matchBank((int) $b2, $l2), '', 'second bank line cannot reuse the first match');
$s->matchBank((int) $b2, $l3);
ok((int) $pdo->query("SELECT COUNT(DISTINCT matched_line) FROM cdb_acc_bank_lines WHERE state='matched'")->fetchColumn() === 2, 'each bank line has its own distinct ledger match');
$msg = $act('statement', ['bank' => (string) $bank, 'start' => date('Y-m-01'), 'end' => $today, 'opening' => '0', 'closing' => '500.00']);
$stmt = (int) $pdo->query("SELECT MAX(id) FROM cdb_acc_statements")->fetchColumn();
$s->reconcile($stmt);
ok($pdo->query("SELECT status='completed' FROM cdb_acc_statements WHERE id=$stmt")->fetchColumn() == 1, 'statement reconciles: opening 0 + matched 500.00 = closing 500.00');

echo "Expense rebilling\n";
$docId = $s->document(['kind' => 'expense', 'party' => 'Customs broker', 'date' => $today, 'due' => $today, 'description' => 'Duty paid for Kofi', 'amount' => '120.00', 'currency' => 'GHS', 'account' => $expense, 'bank' => $bank, 'key' => $key()]);
throws(fn() => $act('rebill_mark', ['id' => (string) $docId, 'customer' => '50']), 'approve', 'draft expense cannot be marked billable');
$s->approveDocument($docId);
$act('rebill_mark', ['id' => (string) $docId, 'customer' => '50']);
$r1 = $act('rebill_run', ['date' => $today]);
ok(str_contains($r1, '1 expense'), 'first billing run bills the line: ' . $r1);
$r2 = $act('rebill_run', ['date' => $today]);
ok(str_contains($r2, 'Nothing to bill'), 'second billing run excludes the already billed line');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_acc_journals WHERE source_key='rebill:$docId'")->fetchColumn() === 1, 'one rebill journal with a stable source key');
throws(fn() => $act('rebill_mark', ['id' => (string) $docId, 'customer' => '50']), 'already billed', 'billed expense cannot be re-marked');
ok(count(acc_rebillSelect([['status' => 'eligible', 'journal_id' => null], ['status' => 'billed', 'journal_id' => 9], ['status' => 'eligible', 'journal_id' => 4]])) === 1, 'pure selection rule keeps only unbilled eligible lines');

echo "Income statement modification\n";
$before = acc_report($s, 'profit_loss', date('Y-01-01'), $today);
$act('is_mod', ['account' => (string) $income, 'label' => 'Freight revenue', 'grp' => 'Shipping revenue', 'sort' => '1', 'active' => '1']);
$after = acc_report((new SwiftAccounting($pdo, 1)), 'profit_loss', date('Y-01-01'), $today);
$net = fn($rows) => end($rows)['Amount'] ?? null;
ok(in_array('Freight revenue', array_column($after, 'Account'), true), 'profit and loss shows the modified label');
ok($net($before) === $net($after), 'net profit unchanged by the modification (' . $net($after) . ')');

echo "Settings and permissions\n";
throws(fn() => $act('plaid', ['plaid_env' => 'prod', 'plaid_client_id' => '', 'reason' => 'x']), 'Sandbox or Live', 'invalid Plaid environment rejected');
$act('plaid', ['plaid_env' => 'live', 'plaid_client_id' => 'abc12345', 'reason' => 'Go live']);
ok(acc_kv($s, 'plaid_env') === 'live', 'Plaid environment saved and read back');
$act('detail_type_add', ['type' => 'expense', 'name' => 'Customs duty']);
ok(in_array('customs_duty', acc_detailTypes($s)['expense'] ?? [], true), 'new detail type offered for expense accounts');
ok(acc_actionPermission('rebill_run') === 'accounting_post' && acc_actionPermission('plaid') === 'accounting_settings', 'actions mapped to their permissions (bookkeeper cannot post or change settings)');
throws(fn() => acc_actionPermission('drop_everything'), 'Unknown', 'unknown action denied');

echo "Reports\n";
$feed = acc_report($s, 'bank_feed', date('Y-m-01'), $today, $bank);
$sum = array_sum(array_map(fn($r) => (float) str_replace(['GH₵ ', ','], '', $r['Amount']), $feed));
$src = (int) $pdo->query("SELECT SUM(amount) FROM cdb_acc_bank_lines WHERE account_id=$bank")->fetchColumn();
ok(abs($sum * 100 - $src) < 1, 'bank feed report total (' . number_format($sum, 2) . ') equals its source bank lines');
$tb = acc_report($s, 'trial_balance', date('Y-01-01'), $today);
$tot = end($tb);
ok($tot['Debit'] === $tot['Credit'], 'trial balance debits equal credits (' . $tot['Debit'] . ')');

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
