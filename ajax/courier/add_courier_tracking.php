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
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_login();
notify_after_response(); // email + WhatsApp go out after the response (helpers/after_response.php)
require_permission('view_shipment_list');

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

// view_shipment_list (checked above) is soft-passed for customers, drivers and agency users and
// shipment_id is any shipment: without this any signed-in customer could set any status (even
// Delivered) on anyone's shipment. The status form (ShipmentDetail / ShipmentTracking) is shown
// only to non-customers holding track_shipment, so: customers are refused; drivers and agency
// users need track_shipment and only touch their assigned / their agency's shipments; staff need
// a status permission and agency-restricted staff only their agency's shipments.
require_once(__DIR__ . '/../../helpers/rbac.php');
$cdpScopeUser = $user->cdp_getUserData();
$cdpRank = cdp_roleRankById((int) ($cdpScopeUser->userlevel ?? 0));
$cdpScopeRow = cdp_getCourier(intval($_POST['shipment_id'] ?? 0));
if ($cdpRank >= 2) {
    $cdpScopeOk = $user->cdp_hasPermission(['track_shipment', 'select_change_status_courier', 'select_change_status'])
        && (!$cdpScopeRow || cdp_ajaxRowInAgencyScope($cdpScopeRow));
} elseif ($cdpRank === 1) {
    $cdpScopeUid = (int) ($_SESSION['userid'] ?? 0);
    $cdpScopeCtx = cdp_getAgencyContext();
    $cdpScopeAgencies = array_filter([
        (int) ($cdpScopeCtx['agency_id'] ?? 0),
        ((int) $cdpScopeUser->userlevel === 6) ? (int) cdp_getAgencyBranchIdForUser($cdpScopeUser->name_off) : 0,
    ]);
    $cdpScopeOk = $user->cdp_hasPermission('track_shipment') && $cdpScopeRow && (
        (int) $cdpScopeRow->driver_id === $cdpScopeUid
        || in_array((int) $cdpScopeRow->agency, $cdpScopeAgencies, true)
    );
} else {
    $cdpScopeOk = false;
}
if (!$cdpScopeOk) {
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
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
$cdpPickupGate = cdp_pickupCodeGate('air', [intval($_POST['shipment_id'] ?? 0)], intval($_POST['status_courier'] ?? 0));
if (!$cdpPickupGate['ok']) {
    $errors['pickup_code'] = $cdpPickupGate['message'];
}
if ($cdpHeld = cdp_handoverClearance('air', [intval($_POST['shipment_id'] ?? 0)], intval($_POST['status_courier'] ?? 0))) {
    $errors['clearance'] = $cdpHeld;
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
    $templatessender = 4;
    $templatesreceiver = 3;


    $date = date('Y-m-d', strtotime(cdp_sanitize($_POST["t_date"])));
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $status = intval($_POST['status_courier']);
    $shipment_id = intval($_POST['shipment_id']);


    $shipment = cdp_getCourier($shipment_id);


    if ($shipment) {

        $order_track = $shipment->order_prefix . $shipment->order_no;

        // Audit: capture the status we are moving away from.
        $cdp_prev_status = cdp_activityStatusName((int) ($shipment->status_courier ?? 0));

        $update = updateCourierStatusFromTracking($status, $shipment_id);
        if (cdp_pickupCodeGatedStatus($status)) {
            cdp_pickupCodeConsume('air', [$shipment_id], (int) ($_SESSION['userid'] ?? 0));
        }

        $dataTrack = array(
            'user_id'        => $_SESSION['userid'],
            'order_id'       => $shipment_id,
            'order_track'    => $order_track,
            't_date'         => $date,
            'status_courier' => cdp_sanitize(intval($status)),
            'comments'       => cdp_sanitize($_POST['comments'] ?? ''),
            'office'         => cdp_sanitize(intval($_POST["office"])),
            'flight_no'      => trim(cdp_sanitize($_POST['flight_no'] ?? '')),
            'awb_no'         => trim(cdp_sanitize($_POST['awb_no'] ?? ''))
        );

        cdp_insertCourierShipmentTrack($dataTrack);
        // The status change is logged once, after the notifications (cdp_activityLogStatus below).

        // Automations (helpers/automations.php): "when shipment status changes".
        @include_once __DIR__ . '/../../helpers/automations.php';
        if (function_exists('cdp_automationsFire')) {
            cdp_automationsFire('shipment.status', ['entity_type' => 'shipment', 'entity_id' => $shipment_id, 'entity_label' => $order_track,
                'tracking' => $order_track, 'user_id' => (int) ($shipment->sender_id ?? 0), 'status_id' => $status, 'mode' => 'air',
                'amount' => (float) ($shipment->total_order ?? 0), 'is_pickup' => (int) ($shipment->is_pickup ?? 0) === 1,
                'unpaid' => (int) ($shipment->status_invoice ?? 0) === 23]);
        }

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
            'shipping_type' => '1',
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
        $receiver_data = ($shipment->recipient_type === 'user')
            ? cdp_getSenderCourier(intval($shipment->receiver_id))
            : cdp_getRecipientCourier(intval($shipment->receiver_id));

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

        $newbody = cdp_cleanOutx($body);

        // Ready for pickup / delivery: every message of this update carries the
        // owner's pickup code (helpers/pickup_code.php). Ready and picked up /
        // delivered are SMS automations (helpers/hubtel_sms.php).
        $cdp_sms_event = cdp_statusSmsEvent($status, $add_status);
        $cdp_code_line = cdp_pickupCodeReadyLine('air', [$shipment_id], $status, $add_status);
        $nsCodeHtml = $cdp_code_line !== '' ? cdp_pickupCodeReadyLine('air', [$shipment_id], $status, $add_status, true) : '';
        $newbody .= $nsCodeHtml;

        // Notification Studio (helpers/notify_studio.php): each status can have its own
        // e-mail, SMS, WhatsApp and in-app message, or a channel switched off. With
        // nothing saved for this status, the built-in messages below go out unchanged.
        require_once __DIR__ . '/../../helpers/notify_studio.php';
        // Message source for the message log and the transport gate
        // (helpers/comms_gate.php): with the Automation Center owning statuses,
        // it sends this update and the sends below are logged as skipped.
        require_once __DIR__ . '/../../helpers/comms_gate.php';
        if (function_exists('cdp_msgSetContext')) {
            cdp_msgSetContext(['source' => 'tracking_update', 'source_label' => 'Tracking Update', 'entity_type' => 'shipment',
                'entity_id' => (string) $shipment_id, 'entity_label' => (string) $fullshipment, 'recipient_user_id' => (int) $shipment->sender_id]);
        }
        $nsKey = 'status:' . (int) $status;
        $nsVars = cdp_notifyBaseVars($sender_data, $fullshipment, $app_url) + cdp_notifyPackageVars((int) $shipment_id, 'air') + [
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
                // In-app switched off for this status: the customer does not get it (staff still do).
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
        if (isset($_POST['notify_whatsapp_sender']) && intval($_POST['notify_whatsapp_sender']) === 1) {
            if ($sender_data && !empty($sender_data->phone)) {
                try {
                    $wa_location   = cdp_sanitize($_POST['country'] ?? '') . ' | ' . cdp_sanitize($_POST['address'] ?? '');
                    $wa_comment    = cdp_sanitize($_POST['comments'] ?? '');
                    $wa_new_status = $status_data ? $status_data->mod_style : '';

                    $whatsapp_body_sender =
                        "Hello " . cdp_nameWithLocker($sender_data) . ",\n\n" .
                        "There is a tracking update on your shipment *{$fullshipment}*.\n\n" .
                        "- *Status:* *{$wa_new_status}*\n" .
                        "- *Location:* {$wa_location}\n" .
                        (!empty($wa_comment) ? "- *Note:* {$wa_comment}\n" : '') .
                        ($cdp_code_line !== '' ? "\n" . $cdp_code_line . "\n" : '') .
                        "\nTrack your shipment at any time:\n" .
                        $app_url . "\n\n" .
                        "Thank you, *{$msnames}* Team";

                    $nsWa = cdp_notifyResolve($nsKey, 'whatsapp', $nsVars);
                    if ($nsWa['custom']) {
                        $whatsapp_body_sender = $nsWa['body'];
                    }
                    if ($nsWa['on']) {
                        sendNotificationWhatsApp_v2($sender_data, $whatsapp_body_sender, null, ['allow_sms' => false]);
                    }
                } catch (Exception $e) {
                    error_log('Error sending WhatsApp to sender for ' . $fullshipment . ': ' . $e->getMessage());
                }
            }
        }

        // Obtener el estado de las casillas de verificación
        // Ready for pickup / delivery, Picked up and Delivered always text the
        // customer (SMS switch and opt-out still apply); other status updates
        // only when the operator ticks "notify by SMS".
        $notify_sms_sender = (isset($_POST['notify_sms_sender']) && $_POST['notify_sms_sender'] == 1)
            || $cdp_sms_event !== '';
        $notify_sms_receiver = isset($_POST['notify_sms_receiver']) && $_POST['notify_sms_receiver'] == 1;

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

        // Generar cuerpo del SMS para el receptor
        try {
            $newbodyS_receiver = generateSMSBody($receiver_data, $fullshipment, $add_status, $app_url, $templatesreceiver);
            // Llamar a la función para enviar la notificación SMS al receptor
            // A receiver notice: the Automation Center only messages the owner, so
            // this opt-in text is not held back as a status announcement.
            if ($notify_sms_receiver) {
                require_once __DIR__ . '/../../helpers/whatsapp.php';
                cdp_statusNotifyAsReceiver(function () use ($receiver_data, $newbodyS_receiver) {
                    return sendNotificationSMS($receiver_data, $newbodyS_receiver, true);
                }, (($shipment->recipient_type ?? '') === 'user') ? (int) ($receiver_data->id ?? 0) : 0, trim((string) ($receiver_data->fname ?? '') . ' ' . (string) ($receiver_data->lname ?? '')));
            }
        } catch (Exception $e) {
            error_log('Error generating or sending SMS for receiver: ' . $e->getMessage());
            // Manejo del error, por ejemplo, establecer una variable para mostrar un mensaje de error al usuario
        }


        cdp_activityLogStatus(
            'shipments',
            'shipment',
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
