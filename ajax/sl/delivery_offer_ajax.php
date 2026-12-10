<?php
/**
 * Delivery offer link actions (no sign-in; the link token is the key): quote, approve, cancel, decline.
 * The token only reaches the parcels named in its offer, for the customer it was sent to.
 */
require_once __DIR__ . '/../../loader.php';
require_once CDP_ROOT . '/helpers/csrf.php';
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
require_once CDP_ROOT . '/helpers/activity_log.php';
$user = new User();
$core = new Core();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (!cdp_csrf_validate_request()) sl_json(['success' => false, 'message' => 'This page expired. Reload it and try again.'], 419);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Changes are disabled in demo mode'], 403);
$token = (string) ($_POST['t'] ?? '');
$o = dl_offerByToken($token);
if (!$o) sl_json(['success' => false, 'message' => 'This delivery link is not valid.'], 404);
$back = 'delivery_offer.php?t=' . rawurlencode($token);
$owner = (int) $o->customer_id;
$op = (string) ($_POST['op'] ?? '');
try {
    $s = new DeliveryService();
    if ($op === 'quote') {
        if (strtotime((string) $o->expires_at) <= time()) throw new DomainException('This delivery link has expired. Ask us for a new one.');
        // bound Google lookups for one link
        $hits = array_filter((array) ($_SESSION['dl_offer_hits'] ?? []), fn($v) => $v > time() - 300);
        if (count($hits) >= 10) sl_json(['success' => false, 'message' => 'Please wait a few minutes before asking for another price'], 429);
        $hits[] = time();
        $_SESSION['dl_offer_hits'] = $hits;
        $module = (string) ($_POST['module'] ?? '');
        $allowed = array_map('intval', (json_decode((string) $o->parcel_json, true) ?: [])[$module] ?? []);
        $ids = array_map('intval', is_array($_POST['parcels'] ?? null) ? $_POST['parcels'] : []);
        if (!$ids) throw new DomainException('Tick at least one parcel');
        if (array_diff($ids, $allowed)) throw new DomainException('A parcel is not part of this offer');
        $c = dl_config();
        $id = $s->quote($owner, $module, $ids, (string) ($_POST['place_id'] ?? ''), (string) $c['default_mode'], (string) ($_POST['contact_name'] ?? ''), (string) ($_POST['contact_phone'] ?? ''), (string) ($_POST['instructions'] ?? ''));
        $s->sql('UPDATE cdb_delivery_offers SET request_id = ?, declined_at = NULL WHERE id = ?', [$id, (int) $o->id]);
        $r = $s->sql('SELECT state FROM cdb_delivery_requests WHERE id = ?', [$id])->fetchColumn();
        if ($r === 'awaiting_price') {
            $s->messageTo($id, 'asked', $owner, 'We received your delivery request. Our team is working out the price and will message you with it. Follow it here: ' . dl_offerUrl($token), ['app']);
        }
        if (function_exists('cdp_activityLog')) cdp_activityLog(['module' => 'last_mile', 'action' => 'delivery.offer_quote', 'action_label' => 'Customer asked for delivery from an offer', 'verb' => 'create', 'outcome' => 'ok', 'entity_type' => 'delivery_request', 'entity_id' => $id, 'summary' => 'Delivery #' . $id . ' from offer #' . $o->id . ' (' . $r . ')']);
        sl_json(['success' => true, 'redirect' => $back]);
    }
    if (!$o->request_id && !in_array($op, ['decline', 'undecline'], true)) throw new DomainException('Choose your location first');
    if ($op === 'approve') {
        $s->approve((int) $o->request_id, $owner);
        sl_json(['success' => true, 'message' => 'Delivery approved', 'redirect' => $back]);
    }
    if ($op === 'cancel') {
        $s->transition((int) $o->request_id, $owner, 'customer', 0, 'cancel', ['note' => 'Cancelled from the delivery link']);
        $s->sql('UPDATE cdb_delivery_offers SET request_id = NULL WHERE id = ?', [(int) $o->id]);
        sl_json(['success' => true, 'redirect' => $back]);
    }
    if ($op === 'decline') {
        $s->sql('UPDATE cdb_delivery_offers SET declined_at = NOW() WHERE id = ?', [(int) $o->id]);
        sl_json(['success' => true, 'redirect' => $back]);
    }
    if ($op === 'undecline') {
        $s->sql('UPDATE cdb_delivery_offers SET declined_at = NULL WHERE id = ?', [(int) $o->id]);
        sl_json(['success' => true, 'redirect' => $back]);
    }
    throw new DomainException('Unknown action');
} catch (DomainException $e) {
    sl_json(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('delivery offer: ' . $e->getMessage());
    sl_json(['success' => false, 'message' => 'That did not work. Please try again or call us.'], 500);
}
