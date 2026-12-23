<?php
/** T-Print from print_jobs.php: $d = sl_wpPrintJobs(). Choosing any parcel needs warehouse_view, as warehouse_print.php asks. */
$jobs = $d;
$pick = $user->cdp_hasPermission('warehouse_view') ? sl_wpPrintPick($_GET) : null;
require __DIR__ . '/_print.php';
