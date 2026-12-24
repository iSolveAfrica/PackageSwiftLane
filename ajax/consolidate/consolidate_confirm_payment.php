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
// Marks the consolidation paid: the customer role held this permission, so staff only.
require_staff();
require_permission('payments_gateways_consolidate_shipment');

$errors = array();
session_start();


$cdpConsId = (int) ($_POST['order_id_confirm_payment'] ?? 0);
$cdpCons   = null;

if ($cdpConsId <= 0) {
    $errors['order_id_confirm_payment'] = 'Please select invoice';
} else {
    // Agency-restricted staff confirm payments only on their own agency's consolidations.
    $cdpCons = cdp_getConsolidatePrint($cdpConsId)['data'];
    if (!$cdpCons || !cdp_ajaxRowInAgencyScope($cdpCons)) {
        $errors['order_id_confirm_payment'] = 'Please select invoice';
    }
}


$status_invoice = 1;



if (empty($errors)) {

    $data = array(
        'order_id' => $cdpConsId,
        'status_invoice' => $status_invoice
    );

    $insert = cdp_confirmPaymentConsolidate($data);

    if ($insert) {

        $messages[] = $lang['notification_shipment25'];

        // SAVE NOTIFICATION
        $db->cdp_query("
                    INSERT INTO cdb_notifications 
                    (
                        user_id,
                        order_id,
                        notification_description,
                        shipping_type,
                        notification_date

                    )
                    VALUES
                        (
                        :user_id,      
                        :order_id,

                        :notification_description,
                        :shipping_type,
                        :notification_date                    
                        )
                ");



        $db->bind(':user_id',  $_SESSION['userid']);
        $db->bind(':order_id', $cdpConsId);
        $db->bind(':notification_description', $lang['notification_shipment24']);
        $db->bind(':shipping_type', '2');
        $db->bind(':notification_date',  date("Y-m-d H:i:s"));

        $db->cdp_execute();


        $notification_id = $db->dbh->lastInsertId();


        $users_employees = cdp_getUsersAdminEmployees();

        foreach ($users_employees as $key) {

            cdp_insertNotificationsUsers($notification_id, $key->id);
        }

        // Notify the consolidation's own customer, not a user id taken from the request.
        cdp_insertNotificationsUsers($notification_id, (int) $cdpCons->sender_id);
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