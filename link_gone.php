<?php
/**
 * Link no longer works (board M-LinkGone): where a link lands when the thing behind it has ended, moved or was deleted.
 *   link_gone.php?w=offer|job|ticket|parcel|bill|page
 * Says what happened in general and where to go next. It never confirms whether a number exists and never names a record,
 * so it needs no sign-in. Only ?w=offer&id= adds the date the offer ended, and only for the customer it was sent to.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'views/sl/data/phone_personal.php';
$role = $user->cdp_loginCheck() === true ? sl_ppRole() : 'public';
sl_ppPhoneOnly($role === 'public' ? 'login.php' : 'index.php');
$w = in_array($_GET['w'] ?? '', ['offer', 'job', 'ticket', 'parcel', 'bill', 'page'], true) ? $_GET['w'] : 'page';
$home = $role === 'public' ? ['Sign in', 'login.php'] : ['Go to home', sl_route('Main')];
$parcels = ['customer' => ['Go to my parcels', sl_route('MyParcels')], 'rider' => ['See my jobs', sl_route('RiderQueue')], 'staff' => ['Go to my queue', 'my_queue.php'], 'public' => ['Track a parcel', 'track.php']][$role];
$help = ['customer' => ['Go to support', 'support.php'], 'rider' => ['Ask dispatch', sl_route('RiderChat')], 'staff' => ['Go to tickets', 'support_inbox.php'], 'public' => $home][$role];
$until = null;
if ($w === 'offer' && $role === 'customer' && (int) ($_GET['id'] ?? 0) > 0) {
    $until = sl_scalar('SELECT expires_at FROM cdb_delivery_offers WHERE id = :i AND customer_id = :u AND expires_at <= NOW()', [':i' => (int) $_GET['id'], ':u' => (int) $_SESSION['userid']]) ?: null;
}
$st = [
    'offer' => ['clock', 'wait', 'This delivery offer has ended', ($until ? 'It was open until ' . sl_date($until, 'D, M j, H:i') . '. ' : 'Delivery offers are open for a limited time. ') . 'You can still ask for a delivery yourself.', $role === 'customer' ? ['Ask for a delivery', sl_route('DeliveryRequest')] : $home, $parcels],
    'job' => ['box', '', 'This job is not yours any more', 'Dispatch moved it, or it was finished or cancelled. You don’t need to do anything.', $role === 'rider' ? $parcels : $home, $help],
    'ticket' => ['message', '', 'This ticket is not here any more', 'It was closed and removed, or joined to another one. Your other conversations are still in support.', $help, $home],
    'parcel' => ['box', '', 'This parcel can’t be opened', 'The link may be old, or the parcel belongs to another account.', $parcels, $help],
    'bill' => ['receipt', '', 'This bill can’t be opened', 'It may have been replaced by a newer one, or it belongs to another account.', $role === 'customer' ? ['See my bills', sl_route('MyBills')] : $home, $help],
    'page' => ['link', '', 'This link doesn’t work any more', 'It may be old, or the page has moved.', $home, $help],
][$w];
$acts = [[$st[4][0], $st[4][1]]];
if ($st[5][1] !== $st[4][1]) $acts[] = [$st[5][0], $st[5][1], true];
sl_render('LinkGone', ['id' => 'linkgone', 'title' => 'Link no longer works', 'board' => '', 'plain' => true], ['w' => $w, 'role' => $role, 'icon' => $st[0], 'tone' => $st[1], 'head' => $st[2], 'text' => $st[3], 'acts' => $acts]);
