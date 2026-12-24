<?php
/** M-DevVoice: which service speaks for the assistant and the default voice (dev_voice.php). Says only whether a key is saved. Writes: ajax/sl/dev_voice_ajax.php. The test plays through ajax/ai_assistant/settings_ajax.php action=voice_test. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/dev_voice.js';
$A = 'ajax/sl/dev_voice_ajax.php';
$nm = ['elevenlabs' => 'ElevenLabs', 'openai' => 'OpenAI', '' => 'The phone\'s own voice'];
$opts = [
    'auto' => ['Automatic', 'ElevenLabs first, then OpenAI, then the phone\'s own voice', ''],
    'elevenlabs' => ['ElevenLabs first', 'OpenAI stands in while no ElevenLabs key is saved', 'elevenlabs'],
    'openai' => ['OpenAI first', 'ElevenLabs stands in while no OpenAI key is saved', 'openai'],
    'browser' => ['The phone\'s own voice', 'Free, and sounds different on each phone', ''],
];
$pick = function (string $op, string $val, bool $on, string $icon, string $t, string $s, string $pill = '') use ($A, $d): string {
    $in = '<span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($t) . '</b><small>' . h($s) . '</small></span>' . ($on ? '<span class="mx-rr"><span class="sl-pill delivered">' . h($pill) . '</span></span>' : '');
    if ($on || $d['demo']) return '<div class="mx-row">' . $in . '</div>';
    return '<button type="button" class="mx-row ph-rb" aria-label="' . h('Use ' . $t) . '" data-sl-action="' . h($A) . '" data-p-op="' . h($op) . '" data-p-value="' . h($val) . '" data-sl-reload>' . $in . '</button>';
};
$cur = $d['voices'][$d['voice']];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Voice engines', '', ['back' => 'dev_more.php'], sl_phDevMore('Open the Mr. GEE centre', '', [['icon' => 'ai', 'label' => 'Mr. GEE centre', 'sub' => 'Keys, models and pronunciations', 'href' => sl_route('AiCenter')]])) ?>
<main class="mx-body ndp">
<?php if ($d['speaks'] === '' && $d['tts'] !== 'browser'): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>No voice key is saved, so each phone reads answers with its own voice. Add a key in the Mr. GEE centre.</span></div><?php endif; ?>
<?= sl_mxSec('Engine') ?>
<section class="mx-card mx-list">
<?php foreach ($opts as $k => [$t, $s, $need]) echo $pick('engine', $k, $d['tts'] === $k, $k === 'browser' ? 'phone' : ($k === 'auto' ? 'refresh' : 'cloud'), $t, $s, 'In use'); ?>
</section>
<p class="mx-note">Tap one to use it. It changes for everybody at once.</p>
<?= sl_mxSec('Voices') ?>
<section class="mx-card mx-list">
<?php foreach ($d['voices'] as $k => $v) echo $pick('voice', $k, $d['voice'] === $k, 'user', $v['label'], $v['hint'] . ($v['accent'] === 'gh' ? ', Ghanaian accent' : ''), 'Default'); ?>
</section>
<?= sl_mxSec('Tone') ?>
<section class="mx-card mx-list">
<?php foreach ($d['tones'] as $k => $v) echo $pick('tone', $k, $d['tone'] === $k, 'message', $v['label'], $v['hint'], 'Default'); ?>
</section>
<?= sl_phdKv([
    ['key', 'ElevenLabs key', $d['keys']['elevenlabs'] ? 'Saved on the server' : 'Not saved'],
    ['key', 'OpenAI key', $d['keys']['openai'] ? 'Saved on the server' : 'Not saved'],
    ['play', 'Speaks now', $nm[$d['speaks']]],
    ['message', 'Listens now', $d['listens'] === '' ? 'The phone itself' : $nm[$d['listens']] . ($d['mode'] === 'always' ? '' : ', where the phone cannot')],
    ['clock', 'Longest answer read aloud', '4,000 characters'],
]) ?>
<?php if ($d['speaks'] !== ''): ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-voice-test data-engine="<?= h($d['speaks']) ?>" data-voice="<?= h($d['voice']) ?>" data-tone="<?= h($d['tone']) ?>" aria-live="polite"><i class="ic ic-sm i-play" aria-hidden="true"></i><span>Test the default voice</span></button></div>
<p class="mx-note">Reads one short sentence with <?= h($nm[$d['speaks']]) ?>. The service counts it as normal use.</p>
<?php else: ?>
<div class="mx-btns"><button type="button" class="mx-btn" data-voice-local data-rate="<?= h((string) $d['tones'][$d['tone']]['rate']) ?>" data-pitch="<?= h((string) $d['tones'][$d['tone']]['pitch']) ?>" aria-live="polite"><i class="ic ic-sm i-play" aria-hidden="true"></i><span>Test this phone's voice</span></button></div>
<?php endif; ?>
</main>
