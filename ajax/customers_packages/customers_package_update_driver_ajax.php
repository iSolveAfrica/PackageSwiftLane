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
notify_after_response(); // email + WhatsApp go out after the response (helpers/after_response.php)
require_staff();
require_permission(['assign_driver_package', 'assign_drivers']);

require_once("../../helpers/querys.php");

session_start();

$db = new Conexion;

$user = new User;
$core = new Core;
$errors = array();


if (empty($_POST['driver_id']))
    $errors['driver_id'] = $lang['validate_field_ajax164'];
elseif (!cdp_ajaxScopedRecord('cdb_customers_packages', (int) ($_POST['id_shipment'] ?? 0)))
    $errors['id_shipment'] = 'Package not found in your branch. Open it from the list and try again.';

if (empty($errors)) {

    $customer_packages = cdp_getCustomerPackagePrint(cdp_sanitize($_POST['id_shipment']))['data'];
    
    $sender_id = $customer_packages->sender_id;
    $sender_data = cdp_getSenderCourier($sender_id);
    
    $driver_data = cdp_getSenderCourier(cdp_sanitize($_POST['driver_id']));

    // Inside a consolidation the package quotes the CONSOLIDATION's ETA.
    $eta_value = cdp_getEffectiveEta(
        (int) cdp_sanitize($_POST['id_shipment']),
        $customer_packages->order_no ?? '',
        $customer_packages->order_deli_time ?? null,
        $customer_packages->is_consolidate ?? null,
        true
    );
    $eta = ($eta_value !== '' && $eta_value !== 'N/A') ? "*Estimated Time of Arrival:* " . $eta_value . "\n\n" : "\n";

    $data = array(
        'id_shipment' => trim($_POST['id_shipment']),
        'driver_id' => trim($_POST['driver_id']),
    );

    $insert = cdp_updateDriverPackage($data);

    if ($insert) {

        $messages[] = $lang['message_ajax_success_updated'];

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
        $db->bind(':order_id',  $_POST['id_shipment']);
        $db->bind(':notification_description',  $lang['notification_shipment15']);
        $db->bind(':shipping_type', '4');
        $db->bind(':notification_date',  date("Y-m-d H:i:s"));

        $db->cdp_execute();


        $notification_id = $db->dbh->lastInsertId();

        //NOTIFICATION TO DRIVER
        cdp_insertNotificationsUsers($notification_id, $_POST["driver_id"]);

        //NOTIFICATION TO ADMIN AND EMPLOYEES
        $users_employees = cdp_getUsersAdminEmployees();
        foreach ($users_employees as $key) {
            cdp_insertNotificationsUsers($notification_id, $key->id);
        }

        //NOTIFICATION TO CUSTOMER
        cdp_insertNotificationsUsers($notification_id, $_POST['id_senderclient_driver_update']);

        try {
            require_once("../notify_whatsapp/api_whatsapp_service_v2.php");
    
            // Only send if sender has phone
            if ($sender_data && !empty($sender_data->phone)) {
                $whatsapp_body = "Dear {$sender_data->fname } {$sender_data->lname },\n\n
                Your shipment has been updated with a new rider. Here are the details:\n
                *Tracking Number:* {$customer_packages->order_prefix}{$customer_packages->order_no}\n
                *Courier:* {$driver_data->fname}\n
                $eta
                
                Login to your account for more details.";

                // Send WhatsApp notification
                $wa_result = sendNotificationWhatsApp_v2($sender_data, $whatsapp_body);

                // Log result (don't fail shipment if WhatsApp fails)
                if (!$wa_result['success']) {
                    error_log("WhatsApp notification failed for order {$order_id}: " . $wa_result['message']);
                }
            }
        } catch (Exception $e) {
            error_log('WhatsApp notification error for order ' . $order_id . ': ' . $e->getMessage());
        }

        $errors['critical_error'] =  $lang['message_error'];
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