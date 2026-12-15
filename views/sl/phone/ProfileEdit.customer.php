<?php
/**
 * M-CDetails "Details and addresses": the customer's own name, e-mail, gender, delivery notes, photo and
 * addresses (customers_profile_edit.php?edit=1, sl_profileEditData()). Password, WhatsApp number and the ID card
 * are on "Security and ID" (account_security.php, views/sl/phone/AccountSecurity.customer.php).
 * Writes go to the same legacy endpoints and field names as views/sl/pages/ProfileEdit.php:
 *   ajax/customers/customers_avatar_edit_ajax.php   photo (id, avatar)
 *   ajax/customers/customers_profile_edit_ajax.php  fname, lname, email, gender, notes, addresses (address_rows.js)
 */
$slPhone['nav'] = 'none';
$slPhone['scripts'][] = 'dataJs/sl/address_rows.js';
$r = $d['row'];
$id = (int) $r->id;
$doc = (array) ($d['doc'] ?? []);
$ps = (string) ($d['phoneStatus'] ?? 'unknown');
$phone = trim((string) $r->phone);
$own = !empty($d['isOwn']);
$name = (string) ($d['name'] ?? '');
$ini = function_exists('sl_initials') ? sl_initials($name ?: 'U') : '';
$countries = (array) ($d['countries'] ?? []);
$addrDelete = 'ajax/customers/customers_delete_address_ajax.php';
$sel = function (string $nm, array $opts, int $cur, string $ph, string $kind): string {
    $o = '<option value="">' . h($ph) . '</option>';
    foreach ($opts as $x) $o .= '<option value="' . (int) $x->id . '"' . ((int) $x->id === $cur ? ' selected' : '') . '>' . h($x->name) . '</option>';
    return '<select class="mx-in mx-inp" name="' . h($nm) . '[]" data-addr-' . $kind . '>' . $o . '</select>';
};
// "City · Country" of a saved row, from the option lists the row already carries.
$where = function (array $a) use ($countries): string {
    $name = function (array $opts, int $id): string { foreach ($opts as $o) if ((int) $o->id === $id) return (string) $o->name; return ''; };
    return trim(implode(' · ', array_filter([$name((array) ($a['cities'] ?? []), (int) $a['city']), $name($countries, (int) $a['country'])])));
};
$rowHtml = function (array $a) use ($sel, $countries, $addrDelete, $where): string {
    ob_start(); ?>
<section class="b3-cd b3-adr" data-addr-row><input type="hidden" name="address_id[]" value="<?= (int) $a['id'] ?>">
<div class="b3-ch"><span class="mx-rm"><b><?= $a['id'] ? 'Address' : 'New address' ?></b><small><?= h($a['id'] ? ($where($a) !== '' ? $where($a) : 'Saved address') : 'Fill in every field') ?></small></span><?php if ($a['id'] && empty($a['notFirst'])): ?><span class="b3-st ink">Default</span><?php else: ?><button type="button" class="b3-x bad" data-addr-remove<?= $a['id'] ? ' data-addr-delete="' . h($addrDelete) . '" data-id="' . (int) $a['id'] . '"' : '' ?>><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete</button><?php endif; ?></div>
<label class="mx-f"><small>Country *</small><?= $sel('country', $countries, (int) $a['country'], 'Choose a country', 'country') ?></label>
<div class="mx-two"><label class="mx-f"><small>Region / state *</small><?= $sel('state', (array) $a['states'], (int) $a['state'], 'Choose a region', 'state') ?></label><label class="mx-f"><small>City *</small><?= $sel('city', (array) $a['cities'], (int) $a['city'], 'Choose a city', 'city') ?></label></div>
<label class="mx-f"><small>Address *</small><input class="mx-in mx-inp" name="address[]" value="<?= h($a['address']) ?>" placeholder="Street, house number, landmark" autocomplete="street-address"></label>
<label class="mx-f"><small>Postal / GPS code *</small><input class="mx-in mx-inp mono" name="postal[]" value="<?= h($a['postal']) ?>"></label>
</section>
<?php return ob_get_clean();
};
$blank = ['id' => 0, 'country' => 0, 'state' => 0, 'city' => 0, 'postal' => '', 'address' => '', 'states' => [], 'cities' => []];
$addrs = (array) ($d['addresses'] ?? []);
foreach ($addrs as $i => $a) { if ($i > 0) $addrs[$i]['notFirst'] = true; }
$pw = (array) ($d['pass'] ?? []);
$types = (array) ($d['docTypes'] ?? []);
if (($doc['type'] ?? '') !== '' && !isset($types[$doc['type']])) $types[$doc['type']] = $doc['type'];
$todo = count((array) ($d['todo'] ?? []));
$pct = (int) ($d['items'] ?? 0) > 0 ? (int) round((int) $d['done'] / (int) $d['items'] * 100) : 0;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_phoneTop('Details and addresses', '', ['back' => sl_route('MyAccount')], '<a class="mx-ib" href="#more" aria-label="More actions"><i class="ic i-more" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<form data-sl-form data-sl-reload action="ajax/customers/customers_avatar_edit_ajax.php" method="post" enctype="multipart/form-data" id="pe-photo">
<input type="hidden" name="id" value="<?= $id ?>">
<section class="b3-ph"><span class="b3-av xl pc-av"<?= !empty($d['avatar']) && strpos((string) $d['avatar'], 'blank') === false ? ' style="background-image:url(\'' . h($d['avatar']) . '\');background-size:cover;color:transparent"' : '' ?> id="pe-avatar-prev"><?= empty($d['avatar']) || strpos((string) $d['avatar'], 'blank') !== false ? h($ini) : '' ?></span><span class="mx-rm"><b>Profile photo</b><small>JPG, PNG or GIF · a square photo works best</small><span class="b3-pl"><label class="pc-btnrow" style="cursor:pointer"><i class="ic ic-sm i-upload" aria-hidden="true"></i>Upload photo<input type="file" name="avatar" accept="image/*" class="pc-vh" data-pe-avatar></label><button type="submit" id="pe-photo-save" disabled><i class="ic ic-sm i-check" aria-hidden="true"></i>Save photo</button><a href="<?= h(sl_route('UserHome')) ?>"><i class="ic ic-sm i-wand" aria-hidden="true"></i>Studio</a></span></span></section>
</form>
<div class="mx-sec"><h2>About you</h2></div>
<form id="pe-form" data-sl-form data-sl-reload action="ajax/customers/customers_profile_edit_ajax.php" method="post" autocomplete="off">
<input type="hidden" name="id" value="<?= $id ?>">
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>First name</small><input class="mx-in mx-inp" name="fname" value="<?= h($r->fname) ?>" autocomplete="given-name" required></label><label class="mx-f"><small>Last name</small><input class="mx-in mx-inp" name="lname" value="<?= h($r->lname) ?>" autocomplete="family-name" required></label></div>
<label class="mx-f"><small>E-mail</small><input class="mx-in mx-inp" name="email" type="email" inputmode="email" autocapitalize="none" spellcheck="false" autocomplete="email" value="<?= h($r->email) ?>" required></label>
<div class="mx-f"><small>Gender</small><input type="hidden" name="gender" id="pe-gender" value="<?= h(in_array((string) ($r->gender ?? ''), ['Female', 'Male'], true) ? $r->gender : '') ?>"><div class="mx-fseg" role="radiogroup" aria-label="Gender" id="pe-gseg"><?php foreach (['Female' => 'Female', 'Male' => 'Male', '' => 'Prefer not to say'] as $gv => $gl): $on = (string) ($r->gender ?? '') === $gv || ($gv === '' && !in_array((string) ($r->gender ?? ''), ['Female', 'Male'], true)); ?><button type="button" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" class="<?= $on ? 'on' : '' ?>" data-g="<?= h($gv) ?>"><?= h($gl) ?></button><?php endforeach; ?></div></div>
<label class="mx-f"><small>Notes for delivery</small><textarea class="mx-in mx-inp pc-ta" name="notes" rows="2" placeholder="Gate colour, a landmark, when to call"><?= h(trim((string) ($r->notes ?? ''))) ?></textarea><small class="mx-fh">Riders see this on every delivery</small></label>
</section>
<div class="b3-ro"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><small>Locker · cannot be changed</small><b class="mono"><?= h(($r->locker ?? '') !== '' ? $r->locker : '—') ?></b></span><span class="b3-st ">Read only</span></div>
<div class="mx-sec"><h2>My addresses</h2></div>
<div data-addr-list>
<input type="hidden" name="total_address" value="<?= count($addrs) ?>">
<?php foreach ($addrs as $a) echo $rowHtml($a); ?>
<p class="b3-cap" data-addr-empty<?= $addrs ? ' hidden' : '' ?>>No address saved yet. Add one so we can deliver to your door.</p>
<template data-addr-tpl><?= $rowHtml($blank) ?></template>
<button type="button" class="b3-add" data-addr-add><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add address</button>
</div>
</form>
<a class="b3-lk" href="<?= h(sl_route('AccountSecurity')) ?>">Password, WhatsApp number and ID card<i class="ic ic-sm i-right" aria-hidden="true"></i></a>
<?php include __DIR__ . '/_cmore.php'; ?>
</main>
<div class="mx-foot"><div class="b3-ft"><a class="b3-gh" href="<?= h(sl_route('MyAccount')) ?>">Cancel</a><button class="mx-btn" type="submit" form="pe-form">Save details</button></div></div>
<script>
(function () {
  var av = document.querySelector('[data-pe-avatar]'), prev = document.getElementById('pe-avatar-prev'), save = document.getElementById('pe-photo-save');
  var seg = document.getElementById('pe-gseg');
  if (seg) seg.addEventListener('click', function (e) { var b = e.target.closest('[data-g]'); if (!b) return; seg.querySelectorAll('button').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); }); document.getElementById('pe-gender').value = b.getAttribute('data-g'); });
  if (av) av.addEventListener('change', function () { var f = av.files[0]; if (!f) return; prev.textContent = ''; prev.style.color = 'transparent'; prev.style.backgroundSize = 'cover'; prev.style.backgroundImage = 'url(' + URL.createObjectURL(f) + ')'; save.disabled = false; });
})();
</script>
