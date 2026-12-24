<?php
/**
 * Recycle bin tests (helpers/recycle_bin.php, lib/Conexion.php capture).
 *   php tests/recycle_bin_test.php            → pure checks (DELETE parser, skip list, permissions)
 *   RB_TEST_DB=1 php tests/recycle_bin_test.php
 *        → also runs against the database in config/config.php. Use a THROWAWAY database: the test
 *          creates cdb_rbt_* tables, installs triggers and writes to the bin and the deletion log.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$pass = 0;
$fail = 0;
function ok($c, $n)
{
    global $pass, $fail;
    if ($c) {
        $pass++;
        echo "  ok   $n\n";
    } else {
        $fail++;
        echo "  FAIL $n\n";
    }
}

$withDb = getenv('RB_TEST_DB') === '1';
if ($withDb) {
    require dirname(__DIR__) . '/loader.php';
    require_once dirname(__DIR__) . '/helpers/activity_log.php';
} else {
    require dirname(__DIR__) . '/helpers/recycle_bin.php';
}

echo "Parser\n";
ok(rb_isDelete("DELETE FROM cdb_users WHERE id=:id"), 'DELETE detected');
ok(rb_isDelete("  /* x */ delete  FROM t"), 'comment and case');
ok(!rb_isDelete("SELECT 'DELETE FROM x'"), 'SELECT is not a delete');
ok(!rb_isDelete("DELETED_AT = 1"), 'word starting with DELETE is not a delete');
$p = rb_parseDelete("DELETE  FROM cdb_users WHERE id=:id");
ok($p && $p['targets'] === [['cdb_users', 'cdb_users']] && $p['single'], 'single table');
$p = rb_parseDelete("DELETE FROM `cdb_users` u WHERE u.id = ? LIMIT 1");
ok($p && $p['targets'] === [['cdb_users', 'u']] && strpos($p['tail'], 'LIMIT 1') !== false, 'single table with alias and LIMIT');
$p = rb_parseDelete("DELETE FROM cdb_users WHERE id IN (SELECT 1)");
ok($p && $p['targets'][0][0] === 'cdb_users', 'WHERE is not taken for an alias');
$p = rb_parseDelete("DELETE cdb_add_order, cdb_add_order_item FROM cdb_add_order INNER JOIN cdb_add_order_item ON cdb_add_order.order_id = cdb_add_order_item.order_id WHERE cdb_add_order.order_id=:id");
ok($p && count($p['targets']) === 2 && $p['targets'][1] === ['cdb_add_order_item', 'cdb_add_order_item'] && !$p['single'], 'multi-table by name');
$p = rb_parseDelete("DELETE p FROM cdb_package_pickup_aging p JOIN cdb_x x ON x.id = p.x WHERE x.y = 1");
ok($p && $p['targets'] === [['cdb_package_pickup_aging', 'p']], 'multi-table by alias');
$p = rb_parseDelete("DELETE FROM a, b USING a JOIN b ON a.id = b.a WHERE a.id = 1");
ok($p && count($p['targets']) === 2, 'DELETE … USING');

echo "Skip list\n";
ok(rb_isSkipped('cdb_api_tokens') && rb_isSkipped('cdb_activity_log') && rb_isSkipped('cdb_package_edit_locks') && rb_isSkipped('cdb_recycle_bin'), 'housekeeping tables skipped');
ok(!rb_isSkipped('cdb_add_order') && !rb_isSkipped('cdb_users') && !rb_isSkipped('cdb_customers_packages') && !rb_isSkipped('cdb_recipients'), 'business tables captured');
ok(strlen(rb_triggerName(str_repeat('x', 80))) <= 64, 'long table names fit a trigger name');

echo "Labels\n";
ok(rb_tableLabel('cdb_add_order') === 'Shipment' && rb_tableLabel('cdb_hr_pay_groups') === 'Hr pay groups', 'friendly names');

if (!$withDb) {
    echo "\n$pass passed, $fail failed (set RB_TEST_DB=1 for the database checks)\n";
    exit($fail ? 1 : 0);
}

