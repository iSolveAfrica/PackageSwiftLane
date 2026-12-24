<?php
/**
 * M-CustEdit: staff edit a customer on a phone (customers_edit.php?user=). Same $d as the web page (sl_customerEditData) and the
 * same endpoints and field names: customers_edit_ajax.php (details, password, status, ID type and number, addresses, notes),
 * customers_status_ajax.php (approve, switch off), customers_avatar_edit_ajax.php and customers_document_edit_ajax.php (photos,
 * each in its own sheet), customers_delete_address_ajax.php. A customer never gets here: the page sends them to their own details.
 */
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/address_rows.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$r = $d['row'];
$id = (int) $r->id;
$doc = $d['doc'];
$profile = sl_route('CustomerProfile', ['id' => $id]);
$status = 'ajax/customers/customers_status_ajax.php';
$waiting = !(int) $r->approve;
$photo = strpos((string) $d['avatar'], 'blank') === false ? (string) $d['avatar'] : '';
$opts = function (array $list, int $cur, string $ph): string {
    $o = '<option value="">' . h($ph) . '</option>';
    foreach ($list as $x) $o .= '<option value="' . (int) $x->id . '"' . ((int) $x->id === $cur ? ' selected' : '') . '>' . h($x->name) . '</option>';
    return $o;
};
$addr = function (array $a, int $n) use ($opts, $d): string {
    ob_start(); ?>
<div class="mx-form r3-adr" data-addr-row><input type="hidden" name="address_id[]" value="<?= (int) $a['id'] ?>">
<div class="r3-ah"><b><?= $a['id'] ? 'Address ' . $n : 'New address' ?></b><button type="button" class="r3-x" <?= $a['id'] ? 'data-r3-adel' : 'data-addr-remove' ?>><i class="ic ic-sm i-trash" aria-hidden="true"></i><?= $a['id'] ? 'Delete' : 'Remove' ?></button></div>
<label class="mx-f"><small>Country</small><select class="mx-in" name="country[]" data-addr-country><?= $opts($d['countries'], (int) $a['country'], 'Choose a country') ?></select></label>
<div class="mx-two"><label class="mx-f"><small>Region</small><select class="mx-in" name="state[]" data-addr-state><?= $opts($a['states'], (int) $a['state'], 'Choose a region') ?></select></label><label class="mx-f"><small>City</small><select class="mx-in" name="city[]" data-addr-city><?= $opts($a['cities'], (int) $a['city'], 'Choose a city') ?></select></label></div>
<label class="mx-f"><small>Address</small><input class="mx-in" name="address[]" value="<?= h($a['address']) ?>"></label>
<label class="mx-f"><small>Postal / GPS code</small><input class="mx-in" name="postal[]" value="<?= h($a['postal']) ?>"></label>
</div>
<?php return ob_get_clean();
};
$rows = [
    ['icon' => 'user', 'label' => 'Open the profile', 'href' => $profile],
    $d['canAvatar'] ? ['icon' => 'image', 'label' => 'Change the profile photo', 'attrs' => 'data-sheet="ce-photo"'] : null,
];
if ($d['canApprove']) {
    if ($waiting) {
        sl_phoneSheet('ce-approve', 'Approve this customer?', '<div class="v2-shb"><p class="mx-note">' . h($d['name']) . ' can sign in from now on and gets the activation email.</p><div class="mx-btns"><button type="button" class="mx-btn" data-sl-action="' . $status . '" data-p-id="' . $id . '" data-p-approve="1" data-sl-reload>Approve and tell them</button><button type="button" class="mx-btn sec" data-sheet-close>Not yet</button></div></div>');
        $rows[] = ['icon' => 'check', 'label' => 'Approve this customer', 'attrs' => 'data-sheet="ce-approve"'];
    } elseif ((int) $r->active) {
        $rows[] = ['icon' => 'ban', 'label' => 'Switch this account off', 'bad' => true, 'attrs' => 'data-sheet="' . sl_gConfirm('ce-off', 'Switch this account off?', $d['name'] . ' can no longer sign in. Their packages, bills and history stay. You can switch it on again at any time.', 'Switch it off', $status, ['id' => $id, 'stat' => 0]) . '"'];
    } else {
        $rows[] = ['icon' => 'check', 'label' => 'Switch this account on', 'attrs' => 'data-sl-action="' . $status . '" data-p-id="' . $id . '" data-p-stat="1" data-sl-reload'];
    }
}
if ($d['canAvatar']) r3_photoSheet('ce-photo', 'Profile photo', 'ajax/customers/customers_avatar_edit_ajax.php', 'avatar', ['id' => $id, 'approve' => (int) $r->approve, 'current_avatar' => $r->avatar ?: '/uploads/blankID.jpg'], $photo, 'A square photo works best, up to 5 MB.');
$sides = ['front' => 'Front'] + ($doc['hasBackCol'] ? ['back' => 'Back'] : []);
foreach ($sides as $side => $label) {
    if ($doc[$side] !== '') sl_phoneSheet('ce-see-' . $side, $label . ' of the ID card', '<div class="v2-shb"><div class="r3-prev"><img src="' . h($doc[$side]) . '" alt="' . $label . ' of the ID card" loading="lazy"></div><div class="mx-btns">' . ($d['canDocument'] ? '<button type="button" class="mx-btn" data-sheet="ce-id-' . $side . '">Replace this photo</button>' : '') . '<button type="button" class="mx-btn sec" data-sheet-close>Close</button></div></div>');
    if ($d['canDocument']) r3_photoSheet('ce-id-' . $side, $label . ' of the ID card', 'ajax/customers/customers_document_edit_ajax.php', 'document', ['id' => $id, 'side' => $side], $doc[$side], 'All four corners must be visible, up to 5 MB. The photo saves straight away; the earlier one stays in the history.');
}
sl_phoneSheet('r3-adel', 'Delete this address?', '<div class="v2-shb"><p class="mx-note">The saved address is removed from this customer. This cannot be undone.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-r3-adel-go="ajax/customers/customers_delete_address_ajax.php">Delete the address</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
?>
<?= sl_gTop('Edit customer', $d['name'], $profile, $rows) ?>
<form id="ce-form" class="pp-form" data-sl-form data-sl-reload action="ajax/customers/customers_edit_ajax.php" method="post" autocomplete="off">
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="approve" value="<?= (int) $r->approve ?>"><input type="hidden" name="username" value="<?= h($r->username) ?>">
<?php if ($waiting): ?><div class="mx-ban warn"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>This account waits for approval. Saving any change here also approves it, without an email.<?php if ($d['canApprove']): ?> <button type="button" class="mx-lnk" data-sheet="ce-approve" aria-haspopup="dialog">Approve and tell them</button><?php endif; ?></span></div><?php endif; ?>
<section class="mx-card">
<div class="r3-ph"><span class="mx-ava"<?= $photo !== '' ? ' style="background-image:url(\'' . h($photo) . '\');color:transparent"' : '' ?>><?= h(sl_initials($d['name'])) ?></span><span class="mx-rm"><b><?= h($d['name']) ?></b><small><?= h($r->username) ?></small></span><?= $waiting ? sl_pill('Waiting', 'pending') : ((int) $r->active ? sl_pill('Active', 'delivered') : sl_pill('Off', 'plain')) ?></div>
<div class="mx-kv"><?= sl_gKv('box', 'Locker', '<span class="mono">' . h($r->locker ?: '—') . '</span>') ?><?= sl_gKv('calendar', 'Customer since', h(sl_date($r->created) ?: '—')) ?><?= sl_gKv('clock', 'Last sign-in', h(sl_date($r->lastlogin, 'j M Y, H:i') ?: 'Never')) ?></div>
</section>
<?= sl_gSec('Details', 'Blank keeps what is stored') ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= r3_in('First name', 'fname', $r->fname) ?><?= r3_in('Last name', 'lname', $r->lname) ?></div>
<?= r3_in('Email', 'email', $r->email, 'email', 'inputmode="email" autocapitalize="none" spellcheck="false"') ?>
<?= r3_in('Phone (WhatsApp)', 'phone', $r->phone, 'tel', 'inputmode="tel" placeholder="+233 20 000 0000"') ?>
<?= r3_in('Company (optional)', 'company', $r->company ?? '') ?>
<?= r3_sel('Gender', 'gender', ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other'], $r->gender, 'Not set') ?>
<?= r3_in('New password', 'password', '', 'text', 'autocomplete="new-password" minlength="6" autocapitalize="none" spellcheck="false"', 'At least 6 characters. Leave blank to keep the current one. A new one also ends their connected apps and fingerprint sign-in, which they then set up again.') ?>
</section>
<section class="mx-card mx-tgs">
<?= r3_switch('Can sign in', 'Off: the customer cannot open the app', 'active', (bool) (int) $r->active, 'ce-active') ?>
<?= r3_switch('Offers and news by email', '', 'newsletter', (bool) (int) $r->newsletter, 'ce-news') ?>
</section>
<?= sl_gSec('ID card', $doc['complete'] ? 'Complete' : 'Missing: ' . implode(', ', $doc['missing'])) ?>
<section class="mx-card mx-form">
<div class="r3-id"><?php foreach ($sides as $side => $label): $url = $doc[$side]; $sheet = $url !== '' ? 'ce-see-' . $side : 'ce-id-' . $side; ?>
<div class="r3-idc"><small><?= $label ?><?= $url !== '' ? sl_pill('On file', 'delivered') : sl_pill('None', 'pending') ?></small><?php if ($url !== '' || $d['canDocument']): ?><button type="button" class="r3-face<?= $url === '' ? ' no' : '' ?>" data-sheet="<?= $sheet ?>" aria-haspopup="dialog" aria-label="<?= $url !== '' ? 'See the ' . $side . ' of the ID card' : 'Add the ' . $side . ' of the ID card' ?>"><?= $url !== '' ? '<img src="' . h($url) . '" alt="" loading="lazy">' : '<i class="ic i-upload" aria-hidden="true"></i>Add a photo' ?></button><?php else: ?><span class="r3-face no">No photo</span><?php endif; ?></div>
<?php endforeach; ?></div>
<div class="mx-two"><?= r3_sel('ID type', 'document_type', $d['docTypes'], $r->document_type, 'Not set') ?><?= r3_in('ID number', 'document_number', $r->document_number, 'text', 'autocapitalize="characters" spellcheck="false"') ?></div>
</section>
<?= sl_gSec('Addresses') ?>
<section class="mx-card" data-addr-list>
<input type="hidden" name="total_address" value="<?= count($d['addresses']) ?>">
<?php foreach (array_values($d['addresses']) as $i => $a) echo $addr($a, $i + 1); ?>
<p class="mx-note" style="padding:14px 16px;margin:0" data-addr-empty<?= $d['addresses'] ? ' hidden' : '' ?>>No address yet.</p>
<template data-addr-tpl><?= $addr(['id' => 0, 'country' => 0, 'state' => 0, 'city' => 0, 'postal' => '', 'address' => '', 'states' => [], 'cities' => []], 0) ?></template>
<button type="button" class="r3-more" data-addr-add>Add an address</button>
</section>
<p class="mx-note">A new address is saved only when every field is filled in.</p>
<?= sl_gSec('Notes', 'Staff only') ?>
<section class="mx-card mx-form"><label class="mx-f"><small>Notes about this customer</small><textarea class="mx-in area" name="notes" rows="4"><?= h(trim((string) $r->notes)) ?></textarea></label></section>
<?php if ($d['history']): ?>
<?= sl_gSec('Photo history', 'The photo that was replaced') ?>
<section class="mx-card mx-list r3-wrap" data-r3-list data-step="5">
<?php foreach ($d['history'] as $x): $img = sl_idPhotoUrl($x->prev_document); $rem = trim((string) $x->remarks);
    $what = stripos($rem, 'back') !== false ? 'Back of ID updated' : (($rem === '' || strcasecmp($rem, 'Document updated') === 0) ? 'Front of ID updated' : $rem);
    $by = trim($x->update_by_fname . ' ' . $x->update_by_lname); $tag = $img !== '' ? 'a' : 'div'; ?>
<<?= $tag ?> class="mx-row" data-r3-item<?= $img !== '' ? ' href="' . h($img) . '" target="_blank" rel="noopener"' : '' ?>><?= $img !== '' ? '<img class="r3-thumb" src="' . h($img) . '" alt="" loading="lazy">' : '<span class="mx-li"><i class="ic i-image" aria-hidden="true"></i></span>' ?><span class="mx-rm"><b><?= h($what) ?></b><small><?= h(($by !== '' ? $by . ((int) $x->update_by === $id ? ' (the customer)' : '') . ' · ' : '') . sl_date($x->datetime, 'j M Y, H:i') . ($img === '' ? ' · no earlier photo' : '')) ?></small></span></<?= $tag ?>>
<?php endforeach; ?>
<button type="button" class="r3-more" data-r3-more hidden>Show more</button>
</section>
<?php endif; ?>
</main>
<div class="mx-foot pp-foot"><div class="mx-btns"><button type="submit" class="mx-btn">Save changes</button></div></div>
</form>
