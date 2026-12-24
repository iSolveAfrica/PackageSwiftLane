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
require_once("../../helpers/querys.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_login();
require_safe_write();
require_permission('delete_user');

$db = new Conexion;

$id = (int) ($_POST['id'] ?? $_REQUEST['id'] ?? 0);
if (!isset($user) || !($user instanceof User)) $user = new User;

// Only staff who manage riders may change one, and only rider accounts they rank above
// (this endpoint used to accept any user id: any account's password and e-mail could be changed).
$riderTarget = cdp_getUserEdit4bozo((int) ($id));
$riderRow = ($riderTarget && $riderTarget['rowCount'] == 1) ? $riderTarget['data'] : null;
require_once __DIR__ . '/../../helpers/rbac.php';
if (!$riderRow || !((int) $riderRow->userlevel === 3 || (function_exists('cdp_roleHasFlag') && cdp_roleHasFlag((int) $riderRow->userlevel, 'is_driver')))
    || (function_exists('cdp_canManageUser') && !cdp_canManageUser($user, (int) $riderRow->userlevel))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You can only change rider accounts you manage.']);
    exit;
}


$errors = array();


if (CDP_APP_MODE_DEMO === true) {
?>

    <div class="alert alert-warning" id="success-alert">
        <p><span class="icon-minus-sign"></span><i class="close icon-remove-circle"></i>
            <span>Error! </span> There was an error processing the request
        <ul class="error">

            <li>
                <i class="icon-double-angle-right"></i>
                This is a demo version, this action is not allowed. Contact iSolveAfrica Ltd. to enable the full version of Swiftlane.

            </li>


        </ul>
        </p>
    </div>
    <?php
} else {

 

    if (empty($errors)) {

        header('Content-type: application/json; charset=UTF-8');
    
        $response = array();

        $verifyExistsShipment = cdp_verifyReferentialIntegrity('cdb_add_order', 'driver_id', $id);
        $verifyExistsCustomerPackages = cdp_verifyReferentialIntegrity('cdb_customers_packages', 'driver_id', $id);
        $verifyExistsConsolidate = cdp_verifyReferentialIntegrity('cdb_consolidate', 'driver_id', $id);

        if ($verifyExistsShipment || $verifyExistsCustomerPackages || $verifyExistsConsolidate) {

            $response['status'] = 'error1'; // Cambio aquí para manejar 'error1'
            $response['message'] = $lang['validate_field_ajax135'];
        } else {
            
            $delete = cdp_deleteUsersrhv5($id);


            if ($delete) {
                $response['status'] = 'success';
                $response['message'] = $lang['message_ajax_success_delete'];
            } else {
                $response['status'] = 'error';
                $response['message'] = $lang['message_ajax_error1'];
            }
        }

        echo json_encode($response);

    }


    if (!empty($errors)) {
    ?>
        <div class="alert alert-danger" id="success-alert">
            <p><span class="icon-minus-sign"></span><i class="close icon-remove-circle"></i>
                <?php echo $lang['message_ajax_error2']; ?>
            <ul class="error">
                <?php
                foreach ($errors as $error) { ?>
                    <li>
                        <i class="icon-double-angle-right"></i>
                        <?php
                        echo $error;

                        ?>

                    </li>
                <?php

                }
                ?>


            </ul>
            </p>
        </div>



    <?php
    }

    if (isset($messages)) {

    ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <p><span class="icon-info-sign"></span>
                <?php
                foreach ($messages as $message) {
                    echo $message;
                }
                ?>
            </p>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

<?php
    }
}
