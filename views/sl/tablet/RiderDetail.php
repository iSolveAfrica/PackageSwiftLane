<?php
/** T-Riders from rider_detail.php: $d = sl_riderDetailData(). The list beside it needs view_user_list, as drivers_list.php asks. */
$r = $d;
$list = $user->cdp_hasPermission('view_user_list') ? sl_driversData($user, $core) : null;
require __DIR__ . '/_rider.php';
