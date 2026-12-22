<?php
/**
 * Profile studio on a phone (ai_studio.php): own photo, icon, name and, for staff, phone number. Same $d and self-only
 * endpoints as the web page, the same look as my_photo.php (dataJs/sl/phone/j_photo.js saves the photo and the icon).
 * Left out: the retouch tools and "new icons with AI", which the web page shows switched off (no picture service is connected).
 */
require __DIR__ . '/_r4.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/j_photo.js';
$client = !empty($d['isClient']);
$driver = sl_userIs('driver');
$has = $d['avatar'] !== '';
$back = $client ? sl_route('UserHome') : ($driver ? 'rider_account.php' : (is_file(CDP_ROOT . '/staff_profile.php') ? 'staff_profile.php' : sl_route('Main')));
$face = fn(array $i) => '<span class="v2-av" style="' . h($i['sty']) . '" aria-hidden="true">' . h($i['txt']) . '</span>';
$cur = $d['icons'][0];
foreach ($d['icons'] as $i) if ($i['cls'] === 'on') $cur = $i;
$role = '';
try { $role = (string) sl_scalar('SELECT role_name FROM cdb_user_roles WHERE role_id = :r', [':r' => (int) ($userData->userlevel ?? 0)], ''); } catch (Throwable $e) {}
$last = !empty($userData->lastlogin) && $userData->lastlogin !== '0000-00-00 00:00:00' ? $userData->lastlogin : '';
if ($client) { require_once __DIR__ . '/_cmore.php'; $more = sl_custMore(''); }
else $more = sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'lock', 'label' => 'Password and sign-in', 'href' => sl_route('AccountSecurity')]] + ($driver ? [] : [2 => ['icon' => 'help', 'label' => 'Get help', 'href' => 'support.php']]));
sl_phoneSheet('ph', $has ? 'Change photo' : 'Add a photo', '<div class="v2-shb"><p class="mx-note">A clear face photo works best. JPG, PNG or WebP, up to 5 MB.</p></div>'
    . '<label class="mx-row jp-file" data-jp-pick><span class="mx-li"><i class="ic i-image" aria-hidden="true"></i></span><span class="mx-rm"><b>Take a photo</b><small>Opens the camera</small></span><input type="file" accept="image/*" capture="user" aria-label="Take a photo"></label>'
    . '<label class="mx-row jp-file" data-jp-pick><span class="mx-li"><i class="ic i-folder" aria-hidden="true"></i></span><span class="mx-rm"><b>Choose from this phone</b><small>Pick one you already have</small></span><input type="file" accept="image/jpeg,image/png,image/webp" aria-label="Choose a photo from this phone"></label>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) ?>">
<?= sl_phoneTop('Profile and photo', '', ['back' => $back], $more) ?>
<main class="mx-body ndp">
<section class="mx-card v2-avh"><span data-jp-face<?= $has ? ' data-photo' : '' ?>><?php if ($has): ?><span class="v2-av" style="background:url('<?= h($d['avatar']) ?>') center/cover" role="img" aria-label="Your photo"></span><?php else: echo $face($cur); endif; ?></span><span class="mx-rm r4-full"><b><?= h($d['name'] ?: 'No name yet') ?></b><small><?= h($d['sub'] ?: $role) ?></small><?php if ($last): ?><small>Last visit <?= h(sl_ago($last)) ?></small><?php endif; ?></span></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-sheet="ph" aria-haspopup="dialog"><i class="ic ic-sm i-image" aria-hidden="true"></i><?= $has ? 'Change photo' : 'Add a photo' ?></button><?php if ($has): ?><button type="button" class="mx-btn bad" data-r4-title="Remove your photo?" data-r4-ask="Your initials show instead, everywhere your photo is now. You can add a photo again at any time." data-r4-yes="Remove photo" data-r4-post="ajax/sl/profile_studio_ajax.php" data-p-op="reset_photo">Remove photo</button><?php endif; ?></div>
<form id="jp-photo" action="<?= h($d['avatarEndpoint']) ?>" method="post" enctype="multipart/form-data" hidden data-no-discard><input type="hidden" name="id" value="<?= (int) $d['uid'] ?>"></form>
<?= sl_mxSec('Your icon') ?>
<section class="mx-card v2-avs jp-avs" role="radiogroup" aria-label="Icon"><?php foreach ($d['icons'] as $i): ?><label class="v2-avp"><input type="radio" name="jp-icon" value="<?= h($i['key']) ?>" aria-label="<?= h($i['label']) ?>"<?= $i['key'] === $cur['key'] ? ' checked' : '' ?>><?= $face($i) ?></label><?php endforeach; ?><span class="mx-note jp-il" data-jp-iconname><?= h($cur['label']) ?></span></section>
<p class="mx-note">Used in the top bar, chat and receipts.</p>
<?= sl_mxSec('Your details') ?>
<form id="st-name" class="v2-rest" data-sl-form data-sl-reload action="ajax/sl/profile_studio_ajax.php" method="post">
<input type="hidden" name="op" value="profile">
<?= r4_err() ?>
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>First name</small><input class="mx-in" name="fname" value="<?= h($d['fname']) ?>" minlength="2" maxlength="60" autocomplete="given-name" required></label><label class="mx-f"><small>Last name</small><input class="mx-in" name="lname" value="<?= h($d['lname']) ?>" minlength="2" maxlength="60" autocomplete="family-name" required></label></div>
<?php if ($d['suggest'] !== $d['name'] && $d['name'] !== ''): ?><button type="button" class="mx-btn sec" id="st-use" data-name="<?= h($d['suggest']) ?>">Write it as <?= h($d['suggest']) ?></button><?php endif; ?>
<?php if (!empty($d['canEditPhone'])): ?><label class="mx-f"><small>Phone</small><input class="mx-in" name="phone" value="<?= h($d['phone']) ?>" inputmode="tel" autocomplete="tel"></label><?php endif; ?>
</section>
<p class="mx-note"><?= $client ? 'Use the name on your ID. Customs checks it, and labels show it as ' . h($d['labelName']) . '.' : 'Use the name on your ID. Customers and your team see it.' ?></p>
<div class="mx-btns"><button type="submit" class="mx-btn">Save changes</button></div>
</form>
<?php if (empty($d['canEditPhone'])): ?><section class="mx-card mx-list"><?= sl_mxRow('phone', 'Change your WhatsApp number', 'We confirm the new one with a code', '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', sl_route('UserHome', ['edit' => 1])) ?></section><?php endif; ?>
</main>
<script>
(function () { var u = document.getElementById('st-use'); if (!u) return; u.addEventListener('click', function () { var p = u.getAttribute('data-name').split(' '), f = document.getElementById('st-name'); f.fname.value = p.shift() || ''; f.lname.value = p.join(' '); window.SL.toast('Press Save changes to keep it'); }); })();
</script>
<?php r4_askSheet();
