<?php
// Message log (cdb_message_log) — loaded here so every send primitive and every
// PHPMailer hook can write to it without each page having to require it.
require_once __DIR__ . '/message_log.php';
// Consolidation reference (waybill first, code after) — same reason: the code
// is printed from ~70 files, all of which already load this file.
require_once __DIR__ . '/consolidation_ref.php';
require_once __DIR__ . '/handover.php';   // Picked up / Delivered (cdp_isHandedOver)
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



// ===========================================================
// MODULE ALL TOOLS
// ===========================================================

$GLOBALS['cdp_error'] = '';


// ===========================================================
// USERS
// ===========================================================


function cdp_insertUserfp40f($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_users
        (
            username,
            name_off,
            password,
            userlevel,
            email,
            fname,
            lname,
            created,
            notes,
            phone,
            gender,
            newsletter,
            active
            
        )

        VALUES (
            :username,
            :branch_office,
            :password,
            :userlevel,
            :email,
            :fname,
            :lname,
            :created,
            :notes,
            :phone,
            :gender,
            :newsletter,
            :active 
        )');


    $db->bind(':username', $datos['username']);
    $db->bind(':branch_office', $datos['branch_office']);
    $db->bind(':password', $datos['password']);
    $db->bind(':userlevel', $datos['userlevel']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':created', $datos['created']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':newsletter', $datos['newsletter']);
    $db->bind(':active', $datos['active']);




    $result = $db->cdp_execute();
    $GLOBALS['cdp_error'] = $db->cdp_error();
    return $result;
}

function cdp_updateUserrx0xr($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_users SET
    
            name_off =:branch_office,
            password =:password,
            email =:email,
            document_type =:document_type,
            document_number =:document_number,
            fname =:fname,
            lname =:lname,
            notes =:notes,
            phone =:phone,
            userlevel =:userlevel,
            gender =:gender,
            newsletter =:newsletter,
            active =:active

            where id = :id
            
        ');


    $db->bind(':userlevel', $datos['userlevel']);
    $db->bind(':branch_office', $datos['branch_office']);
    $db->bind(':password', $datos['password']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':newsletter', $datos['newsletter']);
    $db->bind(':active', $datos['active']);
    $db->bind(':document_type', $datos['document_type']);
    $db->bind(':document_number', $datos['document_number']);
    $db->bind(':id', $datos['id']);




    $result = $db->cdp_execute();
    $GLOBALS['cdp_error'] = $db->cdp_error();
    return $result;
}



function cdp_getUserEdit4bozo($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_users WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

function cdp_deleteUsersrhv5($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_users WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}




// ===========================================================
// USERS SINGUP
// ===========================================================



function cdp_insertUserSignUp($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_users
        (
            username,
            password,
            locker,
            userlevel,
            email,
            fname,
            lname,
            country,
            city,
            postal,
            created,
            address,
            terms
            
        )

        VALUES (
            :username,
            :password,
            :locker,
            :userlevel,
            :email,
            :fname,
            :lname,
            :country,
            :city,
            :postal,
            :created,
            :address,
            :terms
        )');


    $db->bind(':username', $datos['username']);
    $db->bind(':password', $datos['password']);
    $db->bind(':userlevel', $datos['userlevel']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':created', $datos['created']);
    $db->bind(':locker', $datos['locker']);
    $db->bind(':terms', $datos['terms']);
    $db->bind(':country', $datos['country']);
    $db->bind(':city', $datos['city']);
    $db->bind(':postal', $datos['postal']);
    $db->bind(':address', $datos['address']);




    return $db->cdp_execute();
}



function cdp_verifyEmailt1xle($email)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM cdb_users WHERE  email=:email");
    $db->bind(':email', $email);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_verifyCCtxtxtxtx($document_number)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM cdb_users WHERE  document_number=:document_number");
    $db->bind(':document_number', $document_number);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_updatePassword5glmh($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_users SET  password=:password where email=:email');
    $db->bind(':password', $datos['password']);
    $db->bind(':email', $datos['email']);

    return $db->cdp_execute();
}


// ===========================================================
// USERS TEMPLATE EMAIL
// ===========================================================

function cdp_getEmailTemplatesdg1i4($id)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM cdb_email_templates WHERE  id=:id");
    $db->bind(':id', $id);
    $db->cdp_execute();
    return $result = $db->cdp_registro();
}

/**
 * Send a templated email (cdb_email_templates) to one recipient. Centralizes the
 * fetch + placeholder replace + PHP/SMTP send that was copy-pasted across
 * customers_add, customers_status and OtpService.
 *
 * [SITE_NAME], [URL] and [VIRTUAL_LOCKER] are filled automatically; pass any
 * others (e.g. '[NAME]' => 'John', '[USERNAME]' => 'john1') in $replacements.
 * PHPMailer must already be loaded by the caller for SMTP. Returns
 * ['ok' => bool, 'error' => string?].
 */
function cdp_sendTemplateEmail($templateId, $toEmail, array $replacements = [], $subjectOverride = null)
{
    $core = new Core;
    $tpl  = cdp_getEmailTemplatesdg1i4($templateId);
    if (!$tpl) {
        return ['ok' => false, 'error' => "Email template #{$templateId} not found."];
    }

    $map = array_merge([
        '[SITE_NAME]'      => $core->site_name,
        '[URL]'            => $core->site_url,
        '[VIRTUAL_LOCKER]' => isset($core->locker_address) ? $core->locker_address : '',
    ], $replacements);

    $body    = str_replace(array_keys($map), array_values($map), $tpl->body);
    $body    = function_exists('cdp_cleanOut') ? cdp_cleanOut($body) : $body;
    // Some generic templates (e.g. #29 "Push Notifications") ship with a blank
    // stored subject — callers supply their own via $subjectOverride.
    $subject = ($subjectOverride !== null && $subjectOverride !== '') ? $subjectOverride : $tpl->subject;

    // One switch for every message (helpers/comms_gate.php). The SMTP path
    // asks again in PHPMailer::send(); the answer is the same.
    require_once __DIR__ . '/comms_gate.php';
    if (!cdp_commLegacyAllowed('email', ['to' => (string) $toEmail, 'subject' => (string) $subject, 'body' => trim(strip_tags((string) $body))])) {
        return ['ok' => true, 'skipped' => true];
    }

    if ($core->mailer === 'PHP') {
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$core->site_name} <{$core->site_email}>\r\n";
        $ok = (bool) mail($toEmail, $subject, $body, $headers);
        // PHPMailer sends log themselves (message_log.php hook); mail() does not.
        if (function_exists('cdp_msgLogPhpMail')) {
            cdp_msgLogPhpMail($ok, $toEmail, $subject, $body);
        }
        return ['ok' => $ok];
    }

    if ($core->mailer === 'SMTP') {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $core->smtp_host;
            $mail->SMTPAuth   = true;
            $mail->Username   = $core->smtp_user;
            $mail->Password   = $core->smtp_password;
            $mail->SMTPSecure = $core->smtp_secure ?: 'tls';
            $mail->Port       = $core->smtp_port;
            $mail->setFrom($core->site_email, $core->smtp_names);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body    = "<html><body>{$body}</body></html>";
            $mail->SMTPOptions = ['ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ]];
            $mail->send();
            return ['ok' => true];
        } catch (\Exception $e) {
            return ['ok' => false, 'error' => 'SMTP send error: ' . $mail->ErrorInfo];
        }
    }

    return ['ok' => false, 'error' => 'Unknown mailer configured.'];
}



// ===========================================================
// USERS TEMPLATE EMAIL
// ===========================================================

function cdp_getEmailTemplatesSMS($id)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM cdb_sms_templates WHERE  id=:id");
    $db->bind(':id', $id);
    $db->cdp_execute();
    return $result = $db->cdp_registro();
}


function cdp_getUserForEmail($email)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_users WHERE email=:email');

    $db->bind(':email', $email);

    $db->cdp_execute();

    return $data = $db->cdp_registro();
}


// ===========================================================
// USERS TEMPLATE SMS
// ===========================================================

function cdp_getsmsTemplates($id)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM cdb_sms_templates WHERE  id=:id");
    $db->bind(':id', $id);
    $db->cdp_execute();
    return  $db->cdp_registro();
}


// ===========================================================
// USERS DRIVERS
// ===========================================================

function cdp_insertDrivers1fcoe($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_users
        (
            username,
            name_off,
            password,
            userlevel,
            email,
            fname,
            lname,
            created,
            notes,
            phone,
            enrollment,
            vehiclecode,
            gender,
            newsletter,
            active
            
        )

        VALUES (
            :username,
            :branch_office,
            :password,
            :userlevel,
            :email,
            :fname,
            :lname,
            :created,
            :notes,
            :phone,
            :enrollment,
            :vehiclecode,
            :gender,
            :newsletter,
            :active 
        )');


    $db->bind(':username', $datos['username']);
    $db->bind(':branch_office', $datos['branch_office']);
    $db->bind(':password', $datos['password']);
    $db->bind(':userlevel', $datos['userlevel']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':created', $datos['created']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':newsletter', $datos['newsletter']);
    $db->bind(':active', $datos['active']);
    $db->bind(':enrollment', $datos['enrollment']);
    $db->bind(':vehiclecode', $datos['vehiclecode']);




    return $db->cdp_execute();
}





function cdp_updateDrivers($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_users SET
    
            password =:password,
            email =:email,
            fname =:fname,
            lname =:lname,
            notes =:notes,
            phone =:phone,
            gender =:gender,
            newsletter =:newsletter,
            active =:active,
            enrollment=:enrollment,
            vehiclecode=:vehiclecode

            where id = :id
            
        ');


    $db->bind(':password', $datos['password']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':newsletter', $datos['newsletter']);
    $db->bind(':active', $datos['active']);
    $db->bind(':id', $datos['id']);
    $db->bind(':enrollment', $datos['enrollment']);
    $db->bind(':vehiclecode', $datos['vehiclecode']);




    return $db->cdp_execute();
}





// ===========================================================
// UPDATE CONFIG GENERAL
// ===========================================================

function cdp_updateConfigGeneral0gqr5($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            language =:language,
            currency =:currency,
            for_currency =:for_currency,
            for_symbol =:for_symbol,
            for_decimal =:for_decimal,
            cformat =:cformat,
            dec_point =:dec_point,
            thousands_sep =:thousands_sep,
            timezone =:timezone,
            exchange_rate =:exchange_rate
            
        ');

    $db->bind(':language', $datos['language']);
    $db->bind(':currency', $datos['currency']);
    $db->bind(':for_currency', $datos['for_currency']);
    $db->bind(':for_symbol', $datos['for_symbol']);
    $db->bind(':for_decimal', $datos['for_decimal']);
    $db->bind(':cformat', $datos['cformat']);
    $db->bind(':dec_point', $datos['dec_point']);
    $db->bind(':thousands_sep', $datos['thousands_sep']);
    $db->bind(':timezone', $datos['timezone']);
    $db->bind(':exchange_rate', $datos['exchange_rate']);




    return $db->cdp_execute();
}




// ===========================================================
// UPDATE SEO CONFIG
// ===========================================================

function cdp_updateSeoConfig($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_meta_seo SET
            meta_description = :meta_description,
            meta_keywords = :meta_keywords,
            og_title = :og_title,
            og_description = :og_description,
            og_type = :og_type,
            og_url = :og_url,
            og_image = :og_image
        WHERE id = 1'); // O reemplázalo por el id necesario

    $db->bind(':meta_description', $datos['meta_description']);
    $db->bind(':meta_keywords', $datos['meta_keywords']);
    $db->bind(':og_title', $datos['og_title']);
    $db->bind(':og_description', $datos['og_description']);
    $db->bind(':og_type', $datos['og_type']);
    $db->bind(':og_url', $datos['og_url']);
    $db->bind(':og_image', $datos['og_image']);

    return $db->cdp_execute();
}



// ===========================================================
// UPDATE CONFIG SYSTEM
// ===========================================================

function cdp_updateConfigSystemytdb1($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            site_name =:site_name,
            site_url =:site_url,            
            c_nit =:c_nit,
            c_phone =:c_phone,
            cell_phone =:cell_phone,
            c_address =:c_address,
            locker_address =:locker_address,
            c_country =:c_country,
            c_city =:c_city,
            c_postal =:c_postal,
            site_email =:site_email,
            reg_allowed =:reg_allowed,
            reg_verify =:reg_verify,
            notify_admin =:notify_admin,
            auto_verify =:auto_verify,
            code_number_locker =:code_number_locker,
            digit_random_locker =:digit_random_locker,
            prefix_locker =:prefix_locker          
            
        ');


    $db->bind(':site_name', $datos['site_name']);
    $db->bind(':site_url', $datos['site_url']);
    $db->bind(':c_nit', $datos['c_nit']);
    $db->bind(':c_phone', $datos['c_phone']);
    $db->bind(':cell_phone', $datos['cell_phone']);
    $db->bind(':c_address', $datos['c_address']);
    $db->bind(':locker_address', $datos['locker_address']);
    $db->bind(':c_country', $datos['c_country']);
    $db->bind(':c_city', $datos['c_city']);
    $db->bind(':c_postal', $datos['c_postal']);
    $db->bind(':site_email', $datos['site_email']);
    $db->bind(':reg_allowed', $datos['reg_allowed']);
    $db->bind(':reg_verify', $datos['reg_verify']);
    $db->bind(':notify_admin', $datos['notify_admin']);
    $db->bind(':auto_verify', $datos['auto_verify']);
    $db->bind(':code_number_locker', $datos['code_number_locker']);
    $db->bind(':digit_random_locker', $datos['digit_random_locker']);
    $db->bind(':prefix_locker', $datos['prefix_locker']);



    return $db->cdp_execute();
}






// ===========================================================
// UPDATE CONFIG TAXES
// ===========================================================

function cdp_updateConfigTaxesx4spw($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            tax =:tax,
            insurance =:insurance,
            value_weight =:value_weight,
            weight_p =:weight_p,
            meter =:meter,
            units =:units,
            min_cost_tax=:min_cost_tax,
            c_tariffs =:c_tariffs, 
            min_cost_declared_tax =:min_cost_declared_tax,
            declared_tax = :declared_tax                 
            
        ');


    $db->bind(':tax', $datos['tax']);
    $db->bind(':insurance', $datos['insurance']);
    $db->bind(':value_weight', $datos['value_weight']);
    $db->bind(':weight_p', $datos['weight_p']);
    $db->bind(':min_cost_tax', $datos['min_cost_tax']);
    $db->bind(':meter', $datos['meter']);
    $db->bind(':units', $datos['units']);
    $db->bind(':c_tariffs', $datos['c_tariffs']);
    $db->bind(':declared_tax', $datos['declared_tax']);
    $db->bind(':min_cost_declared_tax', $datos['min_cost_declared_tax']);



    return $db->cdp_execute();
}


// ===========================================================
// UPDATE CONFIG INFO SHIP DEFAULT
// ===========================================================

function cdp_updateConfigInfoShipDefault4xiw0($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_info_ship_default SET
    
            logistics_default1 =:logistics_default1,
            packaging_default2 =:packaging_default2,
            courier_default3 =:courier_default3,
            service_default4 =:service_default4,
            time_default5 =:time_default5,
            pay_default6 =:pay_default6, 
            payment_default7 =:payment_default7,
            status_default8 = :status_default8                 
            
        ');


    $db->bind(':logistics_default1', $datos['logistics_default1']);
    $db->bind(':packaging_default2', $datos['packaging_default2']);
    $db->bind(':courier_default3', $datos['courier_default3']);
    $db->bind(':service_default4', $datos['service_default4']);
    $db->bind(':time_default5', $datos['time_default5']);
    $db->bind(':pay_default6', $datos['pay_default6']);
    $db->bind(':payment_default7', $datos['payment_default7']);
    $db->bind(':status_default8', $datos['status_default8']);



    return $db->cdp_execute();
}



// ===========================================================
// UPDATE CONFIG EMAIL SMTP
// ===========================================================

function cdp_updateConfigSmtpemailr2g61($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            mailer =:mailer,
            smtp_names =:smtp_names,
            email_address =:email_address,
            smtp_host =:smtp_host,
            smtp_user =:smtp_user,
            smtp_password =:smtp_password,
            smtp_port =:smtp_port,
            smtp_secure =:smtp_secure
            
        ');


    $db->bind(':mailer', $datos['mailer']);
    $db->bind(':smtp_names', $datos['smtp_names']);
    $db->bind(':email_address', $datos['email_address']);
    $db->bind(':smtp_host', $datos['smtp_host']);
    $db->bind(':smtp_user', $datos['smtp_user']);
    $db->bind(':smtp_password', $datos['smtp_password']);
    $db->bind(':smtp_port', $datos['smtp_port']);
    $db->bind(':smtp_secure', $datos['smtp_secure']);



    return $db->cdp_execute();
}



// ===========================================================
// UPDATE CONFIG TRACK INVOICE
// ===========================================================

function cdp_updateConfigTrackInvoicepn8vt($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            interms =:interms,
            signing_customer =:signing_customer,
            signing_company =:signing_company,
            prefix =:prefix,
            track_digit =:track_digit,
            code_number =:code_number,
            digit_random =:digit_random,
            prefix_consolidate =:prefix_consolidate,
            track_consolidate =:track_consolidate,
            prefix_online_shopping = :prefix_online_shopping
        ');


    $db->bind(':interms', $datos['interms']);
    $db->bind(':signing_customer', $datos['signing_customer']);
    $db->bind(':signing_company', $datos['signing_company']);
    $db->bind(':prefix', $datos['prefix']);
    $db->bind(':track_digit', $datos['track_digit']);
    $db->bind(':code_number', $datos['code_number']);
    $db->bind(':digit_random', $datos['digit_random']);
    $db->bind(':prefix_consolidate', $datos['prefix_consolidate']);
    $db->bind(':track_consolidate', $datos['track_consolidate']);
    $db->bind(':prefix_online_shopping', $datos['prefix_online_shopping']);


    return $db->cdp_execute();
}





// ===========================================================
// UPDATE CONFIG PAYMENT
// ===========================================================

function cdp_updateConfigPaymentgowxl($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            account_paypal =:account_paypal,
            client_id =:client_id            
        ');

    $db->bind(':client_id', $datos['client_id']);
    $db->bind(':account_paypal', $datos['account_paypal']);




    return $db->cdp_execute();
}

// ===========================================================
// UPDATE CONFIG API GOOGLE 
// ===========================================================

function cdp_updateConfigApiGoogle($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            longitude =:longitude,
            latitude =:latitude,          
            apikey =:apikey           
        ');

    $db->bind(':apikey', $datos['apikey']);
    $db->bind(':latitude', $datos['latitude']);
    $db->bind(':longitude', $datos['longitude']);

    return $db->cdp_execute();
}





// ===========================================================
// UPDATE STATUS SMSTWILIO
// ===========================================================

function cdp_updateStatusTwilo($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_textsms SET    
                     
            active_twi =:active_twi
            where  id=:id      
        ');

    $db->bind(':active_twi', $datos['active_twi']);
    $db->bind(':id', $datos['id']);



    return $db->cdp_execute();
}



