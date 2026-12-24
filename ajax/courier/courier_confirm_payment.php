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
// Confirming that money arrived is a finance action, never a customer one (view_shipment_list let any
// customer mark any invoice paid).
require_staff();
require_permission(['verify_payments', 'fs_record_payment', 'manage_account_payments']);

$errors = array();
session_start();


if (empty($_POST['order_id_confirm_payment']))
    $errors['order_id_confirm_payment'] = 'Please select invoice';
elseif (!cdp_ajaxScopedRecord('cdb_add_order', (int) $_POST['order_id_confirm_payment']))
    $errors['order_id_confirm_payment'] = 'Shipment not found in your branch. Open it from the list and try again.';


$status_invoice = 1;



if (empty($errors)) {

    $data = array(
        'order_id' => trim($_POST['order_id_confirm_payment']),
        'status_invoice' => $status_invoice
    );

    $insert = cdp_confirmPaymentCourier($data);

    if ($insert) {
        require_once(__DIR__ . '/../../helpers/money_guard.php');
        try {
            cdp_clearForDelivery((int) $data['order_id'], (int) $_SESSION['userid']); // paid and checked: it may be handed over
        } catch (Throwable $e) {
            error_log('Paid shipment #' . (int) $data['order_id'] . ' not cleared: ' . $e->getMessage());
        }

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
        $db->bind(':order_id', $_POST["order_id_confirm_payment"]);
        $db->bind(':notification_description', $lang['notification_shipment24']);
        $db->bind(':shipping_type', '1');
        $db->bind(':notification_date',  date("Y-m-d H:i:s"));

        $db->cdp_execute();


        $notification_id = $db->dbh->lastInsertId();


        $users_employees = cdp_getUsersAdminEmployees();

        foreach ($users_employees as $key) {

            cdp_insertNotificationsUsers($notification_id, $key->id);
        }

        cdp_insertNotificationsUsers($notification_id, $_POST['customer_id_confirm_payment']);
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