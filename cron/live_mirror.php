<?php
// *************************************************************************
// * Live mirror: staging's business data follows live's database until   *
// * staging becomes the live site (helpers/live_mirror.php). Switched on  *
// * and set up on Developer > Live mirror. Run every 15 minutes:          *
// *   */15 * * * * php /path/to/cron/live_mirror.php                      *
// * Does nothing while the mirror is off; stops itself after the move.    *
// *************************************************************************

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}
chdir(dirname(__DIR__));
require_once 'loader.php';
require_once 'helpers/cron_run.php';
require_once 'helpers/live_mirror.php';

$s = sl_lmState();
if (!$s['enabled']) {
    exit(0);
}
$r = cdp_cronWrap('live_mirror', function () {
    $r = sl_lmRun('cron');
    if (!$r['ok']) throw new RuntimeException($r['message']);
    return $r;
});
echo date('c') . ' ' . ($r['message'] ?? '') . "\n";
