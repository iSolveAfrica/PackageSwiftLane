<?php
/**
 * M-CProfile (view): the customer's profile at a glance (customers_profile_edit.php without ?edit, sl_userHomeData()).
 * Photo, first and last name and e-mail are changed here (the endpoints of the web form: a blank field keeps what is
 * stored); addresses and delivery notes on ?edit=1, the phone number and the ID card on account_security.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['nav'] = 'none';
$name = (string) ($d['name'] ?? '');
$edit = 'customers_profile_edit.php?edit=1';
$sec = 'account_security.php';
$uid = (int) $_SESSION['userid'];
$own = sl_row('SELECT fname, lname, username FROM cdb_users WHERE id = :u', [':u' => $uid]);
$slPhone['scripts'][] = 'dataJs/sl/profile_studio.js';
$avatar = (string) ($d['avatar'] ?? '');
$locker = (string) ($d['locker'] ?? '');
$complete = max(0, min(100, (int) ($d['complete'] ?? 0)));
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?php require_once __DIR__ . '/_ca_more.php'; ?>
<?= sl_caCss() ?>
<?= sl_phoneTop('My profile', '', ['back' => sl_route('MyAccount')], sl_caMore([['icon' => 'pin', 'label' => 'Details and addresses', 'href' => $edit], ['icon' => 'shield', 'label' => 'Security and ID', 'href' => 'account_security.php']])) ?>
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<section class="b3-stu"><span class="b3-av xxl pc-av" id="st-img"<?= $avatar !== '' ? ' style="background-image:url(\'' . h($avatar) . '\')"' : '' ?>><?= $avatar === '' ? h($d['ini'] ?? '') : '' ?></span>
<div class="pc-chips">
<?php if ($locker !== ''): ?><button type="button" class="pc-chip lk" data-sl-copy="<?= h($locker) ?>" aria-label="Copy locker ID <?= h($locker) ?>"><i class="ic ic-sm i-box" aria-hidden="true"></i>Locker <b class="mono"><?= h($locker) ?></b><i class="ic ic-sm i-copy" aria-hidden="true"></i></button><?php endif; ?>
<?php if (($d['since'] ?? '') !== ''): ?><span class="pc-chip"><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Since <?= h($d['since']) ?></span><?php endif; ?>
<?php if (($d['tier'] ?? '') !== ''): ?><span class="pc-chip st"><i class="ic ic-sm i-star" aria-hidden="true"></i><?= h($d['tier']) ?><?= $d['points'] !== null ? ' · ' . sl_num($d['points']) . ' pts' : '' ?></span><?php endif; ?>
</div>
<form id="st-avatar" class="<?= $avatar !== '' ? 'b3-row2' : 'mx-btns' ?>" action="ajax/customers/customers_avatar_edit_ajax.php" method="post" enctype="multipart/form-data"><input type="hidden" name="id" value="<?= $uid ?>"><label class="b3-gh"><i class="ic ic-sm i-upload" aria-hidden="true"></i><?= $avatar !== '' ? 'Change photo' : 'Add a photo' ?><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="ca-file"></label>
<?php if ($avatar !== ''): ?><button type="button" class="b3-gh" data-sl-action="ajax/sl/profile_studio_ajax.php" data-p-op="reset_photo" data-sl-confirm="Remove your photo? Your initials are shown instead." data-sl-reload><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Reset photo</button><?php endif; ?></form><small>JPG, PNG or WEBP · up to 5 MB</small></section>

<form id="me-form" class="ca-form" data-sl-form data-sl-reload action="ajax/customers/customers_profile_edit_ajax.php" method="post"><input type="hidden" name="id" value="<?= $uid ?>">
<div class="mx-sec"><h2>Your details</h2></div>
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>First name *</small><input class="mx-in mx-inp" name="fname" required minlength="2" maxlength="60" autocomplete="given-name" value="<?= h($own->fname ?? '') ?>"></label><label class="mx-f"><small>Last name *</small><input class="mx-in mx-inp" name="lname" required minlength="2" maxlength="60" autocomplete="family-name" value="<?= h($own->lname ?? '') ?>"></label></div>
<small class="mx-fh">Must match your ID for customs</small>
<label class="mx-f"><small>E-mail *</small><input class="mx-in mx-inp" type="email" name="email" required maxlength="150" autocomplete="email" value="<?= h($d['email'] ?? '') ?>"></label>
<div class="mx-f"><small>Phone (WhatsApp)</small><div class="mx-in b3-rof"><span><?= h(($d['phone'] ?? '') !== '' ? $d['phone'] : 'Not on file') ?></span><i class="ic ic-sm i-lock" aria-hidden="true"></i></div><a class="b3-lk" href="<?= h($sec) ?>">Change in Security and ID<i class="ic ic-sm i-right" aria-hidden="true"></i></a></div>
<?php if (!empty($own->username)): ?><div class="mx-f"><small>Username</small><div class="mx-in b3-rof"><span><?= h($own->username) ?></span><i class="ic ic-sm i-lock" aria-hidden="true"></i></div></div><?php endif; ?>
</section></form>

<div class="mx-sec"><h2>Identity check</h2><a href="<?= h($sec) ?>">Open</a></div>
<section class="mx-card pc-pad14"><div class="pc-ck-row"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>Profile <?= $complete ?>% complete</b><small><?= !empty($d['idVerified']) ? 'ID on file · needed for customs' : 'Add your ID photos for customs' ?></small></span><span class="sl-pill <?= !empty($d['idVerified']) ? 'delivered' : 'pending' ?>"><?= !empty($d['idVerified']) ? 'ID on file' : 'ID missing' ?></span></div><div class="mx-trk"><i class="<?= $complete >= 100 ? 'ok' : '' ?>" style="width:<?= $complete ?>%"></i></div></section>

<?php if (!empty($d['addresses'])): $nAddr = count((array) $d['addresses']); ?>
<div class="mx-sec" id="addresses"><h2>My shipping addresses</h2></div>
<section class="mx-card mx-list">
<button type="button" class="mx-row pc-addr-b" data-sl-open="ap-pop"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $nAddr ?> warehouse address<?= $nAddr === 1 ? '' : 'es' ?></b><small>Open the cards · copy one line, one address or all of them</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
</section>
<?php endif; ?>

<div class="mx-sec"><h2>Delivery address</h2><a href="<?= h($edit) ?>">Edit</a></div>
<?php if (!empty($d['address'])): ?>
<section class="mx-card mx-list"><div class="mx-row"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['address']) ?></b><small><?= h($d['addressCity'] ?? '') ?></small></span></div></section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('pin', 'No address yet', 'Add one so we can deliver and pick up.', 'Add address', $edit) ?></section>
<?php endif; ?>

<div class="mx-sec"><h2>Your account</h2></div>
<section class="mx-card mx-list">
<a class="mx-row" href="<?= h(sl_route('MyParcels')) ?>"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b>Parcels</b><small><?= (int) ($d['total'] ?? 0) ?> in total · <?= (int) ($d['month'] ?? 0) ?> this month · last <?= h($d['lastShip'] ?? '—') ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="<?= h(sl_route('RecipientsMine')) ?>"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>Recipients</b><small><?= (int) ($d['recips'] ?? 0) ?> saved</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="<?= h(sl_route('CustomerNotifications')) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Notifications</b><small><?= h($d['alerts'] ?? '') ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php if (!empty($d['canPrealert'])): ?><a class="mx-row" href="<?= h(sl_route('PreAlerts')) ?>"><span class="mx-li"><i class="ic i-inbox" aria-hidden="true"></i></span><span class="mx-rm"><b>Pre-alerts</b><small><?= (int) ($d['preShip'] ?? 0) ?> open · <?= (int) ($d['prePkg'] ?? 0) ?> arrived</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<?php if (!empty($d['finance'])): ?><a class="mx-row" href="<?= h(sl_route('MyBills')) ?>"><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="mx-rm"><b>Bills</b><small><?= (int) ($d['dueN'] ?? 0) ?> to pay · <?= h($d['paid'] ?? '—') ?> paid of <?= h($d['billed'] ?? '—') ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<a class="mx-row" href="<?= h($edit) ?>"><span class="mx-li"><i class="ic i-edit" aria-hidden="true"></i></span><span class="mx-rm"><b>Details and addresses</b><small>Gender, delivery notes and more addresses</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="<?= h($sec) ?>"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>Security and ID</b><small>Password, WhatsApp number and ID card</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<p class="b3-cap">Last sign-in: <?= h($d['lastLogin'] ?? '—') ?></p>
</main>
<div class="mx-foot"><div class="b3-ft"><button type="submit" form="me-form" class="mx-btn go">Save changes</button></div></div>
<?php $apAddrs = (array) ($d['addresses'] ?? []); $apLocker = $locker; $apName = $name; include __DIR__ . '/_addr_pop.php'; ?>
