<?php
/**
 * M-CPhoto and M-MyPhoto: own photo, icon and name (my_photo.php, sl_profileStudioData()).
 *   photo   the profile page's upload endpoint ($d['avatarEndpoint']), picked with the camera or from the phone
 *   remove, icon, name   ajax/sl/profile_studio_ajax.php (op reset_photo, icon, profile)
 */
require_once __DIR__ . '/_cmore.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$client = !empty($d['isClient']);
$driver = sl_userIs('driver');
$slPhone['tab'] = $client ? 'Account' : 'Menu';
$back = $client ? sl_route('UserHome') : ($driver ? 'rider_account.php' : 'staff_profile.php');
if (!$client && !$driver && !is_file(CDP_ROOT . '/staff_profile.php')) $back = sl_route('Main');
$has = $d['avatar'] !== '';
$face = function (array $i): string { return '<span class="v2-av" style="' . h($i['sty']) . '" aria-hidden="true">' . h($i['txt']) . '</span>'; };
$more = $client ? sl_custMore('') : sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'help', 'label' => 'Get help', 'href' => sl_phoneHelpUrl()]]);

sl_phoneSheet('ph', $has ? 'Change photo' : 'Add a photo', '<div class="v2-shb"><p class="mx-note" style="margin:0">A clear face photo works best. JPG, PNG, GIF or WebP, up to 5 MB.</p></div>'
    . '<label class="mx-row jp-file" data-jp-pick><span class="mx-li"><i class="ic i-image" aria-hidden="true"></i></span><span class="mx-rm"><b>Take a photo</b><small>Opens the camera</small></span><input type="file" accept="image/*" capture="user" aria-label="Take a photo"></label>'
    . '<label class="mx-row jp-file" data-jp-pick><span class="mx-li"><i class="ic i-folder" aria-hidden="true"></i></span><span class="mx-rm"><b>Choose from this phone</b><small>Pick one you already have</small></span><input type="file" accept="image/jpeg,image/png,image/gif,image/webp" aria-label="Choose a photo from this phone"></label>');
if ($has) {
    sl_phoneSheet('rm', 'Remove your photo?', '<div class="v2-shb"><p style="margin:0">Your initials show instead, everywhere your photo is now. You can add a photo again at any time.</p>'
        . '<form data-sl-form data-sl-reload action="ajax/sl/profile_studio_ajax.php" method="post"><input type="hidden" name="op" value="reset_photo"><div class="mx-btns"><button type="submit" class="mx-btn bad">Remove photo</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></form></div>');
}
$cur = null;
foreach ($d['icons'] as $i) if ($i['cls'] === 'on') $cur = $i;
$cur = $cur ?: $d['icons'][0];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) ?>">
<?= sl_phoneTop('Photo and name', '', ['back' => $back], $more) ?>
<main class="mx-body">
<section class="mx-card v2-avh"><span data-jp-face<?= $has ? ' data-photo' : '' ?>><?php if ($has): ?><span class="v2-av" style="background:url('<?= h($d['avatar']) ?>') center/cover" role="img" aria-label="Your photo"></span><?php else: echo $face($cur); endif; ?></span><span class="mx-rm"><b><?= h($d['name'] ?: 'No name yet') ?></b><small><?= $client ? 'On your account, receipts and labels' : 'In chat, activity and receipts' ?></small></span></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-sheet="ph" aria-haspopup="dialog"><i class="ic ic-sm i-image" aria-hidden="true"></i><?= $has ? 'Change photo' : 'Add a photo' ?></button><?php if ($has): ?><button type="button" class="mx-btn bad" data-sheet="rm" aria-haspopup="dialog">Remove photo</button><?php endif; ?></div>
<form id="jp-photo" action="<?= h($d['avatarEndpoint']) ?>" method="post" enctype="multipart/form-data" hidden><input type="hidden" name="id" value="<?= (int) $d['uid'] ?>"></form>
<div class="mx-sec"><h2><?= $has ? 'Or pick an icon' : 'Your icon' ?></h2></div>
<section class="mx-card v2-avs jp-avs" role="radiogroup" aria-label="Icon"><?php foreach ($d['icons'] as $i): ?><label class="v2-avp"><input type="radio" name="jp-icon" value="<?= h($i['key']) ?>" aria-label="<?= h($i['label']) ?>"<?= $i['key'] === $cur['key'] ? ' checked' : '' ?>><?= $face($i) ?></label><?php endforeach; ?><span class="mx-note jp-il" data-jp-iconname><?= h($cur['label']) ?></span></section>
<div class="mx-sec"><h2>Your name</h2></div>
<form id="jp-name" class="v2-rest" data-sl-form data-sl-reload action="ajax/sl/profile_studio_ajax.php" method="post" autocomplete="on">
<input type="hidden" name="op" value="profile">
<section class="mx-card mx-form"><div class="mx-two"><label class="mx-f"><small>First name</small><input class="mx-in mx-inp" name="fname" value="<?= h($d['fname']) ?>" minlength="2" maxlength="60" autocomplete="given-name" required></label><label class="mx-f"><small>Last name</small><input class="mx-in mx-inp" name="lname" value="<?= h($d['lname']) ?>" minlength="2" maxlength="60" autocomplete="family-name" required></label></div></section>
<p class="mx-note"><?= $client ? 'Use the name on your ID. Customs checks it, and it prints on labels.' : 'Use the name on your ID. Customers and your team see it.' ?></p>
<div class="mx-btns"><button type="submit" class="mx-btn go">Save changes</button></div>
</form>
<?php include __DIR__ . '/_discard.php'; ?>
</main>
<?php $slPhone['scripts'][] = 'dataJs/sl/phone/j_photo.js'; ?>
