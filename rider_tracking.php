<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Staff live tracking board: every rider on a live map with their active
// deliveries. Responsive - full board on desktop, map + bottom sheet on
// mobile browsers / the PWA.

    require_once("loader.php");

    $user = new User();
    $core = new Core();

    if ($user->cdp_loginCheck() == true)
    {
        $permissions = $user->cdp_getUserPermissions();

        if (!$user->cdp_hasPermission('view_dashboard')) {
            header("location: error403.php");
            exit;
        }

        include('views/riders/rider_tracking.php');

    } else {
        header("location: login.php");
        exit;
    }
?>
