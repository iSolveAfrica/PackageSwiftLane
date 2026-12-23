<?php
/**
 * T-Voice: talk to Mr. GEE on a tablet: the stage, what was said, and how he sounds. $d = views/sl/data/gee.php sl_geeVoiceData().
 * Listening and reading aloud: dataJs/sl/voice.js; asking: dataJs/sl/phone/gee_voice.js (each person's own chat endpoint).
 */
require_once CDP_ROOT . '/helpers/voice_presets.php';
require_once __DIR__ . '/_dev.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/gee_voice.js';
$slPhone['tab'] = 'Menu';
$cust = $d['customer'];
$king = $d['king'];
$rows = [['icon' => 'book', 'label' => 'Where the last answer came from', 'href' => 'gee_sources.php' . ($d['last'] ? '?id=' . (int) $d['last'] : ''), 'attrs' => 'data-gv-last data-tb-pane']];
if ($cust) $rows[] = ['icon' => 'headset', 'label' => 'Talk to a person', 'sub' => $d['person'], 'href' => 'support.php'];
$bars = [14, 22, 34, 48, 30, 18, 40, 54, 36, 20, 12, 26, 44, 52, 30, 16, 28, 46, 38, 22, 14, 30, 50, 34, 20, 42, 28, 16, 24, 12];
$voices = array_intersect_key(sl_voicePresets(), ['gh_woman' => 1, 'gh_man' => 1]);
$tones = array_intersect_key(sl_voiceTones(), ['warm' => 1, 'professional' => 1, 'calm' => 1]);
$chips = function (string $k, string $name, array $o): string {
    $x = '<div class="chips w" role="group" aria-label="' . h($name) . '" data-dv-voice="' . $k . '">';
    foreach ($o as $id => $l) $x .= '<button type="button" data-v="' . h($id) . '" aria-pressed="false">' . h($l) . '</button>';
    return $x . '</div>';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_tabletTop('Talk to ' . $king, 'Speak or type', sl_phoneMore($rows) . '<button class="tbtn" type="button" data-voice-settings aria-haspopup="dialog"><i class="ic i-sliders" aria-hidden="true"></i>Voice settings</button><a class="tbtn" href="' . ($cust ? 'support.php' : h(sl_route('StaffAI'))) . '"><i class="ic i-edit" aria-hidden="true"></i>' . ($cust ? 'Open Help' : 'Open the chat') . '</a>') ?>
<main class="tc fit" id="gv" data-role="<?= $cust ? 'customer' : 'staff' ?>" data-live="<?= $d['live'] ? 1 : 0 ?>" data-conv="<?= (int) $d['conv'] ?>" data-after="<?= $d['msgs'] ? (int) end($d['msgs'])['id'] : 0 ?>" data-king="<?= h($king) ?>" data-say=""><div class="dv-vo">
<section class="vo-s" aria-label="Voice">
<div class="vo-m"><span class="vo-h"><i class="ic i-ai" aria-hidden="true"></i></span>
<div class="vo-b" id="gv-wave" aria-hidden="true"><?php foreach ($bars as $i => $b): ?><i style="--h:<?= round($b / 54 * 100) ?>%;--d:-<?= $i * 37 % 100 / 100 ?>s"></i><?php endforeach; ?></div>
<div class="vo-c" aria-live="polite"><span id="vo-q" hidden></span><p id="vo-a"><?= $d['live'] ? 'Hi' . ($d['first'] !== '' ? ' ' . h($d['first']) : '') . ', how can I help?' : h($king) . ' is not set up yet' ?></p><p id="gv-state" role="status"><?= $d['live'] ? 'Tap Talk and speak, or type below' : ($cust ? 'Voice starts when he is ready' : 'Voice starts when he has a provider and a key') ?></p></div></div>
<?php if ($d['live'] && $d['asks']): ?><div class="vo-k" id="gv-asks" role="group" aria-label="Questions to tap"><?php foreach (array_slice($d['asks'], 0, 4) as $a): ?><button type="button" data-gv-ask="<?= h($a['q']) ?>" data-intent="<?= h($a['intent']) ?>"><?= h($a['q']) ?></button><?php endforeach; ?></div><?php endif; ?>
<div class="vo-t"><button type="button" class="vo-r" id="vo-again" aria-label="Say it again" disabled><i class="ic i-refresh" aria-hidden="true"></i></button><button type="button" class="vo-mic" id="gv-mic" aria-label="Speak to <?= h($king) ?>" aria-pressed="false"<?= $d['live'] ? '' : ' disabled' ?>><i class="ic i-phone" aria-hidden="true"></i><span>Talk</span></button><button type="button" class="vo-r" data-voice-settings aria-label="Voice and tone"><i class="ic i-sliders" aria-hidden="true"></i></button></div>
<form id="gv-form" class="vo-f" data-voice data-voice-in="#gv-q" data-voice-log="#gv-log" data-voice-answer=".gv-ans" data-voice-wait=".wait"><div class="mx-comp"><textarea id="gv-q" aria-label="Your question" rows="1" maxlength="4000" placeholder="<?= $d['live'] ? 'Type your question' : 'Not set up yet' ?>"<?= $d['live'] ? '' : ' disabled' ?>></textarea><button class="mx-send" type="submit" aria-label="Send"<?= $d['live'] ? '' : ' disabled' ?>><i class="ic i-send" aria-hidden="true"></i></button></div></form>
</section>
<section class="pn clip" aria-label="What was said"><div class="ph in"><h2>What was said</h2></div>
<div class="note info" id="gv-person" hidden style="margin:0 16px 10px"><i class="ic i-user" aria-hidden="true"></i><span>A person from our team answers next</span></div>
<div class="vo-l" id="gv-log" role="log" aria-live="polite" aria-label="Conversation" data-king="<?= h($king) ?>"><?php foreach ($d['msgs'] as $m): ?><div class="v2-msg <?= $m['me'] ? 'out' : 'in' ?>"><?php if ($m['me']): ?><?= $m['html'] ?><?php else: ?><div class="gv-ans o-say"><?= $m['html'] ?></div><?php if ($m['from'] !== ''): ?><small>From: <?= h($m['from']) ?></small><?php elseif (!$m['king']): ?><small><?= h($m['who']) ?></small><?php endif; ?><?php if ($m['king']): ?><a class="o-src" data-tb-pane href="gee_sources.php?id=<?= (int) $m['id'] ?>">See where this came from</a><?php endif; ?><?php endif; ?></div><?php endforeach; ?></div>
<div class="none" id="vo-none"<?= $d['msgs'] ? ' hidden' : '' ?>><i class="ic i-message" aria-hidden="true"></i><b>Nothing said yet</b><?php if (!$d['live'] && !$cust && sl_phoneMayOpen('ai_models.php')): ?><a class="tbtn" href="ai_models.php"><i class="ic i-key" aria-hidden="true"></i>Set him up</a><?php endif; ?></div></section>
<section class="pn" aria-label="How he sounds"><div class="ph in"><h2>How he sounds</h2></div><div class="vo-p">
<?= $chips('voice', 'Voice', array_map(fn($p) => $p['label'], $voices)) ?>
<?= $chips('tone', 'Tone', array_map(fn($t) => $t['label'], $tones)) ?>
<div class="vo-sp"><small>Speed</small><?= $chips('speed', 'Speed', ['slow' => 'Slower', 'normal' => 'Normal', 'fast' => 'Faster']) ?></div>
<small id="gv-voice" hidden><?= h($d['voice']) ?></small>
<button type="button" class="tbtn wide" id="vo-play"><i class="ic i-play" aria-hidden="true"></i><span>Play a sample</span></button>
<?php if ($cust): ?><a class="lr vo-pr" href="support.php"><span class="gi"><i class="ic i-user" aria-hidden="true"></i></span><span class="tx"><b>Talk to a person</b><small><?= h($d['person']) ?></small></span><i class="ic ic-sm i-right" aria-hidden="true"></i></a><?php endif; ?>
</div></section>
</div></main>