// ---------------------------------------------------------------------------
echo "Database\n";
class RbTestUser
{
    public $logged_in = true;
    public $userlevel;
    public $uid;
    public $perms;
    public function __construct($lvl, $uid, $perms) { $this->userlevel = $lvl; $this->uid = $uid; $this->perms = $perms; }
    public function cdp_hasPermission($p) { return $this->perms === ['*'] || count(array_intersect((array) $p, $this->perms)) > 0; }
}
$super = new RbTestUser(9, 1, ['*']);
$admin = new RbTestUser(2, 2, ['view_recycle_bin', 'restore_recycle_bin', 'purge_recycle_bin']);
$staffAll = new RbTestUser(4, 3, ['view_recycle_bin', 'restore_recycle_bin', 'purge_recycle_bin']);
$customer = new RbTestUser(1, 4, ['view_recycle_bin']);
ok(rb_canPurge($super) && rb_canPurge($admin), 'super admin and administrator may purge');
ok(!rb_canPurge($staffAll) && rb_canRestore($staffAll), 'staff with the purge permission still may not purge, may restore');
ok(!rb_canView($customer), 'customers never see the bin');
ok(!rb_canPurge(new RbTestUser(2, 5, ['view_recycle_bin'])), 'administrator without the purge permission may not purge');

