<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
// *                                                                       *
// * AI Assistant - the customer chat assistant: chats handed to the team, *
// * what it has learned, questions to answer, a test box and settings.    *
// * See helpers/swift_ai.php.                                             *
// *                                                                       *
// *************************************************************************

    require_once("loader.php");
    require_once("helpers/swift_ai.php");

    $user = new User();
    $core = new Core();

    if ($user->cdp_loginCheck() == true) {

        $permissions = $user->cdp_getUserPermissions();

        if (!swiftai_canAnswer($user)) {
            header("location: error403.php");
            exit;
        }

        include('views/tools/swift_ai/swift_ai.php');

    } else {
        header("location: login.php");
        exit;
    }
?>
