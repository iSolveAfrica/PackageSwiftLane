<?php
/** What the help screens open with (phone and tablet): $need = the customer's own parcels and bills that wait, $asks = the questions people ask most. Reads $d, $king. */
global $user;
$uid = (int) $_SESSION['userid'];
$kOn = !empty($king['on']);
$first = trim((string) (sl_phoneMe()['first'] ?? ''));
// What needs this customer now: their own parcels and bills only.
$need = [];
if (!empty($d['ready'])) {
    require_once CDP_ROOT . '/views/sl/data/portal.php';
    $nReady = sl_portalCount($uid, '', 'ready');
    if ($nReady > 0) {
        $one = $nReady === 1 ? (sl_portalShipments($uid, 1, 0, '', 'ready')[0] ?? null) : null;
        $need[] = ['box', $nReady . ' parcel' . ($nReady === 1 ? '' : 's') . ' ready to collect', $one ? $one['id'] : 'Bring your ID and pickup code', sl_route('PickupCodes'), 'Codes'];
    }
    foreach (sl_portalShipments($uid, 6, 0, '', 'active') as $r) {
        if (stripos($r['st'], 'ready') !== false) continue;
        $need[] = [$r['mode'] === 'Air' ? 'plane' : 'ship', $r['id'], $r['st'] . ($r['w'] !== '—' ? ' · ' . $r['w'] : ''), $r['href'], 'Track'];
        break;
    }
    if (cdp_financeEnabled() && $user->cdp_hasPermission('view_my_bills')) {
        require_once CDP_ROOT . '/helpers/customer_actions.php';
        $owe = array_values(array_filter((array) (sl_customerActions($user, $GLOBALS['core'], $uid)['items'] ?? []), fn($x) => str_starts_with((string) $x['key'], 'bill-')));
        if ($owe) $need[] = ['receipt', count($owe) . ' bill' . (count($owe) === 1 ? '' : 's') . ' to pay', count($owe) === 1 ? preg_replace('/^Unpaid bill · /u', '', (string) $owe[0]['title']) : 'Open bills on your account', sl_route('MyBills', ['filter' => 'owing']), 'See bills'];
    }
}
$asks = [['route', 'Where is my parcel?', 'Live status and arrival', 'Where is my package?', 'Where is it?'], ['key', 'How do I collect?', 'Hours, address, what to bring', 'Pickup hours and address', 'Collect']];
if (cdp_financeEnabled()) $asks[] = ['card', 'What do I owe?', 'Bills and ways to pay', 'How much do I owe?', 'What I owe'];
$asks[] = ['alert', 'Something is wrong', 'Damaged, lost or late', 'My package is lost, late or arrived damaged.', 'Problem'];