$run = substr(bin2hex(random_bytes(4)), 0, 8); // bin and log rows can never be deleted: every run uses its own ids
$_SESSION['userid'] = 1;
$_SESSION['name'] = 'Test Admin';
$_SESSION['userlevel'] = 9;
$db = new Conexion();
$pdo = $db->dbh;
$pdo->exec('DROP TABLE IF EXISTS cdb_rbt_parent, cdb_rbt_child, cdb_rbt_notrig');
$pdo->exec("CREATE TABLE cdb_rbt_parent (id INT AUTO_INCREMENT PRIMARY KEY, order_prefix VARCHAR(5), order_no VARCHAR(20), amount DECIMAL(18,6), at DATETIME NULL,
    note TEXT NULL, blobby BLOB NULL, flag TINYINT NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec('CREATE TABLE cdb_rbt_child (id INT AUTO_INCREMENT PRIMARY KEY, parent_id INT NOT NULL, name VARCHAR(50)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$pdo->exec('CREATE TABLE cdb_rbt_notrig (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50), qty DECIMAL(10,2)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$rep = rb_syncTriggers(true);
ok(in_array('cdb_rbt_parent', $rep['created'], true) && in_array('cdb_rbt_child', $rep['created'], true), 'triggers created for new tables');
$pdo->exec('DROP TRIGGER IF EXISTS ' . rb_triggerName('cdb_rbt_notrig'));
rb_triggerCache(true);

$note = "Ünïcødé 'quotes' \"double\" \\ back\nnew line 🚚";
$bin = random_bytes(16);
$ins = $pdo->prepare('INSERT INTO cdb_rbt_parent (order_prefix, order_no, amount, at, note, blobby) VALUES (?, ?, ?, ?, ?, ?)');
$ins->execute(['SAS', '900001', '12345678.123456', '2026-12-01 10:11:12', $note, $bin]);
$pid = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO cdb_rbt_parent (order_prefix, order_no, amount, at, note) VALUES ('SAS', '900002', NULL, NULL, NULL)");
$pid2 = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO cdb_rbt_child (parent_id, name) VALUES ($pid, 'a'), ($pid, 'b'), ($pid2, 'c')");
$before = $pdo->query("SELECT * FROM cdb_rbt_parent WHERE id = $pid")->fetch(PDO::FETCH_ASSOC);

// 1. Trigger path, multi-table delete through Conexion (like cdp_deleteFullCourier).
$GLOBALS['rb_batch'] = 'test-batch-1-' . $run;
$db->cdp_query('DELETE cdb_rbt_parent, cdb_rbt_child FROM cdb_rbt_parent INNER JOIN cdb_rbt_child ON cdb_rbt_child.parent_id = cdb_rbt_parent.id WHERE cdb_rbt_parent.id = :id');
$db->bind(':id', $pid);
ok($db->cdp_execute() !== false, 'multi-table delete runs');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_rbt_parent WHERE id = $pid")->fetchColumn() === 0, 'row is gone from its table');
$rows = $pdo->query("SELECT * FROM cdb_recycle_bin WHERE batch_id = 'test-batch-1-$run' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
ok(count($rows) === 3, 'parent and both children are in the bin as one batch');
$par = array_values(array_filter($rows, function ($r) { return $r['table_name'] === 'cdb_rbt_parent'; }))[0] ?? null;
ok($par && $par['label'] === 'SAS900001' && $par['capture'] === 'trigger', 'label worked out from prefix and number');
ok($par && $par['deleted_by'] == 1 && $par['deleted_by_name'] === 'Test Admin', 'who deleted it is recorded');

// 2. Restore puts it back exactly.
$r = rb_restoreBatch($super, 'test-batch-1-' . $run);
ok($r['ok'], 'restore succeeds: ' . $r['message']);
$after = $pdo->query("SELECT * FROM cdb_rbt_parent WHERE id = $pid")->fetch(PDO::FETCH_ASSOC);
ok($after == $before, 'restored row is identical (decimal, datetime, unicode, binary)');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_rbt_child WHERE parent_id = $pid")->fetchColumn() === 2, 'children restored');
ok($pdo->query("SELECT DISTINCT status FROM cdb_recycle_bin WHERE batch_id = 'test-batch-1-$run'")->fetchColumn() === 'restored', 'entry marked restored');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_deletion_log WHERE event = 'restored' AND batch_id = 'test-batch-1-$run'")->fetchColumn() === 1, 'restore written to the deletion log');

// 3. Restore refuses when the id is taken again, and changes nothing.
$GLOBALS['rb_batch'] = 'test-batch-2-' . $run;
$db->cdp_query('DELETE FROM cdb_rbt_parent WHERE id = :id');
$db->bind(':id', $pid2);
$db->cdp_execute();
$pdo->exec("INSERT INTO cdb_rbt_parent (id, order_no) VALUES ($pid2, 'REUSED')");
$r = rb_restoreBatch($super, 'test-batch-2-' . $run);
ok(!$r['ok'] && strpos($r['message'], 'same ID') !== false, 'restore refused on an id clash');
ok($pdo->query("SELECT order_no FROM cdb_rbt_parent WHERE id = $pid2")->fetchColumn() === 'REUSED', 'the record now using the id is untouched');

// 4. NULLs restore as NULL.
$pdo->exec("DELETE FROM cdb_rbt_parent WHERE id = $pid2");
$GLOBALS['rb_batch'] = 'test-batch-2b-' . $run;
$pdo->exec("INSERT INTO cdb_rbt_parent (order_prefix, order_no, amount, at, note) VALUES ('SAS', '900003', NULL, NULL, NULL)");
$pid3 = (int) $pdo->lastInsertId();
$db->cdp_query('DELETE FROM cdb_rbt_parent WHERE id = :id');
$db->bind(':id', $pid3);
$db->cdp_execute();
rb_restoreBatch($super, 'test-batch-2b-' . $run);
$n = $pdo->query("SELECT amount IS NULL AND at IS NULL AND note IS NULL AND blobby IS NULL FROM cdb_rbt_parent WHERE id = $pid3")->fetchColumn();
ok((int) $n === 1, 'NULL values restore as NULL, not the text "null"');

// 5. Raw PDO deletes (bypassing Conexion) are caught by the trigger.
$pdo->exec("SET @sl_batch = 'test-batch-raw-$run'");
$pdo->exec("DELETE FROM cdb_rbt_child WHERE name = 'c'");
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_recycle_bin WHERE batch_id = 'test-batch-raw-$run'")->fetchColumn() === 1, 'raw PDO delete captured');

// 6. Application fallback on a table with no trigger: single, alias, positional params.
$pdo->exec("INSERT INTO cdb_rbt_notrig (name, qty) VALUES ('one', 1.50), ('two', 2.25), ('three', 3)");
$GLOBALS['rb_batch'] = 'test-batch-app-' . $run;
rb_sessionContext($pdo, false);
$db->cdp_query('DELETE FROM cdb_rbt_notrig WHERE name = :n');
$db->bind(':n', 'one');
$db->cdp_execute();
$db->cdp_query('DELETE FROM cdb_rbt_notrig WHERE qty > ? ORDER BY id LIMIT 1');
$db->bind(1, 2);
$db->cdp_execute();
// A DELETE the server rejects (no row removed) must not leave a copy behind.
$binN = (int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn();
$db->cdp_query('DELETE FROM cdb_rbt_notrig WHERE qty > 0 AND no_such_column = 1');
$bad = $db->cdp_execute();
ok($bad === false && (int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn() === $binN, 'a failed DELETE leaves no phantom bin entry');
$pdo->beginTransaction();
$db->cdp_query('DELETE FROM cdb_rbt_notrig WHERE name = :n');
$db->bind(':n', 'three');
$db->cdp_execute();
$pdo->rollBack();
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_rbt_notrig WHERE name = 'three'")->fetchColumn() === 1
    && (int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn() === $binN, 'inside a caller transaction that rolls back, the copy rolls back too');
$app = $pdo->query("SELECT label, capture, row_data FROM cdb_recycle_bin WHERE batch_id = 'test-batch-app-$run' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
ok(count($app) === 2 && $app[0]['capture'] === 'app' && $app[0]['label'] === 'one', 'rows without a trigger are copied by the application');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_rbt_notrig")->fetchColumn() === 1, 'and still deleted');
$r = rb_restoreBatch($super, 'test-batch-app-' . $run);
ok($r['ok'] && $pdo->query("SELECT qty FROM cdb_rbt_notrig WHERE name = 'one'")->fetchColumn() === '1.50', 'application-captured rows restore too');

// 7. Purge: data cleared, tombstone kept, admin only, bin and log protected.
$GLOBALS['rb_batch'] = 'test-batch-purge-' . $run;
$db->cdp_query('DELETE FROM cdb_rbt_parent WHERE id = :id');
$db->bind(':id', $pid);
$db->cdp_execute();
$r = rb_purgeBatch($staffAll, 'test-batch-purge-' . $run, 'no longer needed');
ok(!$r['ok'], 'staff cannot purge');
$r = rb_purgeBatch($admin, 'test-batch-purge-' . $run, '');
ok(!$r['ok'], 'a reason is required');
$r = rb_purgeBatch($admin, 'test-batch-purge-' . $run, 'Duplicate entry made by mistake');
ok($r['ok'], 'administrator purges');
$t = $pdo->query("SELECT status, row_data, purge_reason, label FROM cdb_recycle_bin WHERE batch_id = 'test-batch-purge-$run'")->fetch(PDO::FETCH_ASSOC);
ok($t['status'] === 'purged' && $t['row_data'] === null && $t['purge_reason'] === 'Duplicate entry made by mistake' && $t['label'] === 'SAS900001', 'tombstone keeps what it was and why, without the data');
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_deletion_log WHERE event = 'purged' AND batch_id = 'test-batch-purge-$run'")->fetchColumn() === 1, 'purge written to the deletion log');
$blocked = false;
try {
    $pdo->exec("DELETE FROM cdb_recycle_bin WHERE batch_id = 'test-batch-purge-$run'");
    $blocked = (int) $pdo->query("SELECT COUNT(*) FROM cdb_recycle_bin WHERE batch_id = 'test-batch-purge-$run'")->fetchColumn() > 0;
} catch (Throwable $e) {
    $blocked = true;
}
ok($blocked, 'bin entries cannot be deleted');
$blocked = false;
try {
    $pdo->exec("UPDATE cdb_deletion_log SET reason = 'x'");
    $blocked = (int) $pdo->query("SELECT COUNT(*) FROM cdb_deletion_log WHERE reason = 'x'")->fetchColumn() === 0;
} catch (Throwable $e) {
    $blocked = true;
}
ok($blocked, 'deletion log cannot be edited');

// 8. Soft-deleted shipment: restore to the previous status, then purge removes it with its children.
$pdo->exec("INSERT INTO cdb_add_order (user_id, order_prefix, order_no, status_courier, is_deleted) VALUES (1, 'SAS', '777001', 21, 1)");
$oid = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO cdb_add_order_item (order_id) VALUES ($oid)");
$GLOBALS['rb_batch'] = 'test-batch-soft-' . $run;
rb_softDelete('cdb_add_order', $oid, 'SAS777001', ['status_courier' => 3], 'customer cancelled');
$list = rb_listBatches($super, ['status' => 'binned', 'q' => 'SAS777001', 'from' => '', 'to' => '']);
ok($list['total'] === 1 && $list['rows'][0]['type'] === 'Shipment' && $list['rows'][0]['soft'], 'soft-deleted shipment listed in the bin');
$r = rb_restoreBatch($admin, 'test-batch-soft-' . $run);
$o = $pdo->query("SELECT is_deleted, status_courier FROM cdb_add_order WHERE order_id = $oid")->fetch(PDO::FETCH_ASSOC);
ok($r['ok'] && (int) $o['is_deleted'] === 0 && (int) $o['status_courier'] === 3, 'restore un-deletes and puts the status back');
$pdo->exec("UPDATE cdb_add_order SET is_deleted = 1, status_courier = 21 WHERE order_id = $oid");
$GLOBALS['rb_batch'] = 'test-batch-soft2-' . $run;
rb_softDelete('cdb_add_order', $oid, 'SAS777001', ['status_courier' => 3]);
$binBefore = (int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn();
$r = rb_purgeBatch($super, 'test-batch-soft2-' . $run, 'Test purge');
ok($r['ok'] && (int) $pdo->query("SELECT COUNT(*) FROM cdb_add_order WHERE order_id = $oid")->fetchColumn() === 0
    && (int) $pdo->query("SELECT COUNT(*) FROM cdb_add_order_item WHERE order_id = $oid")->fetchColumn() === 0, 'purge removes the shipment and its items for good');
ok((int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn() === $binBefore, 'a purge does not file its own deletes back into the bin');

// 8b. Saving an edit rewrites the items: that is not a deletion, nothing goes to the bin.
$pdo->exec("INSERT INTO cdb_add_order (user_id, order_prefix, order_no) VALUES (1, 'SAS', '777002')");
$oid2 = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO cdb_add_order_item (order_id, order_item_description) VALUES ($oid2, 'old item')");
$binN = (int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn();
cdp_deleteCourierPackages($oid2);
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_add_order_item WHERE order_id = $oid2")->fetchColumn() === 0
    && (int) $pdo->query('SELECT COUNT(*) FROM cdb_recycle_bin')->fetchColumn() === $binN, 'item rewrite on save is not filed in the bin');
ok((int) $pdo->query('SELECT COALESCE(@sl_rb_off, 0)')->fetchColumn() === 0, 'capture is back on after the rewrite');
$pdo->exec("DELETE FROM cdb_add_order WHERE order_id = $oid2");

// 9. Activity hook: cancellations and deletions reach the deletion log.
cdp_activityLog(['module' => 'pickups', 'verb' => 'update', 'action' => 'pickup.cancel', 'entity_type' => 'pickup', 'entity_id' => 55, 'entity_label' => 'PCK55-' . $run, 'summary' => 'Cancelled pickup PCK55']);
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_deletion_log WHERE event = 'cancelled' AND entity_label = 'PCK55-$run'")->fetchColumn() === 1, 'cancellation logged');
cdp_activityLog(['module' => 'customers', 'verb' => 'delete', 'entity_type' => 'customer', 'entity_id' => 9, 'entity_label' => 'Ama Mensah ' . $run, 'summary' => 'Deleted customer Ama Mensah']);
ok((int) $pdo->query("SELECT COUNT(*) FROM cdb_deletion_log WHERE event = 'deleted' AND entity_label = 'Ama Mensah $run'")->fetchColumn() === 1, 'deletion logged');

// 10. A capture failure refuses the DELETE (nothing lost silently).
$pdo->exec('DROP TRIGGER IF EXISTS ' . rb_triggerName('cdb_rbt_notrig'));
rb_triggerCache(true);
$pdo->exec('ALTER TABLE cdb_recycle_bin ADD rb_test_required INT NOT NULL'); // strict mode: the copy's INSERT now fails
$pdo->exec("INSERT INTO cdb_rbt_notrig (name, qty) VALUES (NULL, 9)");
$db->cdp_query('DELETE FROM cdb_rbt_notrig WHERE qty = 9');
$res = $db->cdp_execute();
$pdo->exec('ALTER TABLE cdb_recycle_bin DROP COLUMN rb_test_required');
ok($res === false && (int) $pdo->query('SELECT COUNT(*) FROM cdb_rbt_notrig WHERE qty = 9')->fetchColumn() === 1, 'delete refused when its copy cannot be saved');

// 11. Column change → trigger refreshed.
$pdo->exec('ALTER TABLE cdb_rbt_child ADD extra VARCHAR(10) NULL');
$rep = rb_syncTriggers(true);
ok(in_array('cdb_rbt_child', $rep['updated'], true), 'trigger re-created after a column is added');

$pdo->exec('DROP TABLE IF EXISTS cdb_rbt_parent, cdb_rbt_child, cdb_rbt_notrig');
rb_syncTriggers(true);
echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
