#!/usr/bin/env php
<?php
/**
 * cron/security_controls.php
 *
 * Applies the database side of the security / performance controls
 * (helpers/security_controls.php) and prints what it found. Safe to run
 * any number of times: it only adds what is missing.
 *
 *   - append-only triggers on the audit trails; posted journals and their
 *     lines cannot be edited or deleted (corrections = linked reversals)
 *   - indexes for the busiest shipment / user / accounting lookups
 *   - default Log Center alerts (sign-in failures, permission changes,
 *     bulk exports, deletion spikes, denials, payment changes)
 *
 * Run once after deploying, then daily (new tables appear as modules are
 * switched on):
 *   php /var/www/html/PackageSwiftLane/cron/security_controls.php
 * Index creation on a large table can take a minute: run it off-peak.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../loader.php';
require_once __DIR__ . '/../helpers/security_controls.php';

$stamp = '[' . date('Y-m-d H:i:s') . '] security-controls';
$problems = 0;

foreach (['append-only' => sc_installAppendOnly(), 'index' => sc_ensureIndexes(true), 'alert' => sc_seedAlerts()] as $kind => $res) {
    foreach ($res as $name => $state) {
        if (strpos($state, 'failed') === 0) {
            $problems++;
        }
        if ($state !== 'present' && $state !== 'covered') {
            echo "$stamp $kind $name: $state\n";
        }
    }
}
echo "$stamp done" . ($problems ? " with $problems problem(s); see docs/SECURITY_PERFORMANCE_CONTROLS.md" : '') . "\n";
exit($problems ? 1 : 0);
