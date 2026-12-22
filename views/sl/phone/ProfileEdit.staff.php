<?php
/**
 * My account security for staff (customers_profile_edit.php?edit=1), and any account opened by an administrator (?edit=1&user=ID).
 * Same $d as the web page (sl_profileEditData) and the same endpoints and field names:
 *   ajax/save_profile_document_ajax.php              document_type, document_number; photos document_photo / document_photo_back
 *   ajax/send_profile_phone_otp_ajax.php, ajax/verify_profile_phone_otp_ajax.php   own WhatsApp number with a code
 *   ajax/sl/account_security_ajax.php                revoke_device, revoke_all_devices (own account)
 *   ajax/customers/customers_profile_edit_ajax.php   customer accounts: name, e-mail, gender, notes, addresses, password
 *   ajax/customers/customers_avatar_edit_ajax.php    customer accounts: photo
 * Customers have their own screen (ProfileEdit.customer.php); riders are sent to rider_account.php by the page.
 */
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/r5_profileedit.js';
$r = $d['row'];
$id = (int) $r->id;
$own = $d['isOwn'];
$client = $d['isClient'];
$doc = $d['doc'];
$pw = $d['pass'];
$ps = $d['phoneStatus'];
$phone = trim((string) $r->phone);
$todo = $d['todo'];
$rider = !$client && (cdp_roleHasFlag((int) $r->userlevel, 'is_driver') || (int) $r->userlevel === 3);
$photo = strpos((string) $d['avatar'], 'blank') === false ? (string) $d['avatar'] : '';
// The rule the save endpoints use for somebody else's account: without it the screen only shows.
require_once CDP_ROOT . '/helpers/ajax_guard.php';
$may = $own || (cdp_canManageUser($user, (int) $r->userlevel) && cdp_ajaxRowInAgencyScope((object) ['agency' => $r->agency_id ?? null]));
$editUrl = $client || !$may ? '' : ($rider ? ($user->cdp_hasPermission('drivers_edit') ? 'drivers_edit.php?user=' . $id : '') : ($own || $user->cdp_hasPermission('edit_user') ? 'users_edit.php?user=' . $id : ''));
// The save endpoint stores & as &amp;: show what the person typed, so saving again does not grow it.
$plain = fn($v): string => html_entity_decode(trim((string) $v), ENT_QUOTES | ENT_HTML5, 'UTF-8');
$profile = $client ? sl_route('CustomerProfile', ['id' => $id]) : 'staff_profile.php?user=' . $id;
$back = $own ? 'menu.php' : $profile;
$docAjax = 'ajax/save_profile_document_ajax.php';
$secAjax = 'ajax/sl/account_security_ajax.php';
$detAjax = 'ajax/customers/customers_profile_edit_ajax.php';

// One line of the sign-in list. $go: '' | trusted attributes of a button | ['href' => url].
$line = function (string $icon, string $title, string $sub, string $pill, $go = ''): string {
    $in = '<span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($title) . '</b><small>' . $sub . '</small></span><span class="mx-rr">' . $pill . '</span>';
    $ch = '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
    if (is_array($go)) return '<a class="mx-row" href="' . h($go['href']) . '">' . $in . $ch . '</a>';
    return $go === '' ? '<div class="mx-row">' . $in . '</div>' : '<button type="button" class="mx-row" ' . $go . '>' . $in . $ch . '</button>';
};

