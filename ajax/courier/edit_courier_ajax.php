<?php
ini_set('display_errors', 0);

require_once("../../loader.php");
require_once __DIR__ . '/../../helpers/sl_auth.php';
require_once("../../helpers/querys.php");
// Message source for the message log and the transport gate (helpers/comms_gate.php),
// named here rather than read from this endpoint's file name.
require_once(__DIR__ . '/../../helpers/comms_gate.php');
if (function_exists('cdp_msgSetContext')) {
    cdp_msgSetContext(['source' => 'shipment_updated', 'source_label' => 'Shipment Updated', 'entity_type' => 'shipment']);
}
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/uploads.php');
require_login();
notify_after_response(); // email + WhatsApp go out after the response (helpers/after_response.php)
require_permission('view_shipment_list');
require_once(__DIR__ . '/../../helpers/video_files.php');
cdp_purgeDeliveredVideosLater();   // videos of delivered packages are deleted after the response
require_once("../../helpers/phpmailer/class.phpmailer.php");
require_once("../../helpers/phpmailer/class.smtp.php");
require_once("../notify_whatsapp/api_whatsapp_service_v2.php");
require_once("../notify_sms/api_sms_service.php");

$user   = new User;
$core   = new Core;
$errors = array();

// view_shipment_list (the only permission checked above) is also granted to
// customers, drivers and agency users, and the shipment id comes from the
// request: without this check any of them could edit any shipment.
// Below staff rank the caller needs the same permission as the page
// ('edit_shipment') and the shipment must be theirs (sender or driver) or
// their agency's.
require_once(__DIR__ . '/../../helpers/rbac.php');

// Canonical recipient type for everyone. cdp_sanitize() is not idempotent (stripslashes), so
// writing the sanitised string back let 'us\\er' be checked below as a cdb_recipients id and
// then, sanitised again further down, loaded as 'user' (another user's name and address on this
// shipment). Further down only 'user' vs anything else matters, so this keeps behaviour.
// 'customer' (SL customer pickups, ajax/sl/pickup_ajax.php) stores a cdb_users id and one of the
// sender's cdb_senders_addresses ids, exactly like 'user', so it takes the 'user' path: checking it
// as a cdb_recipients id refused legitimate edits and loaded an unrelated recipient. The type is
// persisted with the recipient by the UPDATE below ($scopePersistType). When the field is not posted, or posted empty (as
// accept_pickup_ajax.php treats it), use the stored type (as the fallbacks further down used to)
// instead of assuming 'recipient'.
$scopeTypeDb = new Conexion;
$scopeTypeDb->cdp_query("SELECT recipient_type FROM cdb_add_order WHERE order_id = :id LIMIT 1");
$scopeTypeDb->bind(':id', (int) ($_POST['order_id'] ?? 0));
$scopeTypeDb->cdp_execute();
$scopeTypeRow = $scopeTypeDb->cdp_registro();
$scopeStoredRawType = (string) ($scopeTypeRow->recipient_type ?? 'recipient');
$scopeStoredType = in_array($scopeStoredRawType, ['user', 'customer'], true) ? 'user' : 'recipient';
if (isset($_POST['recipient_type']) && $_POST['recipient_type'] !== '') {
    $scopeRawType = cdp_sanitize($_POST['recipient_type']);
} else {
    $scopeRawType = $scopeStoredRawType;
}
$scopeType = in_array($scopeRawType, ['user', 'customer'], true) ? 'user' : 'recipient';
$_POST['recipient_type'] = $scopeType;

$scopeUser = $user->cdp_getUserData();
$scopeCheckParties = false;
if (cdp_roleRankById((int) ($scopeUser->userlevel ?? 0)) < 2) {
    $scopeId = (int) ($_POST['order_id'] ?? 0);
    $scopeDb = new Conexion;
    $scopeDb->cdp_query("SELECT sender_id, driver_id, agency FROM cdb_add_order WHERE order_id = :id LIMIT 1");
    $scopeDb->bind(':id', $scopeId);
    $scopeDb->cdp_execute();
    $scopeRow = $scopeDb->cdp_registro();
    $scopeUid = (int) ($_SESSION['userid'] ?? 0);
    $scopeCtx = cdp_getAgencyContext();
    // Agency users (rank 1, not drivers), seed or custom role: the agency the add endpoints book
    // under first (restricted context agency, else name_off branch, else users.agency_id), plus the
    // other two so rows the lists show (cdp_ajaxListScopeSql: name_off first) stay editable.
    // Before, only seed level 6 got the name_off branch, so a custom agency role could create and
    // list a shipment but got a 403 editing it. Customers and drivers match as sender/driver only.
    $scopeLevelMe = (int) ($scopeUser->userlevel ?? 0);
    $scopeAgencies = [];
    if (cdp_roleRankById($scopeLevelMe) === 1 && $scopeLevelMe !== 3 && !cdp_roleHasFlag($scopeLevelMe, 'is_driver')) {
        $scopeBranch = (int) cdp_getAgencyBranchIdForUser($scopeUser->name_off ?? '');
        $scopeCtxAgency = !empty($scopeCtx['is_restricted']) ? (int) ($scopeCtx['agency_id'] ?? 0) : 0;
        $scopeAgencies = array_values(array_unique(array_filter([
            $scopeCtxAgency > 0 ? $scopeCtxAgency : ($scopeBranch > 0 ? $scopeBranch : (int) ($scopeUser->agency_id ?? 0)),
            $scopeBranch,
            (int) ($scopeUser->agency_id ?? 0),
        ])));
    } else {
        $scopeAgencies = array_filter([(int) ($scopeCtx['agency_id'] ?? 0)]);
    }
    $scopeOk = $scopeRow && (
        (int) $scopeRow->sender_id === $scopeUid
        || (int) $scopeRow->driver_id === $scopeUid
        || in_array((int) $scopeRow->agency, $scopeAgencies, true)
    );
    if (!$scopeOk || !$user->cdp_hasPermission('edit_shipment')) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
        exit;
    }

    // The scope check above only covers the row as stored. The UPDATE below writes sender, agency
    // and driver from the request, so a caller below staff rank could otherwise move the shipment
    // to another customer or agency (out of their scope, into someone else's notifications) or
    // pick any user as its driver. Keep the stored values for them.
    $_POST['sender_id'] = (int) $scopeRow->sender_id;
    if ((int) $scopeRow->agency > 0) {
        $_POST['agency'] = (int) $scopeRow->agency;
    } elseif ($scopeAgencies) {
        $_POST['agency'] = (int) reset($scopeAgencies);
    } else {
        // Neither the row (legacy/customer pickup with agency 0) nor the caller names an agency:
        // the caller matched as sender or driver, so choosing an agency moves nothing into their
        // own scope. Accept a posted agency only if it is a real branch office; otherwise keep 0
        // and let the 'agency required' validation below ask for one.
        $scopePostedAgency = (int) ($_POST['agency'] ?? 0);
        $scopeAgencyExists = false;
        if ($scopePostedAgency > 0) {
            $scopeDb->cdp_query("SELECT id FROM cdb_branchoffices WHERE id = :id LIMIT 1");
            $scopeDb->bind(':id', $scopePostedAgency);
            $scopeDb->cdp_execute();
            $scopeAgencyExists = (bool) $scopeDb->cdp_registro();
        }
        $_POST['agency'] = $scopeAgencyExists ? $scopePostedAgency : (int) $scopeRow->agency;
    }
    if (!$user->cdp_hasPermission('assign_drivers')) {
        $_POST['driver_id'] = (int) $scopeRow->driver_id;
    }
    $scopeSender = (int) $scopeRow->sender_id;
    $scopeStoredDriver = (int) $scopeRow->driver_id;
    $scopeCheckParties = true;
} else {
    // Staff were only checked for view_shipment_list, so a read-only staff role could still
    // write here. Require the same permission as the page that posts here.
    require_permission('edit_shipment');
    // Agency-restricted staff (userlevel 2/4 tied to an agency) passed every check above, so they
    // could edit any agency's shipment by order_id and move it out of (or into) their agency. Same
    // rule as the other courier write endpoints: the stored row must be in their agency, the agency
    // written stays theirs, and a changed sender must be one of their agency's customers.
    $scopeCtx = cdp_getAgencyContext();
    if (!empty($scopeCtx['is_restricted'])) {
        $scopeDb = new Conexion;
        $scopeDb->cdp_query("SELECT sender_id, driver_id, agency FROM cdb_add_order WHERE order_id = :id LIMIT 1");
        $scopeDb->bind(':id', (int) ($_POST['order_id'] ?? 0));
        $scopeDb->cdp_execute();
        $scopeRow = $scopeDb->cdp_registro();
        $scopeAgencyId = (int) ($scopeCtx['agency_id'] ?? 0);
        $scopeSender = (int) ($_POST['sender_id'] ?? 0);
        // Write the int back so the empty() validation below sees the same number: "00"/"0x" are
        // not empty() but cast to 0, which skipped the sender and parties checks keyed on > 0.
        $_POST['sender_id'] = $scopeSender;
        $scopeOk = $scopeRow && $scopeAgencyId > 0 && cdp_ajaxRowInAgencyScope($scopeRow);
        // An empty sender is not a "changed" one: it reaches the 'sender required' validation
        // below (nothing is written) instead of failing the lookup with a misleading 403.
        if ($scopeOk && $scopeSender > 0 && $scopeSender !== (int) $scopeRow->sender_id) {
            // A changed sender must be a customer (rank 0) of this agency, not a staff or driver
            // account that happens to carry the agency_id (add_courier_ajax.php checks the same).
            $scopeDb->cdp_query("SELECT agency_id, userlevel FROM cdb_users WHERE id = :id LIMIT 1");
            $scopeDb->bind(':id', $scopeSender);
            $scopeDb->cdp_execute();
            $scopeSenderRow = $scopeDb->cdp_registro();
            $scopeOk = $scopeSenderRow && (int) $scopeSenderRow->agency_id === $scopeAgencyId
                && cdp_roleRankById((int) $scopeSenderRow->userlevel) === 0;
        }
        if (!$scopeOk) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
            exit;
        }
        $_POST['agency'] = $scopeAgencyId;
        $scopeAgencies = [$scopeAgencyId];
        $scopeStoredDriver = (int) $scopeRow->driver_id;
        $scopeCheckParties = true;
    }
}

