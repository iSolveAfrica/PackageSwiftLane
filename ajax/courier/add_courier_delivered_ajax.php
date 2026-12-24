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
require_once(__DIR__ . '/../../helpers/video_files.php');
cdp_purgeDeliveredVideosLater();   // videos of delivered packages are deleted after the response

require_once("../../helpers/querys.php");
require_once("../../helpers/functions.php");
require_once("../../helpers/phpmailer/class.phpmailer.php");
require_once("../../helpers/phpmailer/class.smtp.php");
require_once("../notify_whatsapp/api_whatsapp_service_v2.php");
require_once("../notify_sms/api_sms_service.php");

 

$user = new User;
$core = new Core;
$errors = array();

// view_shipment_list (the only permission checked above) is also granted to
// customers, drivers and agency users, and shipment_id comes from the request:
// without this check any of them could mark any shipment handed over. Below
// staff rank the shipment's assigned driver may deliver it (the driver app has
// no other permission); anyone else needs the page's permission
// ('deliver_shipment') and a shipment that is theirs or their agency's.
require_once(__DIR__ . '/../../helpers/rbac.php');
$scopeUser = $user->cdp_getUserData();
if (cdp_roleRankById((int) ($scopeUser->userlevel ?? 0)) >= 2) {
    // Staff need the page permission, and agency-restricted staff only their own agency's shipments.
    require_permission('deliver_shipment');
    if (!empty(cdp_getAgencyContext()['is_restricted'])) {
        $scopeDb = new Conexion;
        $scopeDb->cdp_query("SELECT agency FROM cdb_add_order WHERE order_id = :id LIMIT 1");
        $scopeDb->bind(':id', (int) ($_POST['shipment_id'] ?? 0));
        $scopeDb->cdp_execute();
        if (!cdp_ajaxRowInAgencyScope($scopeDb->cdp_registro())) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
            exit;
        }
    }
} else {
    $scopeDb = new Conexion;
    $scopeDb->cdp_query("SELECT sender_id, driver_id, agency FROM cdb_add_order WHERE order_id = :id LIMIT 1");
    $scopeDb->bind(':id', (int) ($_POST['shipment_id'] ?? 0));
    $scopeDb->cdp_execute();
    $scopeRow = $scopeDb->cdp_registro();
    $scopeUid = (int) ($_SESSION['userid'] ?? 0);
    $scopeCtx = cdp_getAgencyContext();
    $scopeAgencies = array_filter([
        (int) ($scopeCtx['agency_id'] ?? 0),
        ((int) $scopeUser->userlevel === 6) ? (int) cdp_getAgencyBranchIdForUser($scopeUser->name_off) : 0,
    ]);
    $scopeOk = $scopeRow && (
        (int) $scopeRow->driver_id === $scopeUid
        || ($user->cdp_hasPermission('deliver_shipment') && (
            (int) $scopeRow->sender_id === $scopeUid
            || in_array((int) $scopeRow->agency, $scopeAgencies, true)
        ))
    );
    if (!$scopeOk) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
        exit;
    }
}

$db = new Conexion;

if (empty($_POST['deliver_date']))

    $errors['deliver_date'] = $lang['validate_field_ajax159'];

if (empty($_POST['person_receives']))

    $errors['person_receives'] = $lang['validate_field_ajax162'];

if (intval($_POST['driver_id']) <= 0)

    $errors['driver_id'] =  $lang['validate_field_ajax163'];

// files/ is web-served and the delivery photo kept the client's file name; only
// the extension and getimagesize() were checked, so an image/script polyglot
// could be stored. Check the type from the contents here (before anything is
// changed) and let cdp_uploadStore() pick our own name and extension below.
require_once(__DIR__ . '/../../helpers/uploads.php');
if (!empty($_FILES['miarchivo']['name'])) {
    $photoTmp = (string) ($_FILES['miarchivo']['tmp_name'] ?? '');
    $photoMime = is_uploaded_file($photoTmp) ? cdp_uploadDetect($photoTmp) : '';
    if (!isset(cdp_uploadKinds('images')[$photoMime])) {
        $errors['miarchivo'] = "<p>Illegal file type. Only image files (JPG, PNG, ...) are allowed.</p>";
    } elseif ((int) ($_FILES['miarchivo']['size'] ?? 0) > 10485760) {
        $errors['miarchivo'] = "<p>The photo is too large (10 MB at most).</p>";
    }
}


