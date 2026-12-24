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
require_permission(['drivers_edit', 'edit_user']);

$user = new User;
$core = new Core;
$errors = array();

// Only staff who manage riders may change one, and only rider accounts they rank above
// (this endpoint used to accept any user id: any account's password and e-mail could be changed).
$riderTarget = cdp_getUserEdit4bozo((int) ($_POST['id'] ?? $_REQUEST['id'] ?? 0));
$riderRow = ($riderTarget && $riderTarget['rowCount'] == 1) ? $riderTarget['data'] : null;
require_once __DIR__ . '/../../helpers/rbac.php';
if (!$riderRow || !((int) $riderRow->userlevel === 3 || (function_exists('cdp_roleHasFlag') && cdp_roleHasFlag((int) $riderRow->userlevel, 'is_driver')))
    || (function_exists('cdp_canManageUser') && !cdp_canManageUser($user, (int) $riderRow->userlevel))) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'You can only change rider accounts you manage.']);
    exit;
}


// Partial saves: a field left blank keeps the driver's stored value, so a
// field nobody touched can never block saving the ones that were changed.
$currentRow = null;
$cur = cdp_getUserEdit4bozo((int) ($_POST['id'] ?? 0));
if ($cur && $cur['rowCount'] == 1) {
    $currentRow = $cur['data'];
}
if (!$currentRow) {
    $errors[] = 'Rider not found.';
} else {
    foreach (['fname', 'lname', 'email', 'phone', 'enrollment', 'vehiclecode', 'gender'] as $k) {
        $v = isset($_POST[$k]) ? trim((string) $_POST[$k]) : '';
        if ($v === '' || $v === 'undefined') {
            $_POST[$k] = (string) ($currentRow->$k ?? '');
        }
    }
    if (!isset($_POST['newsletter'])) $_POST['newsletter'] = (int) $currentRow->newsletter;
    if (!isset($_POST['active']))     $_POST['active']     = (int) $currentRow->active;
    if (!array_key_exists('notes', $_POST)) $_POST['notes'] = (string) $currentRow->notes;

    if (strcasecmp(trim($_POST['email']), (string) $currentRow->email) !== 0 && $_POST['email'] !== '') {
        if ($user->cdp_emailExists($_POST['email'], $_POST['id'])) {
            $errors[] = $lang['validate_field_ajax126'];
        } elseif (!$user->cdp_isValidEmail($_POST['email'])) {
            $errors[] = $lang['validate_field_ajax127'];
        }
    }
}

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



        $data = array(
            'enrollment' => cdp_sanitize($_POST['enrollment']),
            'vehiclecode' => cdp_sanitize($_POST['vehiclecode']),
            'email' => cdp_sanitize($_POST['email']),
            'lname' => cdp_sanitize($_POST['lname']),
            'fname' => cdp_sanitize($_POST['fname']),
            'newsletter' => intval($_POST['newsletter']),
            'notes' => cdp_sanitize($_POST['notes']),
            'phone' => cdp_sanitize($_POST['phone']),
            'gender' => cdp_sanitize($_POST['gender']),
            'active' => cdp_sanitize($_POST['active']),
            'id' => cdp_sanitize($_POST['id'])
        );



        $userDataEdit = cdp_getUserEdit4bozo($_POST['id']);



        if ($_POST['password'] != "") {

            $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
        } else {

            $data['password'] = $userDataEdit['data']->password;
        }




        $insert = cdp_updateDrivers($data);

        if ($insert) {
            if ($_POST['password'] != "") {
                sc_credentialsChanged((int) $_POST['id'], (int) $_POST['id'] !== (int) ($_SESSION['userid'] ?? 0));
            }
            $response['status'] = 'success';
            $response['message'] = $lang['message_ajax_success_updated'];
        } else {
            $response['status'] = 'error';
            $response['message'] = $lang['message_ajax_error1'];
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
?>