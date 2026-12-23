<?php
/** Light or dark, and reading: the two panels of "My preferences". Kept on this tablet by dataJs/sl/phone/v2.js. Set $first = 'comfort' to put reading first. */
$sw = fn(string $k, string $icon, string $t, string $s) => '<button type="button" class="lr" role="switch" aria-checked="false" data-v2-pref="' . $k . '" data-val="toggle" aria-label="' . h($t) . '"><span class="gi plain"><i class="ic i-' . $icon . '" aria-hidden="true"></i></span><span class="tx"><b>' . h($t) . '</b><small>' . h($s) . '</small></span><span class="mx-sw" aria-hidden="true"></span></button>';
ob_start(); ?>
<article class="pn pad s7"><div class="ph"><h2>Light or dark</h2></div><div class="mg-th" role="radiogroup" aria-label="Light or dark">
<?php foreach ([['light', 'lt', 'Light', 'Warm paper'], ['dark', 'dk', 'Dark', 'Easy at night'], ['auto', 'au', 'Match tablet', 'Follows its setting']] as [$v, $c, $t, $s]): ?>
<button type="button" data-v2-theme-set="<?= $v ?>" role="radio" aria-checked="false"><span class="mg-scr <?= $c ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></span><b><?= $t ?></b><small><?= $s ?></small></button>
<?php endforeach; ?></div>
<?= mg_kv(array_filter([['Used', 'On this tablet only'], sl_userIs('client') ? null : ['Labels and receipts', 'Stay white, as printed'], !sl_userIs('client') && $user->cdp_hasPermission('view_system_logs') ? ['Developer pages', 'Always dark'] : null])) ?></article>
<?php $theme = (string) ob_get_clean(); ob_start(); ?>
<article class="pn pad s5"><div class="ph"><h2>Reading and comfort</h2></div>
<div class="mg-quote"><b>This is how text looks</b><br>Lists, buttons and prices follow the size you choose.</div>
<div class="mg-ts" role="radiogroup" aria-label="Text size"><?php foreach (['100', '130', '160', '200'] as $p): ?><button type="button" role="radio" aria-checked="false" data-v2-pref="ts" data-val="<?= $p ?>"><?= $p ?>%</button><?php endforeach; ?></div>
<div class="mg-flat"><?= $sw('mo', 'activity', 'Movement', 'Slides and live effects') . $sw('gl', 'sun', 'Outdoor contrast', 'Stronger text in sunlight') ?></div></article>
<?php $comfort = (string) ob_get_clean();
echo ($first ?? '') === 'comfort' ? $comfort . $theme : $theme . $comfort;