// The recipient type may change (the form lists the sender and the contacts in one picker): the
// checks below validate the posted recipient/address against the NEW type, and the UPDATE now
// persists recipient_type with receiver_id (see $scopePersistType), so the row cannot end up with
// an id read against the wrong table. A legacy 'customer' row edited as 'user' with the sender
// still as recipient keeps 'customer'.
$scopePersistType = ($scopeType === 'user' && $scopeStoredRawType === 'customer'
    && (int) ($_POST['recipient_id'] ?? 0) === (int) ($_POST['sender_id'] ?? 0)) ? 'customer' : $scopeType;

// Skipped without a sender: the 'sender_id' validation below then refuses the request.
if ($scopeCheckParties && $scopeSender > 0) {
    // The recipient, the sender address and the recipient address must belong to that sender
    // (or to its recipient), so another customer's contact or address cannot be attached to,
    // and printed on, this shipment. $scopeType is the canonical value used further down.
    $scopeRecipient = (int) ($_POST['recipient_id'] ?? 0);
    if ($scopeType === 'user') {
        $scopeRecipientOk = $scopeRecipient === $scopeSender;
    } else {
        $scopeDb->cdp_query("SELECT sender_id, agency_id FROM cdb_recipients WHERE id = :id LIMIT 1");
        $scopeDb->bind(':id', $scopeRecipient);
        $scopeDb->cdp_execute();
        $scopeRec = $scopeDb->cdp_registro();
        $scopeRecipientOk = $scopeRec && (
            (int) $scopeRec->sender_id === $scopeSender
            || in_array((int) ($scopeRec->agency_id ?? 0), $scopeAgencies, true)
        );
    }
    $scopeAddrOk = true;
    $scopeAddrId = (int) ($_POST['sender_address_id'] ?? 0);
    if ($scopeAddrId > 0) {
        $scopeDb->cdp_query("SELECT user_id FROM cdb_senders_addresses WHERE id_addresses = :id LIMIT 1");
        $scopeDb->bind(':id', $scopeAddrId);
        $scopeDb->cdp_execute();
        $scopeAddr = $scopeDb->cdp_registro();
        $scopeAddrOk = $scopeAddr && (int) $scopeAddr->user_id === $scopeSender;
    }
    // For type 'user' the sender doubles as recipient, so the address is one of the sender's.
    $scopeRAddrId = (int) ($_POST['recipient_address_id'] ?? 0);
    if ($scopeRAddrId > 0) {
        if ($scopeType === 'user') {
            $scopeDb->cdp_query("SELECT user_id AS owner_id FROM cdb_senders_addresses WHERE id_addresses = :id LIMIT 1");
            $scopeRAddrOwner = $scopeSender;
        } else {
            $scopeDb->cdp_query("SELECT recipient_id AS owner_id FROM cdb_recipients_addresses WHERE id_addresses = :id LIMIT 1");
            $scopeRAddrOwner = $scopeRecipient;
        }
        $scopeDb->bind(':id', $scopeRAddrId);
        $scopeDb->cdp_execute();
        $scopeRAddr = $scopeDb->cdp_registro();
        if (!$scopeRAddr || (int) $scopeRAddr->owner_id !== $scopeRAddrOwner) {
            $scopeAddrOk = false;
        }
    }
    // The driver is notified and then passes the driver_id scope of edit/accept/print, so a newly
    // named driver must be an active driver account (what the form offers, as add_courier_ajax.php
    // requires), not any user id. An unchanged stored driver is left alone.
    $scopeDriver = (int) ($_POST['driver_id'] ?? 0);
    if ($scopeDriver > 0 && $scopeDriver !== $scopeStoredDriver) {
        // A driver on a custom Driver role (rank 1 with is_driver) is a driver too, as in
        // cdp_ajaxListScopeSql(); checking only the seed id 3 refused them.
        $scopeDb->cdp_query("SELECT userlevel FROM cdb_users WHERE id = :id AND active = 1 LIMIT 1");
        $scopeDb->bind(':id', $scopeDriver);
        $scopeDb->cdp_execute();
        $scopeDrvRow = $scopeDb->cdp_registro();
        $scopeDrvLvl = $scopeDrvRow ? (int) $scopeDrvRow->userlevel : -1;
        if (!$scopeDrvRow || !($scopeDrvLvl === 3 || (cdp_roleRankById($scopeDrvLvl) === 1 && cdp_roleHasFlag($scopeDrvLvl, 'is_driver')))) {
            $scopeAddrOk = false;
        }
    }
    if (($scopeRecipient > 0 && !$scopeRecipientOk) || !$scopeAddrOk) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Forbidden', 'message' => 'No permission for this action']);
        exit;
    }
}

