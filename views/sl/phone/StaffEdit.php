<?php
/**
 * M-StaffEdit: edit a staff account (users_edit.php?user=) or a rider (drivers_edit.php?user=) on a phone, also "My account".
 * Same $d as the web page (sl_staffEditData) and the same endpoints and field names: users_edit_ajax.php or
 * drivers_edit_ajax.php, users_avatar_edit_ajax.php. Rank rules stay in the endpoints; the role list only offers roles this
 * person may give. Nobody switches their own account off from here.
 */
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$r = $d['row'];
$id = (int) $r->id;
$drv = $d['driver'];
$own = $d['isOwn'];
$list = $user->cdp_hasPermission('view_user_list');
$back = $own ? ($drv ? sl_route('Main') : 'staff_profile.php') : ($list ? sl_route($drv ? 'Drivers' : 'StaffRoles') : sl_route('Main'));
$photo = strpos((string) $d['avatar'], 'blank') === false ? (string) $d['avatar'] : '';
$canPhoto = $own || $user->cdp_hasPermission('edit_user');
$role = $drv ? 'Rider' : ($d['roleName'] ?: 'Staff');
if ($canPhoto) r3_photoSheet('se-photo', 'Profile photo', 'ajax/users/users_avatar_edit_ajax.php', 'avatar', ['id' => $id], $photo, 'A square photo works best, up to 5 MB.');
?>
<?= sl_gTop($own ? 'My account' : 'Edit ' . ($drv ? 'rider' : 'account'), $d['name'], $back, [
    ['icon' => 'user', 'label' => 'Full profile', 'sub' => 'Attendance, pay and activity', 'href' => 'staff_profile.php?user=' . $id],
    $d['canPerms'] ? ['icon' => 'key', 'label' => 'Permissions', 'sub' => 'What this person may do', 'href' => 'user_permissions.php?user=' . $id] : null,
    $canPhoto ? ['icon' => 'image', 'label' => 'Change the photo', 'attrs' => 'data-sheet="se-photo"'] : null,
    $own ? ['icon' => 'shield', 'label' => 'Security', 'sub' => 'Password, phones and codes', 'href' => sl_route('AccountSecurity')] : null,
]) ?>
<form id="se-form" class="pp-form" data-sl-form data-sl-reload action="<?= $drv ? 'ajax/drivers/drivers_edit_ajax.php' : 'ajax/users/users_edit_ajax.php' ?>" method="post" autocomplete="off">
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="username" value="<?= h($r->username) ?>">
<section class="mx-card">
<div class="r3-ph"><?php if ($canPhoto): ?><button type="button" class="mx-ava r3-avb" data-sheet="se-photo" aria-haspopup="dialog" aria-label="Change the photo"<?= $photo !== '' ? ' style="background-image:url(\'' . h($photo) . '\');color:transparent"' : '' ?>><?= h(sl_initials($d['name'])) ?></button><?php else: ?><span class="mx-ava"<?= $photo !== '' ? ' style="background-image:url(\'' . h($photo) . '\');color:transparent"' : '' ?>><?= h(sl_initials($d['name'])) ?></span><?php endif; ?><span class="mx-rm"><b><?= h($d['name']) ?></b><small><?= h($r->username) ?></small></span><?= (int) $r->active ? sl_pill('Active', 'delivered') : sl_pill('Off', 'plain') ?></div>
<div class="mx-kv"><?= sl_gKv('key', 'Role', h($role)) ?><?= !$drv && $r->name_off ? sl_gKv('building', 'Office', h($r->name_off)) : '' ?><?= sl_gKv('calendar', 'Added', h(sl_date($r->created) ?: '—')) ?><?= sl_gKv('clock', 'Last sign-in', h(sl_date($r->lastlogin, 'j M Y, H:i') ?: 'Never')) ?></div>
</section>
<?= sl_gSec('Details', 'Blank keeps what is stored') ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= r3_in('First name', 'fname', $r->fname) ?><?= r3_in('Last name', 'lname', $r->lname) ?></div>
<?= r3_in('Email', 'email', $r->email, 'email', 'inputmode="email" autocapitalize="none" spellcheck="false"') ?>
<?= r3_in('Phone', 'phone', $r->phone, 'tel', 'inputmode="tel" placeholder="+233 20 000 0000"') ?>
<?= r3_sel('Gender', 'gender', ['Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other'], $r->gender, 'Not set') ?>
<?= r3_in('New password', 'password', '', 'text', 'autocomplete="new-password" minlength="6" autocapitalize="none" spellcheck="false"', 'At least 6 characters. Leave blank to keep the current one.' . (!empty($d['isOwn']) ? '' : ' A new one also ends their connected apps and fingerprint sign-in, which they then set up again.')) ?>
</section>
<?php if ($drv): ?>
<?= sl_gSec('Vehicle') ?>
<section class="mx-card mx-form"><?= r3_in('Plate number', 'enrollment', $r->enrollment ?? '', 'text', 'autocapitalize="characters" spellcheck="false"') ?><?= r3_in('Vehicle code', 'vehiclecode', $r->vehiclecode ?? '') ?></section>
<?php else: ?>
<?= sl_gSec('Work') ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Role</small><select class="mx-in" name="userlevel"><?= $d['roleOptions'] /* escaped in cdp_roleOptionsHtml() */ ?></select><small class="r3-hint">Only roles you may give are listed.</small></label>
<?php if ($d['officeMode'] === 'select'): $offs = array_map(fn($o) => (string) $o->name_off, $d['offices']); ?><?= r3_sel('Office', 'branch_office', array_combine($offs, $offs) ?: [], $r->name_off, (string) $r->name_off === '' ? 'Not set' : '') ?><?php endif; ?>
</section>
<?php endif; ?>
<section class="mx-card mx-tgs">
<?php if (!$own): ?><?= r3_switch('Can sign in', 'Off: this person cannot open the app', 'active', (bool) (int) $r->active, 'se-active') ?><?php endif; ?>
<?= r3_switch('Newsletter by email', '', 'newsletter', (bool) (int) $r->newsletter, 'se-news') ?>
</section>
<?= sl_gSec('Notes') ?>
<section class="mx-card mx-form"><label class="mx-f"><small>Notes on this account</small><textarea class="mx-in area" name="notes" rows="4"><?= h(trim((string) $r->notes)) ?></textarea></label></section>
</main>
<div class="mx-foot pp-foot"><div class="mx-btns"><button type="submit" class="mx-btn">Save changes</button></div></div>
</form>