// Delivered / Picked up only with the owner's verified pickup code
// (helpers/pickup_code.php).
require_once(__DIR__ . '/../../helpers/pickup_code.php');
// Picked up (collected from us, the default) or Delivered (taken to the customer).
$status = cdp_handoverStatusFromInput($_POST['handover_type'] ?? '');
$cdpPickupGate = cdp_pickupCodeGate('air', [intval($_POST['shipment_id'] ?? 0)], $status);
if (!$cdpPickupGate['ok']) {
    $errors['pickup_code'] = $cdpPickupGate['message'];
}
if ($cdpHeld = cdp_handoverClearance('air', [intval($_POST['shipment_id'] ?? 0)], $status)) {
    $errors['clearance'] = $cdpHeld;
}
$cdpNow = cdp_getCourier(intval($_POST['shipment_id'] ?? 0));
if ($cdpNow && in_array((int) $cdpNow->status_courier, [12, 21], true)) {
    $errors['cancelled'] = 'This shipment was cancelled or refused, so it cannot be handed over. Reload the page, and ask the office if this is wrong.';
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
    $templatessender = 5;
    $templatesreceiver = 6;


    $date = date('Y-m-d', strtotime(cdp_sanitize($_POST["deliver_date"])));
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $shipment_id = intval($_POST['shipment_id']);
    $handover_done = cdp_handoverTrackComment($status);

    $shipment = cdp_getCourier($shipment_id);

    if ($shipment) {

        if (isset($_POST['sig-dataUrl'])) {

            $img = $_POST['sig-dataUrl']; // Your data 'data:image/png;base64,AAAFBfj42Pj4';
            $img = str_replace('data:image/png;base64,', '', $img);
            $img = str_replace(' ', '+', $img);
            // The folder may be missing on a fresh install: create it, keep only
            // a real PNG, and log a failed write instead of dropping it silently.
            $sigDir = __DIR__ . '/../../doc_signs/shipments_courier';
            if (!is_dir($sigDir)) {
                @mkdir($sigDir, 0755, true);
            }
            $sigPng = base64_decode($img, true);
            if (trim($img) === '') {
                // No signature drawn.
            } elseif ($sigPng === false || strncmp($sigPng, "\x89PNG\r\n\x1a\n", 8) !== 0 || @file_put_contents($sigDir . '/' . $shipment_id . '.png', $sigPng) === false) {
                error_log('air hand-over: signature for shipment #' . $shipment_id . ' could not be saved in ' . $sigDir);
            }
        }


        $dataUpdate = [];

        $dataUpdate = array(
            'shipment_id' => $shipment_id,
            'photo_delivered' => null,
            'status_courier' =>  cdp_sanitize(intval($status)),
            'person_receives' => cdp_sanitize($_POST["person_receives"]),
            'was' => $shipment->status_courier,
        );


        if (!empty($_FILES['miarchivo']['name'])) {
            $storedPhoto = cdp_uploadStore($_FILES['miarchivo'], __DIR__ . '/../../files', 'delivered', 'images');
            if ($storedPhoto['ok']) {
                $dataUpdate['photo_delivered'] = 'files/' . $storedPhoto['name'];
            }
        }


        $update = updateCourierStatusDelivered($dataUpdate);
        if (!$update) {
            // A second tap, or two people at once: the first one is tracked and messaged, this one is not.
            $now = $update === 0 ? cdp_getCourier($shipment_id) : null;
            if ($now && (int) $now->status_courier === (int) $status) {
                $lateDb = new Conexion; // keep a name or photo that only the second send carries
                $lateDb->cdp_query("UPDATE cdb_add_order SET photo_delivered = COALESCE(:ph, photo_delivered), person_receives = COALESCE(NULLIF(:p, ''), person_receives) WHERE order_id = :id");
                $lateDb->bind(':ph', $dataUpdate['photo_delivered']);
                $lateDb->bind(':p', $dataUpdate['person_receives']);
                $lateDb->bind(':id', $shipment_id);
                $lateDb->cdp_execute();
                echo json_encode(['success' => true, 'messages' => [$handover_done], 'shipment_id' => $shipment_id, 'repeat' => true]);
            } else {
                echo json_encode(['success' => false, 'errors' => ['critical_error' => $now
                    ? 'Someone else changed this shipment just now. Reload the page to see where it stands.'
                    : 'The hand-over was not saved because of a system problem. Try again.']]);
            }
            exit;
        }
        if (cdp_pickupCodeGatedStatus($status)) {
            cdp_pickupCodeConsume('air', [$shipment_id], (int) ($_SESSION['userid'] ?? 0));
        }

        $order_track = $shipment->order_prefix . $shipment->order_no;

        $dataTrack = array(
            'user_id' =>  $_SESSION['userid'],
            'order_track' =>  $order_track,
            't_date' => $date,
            'status_courier' =>  cdp_sanitize(intval($status)),
            'comments' =>   $handover_done,
            'office' => null
        );

        insertCourierShipmentTrack($dataTrack);

        $sender_data = cdp_getSenderCourier(intval($shipment->sender_id));
        // recipient_type='user': the sender doubles as recipient (cdb_users), not cdb_recipients.
        $receiver_data = (($shipment->recipient_type ?? 'recipient') === 'user')
            ? cdp_getSenderCourier(intval($shipment->receiver_id))
            : cdp_getRecipientCourier(intval($shipment->receiver_id));

        $fullshipment = $shipment->order_prefix . $shipment->order_no;
        $date_ship   = date("Y-m-d H:i:s a");

        $app_url = rtrim((string) $settings->site_url, '/') . '/track.php?order_track=' . $fullshipment;
        $subject = cdp_handoverSubject($status, $fullshipment);

        // Obtener el ID del estado del envio desde el POST SMS
        $name_status = cdp_getCourierstatusApi(intval($status));
        $add_status = $name_status->mod_style;

        $email_template = cdp_getEmailTemplatesdg1i4(10);

        require_once(__DIR__ . '/../../helpers/notify_placeholders.php');
        $pkg_ph = cdp_buildPackageNotifyPlaceholders($shipment_id);

        $body = str_replace(
            array_merge(array(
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
            ), array_keys($pkg_ph)),
            array_merge(array(
                cdp_nameWithLocker($sender_data),
                $fullshipment,
                $date_ship,
                $add_status,
                $_POST['country'] . ' | ' . $_POST['address'],
                $_POST['comments'],
                $msite_url,
                $mlogo,
                $msnames,
                $app_url
            ), array_values($pkg_ph)),
            $email_template->body
        );

        // Template 10 has no [SHIPMENT_DETAILS] slot — append the enriched block
        // so the delivered notification still carries the package details.
        if (strpos($email_template->body, '[SHIPMENT_DETAILS]') === false && $pkg_ph['[SHIPMENT_DETAILS]'] !== '') {
            $body .= $pkg_ph['[SHIPMENT_DETAILS]'];
        }

        $newbody = cdp_cleanOutx($body);

        // Message source for the message log and the transport gate
        // (helpers/comms_gate.php): a hand-over is a status announcement, sent by
        // the Automation Center instead when it owns statuses.
        require_once(__DIR__ . '/../../helpers/comms_gate.php');
        require_once(__DIR__ . '/../../helpers/whatsapp.php');
        if (function_exists('cdp_msgSetContext')) {
            cdp_msgSetContext(['source' => 'delivery', 'source_label' => 'Delivery', 'entity_type' => 'shipment',
                'entity_id' => (string) $shipment_id, 'entity_label' => $fullshipment, 'recipient_user_id' => (int) $shipment->sender_id]);
        }

        // Status message library (helpers/notify_studio.php), as the air status
        // screen uses it: the text saved or drafted for this status per channel; a
        // channel switched off there is not sent; the built-in texts below go out
        // only when the library has nothing for the status.
        $ns = cdp_statusNotifyResolve($status, $sender_data, $fullshipment, $app_url, 'air', $shipment_id, [
            'status' => (string) $add_status, 'comment' => trim(cdp_sanitize($_POST['comments'] ?? '')),
            'location' => trim(cdp_sanitize($_POST['country'] ?? '') . ' | ' . cdp_sanitize($_POST['address'] ?? ''), ' |'),
        ]);

        //SENDMAIL PHP

        if (!$ns['email']['on'] || !$sender_data || empty($sender_data->email)) {
            // E-mail switched off for this status (or no address).
        } elseif ($ns['email']['custom']) {
            cdp_statusNotifyEmail($sender_data, $ns['email'], $subject);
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
            $mail->addCC($site_email,  $lang['notification_shipment14']);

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

        $dataNotification = array(
            'user_id' =>  $_SESSION['userid'],
            'order_id' =>  $shipment_id,
            'order_track' =>  $order_track,
            'notification_description' => $handover_done . ', please check it',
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

        //NOTIFY WHATSAPP API v2
        // Only when the form's "WhatsApp to the sender" box is ticked (older
        // forms posted notify_whatsapp).
        $cdpWaWanted = (int) ($_POST['notify_whatsapp_sender'] ?? $_POST['notify_whatsapp'] ?? 0) === 1;
        if (!$cdpWaWanted) {
            // WhatsApp not wanted for this hand-over.
        } elseif ($ns['whatsapp']['custom']) {
            // The library's WhatsApp text for this status (SMS goes out below).
            try {
                cdp_statusNotifyWaSms($sender_data, '', '', $ns);
            } catch (Throwable $e) {
                error_log('Error sending WhatsApp v2 notification to sender on delivery: ' . $e->getMessage());
            }
        } elseif ($ns['whatsapp']['on'] && !empty($sender_data->phone)) {
            try {
                // Get template 3 for package delivery
                $tpl = getTemplateWhatsApp(3);

                if ($status === CDP_STATUS_PICKED_UP) {
                    // Template 3 speaks of a delivery; a pickup says so plainly.
                    $whatsapp_body = cdp_handoverPickedUpText(cdp_nameWithLocker($sender_data), [$fullshipment], $msnames);
                    sendNotificationWhatsApp_v2($sender_data, $whatsapp_body, null, ['allow_sms' => false]);
                } elseif ($tpl) {
                    // Personalise the delivery message (name + tracking + company).
                    $settings_wa = cdp_getSettingsCourier();
                    $whatsapp_body = str_replace(
                        ['[CUSTOMER_FULLNAME]', '[TRACKING_NUMBER]', '[COMPANY_NAME]'],
                        [
                            cdp_nameWithLocker($sender_data),
                            $fullshipment,
                            ($settings_wa && !empty($settings_wa->site_name)) ? $settings_wa->site_name : 'Our team',
                        ],
                        $tpl->body
                    );

                    // Append a concise record of what was delivered (no prices).
                    // Template 3 has no [EXTRA_DETAILS] slot, so append directly.
                    require_once(__DIR__ . '/../../helpers/notify_placeholders.php');
                    $wa_ph = cdp_buildPackageNotifyPlaceholders($shipment_id);
                    $wa_extra = array();
                    if ($wa_ph['[WEIGHT]'] !== 'N/A') {
                        $wa_extra[] = '• Total Weight: ' . $wa_ph['[WEIGHT]'];
                    }
                    if ($wa_ph['[ITEMS]'] !== 'N/A') {
                        $wa_extra[] = '• Items:';
                        foreach (explode("\n", $wa_ph['[ITEMS]']) as $il) {
                            $wa_extra[] = '   - ' . $il;
                        }
                    }
                    if ($wa_ph['[POSTAL_TRACKING]'] !== 'N/A') {
                        $wa_extra[] = '• Carrier Tracking #: *' . $wa_ph['[POSTAL_TRACKING]'] . '*';
                    }
                    if ($wa_extra) {
                        $whatsapp_body .= "\n\n" . implode("\n", $wa_extra);
                    }

                    // Send via v2 API
                    sendNotificationWhatsApp_v2($sender_data, $whatsapp_body, null, ['allow_sms' => false]);
                }
            } catch (Throwable $e) {
                error_log('Error sending WhatsApp v2 notification to sender on delivery: ' . $e->getMessage());
            }
        }

        // The form's "SMS to the sender" box decides (the SMS switch on Tools >
        // SMS and the customer's own opt-out still apply). The WhatsApp send
        // above skips its SMS copy, so this is the only text.
        $notify_sms_sender = (int) ($_POST['notify_sms_sender'] ?? 0) === 1;
        $notify_sms_receiver = isset($_POST['notify_sms_receiver']) && $_POST['notify_sms_receiver'] == 1;

        // Generar cuerpo del SMS para el remitente
        try {
            $newbodyS_sender = ($status === CDP_STATUS_PICKED_UP)
                ? cdp_handoverPickedUpText(cdp_nameWithLocker($sender_data), [$fullshipment], $msnames)
                : generateSMSBody($sender_data, $fullshipment, $add_status, $app_url, $templatessender);
            if ($ns['sms']['custom']) {
                $newbodyS_sender = $ns['sms']['body'];
            }
            if (!$ns['sms']['on']) {
                $notify_sms_sender = false;
            }
            // Llamar a la función para enviar la notificación SMS al remitente
            sendNotificationSMS($sender_data, $newbodyS_sender, $notify_sms_sender);
        } catch (Throwable $e) {
            error_log('Error generating or sending SMS for sender: ' . $e->getMessage());
            // Manejo del error, por ejemplo, establecer una variable para mostrar un mensaje de error al usuario
        }

        // Generar cuerpo del SMS para el receptor
        try {
            $newbodyS_receiver = generateSMSBody($receiver_data, $fullshipment, $add_status, $app_url, $templatesreceiver);
            // Llamar a la función para enviar la notificación SMS al receptor.
            // Sent as a receiver notice: the Automation Center only messages the
            // owner, so this must not be held back as a status announcement.
            if ($notify_sms_receiver) {
                cdp_statusNotifyAsReceiver(function () use ($receiver_data, $newbodyS_receiver) {
                    return sendNotificationSMS($receiver_data, $newbodyS_receiver, true);
                }, (($shipment->recipient_type ?? '') === 'user') ? (int) ($receiver_data->id ?? 0) : 0, trim((string) ($receiver_data->fname ?? '') . ' ' . (string) ($receiver_data->lname ?? '')));
            }
        } catch (Throwable $e) {
            error_log('Error generating or sending SMS for receiver: ' . $e->getMessage());
            // Manejo del error, por ejemplo, establecer una variable para mostrar un mensaje de error al usuario
        }


        $messages[] = $handover_done;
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
