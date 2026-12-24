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



require_once("../../../loader.php");
require_once(__DIR__ . '/../../../helpers/ajax_guard.php');
require_login();
require_permission('view_role_assignment');
require_once(__DIR__ . '/../../../helpers/rbac.php');
if (!cdp_canEditRole($user, (int) ($_POST['id'] ?? 0))) {
    header('Content-type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'error', 'message' => 'You cannot edit a role at or above your own rank. Ask a super admin to make the change.']);
    exit;
}

// Deletes must arrive as POST: require_login() only checks the CSRF token on
// POST, so a GET link (e.g. ?id=5 in an email) must never reach the delete.
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

require_once("../../../helpers/querys.php");

$db = new Conexion;

$id = isset($_POST['id']) ? $_POST['id'] : null;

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

        if ((int)$id === 9) {
            $response['status'] = 'error';
            $response['message'] = isset($lang['super_admin_role_no_delete']) ? $lang['super_admin_role_no_delete'] : 'The Super Admin role cannot be deleted.';
            echo json_encode($response);
            exit;
        }

        $verifyExistsRole = cdp_verifyReferentialIntegrity('cdb_users', 'userlevel', $id);

        if ($verifyExistsRole) {

            $response['status'] = 'error1'; // Cambio aquí para manejar 'error1'
            $response['message'] = $lang['rolesp19'];
        } else {
            
            $delete = cdp_deleteRoles($id);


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
