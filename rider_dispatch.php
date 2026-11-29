<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Dispatch board: manually assign a rider to shipments that are ready for
// pickup. Zone prices apply automatically; out-of-zone destinations prompt
// for a manual delivery price.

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

        include('views/riders/rider_dispatch.php');

    } else {
        header("location: login.php");
        exit;
    }
?>
