<?php /** M-Appearance (appearance.php), every role. The controls are the shared ones of dataJs/sl/phone/v2.js; kept on this phone only. */
$slPhone['tab'] = 'Menu';
$role = sl_ppRole(); ?>
<?= sl_phoneTop('Appearance', 'Light, dark or match the device', ['back' => sl_ppHome()], sl_phoneMore(sl_ppMore('appearance.php'))) ?>
<main class="mx-body">
<section class="mx-card ap-pick" role="radiogroup" aria-label="Appearance">
<?php foreach ([['light', 'lt', 'Light', 'Warm paper'], ['dark', 'dk2', 'Dark', 'Easy at night'], ['auto', 'au', 'Match device', 'Follows its setting']] as [$v, $c, $t, $s]): ?>
<button type="button" class="ap-o" data-v2-theme-set="<?= $v ?>" role="radio" aria-checked="false"><span class="ap-ph <?= $c ?>" aria-hidden="true"><i></i><i></i><i></i><em></em></span><b><?= h($t) ?></b><small><?= h($s) ?></small></button>
<?php endforeach; ?>
</section>
<section class="mx-card mx-tgs"><button class="mx-row mx-thr" type="button" role="switch" aria-checked="false" data-v2-theme aria-label="Dark mode"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Dark mode</b><small data-v2-theme-label>Off</small></span><span class="mx-sw" aria-hidden="true"></span></button></section>
<div class="mx-sec"><h2>Reading and comfort</h2></div>
<section class="mx-card mx-list"><a class="mx-row" href="comfort.php"><span class="mx-li"><i class="ic i-eye" aria-hidden="true"></i></span><span class="mx-rm"><b>Text size, motion and glare</b><small>Up to 200% text, calmer screens, outdoor contrast</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_ppHome()) ?>"><?= $role === 'rider' ? 'Back to my account' : 'Open the menu' ?></a></div>
</main>
