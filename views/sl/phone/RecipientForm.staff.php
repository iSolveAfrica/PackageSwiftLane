<?php
/**
 * M-RecipientForm (staff): add (recipients_add.php) or edit (recipients_edit.php?recipient=) a recipient. Same $d, fields and
 * endpoints as the web page: recipients_check_email[_exist]_ajax.php, then recipients_add_ajax.php / recipients_edit_ajax.php;
 * recipients_delete_address_ajax.php for one address, ajax/sl/recipient_ajax.php (op=delete) for the recipient.
 *
 * The save endpoints write country, region and city as numbers and do not report an address the database refused. An empty choice
 * was refused and the address was lost behind "Updated successfully". dataJs/sl/phone/r5_recipientform.js therefore sends 0 for
 * "not chosen", sends only addresses that are new or changed, and checks lengths first. Each address keeps its own key in the
 * field names (address[s12] saved, address[n1] new); the script numbers them 0..n when it posts.
 */
require_once __DIR__ . '/_r3.php';
require_once CDP_ROOT . '/views/sl/data/recipients.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/r5_recipientform.js';
$r = $d['row'] ?? null;
$edit = $r !== null;
$id = $edit ? (int) $r->id : 0;
$list = sl_route('Recipients');
// Stored text is HTML-encoded by the endpoints, once per save: show it as it was typed, so saving does not encode it again.
$plain = function ($v): string {
    $v = (string) $v;
    for ($i = 0; $i < 6; $i++) {
        $x = html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($x === $v) break;
        $v = $x;
    }
    return $v;
};
$css = '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-r5-recipientform.css')) . '">';

// The save endpoint refuses a recipient of another branch: say so instead of showing a form that cannot be saved.
if ($edit && !sl_row('SELECT r.id FROM cdb_recipients r LEFT JOIN cdb_users u ON u.id = r.sender_id WHERE r.id = :id' . sl_rcScope(), [':id' => $id])) {
    echo $css . sl_gTop('Edit recipient', '', $list, [['icon' => 'users', 'label' => 'All recipients', 'href' => $list]]);
    echo '<main class="mx-body">' . sl_phoneState('lock', 'Another branch looks after this recipient', 'Only that branch or an administrator can change these details.', [['Back to recipients', $list]]) . '</main>';
    return;
}

$name = $edit ? trim($plain($r->fname) . ' ' . $plain($r->lname)) : '';
$owner = $edit ? sl_row('SELECT id, fname, lname, userlevel FROM cdb_users WHERE id = :id', [':id' => (int) $r->sender_id]) : null;
$ownerName = $owner ? trim($plain($owner->fname) . ' ' . $plain($owner->lname)) : '';
$ownerUrl = $owner && (int) $owner->userlevel === 1 && $user->cdp_hasPermission(['view_client_list', 'edit_client']) ? sl_route('CustomerProfile', ['id' => (int) $owner->id]) : '';
$used = 0; $parcels = 0;
if ($edit) {
    $parcels = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE receiver_id = :r AND is_deleted = 0', [':r' => $id]);
    foreach (['cdb_add_order', 'cdb_customers_packages', 'cdb_consolidate'] as $t) $used += (int) sl_scalar("SELECT COUNT(*) FROM $t WHERE receiver_id = :r", [':r' => $id]);
}

