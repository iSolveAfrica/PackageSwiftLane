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
require_login();
require_staff();
require_permission('view_client_list');

require_once("../../helpers/querys.php");

$errors = array();



if (empty($_POST['id']))

    $errors['id'] = 'Please select file';

if (empty($errors)) {
    // The file id is any attachment: its package must be in the user's branch.
    $db = new Conexion;
    $db->cdp_query('SELECT order_id FROM cdb_customer_package_files WHERE id = :id LIMIT 1');
    $db->bind(':id', (int) $_POST['id']);
    $db->cdp_execute();
    $fileRow = $db->cdp_registro();
    if (!$fileRow || !cdp_ajaxScopedRecord('cdb_customers_packages', (int) $fileRow->order_id)) {
        $errors['id'] = 'File not found. Refresh the page and try again.';
    }
}

if (empty($errors)) {

    $data = array(

        'id' => trim($_POST['id'])
    );

    $insert = cdp_deleteFileCustomerPackages($data);

    if ($insert) {

        $messages[] =  $lang['message_ajax_success_delete'];
    } else {

        $errors['critical_error'] = $lang['message_ajax_error1'];
    }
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
?>