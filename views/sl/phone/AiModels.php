<?php
/**
 * M-AiModels. $d = views/sl/data/ai_models.php sl_aiModelsData(). Saves through ajax/ai_assistant/settings_ajax.php
 * action=save (super admin only) with every current setting, so nothing outside this screen changes. No key is shown or sent.
 */
require_once __DIR__ . '/_desk.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/ai_models.js';
$k = $d['keep'];
$can = $d['canManage'];
$dis = $can ? '' : ' disabled';
$pill = ['live' => ['delivered', 'Live'], 'nokey' => ['overdue', 'No key'], 'off' => ['plain', 'Off']];
$presets = sl_voicePresets();
$tones = sl_voiceTones();
$voices = ['gh_woman', 'gh_man'];
if (!in_array($k['voice_name'], $voices, true) && isset($presets[$k['voice_name']])) $voices[] = $k['voice_name'];
$toneIds = ['warm', 'professional', 'calm'];
if (!in_array($k['voice_tone'], $toneIds, true) && isset($tones[$k['voice_tone']])) $toneIds[] = $k['voice_tone'];
$langs = ['en-GB' => 'English (UK / Ghana)', 'en-US' => 'English (US)', 'fr-FR' => 'French', 'ak' => 'Twi / Akan (where supported)', 'ha' => 'Hausa (where supported)'];
if (!isset($langs[$k['voice_lang']])) $langs[$k['voice_lang']] = $k['voice_lang'];
$row = function (string $sheet, string $icon, string $t, string $sub, array $p) {
    return '<button type="button" class="mx-row o-row-btn" data-sheet="' . h($sheet) . '" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($t) . '</b><small data-am-now="' . h($sheet) . '">' . h($sub) . '</small></span><span class="mx-rr"><span class="sl-pill ' . $p[0] . '">' . h($p[1]) . '</span></span></button>';
};
/** One list of every model per provider; value = provider|model */
$models = function (string $fn, array $j) use ($d, $dis): string {
    $cur = $j['provider'] === '' ? '' : $j['provider'] . '|' . $j['model'];
    $o = $fn === 'chat' ? '' : '<option value=""' . ($cur === '' ? ' selected' : '') . '>Same as chat</option>';
    $hit = $cur === '';
    foreach ($d['providers'] as $p => $x) {
        $o .= '<optgroup label="' . h($x['label'] . ($x['hasKey'] ? '' : ' · no key saved')) . '">';
        foreach ($x['models'] as $m => $l) { $v = $p . '|' . $m; $sel = $v === $cur; $hit = $hit || $sel; $o .= '<option value="' . h($v) . '"' . ($sel ? ' selected' : '') . '>' . h($l) . '</option>'; }
        if ($p === $j['provider'] && !isset($x['models'][$j['model']])) { $hit = true; $o .= '<option value="' . h($cur) . '" selected>' . h($j['model']) . '</option>'; }
        $o .= '</optgroup>';
    }
    return '<select class="mx-in mx-inp" data-am-model="' . h($fn) . '"' . $dis . '>' . $o . '</select>';
};
$pick = function (string $id, string $label, string $cur, array $opts, string $hint = '') use ($dis): string {
    $o = '';
    foreach ($opts as $v => $l) $o .= '<option value="' . h((string) $v) . '"' . ((string) $v === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
    return '<label class="mx-f"><small>' . h($label) . '</small><select class="mx-in mx-inp" form="aim" name="' . h($id) . '"' . $dis . '>' . $o . '</select></label>' . ($hint !== '' ? '<p class="mx-note">' . h($hint) . '</p>' : '');
};
$done = '<button type="button" class="mx-btn sec" data-sheet-close>Done</button>';
$ttsPill = $k['voice_tts'] === 'browser' || $d['tts']['engine'] !== '' ? $pill['live'] : ['plain', 'Basic'];
$skip = ['provider', 'model', 'audience', 'suggest_pages', 'enabled', 'voice_name', 'voice_tone', 'voice_lang', 'voice_tts', 'voice_stt', 'voice_effort', 'effort'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-o.css')) ?>">
<?= sl_phoneTop('AI models', $d['on'] ? '' : $d['king'] . ' is switched off', ['back' => 'ai_center.php'], sl_deskMore([['icon' => 'cpu', 'label' => 'AI center', 'sub' => 'Questions, ideas and what it knows', 'href' => 'ai_center.php']] + ($can ? [1 => ['icon' => 'key', 'label' => 'Keys and more settings', 'sub' => 'Full page', 'href' => 'ai_center.php?view=web#settings']] : []))) ?>
<main class="mx-body">
<div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Keys stay on the server. This phone never sees them.<?= $can ? '' : ' Only a super admin can change these settings.' ?></span></div>
<?= sl_mxSec('Which model does what') ?>
<section class="mx-card mx-list o-wrap">
<?php foreach ($d['jobs'] as $fn => $j) echo $row('am-' . $fn . '-s', $j['icon'], $j['label'], $j['now'], $pill[$j['state']]); ?>
<?= $row('am-tts-s', 'play', 'Speaking', $d['tts']['label'], $ttsPill) ?>
<?= $row('am-stt-s', 'phone', 'Listening', $d['stt']['label'], $pill['live']) ?>
</section>
<form id="aim" class="v2-rest" data-can="<?= $can ? 1 : 0 ?>" data-engine="<?= h($d['tts']['engine']) ?>" data-voice="<?= h(json_encode(array_map(fn($t) => [$t['rate'], $t['pitch']], $tones))) ?>">
<?php foreach ($k as $n => $v): if (in_array($n, $skip, true)) continue; ?><input type="hidden" name="<?= h($n) ?>" value="<?= h($v) ?>"><?php endforeach; ?>
<input type="hidden" name="provider" value="<?= h($k['provider']) ?>"><input type="hidden" name="model" value="<?= h($k['model']) ?>">
<?= sl_mxSec('How ' . $d['king'] . ' sounds') ?>
<section class="mx-card mx-form">
<div class="mx-f"><small id="am-v">Voice</small><input type="hidden" name="voice_name" id="am-voice" value="<?= h($k['voice_name']) ?>"><div class="mx-fseg" role="group" aria-labelledby="am-v" data-mx-pick="#am-voice"><?php foreach ($voices as $v): $on = $v === $k['voice_name']; ?><button type="button" data-value="<?= h($v) ?>" class="<?= $on ? 'on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>"<?= $dis ?>><?= h($presets[$v]['label']) ?></button><?php endforeach; ?></div></div>
<div class="mx-f"><small id="am-t">Tone</small><input type="hidden" name="voice_tone" id="am-tone" value="<?= h($k['voice_tone']) ?>"><div class="mx-fseg" role="group" aria-labelledby="am-t" data-mx-pick="#am-tone"><?php foreach ($toneIds as $v): $on = $v === $k['voice_tone']; ?><button type="button" data-value="<?= h($v) ?>" class="<?= $on ? 'on' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>"<?= $dis ?>><?= h($tones[$v]['label']) ?></button><?php endforeach; ?></div></div>
<label class="mx-f"><small>Language it listens for</small><select class="mx-in mx-inp" name="voice_lang"<?= $dis ?>><?php foreach ($langs as $v => $l): ?><option value="<?= h($v) ?>"<?= $v === $k['voice_lang'] ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label>
<p class="mx-note">Woman and Man speak English with a Ghanaian accent when a voice service is connected. Each person can choose their own voice in the chat.</p>
</section>
<div class="mx-btns"><button type="button" class="mx-btn sec" id="am-play"><i class="ic ic-sm i-play" aria-hidden="true"></i><span>Play a sample</span></button></div>
<?= sl_mxSec('Limits') ?>
<section class="mx-card mx-tgs o-tgs">
<div class="mx-tg"><span class="mx-rm"><b><?= h($d['king']) ?> is on</b><small><?= $d['providers'][$k['provider']]['hasKey'] ?? false ? 'Answers questions in the app' : 'Needs a key for ' . h($d['providers'][$k['provider']]['label'] ?? $k['provider']) . ' first' ?></small></span><input type="hidden" name="enabled" id="am-on" value="<?= $d['on'] ? 1 : 0 ?>"><button type="button" class="mx-sw<?= $d['on'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $d['on'] ? 'true' : 'false' ?>" aria-label="<?= h($d['king']) ?> is on" data-input="#am-on"<?= $dis ?>></button></div>
<?php $all = $k['audience'] !== 'staff'; ?>
<div class="mx-tg"><span class="mx-rm"><b>Riders may use it too</b><small>Off means office staff only</small></span><input type="hidden" id="am-all" value="<?= $all ? 1 : 0 ?>"><button type="button" class="mx-sw<?= $all ? ' on' : '' ?>" role="switch" aria-checked="<?= $all ? 'true' : 'false' ?>" aria-label="Riders may use it too" data-input="#am-all"<?= $dis ?>></button></div>
<?php $sp = $k['suggest_pages'] === '1'; ?>
<div class="mx-tg"><span class="mx-rm"><b>Suggest new pages</b><small>Files an idea when many people ask for the same thing</small></span><input type="hidden" name="suggest_pages" id="am-sp" value="<?= $sp ? 1 : 0 ?>"><button type="button" class="mx-sw<?= $sp ? ' on' : '' ?>" role="switch" aria-checked="<?= $sp ? 'true' : 'false' ?>" aria-label="Suggest new pages" data-input="#am-sp"<?= $dis ?>></button></div>
</section>
<p class="mx-note"><?= h($d['king']) ?> only sees what the person asking may see, balances included.</p>
<?php if ($can): ?><div class="mx-btns"><button type="submit" class="mx-btn">Save</button></div><?php endif; ?>
</form>
</main>
<?php
foreach ($d['jobs'] as $fn => $j) {
    $extra = $fn === 'chat' ? $pick('effort', 'How hard it thinks', $k['effort'], ['low' => 'A little · fastest', 'medium' => 'Medium', 'high' => 'Hard · slower', 'xhigh' => 'Very hard', 'max' => 'The most it can']) : ($fn === 'voice' ? $pick('voice_effort', 'How hard it thinks', $k['voice_effort'], ['low' => 'A little · fastest', 'medium' => 'Medium', 'high' => 'Hard · slower']) : '');
    sl_phoneSheet('am-' . $fn . '-s', $j['label'], '<div class="v2-shb"><label class="mx-f"><small>Model</small>' . $models($fn, $j) . '</label>' . $extra . '<p class="mx-note">' . h($j['hint'] . ($fn === 'chat' ? '.' : '') . ' A provider without a saved key is not used.' . ($can ? ' Nothing changes until you press Save.' : '')) . '</p>' . $done . '</div>');
}
sl_phoneSheet('am-tts-s', 'Speaking', '<div class="v2-shb">' . $pick('voice_tts', 'Who speaks', $k['voice_tts'], ['auto' => 'Automatic · ElevenLabs first', 'elevenlabs' => 'ElevenLabs' . ($d['ttsKeys']['elevenlabs'] ? '' : ' · no key saved'), 'openai' => 'OpenAI' . ($d['ttsKeys']['openai'] ? '' : ' · no key saved'), 'browser' => 'Each phone’s own voice'], 'When a service has no key, the other one or the phone’s own voice speaks.') . $done . '</div>');
sl_phoneSheet('am-stt-s', 'Listening', '<div class="v2-shb">' . $pick('voice_stt', 'How it hears people', $k['voice_stt'], ['auto' => 'Fastest · the phone first', 'always' => 'Most accurate · the service hears everything', 'browser' => 'The phone only'], 'The most accurate choice needs a key for OpenAI or ElevenLabs.') . $done . '</div>');