/** Options of one choice; a stored value that is not in the list keeps its place, so a save never empties it. */
$opts = function (array $rows, int $cur, string $ph, string $table): string {
    $o = '<option value="">' . h($ph) . '</option>';
    $found = $cur === 0;
    foreach ($rows as $x) {
        $on = (int) $x->id === $cur;
        $found = $found || $on;
        $o .= '<option value="' . (int) $x->id . '"' . ($on ? ' selected' : '') . '>' . h($x->name) . '</option>';
    }
    if (!$found) $o .= '<option value="' . $cur . '" selected>' . h((string) sl_scalar("SELECT name FROM $table WHERE id = :id", [':id' => $cur]) ?: 'Saved choice no longer listed') . '</option>';
    return $o;
};
$row = function (array $a, string $key, int $n) use ($opts, $d, $plain): string {
    $cities = (array) $a['cities'];
    // the web list stops at 2,000 cities
    if (count($cities) >= 2000) $cities = sl_rows('SELECT id, name FROM cdb_cities WHERE state_id = :s ORDER BY name', [':s' => (int) $a['state']]);
    $sel = function (string $f, string $label, string $html, int $was, string $sug) use ($key): string {
        return '<div class="mx-f"><label for="rf-' . $f . '-' . $key . '"><small>' . $label . '</small></label><select class="mx-in" id="rf-' . $f . '-' . $key . '" name="' . $f . '[' . $key . ']" data-rf="' . $f . '" data-was="' . ($was ?: '') . '" data-sl-address-' . $sug . '>' . $html . '</select></div>';
    };
    ob_start(); ?>
<div class="mx-form r3-adr" data-addr-row data-key="<?= h($key) ?>"><input type="hidden" name="address_id[<?= h($key) ?>]" value="<?= (int) $a['id'] ?>">
<div class="r3-ah"><b><?= $a['id'] ? 'Address ' . $n : 'New address' ?></b><button type="button" class="r3-x" <?= $a['id'] ? 'data-r3-adel aria-haspopup="dialog" aria-label="Delete address ' . $n . '"' : 'data-rf-remove aria-label="Remove this new address"' ?>><i class="ic ic-sm i-trash" aria-hidden="true"></i><?= $a['id'] ? 'Delete' : 'Remove' ?></button></div>
<div class="mx-f"><label for="rf-address-<?= h($key) ?>"><small>Address</small></label><input class="mx-in" id="rf-address-<?= h($key) ?>" name="address[<?= h($key) ?>]" value="<?= h($plain($a['address'])) ?>" data-rf="address" data-was="<?= h($plain($a['address'])) ?>" placeholder="Street, building or landmark" data-sl-address></div>
<?= $sel('country', 'Country', $opts((array) $d['countries'], (int) $a['country'], 'Choose a country', 'cdb_countries'), (int) $a['country'], 'country') ?>
<div class="mx-two"><?= $sel('state', 'Region / state', $opts((array) $a['states'], (int) $a['state'], 'Not chosen', 'cdb_states'), (int) $a['state'], 'region') ?><?= $sel('city', 'City', $opts($cities, (int) $a['city'], 'Not chosen', 'cdb_cities'), (int) $a['city'], 'city') ?></div>
<div class="mx-f"><label for="rf-postal-<?= h($key) ?>"><small>Postal / GPS code</small></label><input class="mx-in" id="rf-postal-<?= h($key) ?>" name="postal[<?= h($key) ?>]" value="<?= h($plain($a['postal'])) ?>" data-rf="postal" data-was="<?= h($plain($a['postal'])) ?>" autocapitalize="characters" autocomplete="off" spellcheck="false"></div>
</div>
<?php return ob_get_clean();
};
$blank = ['id' => 0, 'country' => 0, 'state' => 0, 'city' => 0, 'postal' => '', 'address' => '', 'states' => [], 'cities' => []];
$rows = array_values((array) ($d['addresses'] ?? []));
$in = function (string $label, string $f, string $value, string $type, string $attrs, string $hint = ''): string {
    return '<div class="mx-f"><label for="rf-' . $f . '"><small>' . h($label) . '</small></label><input class="mx-in" id="rf-' . $f . '" type="' . $type . '" name="' . $f . '" value="' . h($value) . '" aria-required="true" autocomplete="off" ' . $attrs . '>' . ($hint !== '' ? '<small class="r3-hint">' . h($hint) . '</small>' : '') . '</div>';
};

