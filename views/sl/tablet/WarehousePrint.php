<?php
/** T-Print from warehouse_print.php (needs warehouse_view): $d = sl_wpPrintPick(). */
$jobs = sl_wpPrintJobs($user);
$pick = $d;
require __DIR__ . '/_print.php';
