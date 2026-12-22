<?php
/**
 * M-Invite: add a member of staff on a phone (users_add.php). Same $d as the web page (sl_inviteStaffData) and the same
 * endpoint and field names (ajax/sl/staff_invite_ajax.php). The role list only holds roles this person may give.
 */
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$canRoles = $user->cdp_hasPermission('view_role_assignment');
$back = $user->cdp_hasPermission('view_user_list') ? sl_route('StaffRoles') : sl_route('Main');
?>
<?= sl_gTop('Invite a teammate', '', $back, [
    $canRoles ? ['icon' => 'key', 'label' => 'What each role may do', 'href' => sl_route('StaffPermissions')] : null,
    ['icon' => 'users', 'label' => 'Staff', 'href' => $back],
]) ?>
<?php if (!$d['roles']): ?>
<main class="mx-body"><?= sl_mxEmpty('lock', 'You cannot give anyone a role', 'Your own role is not above any staff role. Ask an administrator to add this person.', 'Back', $back) ?></main>
<?php return; endif; ?>
<form id="invite-form" class="pp-form" data-sl-form action="ajax/sl/staff_invite_ajax.php" method="post" autocomplete="off">
<main class="mx-body">
<?php include __DIR__ . '/_discard.php'; ?>
<?= sl_gSec('Person') ?>
<section class="mx-card mx-form">
<?= r3_in('Full name', 'name', '', 'text', 'required placeholder="First and last name" autocapitalize="words"') ?>
<?= r3_in('E-mail', 'email', '', 'email', 'required inputmode="email" autocapitalize="none" spellcheck="false" placeholder="name@company.com"') ?>
<?= r3_in('Phone (WhatsApp)', 'phone', '', 'tel', 'required inputmode="tel" placeholder="+233 24 000 0000"') ?>
<?= r3_sel('Branch', 'branch_office', array_combine($d['branches'], $d['branches']) ?: [], '', 'Choose a branch', 'required') ?>
<?= r3_in('Username (optional)', 'username', '', 'text', 'minlength="4" pattern="[A-Za-z0-9]+" autocapitalize="none" spellcheck="false" title="At least 4 letters or digits"', 'At least 4 letters or digits. Blank: made from the e-mail address.') ?>
</section>
<?= sl_gSec('Role', 'What they may do') ?>
<section class="mx-card" role="radiogroup" aria-label="Role"><?php foreach ($d['roles'] as $r): ?>
<label class="r3-role"><input type="radio" name="role" value="<?= (int) $r['id'] ?>" data-driver="<?= $r['driver'] ? 1 : 0 ?>" required><span class="mx-rm"><b><?= h($r['label']) ?></b><small><?= h($r['blurb']) ?></small></span></label>
<?php endforeach; ?></section>
<div id="iv-rider" class="r3-grp" hidden>
<?= sl_gSec('Rider') ?>
<section class="mx-card mx-form">
<?= r3_sel('Vehicle', 'vehicle_type', array_combine($v = ['Motorbike', 'Car', 'Van', 'Truck', 'Bicycle'], $v), '', 'Not set') ?>
<?= r3_in('Plate number', 'enrollment', '', 'text', 'placeholder="GR 0000-00" autocapitalize="characters" spellcheck="false"') ?>
<label class="mx-f"><small>Zone</small><input class="mx-in" name="zone" list="iv-zones" placeholder="For example East Legon"><datalist id="iv-zones"><?php foreach ($d['zones'] as $z): ?><option value="<?= h($z) ?>"><?php endforeach; ?></datalist></label>
</section>
</div>
<?= sl_gSec('Access') ?>
<section class="mx-card mx-tgs r3-wrap">
<?= r3_switch('Send the invitation by e-mail', $d['mailOn'] ? 'Their username and a one-time password' : 'E-mail is not set up yet', 'notify', (bool) $d['mailOn'], 'iv-notify') ?>
<?= r3_switch('Can see amounts of money', 'Adds the finance overview for this person only', 'money', false, 'iv-money') ?>
<div class="mx-tg"><span class="mx-rm"><b>Code at sign-in</b><small>The same for everyone, set in Settings, Login</small></span><?= $d['otpOn'] ? sl_pill('On', 'delivered') : sl_pill('Off', 'plain') ?></div>
</section>
<div class="mx-ban info" id="iv-nomail"<?= $d['mailOn'] ? ' hidden' : '' ?>><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Without the e-mail nobody receives a password. After saving, open this person in Staff, choose Edit and set one.</span></div>
<?= sl_gSec('Note') ?>
<section class="mx-card mx-form"><label class="mx-f"><small>Note on the account (optional)</small><textarea class="mx-in area" name="notes" rows="3"></textarea></label></section>
</main>
<div class="mx-foot pp-foot"><div class="mx-btns"><button type="submit" class="mx-btn" id="iv-go"><?= $d['mailOn'] ? 'Send the invitation' : 'Create the account' ?></button></div></div>
</form>
<script>
(function () {
  var f = document.getElementById('invite-form'), box = document.getElementById('iv-rider');
  function sync() { var r = f.querySelector('[name=role]:checked'); box.hidden = !r || r.getAttribute('data-driver') !== '1'; }
  f.addEventListener('change', sync); sync();
  f.addEventListener('mx:switch', function () { setTimeout(function () { var on = document.getElementById('iv-notify').value === '1'; document.getElementById('iv-go').textContent = on ? 'Send the invitation' : 'Create the account'; document.getElementById('iv-nomail').hidden = on; }, 0); });
})();
</script>
