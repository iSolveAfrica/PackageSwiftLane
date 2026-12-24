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



require_once('helpers/querys.php');
require_once('helpers/fs_reports.php');

$db = new Conexion;

$customer_id = (int) ($_REQUEST['customer_id'] ?? 0);
require_once(dirname(__DIR__, 4) . '/helpers/report_access.php');
$range = cdp_reportRange($_REQUEST['range'] ?? '');


// Financial Sheet ledger — same source as the on-screen report.
$fecha_inicio = '';
$fecha_fin = '';
$r = cdp_fsReportRange($range);
if ($r) { $fecha_inicio = substr($r[0], 0, 10); $fecha_fin = substr($r[1], 0, 10); }

$data = cdp_fsCustomerBalances([
    'customer_id' => $customer_id,
    'range'       => $range,
    'owing_only'  => true,
]);
$numrows = count($data);


?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html dir="<?php echo $direction_layout; ?>">

<head>
    <meta http-equiv='Content-Type' content='text/html; charset=UTF-8' />
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="theme-color" content="#ffffff">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!-- Tell the browser to be responsive to screen width -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Meta Description (for search results) -->
    <meta name="description" content="<?php echo htmlspecialchars($core->meta_description, ENT_QUOTES, 'UTF-8'); ?>">
    <!-- Author (content owner) -->
    <meta name="author" content="CODDINGPRO">
    <!-- Keywords (related keywords) -->
    <meta name="keywords" content="<?php echo htmlspecialchars($core->meta_keywords, ENT_QUOTES, 'UTF-8'); ?>">
    <!-- Open Graph Meta (for social media sharing, like Facebook) -->
    <meta property="og:title" content="<?php echo htmlspecialchars($core->og_title, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($core->og_description, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:type" content="<?php echo htmlspecialchars($core->og_type, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:url" content="<?php echo htmlspecialchars($core->og_url, ENT_QUOTES, 'UTF-8'); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars($core->og_image, ENT_QUOTES, 'UTF-8'); ?>">
    <!-- Favicon icon -->
    <link rel="icon" type="image/png" sizes="16x16" href="assets/uploads/favicon.png">

    <title><?php echo $lang['report-text81'] ?></title>

    <link href="assets/custom_dependencies/print_report.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Tajawal&subset=arabic" rel="stylesheet">
    <style>
        * {
            font-family: 'Tajawal';
        }
    </style>
</head>

<body>
    <div id="page-wrap">

        <h2><?php echo $core->site_name; ?><br>
            <?php echo $lang['report-text81'] ?> <br>

            [<?php echo cdp_reportRangeLabel($range); ?>] <br>


        </h2>


        <table>
            <tr>
                <th></th>
                <th class="text-left"><b><?php echo $lang['report-text82'] ?></b></th>
                <th class="text-left"><b><?php echo $lang['modal-text16'] ?></b></th>
            </tr>

            <?php

            if ($numrows > 0) {

                $count = 0;
                $order_pagado = 0;
                $order_total = 0;
                $sumador_balance = 0;

                foreach ($data as $row) {

                    $sumador_balance += $row->balance_ghs;



                    $count++;

                    $order_pagado = 0;
                    $order_total = 0;

            ?>

                    <tr>
                        <td><b><?php echo $count; ?> </b></td>
                        <td class="text-left">
                            <?php echo $row->customer; ?>
                        </td>

                        <td class="text-left">
                            <?php echo '₵' . number_format($row->balance_ghs, 2); ?>
                        </td>
                    </tr>
                <?php
                }
                ?>

                <tr>
                    <td class="text-left"><b>TOTAL</b></td>


                    <td></td>
                    <td class="text-left">
                        <b><?php echo '₵' . number_format($sumador_balance, 2); ?> </b>
                    </td>

                </tr>
            <?php
            }
            ?>


        </table>

        <button class='button -dark center no-print' onClick="window.print();" style="font-size:16px; margin-top: 20px;"><?php echo $lang['report-text5'] ?> &nbsp;&nbsp; <i class="fa fa-print"></i></button>
    </div>

</body>

</html>