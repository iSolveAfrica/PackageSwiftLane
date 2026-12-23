<?php
/** T-Riders from drivers_list.php: $d = sl_driversData(); ?id= opens one, else the first with open jobs. */
$list = $d;
$busy = array_filter($d['rows'], fn($x) => $x['open'] > 0);
$open = (int) ($_GET['id'] ?? 0) ?: (int) ((reset($busy) ?: ($d['rows'][0] ?? []))['id'] ?? 0);
$r = $open ? sl_riderDetailData($user, $core, $open) : null;
require __DIR__ . '/_rider.php';
