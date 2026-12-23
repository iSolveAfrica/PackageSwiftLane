<?php
/** T-ReportView: one report open in the reports screen (report_view.php). */
require_once CDP_ROOT . '/views/sl/data/reports.php';
$rv = $d;
$d = sl_reportsData($user, $core);
include __DIR__ . '/Reports.php';
