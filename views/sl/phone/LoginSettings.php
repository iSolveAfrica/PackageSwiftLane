<?php
/**
 * M-LoginPage: what the sign-in screen looks like. Same $d as the web page (login_settings.php).
 * Look and headline save through ajax/sl/login_settings_ajax.php op=save with the web's field names
 * (the other texts, captions and timing go back unchanged); pictures-per-page switches use op=page;
 * fingerprint sign-in uses op=auth. Sign-up and sign-in codes are the company settings of the web
 * Settings hub (ajax/tools/config_system_ajax.php, every field sent back unchanged).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php'; // sl_phSetMore(): the "..." sheet of the settings screens
require_once CDP_ROOT . '/helpers/querys.php';
$ep = 'ajax/sl/login_settings_ajax.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/settings.js';
$slPhone['scripts'][] = 'dataJs/sl/login_settings.js'; // upload (resized first), replace, pages per picture
$look = (array) ($d['look'] ?? []);
$tx = (array) ($look['texts'] ?? []);
$defaults = ['login' => ['Welcome back', 'Log in'], 'register' => ['Create your account', 'Create my account'], 'forgot' => ['Forgot your password?', 'Send me a code']];
$txt = fn($pg, $i) => (string) (($tx[$pg][$i] ?? null) ?: $defaults[$pg][$i]);
$pages = (array) ($look['pages'] ?? []);
$cur = $d['cur'] ?? null;
$bg = $cur && ($cur['url'] ?? '') !== '' ? 'background-image:url(' . $cur['url'] . ')' : '';
$blur = (int) ($look['blur'] ?? 50);
$blurOpts = [0 => 'Photo · sharp', 25 => 'Photo · light blur', 50 => 'Photo · blurred', 75 => 'Photo · strong blur', 100 => 'Photo · fully blurred'];
if (!isset($blurOpts[$blur])) $blurOpts[$blur] = 'Photo · ' . $blur . '% blur';
ksort($blurOpts);
$s = function_exists('cdp_getSettingsCourier') ? cdp_getSettingsCourier() : null;
$auth = (array) ($d['auth'] ?? []);
require_once CDP_ROOT . '/helpers/sl_modules.php';
@include_once CDP_ROOT . '/helpers/devops.php';
@include_once CDP_ROOT . '/helpers/dev_access.php';
$pwaOk = function_exists('cdp_devSectionAllowed') ? cdp_devSectionAllowed($user, 'modules') : sl_userIs('superadmin'); // same right as the Modules page
$pwaOn = sl_moduleEnabled('pwa_install');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-settings.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/LoginSettings.css')) ?>">
<?= sl_phoneTop('Login page', (int) $d['onCount'] . ' of ' . count($d['slides']) . ' pictures showing', ['back' => sl_route('SettingsHub')], sl_phSetMore('Open the full page', '', [['icon' => 'eye', 'label' => 'Open the login page', 'sub' => 'As a visitor sees it', 'href' => sl_route('Login') . '?form=1']])) ?>
<main class="mx-body">
<section class="mx-cv<?= $bg !== '' ? ' ph-bg' : '' ?>" style="min-height:200px;<?= h($bg) ?>" aria-label="Preview of the sign-in screen"><b style="font-size:18px"><?= h($txt('login', 0)) ?></b><small style="opacity:.7">Preview of the sign-in screen</small></section>
<form id="ls-look" data-sl-form data-sl-reload action="<?= h($ep) ?>" method="post">
<input type="hidden" name="op" value="save">
<input type="hidden" name="dim" value="<?= (int) ($look['dim'] ?? 30) ?>"><input type="hidden" name="interval" value="<?= (int) ($look['interval'] ?? 6) ?>"><input type="hidden" name="captions" value="<?= !empty($look['captions']) ? '1' : '0' ?>">
<input type="hidden" name="text_b[login]" value="<?= h($txt('login', 1)) ?>">
<?php foreach (['register', 'forgot'] as $pg): ?><input type="hidden" name="text_h[<?= $pg ?>]" value="<?= h($txt($pg, 0)) ?>"><input type="hidden" name="text_b[<?= $pg ?>]" value="<?= h($txt($pg, 1)) ?>"><?php endforeach; ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Background</small><select class="mx-in" name="blur"><?php foreach ($blurOpts as $v => $l): ?><option value="<?= (int) $v ?>"<?= $v === $blur ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
<label class="mx-f"><small>Headline</small><input class="mx-in" name="text_h[login]" maxlength="60" value="<?= h($txt('login', 0)) ?>" autocomplete="off"></label>
<a class="mx-f" href="settings_form.php?f=logo" style="color:inherit"><small>Logo</small><span class="mx-in sel"><span><?= h($d['logo'] !== '' ? basename($d['logo']) : 'Not set') ?></span><i class="ic ic-sm i-right" aria-hidden="true"></i></span></a>
<a class="mx-f" href="settings_form.php?f=logo" style="color:inherit"><small>Favicon and app icon</small><span class="mx-in sel"><span><?= h($d['favicon'] !== '' ? basename($d['favicon']) : 'Not set') ?></span><i class="ic ic-sm i-right" aria-hidden="true"></i></span></a>
</section>
</form>
<section class="mx-card mx-tgs ph-wrap">
<?php if ($s): ?>
<form data-sl-form data-sl-reload action="ajax/tools/config_system_ajax.php" method="post">
<?php foreach (['site_name', 'site_url', 'c_nit', 'c_phone', 'cell_phone', 'c_address', 'locker_address', 'c_country', 'c_city', 'c_postal', 'site_email', 'reg_verify', 'notify_admin', 'auto_verify', 'code_number_locker', 'digit_random_locker', 'prefix_locker'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= h($s->$k ?? '') ?>"><?php endforeach; ?>
<input type="hidden" name="reg_allowed" id="ls-reg" value="<?= (int) ($s->reg_allowed ?? 0) === 1 ? 1 : 0 ?>"><input type="hidden" name="active_otp" id="ls-otp" value="<?= (int) ($s->active_otp ?? 0) === 1 ? 1 : 0 ?>">
<div class="mx-tg"><span class="mx-rm"><b>Allow sign-up</b><small>Customers can create an account</small></span><button type="button" class="mx-sw<?= (int) ($s->reg_allowed ?? 0) === 1 ? ' on' : '' ?>" role="switch" aria-checked="<?= (int) ($s->reg_allowed ?? 0) === 1 ? 'true' : 'false' ?>" aria-label="Allow sign-up" data-input="#ls-reg" data-ph-submit></button></div>
<div class="mx-tg"><span class="mx-rm"><b>Sign-in codes</b><small>A code by e-mail or WhatsApp after the password</small></span><button type="button" class="mx-sw<?= (int) ($s->active_otp ?? 0) === 1 ? ' on' : '' ?>" role="switch" aria-checked="<?= (int) ($s->active_otp ?? 0) === 1 ? 'true' : 'false' ?>" aria-label="Sign-in codes" data-input="#ls-otp" data-ph-submit></button></div>
</form>
<?php endif; ?>
<form data-sl-form data-sl-reload action="<?= h($ep) ?>" method="post"><input type="hidden" name="op" value="auth"><input type="hidden" name="passkeys" id="ls-pk" value="<?= !empty($auth['passkeys']) ? 1 : 0 ?>">
<div class="mx-tg"><span class="mx-rm"><b>Fingerprint and face sign-in</b><small><?= !empty($auth['https']) ? 'Passkeys on this phone' : 'Needs the site on HTTPS' ?></small></span><button type="button" class="mx-sw<?= !empty($auth['passkeys']) ? ' on' : '' ?>" role="switch" aria-checked="<?= !empty($auth['passkeys']) ? 'true' : 'false' ?>" aria-label="Fingerprint and face sign-in" data-input="#ls-pk" data-ph-submit></button></div>
</form>
<?php if ($pwaOk): ?>
<div class="mx-tg"><span class="mx-rm"><b>Show “Install app” screen on phones</b><small>Customers, riders and staff</small></span><button type="button" class="mx-sw<?= $pwaOn ? ' on' : '' ?>" role="switch" aria-checked="<?= $pwaOn ? 'true' : 'false' ?>" aria-label="Show “Install app” screen on phones" data-sl-save="ajax/sl/modules_ajax.php" data-key="pwa_install" data-p-op="toggle"></button></div>
<?php endif; ?>
</section>
<div class="mx-btns"><button class="mx-btn b4-b" type="submit" form="ls-look">Save the look</button></div>
<?php
$slides = (array) ($d['slides'] ?? []);
$iniBytes = function ($v) { $v = trim((string) $v); $n = (float) $v; $u = strtolower(substr($v, -1)); return (int) ($u === 'g' ? $n * 1073741824 : ($u === 'm' ? $n * 1048576 : ($u === 'k' ? $n * 1024 : $n))); };
$upMax = min(8 * 1048576, max(262144, min($iniBytes(ini_get('upload_max_filesize')) ?: PHP_INT_MAX, $iniBytes(ini_get('post_max_size')) ?: PHP_INT_MAX)));
$pgNames = ['login' => 'Log in', 'register' => 'Register', 'forgot' => 'Forgot', 'otp' => 'OTP'];
?>
<div class="mx-sec" id="pictures"><h2>Pictures</h2><a href="login_settings.php?pics=1">One page at a time</a></div>
<form class="mx-card ph-ls-up" id="ls-upload" action="<?= h($ep) ?>" data-max-bytes="<?= (int) $upMax ?>" data-left="<?= max(0, 8 - count($slides)) ?>" enctype="multipart/form-data">
<input type="hidden" name="op" value="upload"><input type="file" name="pictures[]" accept="image/jpeg,image/png,image/webp" multiple aria-label="Add pictures">
<i class="ic i-upload" aria-hidden="true"></i><span><b>Add pictures</b><small>Big photos are resized for you · up to 8</small></span>
<span class="ph-ls-prog" data-ls-prog hidden></span>
</form>
<section class="mx-card ph-ls-list" aria-label="Pictures">
<?php foreach ($slides as $i => $sl): $sp = (array) ($sl['pages'] ?? []); $thumb = ($sl['url'] ?? '') !== '' ? 'background-image:url(' . $sl['url'] . ')' : ''; ?>
<div class="ph-ls-row<?= $sl['on'] ? '' : ' off' ?>">
  <label class="ph-ls-th ls-th <?= h($sl['cls']) ?>" style="<?= h($thumb) ?>"><input type="file" accept="image/jpeg,image/png,image/webp" data-ls-replace="<?= $i ?>" aria-label="Replace picture <?= $i + 1 ?>"><span><i class="ic ic-sm i-upload" aria-hidden="true"></i>Replace</span></label>
  <div class="ph-ls-main">
    <b><?= h($sl['title'] !== '' ? $sl['title'] : 'Picture ' . ($i + 1)) ?></b>
    <small><?= $sl['on'] ? 'Showing' : 'Hidden' ?><?= $sl['sub'] !== '' ? ' · ' . h($sl['sub']) : '' ?></small>
    <div class="ph-ls-pgs" data-ls-pages="<?= $i ?>" role="group" aria-label="Pages for picture <?= $i + 1 ?>"><?php foreach ($pgNames as $k => $l): ?><label class="<?= in_array($k, $pages, true) ? '' : 'nopics' ?>"><input type="checkbox" value="<?= $k ?>" <?= !$sp || in_array($k, $sp, true) ? 'checked' : '' ?>><span><?= $l ?></span></label><?php endforeach; ?></div>
  </div>
</div>
<?php endforeach; ?>
</section>
<small class="ph-ls-hint">Tap a picture to replace it. Tick the pages it shows on. Captions, order and delete are on the desktop page.</small>
<style>
.ph-ls-up{position:relative;display:flex;align-items:center;gap:12px;padding:14px;border-style:dashed}
.ph-ls-up input[type=file]{position:absolute;inset:0;opacity:0;width:100%;cursor:pointer}
.ph-ls-up>span{display:flex;flex-direction:column;flex:1}.ph-ls-up small{color:var(--muted)}
.ph-ls-prog{flex-basis:100%;font-weight:600;font-size:13px}.ph-ls-prog[hidden]{display:none}
.ph-ls-list{overflow:hidden}
.ph-ls-row{display:flex;gap:12px;padding:12px 14px;border-top:1px solid var(--line)}.ph-ls-row:first-child{border-top:0}
.ph-ls-row.off{opacity:.55}
.ph-ls-th{position:relative;flex:none;width:96px;height:64px;border-radius:10px;background-size:cover;background-position:center;background-color:var(--field);overflow:hidden}
.ph-ls-th input{position:absolute;inset:0;opacity:0;width:100%}
.ph-ls-th span{position:absolute;left:4px;right:4px;bottom:4px;display:flex;align-items:center;justify-content:center;gap:4px;padding:2px 4px;border-radius:6px;background:rgba(0,0,0,.6);color:#fff;font-size:11.5px;font-weight:600;pointer-events:none}
.ph-ls-th span .ic{background:#fff}
.ph-ls-main{display:flex;flex-direction:column;gap:2px;min-width:0;flex:1}
.ph-ls-main small{color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ph-ls-pgs{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:6px}
.ph-ls-pgs label{display:grid}.ph-ls-pgs input{position:absolute;opacity:0;width:1px;height:1px}
.ph-ls-pgs span{padding:5px 10px;border-radius:99px;border:1px solid var(--line);color:var(--muted);font-size:12.5px;min-height:44px;min-width:56px;display:grid;place-items:center;box-sizing:border-box}
.ph-ls-pgs input:checked+span{background:var(--ink);border-color:var(--ink);color:var(--card)}
.ph-ls-pgs input:focus-visible+span{outline:2px solid var(--sky-ink);outline-offset:2px}
.ph-ls-pgs .nopics span{text-decoration:line-through}
.ph-ls-hint{color:var(--muted);padding:0 4px}
</style>
<div class="mx-sec"><h2>Pictures on</h2></div>
<section class="mx-card mx-tgs ph-wrap">
<?php foreach ([['login', 'Log in'], ['forgot', 'Forgot password'], ['otp', 'Code check (OTP)']] as [$pg, $lbl]): ?>
<?= sl_mxToggle($lbl, '', in_array($pg, $pages, true), $ep, '', ['op' => 'page', 'page' => $pg]) ?>
<?php endforeach; ?>
</section>
</main>
