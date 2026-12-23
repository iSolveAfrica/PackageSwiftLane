<?php
/** M-GeeSources: what one answer was based on. $d['s'] = views/sl/data/gee.php sl_geeSources(); null when it is not this person's answer. */
$s = $d['s'];
$cust = $d['customer'];
$king = $d['king'];
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/gee_sources.js';
$own = [['icon' => 'phone', 'label' => 'Talk to ' . $king, 'href' => 'gee_voice.php']];
if ($cust) {
    require_once __DIR__ . '/_ca_more.php';
    $more = sl_caMore($own);
} else {
    require_once __DIR__ . '/_desk.php';
    $more = sl_deskMore($own);
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('Where this came from', $s ? $s['when'] : '', ['back' => $s['back'] ?? 'gee_voice.php'], $more) ?>
<main class="mx-body">
<?php if (!$s): ?>
<?= sl_phoneState('book', 'No answer to show', 'Ask ' . $king . ' something first. The answer then has a link to what it is based on.', [['Ask ' . $king, 'gee_voice.php']]) ?>
</main>
<?php return; endif; ?>
<section class="mx-card v2-body o-quote" data-voice-read><?php if ($s['question'] !== ''): ?><b>“<?= h(mb_strimwidth($s['question'], 0, 400, '…')) ?>”</b><br><?php endif; ?><?= sl_geeText($s['answer']) ?></section>
<?= sl_mxSec('Based on') ?>
<?php if ($s['used']): ?>
<section class="mx-card mx-list o-wrap"><?php foreach ($s['used'] as [$ic, $t, $sub, $href]): $tag = $href !== '' ? 'a' : 'div'; ?><<?= $tag ?> class="mx-row"<?= $href !== '' ? ' href="' . h($href) . '"' : '' ?>><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= h($sub) ?></small></span><?php if ($href !== ''): ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php endif; ?></<?= $tag ?>><?php endforeach; ?></section>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($king) ?> did not look up a record or a help article for this answer. Check it before you rely on it.</span></div>
<?php endif; ?>
<?php if ($s['not']): ?>
<?= sl_mxSec('What ' . $king . ' could not use') ?>
<section class="mx-card"><?php foreach ($s['not'] as [$t, $sub]): ?><div class="v2-chk"><span class="v2-dm"><i class="ic ic-sm i-lock" aria-hidden="true"></i></span><span><b><?= h($t) ?></b><small><?= h($sub !== '' ? $sub . ' · ' : '') ?>Your role does not include it, or it could not be read</small></span></div><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($s['canVote']): ?>
<div class="mx-two" id="gs-ask"<?= $s['vote'] !== '' ? ' hidden' : '' ?>><button type="button" class="mx-btn sec" data-gs-vote="1" data-id="<?= (int) $s['id'] ?>"><i class="ic ic-sm i-thumb" aria-hidden="true"></i>Helpful</button><button type="button" class="mx-btn sec" data-gs-vote="0" data-id="<?= (int) $s['id'] ?>"><i class="ic ic-sm i-flag" aria-hidden="true"></i>Not right</button></div>
<div class="mx-ban ok" id="gs-ok" role="status"<?= $s['vote'] === 'up' ? '' : ' hidden' ?>><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Thanks. That helps the next answer.</span></div>
<?php require_once CDP_ROOT . '/helpers/sl_phone_tools.php'; ?><div class="v2-rest" id="gs-no"<?= $s['vote'] === 'down' ? '' : ' hidden' ?>><div class="mx-ban info" role="status"><i class="ic ic-sm i-user" aria-hidden="true"></i><span>Saved. Our support team checks the answers marked not right.</span></div><a class="mx-btn sec" href="<?= h(sl_phoneHelpUrl()) ?>"><i class="ic ic-sm i-headset" aria-hidden="true"></i>Talk to a person</a></div>
<?php endif; ?>
</main>
