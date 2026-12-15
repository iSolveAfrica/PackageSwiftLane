<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Staff profile (Swift Lane design: views/sl/pages/StaffProfile.php). ?user=<id>
// Everything about one employee: account, employment, badge, access, activity,
// performance, attendance, leave, pay and records. Anyone may open their own;
// other profiles need a staff permission and a higher rank (cdp_canManageUser).
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/staff_profile.php';
$targetId = (int) ($_GET['user'] ?? $user->uid);
$d = sl_staffProfileData($user, $core, $targetId);
if (!$d) {
    header('Location: users_list.php');
    exit;
}
if (!empty($d['denied'])) {
    header('Location: error403.php');
    exit;
}
sl_render('StaffProfile', ['id' => 'staff', 'title' => $d['self'] ? 'My profile' : $d['name'], 'board' => 'StaffProfile'], $d);
