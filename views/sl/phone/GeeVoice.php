<?php
/**
 * M-GeeVoice: speak or type to Mr. GEE. $d = views/sl/data/gee.php sl_geeVoiceData(). The shared voice script
 * (dataJs/sl/voice.js) listens and reads aloud; dataJs/sl/phone/gee_voice.js sends the question to the person's own
 * chat endpoint and shows only what the server answered.
 */
$cust = $d['customer'];
$king = $d['king'];
$slPhone['scripts'][] = 'dataJs/sl/phone/gee_voice.js';
$slPhone['tab'] = 'Menu';
$own = [];
$own[] = ['icon' => 'book', 'label' => 'Sources', 'sub' => 'Where the last answer came from', 'href' => 'gee_sources.php' . ($d['last'] ? '?id=' . (int) $d['last'] : ''), 'attrs' => 'data-gv-last'];
if ($cust) {
    require_once __DIR__ . '/_ca_more.php';
    $more = sl_caMore($own);
} else {
    require_once __DIR__ . '/_desk.php';
    $more = sl_deskMore($own);
}
$bars = [8, 14, 22, 34, 48, 30, 18, 40, 54, 36, 20, 12, 26, 44, 52, 30, 16, 28, 46, 38, 22, 14, 30, 20, 12, 8];
$say = $d['asks'][0]['q'] ?? '';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('Talk to ' . $king, 'Voice can also be typed', ['back' => $cust ? 'support.php' : ($d['live'] ? 'ai_assistant.php' : sl_route('Main'))], $more) ?>
<main class="mx-body" id="gv" data-role="<?= $cust ? 'customer' : 'staff' ?>" data-live="<?= $d['live'] ? 1 : 0 ?>" data-conv="<?= (int) $d['conv'] ?>" data-after="<?= $d['msgs'] ? (int) end($d['msgs'])['id'] : 0 ?>" data-king="<?= h($king) ?>" data-say="<?= h(rtrim($say, '?')) ?>">
<section class="mx-card v2-st">
<button type="button" class="v2-ico o-mic" id="gv-mic" aria-label="Speak to <?= h($king) ?>" aria-pressed="false"<?= $d['live'] ? '' : ' disabled' ?>><i class="ic i-ai" aria-hidden="true"></i></button>
<h2>Hi<?= $d['first'] !== '' ? ' ' . h($d['first']) : '' ?>, how can I help?</h2>
<div class="o-wave" id="gv-wave"><svg viewBox="0 0 260 60" width="100%" height="60" aria-hidden="true"><g fill="currentColor"><?php foreach ($bars as $i => $b): ?><rect x="<?= $i * 10 ?>" y="<?= 30 - $b / 2 ?>" width="5" height="<?= $b ?>" rx="2.5"></rect><?php endforeach; ?></g></svg></div>
<p id="gv-state" role="status"><?= $d['live'] ? 'Tap the circle and speak, or type your question below.' : 'Voice starts once ' . h($king) . ' is set up.' ?></p>
</section>
<?php if (!$d['live']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['why']) ?></span></div><?php endif; ?>
<section class="o-log" id="gv-log" role="log" aria-live="polite" aria-label="Conversation"><?php foreach ($d['msgs'] as $m): ?><div class="v2-msg <?= $m['me'] ? 'out' : 'in' ?>"><?php if ($m['me']): ?><?= $m['html'] ?><?php else: ?><div class="gv-ans o-say"><?= $m['html'] ?></div><?php if ($m['from'] !== ''): ?><small>From: <?= h($m['from']) ?></small><?php elseif (!$m['king']): ?><small><?= h($m['who']) ?></small><?php endif; ?><?php if ($m['king']): ?><a class="o-src" href="gee_sources.php?id=<?= (int) $m['id'] ?>">See where this came from</a><?php endif; ?><?php endif; ?></div><?php endforeach; ?></section>
<?php if ($d['live']): ?>
<div class="mx-chips" id="gv-asks" role="group" aria-label="Questions to tap"><?php foreach ($d['asks'] as $a): ?><button type="button" data-gv-ask="<?= h($a['q']) ?>" data-intent="<?= h($a['intent']) ?>"><?= h($a['q']) ?></button><?php endforeach; ?></div>
<?php endif; ?>
<div class="mx-ban info" id="gv-person" hidden><i class="ic ic-sm i-user" aria-hidden="true"></i><span>A person from our team answers next. Their reply shows here and in Help.</span></div>
<section class="mx-card mx-list">
<button type="button" class="mx-row o-row-btn" data-voice-settings aria-haspopup="dialog"><span class="mx-li"><i class="ic i-phone" aria-hidden="true"></i></span><span class="mx-rm"><b>Voice</b><small id="gv-voice"><?= h($d['voice']) ?></small></span><span class="mx-rr"><b>Change</b></span></button>
<?php if ($cust): ?>
<a class="mx-row" href="support.php"><span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b>Talk to a person</b><small><?= h($d['person']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php else: ?>
<a class="mx-row" href="ai_assistant.php"><span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b>Open the full chat</b><small>Earlier chats and longer answers</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endif; ?>
</section>
</main>
<div class="mx-foot"><form id="gv-form" data-voice data-voice-in="#gv-q" data-voice-log="#gv-log" data-voice-answer=".gv-ans" data-voice-wait=".wait"><div class="mx-comp"><textarea id="gv-q" aria-label="Your question" rows="1" maxlength="4000" placeholder="<?= $d['live'] ? 'Type your question' : 'Not set up yet' ?>"<?= $d['live'] ? '' : ' disabled' ?>></textarea><button class="mx-send" type="submit" aria-label="Send"<?= $d['live'] ? '' : ' disabled' ?>><i class="ic i-send" aria-hidden="true"></i></button></div></form></div>