// =======================
// VALIDATIONS
// =======================
if (empty($_POST['sender_id']))            $errors['sender_id']            = $lang['validate_field_ajax144'];
if (empty($_POST['sender_address_id']))    $errors['sender_address_id']    = $lang['validate_field_ajax145'];
if (empty($_POST['recipient_id']))         $errors['recipient_id']         = $lang['validate_field_ajax146'];
if (empty($_POST['recipient_address_id'])) $errors['recipient_address_id'] = $lang['validate_field_ajax147'];
if (empty($_POST['agency']))               $errors['agency']               = $lang['validate_field_ajax148'];
if (empty($_POST['origin_off']))           $errors['origin_off']           = $lang['validate_field_ajax149'];
if (empty($_POST['order_no']))             $errors['order_no']             = $lang['validate_field_ajax150'];
if (empty($_POST['order_package']))        $errors['order_package']        = $lang['validate_field_ajax152'];
if (empty($_POST['order_courier']))        $errors['order_courier']        = $lang['validate_field_ajax153'];
if (empty($_POST['order_deli_time']))      $errors['order_deli_time']      = $lang['validate_field_ajax155'];
if (empty($_POST['status_courier']))       $errors['status_courier']       = $lang['validate_field_ajax157'];
if (empty($_POST['order_payment_method'])) $errors['order_payment_method'] = $lang['validate_field_ajax158'];

$_POST["order_service_options"] = 8;

// -------------------------------------------------------------------------
// Package-item validation (weight XOR custom price). Runs BEFORE the existing
// items are deleted/re-inserted so an invalid payload can never wipe the rows.
// -------------------------------------------------------------------------
$packages_in = isset($_POST['packages']) ? json_decode($_POST['packages']) : null;
if (!is_array($packages_in) || count($packages_in) === 0) {
    $errors['packages'] = isset($lang['validate_field_packages_required'])
        ? $lang['validate_field_packages_required']
        : 'Add at least one package item.';
} else {
    foreach ($packages_in as $vi => $vp) {
        $rown    = $vi + 1;
        $vdesc   = isset($vp->description) ? trim((string) $vp->description) : '';
        $vqty    = isset($vp->qty) ? (float) $vp->qty : 0;
        $vweight = isset($vp->weight) ? (float) $vp->weight : 0;
        $vcustom = isset($vp->custom_price) ? (float) $vp->custom_price : 0;

        if ($vdesc === '')                       { $errors["pkg_desc_$vi"] = "Row $rown: description is required."; }
        if ($vqty <= 0)                          { $errors["pkg_qty_$vi"]  = "Row $rown: quantity must be greater than 0."; }
        if ($vweight > 0 && $vcustom > 0)        { $errors["pkg_excl_$vi"] = "Row $rown: use either weight OR custom price, not both."; }
        // Pricing is optional here too — items may be priced incrementally by different staff.
    }
}

// Delivered / Picked up only with the owner's verified pickup code
// (helpers/pickup_code.php).
require_once(__DIR__ . '/../../helpers/pickup_code.php');
$cdpPickupGate = cdp_pickupCodeGate('air', [intval($_POST['order_id'] ?? 0)], intval($_POST['status_courier'] ?? 0));
if (!$cdpPickupGate['ok']) {
    $errors['pickup_code'] = $cdpPickupGate['message'];
}
if ($cdpHeld = cdp_handoverClearance('air', [intval($_POST['order_id'] ?? 0)], intval($_POST['status_courier'] ?? 0))) {
    $errors['clearance'] = $cdpHeld;
}

