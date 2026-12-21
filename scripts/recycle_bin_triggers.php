<?php
/**
 * Prints the recycle-bin capture triggers for the CURRENT database as SQL, for
 * a database administrator to run when the application's account may not
 * create triggers (no TRIGGER privilege):
 *
 *   php scripts/recycle_bin_triggers.php > recycle_bin_triggers.sql
 *   mysql -u <admin> <database> < recycle_bin_triggers.sql
 *
 * The SQL depends on each table's columns, so print it again after schema
 * changes (or grant TRIGGER and let cron/recycle_bin.php keep it current).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../loader.php';
require_once __DIR__ . '/../helpers/recycle_bin.php';

$pdo = rb_pdo();
if (!$pdo) {
    fwrite(STDERR, "No database connection.\n");
    exit(1);
}
echo "-- Recycle bin capture triggers, generated " . date('Y-m-d H:i:s') . " for " . CDP_DB_NAME . "\n";
echo "-- Run migrations/2026_12_21_recycle_bin.sql first.\nDELIMITER //\n";
$ledger = [];
foreach ($pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN) as $t) {
    if (rb_isSkipped($t)) {
        continue;
    }
    $cols = rb_columns($pdo, $t);
    if (!$cols) {
        continue;
    }
    echo 'DROP TRIGGER IF EXISTS ' . rb_q(rb_triggerName($t)) . "//\n" . rb_triggerSql($t, $cols) . "//\n";
    $ledger[] = '(' . $pdo->quote($t) . ', ' . $pdo->quote(rb_triggerName($t)) . ', ' . $pdo->quote(rb_signature($cols)) . ', NOW())';
}
foreach (rb_guardTriggers() as $name => [$table, $sql]) {
    echo "DROP TRIGGER IF EXISTS $name//\n$sql//\n";
}
echo "DELIMITER ;\n";
if ($ledger) {
    echo 'REPLACE INTO cdb_recycle_bin_triggers (table_name, trigger_name, signature, installed_at) VALUES ' . implode(",\n  ", $ledger) . ";\n";
}
