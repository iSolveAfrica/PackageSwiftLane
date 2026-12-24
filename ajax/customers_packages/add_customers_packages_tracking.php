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

// ini_set('display_errors', 0);


require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_login();
notify_after_response(); // email + WhatsApp go out after the response (helpers/after_response.php)
require_permission('view_client_list');

require_once("../../helpers/querys.php");
require_once("../../helpers/functions.php");
require_once("../../helpers/phpmailer/class.phpmailer.php");
require_once("../../helpers/phpmailer/class.smtp.php");
require_once("../notify_whatsapp/api_whatsapp_service_v2.php");
require_once("../notify_sms/api_sms_service.php");



$user = new User;
$core = new Core;
$errors = array();

$db = new Conexion;

// Same row check as add_courier_tracking.php: customers are refused; drivers and agency users only
// touch their assigned / their agency's packages; restricted staff only their agency's packages.
require_once(__DIR__ . '/../../helpers/rbac.php');
$cdpScopeUser = $user->cdp_getUserData();
$cdpRank = cdp_roleRankById((int) ($cdpScopeUser->userlevel ?? 0));
$cdpScopeRow = cdp_getCustomerPackage(intval($_POST['package_id'] ?? 0));
$cdpScopeOk = $cdpRank >= 1 && $user->cdp_hasPermission(['track_package', 'track_shipment', 'select_change_status_courier', 'select_change_status']);
if ($cdpScopeOk && $cdpRank >= 2) {
    $cdpScopeOk = !$cdpScopeRow || cdp_ajaxRowInAgencyScope($cdpScopeRow);
} elseif ($cdpScopeOk) {
    $cdpScopeCtx = cdp_getAgencyContext();
    $cdpScopeAgencies = array_filter([
        (int) ($cdpScopeCtx['agency_id'] ?? 0),
        ((int) $cdpScopeUser->userlevel === 6) ? (int) cdp_getAgencyBranchIdForUser($cdpScopeUser->name_off) : 0,
    ]);
    $cdpScopeOk = $cdpScopeRow && ((int) $cdpScopeRow->driver_id === (int) ($_SESSION['userid'] ?? 0)
        || in_array((int) $cdpScopeRow->agency, $cdpScopeAgencies, true));
}
if (!$cdpScopeOk) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'You cannot update this package. Ask an administrator if you need access.']);
    exit;
}

if (empty($_POST['t_date']))

    $errors['t_date'] = $lang['validate_field_ajax159'];

if (empty($_POST['address']))

    $errors['address'] = $lang['validate_field_ajax88'];

if (intval($_POST['status_courier']) <= 0)

    $errors['status_courier'] = $lang['validate_field_ajax160'];

if (intval($_POST['office']) <= 0)

    $errors['office'] = $lang['validate_field_ajax84'];

if (empty($_POST['country']))

    $errors['country'] = $lang['validate_field_ajax102'];



