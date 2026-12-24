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



require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/querys.php');
require_login();
require_permission('view_recipients');


$db = new Conexion;
$user = new User;
$userData = $user->cdp_getUserData();
$ctx = cdp_getAgencyContext();

$search = cdp_sanitize($_REQUEST['search']);

$tables = "cdb_recipients AS r INNER JOIN cdb_users AS u ON r.sender_id = u.id";
$fields = "u.fname AS sender_fname, u.lname AS sender_lname, r.*, u.username";

$sWhere = "r.sender_id != ''";

if ((int)$userData->userlevel === 1) {
	$sWhere .= " AND r.sender_id = " . (int)$_SESSION['userid'];
} elseif (cdp_roleIsClient((int) $userData->userlevel) || cdp_roleHasFlag((int) $userData->userlevel, 'is_driver')) {
	// riders have no address book of their own; a custom customer role sees its own rows
	$sWhere .= cdp_roleIsClient((int) $userData->userlevel) ? " AND r.sender_id = " . (int)$_SESSION['userid'] : " AND 1=0";
} elseif ($ctx['is_restricted'] && $ctx['agency_id'] !== null) {
	$sWhere .= " AND (r.agency_id = " . (int)$ctx['agency_id'] . " OR u.agency_id = " . (int)$ctx['agency_id'] . ")";
} elseif ($ctx['is_restricted']) {
	$sWhere .= " AND 1=0";
}

if ($search != null) {
    $sWhere .= " AND (r.fname LIKE '%" . $search . "%' OR r.lname LIKE '%" . $search . "%' OR u.fname LIKE '%" . $search . "%' OR u.lname LIKE '%" . $search . "%')";
}

// // pagination variables
$page = isset($_REQUEST['page']) ? $_REQUEST['page'] : 1;
$per_page = (($_REQUEST['per_page'] ?? '') === 'all') ? 1000000000 : (in_array((int)($_REQUEST['per_page'] ?? 0), [25, 50, 100], true) ? (int)$_REQUEST['per_page'] : 25); //how much records you want to show
$adjacents  = 4; //gap between pages after number of adjacents
$offset = ($page - 1) * $per_page;

$sql = "SELECT $fields FROM  $tables WHERE $sWhere ORDER BY u.fname, r.fname"; // Ordena por nombre del remitente y destinatario
$db->cdp_query("SELECT COUNT(*) AS cdp_total FROM (" . $sql . ") AS cdp_cnt");
$cdp_cnt_row = $db->cdp_registro();
$numrows = $cdp_cnt_row ? (int) $cdp_cnt_row->cdp_total : 0;

$db->cdp_query($sql . " LIMIT $offset, $per_page");
$data = $db->cdp_registros();

$total_pages = ceil($numrows / $per_page);

if ($numrows > 0) { ?>
<div class="table-responsive">
    <table id="zero_config" class="table table-condensed table-hover table-striped custom-table-checkbox">
        <thead>
            <tr>
                <th class="text-center"><b><?php echo $lang['report-text37'] ?></b></th>
                <th class="text-center"><b><?php echo $lang['report-text388'] ?></b></th>
                <th class="text-center"><b><?php echo $lang['messagesform59'] ?></b></th>
                <th class="text-center"><b><?php echo $lang['messagesform60'] ?></b></th>
                <th class="text-center"><b><?php echo $lang['edit-clien43'] ?></b></th>
            </tr>
        </thead>

        <?php if (!$data) { ?>
            <tr>
                <td colspan="6">
                    <?php echo "<i align='center' class='display-3 text-warning d-block'><img src='assets/images/alert/ohh_shipment.png' width='150' /></i>", false; ?>
                </td>
            </tr>
        <?php } else { ?>
            <?php foreach ($data as $recipient) { ?>
                <tr>
                    <td class="text-center"><?php echo $recipient->sender_fname . ' ' . $recipient->sender_lname; ?></td>
                    <td class="text-center"><?php echo $recipient->fname . ' ' . $recipient->lname; ?></td>
                    <td class="text-center"><?php echo $recipient->email; ?></td>
                    <td class="text-center"><?php echo $recipient->phone; ?></td>
                    <td align='center'>
                        <a onclick="cdp_eliminar('<?php echo $recipient->id; ?>')" id="item_<?php echo $recipient->id; ?>" class="delete" data-toggle="tooltip" data-placement="top" title="<?php echo $lang['edit-clien47'] ?>">
                            <div class="icon-holder"><i class="fi fi-rr-trash"></i></div>
                        </a>
                    </td>
                </tr>
            <?php } ?>
        <?php } ?>
        </table>

        <div class="pull-right">
            <?php echo cdp_paginate($page, $total_pages, $adjacents, $lang, 'recipients_admin_list'); ?>
        </div>
    </div>
<?php } ?>
