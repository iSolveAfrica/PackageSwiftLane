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

ini_set('display_errors', 0);


require_once("../../loader.php");
require_once __DIR__ . '/../../helpers/sl_auth.php';
require_once(__DIR__ . '/../../helpers/unique_ids.php');

require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/uploads.php');
require_login();
notify_after_response(); // email + WhatsApp go out after the response (helpers/after_response.php)
require_permission('view_client_list');
require_staff(); // customers, riders and agency users never key in packages

require_once("../../helpers/querys.php");
// Message source for the message log and the transport gate (helpers/comms_gate.php),
// named here rather than read from this endpoint's file name.
require_once(__DIR__ . '/../../helpers/comms_gate.php');
if (function_exists('cdp_msgSetContext')) {
    cdp_msgSetContext(['source' => 'shipment_registered', 'source_label' => 'Shipment Registered', 'entity_type' => 'package']);
}
require_once("../../helpers/phpmailer/class.phpmailer.php");
require_once("../../helpers/phpmailer/class.smtp.php");
require_once("../notify_whatsapp/api_whatsapp_service_v2.php");

$user = new User;
$core = new Core;
$errors = array();


if (empty($_POST['tracking_purchase']))
    $errors['tracking_purchase'] = $lang['validate_field_ajax170'];

if (empty($_POST['provider_purchase']))
    $errors['provider_purchase'] = $lang['validate_field_ajax172'];

if (empty($_POST['price_purchase']))
    $errors['price_purchase'] = $lang['validate_field_ajax174'];

if (empty($_POST['sender_id']))
    $errors['sender_id'] = $lang['validate_field_ajax150'];

if (empty($_POST['sender_address_id']))
    $errors['sender_address_id'] = $lang['validate_field_ajax145'];

if (empty($_POST['agency']))
    $errors['agency'] = $lang['validate_field_ajax148'];

if (empty($_POST['origin_off']))
    $errors['origin_off'] = $lang['validate_field_ajax149'];

if (empty($_POST['order_no']))
    $errors['order_no'] = $lang['validate_field_ajax150'];

if (empty($_POST['order_item_category']))
    $errors['order_item_category'] = $lang['validate_field_ajax151'];

if (empty($_POST['order_package']))
    $errors['order_package'] = $lang['validate_field_ajax152'];

if (empty($_POST['order_courier']))
    $errors['order_courier'] = $lang['validate_field_ajax153'];

if (empty($_POST['order_service_options']))
    $errors['order_service_options'] = $lang['validate_field_ajax154'];

if (empty($_POST['order_deli_time']))
    $errors['order_deli_time'] = $lang['validate_field_ajax155'];

// Integrity check on the package number (see helpers/unique_ids.php): stored
// exactly as shown on the form, or refused with the reason. Never swapped.
$uid_prefix = (isset($_POST["prefix_check"]) && intval($_POST["prefix_check"]) == 1)
    ? cdp_sanitize($_POST["code_prefix2"] ?? '')
    : cdp_sanitize($_POST["code_prefix"] ?? '');
if (empty($errors)) {
    $uid_claim = cdp_uidClaimFor('package_no', $_POST['order_no'] ?? '', $_SESSION['userid'] ?? 0, $uid_prefix);
    if (!$uid_claim['ok']) {
        $errors['order_no'] = $uid_claim['error'];
    } else {
        $_POST['order_no'] = $uid_claim['value'];
    }
}