if (empty($errors)) {

    $settings = cdp_getSettingsCourier();

    $site_email = $settings->email_address;
    $check_mail = $settings->mailer;
    $names_info = $settings->smtp_names;
    $mlogo      = $settings->logo;
    $msite_url  = $settings->site_url;
    $msnames    = $settings->site_name;
    $smtphoste  = $settings->smtp_host;
    $smtpuser   = $settings->smtp_user;
    $smtppass   = $settings->smtp_password;
    $smtpport   = $settings->smtp_port;
    $smtpsecure = $settings->smtp_secure;

    $templatessender   = 4;
    $templatesreceiver = 3;

    $min_cost_tax          = (float)$core->min_cost_tax;
    $min_cost_declared_tax = (float)$core->min_cost_declared_tax;

    $sale_date = date("Y-m-d H:i:s");

    $days            = 0;
    $payment_methods = null;
    if (!empty($_POST["order_payment_method"])) {
        $payment_methods = cdp_getPaymentMethodCourier($_POST["order_payment_method"]);
        if ($payment_methods && isset($payment_methods->days)) {
            $days = (int)$payment_methods->days;
        }
    }
    $due_date       = cdp_sumardias($sale_date, $days);
    // Editing never changes whether a shipment is paid: payments are recorded
    // on their own. Keep the stored value (unpaid, 2, when there is none).
    $status_invoice = 2;
    $dbInvoice = new Conexion;
    $dbInvoice->cdp_query('SELECT status_invoice FROM cdb_add_order WHERE order_id = :id');
    $dbInvoice->bind(':id', (int) ($_POST['order_id'] ?? 0));
    $curInvoice = $dbInvoice->cdp_registro();
    if ($curInvoice && isset($curInvoice->status_invoice)) {
        $status_invoice = (int) $curInvoice->status_invoice;
    }
    $tariff_mode    = 1; // Tariff table pricing removed: always manual pricing.

    $shipment_id = cdp_sanitize(intval($_POST["order_id"]));

    // =======================
    // SNAPSHOT OLD VALUES BEFORE UPDATE
    // =======================
    $old_shipment = cdp_getCourier($shipment_id);

    $old_status_label   = '';
    $old_courier_name   = '';
    $old_service_type   = '';
    $old_delivery_time  = '';
    $old_eta            = '';
    $old_total          = 0;

    if ($old_shipment) {
        $db_snap = new Conexion;

        $old_status_obj   = cdp_getCourierstatusApi((int)$old_shipment->status_courier);
        $old_status_label = $old_status_obj ? $old_status_obj->mod_style : 'N/A';

        $db_snap->cdp_query("SELECT name_com FROM cdb_courier_com WHERE id = :id LIMIT 1");
        $db_snap->bind(':id', (int)$old_shipment->order_courier);
        $db_snap->cdp_execute();
        $r = $db_snap->cdp_registro();
        $old_courier_name = $r ? $r->name_com : 'N/A';

        $db_snap->cdp_query("SELECT * FROM cdb_shipping_mode WHERE id = :id LIMIT 1");
        $db_snap->bind(':id', (int) $old_shipment->order_service_options);
        $db_snap->cdp_execute();
        $r = $db_snap->cdp_registro();
        $old_service_type = $r ? $r->ship_mode : 'N/A';

        $db_snap->cdp_query("SELECT delitime FROM cdb_delivery_time WHERE id = :id LIMIT 1");
        $db_snap->bind(':id', (int)$old_shipment->order_deli_time);
        $db_snap->cdp_execute();
        $r = $db_snap->cdp_registro();
        $old_delivery_time = $r ? $r->delitime : 'N/A';

        $db_snap->cdp_query("SELECT * FROM cdb_package_tracking_number WHERE order_id = :id LIMIT 1");
        $db_snap->bind(':id', $shipment_id);
        $db_snap->cdp_execute();
        $r = $db_snap->cdp_registro();
        $old_eta = $r ? $r->estimated_eta : '';
        $old_tracking = $r ? $r->tracking_number : '';

        $db_snap->cdp_query("SELECT total_order FROM cdb_courier_totals WHERE order_id = :id LIMIT 1");
        $db_snap->bind(':id', $shipment_id);
        $db_snap->cdp_execute();
        $r = $db_snap->cdp_registro();
        $old_total = $r ? (float)$r->total_order : 0;
    }

    // =======================
    // UPDATE SHIPMENT HEADER
    // =======================
    $dataShipment = array(
        'order_id'              => $shipment_id,
        'driver_id'             => cdp_sanitize(intval($_POST["driver_id"])),
        'sender_id'             => cdp_sanitize(intval($_POST["sender_id"])),
        'recipient_id'          => cdp_sanitize(intval($_POST["recipient_id"])),
        'sender_address_id'     => cdp_sanitize(intval($_POST["sender_address_id"])),
        'recipient_address_id'  => cdp_sanitize(intval($_POST["recipient_address_id"])),
        'agency'                => cdp_sanitize(intval($_POST["agency"])),
        'origin_off'            => cdp_sanitize(intval($_POST["origin_off"])),
        'order_package'         => cdp_sanitize(intval($_POST["order_package"])),
        'order_item_category'   => cdp_sanitize(intval($_POST["order_item_category"] ?? 0)),
        'order_courier'         => cdp_sanitize(intval($_POST["order_courier"])),
        'order_service_options' => (intval($_POST["order_service_options"] ?? 0) > 0) ? intval($_POST["order_service_options"]) : (int) ($old_shipment->order_service_options ?? 0),
        'order_deli_time'       => cdp_sanitize(intval($_POST["order_deli_time"])),
        'order_payment_method'  => cdp_sanitize(intval($_POST["order_payment_method"])),
        'status_courier'        => cdp_sanitize(intval($_POST["status_courier"])),
        'due_date'              => $due_date,
        'status_invoice'        => $status_invoice,
        'manual_tariff'         => $tariff_mode,
        'courier_notes'         => cdp_sanitize($_POST["courier_notes"]),
        // Persisted with receiver_id so the recipient is read from the right table (validated above).
        'recipient_type'        => $scopePersistType,
        // Dangerous-goods (hazmat) flag — checkbox only posts when checked. A
        // package already inside a consolidation must keep its classification:
        // flipping it would split the consolidation across both kinds, so the
        // posted value is ignored while consolidated.
        'is_dangerous_good'     => ($old_shipment && (int)$old_shipment->is_consolidate === 1)
            ? (int)($old_shipment->is_dangerous_good ?? 0)
            : ((isset($_POST['is_dangerous_good']) && intval($_POST['is_dangerous_good']) === 1) ? 1 : 0),
    );

    $updateShip = cdp_updateCourierShipment($dataShipment);
    if ($updateShip) { require_once __DIR__ . '/../../helpers/dg_tags.php'; cdp_dgSave((int) $shipment_id, $_POST); }
    if (cdp_pickupCodeGatedStatus(intval($_POST['status_courier'] ?? 0))) {
        cdp_pickupCodeConsume('air', [(int) $shipment_id], (int) ($_SESSION['userid'] ?? 0));
    }
    $messages   = array();

    if ($updateShip) {

        // =======================
        // PACKAGES + TOTALS
        // =======================
        $sum_total_flete         = 0.0;
        $sum_weight_real         = 0.0;
        $sum_weight_vol          = 0.0;
        $sum_declared            = 0.0;
        $sum_fixed               = 0.0;
        $total_impuesto          = 0.0;
        $total_descuento         = 0.0;
        $total_seguro            = 0.0;
        $total_peso              = 0.0;
        $total_impuesto_aduanero = 0.0;
        $total_valor_declarado   = 0.0;
        $total_envio             = 0.0;

        $price_lb           = isset($_POST["price_lb"])           ? floatval($_POST["price_lb"])           : 0;
        $insured_value      = isset($_POST["insured_value"])      ? floatval($_POST["insured_value"])      : 0;
        $insurance_value    = isset($_POST["insurance_value"])    ? floatval($_POST["insurance_value"])    : 0;
        $reexpedicion_value = isset($_POST["reexpedicion_value"]) ? floatval($_POST["reexpedicion_value"]) : 0;
        $discount_value     = isset($_POST["discount_value"])     ? floatval($_POST["discount_value"])     : 0;
        $tax_value = 0; // Retired charge
        $declared_value_tax = 0; // Retired charge
        $tariffs_value = 0; // Retired charge
        $core_meter         = isset($_POST["meter"])              ? floatval($_POST["meter"])              : floatval($settings->meter ?? 0);

        if (isset($_POST["packages"])) {

            cdp_deleteCourierPackages($shipment_id);
            $packages = json_decode($_POST['packages']);

            $base_packages = 0.0; // USD base = Σ(weight*qty*rate) + Σ(custom_price*qty)
            $seen_groups   = []; // "priced together" batches count ONCE, no qty multiplier
            $fs_price_custom = 0; // pricing audit: custom-priced item/group count
            $fs_price_weight = 0; // pricing audit: weight-priced item/group count

            if ($packages && is_array($packages)) {
                foreach ($packages as $package) {
                    $qty      = isset($package->qty)            ? floatval($package->qty)            : 1;
                    if ($qty <= 0) $qty = 1;

                    // New pricing model: weight XOR custom price. Force-clear the
                    // unused field so a row can never carry both.
                    $weight       = isset($package->weight)       ? floatval($package->weight)       : 0;
                    $custom_price = isset($package->custom_price) ? floatval($package->custom_price) : 0;
                    $use_custom   = isset($package->use_custom_price)
                        ? (int) $package->use_custom_price
                        : ($custom_price > 0 ? 1 : 0);
                    if ($use_custom) { $weight = 0.0; } else { $custom_price = 0.0; }

                    // Dimensions retired; keep columns zero-filled (guarded).
                    $length   = isset($package->length)         ? floatval($package->length)         : 0;
                    $width    = isset($package->width)          ? floatval($package->width)          : 0;
                    $height   = isset($package->height)         ? floatval($package->height)         : 0;
                    $declared = isset($package->declared_value) ? floatval($package->declared_value) : 0;
                    $fixed    = isset($package->fixed_value)    ? floatval($package->fixed_value)    : 0;
                    $descr    = isset($package->description)    ? trim($package->description)        : '';

                    // Financial-sheet marks travel with the item so an edit save
                    // never destroys "priced together" groups / priced_at.
                    $wgroup    = isset($package->weight_group) ? trim((string) $package->weight_group) : '';
                    $priced_at = (isset($package->priced_at) && $package->priced_at !== '') ? $package->priced_at : null;

                    cdp_insertCourierShipmentPackages(array(
                        'order_id'       => $shipment_id,
                        'qty'            => $qty,
                        'description'    => $descr,
                        'length'         => $length,
                        'width'          => $width,
                        'height'         => $height,
                        'weight'         => $weight,
                        'declared_value' => $declared,
                        'fixed_value'    => $fixed,
                        'custom_price'   => $use_custom ? $custom_price : null,
                        'weight_group'   => $wgroup,
                        'priced_at'      => $priced_at,
                    ));

                    $sum_declared += $declared * $qty;
                    $sum_fixed    += $fixed    * $qty;

                    if ($wgroup !== '') {
                        // Grouped batch: the recorded value covers every unit —
                        // count it ONCE, with no quantity multiplier (mirrors
                        // cdp_recalcCourierShipmentTotals).
                        if (!isset($seen_groups[$wgroup])) {
                            $seen_groups[$wgroup] = true;
                            $base_packages   += $use_custom ? $custom_price : $weight * $price_lb;
                            $sum_weight_real += $weight;
                            if ($use_custom && $custom_price > 0) { $fs_price_custom++; }
                            elseif (!$use_custom && $weight > 0) { $fs_price_weight++; }
                        }
                        continue;
                    }

                    // Per-item USD line total (mirrors computeLineTotal in courier_edit.js).
                    if ($use_custom) {
                        $base_packages += $custom_price * $qty;
                        if ($custom_price > 0) { $fs_price_custom++; }
                    } else {
                        $base_packages += $weight * $qty * $price_lb;
                        if ($weight > 0) { $fs_price_weight++; }
                    }
                    $sum_weight_real += $weight * $qty;
                }
            }

            $sum_weight_real = round($sum_weight_real, 2);
            $sum_weight_vol  = 0.0; // volumetric retired
            $sum_declared    = round($sum_declared, 2);
            $sum_fixed       = round($sum_fixed, 2);
            $base_packages   = round($base_packages, 2);

            $calculate_weight = $sum_weight_real; // chargeable = real weight
            $total_peso       = $sum_weight_real;

            // Original total weight: actual package weight entered by staff
            // (display/record only; tariff still uses the summed item weight).
            // Falls back to the summed weight when left blank.
            $package_total_weight = (isset($_POST['package_total_weight']) && $_POST['package_total_weight'] !== '')
                ? floatval($_POST['package_total_weight'])
                : $total_peso;

            if ($tariff_mode == 0) {
                $distance_miles_edit = (float)($_POST['distance_miles'] ?? 0);
                $order_svc_edit      = (int)($_POST['order_service_options'] ?? 0);
                $meter_edit          = (float)($settings->meter ?? $core_meter);
                $tariffEdit = cdp_calculateTariffServerSide(
                    intval($_POST['sender_id']),
                    intval($_POST['sender_address_id']),
                    intval($_POST['recipient_id']),
                    intval($_POST['recipient_address_id']),
                    $order_svc_edit,
                    $packages,
                    $distance_miles_edit,
                    $meter_edit,
                    (int)($_POST['order_item_category'] ?? 0)
                );
                if ($tariffEdit !== null) {
                    $sum_total_flete = $tariffEdit['total_tarifa'];
                    $price_lb        = $tariffEdit['price_lb_derived'];
                } else {
                    $sum_total_flete = $base_packages;
                }
            } else {
                // Manual mode (default): per-item USD base = weight*rate + custom price.
                $sum_total_flete = $base_packages;
            }

            if ($sum_total_flete > $min_cost_tax) {
                $total_impuesto = $sum_total_flete * $tax_value / 100;
            }
            if ($sum_declared > $min_cost_declared_tax) {
                $total_valor_declarado = $sum_declared * $declared_value_tax / 100;
            }

            $discount_type = (isset($_POST['discount_type']) && $_POST['discount_type'] === 'amount') ? 'amount' : 'percent';
            $total_descuento = ($discount_type === 'amount')
                ? $discount_value
                : $sum_total_flete * $discount_value / 100;
            if ($total_descuento > $sum_total_flete || $discount_value < 0) { $total_descuento = 0; }

            $total_seguro = sl_insuranceCharge((float) $insured_value, (float) $insurance_value);
            $total_impuesto_aduanero = $total_peso * $tariffs_value / 100;

            $total_envio = $sum_total_flete
                           - $total_descuento
                           + $total_seguro
                           + $total_impuesto
                           + $total_impuesto_aduanero
                           + $total_valor_declarado
                           + $sum_fixed
                           + $reexpedicion_value;
            $total_envio = round($total_envio, 2);
        }

        // No packages payload in this request means nothing recalculated the
        // package weight — keep the stored one rather than writing a 0 that
        // would wipe it out of every later notification.
        if (!isset($package_total_weight)) {
            $package_total_weight = (float) ($old_shipment->total_weight ?? 0);
        }

        // =======================
        // UPDATE TOTALS
        // =======================
        cdp_updateCourierShipmentTotals(array(
            'order_id'                   => $shipment_id,
            'value_weight'               => floatval($price_lb),
            'sub_total'                  => floatval($sum_total_flete),
            'tax_discount'               => floatval($discount_value),
            'total_insured_value'        => floatval($insured_value),
            'tax_insurance_value'        => floatval($insurance_value),
            'tax_custom_tariffis_value'  => floatval($tariffs_value),
            'tax_value'                  => floatval($tax_value),
            'declared_value'             => floatval($declared_value_tax),
            'total_reexp'                => floatval($reexpedicion_value),
            'total_declared_value'       => floatval($sum_declared),
            'total_fixed_value'          => floatval($sum_fixed),
            'total_tax_discount'         => floatval($total_descuento),
            'total_tax_insurance'        => floatval($total_seguro),
            'total_tax_custom_tariffis'  => floatval($total_impuesto_aduanero),
            'total_tax'                  => floatval($total_impuesto),
            'total_weight'               => floatval($package_total_weight),
            'total_order'                => floatval($total_envio),
        ));

        // Persist the discount mode (percent vs flat amount) in its own column.
        $db_dt = new Conexion;
        $db_dt->cdp_query("UPDATE cdb_add_order SET discount_type = :dt WHERE order_id = :oid");
        $db_dt->bind(':dt', $discount_type ?? 'percent');
        $db_dt->bind(':oid', $shipment_id);
        $db_dt->cdp_execute();

        // =======================
        // TRACKING NUMBER / ETA
        // =======================
        $tracking_number = cdp_sanitize($_POST['tracking_number']);
        $estimated_eta   = cdp_sanitize($_POST['estimated_eta']);
        cdp_updatePackageTracking($shipment_id, $_SESSION['userid'], $tracking_number, $estimated_eta);

        // =======================
        // FILES
        // =======================
        $shipment    = cdp_getCourier($shipment_id);
        $order_track = $shipment->order_prefix . $shipment->order_no;

        if (isset($_FILES['filesMultiple']) &&
            count($_FILES['filesMultiple']['name']) > 0 &&
            $_FILES['filesMultiple']['tmp_name'][0] != '') {

            $target_dir       = "../../order_files/";
            $deleted_file_ids = array();
            if (!empty($_POST['deleted_file_ids'])) {
                $deleted_file_ids = explode(",", $_POST['deleted_file_ids']);
            }

            foreach ($_FILES["filesMultiple"]['tmp_name'] as $key => $tmp_name) {
                if (!in_array($key, $deleted_file_ids)) {
                    // order_files/ is web-served: the client's file name and extension were kept, so a
                    // .php/.html/.svg file could be stored there. cdp_uploadStore() checks the type from the
                    // contents and stores it under our own random name and extension; rejected files are skipped.
                    $stored = cdp_uploadStore(cdp_uploadPick($_FILES["filesMultiple"], (int) $key), __DIR__ . '/../../order_files', $order_track, 'office');
                    if ($stored['ok']) {
                        cdp_insertOrdersFiles($shipment_id, 'order_files/' . $stored['name'], $stored['name'], date("Y-m-d H:i:s"), '0', pathinfo($stored['name'], PATHINFO_EXTENSION));
                    }
                }
            }
        }

        // =======================
        // VIDEO CLIPS (captured/uploaded) — kept small client-side (~2–5 MB);
        // a hard 6 MB server cap guards against oversized uploads.
        // =======================
        if (isset($_FILES['filesVideo']) && is_array($_FILES['filesVideo']['name'])) {
            cdp_saveShipmentVideos($_FILES['filesVideo'], (int) $shipment_id, $order_track);
        }

        // =======================
        // HISTORY
        // =======================
        cdp_insertCourierShipmentUserHistory(array(
            'user_id'      => $_SESSION['userid'],
            'order_id'     => $shipment_id,
            'order_track'  => $order_track,
            'action'       => $lang['notification_shipment7'],
            'date_history' => date("Y-m-d H:i:s"),
        ));

        // Pricing audit — log WHO re-priced the items on this edit.
        $fs_price_custom = isset($fs_price_custom) ? (int) $fs_price_custom : 0;
        $fs_price_weight = isset($fs_price_weight) ? (int) $fs_price_weight : 0;
        if (($fs_price_custom + $fs_price_weight) > 0) {
            cdp_insertCourierShipmentUserHistory(array(
                'user_id'      => $_SESSION['userid'],
                'order_id'     => $shipment_id,
                'order_track'  => $order_track,
                'action'       => 'Pricing — updated on edit: ' . $fs_price_weight . ' by weight, '
                    . $fs_price_custom . ' custom-priced (base $' . number_format((float) $base_packages, 2) . ')',
                'date_history' => date("Y-m-d H:i:s"),
            ));
        }

        // =======================
        // ADDRESSES — delete and re-insert
        // =======================
        cdp_deleteCourierAddress($order_track);

        $sender_address_data = cdp_getSenderAddress(intval($_POST["sender_address_id"]));
        $final_sender_country_name = $sender_address_data
            ? cdp_resolveAddressName($sender_address_data->country, 'cdp_getCountry', $sender_address_data->legacy_country ?? '')
            : '';
        $final_sender_state_name = $sender_address_data
            ? cdp_resolveAddressName($sender_address_data->state, 'cdp_getState', $sender_address_data->legacy_state ?? '')
            : '';
        $final_sender_city_name = $sender_address_data
            ? cdp_resolveAddressName($sender_address_data->city, 'cdp_getCity', $sender_address_data->legacy_city ?? '')
            : '';

        $recipient_type = cdp_sanitize($_POST['recipient_type'] ?? 'recipient');
        if ($recipient_type === 'user') {
            $recipient_address_data = cdp_getSenderAddress(intval($_POST["recipient_address_id"]));
        } else {
            $recipient_address_data = cdp_getRecipientAddress(intval($_POST["recipient_address_id"]));
        }

        $final_recipient_country_name = $recipient_address_data
            ? cdp_resolveAddressName($recipient_address_data->country, 'cdp_getCountry', $recipient_address_data->legacy_country ?? '')
            : '';
        $final_recipient_state_name = $recipient_address_data
            ? cdp_resolveAddressName($recipient_address_data->state, 'cdp_getState', $recipient_address_data->legacy_state ?? '')
            : '';
        $final_recipient_city_name = $recipient_address_data
            ? cdp_resolveAddressName($recipient_address_data->city, 'cdp_getCity', $recipient_address_data->legacy_city ?? '')
            : '';

        cdp_insertCourierShipmentAddresses(array(
            'order_id'           => $shipment_id,
            'order_track'        => $order_track,
            'sender_country'     => $final_sender_country_name,
            'sender_state'       => $final_sender_state_name,
            'sender_city'        => $final_sender_city_name,
            'sender_zip_code'    => $sender_address_data ? ($sender_address_data->zip_code ?? '') : '',
            'sender_address'     => $sender_address_data ? ($sender_address_data->address ?? '') : '',
            'recipient_country'  => $final_recipient_country_name,
            'recipient_state'    => $final_recipient_state_name,
            'recipient_city'     => $final_recipient_city_name,
            'recipient_zip_code' => $recipient_address_data ? ($recipient_address_data->zip_code ?? '') : '',
            'recipient_address'  => $recipient_address_data ? ($recipient_address_data->address ?? '') : '',
        ));

        // =======================
        // RESOLVE NEW LABELS + BUILD DIFF
        // =======================
        $sender_data   = cdp_getSenderCourier(intval($_POST["sender_id"]));
        // recipient_type='user': the sender doubles as recipient (cdb_users), not cdb_recipients.
        $receiver_data = ((cdp_sanitize($_POST['recipient_type'] ?? 'recipient')) === 'user')
            ? cdp_getSenderCourier(intval($_POST["recipient_id"]))
            : cdp_getRecipientCourier(intval($_POST["recipient_id"]));
        $fullshipment  = $shipment->order_prefix . $shipment->order_no;
        $name_status   = cdp_getCourierstatusApi(intval($_POST["status_courier"]));
        $add_status    = $name_status->mod_style;
        $app_url       = rtrim((string) $settings->site_url, '/') . '/track.php?order_track=' . $fullshipment;

        $db_new = new Conexion;

        $db_new->cdp_query("SELECT name_com FROM cdb_courier_com WHERE id = :id LIMIT 1");
        $db_new->bind(':id', (int)$_POST["order_courier"]);
        $db_new->cdp_execute();
        $r = $db_new->cdp_registro();
        $new_courier_name = $r ? $r->name_com : 'N/A';

        $db_new->cdp_query("SELECT ship_mode FROM cdb_shipping_mode WHERE id = :id LIMIT 1");
        $db_new->bind(':id', (int)($_POST["order_service_options"] ?? 0));
        $db_new->cdp_execute();
        $r = $db_new->cdp_registro();
        $new_service_type = $r ? $r->ship_mode : 'N/A';

        $db_new->cdp_query("SELECT delitime FROM cdb_delivery_time WHERE id = :id LIMIT 1");
        $db_new->bind(':id', (int)$_POST["order_deli_time"]);
        $db_new->cdp_execute();
        $r = $db_new->cdp_registro();
        $new_delivery_time = $r ? $r->delitime : 'N/A';

        $new_status_label = $add_status;
        $new_eta          = $estimated_eta;
        $new_tracking      = $tracking_number;
        $new_total        = $total_envio;

        // Build changed fields array
        $changed_fields = [];

        if ($old_shipment) {
            if ((int)$old_shipment->status_courier !== (int)$_POST["status_courier"])
                $changed_fields['Shipment Status'] = ['old' => $old_status_label,  'new' => $new_status_label];

            if ((int)$old_shipment->order_courier !== (int)$_POST["order_courier"])
                $changed_fields['Courier'] = ['old' => $old_courier_name,  'new' => $new_courier_name];

            if ((int)$old_shipment->order_service_options !== (int)($_POST["order_service_options"] ?? 0))
                $changed_fields['Service Type'] = ['old' => $old_service_type,  'new' => $new_service_type];

            if ((int)$old_shipment->order_deli_time !== (int)$_POST["order_deli_time"])
                $changed_fields['Estimated Delivery'] = ['old' => $old_delivery_time, 'new' => $new_delivery_time];

            if (trim($old_eta) !== trim($new_eta) && !empty($new_eta))
                $changed_fields['ETA'] = ['old' => $old_eta ?: 'N/A', 'new' => $new_eta];
            
            if (trim($old_tracking) !== trim($new_tracking) && !empty($new_tracking))
                $changed_fields['Tracking Number'] = ['old' => $old_tracking ?: 'N/A', 'new' => $new_tracking];

            if (isset($_POST["packages"]))
                $changed_fields['_packages_updated'] = true;

            // Order Total intentionally NOT tracked here — customer notifications
            // must never carry monetary values.
        }

        // Full, current package details (status, original weight, carrier tracking,
        // ETA, items + quantities — no money) re-sent on every update under the
        // "Shipment Update" header.
        require_once(__DIR__ . '/../../helpers/notify_placeholders.php');
        $enriched_ph = cdp_buildPackageNotifyPlaceholders($shipment_id);

        // =======================
        // EMAIL — HELPER CLOSURE
        // =======================
        $sendShipmentEmail = function($recipient_obj, $recipient_name_label) use (
            $changed_fields, $packages, $total_envio, $enriched_ph,
            $fullshipment, $app_url, $msite_url, $mlogo, $msnames,
            $site_email, $check_mail, $names_info,
            $smtphoste, $smtpuser, $smtppass, $lang
        ) {
            if (!$recipient_obj || empty($recipient_obj->email)) return;

            $email_template = cdp_getEmailTemplatesdg1i4(36);
            if (!$email_template) return;

            // Build changed fields HTML rows
            $changed_fields_html = '';
            $row_alt = false;
            foreach ($changed_fields as $label => $diff) {
                if ($label === '_packages_updated') continue;
                $bg = $row_alt ? 'background:#f0f0f0;' : '';
                $changed_fields_html .= '
                <tr style="' . $bg . '">
                    <td width="35%" style="font-size:13px;color:#888888;font-family:Roboto,Arial,Helvetica,sans-serif;padding:8px;">' . htmlspecialchars($label) . '</td>
                    <td style="font-size:13px;font-family:Roboto,Arial,Helvetica,sans-serif;padding:8px;">
                        <span style="color:#999999;text-decoration:line-through;">' . htmlspecialchars($diff['old']) . '</span>
                        &nbsp;&rarr;&nbsp;
                        <strong style="color:#1a1a1a;">' . htmlspecialchars($diff['new']) . '</strong>
                    </td>
                </tr>';
                $row_alt = !$row_alt;
            }

            if (empty($changed_fields_html)) {
                $changed_fields_html = '
                <tr>
                    <td colspan="2" style="font-size:13px;color:#888888;font-family:Roboto,Arial,Helvetica,sans-serif;padding:8px;">Your shipment details have been reviewed and updated.</td>
                </tr>';
            }

            // Build packages section (only if packages were updated)
            $packages_section_html = '';
            if (isset($changed_fields['_packages_updated']) && isset($packages) && is_array($packages) && count($packages) > 0) {
                $pkg_rows = '';
                foreach ($packages as $index => $pkg) {
                    // Description + quantity only. No monetary values (custom price /
                    // declared value), and no per-item weight either: item weight is
                    // pricing data the customer never sees, and quoting it here read
                    // as the package weight. The real package weight is in the
                    // [SHIPMENT_DETAILS] block appended below.
                    $pkg_qty = max(1, (int) ($pkg->qty ?? 1));
                    $pkg_rows .= ($index + 1) . ". " . htmlspecialchars($pkg->description ?? '') . "\n" .
                        "   Qty: " . $pkg_qty . "\n\n";
                }
                $packages_section_html = '
                <p style="margin:0 0 8px 0;font-size:14px;font-weight:700;color:#1a1a1a;font-family:Roboto,Arial,Helvetica,sans-serif;">Package Breakdown</p>
                <table border="0" cellpadding="8" cellspacing="0" width="100%" style="background:#fff8f0;border-left:3px solid #f5a800;border-radius:4px;margin-bottom:20px;">
                  <tr>
                    <td style="font-size:13px;color:#444444;line-height:22px;font-family:Roboto,Arial,Helvetica,sans-serif;white-space:pre-line;">' . trim($pkg_rows) . '</td>
                  </tr>
                </table>';
            }

            // Always attach the full current details (re-sent on every update),
            // regardless of whether the package list itself changed. Rendered
            // through the existing [PACKAGES_SECTION] slot so no template edit is
            // needed.
            $packages_section_html .= $enriched_ph['[SHIPMENT_DETAILS]'];

            $body = str_replace(
                [
                    '[NAME]',
                    '[TRACKING]',
                    '[CHANGED_FIELDS]',
                    '[PACKAGES_SECTION]',
                    '[TOTAL_AMOUNT]',
                    '[URL]',
                    '[URL_LINK]',
                    '[SITE_NAME]',
                    '[URL_SHIP]'
                ],
                [
                    $recipient_name_label,
                    $fullshipment,
                    $changed_fields_html,
                    $packages_section_html,
                    '', // [TOTAL_AMOUNT] — no monetary values in customer notifications
                    $msite_url,
                    $mlogo,
                    $msnames,
                    $app_url
                ],
                $email_template->body
            );

            $newbody = cdp_cleanOutx($body);
            $subject = 'Shipment Update - ' . $fullshipment;

            if ($check_mail == 'PHP') {
                $header  = "MIME-Version: 1.0\r\n";
                $header .= "Content-type: text/html; charset=UTF-8 \r\n";
                $header .= "From: " . $site_email . " \r\n";
                try { require_once __DIR__ . '/../../helpers/whatsapp.php'; if (cdp_commLegacyAllowed('email', ['id' => (int) ($recipient_obj->id ?? 0), 'name' => trim((string) ($recipient_obj->fname ?? '') . ' ' . (string) ($recipient_obj->lname ?? '')), 'to' => (string) $recipient_obj->email, 'subject' => (string) $subject, 'body' => cdp_statusNotifyPlain($newbody)])) { $cdpOk = @mail($recipient_obj->email, $subject, $newbody, $header); if (function_exists('cdp_msgLogPhpMail')) { cdp_msgLogPhpMail((bool) $cdpOk, $recipient_obj->email, $subject, $newbody); } } } catch (Exception $e) {}

            } elseif ($check_mail == 'SMTP') {
                $mail = new PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = $smtphoste;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpuser;
                $mail->Password   = $smtppass;
                $mail->SMTPSecure = 'tls';
                $mail->Port       = 587;
                $mail->setFrom($site_email, $names_info);
                $mail->addAddress($recipient_obj->email);
                $mail->addCC($site_email, $msnames);
                $mail->isHTML(true);
                $mail->CharSet = 'UTF-8';
                $mail->Subject = $subject;
                $mail->Body    = "<html><body><p>{$newbody}</p></body></html><br />";
                $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
                try { $mail->Send(); } catch (Exception $e) {}
            }
        };

        // Send email to sender
        $sendShipmentEmail(
            $sender_data,
            cdp_nameWithLocker($sender_data)
        );

        // Send email to receiver, as a receiver notice: the Automation Center only
        // messages the owner, so this is not held back as a status announcement.
        require_once __DIR__ . '/../../helpers/whatsapp.php';
        cdp_statusNotifyAsReceiver(function () use ($sendShipmentEmail, $receiver_data) {
            $sendShipmentEmail(
                $receiver_data,
                $receiver_data ? ($receiver_data->fname . ' ' . $receiver_data->lname) : ''
            );
        }, ((cdp_sanitize($_POST['recipient_type'] ?? 'recipient')) === 'user') ? (int) ($receiver_data->id ?? 0) : 0, trim((string) ($receiver_data->fname ?? '') . ' ' . (string) ($receiver_data->lname ?? '')));

        // A status changed here into ready for pickup / delivery carries the
        // owner's pickup code; ready and picked up / delivered always text
        // (the SMS automations, helpers/hubtel_sms.php).
        $cdp_new_status    = (int) ($_POST['status_courier'] ?? 0);
        $cdp_status_moved  = isset($changed_fields['Shipment Status']);
        $cdp_sms_event     = $cdp_status_moved ? cdp_statusSmsEvent($cdp_new_status, $add_status) : '';
        $cdp_code_line     = $cdp_status_moved ? cdp_pickupCodeReadyLine('air', [(int) $shipment_id], $cdp_new_status, $add_status) : '';

        // =======================
        // SMS
        // =======================
        $notify_sms_sender   = (isset($_POST['notify_sms_sender']) && $_POST['notify_sms_sender'] == 1) || $cdp_sms_event !== '';
        $notify_sms_receiver = isset($_POST['notify_sms_receiver']) && $_POST['notify_sms_receiver'] == 1;

        try {
            $newbodyS_sender = generateSMSBody($sender_data, $fullshipment, $add_status, $app_url, $templatessender);
            if ($cdp_code_line !== '') {
                $newbodyS_sender .= "\n" . $cdp_code_line;
            }
            sendNotificationSMS($sender_data, $newbodyS_sender, $notify_sms_sender);
        } catch (Exception $e) { error_log('SMS sender error: ' . $e->getMessage()); }

        try {
            $newbodyS_receiver = generateSMSBody($receiver_data, $fullshipment, $add_status, $app_url, $templatesreceiver);
            if ($notify_sms_receiver) {
                cdp_statusNotifyAsReceiver(function () use ($receiver_data, $newbodyS_receiver) {
                    return sendNotificationSMS($receiver_data, $newbodyS_receiver, true);
                }, ((cdp_sanitize($_POST['recipient_type'] ?? 'recipient')) === 'user') ? (int) ($receiver_data->id ?? 0) : 0, trim((string) ($receiver_data->fname ?? '') . ' ' . (string) ($receiver_data->lname ?? '')));
            }
        } catch (Exception $e) { error_log('SMS receiver error: ' . $e->getMessage()); }

        if (!empty($sender_data->phone)) {
            try {
                // Plain-text "what changed" list for WhatsApp. Money excluded.
                $wa_changes_lines = array();
                if (isset($changed_fields) && is_array($changed_fields)) {
                    foreach ($changed_fields as $label_cf => $diff_cf) {
                        if ($label_cf === '_packages_updated') {
                            $wa_changes_lines[] = '• Package item details (weight / custom price) updated';
                            continue;
                        }
                        if ($label_cf === 'Order Total') {
                            continue; // money is excluded from sender alerts
                        }
                        $wa_changes_lines[] = '• ' . $label_cf . ': ' . ($diff_cf['old'] ?? '') . ' ➜ ' . ($diff_cf['new'] ?? '');
                    }
                }

                // Send only when something actually changed.
                if (!empty($wa_changes_lines)) {

                    // Re-send the full current details under the changes. Status is
                    // omitted here — template 13 already shows Current Status distinctly.
                    $wa_changes_lines[] = '';
                    $wa_changes_lines[] = '*Updated Details*';
                    if ($enriched_ph['[WEIGHT]'] !== 'N/A')          { $wa_changes_lines[] = '• Total Weight: ' . $enriched_ph['[WEIGHT]']; }
                    if ($enriched_ph['[ITEMS]'] !== 'N/A') {
                        $wa_changes_lines[] = '• Items:';
                        foreach (explode("\n", $enriched_ph['[ITEMS]']) as $il) { $wa_changes_lines[] = '   - ' . $il; }
                    }
                    if ($enriched_ph['[POSTAL_TRACKING]'] !== 'N/A') { $wa_changes_lines[] = '• Carrier Tracking #: *' . $enriched_ph['[POSTAL_TRACKING]'] . '*'; }
                    if ($enriched_ph['[ETA]'] !== 'N/A')             { $wa_changes_lines[] = '• Estimated Arrival: ' . $enriched_ph['[ETA]']; }

                    $tpl = getTemplateWhatsApp(13);
                    if ($tpl) {
                        $current_status_name = $add_status;
                        $order_date_fmt      = date('M d, Y', strtotime($shipment->order_datetime));
                        $recipient_name      = $receiver_data ? ($receiver_data->fname . ' ' . $receiver_data->lname) : 'N/A';
                        $origin              = $final_sender_city_name . ', ' . $final_sender_state_name;
                        $destination         = $final_recipient_city_name . ', ' . $final_recipient_state_name;

                        $whatsapp_body = str_replace(
                            ['[CUSTOMER_FULLNAME]','[TRACKING_NUMBER]','[PREV_STATUS]','[CURR_STATUS]','[CHANGES]','[ORD_DATE]','[RECIPIENT]','[ORIGIN]','[DESTINATION]','[APP_URL]','[COMPANY_NAME]'],
                            [cdp_nameWithLocker($sender_data), $fullshipment, $old_status_label ?: $current_status_name, $current_status_name, implode("\n", $wa_changes_lines), $order_date_fmt, $recipient_name, $origin, $destination, $app_url, $settings->site_name],
                            $tpl->body
                        );
                        if ($cdp_code_line !== '') {
                            $whatsapp_body .= "\n\n" . $cdp_code_line;
                        }
                        sendNotificationWhatsApp_v2($sender_data, $whatsapp_body, null, ['allow_sms' => false]);
                    }
                }
            } catch (Exception $e) { error_log('WhatsApp edit error: ' . $e->getMessage()); }
        }

        cdp_activityLog([
            'module'       => 'shipments',
            'verb'         => 'update',
            'entity_type'  => 'shipment',
            'entity_id'    => (int) $shipment_id,
            'entity_label' => $order_track,
            'status_id'    => (int) ($_POST['status_courier'] ?? 0) ?: null,
            'status_name'  => cdp_activityStatusName($_POST['status_courier'] ?? 0) ?: null,
            'summary'      => 'Edited shipment ' . $order_track,
            'changes'      => !$old_shipment ? null : ['total_order' => ['old' => (float) $old_shipment->total_order, 'new' => (float) $total_envio],
                'total_weight' => ['old' => (float) $old_shipment->total_weight, 'new' => (float) $package_total_weight]], // before and now, for the customer's "Bill change" screen
        ]);

        $messages[] = $lang['message_ajax_success_add_update'];

    } else {
        $errors['critical_error'] = $lang['message_ajax_error2'];
    }
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
} else {
    echo json_encode(['success' => true, 'messages' => $messages, 'shipment_id' => $shipment_id]);
}