// ===========================================================
// UPDATE TEMPLATES EMAIL
// ===========================================================
function cdp_updateTemplatesEmail($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_email_templates SET

          name=:name,
          subject=:subject,
          body=:body,
          help=:help

         where id=:id');


    $db->bind(':name', $datos['name']);
    $db->bind(':subject', $datos['subject']);
    $db->bind(':body', $datos['body']);
    $db->bind(':help', $datos['help']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}




// ===========================================================
// UPDATE TEMPLATES SMS
// ===========================================================
function cdp_updateTemplatesSMSc2rbi($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_sms_templates SET

          name=:name,
          subject=:subject,
          body=:body,
          help=:help

         where id=:id');


    $db->bind(':name', $datos['name']);
    $db->bind(':subject', $datos['subject']);
    $db->bind(':body', $datos['body']);
    $db->bind(':help', $datos['help']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD SHIP LINE
// ===========================================================



function cdp_lineExists($ship_line, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_shipping_line WHERE  ship_line=:ship_line $where");
    $db->bind(':ship_line', $ship_line);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}




function cdp_insertShipLine($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_shipping_line
        (
            ship_line,
            detail
            
        )

        VALUES (

            :ship_line,
            :detail
            
        )');


    $db->bind(':ship_line', $datos['ship_line']);
    $db->bind(':detail', $datos['detail']);

    return $db->cdp_execute();
}



function cdp_getShiplineEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_shipping_line WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_updateShipLine($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_shipping_line SET    
                     
            ship_line =:ship_line,
            detail =:detail

            where  id=:id      
        ');


    $db->bind(':ship_line', $datos['ship_line']);
    $db->bind(':detail', $datos['detail']);
    $db->bind(':id', $datos['id']);



    return $db->cdp_execute();
}



function cdp_deleteShipline($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_shipping_line WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD INCOTERMS
// ===========================================================


function cdp_incoExists($inco_name, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_incoterm WHERE  inco_name=:inco_name $where");
    $db->bind(':inco_name', $inco_name);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}



function cdp_insertIncoterms($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_incoterm
        (
            inco_name,
            detail
            
        )

        VALUES (

            :inco_name,
            :detail
            
        )');


    $db->bind(':inco_name', $datos['inco_name']);
    $db->bind(':detail', $datos['detail']);

    return $db->cdp_execute();
}


function cdp_getSIncotermsEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_incoterm WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateIncoterms($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_incoterm SET    
                     
            inco_name =:inco_name,
            detail =:detail

            where  id=:id      
        ');


    $db->bind(':inco_name', $datos['inco_name']);
    $db->bind(':detail', $datos['detail']);
    $db->bind(':id', $datos['id']);



    return $db->cdp_execute();
}



function cdp_deleteIncoterms($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_incoterm WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}

// ===========================================================
// CRUD OFFICES
// ===========================================================


function cdp_officeExistsjmbj1($name_off, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_offices WHERE  name_off=:name_off $where");
    $db->bind(':name_off', $name_off);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}



function cdp_codeofficeExists($code_off, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_offices WHERE  code_off=:code_off $where");
    $db->bind(':code_off', $code_off);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}




function cdp_insertOffices($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_offices
        (
            name_off,
            code_off,
            address,
            city,
            phone_off            
        )

        VALUES (

            :name_off,
            :code_off,
            :address,
            :city,
            :phone_off            
        )');




    $db->bind(':name_off', $datos['name_off']);
    $db->bind(':code_off', $datos['code_off']);
    $db->bind(':address', $datos['address']);
    $db->bind(':city', $datos['city']);
    $db->bind(':phone_off', $datos['phone_off']);

    return $db->cdp_execute();
}


function cdp_getOfficesEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_offices WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateOffices($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_offices SET    
                     
            name_off =:name_off,
            code_off =:code_off,
            address =:address,
            city =:city,
            phone_off =:phone_off
            where  id=:id      
        ');


    $db->bind(':name_off', $datos['name_off']);
    $db->bind(':code_off', $datos['code_off']);
    $db->bind(':address', $datos['address']);
    $db->bind(':city', $datos['city']);
    $db->bind(':phone_off', $datos['phone_off']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}



function cdp_deleteOffices($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_offices WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}





// ===========================================================
// CRUD ROLES
// ===========================================================


function cdp_rolesExistsjmbj12($role_name, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and role_id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_user_roles WHERE  role_name=:role_name $where");
    $db->bind(':role_name', $role_name);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_getRolesEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_user_roles WHERE role_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_insertRoles($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_user_roles
        (
            role_name,
            description,
            rol_active           
        )

        VALUES (

            :role_name,
            :description,
            :rol_active         
        )');




    $db->bind(':role_name', $datos['role_name']);
    $db->bind(':description', $datos['description']);
    $db->bind(':rol_active', $datos['rol_active']);

    return $db->cdp_execute();
}


function cdp_updateRole($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_user_roles SET    
        role_name = :role_name,
        description = :description,
        rol_active = :rol_active
        WHERE role_id = :id'
    );

    $db->bind(':role_name', $datos['role_name']);
    $db->bind(':description', $datos['description']);
    $db->bind(':rol_active', $datos['rol_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_deleteRoles($roleId)
{
    $db = new Conexion;

    try {
        // Inicia una transacción para garantizar la consistencia
        $db->dbh->beginTransaction();

        // Eliminar permisos asociados al rol
        $db->cdp_query("DELETE FROM cdb_user_role_permissions WHERE role_id = :role_id");
        $db->bind(':role_id', $roleId);
        if (!$db->cdp_execute()) {
            throw new Exception("Error al eliminar permisos asociados al rol.");
        }

        // Eliminar el rol
        $db->cdp_query("DELETE FROM cdb_user_roles WHERE role_id = :role_id");
        $db->bind(':role_id', $roleId);
        if (!$db->cdp_execute()) {
            throw new Exception("Error al eliminar el rol.");
        }

        // Confirmar transacción
        $db->dbh->commit();
        return true;

    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $db->dbh->rollBack();
        return [
            'status' => 'error',
            'message' => $e->getMessage()
        ];
    }
}



// ===========================================================
// CRUD MODULE SYSTEM
// ===========================================================

function cdp_getModulesEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_user_module_permissions WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


// ===========================================================
// CRUD BRANCHOFFICES
// ===========================================================

/**
 * Obtiene el id de sucursal/agencia (cdb_branchoffices.id) para filtrar datos por agencia (userlevel 6).
 * El usuario agencia tiene name_off = nombre de sucursal; se busca por name_branch en cdb_branchoffices.
 * @param string $name_off name_off del usuario (sucursal/agencia)
 * @return int id de cdb_branchoffices o 0 si no hay coincidencia (filtrar por 0 muestra nada para agency)
 */
function cdp_getAgencyBranchIdForUser($name_off)
{
    if (empty($name_off)) {
        return 0;
    }
    $db = new Conexion;
    $db->cdp_query('SELECT id FROM cdb_branchoffices WHERE name_branch = :name_off LIMIT 1');
    $db->bind(':name_off', $name_off);
    $db->cdp_execute();
    $row = $db->cdp_registro();
    return $row ? (int)$row->id : 0;
}

/**
 * Contexto de agencia del usuario en sesión (o de $userId). Una sola fuente de verdad para multi-tenant.
 * Usa cdb_users.agency_id; una cuenta de agencia sin agency_id usa la sucursal de name_off.
 * @return array{is_restricted: bool, agency_id: int|null}
 */
function cdp_getAgencyContext(?int $userId = null)
{
    $out = ['is_restricted' => false, 'agency_id' => null];
    $userId = $userId ?? (int) ($_SESSION['userid'] ?? 0);
    if ($userId <= 0) {
        return $out;
    }
    $db = new Conexion;
    $db->cdp_query('SELECT userlevel, agency_id, name_off FROM cdb_users WHERE id = :id LIMIT 1');
    $db->bind(':id', $userId);
    $db->cdp_execute();
    $row = $db->cdp_registro();
    if (!$row) {
        return $out;
    }
    $ul = (int)$row->userlevel;
    $aid = isset($row->agency_id) && $row->agency_id !== '' ? (int)$row->agency_id : null;
    if ($aid !== null && $aid <= 0) {
        $aid = null;
    }
    if ($ul === 9) {
        return $out;
    }
    if ($ul === 6) {
        // older agency accounts carry only the branch name
        return ['is_restricted' => true, 'agency_id' => $aid ?? (cdp_getAgencyBranchIdForUser($row->name_off ?? '') ?: null)];
    }
    if (in_array($ul, [2, 4], true) && $aid !== null) {
        return ['is_restricted' => true, 'agency_id' => $aid];
    }
    return $out;
}

function cdp_branchofficeExistsr9ufr($name_branch, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_branchoffices WHERE  name_branch=:name_branch $where");
    $db->bind(':name_branch', $name_branch);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertBranchOffices($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_branchoffices
        (
            name_branch,
            branch_address,
            branch_city,
            phone_branch
        )

        VALUES (

            :name_branch,
            :branch_address,
            :branch_city,
            :phone_branch
        )');



    $db->bind(':name_branch', $datos['name_branch']);
    $db->bind(':branch_address', $datos['branch_address']);
    $db->bind(':branch_city', $datos['branch_city']);
    $db->bind(':phone_branch', $datos['phone_branch']);

    return $db->cdp_execute();
}


function cdp_getBranchOfficesEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_branchoffices WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateBranchOffices($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_branchoffices SET    
                     
            name_branch =:name_branch,
            branch_address =:branch_address,
            branch_city =:branch_city,
            phone_branch =:phone_branch

            where  id=:id      
        ');


    $db->bind(':name_branch', $datos['name_branch']);
    $db->bind(':branch_address', $datos['branch_address']);
    $db->bind(':branch_city', $datos['branch_city']);
    $db->bind(':phone_branch', $datos['phone_branch']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}



function cdp_deleteBranchOffices($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_branchoffices WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD COURIER COMPANY
// ===========================================================

function cdp_courierExists9y45g($name_com, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_courier_com WHERE  name_com=:name_com $where");
    $db->bind(':name_com', $name_com);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertCourierCompany($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_courier_com
        (
            name_com,
            address_cou,
            phone_cou,
            country_cou,
            city_cou,
            postal_cou
        )

        VALUES (

            :name_com,
            :address_cou,
            :phone_cou,
            :country_cou,
            :city_cou,
            :postal_cou
        )');



    $db->bind(':name_com', $datos['name_com']);
    $db->bind(':address_cou', $datos['address_cou']);
    $db->bind(':phone_cou', $datos['phone_cou']);
    $db->bind(':country_cou', $datos['country_cou']);
    $db->bind(':city_cou', $datos['city_cou']);
    $db->bind(':postal_cou', $datos['postal_cou']);

    return $db->cdp_execute();
}


function cdp_getCourierCompanyEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_courier_com WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateCourierCompany($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_courier_com SET    
                     
            name_com =:name_com,
            address_cou =:address_cou,
            phone_cou =:phone_cou,
            country_cou =:country_cou,
            city_cou =:city_cou,
            postal_cou =:postal_cou

            where  id=:id      
        ');


    $db->bind(':name_com', $datos['name_com']);
    $db->bind(':address_cou', $datos['address_cou']);
    $db->bind(':phone_cou', $datos['phone_cou']);
    $db->bind(':country_cou', $datos['country_cou']);
    $db->bind(':city_cou', $datos['city_cou']);
    $db->bind(':postal_cou', $datos['postal_cou']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}



function cdp_deleteCourierCompany($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_courier_com WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}





// ===========================================================
// CRUD DELIVERY TIME
// ===========================================================

function cdp_DelitimeExists($delitime, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_delivery_time WHERE  delitime=:delitime $where");
    $db->bind(':delitime', $delitime);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertDeliverytime($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_delivery_time
        (
            delitime,
            detail            
        )

        VALUES (

            :delitime,
            :detail
            
        )');




    $db->bind(':detail', $datos['detail']);
    $db->bind(':delitime', $datos['delitime']);

    return $db->cdp_execute();
}


function cdp_updateDeliverytime($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_delivery_time SET    
                     
            detail =:detail,
            delitime =:delitime          

            where  id=:id      
        ');


    $db->bind(':detail', $datos['detail']);
    $db->bind(':delitime', $datos['delitime']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_getDeliveryTimeEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_delivery_time WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_deleteDeliverytime($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_delivery_time WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD SHIPPING MODE
// ===========================================================

function cdp_statusExists($ship_mode, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_shipping_mode WHERE  ship_mode=:ship_mode $where");
    $db->bind(':ship_mode', $ship_mode);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertShippinMode($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_shipping_mode
        (
            ship_mode,
            detail            
        )

        VALUES (

            :ship_mode,
            :detail
            
        )');




    $db->bind(':detail', $datos['detail']);
    $db->bind(':ship_mode', $datos['ship_mode']);

    return $db->cdp_execute();
}


function cdp_updateShippinMode($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_shipping_mode SET    
                     
            detail =:detail,
            ship_mode =:ship_mode          

            where  id=:id      
        ');


    $db->bind(':detail', $datos['detail']);
    $db->bind(':ship_mode', $datos['ship_mode']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_getShippinModeEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_shipping_mode WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_getShipRateEdit($rates_id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_add_ship_rates WHERE rates_id=:rates_id');

    $db->bind(':rates_id', $rates_id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_deleteShippinMode($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_shipping_mode WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}



// ===========================================================
// CRUD STATUS/ STYLES COURIER
// ===========================================================
function cdp_statusCourierExists($mod_style, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_styles WHERE  mod_style=:mod_style $where");
    $db->bind(':mod_style', $mod_style);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_getCourierstatusApi($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_styles WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}


function cdp_colorStatusCourierExists($color, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_styles WHERE  color=:color $where");
    $db->bind(':color', $color);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}

function cdp_insertStatusCourier($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_styles
        (
            mod_style,
            detail,
            color,
            status_type
        )

        VALUES (
            :mod_style,
            :detail,
            :color,
            :status_type
        )');



    $db->bind(':detail', $datos['detail']);
    $db->bind(':mod_style', $datos['mod_style']);
    $db->bind(':color', $datos['color']);
    $db->bind(':status_type', $datos['status_type']);

    return $db->cdp_execute();
}


function cdp_updateStatusCourier($datos) {
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_styles SET
            detail =:detail,
            mod_style =:mod_style,
            color = :color,
            status_type = :status_type

            where  id=:id      
        ');


    $db->bind(':detail', $datos['detail']);
    $db->bind(':mod_style', $datos['mod_style']);
    $db->bind(':color', $datos['color']);
    $db->bind(':status_type', $datos['status_type']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_getStatusCourierEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_styles WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}




function cdp_deleteStatusCourier($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_styles WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}

// ===========================================================
//  CRUD PAYMENT METHODS
// ===========================================================

function cdp_paymentMethodExists($name_pay, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_met_payment WHERE  name_pay=:name_pay $where");
    $db->bind(':name_pay', $name_pay);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}

function cdp_paymentMethods2Exists($label, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_payment_methods WHERE  label=:label $where");
    $db->bind(':label', $label);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}




function cdp_insertPaymentMethods2($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_payment_methods
        (
            label,
            days
        )

        VALUES (

            :met_payment,
            :detail
            
        )');




    $db->bind(':met_payment', $datos['met_payment']);
    $db->bind(':detail', $datos['detail']);


    return $db->cdp_execute();
}


function cdp_updatePaymentMethod_cash($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_met_payment SET    
                     
            name_pay =:name_pay,
            detail_pay =:detail_pay,
            is_active =:is_active     

            where  id=:id      
        ');


    $db->bind(':name_pay', $datos['name_pay']);
    $db->bind(':detail_pay', $datos['detail_pay']);
    $db->bind(':is_active', $datos['is_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}

function cdp_updatePaymentMethod_paypal($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_met_payment SET    
                     
            name_pay =:name_pay,
            detail_pay =:detail_pay,
            paypal_client_id =:paypal_client_id,
            is_active =:is_active     

            where  id=:id      
        ');


    $db->bind(':name_pay', $datos['name_pay']);
    $db->bind(':detail_pay', $datos['detail_pay']);
    $db->bind(':paypal_client_id', $datos['paypal_client_id']);
    $db->bind(':is_active', $datos['is_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}

function cdp_updatePaymentMethod_stripe($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_met_payment SET    
                     
            name_pay =:name_pay,
            detail_pay =:detail_pay,
            public_key =:public_key,
            secret_key =:secret_key,
            is_active =:is_active     

            where  id=:id      
        ');


    $db->bind(':name_pay', $datos['name_pay']);
    $db->bind(':detail_pay', $datos['detail_pay']);
    $db->bind(':public_key', $datos['public_key']);
    $db->bind(':secret_key', $datos['secret_key']);
    $db->bind(':is_active', $datos['is_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}

function cdp_updatePaymentMethod_paystack($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_met_payment SET    
                     
            name_pay =:name_pay,
            detail_pay =:detail_pay,
            public_key =:public_key,
            secret_key =:secret_key,
            is_active =:is_active     

            where  id=:id      
        ');


    $db->bind(':name_pay', $datos['name_pay']);
    $db->bind(':detail_pay', $datos['detail_pay']);
    $db->bind(':public_key', $datos['public_key']);
    $db->bind(':secret_key', $datos['secret_key']);
    $db->bind(':is_active', $datos['is_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}

function cdp_updatePaymentMethod_wire($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_met_payment SET    
                     
            name_pay =:name_pay,
            detail_pay =:detail_pay,
            is_active =:is_active     

            where  id=:id      
        ');


    $db->bind(':name_pay', $datos['name_pay']);
    $db->bind(':detail_pay', $datos['detail_pay']);
    $db->bind(':is_active', $datos['is_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_updatePaymentMethods2($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_payment_methods SET    
                     
            label =:met_payment,
            days =:detail    

            where  id=:id      
        ');


    $db->bind(':met_payment', $datos['met_payment']);
    $db->bind(':detail', $datos['detail']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}



function cdp_getPaymentMethod2Edit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_payment_methods WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_getPaymentMethodAPIEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_met_payment WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

function cdp_deletePaymentMode($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_met_payment WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function cdp_deletePaymentMethod2($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_payment_methods WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}

// ==========================================================
// CRUD PACKAGING
// ===========================================================

function cdp_packExists($name_pack, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_packaging WHERE  name_pack=:name_pack $where");
    $db->bind(':name_pack', $name_pack);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertPackaging($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_packaging
        (
            name_pack,
            detail_pack
        )

        VALUES (

            :name_pack,
            :detail_pack
            
        )');




    $db->bind(':name_pack', $datos['name_pack']);
    $db->bind(':detail_pack', $datos['detail_pack']);


    return $db->cdp_execute();
}


function cdp_updatePackaging($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_packaging SET    
                     
            detail_pack =:detail_pack,
            name_pack =:name_pack     

            where  id=:id      
        ');


    $db->bind(':name_pack', $datos['name_pack']);
    $db->bind(':detail_pack', $datos['detail_pack']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_getPackagingEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_packaging WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_deletePackaging($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_packaging WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


// ==========================================================
// CRUD CATEGORY ITEM
// ===========================================================

function cdp_itemExists($name_item, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_category WHERE  name_item=:name_item $where");
    $db->bind(':name_item', $name_item);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertCategoryItem($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_category
        (
            name_item,
            detail_item
        )

        VALUES (

            :name_item,
            :detail_item
            
        )');




    $db->bind(':name_item', $datos['name_item']);
    $db->bind(':detail_item', $datos['detail_item']);


    return $db->cdp_execute();
}


function cdp_updateCategory($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_category SET    
                     
            detail_item =:detail_item,
            name_item =:name_item     

            where  id=:id      
        ');


    $db->bind(':name_item', $datos['name_item']);
    $db->bind(':detail_item', $datos['detail_item']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_getCategoryEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_category WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_deleteCategory($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_category WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}





function cdp_getCourierPrint($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_getConsolidatePrint($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate WHERE consolidate_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_getConsolidatePackage($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate_packages WHERE consolidate_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_getCourierPrintMultiple($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_no=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


/*
 * ---------------------------------------------------------------------------
 * Financial-sheet serial number (S/N)
 * ---------------------------------------------------------------------------
 * The Financial Sheet PDF (views/print/print_financial_sheet.php) lists every
 * package in a consolidation sorted by sender name and numbers them 1..N.
 * The two functions below are the SINGLE source of truth for that ordering so
 * the S/N printed on an individual shipment label always matches the S/N on
 * the sheet. Do not duplicate this ORDER BY anywhere else — call these instead.
 */

/**
 * Returns every package in a consolidation, in financial-sheet order, with a
 * 1-based ->sn attached to each row. Results are cached per request so a bulk
 * print numbering many labels from the same consolidation only sorts once.
 *
 * @param  int   $consolidate_id
 * @return array stdClass rows (oid, order_prefix, order_no, detail_weight,
 *               total_order, carrier_tracking, sender_id, fname, lname, locker, sn)
 */
function cdp_getConsolidationFinancialRows($consolidate_id, $refresh = false)
{
    static $cache = [];

    $cid = (int) $consolidate_id;
    if ($cid <= 0) {
        return [];
    }
    if (!$refresh && array_key_exists($cid, $cache)) {
        return $cache[$cid];
    }

    // NOTE: deliberately NO is_consolidate filter — the sheet and the exports
    // show every package that is a member of the consolidation, billed or not.
    // Billing state lives in cdb_consolidate_customer_billing and only affects
    // the on-screen billed badge / pricing lock, never membership.
    $db = new Conexion;
    // cdb_add_order.tracking_num only exists on installations upgraded from the
    // old schema; without the guard the whole query fails and the sheet is empty.
    static $hasTrackingNum = null;
    if ($hasTrackingNum === null) {
        $db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_num'");
        $db->cdp_execute();
        $hasTrackingNum = (int) ($db->cdp_registro()->n ?? 0) > 0;
    }
    $legacyTrk = $hasTrackingNum ? 'a.tracking_num' : 'NULL';
    $db->cdp_query("
        SELECT
            a.order_id AS oid,
            d.order_prefix,
            d.order_no,
            d.weight AS detail_weight,
            a.total_weight AS pkg_weight,
            a.total_order,
            COALESCE(NULLIF(pt.tracking_number,''), $legacyTrk) AS carrier_tracking,
            a.sender_id,
            u.fname,
            u.lname,
            u.locker
        FROM cdb_consolidate_detail d
        INNER JOIN cdb_add_order a ON a.order_id = (
            SELECT a2.order_id
            FROM cdb_add_order a2
            WHERE a2.order_prefix = d.order_prefix
              AND a2.order_no = d.order_no
            ORDER BY (a2.order_id = CAST(d.order_id AS UNSIGNED)) DESC, a2.order_id ASC
            LIMIT 1
        )
        LEFT JOIN cdb_package_tracking_number pt ON pt.order_id = a.order_id
        LEFT JOIN cdb_users u ON u.id = a.sender_id
        WHERE d.consolidate_id = :cid
        ORDER BY
            COALESCE(u.lname, '') ASC,
            COALESCE(u.fname, '') ASC,
            COALESCE(u.locker, '') ASC,
            d.detail_id ASC
    ");
    $db->bind(':cid', $cid);
    $rows = $db->cdp_registros();

    if (!is_array($rows)) {
        $rows = [];
    }

    $sn = 1;
    foreach ($rows as $r) {
        $r->sn = $sn++;
    }

    $cache[$cid] = $rows;
    return $rows;
}

/**
 * One AIR consolidation member and its owner, by the detail row's order_id.
 * Never by order number: numbers repeat across customers, so a number lookup
 * can show another customer's name on the package.
 *
 * @return object|null order_id, total_order, status_courier, total_weight,
 *                     sender_id, fname, lname, locker
 */
function cdp_getConsolidationMember($order_id)
{
    $db = new Conexion;
    $db->cdp_query("SELECT a.order_id, a.total_order, a.status_courier, a.total_weight, a.sender_id,
                           u.fname, u.lname, u.locker
                    FROM cdb_add_order a
                    LEFT JOIN cdb_users u ON u.id = a.sender_id
                    WHERE a.order_id = :oid LIMIT 1");
    $db->bind(':oid', (int) $order_id);
    $row = $db->cdp_registro();
    return $row ?: null;
}

/** Owner name with the locker in bold beside it — escaped HTML for tables. */
function cdp_ownerLabelHtml($row)
{
    if (!$row) {
        return 'N/A';
    }
    $name   = trim((string) ($row->fname ?? '') . ' ' . (string) ($row->lname ?? ''));
    $locker = trim((string) ($row->locker ?? ''));
    $html   = htmlspecialchars($name !== '' ? $name : 'N/A', ENT_QUOTES, 'UTF-8');
    return $locker !== '' ? $html . ' <b>(' . htmlspecialchars($locker, ENT_QUOTES, 'UTF-8') . ')</b>' : $html;
}

/**
 * Resolves the financial-sheet S/N for a single order. Returns null when the
 * order is not part of any consolidation (so the label can simply omit it).
 *
 * A handful of orders appear in more than one consolidation over their life.
 * Labels are printed from order lists with no consolidation context, so we
 * default to the order's NEWEST consolidation (highest consolidate_id) — the
 * sheet a user is most likely working from. Callers that DO know the
 * consolidation (e.g. printing labels straight from a consolidation view) can
 * pass $preferred_cid for an exact match.
 *
 * @param  string     $order_prefix
 * @param  string     $order_no
 * @param  int        $preferred_cid Consolidation to use when known (0 = auto)
 * @return array|null ['consolidate_id' => int, 'sn' => int, 'total' => int]
 */
function cdp_getOrderFinancialSerial($order_prefix, $order_no, $preferred_cid = 0)
{
    $key = $order_prefix . $order_no;
    $cid = (int) $preferred_cid;

    // Honour an explicit consolidation only if the order is actually in it.
    if ($cid > 0) {
        $rows = cdp_getConsolidationFinancialRows($cid);
        foreach ($rows as $r) {
            if (($r->order_prefix . $r->order_no) === $key) {
                return [
                    'consolidate_id' => $cid,
                    'sn'             => (int) $r->sn,
                    'total'          => count($rows),
                ];
            }
        }
    }

    $db = new Conexion;
    $db->cdp_query("
        SELECT consolidate_id
        FROM cdb_consolidate_detail
        WHERE order_prefix = :p AND order_no = :n AND consolidate_id IS NOT NULL
        ORDER BY consolidate_id DESC
        LIMIT 1
    ");
    $db->bind(':p', (string) $order_prefix);
    $db->bind(':n', (string) $order_no);
    $det = $db->cdp_registro();

    if (!$det || empty($det->consolidate_id)) {
        return null;
    }

    $cid  = (int) $det->consolidate_id;
    $rows = cdp_getConsolidationFinancialRows($cid);

    foreach ($rows as $r) {
        if (($r->order_prefix . $r->order_no) === $key) {
            return [
                'consolidate_id' => $cid,
                'sn'             => (int) $r->sn,
                'total'          => count($rows),
            ];
        }
    }

    return null;
}


function cdp_getPackagePrintMultiple($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_customers_packages WHERE order_no=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

function cdp_getConsolidatePrintMultiple($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate WHERE c_no=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function cdp_deleteCourier($datos)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_add_order SET                
           
            status_courier ='21', reason_cancel=:reason_cancel        

            where  order_id=:id      
        ");



    $db->bind(':id', $datos['id']);
    // The shipment-list action has no reason field; the pickup cancellation
    // form supplies one. Keep the existing NULL value for the first case
    // without emitting an undefined-key warning into the AJAX response.
    $db->bind(':reason_cancel', $datos['message'] ?? null);

    return $db->cdp_execute();
}

function cdp_deleteFullCourier($datos)
{

    $db = new Conexion;


    $db->cdp_query('DELETE cdb_add_order, cdb_add_order_item, cdb_address_shipments, cdb_courier_track FROM cdb_add_order
        INNER JOIN cdb_add_order_item 
        INNER JOIN cdb_address_shipments
        INNER JOIN cdb_courier_track


        ON cdb_add_order.order_id = cdb_add_order_item.order_id 
        AND cdb_address_shipments.order_id = cdb_add_order.order_id
        AND cdb_courier_track.order_id = cdb_add_order.order_id


        WHERE cdb_add_order.order_id=:id');

    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_deleteFullCourierpackage($datos)
{

    $db = new Conexion;


    $db->cdp_query('DELETE cdb_customers_packages, cdb_customers_packages_detail, cdb_address_shipments, cdb_courier_track FROM cdb_customers_packages
        INNER JOIN cdb_customers_packages_detail 
        INNER JOIN cdb_address_shipments
        INNER JOIN cdb_courier_track


        ON cdb_customers_packages.order_id = cdb_customers_packages_detail.order_id 
        AND cdb_courier_track.order_id = cdb_customers_packages.order_id
        AND cdb_address_shipments.order_id = cdb_customers_packages.order_id

        WHERE cdb_customers_packages.order_id=:id');

    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}

function cdp_deleteConsolidate($datos)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_consolidate SET                
           
            status_courier ='21'          

            where  consolidate_id=:id      
        ");



    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_deleteConsolidatePackages($datos)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_consolidate_packages SET                
           
            status_courier ='21'          

            where  consolidate_id=:id      
        ");



    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_deleteItemConsolidate($datos)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_consolidate_detail WHERE order_id=:id');
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_freeConsolidatedItem($datos) {

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_add_order SET                
           
            is_consolidate ='0'          

            where  order_id=:id      
        ");



    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_updateConsolidateDelete($id)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_add_order SET                
           
            is_consolidate ='0'          

            where  order_id=:id      
        ");



    $db->bind(':id', $id);

    return $db->cdp_execute();
}
function cdp_updateConsolidatePackagesDelete($id)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_customers_packages SET                
           
            is_consolidate ='0'          

            where  order_id=:id      
        ");



    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function cdp_getItemdeleteConsolidate($datos)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate_detail WHERE consolidate_id=:id');

    $db->bind(':id', $datos['id']);

    $db->cdp_execute();

    $data = $db->cdp_registros();

    return $data;
}


function cdp_refuesePickup($datos)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_add_order SET                
           
            status_courier ='12'          

            where  order_id=:id      
        ");



    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_checkDuplicateCourierTrack($tracking, $status)
{
    $db = new Conexion;

    $db->cdp_query("
        SELECT COUNT(*) AS count
        FROM cdb_courier_track
        WHERE order_track = :tracking
        AND status_courier = :status
    ");

    $db->bind(':tracking', $tracking);
    $db->bind(':status', $status);
    $db->cdp_execute();

    $result = $db->cdp_registro();
    $count = $result->count;

    return $count > 0;
}



function cdp_updateStatusCourierMultiple($order_no, $status)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_add_order SET                
           
            status_courier =:status_courier          

            where  order_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':status_courier', $status);

    return $db->cdp_execute();
}

function cdp_updateStatusConsolidateMultiple($order_no, $status)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_consolidate SET                
           
            status_courier =:status_courier          

            where  c_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':status_courier', $status);

    return $db->cdp_execute();
}


function cdp_updateStatusConsolidatePackagesMultiple($order_no, $status)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_consolidate_packages SET                
           
            status_courier =:status_courier          

            where  c_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':status_courier', $status);

    return $db->cdp_execute();
}


/**
 * A customer's parcels move from some statuses to another in one go (account hold / release, payment release).
 * Every moved parcel gets its own tracking-history row, so the timeline is right and the status message goes out
 * (the comms worker reads cdb_courier_track). $only: order ids picked earlier (e.g. inside a transaction); empty = all matching.
 * Returns the moved order ids.
 */
function cdp_senderStatusMove(int $senderId, array $from, int $to, string $comment, int $userId, array $only = [], bool $update = true): array
{
    $from = array_values(array_filter(array_map('intval', $from)));
    if ($senderId <= 0 || !$from) {
        return [];
    }
    $db = new Conexion;
    $sql = 'SELECT order_id, order_prefix, order_no, origin_off FROM cdb_add_order WHERE sender_id = :u AND is_deleted = 0 AND status_courier IN (' . implode(',', $from) . ')';
    if ($only) {
        $sql = 'SELECT order_id, order_prefix, order_no, origin_off FROM cdb_add_order WHERE order_id IN (' . implode(',', array_map('intval', $only)) . ')';
    }
    $db->cdp_query($sql);
    if (!$only) {
        $db->bind(':u', $senderId);
    }
    $rows = $db->cdp_registros() ?: [];
    $moved = [];
    foreach ($rows as $r) {
        if ($update) {
            $u = new Conexion;
            $u->cdp_query('UPDATE cdb_add_order SET status_courier = :s WHERE order_id = :id');
            $u->bind(':s', $to);
            $u->bind(':id', (int) $r->order_id);
            $u->cdp_execute();
        }
        cdp_updateShipTrackingMultiple(($r->order_prefix ?? '') . $r->order_no, $to, $comment, (int) ($r->origin_off ?? 0), $userId);
        $moved[] = (int) $r->order_id;
    }
    return $moved;
}

function cdp_updateShipTrackingMultiple($order_track, $status, $comments, $office, $user)
{

    $db = new Conexion;

    $date = date('Y-m-d');
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $db->cdp_query("
                INSERT INTO cdb_courier_track 
                (
                    order_track,                    
                    comments,
                    t_date,
                    status_courier,
                    office_id,
                    user_id
                    )
                VALUES
                    (
                    :order_track,                    
                    :comments,
                    :t_date,
                    :status_courier,
                    :office,                   
                    :user_id
                    )
            ");



    $db->bind(':order_track',  $order_track);
    $db->bind(':comments', $comments);
    $db->bind(':t_date',  trim($date));
    $db->bind(':status_courier', $status);
    $db->bind(':office', $office);
    $db->bind(':user_id',  $user);

    return $db->cdp_execute();
}

function cdp_updateConsolidateTrackingMultiple($order_track, $status, $comments, $office, $user)
{

    $db = new Conexion;

    $date = date('Y-m-d');
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $db->cdp_query("
                INSERT INTO cdb_courier_track 
                (
                    order_track,                    
                    comments,
                    t_date,
                    status_courier,
                    office_id,
                    user_id
                    )
                VALUES
                    (
                    :order_track,                    
                    :comments,
                    :t_date,
                    :status_courier,
                    :office,                   
                    :user_id
                    )
            ");



    $db->bind(':order_track',  $order_track);
    $db->bind(':comments', $comments);
    $db->bind(':t_date',  trim($date));
    $db->bind(':status_courier', $status);
    $db->bind(':office', $office);
    $db->bind(':user_id',  $user);

    $db->cdp_execute();
}



function cdp_getCourierMultiple($order_no)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_no=:order_no');

    $db->bind(':order_no', $order_no);

    $db->cdp_execute();

    $data = $db->cdp_registro();


    return $data;
}

function cdp_getConsolidateMultiple($order_no)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate WHERE c_no=:order_no');

    $db->bind(':order_no', $order_no);

    $db->cdp_execute();

    $data = $db->cdp_registro();


    return $data;
}

function cdp_getConsolidatePackagesMultiple($order_no) {
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_consolidate_packages WHERE c_no=:order_no');
    $db->bind(':order_no', $order_no);
    $db->cdp_execute();

    return $db->cdp_registro();
}


function cdp_insertCharges($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_charges_order
        (
            order_id,
            charge_date,
            total,
            payment_type,
            user_id,
            note
        )

        VALUES (
            :order_id,
            :charge_date,
            :total,
            :payment_type,
            :user_id,
            :notes
            
        )');


    $db->bind(':order_id', $datos['order_id']);
    $db->bind(':charge_date',  date("Y-m-d H:i:s"));
    $db->bind(':total', $datos['total']);
    $db->bind(':payment_type', $datos['payment_type']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':user_id',  $datos['user']);



    return $db->cdp_execute();
}

function cdp_deleteCharge($datos)
{

    $db = new Conexion;

    $db->cdp_query("DELETE FROM  cdb_charges_order   where  id_charge=:id      
        ");



    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_updateCharges($datos)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_charges_order SET                
           
            total =:total,         
            payment_type =:payment_type,         
            note =:notes      

            where  id_charge=:id      
        ");


    $db->bind(':total', $datos['total']);
    $db->bind(':payment_type', $datos['payment_type']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':id', $datos['charge_id']);


    return $db->cdp_execute();
}


function cdp_getChargePrint($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_charges_order WHERE id_charge=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_getUsersAdminEmployees()
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_users WHERE (userlevel=2 or userlevel=9)');

    $db->cdp_execute();

    $data = $db->cdp_registros();

    return $data;
}



function cdp_insertNotificationsUsers($notification_id, $user)
{
    $db = new Conexion;

    $db->cdp_query("
            INSERT INTO cdb_notifications_users 
            (
                user_id,
                notification_id                   
            )
            VALUES
                (
                :user_id,                    
                :notification_id                                      
                )
        ");



    $db->bind(':notification_id',  $notification_id);
    $db->bind(':user_id', $user);

    return $db->cdp_execute();
}



function cdp_updateNotificationRead($user, $notification_id)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_notifications_users SET                
           
            notification_read ='1'                    
            where  notification_id=:notification_id 
            and user_id = :user_id  
        ");


    $db->bind(':user_id', $user);
    $db->bind(':notification_id', $notification_id);


    return $db->cdp_execute();
}



function cdp_updateNotificationStatus($user, $notification_id)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_notifications_users SET                
           
            notification_status ='1'                    
            where  notification_id=:notification_id 
            and user_id = :user_id  
        ");


    $db->bind(':user_id', $user);
    $db->bind(':notification_id', $notification_id);


    return $db->cdp_execute();
}



function cdp_updateNotificatonsRea($user, $isAdmin = false)
{
    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_notifications_users SET notification_read = '1' WHERE user_id = :user_id");
    $db->bind(':user_id', (int)$user);
    $ok = $db->cdp_execute();

    if (!$ok) {
        return false;
    }

    if ($isAdmin) {
        // Also mark admin-visible system notifications as read.
        $db->cdp_query("
            UPDATE cdb_notifications_users nu
            INNER JOIN cdb_notifications n ON n.notification_id = nu.notification_id
            SET nu.notification_read = '1'
            WHERE nu.user_id = :user_id
              AND (n.user_id IS NULL OR n.user_id = 0)
        ");
        $db->bind(':user_id', (int)$user);
        if (!$db->cdp_execute()) {
            return false;
        }
    }

    return true;
}



/**
 * Store captured/uploaded shipment video clips into order_files/ and record
 * them in cdb_order_files (shared by courier add + edit).
 *
 * Clips are kept small on the client (~2–5 MB via bitrate + duration caps); a
 * hard 6 MB server ceiling and a video-only allow-list guard the endpoint.
 *
 * @param array  $filesVideo  the $_FILES['filesVideo'] structure (multi-file)
 * @param int    $order_id    shipment / package id
 * @param string $order_track order tracking prefix used in the stored filename
 * @param bool   $isCustomerPackage  true → record in the customer-packages files
 *                                    table; false (default) → shipment files
 * @return int   number of clips saved
 */
/**
 * Air/Sea shipment segregation. A shipment's mode lives in
 * cdb_add_order.order_item_category, which points at cdb_category
 * ("Air Freight" / "Ocean Freight"). Air = any category whose name mentions
 * air/aéreo; Sea = everything else. Returns the matching category id list.
 *
 * @param string $mode 'air' or 'sea'
 * @return int[] category ids (empty array = don't filter)
 */
function cdp_shipCategoryIds($mode)
{
    static $cache = null;
    if ($cache === null) {
        $cache = array('air' => array(), 'sea' => array());
        $db = new Conexion;
        $db->cdp_query("SELECT id, name_item FROM cdb_category");
        $db->cdp_execute();
        foreach ((array) $db->cdp_registros() as $r) {
            $n = mb_strtolower((string) $r->name_item, 'UTF-8');
            $isAir = (strpos($n, 'air') !== false || strpos($n, 'aereo') !== false || strpos($n, 'aéreo') !== false);
            $cache[$isAir ? 'air' : 'sea'][] = (int) $r->id;
        }
    }
    $mode = ($mode === 'air') ? 'air' : 'sea';
    return $cache[$mode];
}

/**
 * Every shipment carries a real shipment type (cdb_category). A valid type is kept as it was created
 * (sea stays sea, air stays air); a missing or unknown one becomes the default for that record:
 * air for courier shipments (cdb_add_order), sea for customer packages (cdb_customers_packages).
 */
function cdp_shipTypeEnforce($categoryId, $default = 'air')
{
    static $valid = null;
    if ($valid === null) {
        $valid = array();
        $db = new Conexion;
        $db->cdp_query("SELECT id FROM cdb_category");
        $db->cdp_execute();
        foreach ((array) $db->cdp_registros() as $r) $valid[(int) $r->id] = true;
    }
    $id = (int) $categoryId;
    if ($id > 0 && isset($valid[$id])) return $id;
    $ids = cdp_shipCategoryIds($default === 'sea' ? 'sea' : 'air');
    $want = $default === 'sea' ? 27 : 26;
    return in_array($want, $ids, true) ? $want : (int) ($ids[0] ?? $want);
}

/** On an edit: a missing or unknown type keeps the shipment's saved type (an edit never turns sea into air). */
function cdp_shipTypeKeep($categoryId, $table, $orderId, $default = 'air')
{
    $id = (int) $categoryId;
    if ($id > 0 && cdp_shipTypeEnforce($id, $default) === $id) return $id;
    $table = $table === 'cdb_customers_packages' ? 'cdb_customers_packages' : 'cdb_add_order';
    $db = new Conexion;
    $db->cdp_query("SELECT order_item_category FROM $table WHERE order_id = :id");
    $db->bind(':id', (int) $orderId);
    $db->cdp_execute();
    $row = $db->cdp_registro();
    return cdp_shipTypeEnforce($row ? $row->order_item_category : 0, $default);
}

/**
 * One rule for every page: a shipment is sea freight only when its category is a sea one
 * (Ocean / Sea / Maritime freight). Everything else, including no category, is air.
 */
function cdp_isSeaCategory($categoryId)
{
    static $sea = null;
    if ($sea === null) {
        $sea = array(27 => true);
        $db = new Conexion;
        $db->cdp_query("SELECT id, name_item FROM cdb_category");
        $db->cdp_execute();
        foreach ((array) $db->cdp_registros() as $r) {
            if (preg_match('/ocean|sea|marit|mar[ií]tim|barco/i', (string) $r->name_item)) $sea[(int) $r->id] = true;
        }
    }
    return isset($sea[(int) $categoryId]);
}

/**
 * SQL fragment (incl. leading AND) restricting a query to air or sea shipments
 * on cdb_add_order alias $alias. Empty string when $mode isn't air/sea.
 */
function cdp_shipModeWhere($mode, $alias = 'a')
{
    $mode = strtolower(trim((string) $mode));
    if ($mode !== 'air' && $mode !== 'sea') {
        return '';
    }
    $ids = cdp_shipCategoryIds($mode);
    if (!$ids) {
        return '';
    }
    return ' AND ' . $alias . '.order_item_category IN (' . implode(',', array_map('intval', $ids)) . ') ';
}

/* =========================================================================
 * CONSOLIDATION INHERITANCE — status and ETA
 *
 * A shipment/package stops carrying its own status and its own ETA the moment
 * it joins a consolidation: the consolidation travels as one unit, so every
 * member reports the consolidation's status and the consolidation's ETA.
 *
 * These helpers are the ONLY place that rule lives. Every list, view, print,
 * report, export and notification that shows a member's status or ETA goes
 * through them, so the answer is the same everywhere.
 *
 * The ETA is inherited for as long as the package belongs to a consolidation,
 * with no exceptions.
 *
 * The STATUS has one carve-out: once a package has arrived and is handled
 * individually again — Delivered, Picked Up, Not Picked Up, Cancelled, Returned
 * to Vendor, Ready for PickUp, Auction — it reports its own status again, so a
 * delivered package never reads "In Transit" just because its consolidation
 * does. See cdp_statusLeavesConsolidation(). Membership itself (the
 * "Consolidated" badge, the consolidation code) is reported either way.
 *
 * Membership is NOT read from cdb_add_order.is_consolidate /
 * cdb_customers_packages.is_consolidate — that flag drifts (shipments flagged
 * with no detail row, and detail rows whose shipment is still unflagged).
 * The truth is a row in the detail table pointing at a consolidation that
 * still exists; the newest such row wins, because a shipment can be pulled out
 * of one consolidation and put into another.
 * ========================================================================= */

/**
 * Shared per-request cache for consolidation lookups.
 * Returned by reference so the prefetch and the single-row lookup fill and read
 * the same store.
 *
 * @return array ['s' => [order_no => object|null], 'p' => [...]]
 */
function &cdp_consolidationCache()
{
    static $cache = array('s' => array(), 'p' => array());
    return $cache;
}

/** Table names for the shipment family (false) or the package family (true). */
function cdp_consolidationTables($isPackage = false)
{
    return $isPackage
        ? array('detail' => 'cdb_consolidate_packages_detail', 'parent' => 'cdb_consolidate_packages')
        : array('detail' => 'cdb_consolidate_detail',          'parent' => 'cdb_consolidate');
}

/**
 * Does the consolidation table carry its own estimated_eta column yet?
 *
 * The consolidation ETA used to be squeezed into cdb_package_tracking_number
 * keyed by consolidate_id, which collides with shipment order_ids. It now lives
 * on the consolidation itself (sql/consolidation_status_eta.sql). This check
 * keeps the code running on a database where that migration has not been
 * applied — it just falls back to the delivery-time label there.
 */
function cdp_consolidationHasEtaColumn($isPackage = false)
{
    static $has = array();
    $tables = cdp_consolidationTables($isPackage);
    $t = $tables['parent'];
    if (!isset($has[$t])) {
        $db = new Conexion;
        $db->cdp_query("SHOW COLUMNS FROM $t LIKE 'estimated_eta'");
        $has[$t] = (bool) $db->cdp_registro();
    }
    return $has[$t];
}

/** Same check for the per-package ETA column on cdb_customers_packages. */
function cdp_packagesHaveEtaColumn()
{
    static $has = null;
    if ($has === null) {
        $db = new Conexion;
        $db->cdp_query("SHOW COLUMNS FROM cdb_customers_packages LIKE 'estimated_eta'");
        $has = (bool) $db->cdp_registro();
    }
    return $has;
}

/**
 * Warm the cache for a whole page of rows in one query, so rendering a list
 * costs one lookup instead of three per row.
 *
 * @param array $order_nos tracking numbers (order_no) about to be rendered
 * @param bool  $isPackage
 */
function cdp_prefetchConsolidations(array $order_nos, $isPackage = false)
{
    $cache  = &cdp_consolidationCache();
    $bucket = $isPackage ? 'p' : 's';

    $want = array();
    foreach ($order_nos as $no) {
        $no = trim((string) $no);
        if ($no !== '' && !array_key_exists($no, $cache[$bucket])) {
            $want[$no] = true;
        }
    }
    if (!$want) {
        return;
    }

    $tables = cdp_consolidationTables($isPackage);

    // Before sql/consolidation_status_eta.sql is applied there is no column to
    // read, so fall back to where the ETA used to live: cdb_package_tracking_number
    // keyed by consolidate_id. That key is shared with cdb_add_order.order_id and
    // is why the column exists — but reading it is exactly what the old code did,
    // so the fallback is never worse than the previous behaviour.
    if (cdp_consolidationHasEtaColumn($isPackage)) {
        $etaCol  = 'c.estimated_eta';
        $etaJoin = '';
    } else {
        $etaCol  = 'ptn_eta.estimated_eta';
        $etaJoin = 'LEFT JOIN cdb_package_tracking_number ptn_eta ON ptn_eta.order_id = c.consolidate_id';
    }

    $list  = array_keys($want);
    $marks = implode(',', array_fill(0, count($list), '?'));

    $db = new Conexion;
    // Newest membership row per tracking number: walk the rows oldest-first and
    // let later ones overwrite earlier ones.
    $db->cdp_query("SELECT d.order_no, d.detail_id, c.consolidate_id, c.c_prefix, c.c_no,
                           c.status_courier, c.order_deli_time, $etaCol AS estimated_eta
                    FROM {$tables['detail']} d
                    INNER JOIN {$tables['parent']} c ON c.consolidate_id = d.consolidate_id
                    $etaJoin
                    WHERE d.order_no IN ($marks)
                    ORDER BY d.detail_id ASC");
    foreach ($list as $i => $no) {
        $db->bind($i + 1, $no);
    }
    $rows = $db->cdp_registros();

    foreach ($list as $no) {
        $cache[$bucket][$no] = null;
    }
    foreach ($rows as $r) {
        $r->code = trim((string) $r->c_prefix . (string) $r->c_no);
        $cache[$bucket][trim((string) $r->order_no)] = $r;
    }
}

/**
 * The consolidation a shipment/package currently sits in, or null.
 *
 * @param string $order_no  tracking number (cdb_add_order/cdb_customers_packages.order_no)
 * @param bool   $isPackage true = cdb_customers_packages family
 * @return object|null {consolidate_id,c_prefix,c_no,code,status_courier,order_deli_time,estimated_eta}
 */
function cdp_getConsolidationOf($order_no, $isPackage = false)
{
    $order_no = trim((string) $order_no);
    if ($order_no === '') {
        return null;
    }

    $cache  = &cdp_consolidationCache();
    $bucket = $isPackage ? 'p' : 's';
    if (array_key_exists($order_no, $cache[$bucket])) {
        return $cache[$bucket][$order_no];
    }

    cdp_prefetchConsolidations(array($order_no), $isPackage);
    return isset($cache[$bucket][$order_no]) ? $cache[$bucket][$order_no] : null;
}

/**
 * Statuses that hand a package back to individual handling: it has arrived and
 * is no longer travelling with its consolidation, so it keeps its OWN status
 * and its own ETA even though the membership row is still there.
 *
 * This is the same set helpers/whatsapp.php uses to decide who still receives
 * consolidation alerts (8, 15, 16, 21, 27, 32), plus Auction (35), the end of
 * the pickup-aging ladder.
 *
 * Pending Collection (1) is deliberately NOT in the list: it is both a
 * pre-consolidation state and the second rung of the aging ladder, and only the
 * aging ledger tells the two apart.
 *
 * @param int    $status_id  the row's own status
 * @param string $order_no   needed only to disambiguate Pending Collection
 * @param bool   $isPackage
 */
function cdp_statusLeavesConsolidation($status_id, $order_no = '', $isPackage = false)
{
    $status_id = (int) $status_id;
    if (in_array($status_id, array(8, 15, 16, 21, 27, 32, 35), true)) {
        return true;
    }

    // Pending Collection reached through the aging ladder (which only shipments
    // have) means the package is already sitting in Accra waiting for its owner.
    if ($status_id === 1 && !$isPackage && trim((string) $order_no) !== '') {
        static $aged = array();
        $key = trim((string) $order_no);
        if (!array_key_exists($key, $aged)) {
            $db = new Conexion;
            $db->cdp_query('SELECT 1 AS x FROM cdb_package_pickup_aging
                            WHERE RIGHT(order_track, CHAR_LENGTH(:no)) = :no2 LIMIT 1');
            $db->bind(':no', $key);
            $db->bind(':no2', $key);
            $aged[$key] = (bool) $db->cdp_registro();
        }
        return $aged[$key];
    }

    return false;
}

/** cdb_styles row for a status id, cached per request. */
function cdp_getStyleById($status_id)
{
    static $styles = array();
    $status_id = (int) $status_id;
    if ($status_id <= 0) {
        return null;
    }
    if (!array_key_exists($status_id, $styles)) {
        $db = new Conexion;
        $db->cdp_query('SELECT id, mod_style, color, status_type FROM cdb_styles WHERE id = :id LIMIT 1');
        $db->bind(':id', $status_id);
        $row = $db->cdp_registro();
        $styles[$status_id] = $row ? $row : null;
    }
    return $styles[$status_id];
}

/**
 * The status a shipment/package should be SHOWN as: the consolidation's while
 * it is in one, its own otherwise.
 *
 * @param string   $order_no
 * @param int      $status_courier the row's own cdb_styles id
 * @param int|null $is_consolidate kept so call sites stay readable; NOT trusted
 * @param bool     $isPackage
 * @return object {status_id,mod_style,color,in_consolidation,consolidate_id,consolidate_code}
 */
function cdp_getEffectiveStatus($order_no, $status_courier, $is_consolidate = null, $isPackage = false)
{
    $out = (object) array(
        'status_id'        => (int) $status_courier,
        'mod_style'        => '',
        'color'            => '#f2b21b',
        'in_consolidation' => false,
        'inherits'         => false,
        'consolidate_id'   => 0,
        'consolidate_code' => '',
    );

    $con = cdp_getConsolidationOf($order_no, $isPackage);
    if ($con) {
        // Membership is a fact regardless of whether the status is inherited —
        // the "Consolidated" badge and the consolidation code hang off this.
        $out->in_consolidation = true;
        $out->consolidate_id   = (int) $con->consolidate_id;
        $out->consolidate_code = (string) $con->code;
        $out->inherits         = !cdp_statusLeavesConsolidation($status_courier, $order_no, $isPackage);

        // Only take the consolidation's status when the package is still
        // travelling with it AND that status resolves to a real style: a
        // consolidation carrying a blank or deleted status must not wipe the
        // member's label off the screen.
        $conStyle = $out->inherits ? cdp_getStyleById($con->status_courier) : null;
        if ($conStyle) {
            $out->status_id = (int) $con->status_courier;
            $out->mod_style = (string) $conStyle->mod_style;
            $out->color     = !empty($conStyle->color) ? (string) $conStyle->color : '#f2b21b';
            return $out;
        }
    }

    $own = cdp_getStyleById($status_courier);
    if ($own) {
        $out->mod_style = (string) $own->mod_style;
        $out->color     = !empty($own->color) ? (string) $own->color : '#f2b21b';
    }
    return $out;
}

/**
 * SQL expression for the EFFECTIVE status of a shipment/package row, for use in
 * WHERE clauses so that filtering by status agrees with what the list shows.
 *
 * @param string $alias     table alias of cdb_add_order / cdb_customers_packages
 * @param bool   $isPackage
 * @return string
 */
function cdp_effectiveStatusSql($alias = 'a', $isPackage = false)
{
    $t = cdp_consolidationTables($isPackage);
    // Mirrors cdp_getEffectiveStatus(), including the hand-over carve-out: a row
    // that has arrived (Delivered / Picked Up / Not Picked Up / Cancelled /
    // Returned to Vendor / Ready for PickUp / Auction) keeps its own status.
    $left = implode(',', array(8, 15, 16, 21, 27, 32, 35));
    return "COALESCE((SELECT c_eff.status_courier
                        FROM {$t['detail']} d_eff
                  INNER JOIN {$t['parent']} c_eff ON c_eff.consolidate_id = d_eff.consolidate_id
                       WHERE d_eff.order_no = $alias.order_no
                         AND $alias.status_courier NOT IN ($left)
                    ORDER BY d_eff.detail_id DESC LIMIT 1), $alias.status_courier)";
}

/** The consolidation's own ETA: its entered date, else its delivery-time label. */
function cdp_getConsolidationEta($con)
{
    if (!$con) {
        return 'N/A';
    }
    return cdp_etaOrDelivery(
        isset($con->estimated_eta) ? $con->estimated_eta : null,
        isset($con->order_deli_time) ? $con->order_deli_time : null
    );
}

/** ETA stored against a consolidation id, resolved from scratch. */
function cdp_getConsolidationEtaById($consolidate_id, $isPackage = false)
{
    $consolidate_id = (int) $consolidate_id;
    if ($consolidate_id <= 0) {
        return 'N/A';
    }
    $tables = cdp_consolidationTables($isPackage);
    $db = new Conexion;

    if (cdp_consolidationHasEtaColumn($isPackage)) {
        $db->cdp_query("SELECT order_deli_time, estimated_eta FROM {$tables['parent']}
                        WHERE consolidate_id = :cid LIMIT 1");
    } else {
        // Pre-migration fallback — see cdp_prefetchConsolidations().
        $db->cdp_query("SELECT c.order_deli_time, ptn_eta.estimated_eta
                        FROM {$tables['parent']} c
                        LEFT JOIN cdb_package_tracking_number ptn_eta ON ptn_eta.order_id = c.consolidate_id
                        WHERE c.consolidate_id = :cid LIMIT 1");
    }
    $db->bind(':cid', $consolidate_id);
    return cdp_getConsolidationEta($db->cdp_registro());
}

/**
 * The raw ETA stored on a consolidation (no delivery-time fallback), for
 * prefilling the edit form. Empty string when unset or not yet migrated.
 */
function cdp_getConsolidationEtaRaw($consolidate_id, $isPackage = false)
{
    $consolidate_id = (int) $consolidate_id;
    if ($consolidate_id <= 0) {
        return '';
    }
    $tables = cdp_consolidationTables($isPackage);
    $db = new Conexion;

    if (cdp_consolidationHasEtaColumn($isPackage)) {
        $db->cdp_query("SELECT estimated_eta FROM {$tables['parent']} WHERE consolidate_id = :cid LIMIT 1");
    } else {
        // Pre-migration fallback — see cdp_prefetchConsolidations().
        $db->cdp_query('SELECT estimated_eta FROM cdb_package_tracking_number WHERE order_id = :cid LIMIT 1');
    }
    $db->bind(':cid', $consolidate_id);
    $row = $db->cdp_registro();
    return ($row && $row->estimated_eta !== null) ? (string) $row->estimated_eta : '';
}

/**
 * Store a consolidation's ETA on the consolidation itself.
 *
 * It used to go into cdb_package_tracking_number keyed by consolidate_id, which
 * collides with cdb_add_order.order_id — see sql/consolidation_status_eta.sql.
 * No-ops on a database where that migration has not been applied.
 */
function cdp_setConsolidationEta($consolidate_id, $estimated_eta, $isPackage = false)
{
    $consolidate_id = (int) $consolidate_id;
    if ($consolidate_id <= 0) {
        return false;
    }
    $eta = trim((string) $estimated_eta);

    // Pre-migration fallback: keep writing where the ETA used to go, so saving a
    // consolidation still behaves as it did before. It shares a key with
    // cdb_add_order.order_id — that collision is what the migration removes.
    if (!cdp_consolidationHasEtaColumn($isPackage)) {
        return cdp_updatePackageTracking($consolidate_id, (int) ($_SESSION['userid'] ?? 0), '', $eta);
    }

    $tables = cdp_consolidationTables($isPackage);
    $db = new Conexion;
    $db->cdp_query("UPDATE {$tables['parent']} SET estimated_eta = :eta WHERE consolidate_id = :cid");
    $db->bind(':eta', $eta === '' ? null : $eta);
    $db->bind(':cid', $consolidate_id);
    return $db->cdp_execute();
}

/**
 * Store a package's own ETA on the package row (cdb_customers_packages), which
 * is where it belongs — the shared cdb_package_tracking_number is keyed by an
 * order_id that packages and shipments both claim.
 * No-ops until sql/consolidation_status_eta.sql has been applied.
 */
function cdp_setPackageEta($order_id, $estimated_eta)
{
    $order_id = (int) $order_id;
    if ($order_id <= 0) {
        return false;
    }
    $eta = trim((string) $estimated_eta);

    // Pre-migration fallback — see cdp_setConsolidationEta().
    if (!cdp_packagesHaveEtaColumn()) {
        return cdp_updatePackageTracking($order_id, (int) ($_SESSION['userid'] ?? 0), '', $eta);
    }

    $db = new Conexion;
    $db->cdp_query('UPDATE cdb_customers_packages SET estimated_eta = :eta WHERE order_id = :id');
    $db->bind(':eta', $eta === '' ? null : $eta);
    $db->bind(':id', $order_id);
    return $db->cdp_execute();
}

/** A package's raw stored ETA (no fallback), for prefilling the edit form. */
function cdp_getPackageEtaRaw($order_id)
{
    $order_id = (int) $order_id;
    if ($order_id <= 0) {
        return '';
    }
    $db = new Conexion;
    if (!cdp_packagesHaveEtaColumn()) {
        // Pre-migration fallback — see cdp_prefetchConsolidations().
        $db->cdp_query('SELECT estimated_eta FROM cdb_package_tracking_number WHERE order_id = :id LIMIT 1');
        $db->bind(':id', $order_id);
        $row = $db->cdp_registro();
        return ($row && $row->estimated_eta !== null) ? (string) $row->estimated_eta : '';
    }
    $db->cdp_query('SELECT estimated_eta FROM cdb_customers_packages WHERE order_id = :id LIMIT 1');
    $db->bind(':id', $order_id);
    $row = $db->cdp_registro();
    return ($row && $row->estimated_eta !== null) ? (string) $row->estimated_eta : '';
}

/** A shipment's/package's own ETA, ignoring any consolidation. */
function cdp_getOwnEta($order_id, $order_deli_time = null, $isPackage = false)
{
    $order_id = (int) $order_id;
    $eta = null;

    if ($isPackage) {
        if ($order_id > 0) {
            $raw = cdp_getPackageEtaRaw($order_id);
            $eta = $raw !== '' ? $raw : null;
        }
    } elseif ($order_id > 0) {
        $row = cdp_getPackageTracking($order_id);
        $eta = $row ? $row->estimated_eta : null;
    }

    return cdp_etaOrDelivery($eta, $order_deli_time);
}

/**
 * Effective ETA with NO delivery-time fallback: the explicitly-entered date and
 * nothing else. Notifications use this so a customer is never told "Sea 4 - 6
 * weeks" as if it were a date.
 *
 * @return string  the date, or '' when none was entered
 */
function cdp_getEffectiveEtaRaw($order_id, $order_no, $isPackage = false)
{
    $con = cdp_getConsolidationOf($order_no, $isPackage);
    if ($con) {
        return cdp_getConsolidationEtaRaw($con->consolidate_id, $isPackage);
    }
    if ($isPackage) {
        return cdp_getPackageEtaRaw($order_id);
    }
    $row = cdp_getPackageTracking((int) $order_id);
    return ($row && !empty($row->estimated_eta)) ? (string) $row->estimated_eta : '';
}

/**
 * The ETA a shipment/package should be SHOWN as: the consolidation's while it
 * is in one, its own otherwise.
 *
 * A shipment's own ETA lives in cdb_package_tracking_number (alongside its
 * carrier tracking number); a package's own ETA lives on the package row. Both
 * fall back to the delivery-time label, then to 'N/A'.
 *
 * Unlike the status, the ETA is inherited for as long as the package belongs to
 * a consolidation — there is no hand-over carve-out here. The ETA describes the
 * journey the package actually took, and it took the consolidation's; its own
 * order_deli_time is frequently the wrong mode outright (an Air 3 - 5 Days
 * shipment that in fact sailed inside a Sea 4 - 6 weeks consolidation). The
 * status carve-out exists because a delivered package must not read "In
 * Transit"; that reasoning does not transfer to an arrival estimate.
 *
 * @param int      $order_id
 * @param string   $order_no
 * @param int|null $order_deli_time the row's own order_deli_time id
 * @param int|null $is_consolidate  kept so call sites stay readable; NOT trusted
 * @param bool     $isPackage
 * @return string
 */
function cdp_getEffectiveEta($order_id, $order_no, $order_deli_time = null, $is_consolidate = null, $isPackage = false)
{
    $con = cdp_getConsolidationOf($order_no, $isPackage);
    if ($con) {
        return cdp_getConsolidationEta($con);
    }
    return cdp_getOwnEta($order_id, $order_deli_time, $isPackage);
}
/**
 * Effective tracking status for a shipment — kept as the name the public
 * tracking pages already call. Thin wrapper over cdp_getEffectiveStatus().
 *
 * @param string $order_no       cdb_add_order.order_no / cdb_customers_packages.order_no
 * @param int    $status_courier the shipment's own cdb_styles id
 * @param int    $is_consolidate legacy flag; membership is resolved from the detail table
 * @param bool   $isPackage      true for cdb_customers_packages, false for cdb_add_order
 * @return object {status_id,mod_style,color,in_consolidation,consolidate_id,consolidate_code}
 */
function cdp_getEffectiveTrackStatus($order_no, $status_courier, $is_consolidate, $isPackage = false)
{
    return cdp_getEffectiveStatus($order_no, $status_courier, $is_consolidate, $isPackage);
}

/**
 * The company's US origin office (packages are received in the US before being
 * consolidated and shipped to Ghana). Used to anchor the tracking map's origin.
 * Falls back to a plain "United States" locator when the branch data is thin.
 *
 * @return object {label,geo,city,country}
 */
function cdp_getUsOriginOffice()
{
    $db = new Conexion;
    $db->cdp_query("SELECT name_branch, branch_address, branch_city FROM cdb_branchoffices ORDER BY id ASC LIMIT 1");
    $db->cdp_execute();
    $b = $db->cdp_registro();

    $default = (object) ['label' => 'US Warehouse', 'geo' => 'United States', 'city' => 'United States', 'country' => 'United States'];
    if (!$b) {
        return $default;
    }

    // branch_city is free-text and often carries a trailing ", <zip/junk>".
    $cityPart = trim(explode(',', (string) $b->branch_city)[0]);
    $cityClean = trim(preg_replace('/[^\p{L}\s]/u', '', $cityPart));
    $geoBase = $cityClean !== '' ? $cityClean : trim((string) $b->branch_address);
    $geo = $geoBase !== '' ? ($geoBase . ', United States') : 'United States';

    $label = trim((string) $b->name_branch);
    if ($cityClean !== '') {
        $label = ($label !== '' ? $label : 'US Warehouse') . ' · ' . $cityClean;
    } elseif ($label === '') {
        $label = 'US Warehouse';
    }

    return (object) [
        'label'   => $label,
        'geo'     => $geo,
        'city'    => $cityClean !== '' ? $cityClean : 'United States',
        'country' => 'United States',
    ];
}

function cdp_saveShipmentVideos($filesVideo, $order_id, $order_track, $isCustomerPackage = false)
{
    if (!is_array($filesVideo) || empty($filesVideo['name']) || !is_array($filesVideo['name'])) {
        return 0;
    }

    $maxBytes  = 6 * 1024 * 1024; // hard server cap (client targets 2–5 MB)
    $allowed   = array('webm', 'mp4', 'm4v', 'mov', 'ogg', 'ogv', '3gp', '3gpp', 'mkv', 'avi');
    $target_dir = __DIR__ . '/../order_files/';
    $saved     = 0;

    foreach ($filesVideo['name'] as $key => $origName) {
        $tmp  = $filesVideo['tmp_name'][$key] ?? '';
        $size = (int) ($filesVideo['size'][$key] ?? 0);
        $err  = (int) ($filesVideo['error'][$key] ?? UPLOAD_ERR_NO_FILE);

        if ($tmp === '' || $err !== UPLOAD_ERR_OK || $size <= 0 || $size > $maxBytes) {
            continue;
        }

        $ext = strtolower(pathinfo((string) $origName, PATHINFO_EXTENSION));
        if ($ext === '' || !in_array($ext, $allowed, true)) {
            continue;
        }
        // Confirm it really is a video (not a renamed file).
        $mime = function_exists('mime_content_type') ? @mime_content_type($tmp) : '';
        if ($mime !== '' && strpos((string) $mime, 'video/') !== 0) {
            continue;
        }

        $safeBase   = preg_replace('/[^A-Za-z0-9._-]/', '_', basename((string) $origName));
        $video_name = $order_track . date('Y-m-d') . '_' . uniqid('vid_') . '_' . $safeBase;
        $target_fs  = $target_dir . $video_name;

        if (@move_uploaded_file($tmp, $target_fs)) {
            if ($isCustomerPackage) {
                cdp_insertCustomerPackagesFiles($order_id, 'order_files/' . $video_name, $video_name, date('Y-m-d H:i:s'), $ext);
            } else {
                cdp_insertOrdersFiles($order_id, 'order_files/' . $video_name, $video_name, date('Y-m-d H:i:s'), '0', $ext);
            }
            $saved++;
        }
    }

    return $saved;
}

function cdp_insertOrdersFiles($order_id, $target_file, $image_name, $date, $is_consolidate, $imageFileType)
{

    $db = new Conexion;

    $db->cdp_query("
            INSERT INTO cdb_order_files 
            (
                url,
                order_id,
                date_file,
                name,
                is_consolidate,
                file_type                   
            )
            VALUES
                (
                :url,
                :order_id,
                :date_file,
                :name,
                :is_consolidate,
                :file_type                                     
                )
        ");



    $db->bind(':order_id',  $order_id);
    $db->bind(':url', $target_file);
    $db->bind(':name', $image_name);
    $db->bind(':is_consolidate', $is_consolidate);
    $db->bind(':date_file', $date);
    $db->bind(':file_type', $imageFileType);

    return $db->cdp_execute();
}


function cdp_getCourierTrack($order_track)
{

    $db = new Conexion;


    $db->cdp_query("SELECT  a.photo_delivered, a.volumetric_percentage,  a.order_datetime, a.order_deli_time, a.status_invoice,  a.is_consolidate, a.is_pickup,  a.total_order, a.order_id, a.order_prefix, a.order_no, a.order_date, a.sender_id, a.receiver_id, a.recipient_type, a.order_courier, a.order_pay_mode, a.status_courier, a.driver_id, a.order_service_options,  b.mod_style, b.color FROM
             cdb_add_order as a
             INNER JOIN cdb_styles as b ON a.status_courier = b.id
             
             WHERE CONCAT(a.order_prefix,a.order_no)=:order_track
             
             ");

    $db->bind(':order_track', $order_track);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}




function cdp_updateDriverCourier($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_add_order SET    
                     
            driver_id =:driver_id              

            where  order_id=:id_shipment     
        ');


    $db->bind(':id_shipment', $datos['id_shipment']);
    $db->bind(':driver_id', $datos['driver_id']);

    return $db->cdp_execute();
}



function cdp_updateDriverConsolidate($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_consolidate SET    
                     
            driver_id =:driver_id              

            where  consolidate_id=:id_shipment     
        ');


    $db->bind(':id_shipment', $datos['id_shipment']);
    $db->bind(':driver_id', $datos['driver_id']);

    return $db->cdp_execute();
}



function cdp_updateDriverConsolidatePackages($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_consolidate_packages SET    
                     
            driver_id =:driver_id              

            where  consolidate_id=:id_shipment     
        ');


    $db->bind(':id_shipment', $datos['id_shipment']);
    $db->bind(':driver_id', $datos['driver_id']);

    return $db->cdp_execute();
}






// ===========================================================
// PRE ALERTS ADD
// ===========================================================

function cdp_insertPreAlert($datos)
{


    $db = new Conexion;

    $db->cdp_query("
            INSERT INTO cdb_pre_alert 
            (
                tracking,
                provider_shop,
                courier_com,
                customer_id,
                purchase_price,
                package_description,                 
                estimated_date,
                prealert_date,
                url_invoice                    
                )
            VALUES
                (
                :tracking,
                :provider_shop,
                :courier_com,
                :customer_id,
                :purchase_price,
                :package_description,                 
                :estimated_date,
                :prealert_date,
                :url_invoice
                )
        ");


    $db->bind(':tracking', $datos["tracking_prealert"]);
    $db->bind(':provider_shop', $datos["provider_prealert"]);
    $db->bind(':courier_com', $datos["courier_prealert"]);
    $db->bind(':customer_id',  $datos['customer_id']);
    $db->bind(':purchase_price', $datos["price_prealert"]);
    $db->bind(':package_description', $datos["description_prealert"]);
    $db->bind(':estimated_date', $datos['estimated_date']);
    $db->bind(':prealert_date',  $datos['prealert_date']);
    $db->bind(':url_invoice',  $datos['file_invoice']);




    return $db->cdp_execute();
}

function cdp_getCustomerPackagePrint($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_customers_packages WHERE order_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

function cdp_getPackagePrint($id) {
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateStatusCustomerPackageMultiple($order_no, $status)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_customers_packages SET                
           
            status_courier =:status_courier          

            where  order_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':status_courier', $status);

    return $db->cdp_execute();
}



function cdp_getPackageMultiple($order_no)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_customers_packages WHERE order_no=:order_no');

    $db->bind(':order_no', $order_no);

    $db->cdp_execute();

    $data = $db->cdp_registro();


    return $data;
}

function cdp_getPackageMultiple_($order_no) {
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_no=:order_no');
    $db->bind(':order_no', $order_no);
    $db->cdp_execute();

    return $db->cdp_registro();
}

/**
 * The one package an order number posted by a list checkbox stands for.
 * Order numbers repeat across customers, so "first row with that number"
 * can be another customer's package. Rule: the only row with that number;
 * else the only one not yet handed over (Delivered 8 / Picked up 15); else
 * ambiguous - the caller skips it and says so, never guesses.
 *
 * @param string $table 'cdb_add_order' | 'cdb_customers_packages'
 * @return array{row:?object,ambiguous:bool}
 */
function cdp_resolveOrderNumber($table, $order_no)
{
    $table = $table === 'cdb_customers_packages' ? 'cdb_customers_packages' : 'cdb_add_order';
    $db = new Conexion;
    $db->cdp_query("SELECT * FROM {$table} WHERE order_no = :no ORDER BY order_id");
    $db->bind(':no', (string) $order_no);
    $rows = (array) $db->cdp_registros();
    if (count($rows) === 1) {
        return ['row' => $rows[0], 'ambiguous' => false];
    }
    $open = array_values(array_filter($rows, function ($r) {
        return !in_array((int) $r->status_courier, [8, 15], true);
    }));
    if (count($open) === 1) {
        return ['row' => $open[0], 'ambiguous' => false];
    }
    return ['row' => null, 'ambiguous' => count($rows) > 1];
}

function cdp_getPackageMultipleByOrderId_($order_id) {
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_id=:order_id');
    $db->bind(':order_id', $order_id);
    $db->cdp_execute();

    return $db->cdp_registro();
}


function cdp_updatePackageMultiple($order_track, $status, $comments, $office, $user)
{

    $db = new Conexion;

    $date = date('Y-m-d');
    $time = date("H:i:s");
    $date = $date . ' ' . $time;

    $db->cdp_query("
                INSERT INTO cdb_courier_track 
                (
                    order_track,                    
                    comments,
                    t_date,
                    status_courier,
                    office_id,
                    user_id
                    )
                VALUES
                    (
                    :order_track,                    
                    :comments,
                    :t_date,
                    :status_courier,
                    :office,                   
                    :user_id
                    )
            ");



    $db->bind(':order_track',  $order_track);
    $db->bind(':comments', $comments);
    $db->bind(':t_date',  trim($date));
    $db->bind(':status_courier', $status);
    $db->bind(':office', $office);
    $db->bind(':user_id',  $user);

    $db->cdp_execute();
}


function cdp_updateDriverPackage($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_customers_packages SET    
                     
            driver_id =:driver_id              

            where  order_id=:id_shipment     
        ');


    $db->bind(':id_shipment', $datos['id_shipment']);
    $db->bind(':driver_id', $datos['driver_id']);

    return $db->cdp_execute();
}







function cdp_updatePaymentPackagesCustomer($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_customers_packages SET    
                     
            notes =:notes,              
            status_invoice =:status_invoice,  
            url_payment_attach=:file_invoice,
            order_pay_mode=:mode_pay,
            payment_date=:payment_date          

            where  order_id=:order_id     
            AND (status_invoice IS NULL OR status_invoice NOT IN (1, 19))
        ');


    $db->bind(':notes', $datos['notes']);
    $db->bind(':status_invoice', $datos['status_invoice']);
    $db->bind(':file_invoice', $datos['file_invoice']);
    $db->bind(':payment_date', $datos['payment_date']);
    $db->bind(':mode_pay', $datos['mode_pay']);
    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute() !== false && $db->cdp_rowCount() > 0; // a paid invoice is never put back to "proof sent"
}



function cdp_updatePaymentCourierCustomer($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_add_order SET    
                     
            notes =:notes,              
            status_invoice =:status_invoice,  
            url_payment_attach=:file_invoice,
            order_pay_mode=:mode_pay,
            payment_date=:payment_date          

            where  order_id=:order_id     
            AND (status_invoice IS NULL OR status_invoice NOT IN (1, 19))
        ');


    $db->bind(':notes', $datos['notes']);
    $db->bind(':status_invoice', $datos['status_invoice']);
    $db->bind(':file_invoice', $datos['file_invoice']);
    $db->bind(':payment_date', $datos['payment_date']);
    $db->bind(':mode_pay', $datos['mode_pay']);
    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute() !== false && $db->cdp_rowCount() > 0; // a paid invoice is never put back to "proof sent"
}


function cdp_updatePaymentConsolidate($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_consolidate SET    
                     
            notes =:notes,              
            status_invoice =:status_invoice,  
            url_payment_attach=:file_invoice,
            order_pay_mode=:mode_pay,
            payment_date=:payment_date          

            where  consolidate_id=:order_id     
            AND (status_invoice IS NULL OR status_invoice NOT IN (1, 19))
        ');


    $db->bind(':notes', $datos['notes']);
    $db->bind(':status_invoice', $datos['status_invoice']);
    $db->bind(':file_invoice', $datos['file_invoice']);
    $db->bind(':payment_date', $datos['payment_date']);
    $db->bind(':mode_pay', $datos['mode_pay']);
    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute() !== false && $db->cdp_rowCount() > 0; // a paid invoice is never put back to "proof sent"
}

function cdp_updatePaymentConsolidatePackages($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_consolidate_packages SET    
                     
            notes =:notes,              
            status_invoice =:status_invoice,  
            url_payment_attach=:file_invoice,
            order_pay_mode=:mode_pay,
            payment_date=:payment_date          

            where  consolidate_id=:order_id     
            AND (status_invoice IS NULL OR status_invoice NOT IN (1, 19))
        ');


    $db->bind(':notes', $datos['notes']);
    $db->bind(':status_invoice', $datos['status_invoice']);
    $db->bind(':file_invoice', $datos['file_invoice']);
    $db->bind(':payment_date', $datos['payment_date']);
    $db->bind(':mode_pay', $datos['mode_pay']);
    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute() !== false && $db->cdp_rowCount() > 0; // a paid invoice is never put back to "proof sent"
}




function cdp_confirmPaymentPackages($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_customers_packages SET    
                           
            status_invoice =:status_invoice                    

            where  order_id=:order_id     
        ');


    $db->bind(':status_invoice', $datos['status_invoice']);

    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute();
}


function cdp_confirmPaymentCourier($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_add_order SET    
                           
            status_invoice =:status_invoice                    

            where  order_id=:order_id     
        ');


    $db->bind(':status_invoice', $datos['status_invoice']);

    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute();
}


function cdp_confirmPaymentConsolidate($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_consolidate SET    
                           
            status_invoice =:status_invoice                    

            where  consolidate_id=:order_id     
        ');


    $db->bind(':status_invoice', $datos['status_invoice']);

    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute();
}


function cdp_confirmPaymentConsolidatePackages($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_consolidate_packages SET    
                           
            status_invoice =:status_invoice                    

            where  consolidate_id=:order_id     
        ');


    $db->bind(':status_invoice', $datos['status_invoice']);

    $db->bind(':order_id', $datos['order_id']);

    return $db->cdp_execute();
}


function cdp_updateDriverCourierMultiple($order_no, $driver)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_add_order SET                
           
            driver_id =:driver_id          

            where  order_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':driver_id', $driver);

    return $db->cdp_execute();
}



function cdp_updateDriverConsolidateMultiple($order_no, $driver)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_consolidate SET                
           
            driver_id =:driver_id          

            where  c_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':driver_id', $driver);

    return $db->cdp_execute();
}


function cdp_updateDriverConsolidatePackagesMultiple($order_no, $driver)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_consolidate_packages SET                
           
            driver_id =:driver_id          

            where  c_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':driver_id', $driver);

    return $db->cdp_execute();
}

function cdp_updateDriverCustomersPackageMultiple($order_no, $driver)
{

    $db = new Conexion;

    $db->cdp_query("UPDATE cdb_customers_packages SET                
           
            driver_id =:driver_id          

            where  order_no=:id      
        ");



    $db->bind(':id', $order_no);
    $db->bind(':driver_id', $driver);

    return $db->cdp_execute();
}



function cdp_getPreAlert($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_pre_alert WHERE pre_alert_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_getCustomersPackagesTrack($order_track)
{

    $db = new Conexion;


    $db->cdp_query("SELECT  a.photo_delivered, a.volumetric_percentage,  a.order_datetime, a.order_deli_time, a.status_invoice, a.total_order, a.order_id, a.order_prefix, a.order_no, a.order_date, a.sender_id, a.receiver_id, a.recipient_type, a.order_courier, a.order_pay_mode, a.status_courier, a.driver_id, a.order_service_options,  b.mod_style, b.color FROM cdb_customers_packages as a
         INNER JOIN cdb_styles as b ON a.status_courier = b.id
         
         WHERE CONCAT(a.order_prefix,a.order_no)=:order_track
         
         ");

    $db->bind(':order_track', $order_track);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_insertPaymentGateway($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_payments_gateway
        (

            order_track,
            order_track_customer_id,
            gateway,
            payment_transaction,
            amount,
            status,
            type_transaccition_courier,
            currency,
            date_payment
        )

        VALUES (
            :order_track,
            :order_track_customer_id,
            :gateway,
            :payment_id,
            :amount,
            :status,
            :type_transaccition_courier,
            :currency_code,
            :date_payment
            
        )');




    $db->bind(':amount', $datos['amount']);
    $db->bind(':gateway', $datos['gateway']);
    $db->bind(':currency_code', $datos['currency_code']);
    $db->bind(':status', $datos['status']);
    $db->bind(':payment_id', $datos['payment_id']);
    $db->bind(':type_transaccition_courier', $datos['type_transaccition_courier']);
    $db->bind(':date_payment', $datos['date']);
    $db->bind(':order_track', $datos['order_track']);
    $db->bind(':order_track_customer_id', $datos['order_track_customer_id']);


    return $db->cdp_execute();
}



function cdp_updateTwilioConfig($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            twilio_token =:twilio_token,                
            twilio_sid =:twilio_sid,            
            twilio_number =:twilio_number                
            
        ');


    $db->bind(':twilio_token', $datos['twilio_token']);
    $db->bind(':twilio_sid', $datos['twilio_sid']);
    $db->bind(':twilio_number', $datos['twilio_number']);


    return $db->cdp_execute();
}


function cdp_updateTwiliosmsConfig($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            twilio_sms_token =:twilio_sms_token,                
            twilio_sms_sid =:twilio_sms_sid,            
            twilio_sms_number =:twilio_sms_number,
            active_sms =:active_sms               
            
        ');


    $db->bind(':twilio_sms_token', $datos['twilio_sms_token']);
    $db->bind(':twilio_sms_sid', $datos['twilio_sms_sid']);
    $db->bind(':twilio_sms_number', $datos['twilio_sms_number']);
    $db->bind(':active_sms', $datos['active_sms']);


    return $db->cdp_execute();
}



function cdp_updatePaymentConfig($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET


            public_key_paystack =:paystack_public_key,                
            secret_key_paystack =:paystack_secret_key,  
            public_key_stripe =:stripe_public_key,                
            secret_key_stripe =:stripe_secret_key,
            paypal_client_id =:client_id,
            active_paystack =:active_paystack,                
            active_stripe =:active_stripe,            
            active_attach_proof =:active_attach_proof,              
            active_paypal =:active_paypal               
            
        ');


    $db->bind(':paystack_public_key', $datos['paystack_public_key']);
    $db->bind(':paystack_secret_key', $datos['paystack_secret_key']);
    $db->bind(':stripe_public_key', $datos['stripe_public_key']);
    $db->bind(':stripe_secret_key', $datos['stripe_secret_key']);
    $db->bind(':client_id', $datos['client_id']);
    $db->bind(':active_paystack', $datos['active_paystack']);
    $db->bind(':active_stripe', $datos['active_stripe']);
    $db->bind(':active_attach_proof', $datos['active_attach_proof']);
    $db->bind(':active_paypal', $datos['active_paypal']);


    return $db->cdp_execute();
}



function cdp_updateTwilioWhatssapConfig($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            active_whatsapp =:active_whatsapp              
            
        ');


    $db->bind(':active_whatsapp', $datos['active_whatsapp']);


    return $db->cdp_execute();
}


function cdp_updateTwiliosmsactiveConfig($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            active_sms =:active_sms              
            
        ');


    $db->bind(':active_sms', $datos['active_sms']);


    return $db->cdp_execute();
}


function cdp_getAddressesUsers($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_users_multiple_addresses WHERE user_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registros();

    return $data;
}


function cdp_deleteAddressesUsers($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_users_multiple_addresses WHERE user_id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}



function cdp_deleteFileCourier($datos)
{

    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_order_files WHERE id=:id');

    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_deleteFileCustomerPackages($datos)
{

    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_customer_package_files WHERE id=:id');

    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_insertDriverFiles($driver_id, $target_file, $image_name, $date, $imageFileType)
{

    $db = new Conexion;

    $db->cdp_query("
            INSERT INTO cdb_driver_files 
            (
                url,
                driver_id,
                date_file,
                name,
                file_type                   
            )
            VALUES
                (
                :url,
                :driver_id,
                :date_file,
                :name,
                :file_type                                     
                )
        ");



    $db->bind(':driver_id',  $driver_id);
    $db->bind(':url', $target_file);
    $db->bind(':name', $image_name);
    $db->bind(':date_file', $date);
    $db->bind(':file_type', $imageFileType);

    return $db->cdp_execute();
}



function cdp_insertCustomerPackagesFiles($order_id, $target_file, $image_name, $date, $imageFileType)
{

    $db = new Conexion;

    $db->cdp_query("
            INSERT INTO cdb_customer_package_files 
            (
                url,
                order_id,
                date_file,
                name,
                file_type                   
            )
            VALUES
                (
                :url,
                :order_id,
                :date_file,
                :name,
                :file_type                                     
                )
        ");



    $db->bind(':order_id',  $order_id);
    $db->bind(':url', $target_file);
    $db->bind(':name', $image_name);
    $db->bind(':date_file', $date);
    $db->bind(':file_type', $imageFileType);

    return $db->cdp_execute();
}




function cdp_deleteFileDrivers($datos)
{

    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_driver_files WHERE id=:id');

    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD COUNTRIES
// ===========================================================

function cdp_countryExists($name, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_countries WHERE  name=:name $where");
    $db->bind(':name', $name);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertCountry($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_countries
        (
            name,
            iso3,
            phone_code,
            capital,
            currency_name,
            currency_symbol,
            region,
            is_active
            
        )

        VALUES (

            :name,
            :iso3,
            :phone_code,
            :capital,
            :currency_name,
            :currency_symbol,
            :region,
            :is_active
            
        )');



    $db->bind(':name', $datos['name']);
    $db->bind(':iso3', $datos['iso3']);
    $db->bind(':phone_code', $datos['phone_code']);
    $db->bind(':capital', $datos['capital']);
    $db->bind(':currency_name', $datos['currency_name']);
    $db->bind(':currency_symbol', $datos['currency_symbol']);
    $db->bind(':region', $datos['region']);
    $db->bind(':is_active', $datos['is_active']);



    return $db->cdp_execute();
}


function cdp_getCountry($id)
{
    $db = new Conexion;

    if ($id === null || $id === '') {
        return ['data' => null, 'rowCount' => 0];
    }

    if (is_numeric($id)) {
        $db->cdp_query('SELECT * FROM cdb_countries WHERE id=:id');
        $db->bind(':id', (int)$id);
    } else {
        $db->cdp_query('SELECT * FROM cdb_countries WHERE LOWER(name)=LOWER(:name)');
        $db->bind(':name', (string)$id);
    }

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

/**
 * Lista todos los países para import/referencia.
 * @return array [{id, name}, ...]
 */
function cdp_getAllCountries()
{
    $db = new Conexion;
    $db->cdp_query('SELECT id, name FROM cdb_countries ORDER BY name');
    $db->cdp_execute();
    $rows = $db->cdp_registros();
    return is_array($rows) ? $rows : [];
}



function cdp_updateCountry($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_countries SET    
            name=:name,
            iso3=:iso3,
            phone_code=:phone_code,
            capital=:capital,
            currency_name=:currency_name,
            currency_symbol=:currency_symbol,
            is_active=:is_active,
            region=:region
            where  id=:id      
        ');


    $db->bind(':name', $datos['name']);
    $db->bind(':iso3', $datos['iso3']);
    $db->bind(':region', $datos['region']);
    $db->bind(':capital', $datos['capital']);
    $db->bind(':currency_name', $datos['currency_name']);
    $db->bind(':currency_symbol', $datos['currency_symbol']);
    $db->bind(':phone_code', $datos['phone_code']);
    $db->bind(':is_active', $datos['is_active']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}

function cdp_verifyReferentialIntegrityCounty($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_states WHERE country_id=:id');
    $db->bind(':id', $id);

    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result > 0) {
        return true;
    } else {
        return false;
    }
}

function cdp_deleteCounty($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_countries WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD STATES
// ===========================================================

function cdp_stateExists($name, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_states WHERE  name=:name $where");
    $db->bind(':name', $name);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertState($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_states
        (
            name,
            country_id,
            iso
        )

        VALUES (

            :state_name,
            :country,
            :iso
        )');



    $db->bind(':state_name', $datos['state_name']);
    $db->bind(':iso', $datos['iso']);
    $db->bind(':country', $datos['country']);

    return $db->cdp_execute();
}


function cdp_getState($id)
{
    $db = new Conexion;

    if ($id === null || $id === '') {
        return ['data' => null, 'rowCount' => 0];
    }

    if (is_numeric($id)) {
        $db->cdp_query('SELECT * FROM cdb_states WHERE id=:id');
        $db->bind(':id', (int)$id);
    } else {
        $db->cdp_query('SELECT * FROM cdb_states WHERE LOWER(name)=LOWER(:name)');
        $db->bind(':name', (string)$id);
    }

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateState($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_states SET    
            name=:state_name,
            country_id=:country,
            iso=:iso

            where  id=:id      
        ');


    $db->bind(':id', $datos['id']);
    $db->bind(':state_name', $datos['state_name']);
    $db->bind(':iso', $datos['iso']);
    $db->bind(':country', $datos['country']);

    return $db->cdp_execute();
}

function cdp_verifyReferentialIntegrityState($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_cities WHERE state_id=:id');
    $db->bind(':id', $id);

    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result > 0) {
        return true;
    } else {
        return false;
    }
}

function cdp_deleteState($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_states WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


// ===========================================================
// CRUD CITIES
// ===========================================================

function cdp_cityExists($name, $id = null)
{

    $db = new Conexion;

    $where = '';
    if ($id != null) {

        $where = "and id!=" . (int) $id; // callers pass raw $_POST['id']; cast so it cannot inject SQL
    }

    $db->cdp_query("SELECT * FROM cdb_cities WHERE  name=:name $where");
    $db->bind(':name', $name);
    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result == 1) {

        return true;
    } else {

        return false;
    }
}


function cdp_insertCity($datos)
{

    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_cities
        (
            name,
            state_id        
        )

        VALUES (
            :city_name,
            :state            
        )');

    $db->bind(':city_name', $datos['city_name']);
    $db->bind(':state', $datos['state']);

    return $db->cdp_execute();
}


function cdp_getCity($id)
{
    $db = new Conexion;

    if ($id === null || $id === '') {
        return ['data' => null, 'rowCount' => 0];
    }

    if (is_numeric($id)) {
        $db->cdp_query('SELECT * FROM cdb_cities WHERE id=:id');
        $db->bind(':id', (int)$id);
    } else {
        $db->cdp_query('SELECT * FROM cdb_cities WHERE LOWER(name)=LOWER(:name)');
        $db->bind(':name', (string)$id);
    }

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}



function cdp_updateCity($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_cities SET    
            name=:city_name,
            state_id=:state

            where  id=:id      
        ');

    $db->bind(':id', $datos['id']);
    $db->bind(':city_name', $datos['city_name']);
    $db->bind(':state', $datos['state']);

    return $db->cdp_execute();
}



function cdp_deleteCity($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_cities WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}



// ===========================================================
// CRUD RECIPIENTS
// ===========================================================


function cdp_insertRecipient($datos)
{

    $db = new Conexion;

    $has_agency = isset($datos['agency_id']) && (int)$datos['agency_id'] > 0;
    $db->cdp_query('INSERT INTO cdb_recipients
              (   
                  email,
                  fname,
                  lname,
                  phone,
                  sender_id' . ($has_agency ? ', agency_id' : '') . '
              )

              VALUES (

                  :email,
                  :fname,
                  :lname,           
                  :phone,
                  :sender_id' . ($has_agency ? ', :agency_id' : '') . '
                  
              )');

    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':sender_id', $datos['sender_id']);
    if ($has_agency) {
        $db->bind(':agency_id', (int)$datos['agency_id']);
    }

    $db->cdp_execute();

    return $db->dbh->lastInsertId();
}

function cdp_insertAddressRecipient($datos)
{

    $db = new Conexion;

    $db->cdp_query("
        INSERT INTO cdb_recipients_addresses 
        (
            country,
            state,
            city,
            zip_code,
            address,
            recipient_id                                
        )
        VALUES 
        (
            :country,
            :state,
            :city, 
            :zip_code,
            :address,
            :recipient_id                            
        )
    ");

    $db->bind(':recipient_id',   $datos['recipient_id']);
    $db->bind(':address',  $datos["address"]);
    $db->bind(':country',  $datos["country"]);
    $db->bind(':city',  $datos["city"]);
    $db->bind(':state',  $datos["state"]);
    $db->bind(':zip_code',  $datos["postal"]);

    $result = $db->cdp_execute();
    $GLOBALS['cdp_error'] = $db->cdp_error();
    return  $result;
}

function cdp_insertTariffsCustom($datos)
{
    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_shipping_fees
    (
        origin,
        destiny,
        state,
        city,
        order_item_category,
        order_package,
        order_courier,
        order_service_options,
        initial_range,
        final_range,
        price
    )
    VALUES (
        :country_origin,
        :country_destiny,
        :state_destinystates,
        :city_destinycities,
        :order_item_category,
        :order_package,
        :order_courier,
        :ship_mode,
        :initial_range,
        :final_range,
        :tariff_price
    )');

    // obligatorios del form
    $db->bind(':country_origin',      $datos['country_origin']);
    $db->bind(':country_destiny',     $datos['country_destiny']);
    $db->bind(':state_destinystates', $datos['state_destinystates']);
    $db->bind(':city_destinycities',  $datos['city_destinycities']);
    $db->bind(':ship_mode',           $datos['ship_mode']);
    $db->bind(':initial_range',       $datos['initial_range']);
    $db->bind(':final_range',         $datos['final_range']);
    $db->bind(':tariff_price',        $datos['tariff_price']);

    // columnas presentes en la tabla pero no en el form -> por defecto 0
    $db->bind(':order_item_category', isset($datos['order_item_category']) ? (int)$datos['order_item_category'] : 0);
    $db->bind(':order_package',       isset($datos['order_package']) ? (int)$datos['order_package'] : 0);
    $db->bind(':order_courier',       isset($datos['order_courier']) ? (int)$datos['order_courier'] : 0);

    return $db->cdp_execute();
}



function cdp_updateRecipientAddress($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_recipients_addresses SET
    
        country =:country,
        state =:state,
        city =:city,
        zip_code =:zip_code,
        address =:address
  
        where id_addresses = :id_addresses
    ');

    $db->bind(':id_addresses',   $datos['address_id']);
    $db->bind(':address',  $datos["address"]);
    $db->bind(':country',  $datos["country"]);
    $db->bind(':city',  $datos["city"]);
    $db->bind(':state',  $datos["state"]);
    $db->bind(':zip_code',  $datos["postal"]);

    return $db->cdp_execute();
}

function cdp_deleteRecipientAddress($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_recipients_addresses WHERE id_addresses=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function cdp_updateRecipient($datos)
{
    $db = new Conexion;

    $db->cdp_query("
    UPDATE cdb_recipients SET                
        
      fname=:fname,
      lname=:lname,           
      phone=:phone,
      email=:email                  

    WHERE id=:id_recipient                
    
  ");

    $db->bind(':id_recipient',   $datos['id_recipient']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':phone', $datos['phone']);

    return $db->cdp_execute();
}


function cdp_getRecipientEdit($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_recipients WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

function cdp_deleteRecipient($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_recipients WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function cdp_recipientEmailExiste($email)
{
    $db = new Conexion;
    $db->cdp_query("SELECT email FROM cdb_recipients WHERE email = :email");
    $db->bind(':email', $email);
    $db->cdp_execute();

    return  $db->cdp_registro();
}


// ===========================================================
// USERS CUSTOMERS
// ===========================================================



function cdp_insertCustomer($datos)
{

    $db = new Conexion;

    $has_name_off = isset($datos['name_off']) && $datos['name_off'] !== '';
    $has_agency_id = isset($datos['agency_id']) && (int)$datos['agency_id'] > 0;
    $db->cdp_query('INSERT INTO cdb_users
    (
        username,
        password,
        locker,
        userlevel,
        email,
        document_type,
        document_number,
        fname,
        lname,
        created,
        notes,
        phone,
        gender,
        newsletter,
        active' . ($has_name_off ? ', name_off' : '') . ($has_agency_id ? ', agency_id' : '') . '
    )
    VALUES (
        :username,
        :password,
        :locker,
        :userlevel,
        :email,
        :document_type,
        :document_number,
        :fname,
        :lname,
        :created,
        :notes,
        :phone,
        :gender,
        :newsletter,
        :active' . ($has_name_off ? ', :name_off' : '') . ($has_agency_id ? ', :agency_id' : '') . '
    )');


    $db->bind(':username', $datos['username']);
    $db->bind(':locker', $datos['locker']);
    $db->bind(':password', $datos['password']);
    $db->bind(':userlevel', $datos['userlevel']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':created', $datos['created']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':newsletter', $datos['newsletter']);
    $db->bind(':active', $datos['active']);
    $db->bind(':document_type', $datos['document_type']);
    $db->bind(':document_number', $datos['document_number']);
    if ($has_name_off) {
        $db->bind(':name_off', $datos['name_off']);
    }
    if ($has_agency_id) {
        $db->bind(':agency_id', (int)$datos['agency_id']);
    }

    $db->cdp_execute();
    return $db->dbh->lastInsertId();
}

function cdp_updateCustomers($datos, $approve = null) {
    $db = new Conexion;
    $approveQ = ', approve = 1';

    $db->cdp_query('UPDATE cdb_users SET
    
        password =:password,
        email =:email,
        document_type =:document_type,
        document_number =:document_number,
        fname =:fname,
        lname =:lname,
        notes =:notes,
        phone =:phone,
        gender =:gender,
        newsletter =:newsletter,
        company = :company,
        active =:active' . ($approve ? $approveQ : '') . '

        where id = :id
    ');

    $db->bind(':password', $datos['password']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':newsletter', $datos['newsletter']);
    $db->bind(':active', $datos['active']);
    $db->bind(':document_type', $datos['document_type']);
    $db->bind(':document_number', $datos['document_number']);
    $db->bind(':company', $datos['company']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_updateCustomersprofile($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_users SET
    
        password =:password,
        email =:email,
        document_type =:document_type,
        document_number =:document_number,
        fname =:fname,
        lname =:lname,
        notes =:notes,
        phone =:phone,
        gender =:gender

        where id = :id
    ');

    $db->bind(':password', $datos['password']);
    $db->bind(':email', $datos['email']);
    $db->bind(':fname', $datos['fname']);
    $db->bind(':lname', $datos['lname']);
    $db->bind(':notes', $datos['notes']);
    $db->bind(':phone', $datos['phone']);
    $db->bind(':gender', $datos['gender']);
    $db->bind(':document_type', $datos['document_type']);
    $db->bind(':document_number', $datos['document_number']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}



function cdp_insertAddressCustomer($datos)
{

    $db = new Conexion;

    $db->cdp_query("
        INSERT INTO cdb_senders_addresses 
        (
            country,
            state,
            city,
            zip_code,
            address,
            user_id                                
        )
        VALUES 
        (
            :country,
            :state,
            :city, 
            :zip_code,
            :address,
            :user_id                            
        )
    ");

    $db->bind(':user_id',   $datos['user_id']);
    $db->bind(':address',  $datos["address"]);
    $db->bind(':country',  $datos["country"]);
    $db->bind(':city',  $datos["city"]);
    $db->bind(':state',  $datos["state"]);
    $db->bind(':zip_code',  $datos["postal"]);

    return  $db->cdp_execute();
}


function cdp_insertAddressLocker($datos)
{

    $db = new Conexion;

    $db->cdp_query("
        INSERT INTO cdb_virtual_locker 
        (
            prefixlocker,
            digitslockers,
            created,
            active,
            user_id                                
        )
        VALUES 
        (
            :prefixlocker,                    
            :digitslockers,                    
            :created,
            :active, 
            :user_id                            
        )
    ");

    $db->bind(':user_id',   $datos['user_id']);
    $db->bind(':prefixlocker',  $datos["prefixlocker"]);
    $db->bind(':digitslockers',  $datos["digitslockers"]);
    $db->bind(':created',  $datos["created"]);
    $db->bind(':active',  $datos["active"]);


    return  $db->cdp_execute();
}

function cdp_updateCustomerAddress($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_senders_addresses SET
    
        country =:country,
        state =:state,
        city =:city,
        zip_code =:zip_code,
        address =:address
  
        where id_addresses = :id_addresses
    ');

    $db->bind(':id_addresses',   $datos['address_id']);
    $db->bind(':address',  $datos["address"]);
    $db->bind(':country',  $datos["country"]);
    $db->bind(':city',  $datos["city"]);
    $db->bind(':state',  $datos["state"]);
    $db->bind(':zip_code',  $datos["postal"]);

    return $db->cdp_execute();
}

function cdp_deleteCustomerAddress($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_senders_addresses WHERE id_addresses=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function cdp_verifyReferentialIntegrity($table, $field, $id)
{
    $db = new Conexion;
    $db->cdp_query("SELECT * FROM  $table WHERE $field = :id");
    $db->bind(':id', $id);

    $db->cdp_execute();
    $result = $db->cdp_rowCount();

    if ($result > 0) {
        return true;
    } else {
        return false;
    }
}



// ===========================================================
//  tariffs
// ===========================================================
function cdp_insertTariffs($datos)
{
    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_shipping_fees
    (
        client_id,
        origin,
        destiny,
        state,
        city,
        order_item_category,
        order_package,
        order_courier,
        order_service_options,
        initial_range,
        final_range,
        price,
        volumetric_percentage,
        price_mile
    )
    VALUES (
        :client_id,
        :country_origin,
        :country_destiny,
        :state_destinystates,
        :city_destinycities,
        :order_item_category,
        :order_package,
        :order_courier,
        :ship_mode,
        :initial_range,
        :final_range,
        :tariff_price,
        :volumetric_percentage,
        :price_mile
    )');

    // Client (opcional)
    $clientId = (isset($datos['client_id']) && $datos['client_id'] !== '') ? (int)$datos['client_id'] : null;
    $db->bind(':client_id', $clientId);

    // Campos del form
    $db->bind(':country_origin',      $datos['country_origin']);
    $db->bind(':country_destiny',     $datos['country_destiny']);
    $db->bind(':state_destinystates', $datos['state_destinystates']);
    $db->bind(':city_destinycities',  $datos['city_destinycities']);
    $db->bind(':ship_mode',           $datos['ship_mode']);     // mapea a order_service_options
    $db->bind(':initial_range',       $datos['initial_range']);
    $db->bind(':final_range',         $datos['final_range']);
    $db->bind(':tariff_price',        $datos['tariff_price']);  // mapea a price
    $db->bind(':volumetric_percentage', isset($datos['volumetric_percentage']) ? (float)$datos['volumetric_percentage'] : 5000);
    $db->bind(':price_mile',         isset($datos['price_mile']) ? (float)$datos['price_mile'] : 0);

    // Estas 3 existen en la tabla pero no vienen del form, se dejan en 0 por ahora
    $db->bind(':order_item_category', isset($datos['order_item_category']) ? (int)$datos['order_item_category'] : 0);
    $db->bind(':order_package',       isset($datos['order_package']) ? (int)$datos['order_package'] : 0);
    $db->bind(':order_courier',       isset($datos['order_courier']) ? (int)$datos['order_courier'] : 0);

    return $db->cdp_execute();
}



/**
 * Verifica si existe otra tarifa con la misma ruta (origin,destiny,state,city,order_service_options,client_id)
 * y rango de peso solapado. Si $id se pasa, se excluye ese registro (para edición).
 * @param int $origin
 * @param int $destiny
 * @param float $initial_range
 * @param float $final_range
 * @param int|null $id Id a excluir (edición)
 * @param int|null $state
 * @param int|null $city
 * @param int|null $order_service_options
 * @param int|null $client_id
 * @return bool true si hay solapamiento
 */
function cdp_verifyRangeTariffsExist($origin, $destiny, $initial_range, $final_range, $id = null, $state = null, $city = null, $order_service_options = null, $client_id = null)
{
    $db = new Conexion;
    $initial_range = floatval($initial_range);
    $final_range = floatval($final_range);
    $where = ' AND (COALESCE(a.state,0) = COALESCE(:state,0)) AND (COALESCE(a.city,0) = COALESCE(:city,0))'
        . ' AND (COALESCE(a.order_service_options,0) = COALESCE(:order_service_options,0))'
        . ' AND (COALESCE(a.client_id,0) = COALESCE(:client_id,0))'
        . ' AND (a.initial_range <= :final_range AND a.final_range >= :initial_range2) ';
    // Al editar, excluir el propio registro (id > 0). Si id es null o 0, no excluir (alta nueva).
    if ($id !== null && $id !== '' && (int)$id > 0) {
        $where .= " AND a.id != :id";
    }

    $sql = "SELECT COUNT(*) as total FROM cdb_shipping_fees a
            WHERE a.origin = :origin AND a.destiny = :destiny
            $where";

    $db->cdp_query($sql);
    $db->bind(':origin', (int)$origin);
    $db->bind(':destiny', (int)$destiny);
    $db->bind(':state', $state === null || $state === '' ? null : (int)$state);
    $db->bind(':city', $city === null || $city === '' ? null : (int)$city);
    $db->bind(':order_service_options', $order_service_options === null || $order_service_options === '' ? null : (int)$order_service_options);
    $db->bind(':client_id', $client_id === null || $client_id === '' ? null : (int)$client_id);
    $db->bind(':initial_range2', $initial_range);
    $db->bind(':final_range', $final_range);
    if ($id !== null && $id !== '' && (int)$id > 0) {
        $db->bind(':id', (int)$id);
    }

    $db->cdp_execute();
    $result = $db->cdp_registro();

    return $result && (int)$result->total > 0;
}




function cdp_getTariffsEdit($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_shipping_fees WHERE id=:id');
    $db->bind(':id', $id);
    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}

function cdp_updateTariffs($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_shipping_fees SET
    
        origin =:country_origin,
        destiny =:country_destiny,
        state =:state_destinystates,
        city =:city_destinycities,
        order_service_options =:ship_mode,
        initial_range =:initial_range,
        final_range =:final_range,
        price =:tariff_price,
        price_mile =:price_mile,
        volumetric_percentage=:volumetric_percentage,
        client_id = :client_id

        where id = :id
    ');

    $db->bind(':country_origin', $datos['country_origin']);
    $db->bind(':country_destiny', $datos['country_destiny']);
    $db->bind(':state_destinystates', $datos['state_destinystates']);
    $db->bind(':city_destinycities', $datos['city_destinycities']);
    $db->bind(':ship_mode', $datos['ship_mode']);
    $db->bind(':initial_range', $datos['initial_range']);
    $db->bind(':final_range', $datos['final_range']);
    $db->bind(':tariff_price', $datos['tariff_price']);
    $db->bind(':price_mile', $datos['price_mile']);
    $db->bind(':volumetric_percentage', $datos['volumetric_percentage']);
    $db->bind(':client_id', $datos['client_id']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}



function cdp_deleteTariffs($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_shipping_fees WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}

/**
 * Calcula tarifa por rango de peso server-side (no longer called: tariff pricing removed).
 * Usar en add_courier_ajax / edit_courier_ajax cuando manual_tariff = 0.
 * @param int $sender_id
 * @param int $sender_address_id
 * @param int $recipient_id
 * @param int $recipient_address_id
 * @param int|null $order_service_options
 * @param array $packages Array de objetos o arrays con qty, weight, length, width, height
 * @param float $distance_miles
 * @param float $meter Factor volumétrico (ej. de cdp_getSettingsCourier)
 * @param int $order_item_category  Air/Sea category of the ORDER (26=Air, 27=Ocean).
 *        This — not $order_service_options (the carrier) — decides air vs sea.
 * @return array|null ['chargeable_weight'=>float,'price_base'=>float,'cargo_millas'=>float,'total_tarifa'=>float,'tariff_id'=>int,'price_lb_derived'=>float] o null si no hay tarifa/datos
 */
function cdp_calculateTariffServerSide($sender_id, $sender_address_id, $recipient_id, $recipient_address_id, $order_service_options, $packages, $distance_miles, $meter, $order_item_category = 0)
{
    if (!$sender_id || !$sender_address_id || !$recipient_id || !$recipient_address_id || !$packages) {
        return null;
    }
    $meter = (float)$meter;

    $sender_address    = cdp_getSenderAddress($sender_address_id);
    $recipient_address = cdp_getRecipientAddress($recipient_address_id);
    if (!$recipient_address) {
        // recipient_type='user': address lives in sender/legacy tables, not cdb_recipients_addresses
        $recipient_address = cdp_getSenderAddress($recipient_address_id);
    }
    if (!$sender_address || !$recipient_address) {
        return null;
    }

    $client_id = (int)$sender_id;
    $origin    = (int)$sender_address->country;
    $destiny   = (int)$recipient_address->country;
    $state     = (int)$recipient_address->state;
    $city      = (int)$recipient_address->city;
    $order_svc = ($order_service_options !== null && $order_service_options !== '') ? (int)$order_service_options : 0;
    $distance_miles = (float)$distance_miles;

    // Air vs Sea decides chargeable weight (air = max of real & volumetric; sea =
    // real only). The AUTHORITATIVE signal is the order's air/sea category
    // (order_item_category → cdb_category). order_service_options is the CARRIER
    // (e.g. id 8 "Swift Lane Logistics"), NOT the mode — using it here made air
    // detection silently fail so air freight was never charged volumetric weight.
    $order_item_cat = (int) $order_item_category;
    $is_air = false;
    if ($order_item_cat > 0) {
        $is_air = in_array($order_item_cat, cdp_shipCategoryIds('air'), true);
    } elseif ($order_svc > 0) {
        // Backward-compatible fallback for old callers that didn't pass the
        // category (some paths overload order_service_options with the category id).
        $dbm = new Conexion;
        $dbm->cdp_query("SELECT name_item FROM cdb_category WHERE id = :id LIMIT 1");
        $dbm->bind(':id', $order_svc);
        $dbm->cdp_execute();
        $catRow = $dbm->cdp_registro();
        if ($catRow && !empty($catRow->name_item)) {
            $sm = mb_strtolower($catRow->name_item, 'UTF-8');
            if (strpos($sm, 'aereo') !== false || strpos($sm, 'aéreo') !== false || strpos($sm, 'air') !== false) {
                $is_air = true;
            }
        }
    }

    $peso_real_total  = 0.0;
    $volumetric_total = 0.0;
    foreach ($packages as $p) {
        // add_courier_ajax.php passes json_decode() objects, the price endpoint
        // passes arrays: normalise so isset($p['x']) never fatals on stdClass.
        $p = (array) $p;
        $qty    = isset($p['qty'])    ? (float)$p['qty']    : (isset($p->qty)    ? (float)$p->qty    : 1.0);
        $length = isset($p['length']) ? (float)$p['length'] : (isset($p->length) ? (float)$p->length : 0.0);
        $width  = isset($p['width'])  ? (float)$p['width']  : (isset($p->width)  ? (float)$p->width  : 0.0);
        $height = isset($p['height']) ? (float)$p['height'] : (isset($p->height) ? (float)$p->height : 0.0);
        $weight = isset($p['weight']) ? (float)$p['weight'] : (isset($p->weight) ? (float)$p->weight : 0.0);
        if ($qty <= 0) {
            $qty = 1.0;
        }
        $vw = ($meter > 0) ? (($length * $width * $height) / $meter) : 0.0;
        $peso_real_total  += $weight * $qty;
        $volumetric_total += $vw * $qty;
    }
    $peso_real_total   = round($peso_real_total, 2);
    $volumetric_total  = round($volumetric_total, 2);
    $chargeable_weight = $is_air ? max($peso_real_total, $volumetric_total) : $peso_real_total;
    $chargeable_weight = round($chargeable_weight, 2);

    if ($chargeable_weight <= 0) {
        return null;
    }

    $order_svc_ids = [$order_svc];
    if ($order_svc > 0) {
        $dbm = new Conexion;
        $dbm->cdp_query("SELECT name_item FROM cdb_category WHERE id = :id LIMIT 1");
        $dbm->bind(':id', $order_svc);
        $dbm->cdp_execute();
        $catRow = $dbm->cdp_registro();
        if ($catRow && !empty($catRow->name_item)) {
            $name = mb_strtolower(trim($catRow->name_item), 'UTF-8');
            $term = '%' . $name . '%';
            $dbm->cdp_query("SELECT id FROM cdb_shipping_mode WHERE LOWER(TRIM(COALESCE(ship_mode,''))) LIKE :term");
            $dbm->bind(':term', $term);
            $dbm->cdp_execute();
            $rows = $dbm->cdp_registros();
            if ($rows) {
                foreach ($rows as $r) {
                    $id = (int)$r->id;
                    if ($id > 0 && !in_array($id, $order_svc_ids, true)) {
                        $order_svc_ids[] = $id;
                    }
                }
            }
        }
    }
    $order_svc_ids[] = 0;

    $db = new Conexion;
    $placeholders = array_map(function ($i) { return ':order_svc_' . $i; }, array_keys($order_svc_ids));
    $order_svc_in = implode(', ', $placeholders);
    $sql = "
        SELECT *
        FROM cdb_shipping_fees
        WHERE
            (client_id = :cid OR client_id = 0 OR client_id IS NULL)
            AND origin = :origin AND destiny = :destiny
            AND (state IS NULL OR state = 0 OR state = :state)
            AND (city IS NULL OR city = 0 OR city = :city)
            AND (order_service_options IS NULL OR order_service_options IN ($order_svc_in))
            AND :cw BETWEEN initial_range AND final_range
        ORDER BY (CASE WHEN client_id = :cid THEN 0 ELSE 1 END), (CASE WHEN order_service_options = :order_svc_exact THEN 0 ELSE 1 END), id DESC
        LIMIT 1
    ";
    $db->cdp_query($sql);
    $db->bind(':cid', $client_id);
    $db->bind(':origin', $origin);
    $db->bind(':destiny', $destiny);
    $db->bind(':state', $state);
    $db->bind(':city', $city);
    $db->bind(':order_svc_exact', $order_svc);
    foreach (array_combine($placeholders, $order_svc_ids) as $k => $v) {
        $db->bind($k, $v);
    }
    $db->bind(':cw', $chargeable_weight);
    $db->cdp_execute();
    $tariff = $db->cdp_registro();

    if (!$tariff) {
        $sql2 = "
            SELECT *
            FROM cdb_shipping_fees
            WHERE
                (client_id = :cid2 OR client_id = 0 OR client_id IS NULL)
                AND origin = :origin2 AND destiny = :destiny2
                AND (state IS NULL OR state = 0)
                AND (city IS NULL OR city = 0)
                AND (order_service_options IS NULL OR order_service_options IN ($order_svc_in))
                AND :cw2 BETWEEN initial_range AND final_range
            ORDER BY (CASE WHEN client_id = :cid2 THEN 0 ELSE 1 END), (CASE WHEN order_service_options = :order_svc_exact2 THEN 0 ELSE 1 END), id DESC
            LIMIT 1
        ";
        $db->cdp_query($sql2);
        $db->bind(':cid2', $client_id);
        $db->bind(':origin2', $origin);
        $db->bind(':destiny2', $destiny);
        $db->bind(':order_svc_exact2', $order_svc);
        foreach (array_combine($placeholders, $order_svc_ids) as $k => $v) {
            $db->bind($k, $v);
        }
        $db->bind(':cw2', $chargeable_weight);
        $db->cdp_execute();
        $tariff = $db->cdp_registro();
    }
    if (!$tariff) {
        $sql3 = "
            SELECT *
            FROM cdb_shipping_fees
            WHERE
                (client_id = :cid3 OR client_id = 0 OR client_id IS NULL)
                AND origin = :origin3 AND destiny = :destiny3
                AND :cw3 BETWEEN initial_range AND final_range
            ORDER BY (CASE WHEN client_id = :cid3 THEN 0 ELSE 1 END), (CASE WHEN order_service_options = :order_svc_exact3 THEN 0 ELSE 1 END), id DESC
            LIMIT 1
        ";
        $db->cdp_query($sql3);
        $db->bind(':cid3', $client_id);
        $db->bind(':origin3', $origin);
        $db->bind(':destiny3', $destiny);
        $db->bind(':order_svc_exact3', $order_svc);
        $db->bind(':cw3', $chargeable_weight);
        $db->cdp_execute();
        $tariff = $db->cdp_registro();
    }
    if (!$tariff) {
        return null;
    }

    $flat_price   = round((float)$tariff->price, 2);
    $price_mile   = (float)($tariff->price_mile ?? 0);
    $cargo_millas = ($price_mile > 0 && $distance_miles > 0) ? round($price_mile * $distance_miles, 2) : 0.0;
    $total_tarifa = round($flat_price + $cargo_millas, 2);
    $price_lb_derived = $chargeable_weight > 0 ? round($total_tarifa / $chargeable_weight, 4) : $total_tarifa;

    return [
        'chargeable_weight' => $chargeable_weight,
        'price_base'        => $flat_price,
        'cargo_millas'      => $cargo_millas,
        'total_tarifa'      => $total_tarifa,
        'tariff_id'         => (int)$tariff->id,
        'price_lb_derived'  => $price_lb_derived,
    ];
}


// ===========================================================
//  COURIER SHIPMENTS
// ===========================================================

/**
 * Dangerous-goods style marker (cdb_styles, status_type = 4). This is NOT a
 * workflow status_courier value — it only carries the distinct hazmat colour and
 * label used to badge dangerous-goods packages/consolidations across the UI.
 * Returns the style row (id / mod_style / detail / color) or null when missing.
 */
function cdp_getDangerousGoodsStyle()
{
    static $cached = null;
    if ($cached !== null) {
        return $cached ?: null;
    }
    $db = new Conexion;
    $db->cdp_query("SELECT * FROM cdb_styles WHERE mod_style = 'Dangerous_Goods' OR status_type = 4 ORDER BY id ASC LIMIT 1");
    $db->cdp_execute();
    $cached = $db->cdp_registro() ?: false;
    return $cached ?: null;
}

function cdp_getCourier($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}
function cdp_deleteCourierAddress($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_address_shipments WHERE order_track=:id');
    $db->bind(':id', $id);

    // Rewritten on save (the new list is inserted next): not a deletion for the recycle bin.
    if (function_exists('rb_pause')) {
        rb_pause();
    }
    $ok = $db->cdp_execute();
    if (function_exists('rb_resume')) {
        rb_resume();
    }
    return $ok;
}

function cdp_deleteCourierPackages($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_add_order_item WHERE order_id=:id');
    $db->bind(':id', $id);

    // Rewritten on save (the new list is inserted next): not a deletion for the recycle bin.
    if (function_exists('rb_pause')) {
        rb_pause();
    }
    $ok = $db->cdp_execute();
    if (function_exists('rb_resume')) {
        rb_resume();
    }
    return $ok;
}

function cdp_insertCourierShipment($datos)
{
    $db = new Conexion;

    $db->cdp_query("
    INSERT INTO cdb_add_order 
    (
        user_id,
        order_prefix,
        order_no,
        order_date,
        sender_id,
        sender_address_id,
        receiver_id,                
        receiver_address_id,
        volumetric_percentage,
        order_datetime,
        agency,
        origin_off,
        order_item_category, 
        order_package,
        order_courier,
        order_service_options,
        order_deli_time,                   
        order_payment_method,
        status_courier,
        driver_id,
        is_pickup,
        due_date,
        status_invoice,
        order_incomplete,
        manual_tariff,
        recipient_type,
        tracking_purchase,
        provider_purchase,
        price_purchase,
        notify_whatsapp_sender,
        courier_notes,
        is_dangerous_good
        )
    VALUES
        (
        :user_id,
        :order_prefix,
        :order_no,
        :order_date,
        :sender_id,
        :sender_address_id,
        :receiver_id,       
        :receiver_address_id,    
        :volumetric_percentage,
        :order_datetime,
        :agency,
        :origin_off,
        :order_item_category, 
        :order_package,
        :order_courier,
        :order_service_options,
        :order_deli_time,                   
        :order_payment_method,
        :status_courier,
        :driver_id,
        :is_pickup,
        :due_date,
        :status_invoice,
        :order_incomplete,
        :manual_tariff,
        :recipient_type,
        :tracking_purchase,
        :provider_purchase,
        :price_purchase,
        :notify_whatsapp_sender,
        :courier_notes,
        :is_dangerous_good
        )
");

    $db->bind(':manual_tariff',  $datos['manual_tariff']);
    $db->bind(':order_incomplete',  $datos['order_incomplete']);
    $db->bind(':recipient_type',  ($datos['recipient_type'] ?? 'recipient'));
    $db->bind(':is_pickup',  $datos['is_pickup']);
    $db->bind(':user_id',  $datos['user_id']);
    $db->bind(':order_prefix',  $datos['order_prefix']);
    $db->bind(':order_no', $datos["order_no"]);
    $db->bind(':order_datetime',  $datos['order_datetime']);
    $db->bind(':sender_id',  $datos["sender_id"]);
    $db->bind(':receiver_id',  $datos["recipient_id"]);
    $db->bind(':sender_address_id',  $datos["sender_address_id"]);
    $db->bind(':receiver_address_id',  $datos["recipient_address_id"]);
    $db->bind(':order_date',  $datos['order_date']);
    $db->bind(':agency',  $datos["agency"]);
    $db->bind(':origin_off',  $datos["origin_off"]);
    $db->bind(':order_package',  $datos["order_package"]);
    $db->bind(':order_item_category',  cdp_shipTypeEnforce($datos["order_item_category"] ?? 0, 'air'));
    $db->bind(':order_courier',  $datos["order_courier"]);
    $db->bind(':order_service_options',  $datos["order_service_options"]);
    $db->bind(':order_deli_time',  $datos["order_deli_time"]);
    $db->bind(':order_payment_method',  $datos["order_payment_method"]);
    $db->bind(':status_courier',  $datos["status_courier"]);
    $db->bind(':driver_id',  $datos["driver_id"]);
    $db->bind(':due_date',   $datos["due_date"]);
    $db->bind(':status_invoice',   $datos["status_invoice"]);
    $db->bind(':volumetric_percentage',   $datos["volumetric_percentage"]);
    // Optional fields (pre-alert conversion / opt-in flag); harmless null/0 elsewhere.
    $db->bind(':tracking_purchase', $datos['tracking_purchase'] ?? null);
    $db->bind(':provider_purchase', $datos['provider_purchase'] ?? null);
    $db->bind(':price_purchase',    $datos['price_purchase'] ?? null);
    $db->bind(':notify_whatsapp_sender', (int) ($datos['notify_whatsapp_sender'] ?? 0), PDO::PARAM_INT);
    $db->bind(':courier_notes', ($datos['courier_notes'] ?? null));
    // Dangerous-goods (hazmat) flag — orthogonal to status_courier. A package is
    // either a dangerous good or not; a consolidation may only group one kind.
    $db->bind(':is_dangerous_good', (int) ($datos['is_dangerous_good'] ?? 0), PDO::PARAM_INT);

    $db->cdp_execute();
    return $db->dbh->lastInsertId();
}


function cdp_insertCourierPickupFromCustomer($datos)
{
    $db = new Conexion;

    $db->cdp_query("
    INSERT INTO cdb_add_order
    (
        user_id,
        order_prefix,
        order_no,
        order_date,
        sender_id,
        sender_address_id,
        receiver_id,
        receiver_address_id,
        volumetric_percentage,
        order_datetime,
        order_item_category,
        order_package,
        status_courier,
        is_pickup,
        due_date,
        status_invoice,
        order_incomplete,
        recipient_type
        )
    VALUES
        (
        :user_id,
        :order_prefix,
        :order_no,
        :order_date,
        :sender_id,
        :sender_address_id,
        :receiver_id,
        :receiver_address_id,
        :volumetric_percentage,
        :order_datetime,
        :order_item_category,
        :order_package,
        :status_courier,
        :is_pickup,
        :due_date,
        :status_invoice,
        :order_incomplete,
        :recipient_type
        )
");

    $db->bind(':user_id',  $datos['user_id']);
    $db->bind(':order_prefix',  $datos['order_prefix']);
    $db->bind(':order_incomplete',  $datos['order_incomplete']);
    $db->bind(':is_pickup',  $datos['is_pickup']);
    $db->bind(':recipient_type',  $datos['recipient_type'] ?? 'recipient');
    $db->bind(':order_no', $datos["order_no"]);
    $db->bind(':order_datetime',  $datos['order_datetime']);
    $db->bind(':sender_id',  $datos["sender_id"]);
    $db->bind(':receiver_id',  $datos["recipient_id"]);
    $db->bind(':sender_address_id',  $datos["sender_address_id"]);
    $db->bind(':receiver_address_id',  $datos["recipient_address_id"]);
    $db->bind(':order_date',  $datos['order_date']);
    $db->bind(':order_package',  $datos["order_package"]);
    $db->bind(':order_item_category',  cdp_shipTypeEnforce($datos["order_item_category"] ?? 0, 'air'));
    $db->bind(':status_courier',  $datos["status_courier"]);
    $db->bind(':due_date',   $datos["due_date"]);
    $db->bind(':status_invoice',   $datos["status_invoice"]);
    $db->bind(':volumetric_percentage',   $datos["volumetric_percentage"]);

    $db->cdp_execute();
    return $db->dbh->lastInsertId();
}

function cdp_updateCourierShipmentFromCustomer($datos)
{
    $db = new Conexion;

    $db->cdp_query("
        UPDATE  cdb_add_order SET   

        driver_id =:driver_id,
        sender_id =:sender_id,
        receiver_id =:receiver_id,  
        sender_address_id=:sender_address_id,
        receiver_address_id =:receiver_address_id,
        agency =:agency,
        origin_off =:origin_off,
        order_package =:order_package,
        order_item_category =:order_item_category,
        order_courier =:order_courier,
        order_service_options =:order_service_options,
        order_deli_time =:order_deli_time,                   
        order_payment_method =:order_payment_method,
        status_courier =:status_courier,
        due_date=:due_date,
        status_invoice=:status_invoice,
        order_incomplete=:order_incomplete,
        manual_tariff=:manual_tariff,
        recipient_type = COALESCE(:recipient_type, recipient_type)
        
        WHERE
        order_id=:order_id
");

    // receiver_id is read by the STORED recipient_type (cdb_users for 'user'/'customer', else
    // cdb_recipients). Writing a new receiver_id without its type loaded an unrelated party, so
    // callers pass the validated type; callers that do not pass it keep the stored one (NULL).
    $db->bind(':recipient_type', isset($datos['recipient_type']) ? (string) $datos['recipient_type'] : null);
    $db->bind(':manual_tariff',  $datos['manual_tariff']);
    $db->bind(':order_incomplete',  $datos['order_incomplete']);
    $db->bind(':order_id',  $datos['order_id']);
    $db->bind(':driver_id',  $datos["driver_id"]);
    $db->bind(':sender_id',  $datos["sender_id"]);
    $db->bind(':receiver_id',  $datos["recipient_id"]);
    $db->bind(':sender_address_id',  $datos["sender_address_id"]);
    $db->bind(':receiver_address_id',  $datos["recipient_address_id"]);
    $db->bind(':agency',  $datos["agency"]);
    $db->bind(':origin_off',  $datos["origin_off"]);
    $db->bind(':order_package',  $datos["order_package"]);
    $db->bind(':order_item_category',  cdp_shipTypeKeep($datos["order_item_category"] ?? 0, 'cdb_add_order', (int) $datos['order_id'], 'air'));
    $db->bind(':order_courier',  $datos["order_courier"]);
    $db->bind(':order_service_options',  $datos["order_service_options"]);
    $db->bind(':order_deli_time',  $datos["order_deli_time"]);
    $db->bind(':order_payment_method',  $datos["order_payment_method"]);
    $db->bind(':status_courier',  $datos["status_courier"]);
    $db->bind(':due_date',   $datos["due_date"]);
    $db->bind(':status_invoice',   $datos["status_invoice"]);

    return $db->cdp_execute();
}

function cdp_updateCourierShipment($datos)
{
    $db = new Conexion;

    $db->cdp_query("
        UPDATE  cdb_add_order SET   

        driver_id =:driver_id,
        sender_id =:sender_id,
        receiver_id =:receiver_id,  
        sender_address_id=:sender_address_id,
        receiver_address_id =:receiver_address_id,
        agency =:agency,
        origin_off =:origin_off,
        order_package =:order_package,
        order_item_category =:order_item_category,
        order_courier =:order_courier,
        order_service_options =:order_service_options,
        order_deli_time =:order_deli_time,                   
        order_payment_method =:order_payment_method,
        status_courier =:status_courier,
        due_date=:due_date,
        status_invoice=:status_invoice,
        manual_tariff=:manual_tariff,
        courier_notes=:courier_notes,
        is_dangerous_good=:is_dangerous_good,
        recipient_type = COALESCE(:recipient_type, recipient_type)

        WHERE
        order_id=:order_id
");

    // See cdp_updateCourierShipmentFromCustomer: persist the validated recipient_type with
    // receiver_id; absent key (NULL) keeps the stored type.
    $db->bind(':recipient_type', isset($datos['recipient_type']) ? (string) $datos['recipient_type'] : null);
    $db->bind(':manual_tariff',  $datos['manual_tariff']);
    $db->bind(':order_id',  $datos['order_id']);
    $db->bind(':driver_id',  $datos["driver_id"]);
    $db->bind(':sender_id',  $datos["sender_id"]);
    $db->bind(':receiver_id',  $datos["recipient_id"]);
    $db->bind(':sender_address_id',  $datos["sender_address_id"]);
    $db->bind(':receiver_address_id',  $datos["recipient_address_id"]);
    $db->bind(':agency',  $datos["agency"]);
    $db->bind(':origin_off',  $datos["origin_off"]);
    $db->bind(':order_package',  $datos["order_package"]);
    $db->bind(':order_item_category',  cdp_shipTypeKeep($datos["order_item_category"] ?? 0, 'cdb_add_order', (int) $datos['order_id'], 'air'));
    $db->bind(':order_courier',  $datos["order_courier"]);
    $db->bind(':order_service_options',  $datos["order_service_options"]);
    $db->bind(':order_deli_time',  $datos["order_deli_time"]);
    $db->bind(':order_payment_method',  $datos["order_payment_method"]);
    $db->bind(':status_courier',  $datos["status_courier"]);
    $db->bind(':due_date',   $datos["due_date"]);
    $db->bind(':status_invoice',   $datos["status_invoice"]);
    $db->bind(':courier_notes', $datos["courier_notes"]);
    $db->bind(':is_dangerous_good', (int) ($datos['is_dangerous_good'] ?? 0), PDO::PARAM_INT);

    return $db->cdp_execute();
}


function cdp_updateCourierShipmentTotals($datos)
{
    $db = new Conexion;
    require_once __DIR__ . '/fs_revenue_sync.php';
    $pdo = $db->dbh;
    $ownsTransaction = !$pdo->inTransaction();
    $errorMode = $pdo->getAttribute(PDO::ATTR_ERRMODE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        if ($ownsTransaction) $pdo->beginTransaction();
        $bills = cdp_fsLockShipmentBills($pdo, (int) $datos['order_id']);

        $db->cdp_query('UPDATE cdb_add_order SET
    
        tax_value=:tax_value,
        tax_discount=:tax_discount,
        tax_insurance_value=:tax_insurance_value,
        total_insured_value=:total_insured_value,
        tax_custom_tariffis_value=:tax_custom_tariffis_value,
        value_weight=:value_weight,
        declared_value=:declared_value,
        total_weight=:total_weight,
        sub_total=:sub_total,
        total_tax_insurance=:total_tax_insurance,
        total_tax_custom_tariffis=:total_tax_custom_tariffis,
        total_tax=:total_tax,
        total_declared_value=:total_declared_value,
        total_fixed_value=:total_fixed_value,
        total_tax_discount=:total_tax_discount,
        total_reexp=:total_reexp,
        total_order=:total_order

            where order_id  = :order_id
        ');

        $db->bind(':order_id', $datos['order_id']);
        $db->bind(':tax_value', $datos['tax_value']);
        $db->bind(':tax_discount', $datos['tax_discount']);
        $db->bind(':tax_insurance_value', $datos['tax_insurance_value']);
        $db->bind(':value_weight', $datos['value_weight']);
        $db->bind(':sub_total', $datos['sub_total']);
        $db->bind(':total_insured_value', $datos['total_insured_value']);
        $db->bind(':tax_custom_tariffis_value', $datos['tax_custom_tariffis_value']);
        $db->bind(':declared_value', $datos['declared_value']);
        $db->bind(':total_reexp', $datos['total_reexp']);
        $db->bind(':total_declared_value', $datos['total_declared_value']);
        $db->bind(':total_fixed_value', $datos['total_fixed_value']);
        $db->bind(':total_tax_discount', $datos['total_tax_discount']);
        $db->bind(':total_tax_insurance', $datos['total_tax_insurance']);
        $db->bind(':total_tax_custom_tariffis', $datos['total_tax_custom_tariffis']);
        $db->bind(':total_tax', $datos['total_tax']);
        $db->bind(':total_weight', $datos['total_weight']);
        $db->bind(':total_order', $datos['total_order']);

        if (!$db->cdp_execute()) {
            throw new RuntimeException('Could not save shipment totals.');
        }
        cdp_fsSyncShipmentBills($pdo, $bills, (int) $datos['order_id']);
        if ($ownsTransaction) $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    } finally {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, $errorMode);
    }
}

/**
 * Recompute and persist a courier shipment's money totals from its current
 * items + the rate/tax settings stored on the order. USD throughout (no GHS).
 * Mirrors the manual-mode math in add_courier_ajax.php / edit_courier_ajax.php.
 * Used by the Financial Sheet when an item's weight/custom price is edited.
 * The original (manual) total_weight is preserved.
 *
 * @return array{total_order:float, sub_total:float}|false
 */
function cdp_recalcCourierShipmentTotals($order_id)
{
    $order_id = (int) $order_id;
    $db = new Conexion;

    $db->cdp_query("SELECT value_weight, tax_value, tax_discount, discount_type,
                           tax_insurance_value, total_insured_value, tax_custom_tariffis_value,
                           declared_value, total_reexp, total_weight
                    FROM cdb_add_order WHERE order_id = :oid LIMIT 1");
    $db->bind(':oid', $order_id);
    $db->cdp_execute();
    $o = $db->cdp_registro();
    if (!$o) return false;

    $core = new Core;
    $min_cost_tax          = (float) $core->min_cost_tax;
    $min_cost_declared_tax = (float) $core->min_cost_declared_tax;

    $price_lb           = (float) $o->value_weight;
    $tax_value          = (float) $o->tax_value;
    $discount_value     = (float) $o->tax_discount;
    $discount_type      = (isset($o->discount_type) && $o->discount_type === 'amount') ? 'amount' : 'percent';
    $insurance_value    = (float) $o->tax_insurance_value;
    $insured_value      = (float) $o->total_insured_value;
    $tariffs_value      = (float) $o->tax_custom_tariffis_value;
    $declared_value_tax = (float) $o->declared_value;
    $reexpedicion_value = (float) $o->total_reexp;

    $db->cdp_query("SELECT order_item_quantity, order_item_weight, custom_price,
                           order_item_declared_value, order_item_fixed_value,
                           order_item_weight_group
                    FROM cdb_add_order_item WHERE order_id = :oid");
    $db->bind(':oid', $order_id);
    $db->cdp_execute();
    $items = $db->cdp_registros();

    $base_packages = 0.0; $sum_weight_real = 0.0; $sum_declared = 0.0; $sum_fixed = 0.0;
    $seen_groups = [];
    foreach ($items as $it) {
        $qty    = (float) $it->order_item_quantity; if ($qty <= 0) $qty = 1;
        $weight = (float) $it->order_item_weight;
        // 0 is a legitimate stored custom price — NULL (not >0) means "priced by weight".
        $hasCustom = ($it->custom_price !== null);
        $custom    = $hasCustom ? (float) $it->custom_price : 0.0;
        $group     = isset($it->order_item_weight_group) ? trim((string) $it->order_item_weight_group) : '';

        // Declared/fixed values belong to each physical item regardless of grouping.
        $sum_declared += (float) $it->order_item_declared_value * $qty;
        $sum_fixed    += (float) $it->order_item_fixed_value * $qty;

        if ($group !== '') {
            // Items weighed/priced together carry the batch value on every member
            // row: count it ONCE per group, with no quantity multiplier (the
            // recorded value already covers every unit in the batch).
            if (isset($seen_groups[$group])) { continue; }
            $seen_groups[$group] = true;
            if ($hasCustom) { $base_packages += $custom; }
            else            { $base_packages += $weight * $price_lb; }
            $sum_weight_real += $weight;
            continue;
        }

        if ($hasCustom) { $base_packages += $custom * $qty; }
        else            { $base_packages += $weight * $qty * $price_lb; }
        $sum_weight_real += $weight * $qty;
    }
    $base_packages   = round($base_packages, 2);
    $sum_weight_real = round($sum_weight_real, 2);
    $sumador_total   = $base_packages;

    $total_impuesto        = ($sumador_total > $min_cost_tax) ? $sumador_total * ($tax_value / 100) : 0.0;
    $total_valor_declarado = ($sum_declared > $min_cost_declared_tax) ? $sum_declared * ($declared_value_tax / 100) : 0.0;
    $total_descuento       = ($discount_type === 'amount') ? $discount_value : $sumador_total * ($discount_value / 100);
    if ($discount_value < 0 || $total_descuento > $sumador_total) { $total_descuento = 0; }
    $total_seguro            = $insured_value * ($insurance_value / 100);
    $total_impuesto_aduanero = $sum_weight_real * ($tariffs_value / 100);

    $total_envio = round($sumador_total - $total_descuento + $total_seguro + $total_impuesto
        + $total_impuesto_aduanero + $total_valor_declarado + $sum_fixed + $reexpedicion_value, 2);
    if ($total_envio < 0) $total_envio = 0;

    cdp_updateCourierShipmentTotals(array(
        'order_id'                  => $order_id,
        'value_weight'              => $price_lb,
        'sub_total'                 => $sumador_total,
        'tax_discount'              => $discount_value,
        'total_insured_value'       => $insured_value,
        'tax_insurance_value'       => $insurance_value,
        'tax_custom_tariffis_value' => $tariffs_value,
        'tax_value'                 => $tax_value,
        'declared_value'            => $declared_value_tax,
        'total_reexp'               => $reexpedicion_value,
        'total_declared_value'      => $total_valor_declarado,
        'total_fixed_value'         => $sum_fixed,
        'total_tax_discount'        => $total_descuento,
        'total_tax_insurance'       => $total_seguro,
        'total_tax_custom_tariffis' => $total_impuesto_aduanero,
        'total_tax'                 => $total_impuesto,
        'total_weight'              => (float) $o->total_weight, // preserve original manual weight
        'total_order'               => $total_envio,
    ));

    return array('total_order' => $total_envio, 'sub_total' => $sumador_total);
}

if (!defined('CDP_EDIT_LOCK_TTL')) {
    define('CDP_EDIT_LOCK_TTL', 120); // seconds a package stays locked without a heartbeat
}

/** Auto-create the per-package edit-lock table (once per request). */
function cdp_fsEnsureLockTable()
{
    static $done = false;
    if ($done) return;
    $db = new Conexion;
    $db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_package_edit_locks (
        order_id INT NOT NULL PRIMARY KEY,
        locked_by INT NOT NULL,
        locked_by_name VARCHAR(150) NULL,
        locked_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->cdp_execute();
    $done = true;
}

/** Current active lock holder for a package, or null. Clears expired locks. */
function cdp_fsLockHolder($order_id)
{
    cdp_fsEnsureLockTable();
    $db = new Conexion;
    $db->cdp_query("DELETE FROM cdb_package_edit_locks WHERE locked_at < (NOW() - INTERVAL " . (int) CDP_EDIT_LOCK_TTL . " SECOND)");
    $db->cdp_execute();
    $db->cdp_query("SELECT locked_by, locked_by_name FROM cdb_package_edit_locks WHERE order_id = :oid LIMIT 1");
    $db->bind(':oid', (int) $order_id);
    $db->cdp_execute();
    return $db->cdp_registro();
}

/**
 * Try to acquire (or refresh) the edit lock for a package.
 * @return array{ok:bool, by?:string}  ok=false when another user holds it.
 */
function cdp_fsAcquireLock($order_id, $user_id, $user_name)
{
    $holder = cdp_fsLockHolder($order_id);
    if ($holder && (int) $holder->locked_by !== (int) $user_id) {
        return ['ok' => false, 'by' => $holder->locked_by_name];
    }
    $db = new Conexion;
    if ($holder) {
        $db->cdp_query("UPDATE cdb_package_edit_locks SET locked_at = NOW() WHERE order_id = :oid");
        $db->bind(':oid', (int) $order_id);
        $db->cdp_execute();
    } else {
        $db->cdp_query("INSERT INTO cdb_package_edit_locks (order_id, locked_by, locked_by_name, locked_at)
                        VALUES (:oid, :uid, :uname, NOW())");
        $db->bind(':oid', (int) $order_id);
        $db->bind(':uid', (int) $user_id);
        $db->bind(':uname', $user_name);
        $db->cdp_execute();
    }
    return ['ok' => true];
}

/** Release a package lock (only if held by this user). */
function cdp_fsReleaseLock($order_id, $user_id)
{
    cdp_fsEnsureLockTable();
    $db = new Conexion;
    $db->cdp_query("DELETE FROM cdb_package_edit_locks WHERE order_id = :oid AND locked_by = :uid");
    $db->bind(':oid', (int) $order_id);
    $db->bind(':uid', (int) $user_id);
    $db->cdp_execute();
}

function cdp_insertCourierShipmentPackages($datos) {

    $db = new Conexion;

    $db->cdp_query("
    INSERT INTO cdb_add_order_item
    (
    order_id,
    order_item_description,
    order_item_quantity,
    order_item_weight,
    order_item_length,
    order_item_width,
    order_item_height,
    order_item_fixed_value,
    order_item_declared_value,
    custom_price,
    order_item_weight_group,
    priced_at
    )
    VALUES
    (
    :order_id,
    :order_item_description,
    :order_item_quantity,
    :order_item_weight,
    :order_item_length,
    :order_item_width,
    :order_item_height,
    :order_item_fixed_value,
    :order_item_declared_value,
    :custom_price,
    :weight_group,
    :priced_at
    )
  ");

    $db->bind(':order_id',   $datos["order_id"]);
    $db->bind(':order_item_description',  $datos["description"]);
    $db->bind(':order_item_quantity',  $datos["qty"]);
    $db->bind(':order_item_weight',  $datos["weight"]);
    $db->bind(':order_item_length',  $datos["length"]);
    $db->bind(':order_item_width',  $datos["width"]);
    $db->bind(':order_item_height',  $datos["height"]);
    $db->bind(':order_item_fixed_value',  $datos["fixed_value"]);
    $db->bind(':order_item_declared_value',  $datos["declared_value"]);
    $db->bind(':custom_price', isset($datos['custom_price']) ? (float) $datos['custom_price'] : null);
    // Financial-sheet pricing marks: preserved on courier_edit re-inserts so an
    // edit never wipes "priced together" groups or the priced_at audit mark.
    // (Requires financial_sheet_v2.sql §1 — deploy the migration BEFORE this code.)
    $db->bind(':weight_group', (isset($datos['weight_group']) && $datos['weight_group'] !== '') ? $datos['weight_group'] : null);
    $db->bind(':priced_at', (isset($datos['priced_at']) && $datos['priced_at'] !== '') ? $datos['priced_at'] : null);

    return  $db->cdp_execute();
}

function cdp_getPaymentMethodCourier($id) {
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_payment_methods WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}

function cdp_getSettingsCourier()
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_settings');

    $db->cdp_execute();

    return  $db->cdp_registro();
}

/**
 * Defaults from cdb_info_ship_default (id=1) for import/courier.
 * @return object|null logistics_default1, packaging_default2, courier_default3, service_default4, time_default5, pay_default6, payment_default7, status_default8
 */
function cdp_getInfoShipDefault()
{
    $db = new Conexion;
    $db->cdp_query("SELECT * FROM cdb_info_ship_default WHERE id = '1' LIMIT 1");
    $db->cdp_execute();
    return $db->cdp_registro();
}

/**
 * First branch office id and first office id for default agency/origin_off in import.
 * @return array ['agency'=>int,'origin_off'=>int]
 */
function cdp_getDefaultAgencyOrigin()
{
    $db = new Conexion;
    $db->cdp_query('SELECT id FROM cdb_branchoffices ORDER BY id ASC LIMIT 1');
    $db->cdp_execute();
    $branch = $db->cdp_registro();
    $db->cdp_query('SELECT id FROM cdb_offices ORDER BY id ASC LIMIT 1');
    $db->cdp_execute();
    $office = $db->cdp_registro();
    return [
        'agency'     => $branch ? (int)$branch->id : 0,
        'origin_off' => $office ? (int)$office->id : 0,
    ];
}

/**
 * Whether cdb_courier_track carries the optional flight_no / awb_no columns
 * (sql/air_journey_tracking.sql). Cached per request so writers include the
 * columns only when they exist — the migration is optional.
 */
function cdp_courierTrackHasFlightColumns()
{
    static $has = null;
    if ($has !== null) {
        return $has;
    }
    $has = false;
    try {
        $db = new Conexion;
        $db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_courier_track'
            AND COLUMN_NAME IN ('flight_no', 'awb_no')");
        $r = $db->cdp_registro();
        $has = $r && (int) $r->n === 2;
    } catch (Throwable $e) {
        $has = false;
    }
    return $has;
}

/**
 * Insert a tracking-history event. Optional keys flight_no / awb_no (air
 * journey) are written only when the columns exist.
 */
function cdp_insertCourierShipmentTrack($datos)
{

    $air_cols = cdp_courierTrackHasFlightColumns();
    $db = new Conexion;
    $db->cdp_query("
        INSERT INTO cdb_courier_track
        (order_id, order_track, comments, t_date, status_courier, office_id, user_id" . ($air_cols ? ", flight_no, awb_no" : "") . ")
        VALUES
        (:order_id, :order_track, :comments, :t_date, :status_courier, :office, :user_id" . ($air_cols ? ", :flight_no, :awb_no" : "") . ")
    ");

    if ($air_cols) {
        $fl = trim((string) ($datos['flight_no'] ?? ''));
        $aw = trim((string) ($datos['awb_no'] ?? ''));
        $db->bind(':flight_no', $fl !== '' ? $fl : null);
        $db->bind(':awb_no', $aw !== '' ? $aw : null);
    }
    $db->bind(':user_id',  $datos["user_id"]);
    $db->bind(':order_id', $datos["order_id"]);
    $db->bind(':order_track',  $datos["order_track"]);
    $db->bind(':t_date',  $datos["t_date"]);
    $db->bind(':status_courier', $datos["status_courier"]);
    $db->bind(':comments', $datos["comments"]);
    $db->bind(':office', $datos["office"]);

    return  $db->cdp_execute();
}

function cdp_getSenderCourier($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_users WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return $db->cdp_registro();
}

function cdp_getacceptCourier($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_users WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return $db->cdp_registro();
}

function cdp_getRecipientCourier($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_recipients WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return $db->cdp_registro();
}

function cdp_insertCourierShipmentUserHistory($datos)
{
    $db = new Conexion;
    $db->cdp_query("
                INSERT INTO cdb_order_user_history 
                (
                    user_id,
                    order_id,
                    order_track,
                    action,
                    date_history                   
                    )
                VALUES
                    (
                    :user_id,
                    :order_id,
                    :order_track,
                    :action,
                    :date_history
                    )
            ");

    $db->bind(':order_id', $datos["order_id"]);
    $db->bind(':order_track', $datos["order_track"]);
    $db->bind(':user_id', $datos["user_id"]);
    $db->bind(':action', $datos["action"]);
    $db->bind(':date_history',  $datos["date_history"]);

    return  $db->cdp_execute();
}

function cdp_insertNotification($datos)
{
    $db = new Conexion;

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
    $db->bind(':user_id', $datos["user_id"]);
    $db->bind(':order_id', $datos["order_id"]);
    $db->bind(':notification_description', $datos["notification_description"]);
    $db->bind(':shipping_type', $datos["shipping_type"]);
    $db->bind(':notification_date',  $datos["notification_date"]);

    $db->cdp_execute();
    return $db->dbh->lastInsertId();
}

/**
 * Resolve a country/state/city ID or raw text to a human-readable name.
 * Falls back to $legacyText when the lookup returns no match.
 * Returns '' when everything is empty or unresolvable.
 */
function cdp_resolveAddressName($idOrText, $lookupFn, $legacyText = '')
{
    if ($idOrText === null || $idOrText === '' || $idOrText === 0) {
        return (string)$legacyText;
    }
    $result = $lookupFn($idOrText);
    if ($result && !empty($result['data']) && !empty($result['data']->name)) {
        return $result['data']->name;
    }
    if ($legacyText !== '') {
        return (string)$legacyText;
    }
    return is_numeric($idOrText) ? '' : (string)$idOrText;
}

function cdp_getSenderAddress($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_senders_addresses WHERE id_addresses=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $row = $db->cdp_registro();
    if ($row) {
        return $row;
    }

    // Legacy fallback: cdb_users_multiple_addresses (raw text values)
    $db->cdp_query('SELECT * FROM cdb_users_multiple_addresses WHERE id_addresses=:id');
    $db->bind(':id', $id);
    $db->cdp_execute();
    $legacy = $db->cdp_registro();

    if (!$legacy) {
        return null;
    }

    $countryId = 0;
    $stateId = 0;
    $cityId = 0;

    $rawCountry = trim((string)($legacy->country ?? ''));
    $rawState = trim((string)($legacy->state ?? ''));
    $rawCity = trim((string)($legacy->city ?? ''));

    if ($rawCountry !== '') {
        $db->cdp_query('SELECT id FROM cdb_countries WHERE LOWER(name) = LOWER(:name) LIMIT 1');
        $db->bind(':name', $rawCountry);
        $db->cdp_execute();
        $match = $db->cdp_registro();
        $countryId = $match ? (int)$match->id : 0;
    }

    if ($rawState !== '') {
        $db->cdp_query('SELECT id FROM cdb_states WHERE LOWER(name) = LOWER(:name) LIMIT 1');
        $db->bind(':name', $rawState);
        $db->cdp_execute();
        $match = $db->cdp_registro();
        $stateId = $match ? (int)$match->id : 0;
    }

    if ($rawCity !== '') {
        $db->cdp_query('SELECT id FROM cdb_cities WHERE LOWER(name) = LOWER(:name) LIMIT 1');
        $db->bind(':name', $rawCity);
        $db->cdp_execute();
        $match = $db->cdp_registro();
        $cityId = $match ? (int)$match->id : 0;
    }

    $fallback = new stdClass();
    $fallback->id_addresses = $legacy->id_addresses ?? $id;
    $fallback->user_id = $legacy->user_id ?? null;
    $fallback->address = $legacy->address ?? '';
    $fallback->zip_code = $legacy->zip_code ?? ($legacy->postal ?? '');
    $fallback->country = $countryId ? $countryId : $rawCountry;
    $fallback->state = $stateId ? $stateId : $rawState;
    $fallback->city = $cityId ? $cityId : $rawCity;
    $fallback->legacy_country = $rawCountry;
    $fallback->legacy_state = $rawState;
    $fallback->legacy_city = $rawCity;

    return $fallback;
}

function cdp_getRecipientAddress($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_recipients_addresses WHERE id_addresses=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}


function cdp_getorderitemcategory($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_category WHERE id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}

/**
 * Lista todas las categorías (modos de envío) para plantillas/import.
 * @return array [{id, name_item}, ...]
 */
function cdp_getAllCategories()
{
    $db = new Conexion;
    $db->cdp_query('SELECT id, name_item FROM cdb_category ORDER BY name_item');
    $db->cdp_execute();
    $rows = $db->cdp_registros();
    return is_array($rows) ? $rows : [];
}

function cdp_insertCourierShipmentAddresses($datos)
{
    $db = new Conexion;
    $db->cdp_query("
                    INSERT INTO cdb_address_shipments
                    (
                        order_id,
                        order_track,
                        sender_country,
                        sender_state,
                        sender_city,
                        sender_zip_code,
                        sender_address,
                        recipient_country,
                        recipient_state,
                        recipient_city,
                        recipient_zip_code,
                        recipient_address
                    )
                    VALUES
                        (
                        :order_id,    
                        :order_track,
                        :sender_country,
                        :sender_state,
                        :sender_city,
                        :sender_zip_code,
                        :sender_address,
                        :recipient_country,
                        :recipient_state,
                        :recipient_city,
                        :recipient_zip_code,                
                        :recipient_address
                        )
                ");

    $db->bind(':order_id',  $datos["order_id"]);
    $db->bind(':order_track',  $datos["order_track"]);
    $db->bind(':sender_country',   $datos["sender_country"]);
    $db->bind(':sender_state',  $datos["sender_state"]);
    $db->bind(':sender_city',  $datos["sender_city"]);
    $db->bind(':sender_zip_code',   $datos["sender_zip_code"]);
    $db->bind(':sender_address',  $datos["sender_address"]);
    $db->bind(':recipient_country',   $datos["recipient_country"]);
    $db->bind(':recipient_state',   $datos["recipient_state"]);
    $db->bind(':recipient_city',   $datos["recipient_city"]);
    $db->bind(':recipient_zip_code',   $datos["recipient_zip_code"]);
    $db->bind(':recipient_address',  $datos["recipient_address"]);

    return  $db->cdp_execute();
}


// ===========================================================
//  CUSTOMERS PACKAGES
// ===========================================================

function cdp_insertCustomerPackagesItems($datos)
{

    $db = new Conexion;

    $db->cdp_query("
        INSERT INTO cdb_customers_packages_detail 
        (
        order_id,
        order_item_description,
        order_item_quantity,
        order_item_weight,
        order_item_length,
        order_item_width,
        order_item_height,
        order_item_fixed_value,
        order_item_declared_value
                        
        )
        VALUES 
        (
        :order_id,
        :order_item_description,
        :order_item_quantity,
        :order_item_weight,
        :order_item_length,
        :order_item_width,
        :order_item_height,
        :order_item_fixed_value,
        :order_item_declared_value               
        )
    ");


    $db->bind(':order_id',   $datos["order_id"]);
    $db->bind(':order_item_description',  $datos["description"]);
    $db->bind(':order_item_quantity',  $datos["qty"]);
    $db->bind(':order_item_weight',  $datos["weight"]);
    $db->bind(':order_item_length',  $datos["length"]);
    $db->bind(':order_item_width',  $datos["width"]);
    $db->bind(':order_item_height',  $datos["height"]);
    $db->bind(':order_item_fixed_value',  $datos["fixed_value"]);
    $db->bind(':order_item_declared_value',  $datos["declared_value"]);

    return  $db->cdp_execute();
}

function cdp_updateCustomerPackagesTotals($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_customers_packages SET
    
    tax_value=:tax_value,
    tax_discount=:tax_discount,
    tax_insurance_value=:tax_insurance_value,
    total_insured_value=:total_insured_value,
    tax_custom_tariffis_value=:tax_custom_tariffis_value,
    value_weight=:value_weight,
    declared_value=:declared_value,
    total_weight=:total_weight,
    sub_total=:sub_total,
    total_tax_insurance=:total_tax_insurance,
    total_tax_custom_tariffis=:total_tax_custom_tariffis,
    total_tax=:total_tax,
    total_declared_value=:total_declared_value,
    total_fixed_value=:total_fixed_value,
    total_tax_discount=:total_tax_discount,
    total_reexp=:total_reexp,
    total_order=:total_order        

        where order_id  = :order_id
    ');

    $db->bind(':order_id', $datos['order_id']);
    $db->bind(':tax_value', $datos['tax_value']);
    $db->bind(':tax_discount', $datos['tax_discount']);
    $db->bind(':tax_insurance_value', $datos['tax_insurance_value']);
    $db->bind(':value_weight', $datos['value_weight']);
    $db->bind(':sub_total', $datos['sub_total']);
    $db->bind(':total_insured_value', $datos['total_insured_value']);
    $db->bind(':tax_custom_tariffis_value', $datos['tax_custom_tariffis_value']);
    $db->bind(':declared_value', $datos['declared_value']);
    $db->bind(':total_reexp', $datos['total_reexp']);
    $db->bind(':total_declared_value', $datos['total_declared_value']);
    $db->bind(':total_fixed_value', $datos['total_fixed_value']);
    $db->bind(':total_tax_discount', $datos['total_tax_discount']);
    $db->bind(':total_tax_insurance', $datos['total_tax_insurance']);
    $db->bind(':total_tax_custom_tariffis', $datos['total_tax_custom_tariffis']);
    $db->bind(':total_tax', $datos['total_tax']);
    $db->bind(':total_weight', $datos['total_weight']);
    $db->bind(':total_order', $datos['total_order']);

    return $db->cdp_execute();
}


function cdp_insertCustomerPackages($datos) {
    $db = new Conexion;
 
    // ===== VALIDATION: Ensure required fields exist =====
    $required_fields = [
        'user_id', 'order_prefix', 'order_no', 'agency', 'origin_off',
        'sender_id', 'sender_address_id', 'order_package', 'order_courier',
        'order_service_options', 'order_deli_time', 'status_courier',
        'order_date', 'order_datetime', 'status_invoice', 'driver_id', 'volumetric_percentage'
    ];
 
    foreach ($required_fields as $field) {
        if (!isset($datos[$field])) {
            error_log("ERROR: Missing required field in cdp_insertCustomerPackages: {$field}");
            return null;
        }
    }
 
    try {
        $db->cdp_query("
            INSERT INTO cdb_customers_packages 
            (
                user_id,
                order_prefix,
                order_no,
                order_date,
                sender_id,
                sender_address_id,
                receiver_id,
                receiver_address_id,
                volumetric_percentage,
                order_datetime,
                agency,
                origin_off,
                order_item_category, 
                order_package,
                order_courier,
                order_service_options,
                order_deli_time,
                order_pay_mode,
                order_payment_method,
                status_courier,
                driver_id,
                status_invoice,
                tracking_purchase,
                provider_purchase,
                price_purchase,
                notify_whatsapp_sender,
                recipient_type,
                is_prealert
            )
            VALUES
            (
                :user_id,
                :order_prefix,
                :order_no,
                :order_date,
                :sender_id,
                :sender_address_id,
                :receiver_id,
                :receiver_address_id,
                :volumetric_percentage,
                :order_datetime,
                :agency,
                :origin_off,
                :order_item_category, 
                :order_package,
                :order_courier,
                :order_service_options,
                :order_deli_time,
                :order_pay_mode,
                :order_payment_method,
                :status_courier,
                :driver_id,
                :status_invoice,
                :tracking_purchase,
                :provider_purchase,
                :price_purchase,
                :notify_whatsapp_sender,
                :recipient_type,
                :is_prealert
            )
        ");
 
        // ===== BIND ALL PARAMETERS =====
        $db->bind(':user_id',  $datos['user_id']);
        $db->bind(':order_prefix',  $datos['order_prefix']);
        $db->bind(':order_no', $datos["order_no"]);
        $db->bind(':agency',  $datos["agency"]);
        $db->bind(':origin_off',  $datos["origin_off"]);
        $db->bind(':sender_id',  $datos["sender_id"]);
        $db->bind(':sender_address_id',  $datos["sender_address_id"]);
        // CRITICAL FIX: Map recipient_id from POST to receiver_id in database
        $db->bind(':receiver_id',  $datos["recipient_id"] ?? 0);
        $db->bind(':receiver_address_id',  $datos["recipient_address_id"] ?? 0);
        $db->bind(':order_item_category',  cdp_shipTypeEnforce($datos["order_item_category"] ?? 0, 'sea'));
        $db->bind(':order_courier',  $datos["order_courier"]);
        $db->bind(':order_service_options',  $datos["order_service_options"]);
        $db->bind(':order_deli_time',  $datos["order_deli_time"]);
        $db->bind(':order_pay_mode',  $datos["order_payment_method"] ?? 0);
        $db->bind(':order_payment_method',  $datos["order_payment_method"] ?? 0);
        $db->bind(':status_courier',  $datos["status_courier"]);
        $db->bind(':driver_id',  $datos["driver_id"]);
        $db->bind(':order_datetime',  $datos['order_datetime']);
        $db->bind(':order_date',  $datos['order_date']);
        $db->bind(':order_package',  $datos["order_package"]);
        $db->bind(':status_invoice',   $datos["status_invoice"]);
        $db->bind(':volumetric_percentage',   $datos["volumetric_percentage"]);
        $db->bind(':tracking_purchase',  $datos["tracking_purchase"] ?? null);
        $db->bind(':provider_purchase',  $datos["provider_purchase"] ?? null);
        $db->bind(':price_purchase',  $datos["price_purchase"] ?? null);
        $db->bind(':notify_whatsapp_sender',  $datos["notify_whatsapp_sender"] ?? 0);
        // CRITICAL FIX: Bind recipient_type (NOT NULL column)
        $db->bind(':recipient_type',  $datos["recipient_type"] ?? 'recipient');
        $db->bind(':is_prealert',  $datos['is_prealert'] ?? 0);
 
        // ===== EXECUTE INSERT =====
        $execute_result = $db->cdp_execute();
 
        if (!$execute_result) {
            error_log("ERROR: cdp_execute() failed for INSERT cdb_customers_packages");
            cdp_logPackageSaveFailure($datos, $db ?? null);
            return null;
        }
 
        // ===== GET LAST INSERT ID =====
        $lastId = $db->dbh->lastInsertId();
        
        if (!$lastId || $lastId === 0 || $lastId === '0') {
            error_log("ERROR: lastInsertId() returned invalid value: " . var_export($lastId, true));
            cdp_logPackageSaveFailure($datos, $db ?? null);
            return null;
        }
 
        // ===== VERIFY RECORD WAS ACTUALLY INSERTED =====
        // CRITICAL FIX: Primary key is 'order_id' (NOT 'id')
        $verify_db = new Conexion;
        $verify_db->cdp_query("SELECT order_id FROM cdb_customers_packages WHERE order_id = :id LIMIT 1");
        $verify_db->bind(':id', $lastId);
        $verify_db->cdp_execute();
        $verify_row = $verify_db->cdp_registro();
 
        if (!$verify_row) {
            error_log("CRITICAL ERROR: Insert returned ID {$lastId} but record not found in cdb_customers_packages!");
            cdp_logPackageSaveFailure($datos, $db ?? null);
            return null;
        }
 
        error_log("SUCCESS: Shipment created with ID: {$lastId}");
        return $lastId;
 
    } catch (Exception $e) {
        error_log("EXCEPTION in cdp_insertCustomerPackages: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        cdp_logPackageSaveFailure($datos, $db ?? null);
        return null;
    }
}

// A failed package save: which order and which error, never the customer's details.
function cdp_logPackageSaveFailure($datos, $db = null)
{
    error_log('Package not saved: order ' . ($datos['order_prefix'] ?? '') . ($datos['order_no'] ?? '')
        . ', sender id ' . (int) ($datos['sender_id'] ?? 0)
        . ', database error: ' . ($db instanceof Conexion && $db->cdp_error() !== '' ? $db->cdp_error() : 'none reported'));
}

function cdp_getCustomerPackage($id)
{
    $db = new Conexion;

    $db->cdp_query('SELECT * FROM cdb_customers_packages WHERE order_id=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}

function cdp_deleteCustomersPackagesItems($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_customers_packages_detail WHERE order_id=:id');
    $db->bind(':id', $id);

    // Rewritten on save (the new list is inserted next): not a deletion for the recycle bin.
    if (function_exists('rb_pause')) {
        rb_pause();
    }
    $ok = $db->cdp_execute();
    if (function_exists('rb_resume')) {
        rb_resume();
    }
    return $ok;
}


function cdp_updateCustomerPackages($datos)
{
    $db = new Conexion;

    $db->cdp_query("
        UPDATE  cdb_customers_packages SET   

        agency =:agency,
        origin_off =:origin_off,
        sender_id =:sender_id,
        sender_address_id=:sender_address_id,
        tracking_purchase=:tracking_purchase,
        provider_purchase=:provider_purchase,
        price_purchase=:price_purchase,
        order_package =:order_package,
        order_item_category =:order_item_category,
        order_courier =:order_courier,
        order_service_options =:order_service_options,
        order_deli_time =:order_deli_time,                   
        status_courier =:status_courier

        WHERE
        order_id=:order_id
");

    $db->bind(':agency',  $datos["agency"]);
    $db->bind(':origin_off',  $datos["origin_off"]);
    $db->bind(':sender_id',  $datos["sender_id"]);
    $db->bind(':sender_address_id',  $datos["sender_address_id"]);
    $db->bind(':tracking_purchase',  $datos["tracking_purchase"]);
    $db->bind(':provider_purchase',  $datos["provider_purchase"]);
    $db->bind(':price_purchase',  $datos["price_purchase"]);
    $db->bind(':order_package',  $datos["order_package"]);
    $db->bind(':order_item_category',  cdp_shipTypeKeep($datos["order_item_category"] ?? 0, 'cdb_customers_packages', (int) $datos['order_id'], 'sea'));
    $db->bind(':order_courier',  $datos["order_courier"]);
    $db->bind(':order_service_options',  $datos["order_service_options"]);
    $db->bind(':order_deli_time',  $datos["order_deli_time"]);
    $db->bind(':status_courier',  $datos["status_courier"]);
    $db->bind(':order_id',  $datos['order_id']);

    return $db->cdp_execute();
}


function cdp_updatedPreAlertPackage($pre_alert_id)
{
    $db = new Conexion;

    $db->cdp_query("
        UPDATE  cdb_pre_alert SET   
        is_package =:is_package

        WHERE pre_alert_id=:pre_alert_id          
");

    $db->bind(':pre_alert_id',  $pre_alert_id);
    $db->bind(':is_package', '1');


    return $db->cdp_execute();
}

function cdp_getPreAlertByTracking($tracking)
{
    $db = new Conexion;
    $db->cdp_query("SELECT tracking FROM cdb_pre_alert WHERE tracking = :tracking");
    $db->bind(':tracking', $tracking);
    $db->cdp_execute();

    return  $db->cdp_registro();
}


function cdp_updateItemConsolidatePackages($datos)
{

    $db = new Conexion;

    // The package rows (cdb_customers_packages) carry order_id / is_consolidate;
    // cdb_consolidate_packages has neither column, so the old target always failed.
    $db->cdp_query("UPDATE cdb_customers_packages SET                
           
            is_consolidate ='0'          

            where  order_id=:id      
        ");



    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_updateConsolidateDeletePackages($id)
{

    $db = new Conexion;

    // The package rows (cdb_customers_packages) carry order_id / is_consolidate;
    // cdb_consolidate_packages has neither column, so the old target always failed.
    $db->cdp_query("UPDATE cdb_customers_packages SET                
           
            is_consolidate ='0'          

            where  order_id=:id      
        ");



    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function cdp_getItemdeleteConsolidatePackages($datos)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate_packages_detail WHERE consolidate_id=:id');

    $db->bind(':id', $datos['id']);

    $db->cdp_execute();

    $data = $db->cdp_registros();

    return $data;
}


function cdp_deleteItemConsolidatePackages($datos)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM cdb_consolidate_packages_detail WHERE order_id=:id');
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function cdp_getConsolidatePrintMultiplePackage($id)
{
    $db = new Conexion;


    $db->cdp_query('SELECT * FROM cdb_consolidate_packages WHERE c_no=:id');

    $db->bind(':id', $id);

    $db->cdp_execute();

    $data = $db->cdp_registro();
    $rowCount = $db->cdp_rowCount();

    $datos = [
        'data' => $data,
        'rowCount' => $rowCount
    ];

    return $datos;
}


function updateApiWhatsConfig($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_settings SET
    
            api_ws_url =:api_ws_url,                
            api_ws_token =:api_ws_token,            
            active_whatsapp =:active_whatsapp                
        ');
    $db->bind(':api_ws_url', $datos['api_ws_url']);
    $db->bind(':api_ws_token', $datos['api_ws_token']);
    $db->bind(':active_whatsapp', $datos['active_whatsapp']);
    return $db->cdp_execute();
}


function updateTemplatesWhatsaApp($datos)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE whatsapp_templates SET
          title=:title,
          description=:description,
          body=:body  
         where id=:id');


    $db->bind(':title', $datos['title']);
    $db->bind(':description', $datos['description']);
    $db->bind(':body', $datos['body']);
    $db->bind(':id', $datos['id']);

    return $db->cdp_execute();
}


function addTemplatesWhatsaApp($datos)
{
    $db = new Conexion;

    $db->cdp_query(
        'INSERT INTO whatsapp_templates
     (
          title,
          description,
          body       
    )
    VALUES (
      :title,
      :description,
      :body
      )'
    );


    $db->bind(':title', $datos['title']);
    $db->bind(':description', $datos['description']);
    $db->bind(':body', $datos['body']);

    return $db->cdp_execute();
}


function getWhatAppTemplates($id)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM whatsapp_templates WHERE  id=:id");
    $db->bind(':id', $id);
    $db->cdp_execute();
    return $result = $db->cdp_registro();
}


function deleteTemplateWhatsApp($id)
{
    $db = new Conexion;

    $db->cdp_query('DELETE  FROM whatsapp_templates WHERE id=:id');
    $db->bind(':id', $id);

    return $db->cdp_execute();
}


function getDefaultTemplateActiveWhatsApp($id)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM default_notification_templates WHERE id =:id");

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}


function getTemplateWhatsApp($id)
{
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM whatsapp_templates WHERE id =:id");

    $db->bind(':id', $id);

    $db->cdp_execute();

    return  $db->cdp_registro();
}


function updateDefaultTemplateWhatsApp($datos)
{

    $db = new Conexion;

    $db->cdp_query('UPDATE default_notification_templates SET
    
            id_template =:id_template,
            active =:active
            WHERE id=:id            
            
        ');


    $db->bind(':id_template', $datos['id_template']);
    $db->bind(':active', $datos['active']);
    $db->bind(':id', $datos['id']);




    return $db->cdp_execute();
}

function updateCourierStatusFromTracking($status, $order_id)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_add_order SET    
            status_courier =:status_courier                    
            where  order_id=:order_id     
        ');

    $db->bind(':status_courier', $status);
    $db->bind(':order_id', $order_id);

    return $db->cdp_execute();
}


function insertCourierShipmentTrack($datos)
{

    $db = new Conexion;
    $db->cdp_query("
        INSERT INTO cdb_courier_track 
        (
            order_track, 
            comments,                                  
            t_date,
            status_courier,
            office_id,
            user_id
            )
        VALUES
            (
            :order_track, 
            :comments,                                     
            :t_date,
            :status_courier,
            :office,                   
            :user_id
            )
    ");

    $db->bind(':user_id',  $datos["user_id"]);
    $db->bind(':order_track',  $datos["order_track"]);
    $db->bind(':t_date',  $datos["t_date"]);
    $db->bind(':status_courier', $datos["status_courier"]);
    $db->bind(':comments', $datos["comments"]);
    $db->bind(':office', $datos["office"]);

    return  $db->cdp_execute();
}


/**
 * Hand a shipment over, only from the status the caller read ('was'). Returns the rows changed
 * (0 = already in that status or changed by someone else) or false when the database refused.
 */
function updateCourierStatusDelivered($data)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_add_order SET
            status_courier = :status_courier,
            person_receives = :person_receives,
            photo_delivered = :photo_delivered
            WHERE order_id = :order_id AND status_courier <=> :was AND status_courier <> :status_same
        ');

    $db->bind(':status_courier', $data['status_courier']);
    $db->bind(':status_same', $data['status_courier']);
    $db->bind(':person_receives', $data['person_receives']);
    $db->bind(':order_id', $data['shipment_id']);
    $db->bind(':photo_delivered', $data['photo_delivered']);
    $db->bind(':was', $data['was']);

    return $db->cdp_execute() === false ? false : $db->cdp_rowCount();
}


function updateCustomerPackagesStatusFromTracking($status, $order_id)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_customers_packages SET    
            status_courier =:status_courier                    
            where  order_id=:order_id     
        ');

    $db->bind(':status_courier', $status);
    $db->bind(':order_id', $order_id);

    return $db->cdp_execute();
}


function updateCustomerPackagesStatusDelivered($data)
{
    $db = new Conexion;

    $db->cdp_query('UPDATE cdb_customers_packages SET    
                         
    status_courier =:status_courier,
    person_receives=:person_receives,
    photo_delivered=:photo_delivered
    where  order_id=:order_id      
');

    $db->bind(':status_courier', $data['status_courier']);
    $db->bind(':person_receives', $data['person_receives']);
    $db->bind(':order_id', $data['shipment_id']);
    $db->bind(':photo_delivered', $data['photo_delivered']);


    return $db->cdp_execute();
}

function cdp_insertPackageTracking($order_id, $user_id, $tracking_number, $estimated_eta) {
    $db = new Conexion;

    $db->cdp_query('INSERT INTO cdb_package_tracking_number
        (
            order_id,
            user_id,
            tracking_number,
            estimated_eta
        )
        VALUES (
            :order_id,
            :user_id,
            :tracking_number,
            :estimated_eta
        )');

    $db->bind(':order_id', $order_id);
    $db->bind(':user_id', $user_id);
    $db->bind(':tracking_number', $tracking_number);
    $db->bind(':estimated_eta', $estimated_eta);

    return $db->cdp_execute();
}

function cdp_getPackageTracking($order_id) {
    $db = new Conexion;

    $db->cdp_query("SELECT * FROM cdb_package_tracking_number WHERE order_id = :order_id ORDER BY (COALESCE(TRIM(tracking_number), '') = ''), id DESC LIMIT 1");
    $db->bind(':order_id', $order_id);

    return $db->cdp_registro();
}

/**
 * Package tracking row for an AIR shipment, falling back to the legacy
 * cdb_add_order.tracking_num column when no cdb_package_tracking_number row
 * exists (old-system data, ~40k orders). Reads only — writes keep going to the
 * new table via cdp_updatePackageTracking, which inserts a row on first edit.
 */
function cdp_getPackageTrackingLegacyAware($order_id) {
    $row = cdp_getPackageTracking((int) $order_id);

    if (!$row) {
        $row = (object) array(
            'order_id'        => (int) $order_id,
            'user_id'         => null,
            'tracking_number' => null,
            'estimated_eta'   => null,
        );
    }
    // cdb_add_order.tracking_num only exists on installations upgraded from the
    // old system; without the guard the lookup fails on a fresh schema.
    static $hasLegacyTrk = null;
    if ($hasLegacyTrk === null && empty($row->tracking_number)) {
        $db = new Conexion;
        $db->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_add_order' AND COLUMN_NAME = 'tracking_num'");
        $db->cdp_execute();
        $hasLegacyTrk = (int) ($db->cdp_registro()->n ?? 0) > 0;
    }
    if (empty($row->tracking_number) && $hasLegacyTrk) {
        $db = new Conexion;
        $db->cdp_query('SELECT tracking_num FROM cdb_add_order WHERE order_id = :order_id LIMIT 1');
        $db->bind(':order_id', (int) $order_id);
        $legacy = $db->cdp_registro();
        if ($legacy && !empty($legacy->tracking_num)) {
            $row->tracking_number = $legacy->tracking_num;
        }
    }
    // Shipments made from a pre-alert keep the shop's number on the order itself.
    if (in_array(trim((string) $row->tracking_number), ['', '0'], true)) {
        $db = new Conexion;
        $db->cdp_query('SELECT tracking_purchase FROM cdb_add_order WHERE order_id = :order_id LIMIT 1');
        $db->bind(':order_id', (int) $order_id);
        $o = $db->cdp_registro();
        $n = $o ? trim((string) $o->tracking_purchase) : '';
        if ($n !== '' && $n !== '0') $row->tracking_number = $n;
    }
    return $row;
}

/**
 * ETA for display. Uses the manually-entered estimated_eta when present,
 * otherwise falls back to the delivery-time label (cdb_delivery_time.delitime)
 * resolved from the order's order_deli_time — mirroring how the legacy system
 * derived the ETA for packages and consolidations.
 *
 * @param string|null     $estimated_eta   value from cdb_package_tracking_number
 * @param int|string|null $order_deli_time  the order's order_deli_time id
 * @return string  the ETA to display, or 'N/A'
 */
function cdp_etaOrDelivery($estimated_eta, $order_deli_time = null)
{
    if (!empty($estimated_eta)) {
        return $estimated_eta;
    }
    if (!empty($order_deli_time)) {
        static $names = null; // a handful of names, asked for once per row in lists and exports
        if ($names === null) {
            $names = array();
            $db = new Conexion;
            $db->cdp_query("SELECT id, delitime FROM cdb_delivery_time");
            foreach ($db->cdp_registros() ?: array() as $r) {
                $names[(int) $r->id] = $r->delitime;
            }
        }
        if (!empty($names[(int) $order_deli_time])) {
            return $names[(int) $order_deli_time];
        }
    }
    return 'N/A';
}

function cdp_updatePackageTracking($order_id, $user_id, $tracking_number = null, $estimated_eta = null) {
    $db = new Conexion;
    $tracking = cdp_getPackageTracking($order_id);

    $trackingNumberProvided = func_num_args() >= 2 && $tracking_number !== null;
    $etaProvided = func_num_args() >= 3 && $estimated_eta !== null;

    // Nothing to save
    if (!$trackingNumberProvided && !$etaProvided) {
        return false;
    }

    // If no row exists yet, insert one
    if (!$tracking) {
        $sql = 'INSERT INTO cdb_package_tracking_number (order_id, user_id, tracking_number, estimated_eta) VALUES (:order_id, :user_id, :tracking_number, :estimated_eta)';

        $db->cdp_query($sql);
        $db->bind(':order_id', $order_id);
        $db->bind(':user_id', $user_id);
        $db->bind(':tracking_number', $trackingNumberProvided ? $tracking_number : null);
        $db->bind(':estimated_eta', $etaProvided ? $estimated_eta : null);

        return $db->cdp_execute();
    }

    // Otherwise update only changed fields
    $fields = [];
    $params = [':order_id' => $order_id];

    if ($trackingNumberProvided && $tracking->tracking_number != $tracking_number) {
        $fields[] = 'tracking_number = :tracking_number';
        $params[':tracking_number'] = $tracking_number;
    }

    if ($etaProvided && $tracking->estimated_eta != $estimated_eta) {
        $fields[] = 'estimated_eta = :estimated_eta';
        $params[':estimated_eta'] = $estimated_eta;
    }

    if (empty($fields)) {
        return true;
    }

    // A shipment can have several numbers (one row each): only the row that was shown is changed.
    $sql = 'UPDATE cdb_package_tracking_number SET ' . implode(', ', $fields) . ' WHERE order_id = :order_id AND tracking_number <=> :old_number';
    $params[':old_number'] = $tracking->tracking_number;
    $db->cdp_query($sql);

    foreach ($params as $key => $value) {
        $db->bind($key, $value);
    }

    return $db->cdp_execute();
}

function cdp_updateUserStatus4234sf($userId, $status)
{
    $db = new Conexion;

    // Prepare the update query
    $db->cdp_query('UPDATE cdb_users SET active = :active WHERE id = :id');
    
    // Bind parameters
    $db->bind(':active', $status);
    $db->bind(':id', $userId);

    // Execute and return the result
    return $db->cdp_execute();
}

function approveUser($id) {
    $db = new Conexion;

    // Update both 'approve' and 'active' columns
    $db->cdp_query("UPDATE cdb_users SET
            approve = :approve,
            active = :active
            WHERE id = :id
        ");
    
    $db->bind(':id', $id);
    $db->bind(':approve', 1);
    $db->bind(':active', 1);

    if ($db->cdp_execute()) {
        return true;
    } else {
        return false;
    }
}

function cdp_insertDocumentUpdateHistory($datos) {
    $db = new Conexion;
    $db->cdp_query("
                INSERT INTO cdb_profile_update_history 
                (
                    user_id,
                    update_by,
                    prev_document,
                    remarks,
                    datetime       
                    )
                VALUES
                    (
                    :user_id,
                    :update_by,
                    :prev_document,
                    :remarks,
                    :datetime
                    )
            ");

    $db->bind(':user_id', $datos["user_id"]);
    $db->bind(':update_by', $datos["update_by"]);
    $db->bind(':prev_document', $datos["prev_document"]);
    $db->bind(':remarks', $datos["remarks"]);
    $db->bind(':datetime', $datos["datetime"]);

    return  $db->cdp_execute();
}

function cdp_insertAvatarUpdateHistory($datos) {
    $db = new Conexion;
    $db->cdp_query("
                INSERT INTO cdb_profile_update_history 
                (
                    user_id,
                    update_by,
                    prev_document,
                    remarks,
                    datetime       
                    )
                VALUES
                    (
                    :user_id,
                    :update_by,
                    :prev_document,
                    :remarks,
                    :datetime
                    )
            ");

    $db->bind(':user_id', $datos["user_id"]);
    $db->bind(':update_by', $datos["update_by"]);
    $db->bind(':prev_document', $datos["prev_document"]);
    $db->bind(':remarks', $datos["remarks"]);
    $db->bind(':datetime', $datos["datetime"]);

    return  $db->cdp_execute();
}