/* ---- sheets ---- */
$sides = ['front' => 'Front'] + ($doc['hasBackCol'] ? ['back' => 'Back'] : []);
$sideField = ['front' => 'document_photo', 'back' => 'document_photo_back'];
foreach ($sides as $side => $label) {
    if ($doc[$side] !== '') sl_phoneSheet('pe5-see-' . $side, $label . ' of the ID card', '<div class="v2-shb"><div class="r3-prev"><img src="' . h($doc[$side]) . '" alt="' . $label . ' of the ID card" loading="lazy"></div><div class="mx-btns">' . ($may ? '<button type="button" class="mx-btn" data-sheet="pe5-id-' . $side . '">Replace this photo</button>' : '') . '<button type="button" class="mx-btn sec" data-sheet-close>Close</button></div></div>');
    if ($may) r3_photoSheet('pe5-id-' . $side, $label . ' of the ID card', $docAjax, $sideField[$side], ['id' => $id], $doc[$side], 'A clear photo with all four corners visible, up to 5 MB.');
}
if ($client && $may) {
    r3_photoSheet('pe5-photo', 'Profile photo', 'ajax/customers/customers_avatar_edit_ajax.php', 'avatar', ['id' => $id], $photo, 'A square photo works best, up to 5 MB.');
    sl_phoneSheet('pe5-pass', 'Change the password', '<form class="v2-shb" id="pe5-passf" data-sl-form data-sl-reload action="' . $detAjax . '" method="post" autocomplete="off"><input type="hidden" name="id" value="' . $id . '">'
        . r3_in('New password', 'password', '', 'password', 'autocomplete="new-password" required', 'At least 6 characters. Tell the customer their new password.')
        . '<div class="mx-btns"><button type="submit" class="mx-btn">Save password</button><button type="button" class="mx-btn sec" data-sheet-close>Cancel</button></div></form>');
    sl_phoneSheet('r3-adel', 'Delete this address?', '<div class="v2-shb"><p class="mx-note">The saved address is removed from this customer. This cannot be undone.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-r3-adel-go="ajax/customers/customers_delete_address_ajax.php">Delete the address</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
}
if ($own) {
    sl_phoneSheet('pe5-wa', 'Your WhatsApp number', '<div class="v2-shb" id="pe5-wab"><div class="r5p-st" data-step="1"><p class="mx-note">Is this the number you use on WhatsApp? Change it if not. We may send a code to confirm it.</p>'
        . r3_in('Phone with country code', 'wa_phone', $phone, 'tel', 'id="pe5-phone" inputmode="tel" autocomplete="tel" placeholder="+233 20 000 0000"')
        . '<div class="mx-btns"><button type="button" class="mx-btn" id="pe5-send">Send code</button><button type="button" class="mx-btn sec" data-sheet-close>Cancel</button></div></div>'
        . '<div class="r5p-st" data-step="2" hidden><p class="mx-note">Enter the 6-digit code sent to <b id="pe5-masked"></b>.</p>'
        . r3_in('Code from WhatsApp', 'wa_code', '', 'text', 'id="pe5-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"')
        . '<div class="mx-btns"><button type="button" class="mx-btn" id="pe5-verify">Confirm number</button><button type="button" class="mx-btn sec" id="pe5-resend">Send the code again</button><button type="button" class="mx-btn sec" id="pe5-other">Use another number</button></div></div>'
        . '<p class="mx-note" id="pe5-ok" role="status" hidden></p></div>');
    if ($d['devices']) {
        $n = count($d['devices']);
        sl_phoneSheet('pe5-forget', 'Forget this device?', '<div class="v2-shb"><p class="mx-note"><b data-r5p-dev></b> asks for a sign-in code next time.</p><div class="mx-btns"><button type="button" class="mx-btn bad" id="pe5-fgo" data-sl-action="' . $secAjax . '" data-p-op="revoke_device" data-p-id="0" data-sl-reload>Forget this device</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
        sl_gConfirm('pe5-forget-all', $n === 1 ? 'Forget the remembered device?' : 'Forget all ' . $n . ' devices?', ($n === 1 ? 'It asks' : 'Each one, this browser included, asks') . ' for a sign-in code next time.', $n === 1 ? 'Forget it' : 'Forget all', $secAjax, ['op' => 'revoke_all_devices']);
    }
}

/* ---- customer addresses: the markup dataJs/sl/address_rows.js works with ---- */
$opts = function (array $list, int $cur, string $ph): string {
    $o = '<option value="">' . h($ph) . '</option>';
    foreach ($list as $x) $o .= '<option value="' . (int) $x->id . '"' . ((int) $x->id === $cur ? ' selected' : '') . '>' . h($x->name) . '</option>';
    return $o;
};
$addr = function (array $a, int $n) use ($opts, $d, $plain): string {
    ob_start(); ?>
<div class="mx-form r3-adr" data-addr-row><input type="hidden" name="address_id[]" value="<?= (int) $a['id'] ?>">
<div class="r3-ah"><b><?= $a['id'] ? 'Address ' . $n : 'New address' ?></b><button type="button" class="r3-x" <?= $a['id'] ? 'data-r3-adel' : 'data-addr-remove' ?>><i class="ic ic-sm i-trash" aria-hidden="true"></i><?= $a['id'] ? 'Delete' : 'Remove' ?></button></div>
<label class="mx-f"><small>Country</small><select class="mx-in" name="country[]" data-addr-country><?= $opts($d['countries'], (int) $a['country'], 'Choose a country') ?></select></label>
<div class="mx-two"><label class="mx-f"><small>Region</small><select class="mx-in" name="state[]" data-addr-state><?= $opts($a['states'], (int) $a['state'], 'Choose a region') ?></select></label><label class="mx-f"><small>City</small><select class="mx-in" name="city[]" data-addr-city><?= $opts($a['cities'], (int) $a['city'], 'Choose a city') ?></select></label></div>
<label class="mx-f"><small>Address</small><input class="mx-in" name="address[]" value="<?= h($plain($a['address'])) ?>"></label>
<label class="mx-f"><small>Postal / GPS code</small><input class="mx-in" name="postal[]" value="<?= h($plain($a['postal'])) ?>"></label>
</div>
<?php return ob_get_clean();
};
$tabs = $client && $may;
if ($tabs) $slPhone['scripts'][] = 'dataJs/sl/address_rows.js';
$names = ['phone' => 'WhatsApp number', 'idno' => 'ID type and number', 'front' => 'front of the ID card', 'back' => 'back of the ID card', 'password' => 'new password'];
$left = array_map(fn($k) => $names[$k] ?? $k, $todo);
$rows = $own ? [
    $editUrl !== '' ? ['icon' => 'edit', 'label' => 'Edit my staff profile', 'sub' => 'Name, e-mail and phone', 'href' => $editUrl] : null,
    ['icon' => 'image', 'label' => 'My photo', 'href' => 'my_photo.php'],
    ['icon' => 'shield', 'label' => 'Sign-in protection', 'sub' => '2-step sign-in and this phone', 'href' => sl_route('AccountSecurity')],
    ['icon' => 'phone', 'label' => 'Signed-in devices', 'href' => 'sessions.php'],
] : [
    ['icon' => 'user', 'label' => 'Open the profile', 'href' => $profile],
    $client && $may ? ['icon' => 'image', 'label' => 'Change the profile photo', 'attrs' => 'data-sheet="pe5-photo"'] : null,
    $client && $user->cdp_hasPermission('edit_client') ? ['icon' => 'edit', 'label' => 'Edit customer', 'sub' => 'Phone, company and status', 'href' => 'customers_edit.php?user=' . $id] : null,
    $editUrl !== '' ? ['icon' => 'edit', 'label' => $rider ? 'Edit rider' : 'Edit account', 'sub' => 'Name, e-mail, phone and password', 'href' => $editUrl] : null,
];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r5-profileedit.css')) ?>">
<?= sl_gTop($own ? 'My account security' : 'Account security', $d['name'], $back, $rows) ?>
<main class="mx-body">
<?php if ($may) include __DIR__ . '/_discard.php'; ?>
<?php if (!$may): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>You can look at this account but not change it: that needs a higher role, or the branch this account belongs to.</span></div>
<section class="mx-card mx-list"><?= sl_gGo('user', 'Open the profile', 'Details and history', $profile) ?></section><?php endif; ?>
<section class="mx-card">
<div class="r3-ph"><span class="mx-ava"<?= $photo !== '' ? ' style="background-image:url(\'' . h($photo) . '\');color:transparent"' : '' ?>><?= h(sl_initials($d['name'])) ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b><small><?= h($r->username) ?><?= $client && (string) ($r->locker ?? '') !== '' ? ' · ' . h($r->locker) : '' ?></small></span></div>
<div class="r5p-sc"><div><b><?= (int) $d['done'] ?> of <?= (int) $d['items'] ?> done</b><?= $todo ? sl_pill(count($todo) . ' to do', 'onway') : sl_pill('In order', 'delivered') ?></div>
<span class="r5p-pb" aria-hidden="true"><i style="width:<?= $d['items'] > 0 ? (int) round($d['done'] / $d['items'] * 100) : 0 ?>%"></i></span>
<small><?= $left ? 'Still missing: ' . h(implode(', ', $left)) . '.' : 'Nothing needs attention.' ?></small></div>
</section>
<?php if ($tabs): ?>
<div class="mx-fseg" role="tablist" aria-label="Account sections" data-v2-tabs id="pe5-tabs"><button type="button" role="tab" class="on" aria-selected="true" aria-controls="pe5-sec" id="pe5-t1" data-hash="account-security">Security and ID</button><button type="button" role="tab" aria-selected="false" aria-controls="pe5-det" id="pe5-t2" data-hash="details">Details</button></div>
<?php endif; ?>
<div class="r3-col" id="pe5-sec"<?= $tabs ? ' role="tabpanel" aria-labelledby="pe5-t1"' : '' ?>>
<?= sl_gSec('Sign-in') ?>
<section class="mx-card mx-list r3-wrap">
<?php
$pwSub = $pw['changed'] !== '' ? 'Changed ' . h($pw['changed']) . ($pw['next'] !== '' ? ' · ' . ($pw['expired'] ? 'a new one was due ' : 'next change due ') . h($pw['next']) : '') : 'No change on record';
$pwPill = $pw['expired'] ? sl_pill('Change it', 'onway') : ($pw['changed'] !== '' ? sl_pill('Done', 'delivered') : sl_pill('Not recorded', 'plain'));
echo $line('lock', 'Password', $pwSub, $pwPill, $own ? ['href' => sl_route('PasswordReset')] : ($client ? ($may ? 'data-sheet="pe5-pass" aria-haspopup="dialog"' : '') : ($editUrl !== '' ? ['href' => $editUrl] : '')));
echo $line('phone', 'WhatsApp number', $phone === '' ? 'No number on file' : '<span class="mono">' . h($phone) . '</span>', $phone === '' ? sl_pill('Missing', 'pending') : ($ps === 'verified' ? sl_pill('Confirmed', 'delivered') : sl_pill('Not confirmed', 'onway')), $own ? 'data-sheet="pe5-wa" aria-haspopup="dialog"' : '');
if ($d['passkeys'] !== null) {
    $n = (int) $d['passkeys'];
    echo $line('key', 'Fingerprint or face sign-in', $n ? 'Set up on ' . $n . ($n === 1 ? ' device' : ' devices') : 'Optional: no password to type', $n ? sl_pill('On', 'delivered') : sl_pill('Off', 'plain'), ['href' => 'passkeys.php']);
}
?>
</section>
<?php if (!$own): ?><p class="mx-note">Only the person can confirm their WhatsApp number, from their own account.</p><?php endif; ?>
<?= sl_gSec('ID card', $doc['complete'] ? 'Complete' : 'Missing: ' . implode(', ', $doc['missing'])) ?>
<?php /* two forms with an "id" field would share one draft (discard.js): only the Details form keeps one */ ?>
<form id="pe5-doc" class="mx-card mx-form"<?= $tabs ? ' data-no-discard' : '' ?> data-sl-form data-sl-reload action="<?= $docAjax ?>" method="post" autocomplete="off">
<input type="hidden" name="id" value="<?= $id ?>">
<div class="r3-id"><?php foreach ($sides as $side => $label): $url = $doc[$side]; ?>
<div class="r3-idc"><small><?= $label ?><?= $url !== '' ? sl_pill('On file', 'delivered') : sl_pill('None', 'pending') ?></small><?php if ($url !== '' || $may): ?><button type="button" class="r3-face<?= $url === '' ? ' no' : '' ?>" data-sheet="pe5-<?= $url !== '' ? 'see' : 'id' ?>-<?= $side ?>" aria-haspopup="dialog" aria-label="<?= $url !== '' ? 'See the ' . $side . ' of the ID card' : 'Add the ' . $side . ' of the ID card' ?>"><?= $url !== '' ? '<img src="' . h($url) . '" alt="" loading="lazy">' : '<i class="ic i-upload" aria-hidden="true"></i>Add a photo' ?></button><?php else: ?><span class="r3-face no">No photo</span><?php endif; ?></div>
<?php endforeach; ?></div>
<?php if ($may): ?>
<?= r3_sel('ID type', 'document_type', $d['docTypes'], $doc['type'], 'Choose') ?>
<?= r3_in('ID number', 'document_number', $doc['number'], 'text', 'placeholder="As printed on the card" autocapitalize="characters" spellcheck="false" autocomplete="off"') ?>
<button type="submit" class="mx-btn">Save type and number</button>
<?php else: ?>
<div class="mx-kv r5p-kv"><?= sl_gKv('card', 'ID type', h($doc['typeLabel'] ?: '—')) ?><?= sl_gKv('hash', 'ID number', '<span class="mono">' . h($doc['number'] ?: '—') . '</span>') ?></div>
<?php endif; ?>
</form>
<?php if ($own): $devs = $d['devices']; ?>
<?= sl_gSec('Remembered devices', $devs ? count($devs) . ' remembered' : '') ?>
<?php if ($devs): ?>
<section class="mx-card mx-list r3-wrap" data-r3-list data-step="5">
<?php foreach ($devs as $dv): ?>
<div class="mx-row" data-r3-item><span class="mx-li"><i class="ic i-<?= $dv['mobile'] ? 'phone' : 'monitor' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($dv['label']) ?><?= $dv['current'] ? ' · this browser' : '' ?></b><small><?= h(ucfirst($dv['used'])) ?><?= $dv['ip'] !== '' ? ' · IP ' . h($dv['ip']) : '' ?> · added <?= h($dv['added']) ?></small></span><button type="button" class="r3-x" data-r5p-forget="<?= (int) $dv['id'] ?>" data-name="<?= h($dv['label']) ?>" aria-haspopup="dialog" aria-label="Forget <?= h($dv['label']) ?>">Forget</button></div>
<?php endforeach; ?>
<button type="button" class="r3-more" data-r3-more hidden>Show more</button>
</section>
<p class="mx-note">These browsers skip the sign-in code for 60 days.</p>
<button type="button" class="mx-btn bad" data-sheet="pe5-forget-all" aria-haspopup="dialog">Forget all devices</button>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('monitor', 'No remembered devices', 'A device shows here after you choose “Remember this device” at sign-in.') ?></section>
<?php endif; ?>
<?= sl_gSec('Recent sign-ins', $d['signins'] ? ($d['failed'] ? (int) $d['failed'] . ' failed' : 'All successful') : '') ?>
<?php if ($d['signins']): ?>
<section class="mx-card mx-list r3-wrap">
<?php foreach ($d['signins'] as $s): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= $s['ok'] ? 'check' : 'alert' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $s['ok'] ? 'Signed in' : 'Failed sign-in' ?></b><small><?= h($s['device']) ?><?= $s['ip'] !== '' ? ' · IP ' . h($s['ip']) : '' ?></small><small><?= h($s['at']) ?></small></span><span class="mx-rr"><small><?= h($s['ago']) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php if ($d['failed']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Not you? <a class="mx-lnk" href="<?= h(sl_route('PasswordReset')) ?>">Change your password</a> and forget the devices you do not know.</span></div><?php endif; ?>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('clock', 'No sign-ins recorded yet', 'Your last five sign-ins show here.') ?></section>
<?php endif; ?>
<?php endif; ?>
</div>
<?php if ($tabs): ?>
<div class="r3-col" id="pe5-det" role="tabpanel" aria-labelledby="pe5-t2" hidden>
<section class="mx-card mx-list"><?= sl_phoneSheetRow(['icon' => 'image', 'label' => 'Profile photo', 'sub' => $photo !== '' ? 'Change the photo on file' : 'No photo yet', 'attrs' => 'data-sheet="pe5-photo" aria-haspopup="dialog"']) ?></section>
<form id="pe5-form" class="r3-col" data-sl-form data-sl-reload action="<?= $detAjax ?>" method="post" autocomplete="off">
<input type="hidden" name="id" value="<?= $id ?>">
<?= sl_gSec('Personal details', 'Blank keeps what is stored') ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= r3_in('First name', 'fname', $plain($r->fname)) ?><?= r3_in('Last name', 'lname', $plain($r->lname)) ?></div>
<?= r3_in('E-mail', 'email', $r->email, 'text', 'inputmode="email" autocapitalize="none" spellcheck="false"') ?>
<?= r3_sel('Gender', 'gender', ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other'], $r->gender, 'Not set') ?>
<label class="mx-f"><small>Notes</small><textarea class="mx-in area" name="notes" rows="3" placeholder="Delivery instructions or anything we should know"><?= h($plain($r->notes)) ?></textarea></label>
</section>
<?= sl_gSec('Addresses', 'Optional') ?>
<section class="mx-card" data-addr-list>
<input type="hidden" name="total_address" value="<?= count($d['addresses']) ?>">
<?php foreach (array_values($d['addresses']) as $i => $a) echo $addr($a, $i + 1); ?>
<p class="mx-note r5p-none" data-addr-empty<?= $d['addresses'] ? ' hidden' : '' ?>>No address yet.</p>
<template data-addr-tpl><?= $addr(['id' => 0, 'country' => 0, 'state' => 0, 'city' => 0, 'postal' => '', 'address' => '', 'states' => [], 'cities' => []], 0) ?></template>
<button type="button" class="r3-more" data-addr-add>Add an address</button>
</section>
<p class="mx-note">A new address needs all of its fields. Leave a new block empty to skip it.</p>
</form>
</div>
<?php endif; ?>
</main>
<?php if ($tabs): ?><div class="mx-foot pp-foot" id="pe5-foot" hidden><div class="mx-btns"><button type="submit" class="mx-btn" form="pe5-form">Save details</button></div></div><?php endif; ?>
