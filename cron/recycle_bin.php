#!/usr/bin/env php
<?php
/**
 * cron/recycle_bin.php
 *
 * Keeps the recycle bin's capture current (helpers/recycle_bin.php):
 *   - creates the bin tables if they are missing;
 *   - installs a BEFORE DELETE trigger on every business table, and re-creates
 *     it when the table's columns change, so a deleted row is always copied
 *     whole into cdb_recycle_bin;
 *   - files shipments that were soft-deleted before the bin existed.
 *
 * Run once after deploying, then daily (new tables appear as modules are
 * switched on, and columns are added by migrations):
 *   php /var/www/html/PackageSwiftLane/cron/recycle_bin.php
 * Nothing is ever purged automatically: only an administrator empties the bin.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../loader.php';
require_once __DIR__ . '/../helpers/recycle_bin.php';

$stamp = '[' . date('Y-m-d H:i:s') . '] recycle-bin';
$rep = rb_syncTriggers(true);
foreach (['created', 'updated', 'dropped'] as $k) {
    if ($rep[$k]) {
        echo "$stamp trigger $k: " . implode(', ', $rep[$k]) . "\n";
    }
}
foreach ($rep['failed'] as $t => $err) {
    echo "$stamp FAILED $t: $err\n";
}
$back = rb_backfillSoftDeleted();
if ($back > 0) {
    echo "$stamp filed $back shipment(s) deleted before the recycle bin existed\n";
}
echo "$stamp done: {$rep['tables']} table(s) captured, {$rep['skipped']} housekeeping table(s) skipped" . ($rep['failed'] ? ', ' . count($rep['failed']) . ' problem(s); see docs/RECYCLE_BIN.md' : '') . "\n";
exit($rep['ok'] ? 0 : 1);
