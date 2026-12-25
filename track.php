<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
// *                                                                       *
// * This software and its source code are proprietary and confidential    *
// * property of iSolveAfrica Ltd. and were developed specifically for     *
// * Swiftlane.                                                            *
// *                                                                       *
// * The software may not be copied, reproduced, modified, distributed,    *
// * sublicensed, published, or used in whole or in part except as         *
// * expressly permitted under the applicable license or written           *
// * agreement with iSolveAfrica Ltd. Any permitted copies or derivative   *
// * works must retain this copyright notice and all applicable            *
// * proprietary notices.                                                  *
// *                                                                       *
// *************************************************************************



    require_once("loader.php");
    require_once 'helpers/sl_view.php';
    require_once 'views/sl/data/portal.php';
    $user = new User();
    $core = new Core();
    $raw = $_GET['order_track'] ?? $_GET['q'] ?? '';
    $invalid = !is_string($raw) || strlen($raw) > 100;
    $code = $invalid ? '' : trim($raw);
    $searched = $invalid || $code !== '';
    $loggedIn = $user->cdp_loginCheck();
    $viewer = $loggedIn && sl_userIs('client') ? (int) ($_SESSION['userid'] ?? 0) : 0;

    if ($searched) {
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow, nosnippet');
        header('Cache-Control: private, no-store');
    }
    $now = time();
    $hits = array_values(array_filter($_SESSION['sl_track_hits'] ?? [], fn($t) => $t > $now - 60));
    $throttled = $searched && count($hits) >= 30;
    if ($throttled) {
        http_response_code(429);
        header('Retry-After: ' . max(1, $hits[0] + 60 - $now));
    } elseif ($searched) {
        $hits[] = $now;
        if ($invalid) http_response_code(400);
    }
    $_SESSION['sl_track_hits'] = $hits;
    $d = ($throttled || $invalid)
        ? ['code' => $code, 'found' => false, 'searched' => true, 'throttled' => $throttled]
        : sl_trackData($code, $core, $viewer);
    $d['loggedIn'] = $loggedIn;
    $d['site'] = $core->site_name ?? 'Swift Lane';
    $d['rate'] = (float) ($core->exchange_rate ?? 0);
    sl_render('PublicTracking', ['title' => $searched ? 'Tracking result' : 'Track a parcel', 'board' => 'PublicTracking', 'plain' => true]
        + (!$searched ? ['robots' => 'index, follow', 'description' => 'Enter your tracking number to see where your Swift Lane parcel is and when it should arrive.', 'canonical' => 'track.php'] : []), $d);