// Delivered / Picked up only with the owner's verified pickup code
// (helpers/pickup_code.php).
require_once(__DIR__ . '/../../helpers/pickup_code.php');
$cdpPickupGate = cdp_pickupCodeGate('sea', [intval($_POST['package_id'] ?? 0)], intval($_POST['status_courier'] ?? 0));
if (!$cdpPickupGate['ok']) {
    $errors['pickup_code'] = $cdpPickupGate['message'];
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


    // NOTIFY SMS CLICKSEND API
    $templatessender = 8;


    $date = date('Y-m-d', strtotime(cdp_sanitize($_POST["t_date"])));
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $status = intval($_POST['status_courier']);
    $shipment_id = intval($_POST['package_id']);


    $shipment = cdp_getCustomerPackage($shipment_id);


    if ($shipment) {

        $update = updateCustomerPackagesStatusFromTracking($status, $shipment_id);
        if (cdp_pickupCodeGatedStatus($status)) {
            cdp_pickupCodeConsume('sea', [$shipment_id], (int) ($_SESSION['userid'] ?? 0));
        }
        $order_track = $shipment->order_prefix . $shipment->order_no;

        // Audit: capture the status we are moving away from.
        $cdp_prev_status = cdp_activityStatusName((int) ($shipment->status_courier ?? 0));

        $dataTrack = array(
            'user_id' =>  $_SESSION['userid'],
            'order_track' =>  $order_track,
            't_date' => $date,
            'status_courier' =>  cdp_sanitize(intval($status)),
            'comments' =>   cdp_sanitize($_POST['comments']),
            'office' => cdp_sanitize(intval($_POST["office"]))
        );

        insertCourierShipmentTrack($dataTrack);

        $dataHistory = array(
            'user_id' =>  $_SESSION['userid'],
            'order_id' =>  $shipment_id,
            'order_track' =>  $order_track,
            'action' =>  $lang['notification_shipment11'],
            'date_history' =>  cdp_sanitize(date("Y-m-d H:i:s")),
        );

        //INSERT HISTORY USER
        cdp_insertCourierShipmentUserHistory(
            $dataHistory
        );

        $dataNotification = array(
            'user_id' =>  $_SESSION['userid'],
            'order_id' =>  $shipment_id,
            'order_track' =>  $order_track,
            'notification_description' => $lang['notification_shipment'],
            'shipping_type' => '4',
            'notification_date' =>  cdp_sanitize(date("Y-m-d H:i:s")),
        );
        // SAVE NOTIFICATION
        cdp_insertNotification(
            $dataNotification
        );

        $notification_id = $db->dbh->lastInsertId();

        //NOTIFICATION TO ADMIN AND EMPLOYEES
        $users_employees = cdp_getUsersAdminEmployees();

        foreach ($users_employees as $key) {
            cdp_insertNotificationsUsers($notification_id, $key->id);
        }
        //NOTIFICATION TO CUSTOMER
        cdp_insertNotificationsUsers($notification_id, intval($shipment->sender_id));




        $sender_data = cdp_getSenderCourier(intval($shipment->sender_id));

        $fullshipment = $shipment->order_prefix . $shipment->order_no;
        $date_ship   = date("Y-m-d H:i:s a");

        $app_url = rtrim((string) $settings->site_url, '/') . '/track.php?order_track=' . $fullshipment;
        $subject = $lang['notification_shipment9'] . ' ' . $lang['notification_shipment6'] .  $fullshipment;

        $db->cdp_query('SELECT * FROM cdb_styles WHERE id = :id');
        $db->bind(':id', $status);
        $status_data = $db->cdp_registro();


        // Obtener el ID del estado del envio desde el POST SMS
        $name_status = cdp_getCourierstatusApi(intval($_POST["status_courier"]));
        $add_status = $name_status->mod_style;


        $email_template = cdp_getEmailTemplatesdg1i4(10);

        $body = str_replace(
            array(
                '[NAME]',
                '[TRACKING]',
                '[DELIVERY_TIME]',
                '[COURIER]',
                '[NEW_ADDRESS]',
                '[COMMENT]',
                '[URL]',
                '[URL_LINK]',
                '[SITE_NAME]',
                '[URL_SHIP]'
            ),
            array(
                cdp_nameWithLocker($sender_data),
                $fullshipment,
                $date_ship,
                $status_data->mod_style,
                $_POST['country'] . ' | ' . $_POST['address'],
                $_POST['comments'],
                $msite_url,
                $mlogo,
                $msnames,
                $app_url
            ),
            $email_template->body
        );

        $newbody = cdp_cleanOut($body);

        // Ready for pickup / delivery: every message of this update carries the
        // owner's pickup code (helpers/pickup_code.php). Ready and picked up /
        // delivered are SMS automations: the customer is texted even when the
        // SMS box was left unticked (helpers/hubtel_sms.php).
        $cdp_sms_event = cdp_statusSmsEvent($status, $add_status);
        $cdp_code_line = cdp_pickupCodeReadyLine('sea', [$shipment_id], $status, $add_status);
        $nsCodeHtml = $cdp_code_line !== '' ? cdp_pickupCodeReadyLine('sea', [$shipment_id], $status, $add_status, true) : '';
        $newbody .= $nsCodeHtml;

        // Notification Studio (helpers/notify_studio.php): per-status content and channel
        // switches. With nothing saved for this status the built-in messages go out unchanged.
        // WhatsApp is handled inside cdp_sendStatusUpdateWhatsApp.
        require_once __DIR__ . '/../../helpers/notify_studio.php';
        // Message source for the message log and the transport gate
        // (helpers/comms_gate.php). The endpoint's name would read as "shipment
        // registered"; this is a status update, sent by the Automation Center
        // instead when it owns statuses.
        require_once __DIR__ . '/../../helpers/comms_gate.php';
        if (function_exists('cdp_msgSetContext')) {
            cdp_msgSetContext(['source' => 'tracking_update', 'source_label' => 'Tracking Update', 'entity_type' => 'package',
                'entity_id' => (string) $shipment_id, 'entity_label' => (string) $fullshipment, 'recipient_user_id' => (int) $shipment->sender_id]);
        }
        $nsKey = 'status:' . (int) $status;
        $nsVars = cdp_notifyBaseVars($sender_data, $fullshipment, $app_url) + cdp_notifyPackageVars((int) $shipment_id, 'sea') + [
            'status' => (string) $add_status,
            'location' => trim(cdp_sanitize($_POST['country'] ?? '') . ' | ' . cdp_sanitize($_POST['address'] ?? ''), ' |'),
            'comment' => (string) cdp_sanitize($_POST['comments'] ?? ''),
            'pickup_code' => (string) $cdp_code_line,
            'pickup_code_html' => (string) $nsCodeHtml,
        ];
        $nsEmail = cdp_notifyResolve($nsKey, 'email', $nsVars);
        if ($nsEmail['custom']) {
            $subject = $nsEmail['subject'] !== '' ? $nsEmail['subject'] : $subject;
            $newbody = $nsEmail['body'];
        }
        $nsIn = cdp_notifyResolve($nsKey, 'inapp', $nsVars);
        if (!$nsIn['on'] || $nsIn['custom']) {
            $dbNs = new Conexion;
            if (!$nsIn['on']) {
                $dbNs->cdp_query('DELETE FROM cdb_notifications_users WHERE notification_id = :n AND user_id = :u');
                $dbNs->bind(':n', (int) $notification_id);
                $dbNs->bind(':u', (int) $shipment->sender_id);
            } else {
                $dbNs->cdp_query('UPDATE cdb_notifications SET notification_description = :d WHERE notification_id = :n');
                $dbNs->bind(':d', mb_substr($nsIn['body'], 0, 350));
                $dbNs->bind(':n', (int) $notification_id);
            }
            $dbNs->cdp_execute();
        }

        //SENDMAIL PHP

        if (!$nsEmail['on']) {
            // E-mail switched off for this status in the Notification Studio.
        } elseif ($check_mail == 'PHP') {

            $message = $newbody;
            $to = $sender_data->email;
            $from = $site_email;

            $header = "MIME-Version: 1.0\r\n";
            $header .= "Content-type: text/html; charset=UTF-8 \r\n";
            $header .= "From: " . $from . " \r\n";

            // mail() bypasses PHPMailer, so the transport gate is asked here.
            require_once __DIR__ . '/../../helpers/whatsapp.php'; if (cdp_commLegacyAllowed('email', ['id' => (int) $shipment->sender_id, 'name' => trim((string) ($sender_data->fname ?? '') . ' ' . (string) ($sender_data->lname ?? '')), 'to' => (string) $to, 'subject' => $subject, 'body' => cdp_statusNotifyPlain($message)])) {
                $cdpOk = @mail($to, $subject, $message, $header);
                if (function_exists('cdp_msgLogPhpMail')) {
                    cdp_msgLogPhpMail((bool) $cdpOk, $to, $subject, $message);
                }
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
            $mail->addCC($site_email,  $lang['notification_shipment9']);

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

        //NOTIFY WHATSAPP API

        if (isset($_POST['notify_whatsapp']) && intval($_POST['notify_whatsapp']) == 1) {
            // No SMS copy: the SMS below is this update's one text.
            $notification_result = cdp_sendStatusUpdateWhatsApp($sender_data, $fullshipment, $add_status, $app_url,
                ['status_id' => $status, 'module' => 'sea', 'order_id' => $shipment_id, 'sms' => false]);
        }


        // Obtener el estado de las casillas de verificación
        $notify_sms_sender = (isset($_POST['notify_sms_sender']) && $_POST['notify_sms_sender'] == 1) || $cdp_sms_event !== '';

        // Generar cuerpo del SMS para el remitente
        try {
            $newbodyS_sender = generateSMSBody($sender_data, $fullshipment, $add_status, $app_url, $templatessender);
            if ($cdp_code_line !== '') {
                $newbodyS_sender .= "\n" . $cdp_code_line;
            }
            $nsSms = cdp_notifyResolve($nsKey, 'sms', $nsVars);
            if ($nsSms['custom']) {
                $newbodyS_sender = $nsSms['body'];
            }
            if (!$nsSms['on']) {
                $notify_sms_sender = false;
            }
            // Llamar a la función para enviar la notificación SMS al remitente
            sendNotificationSMS($sender_data, $newbodyS_sender, $notify_sms_sender);
        } catch (Exception $e) {
            error_log('Error generating or sending SMS for sender: ' . $e->getMessage());
            // Manejo del error, por ejemplo, establecer una variable para mostrar un mensaje de error al usuario
        }

        cdp_activityLogStatus(
            'packages',
            'package',
            $shipment_id,
            $order_track,
            $status,
            cdp_activityStatusName($status),
            $cdp_prev_status
        );

        $messages[] = $lang['notification_shipment11'];
    } else {
        $errors['critical_error'] = "Error";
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
    ]);
}