if (empty($errors)) {

    $settings = cdp_getSettingsCourier();

    $site_email = $settings->email_address;
    $check_mail = $settings->mailer;
    $names_info = $settings->smtp_names;
    $mlogo = $settings->logo;
    $msite_url = $settings->site_url;
    $msnames = $settings->site_name;
    //SMTP
    $smtphoste = $settings->smtp_host;
    $smtpuser = $settings->smtp_user;
    $smtppass = $settings->smtp_password;
    $smtpport = $settings->smtp_port;
    $smtpsecure = $settings->smtp_secure;
    $value_weight = $settings->value_weight;
    $meter = $settings->meter;


    $next_order = $_POST['order_no']; // claimed above, before anything else
    $min_cost_tax = $core->min_cost_tax;
    $min_cost_declared_tax = $core->min_cost_declared_tax;

    $date = date('Y-m-d', strtotime(cdp_sanitize($_POST["order_date"])));
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $status_invoice = 2;
    $status_courier = 2;
    $is_prealert = 1;

    if (isset($_POST["prefix_check"]) && intval($_POST["prefix_check"]) == 1) {
        $code_prefix = cdp_sanitize($_POST["code_prefix2"]);
    } else {
        $code_prefix = cdp_sanitize($_POST["code_prefix"]);
    }

    $dataShipment = array(
        'order_prefix' =>  $code_prefix,
        'order_no' => cdp_sanitize($_POST["order_no"]),
        'agency' =>  cdp_sanitize(intval($_POST["agency"])),
        'origin_off' =>  cdp_sanitize(intval($_POST["origin_off"])),
        'sender_id' =>  cdp_sanitize(intval($_POST["sender_id"])),
        'sender_address_id' =>  cdp_sanitize(intval($_POST["sender_address_id"])),
        'tracking_purchase' =>  cdp_sanitize($_POST["tracking_purchase"]),
        'provider_purchase' =>  cdp_sanitize($_POST["provider_purchase"]),
        'price_purchase' =>  cdp_sanitize(floatval($_POST["price_purchase"])),
        'order_package' =>  cdp_sanitize(intval($_POST["order_package"])),
        'order_item_category' =>  cdp_sanitize(intval($_POST["order_item_category"])),
        'order_courier' =>  cdp_sanitize(intval($_POST["order_courier"])),
        'order_service_options' =>  cdp_sanitize(intval($_POST["order_service_options"])),
        'order_deli_time' =>  cdp_sanitize(intval($_POST["order_deli_time"])),
        'status_courier' =>  cdp_sanitize(intval($status_courier)),
        'driver_id' =>  cdp_sanitize(intval($_POST["driver_id"])),
        'order_date' =>  date("Y-m-d H:i:s"),
        'order_datetime' =>  cdp_sanitize($date),
        'status_invoice' =>  $status_invoice,
        'is_prealert' =>  $is_prealert,
        'user_id' =>  $_SESSION['userid'],
        'volumetric_percentage' =>  $meter,
        'recipient_type' =>  'sender'
    );

    $shipment_id = cdp_insertCustomerPackages($dataShipment);
    // A package's own ETA lives on the package row — cdb_package_tracking_number
    // is keyed by an order_id that shipments also claim.
    cdp_setPackageEta($shipment_id, cdp_sanitize($_POST["estimated_eta"]));

    if ($shipment_id === null) {
        cdp_uidUnsave('package_no', $_POST['order_no']); // keep it for the retry
    }

    if ($shipment_id !== null) {
        $uid_verify = cdp_uidVerifySaved('package_no', $shipment_id, $_POST['order_no']);

        cdp_updatedPreAlertPackage($_POST["prealert_id"]);
        require_once __DIR__ . '/../../helpers/prealert_receive.php';
        cdp_preAlertMarkReceived((int) $_POST['prealert_id'], 'sea', (int) $shipment_id, (int) $_SESSION['userid'], $code_prefix . $next_order);

        if (isset($_POST["packages"])) {

            $packages = json_decode($_POST['packages']);

            $sumador_total = 0;
            $sumador_valor_declarado = 0;
            $max_fixed_charge = 0;
            $sumador_libras = 0;
            $sumador_volumetric = 0;

            $precio_total = 0;
            $total_impuesto = 0;
            $total_descuento = 0;
            $total_seguro = 0;
            $total_peso = 0;
            $total_impuesto_aduanero = 0;
            $total_valor_declarado = 0;

            $tariffs_value = 0; // Retired charge
            $declared_value_tax = 0; // Retired charge
            $insurance_value = $_POST["insurance_value"];
            $tax_value = 0; // Retired charge
            $discount_value = $_POST["discount_value"];
            $reexpedicion_value = $_POST["reexpedicion_value"];
            $price_lb = $_POST["price_lb"];
            $insured_value = $_POST["insured_value"];

            foreach ($packages as $package) {

                $dataAddresses = array(
                    'order_id' =>  $shipment_id,
                    'qty' =>  $package->qty,
                    'description' =>  $package->description,
                    'length' =>  $package->length,
                    'width' =>  $package->width,
                    'height' =>  $package->height,
                    'weight' =>  $package->weight,
                    'declared_value' =>  $package->declared_value,
                    'fixed_value' =>  $package->fixed_value,
                );

                cdp_insertCustomerPackagesItems($dataAddresses);

                // calculate weight columetric box size
                $total_metric = $package->length * $package->width * $package->height / $meter;
                $weight = $package->weight;

                $sumador_libras += $weight;
                $sumador_volumetric += $total_metric;
                // calculate weight x price
                if ($sumador_libras > $sumador_volumetric) {
                    $calculate_weight = $sumador_libras;
                } else {
                    $calculate_weight = $sumador_volumetric;
                }

                $sumador_total = $calculate_weight * $price_lb;
                $sumador_valor_declarado += $package->declared_value;
                $max_fixed_charge += $package->fixed_value;

                if ($sumador_total > $min_cost_tax) {
                    $total_impuesto = $sumador_total * $tax_value / 100;
                }

                if ($sumador_valor_declarado > $min_cost_declared_tax) {
                    $total_valor_declarado = $sumador_valor_declarado * $declared_value_tax / 100;
                }
            }

            $total_descuento = $sumador_total * $discount_value / 100;
            $total_peso = $sumador_libras + $sumador_volumetric;
            $total_seguro = sl_insuranceCharge((float) $insured_value, (float) $insurance_value);
            $total_impuesto_aduanero = ($total_peso * $tariffs_value) / 100;
            $total_envio = ($sumador_total - $total_descuento) + $total_seguro + $total_impuesto + $total_impuesto_aduanero + $total_valor_declarado + $max_fixed_charge + $reexpedicion_value;
        }

        $dataShipmentUpdateTotals = array(
            'order_id' =>  $shipment_id,
            'value_weight' =>  floatval($price_lb),
            'sub_total' =>  floatval($sumador_total),
            'tax_discount' =>  floatval($discount_value),
            'total_insured_value' => floatval($insured_value),
            'tax_insurance_value' => floatval($insurance_value),
            'tax_custom_tariffis_value' => floatval($tariffs_value),
            'tax_value' => floatval($tax_value),
            'declared_value' =>  floatval($declared_value_tax),
            'total_reexp' =>  floatval($reexpedicion_value),
            'total_declared_value' =>  floatval($sumador_valor_declarado),
            'total_fixed_value' =>  floatval($max_fixed_charge),
            'total_tax_discount' =>  floatval($total_descuento),
            'total_tax_insurance' =>  floatval($total_seguro),
            'total_tax_custom_tariffis' =>  floatval($total_impuesto_aduanero),
            'total_tax' =>  floatval($total_impuesto),
            'total_weight' =>  floatval($total_peso),
            'total_order' =>  floatval($total_envio),
        );

        $update = cdp_updateCustomerPackagesTotals($dataShipmentUpdateTotals);
        $order_track = $code_prefix . $_POST["order_no"];

        if (isset($_FILES['filesMultiple']) && count($_FILES['filesMultiple']['name']) > 0 && $_FILES['filesMultiple']['tmp_name'][0] != '') {

            $target_dir = "../../order_files/";
            $deleted_file_ids = array();

            if (isset($_POST['deleted_file_ids']) && !empty($_POST['deleted_file_ids'])) {
                $deleted_file_ids = explode(",", $_POST['deleted_file_ids']);
            }

            foreach ($_FILES["filesMultiple"]['tmp_name'] as $key => $tmp_name) {

                if (!in_array($key, $deleted_file_ids)) {
                    // order_files/ is web-served: the client's file name and extension were kept, so a
                    // .php/.html/.svg file could be stored there. cdp_uploadStore() checks the type from the
                    // contents and stores it under our own random name and extension; rejected files are skipped.
                    $stored = cdp_uploadStore(cdp_uploadPick($_FILES["filesMultiple"], (int) $key), __DIR__ . '/../../order_files', $order_track, 'office');
                    if ($stored['ok']) {
                        cdp_insertCustomerPackagesFiles($shipment_id, 'order_files/' . $stored['name'], $stored['name'], date("Y-m-d H:i:s"), pathinfo($stored['name'], PATHINFO_EXTENSION));
                    }
                }
            }
        }

        $dataTrack = array(
            'user_id' =>  $_SESSION['userid'],
            'order_id' =>  $shipment_id,
            'order_track' =>  $order_track,
            't_date' =>  date("Y-m-d H:i:s"),
            'status_courier' =>  cdp_sanitize(intval($status_courier)),
            'comments' =>  $lang['notification_shipment21'],
            'office' => cdp_sanitize(intval($_POST["origin_off"]))
        );

        cdp_insertCourierShipmentTrack($dataTrack);

        $sender_data = cdp_getSenderCourier(intval($_POST["sender_id"]));

        $fullshipment = $code_prefix . $_POST["order_no"];
        $add_status =   intval($status_courier);
        $date_ship   = date("Y-m-d H:i:s a");

        $app_url = rtrim((string) $settings->site_url, '/') . '/track.php?order_track=' . $fullshipment;
        $subject = $lang['notification_shipment2'] . $lang['notification_shipment6'] .  $fullshipment;

        $email_template = cdp_getEmailTemplatesdg1i4(33);

        // Build email packages details (HTML-friendly)
        $email_packages_details = '';
        if (isset($packages) && is_array($packages) && count($packages) > 0) {
            foreach ($packages as $index => $package) {
                // No monetary values (declared/fixed value) in customer notifications.
                $email_packages_details .= ($index + 1) . ". " . $package->description . "\n" .
                    "   • Qty: " . $package->qty . "\n\n";
            }
        }

        // Get courier name for email
        $db_courier_email = new Conexion;
        $db_courier_email->cdp_query("SELECT name_com FROM cdb_courier_com WHERE id = :id");
        $db_courier_email->bind(':id', $_POST["order_courier"]);
        $db_courier_email->cdp_execute();
        $courier_obj_email = $db_courier_email->cdp_registro();
        $email_courier_name = $courier_obj_email ? $courier_obj_email->name_com : 'Standard';

        // Get service type for email
        $db_service_email = new Conexion;
        $db_service_email->cdp_query("SELECT ship_mode FROM cdb_shipping_mode WHERE id = :id");
        $db_service_email->bind(':id', $_POST["order_service_options"]);
        $db_service_email->cdp_execute();
        $service_obj_email = $db_service_email->cdp_registro();
        $email_service_type = $service_obj_email ? $service_obj_email->ship_mode : 'Standard';

        // Get delivery time for email
        $email_delivery_time = cdp_getPackageEtaRaw($shipment_id);
        if ($email_delivery_time === '') { $email_delivery_time = 'N/A'; }

        $body = str_replace(
            array(
                '[NAME]',
                '[TRACKING]',
                '[COURIER_NAME]',
                '[SERVICE_TYPE]',
                '[DELIVERY_TIME]',
                '[PACKAGES_DETAILS]',
                '[TOTAL_AMOUNT]',
                '[URL]',
                '[URL_LINK]',
                '[SITE_NAME]',
                '[URL_SHIP]'
            ),
            array(
                cdp_nameWithLocker($sender_data),
                $fullshipment,
                $email_courier_name,
                $email_service_type,
                $email_delivery_time,
                trim($email_packages_details),
                '', // [TOTAL_AMOUNT] — no monetary values in customer notifications
                $msite_url,
                $mlogo,
                $msnames,
                $app_url
            ),
            $email_template->body
        );

        $newbody = cdp_cleanOutx($body);

        //SENDMAIL PHP

        if ($check_mail == 'PHP') {

            $message = $newbody;
            $to = $sender_data->email;
            $from = $site_email;

            $header = "MIME-Version: 1.0\r\n";
            $header .= "Content-type: text/html; charset=UTF-8 \r\n";
            $header .= "From: " . $from . " \r\n";
            try {
                require_once __DIR__ . '/../../helpers/whatsapp.php'; if (cdp_commLegacyAllowed('email', ['id' => (int) ($sender_data->id ?? 0), 'name' => trim((string) ($sender_data->fname ?? '') . ' ' . (string) ($sender_data->lname ?? '')), 'to' => (string) $to, 'subject' => (string) $subject, 'body' => cdp_statusNotifyPlain($message)])) { $cdpOk = @mail($to, $subject, $message, $header); if (function_exists('cdp_msgLogPhpMail')) { cdp_msgLogPhpMail((bool) $cdpOk, $to, $subject, $message); } }
            } catch (Exception $e) {
            }
        } elseif ($check_mail == 'SMTP') {

            //PHPMAILER PHP
            $destinatario = $sender_data->email;

            $mail = new PHPMailer(true);                              // Passing `true` enables exceptions

            //Server settings

            $mail->isSMTP();                                      // Set mailer to use SMTP
            $mail->Host = $smtphoste;                       // Specify main and backup SMTP servers
            $mail->SMTPAuth = true;                               // Enable SMTP authentication
            $mail->Username = $smtpuser;                   // SMTP username
            $mail->Password = $smtppass;               // SMTP password
            $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
            $mail->Port = 587;                                    // TCP port to connect to

            //Recipients
            $mail->setFrom($site_email, $names_info);
            $mail->addAddress($destinatario);     // Add a recipient
            $mail->addCC($site_email, $lang['notification_shipment21']);

            //Content
            $mail->isHTML(true);                                  // Set email format to HTML
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body = "
                <html> 
                <body> 
                <p>{$newbody}</p>
                </body> 
                </html>
                <br />"; // Texto del email en formato HTML

            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            try {
                $estadoEnvio = $mail->Send();
                //echo "El correo fue enviado correctamente.";
            } catch (Exception $e) {
                //echo "Ocurrió un error inesperado.";
            }
        }



        $dataHistory = array(
            'user_id' =>  $_SESSION['userid'],
            'order_id' =>  $shipment_id,
            'order_track' =>  $order_track,
            'action' => $lang['notification_shipment22'],
            'date_history' =>  cdp_sanitize(date("Y-m-d H:i:s")),
        );

        //INSERT HISTORY USER
        cdp_insertCourierShipmentUserHistory(
            $dataHistory
        );

        $dataNotification = array(
            'user_id' =>  $_SESSION['userid'],
            'order_id' =>  $shipment_id,
            'notification_description' => $lang['notification_shipment23'],
            'shipping_type' => '4',
            'notification_date' =>  cdp_sanitize(date("Y-m-d H:i:s")),
        );
        // SAVE NOTIFICATION
        cdp_insertNotification(
            $dataNotification
        );

        $notification_id = $db->dbh->lastInsertId();

        //NOTIFICATION TO DRIVER
        cdp_insertNotificationsUsers($notification_id, intval($_POST["driver_id"]));
        //NOTIFICATION TO ADMIN AND EMPLOYEES
        $users_employees = cdp_getUsersAdminEmployees();

        foreach ($users_employees as $key) {
            cdp_insertNotificationsUsers($notification_id, $key->id);
        }
        //NOTIFICATION TO CUSTOMER
        cdp_insertNotificationsUsers($notification_id, intval($_POST['sender_id']));

        if (!empty($sender_data->phone) && (!empty($_POST['notify_whatsapp_sender']) && ($_POST['notify_whatsapp_sender']) === 1)) {
            try {
                // Get template 16 for package registration
                $tpl = getTemplateWhatsApp(16);

                if ($tpl) {
                    // Build packages details list
                    $packages_details = '';
                    if (isset($packages) && is_array($packages) && count($packages) > 0) {
                        foreach ($packages as $index => $package) {
                            // No monetary values (declared/fixed value) in customer notifications.
                            $packages_details .= ($index + 1) . ". " .
                                $package->description . "\n" .
                                "   • Qty: " . $package->qty . "\n\n";
                        }
                    }

                    // Get courier name
                    $db_courier = new Conexion;
                    $db_courier->cdp_query("SELECT name_com FROM cdb_courier_com WHERE id = :id");
                    $db_courier->bind(':id', $_POST["order_courier"]);
                    $db_courier->cdp_execute();
                    $courier_obj = $db_courier->cdp_registro();
                    $courier_name = $courier_obj ? $courier_obj->name_com : 'Standard';

                    // Get service type
                    $db_service = new Conexion;
                    $db_service->cdp_query("SELECT ship_mode FROM cdb_shipping_mode WHERE id = :id");
                    $db_service->bind(':id', $_POST["order_service_options"]);
                    $db_service->cdp_execute();
                    $service_obj = $db_service->cdp_registro();
                    $service_type = $service_obj ? $service_obj->ship_mode : 'Standard';

                    // Get delivery time
                    $db_delivery = new Conexion;
                    $db_delivery->cdp_query("SELECT delitime FROM cdb_delivery_time WHERE id = :id");
                    $db_delivery->bind(':id', $_POST["order_deli_time"]);
                    $db_delivery->cdp_execute();
                    $delivery_obj = $db_delivery->cdp_registro();
                    $delivery_time = $delivery_obj ? $delivery_obj->delitime : 'N/A';

                    // Format the message with all placeholders
                    $whatsapp_body = str_replace(
                        [
                            '[CUSTOMER_FULLNAME]',
                            '[TRACKING_NUMBER]',
                            '[PACKAGES_DETAILS]',
                            '[COURIER_NAME]',
                            '[SERVICE_TYPE]',
                            '[DELIVERY_TIME]',
                            '[TOTAL_AMOUNT]',
                            '[COMPANY_SITE_URL]',
                            '[COMPANY_NAME]'
                        ],
                        [
                            cdp_nameWithLocker($sender_data),
                            $fullshipment,
                            trim($packages_details),
                            $courier_name,
                            $service_type,
                            $delivery_time,
                            '', // [TOTAL_AMOUNT] — no monetary values in customer notifications
                            $settings->site_url,
                            $settings->site_name
                        ],
                        $tpl->body
                    );

                    // Send via v2 API. Registration is one of the SMS automations
                    // and this form texts nothing itself, so an SMS copy goes too.
                    sendNotificationWhatsApp_v2($sender_data, $whatsapp_body, null, ['sms_event' => 'registered']);
                }
            } catch (Exception $e) {
                error_log('Error sending WhatsApp v2 notification to sender: ' . $e->getMessage());
            }
        }

        $sender_address_data = cdp_getSenderAddress(intval($_POST["sender_address_id"]));

        // SAVE ADDRESS FOR Shipments
        $dataAddresses = array(
            'order_id'           => $shipment_id,
            'order_track'        => $order_track,
            'sender_country'     => $sender_address_data ? cdp_resolveAddressName($sender_address_data->country, 'cdp_getCountry', $sender_address_data->legacy_country ?? '') : '',
            'sender_state'       => $sender_address_data ? cdp_resolveAddressName($sender_address_data->state,   'cdp_getState',   $sender_address_data->legacy_state   ?? '') : '',
            'sender_city'        => $sender_address_data ? cdp_resolveAddressName($sender_address_data->city,    'cdp_getCity',    $sender_address_data->legacy_city    ?? '') : '',
            'sender_zip_code'    => $sender_address_data ? ($sender_address_data->zip_code ?? '') : '',
            'sender_address'     => $sender_address_data ? ($sender_address_data->address  ?? '') : '',
            'recipient_country'  => '',
            'recipient_state'    => '',
            'recipient_city'     => '',
            'recipient_zip_code' => '',
            'recipient_address'  => '',
        );

        cdp_insertCourierShipmentAddresses($dataAddresses);
        // if (isset($_POST['notify_whatsapp_sender']) && $_POST['notify_whatsapp_sender'] == 1) {
        //     sendNotificationWhatsAppWithPDFPackages($sender_data, $shipment_id, 8);
        // }

        $messages[] = $lang['message_ajax_success_add_shipment'];
    } else {
        $errors['critical_error'] = $lang['message_ajax_error2'];
    }
}

if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'errors' => $errors
    ]);
} else {
    echo json_encode([
        'success' => true,
        'messages' => $messages,
        'shipment_id' => $shipment_id,
        'order_no'    => $uid_verify['order_no'] ?? $_POST['order_no'],
        'order_track' => $uid_verify['track'] ?? ($code_prefix . $_POST['order_no']),
        'verified'    => !empty($uid_verify['ok']),
        'kind'        => 'package',
    ]);
}