$more = [['icon' => 'users', 'label' => 'All recipients', 'href' => $list]];
if ($ownerUrl !== '') $more[] = ['icon' => 'user', 'label' => 'Open the customer', 'sub' => $ownerName, 'href' => $ownerUrl];
if ($edit && $used === 0 && $user->cdp_hasPermission(['delete_recipient', 'view_recipients'])) {
    sl_phoneSheet('rf-del', 'Delete this recipient?', '<div class="v2-shb"><p class="mx-note">' . h($name) . ' and every saved address are removed from the address book.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-sl-action="ajax/sl/recipient_ajax.php" data-p-op="delete" data-p-id="' . $id . '" data-rf-deleted>Delete the recipient</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
    $more[] = ['icon' => 'trash', 'label' => 'Delete this recipient', 'bad' => true, 'attrs' => 'data-sheet="rf-del"'];
}
if ($edit) sl_phoneSheet('r3-adel', 'Delete this address?', '<div class="v2-shb"><p class="mx-note">The saved address is removed straight away. An address that a parcel uses cannot be deleted.</p><div class="mx-btns"><button type="button" class="mx-btn bad" data-r3-adel-go="ajax/recipients/recipients_delete_address_ajax.php">Delete the address</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');
?>
<?= $css ?>
<?= sl_gTop($edit ? 'Edit recipient' : 'Add recipient', $name, $list, $more) ?>
<form id="rf-form" class="pp-form" method="post" novalidate autocomplete="off" data-edit="<?= $edit ? 1 : 0 ?>" data-original="<?= $edit ? h($plain($r->email)) : '' ?>" data-list="<?= h($list) ?>">
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<?php if ($edit): ?>
<input type="hidden" name="recipient_id" value="<?= $id ?>">
<section class="mx-card">
<div class="r3-ph"><span class="mx-ava"><?= h(sl_initials($name)) ?></span><span class="mx-rm"><b><?= h($name) ?></b><small><?= h($plain($r->phone)) ?></small></span></div>
<div class="mx-kv"><?= sl_gKv('user', 'Address book of', $ownerName === '' ? '—' : ($ownerUrl !== '' ? '<a class="rf-own" href="' . h($ownerUrl) . '">' . h($ownerName) . '</a>' : h($ownerName))) ?><?= sl_gKv('box', 'Parcels', (string) $parcels) ?></div>
</section>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-users" aria-hidden="true"></i><span>A person or business that parcels are sent to. This recipient is saved in your own address book.</span></div>
<?php endif; ?>
<?= sl_gSec('Recipient') ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= $in('First name', 'fname', $edit ? $plain($r->fname) : '', 'text', 'autocapitalize="words"') ?><?= $in('Last name', 'lname', $edit ? $plain($r->lname) : '', 'text', 'autocapitalize="words"') ?></div>
<?= $in('E-mail', 'email', $edit ? $plain($r->email) : '', 'email', 'inputmode="email" autocapitalize="none" spellcheck="false"', 'Must not belong to another recipient') ?>
<?= $in('Phone', 'phone_custom', $edit ? $plain($r->phone) : '', 'tel', 'inputmode="tel" placeholder="+233 20 000 0000"') ?>
</section>
<?= sl_gSec('Addresses') ?>
<section class="mx-card" data-addr-list>
<?php foreach ($rows as $i => $a) echo $row($a, 's' . (int) $a['id'], $i + 1); ?>
<?php if (!$rows) echo $row($blank, 'n0', 0); ?>
<p class="mx-note rf-none" data-addr-empty hidden>No address yet.</p>
<template data-rf-tpl><?= $row($blank, 'KEY', 0) ?></template>
<button type="button" class="r3-more" data-rf-add>Add <?= $rows ? 'another' : 'an' ?> address</button>
</section>
<p class="mx-note">Region and city can stay open when they are not known.</p>
</main>
<div class="mx-foot pp-foot"><div class="mx-btns"><button type="submit" class="mx-btn"><?= $edit ? 'Save changes' : 'Add recipient' ?></button></div></div>
</form>
