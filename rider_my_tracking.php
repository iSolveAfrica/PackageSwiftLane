<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Rider self-tracking screen (mobile browser / PWA): the rider goes online,
// shares GPS, and follows their own position and assigned deliveries.

    require_once("loader.php");

    $user = new User();
    $core = new Core();

    if ($user->cdp_loginCheck() == true)
    {
        $userData = $user->cdp_getUserData();

        // Riders only (drivers are userlevel 3).
        if ((int) $userData->userlevel !== 3) {
            header("location: error403.php");
            exit;
        }

        include('views/riders/rider_my_tracking.php');

    } else {
        header("location: login.php");
        exit;
    }
?>
