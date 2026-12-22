<?php
/** M-FileUpload: choose files, see each one go up, cancel or try again. Each file posts to file_sharing.php op=upload. */
require_once __DIR__ . '/_na_more.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$back = 'file_sharing.php?view=manager' . ($d['folder'] ? '&folder=' . (int) $d['folder'] : '');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) ?>">
<?= sl_phoneTop('Upload files', '', ['back' => $back], na_more([['icon' => 'folder', 'label' => 'File sharing', 'href' => $back]], false)) ?>
<main class="mx-body" id="n-up" data-max="<?= (int) $d['max'] ?>" data-min="<?= (int) $d['min'] ?>" data-maxt="<?= h(fs_size($d['max'])) ?>" data-csrf="<?= h(cdp_csrf_token()) ?>">
<label class="fu-drop"><input type="file" class="n-file" multiple data-up-pick aria-label="Choose files"><span><i class="ic i-upload" aria-hidden="true"></i></span><b>Tap to choose files</b><small>Any file up to <?= h(fs_size($d['max'])) ?>. A file with the same name in the folder becomes a new version.</small><em class="mx-btn n-fake" aria-hidden="true">Choose files</em></label>
<section class="mx-card mx-form"><label class="mx-f"><small>Uploading to</small><select class="mx-in mx-inp" data-up-folder><?php foreach ($d['folders'] as $id => $l): ?><option value="<?= (int) $id ?>"<?= (int) $id === (int) $d['folder'] ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label></section>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-users" aria-hidden="true"></i>Who can see it</span><b>Your team, until you share it</b></div></section>
<div class="n-stack" data-up-box hidden><div class="mx-sec"><h2 data-up-title aria-live="polite"></h2></div><section class="mx-card fu-q" data-up-list></section></div>
<?php if ($d['canShare']): ?><section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>Share after upload</b><small>Opens the file's links when it is in</small></span><button type="button" class="mx-sw" role="switch" aria-checked="false" aria-label="Share after upload" data-up-share></button></div></section><?php endif; ?>
<div class="mx-btns"><a class="mx-btn" href="<?= h($back) ?>" data-up-done>Back to files</a></div>
</main>
