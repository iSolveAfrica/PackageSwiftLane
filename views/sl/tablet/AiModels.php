<?php
/**
 * T-AiModels: the jobs, the chosen job, and how he sounds. $d = sl_aiModelsData(). dataJs/sl/phone/ai_models.js saves every setting
 * at once through ajax/ai_assistant/settings_ajax.php (super admin only), so all jobs stay in the page. No key is shown or sent.
 */
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once __DIR__ . '/_dev.php';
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
$opts = function (array $o, string $cur): string {
    $x = '';
    foreach ($o as $v => $l) $x .= '<option value="' . h((string) $v) . '"' . ((string) $v === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
    return $x;
};
$sel = fn(string $n, string $label, array $o) => '<label class="fld">' . h($label) . '<select name="' . h($n) . '"' . $dis . '>' . $opts($o, (string) $k[$n]) . '</select></label>';
/** Every model of every provider; the value is provider|model. */
$models = function (string $fn, array $j) use ($d, $dis): string {
    $cur = $j['provider'] === '' ? '' : $j['provider'] . '|' . $j['model'];
    $o = $fn === 'chat' ? '' : '<option value=""' . ($cur === '' ? ' selected' : '') . '>Same as chat</option>';
    foreach ($d['providers'] as $p => $x) {
        $o .= '<optgroup label="' . h($x['label'] . ($x['hasKey'] ? '' : ' · no key saved')) . '">';
        foreach ($x['models'] as $m => $l) $o .= '<option value="' . h($p . '|' . $m) . '"' . ($p . '|' . $m === $cur ? ' selected' : '') . '>' . h($l) . '</option>';
        if ($p === $j['provider'] && !isset($x['models'][$j['model']])) $o .= '<option value="' . h($cur) . '" selected>' . h($j['model']) . '</option>';
        $o .= '</optgroup>';
    }
    return '<label class="fld">Company and model<select data-am-model="' . h($fn) . '"' . $dis . '>' . $o . '</select></label>';
};
$seg = function (string $id, string $name, string $label, array $ids, array $all) use ($k, $dis): string {
    $x = '<div class="am-f"><small id="' . $id . '-l">' . $label . '</small><input type="hidden" name="' . $name . '" id="' . $id . '" value="' . h($k[$name]) . '"><div class="am-sg" role="group" aria-labelledby="' . $id . '-l" data-mx-pick="#' . $id . '">';
    foreach ($ids as $v) $x .= '<button type="button" data-value="' . h($v) . '" class="' . ($v === $k[$name] ? 'on' : '') . '" aria-pressed="' . ($v === $k[$name] ? 'true' : 'false') . '"' . $dis . '>' . h($all[$v]['label']) . '</button>';
    return $x . '</div></div>';
};
$sw = fn(string $id, string $name, bool $on, string $t, string $s) => '<div class="am-w"><span class="tx wr"><b>' . h($t) . '</b><small>' . h($s) . '</small></span><input type="hidden"' . ($name !== '' ? ' name="' . $name . '"' : '') . ' id="' . $id . '" value="' . ($on ? 1 : 0) . '"><button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($t) . '" data-input="#' . $id . '"' . $dis . '></button></div>';
$skip = ['provider', 'model', 'audience', 'suggest_pages', 'enabled', 'voice_name', 'voice_tone', 'voice_lang', 'voice_tts', 'voice_stt', 'voice_effort', 'effort'];
$kingKey = $d['providers'][$k['provider']]['hasKey'] ?? false;
$rows = [];
foreach ($d['jobs'] as $fn => $j) {
    $body = $models($fn, $j);
    if ($fn === 'chat') $body .= $sel('effort', 'How hard he thinks', ['low' => 'A little · fastest', 'medium' => 'Medium', 'high' => 'Hard · slower', 'xhigh' => 'Very hard', 'max' => 'The most he can']);
    if ($fn === 'voice') $body .= $sel('voice_effort', 'How hard he thinks', ['low' => 'A little · fastest', 'medium' => 'Medium', 'high' => 'Hard · slower']);
    $p = $d['providers'][$j['provider'] ?: $k['provider']] ?? null;
    $body .= '<div class="kv"><div><small>Now</small><b>' . h($j['now']) . '</b></div><div><small>Key</small><b class="' . ($p && $p['hasKey'] ? 'up' : 'dn') . '">' . ($p && $p['hasKey'] ? 'Saved' : 'None for ' . h($p['label'] ?? '')) . '</b></div></div>';
    $rows[] = ['am-' . $fn . '-s', $j['icon'], $j['label'], $j['now'], $pill[$j['state']], $j['hint'], $body];
}
$key = fn(string $n) => $d['ttsKeys'][$n] ? '' : ' · no key saved';
$rows[] = ['am-tts-s', 'play', 'Speaking', $d['tts']['label'], $k['voice_tts'] === 'browser' || $d['tts']['engine'] !== '' ? $pill['live'] : ['plain', 'Basic'], 'Without a key, the device’s own voice speaks', $sel('voice_tts', 'Who speaks', ['auto' => 'Automatic · ElevenLabs first', 'elevenlabs' => 'ElevenLabs' . $key('elevenlabs'), 'openai' => 'OpenAI' . $key('openai'), 'browser' => 'Each device’s own voice'])];
$rows[] = ['am-stt-s', 'phone', 'Listening', $d['stt']['label'], $pill['live'], 'Turns speech into words', $sel('voice_stt', 'How he hears people', ['auto' => 'Fastest · the device first', 'always' => 'Most accurate · the service hears everything', 'browser' => 'The device only'])];
$keys = $can ? '<a class="tbtn" href="ai_center.php?view=web#settings"><i class="ic i-key" aria-hidden="true"></i>Keys</a>' : '';
?>
<?= sl_tabletTop('Models', $d['on'] ? $d['king'] . ' is on' : $d['king'] . ' is switched off', sl_deskMore([['icon' => 'ai', 'label' => $d['king'] . ' centre', 'href' => 'ai_center.php']]) . $keys) ?>
<main class="tc fit">
<?php if (!$can): ?><div class="note info"><i class="ic i-lock" aria-hidden="true"></i><span>Only a super admin can change these settings.</span></div><?php endif; ?>
<form id="aim" class="am" data-can="<?= $can ? 1 : 0 ?>" data-engine="<?= h($d['tts']['engine']) ?>" data-voice="<?= h(json_encode(array_map(fn($t) => [$t['rate'], $t['pitch']], $tones))) ?>">
<?php foreach ($k as $n => $v): if (in_array($n, $skip, true)) continue; ?><input type="hidden" name="<?= h($n) ?>" value="<?= h($v) ?>"><?php endforeach; ?>
<input type="hidden" name="provider" value="<?= h($k['provider']) ?>"><input type="hidden" name="model" value="<?= h($k['model']) ?>">
<section class="pn tl am-l" aria-label="Jobs"><div class="ph in"><h2>Which model does what</h2></div><div class="rows" data-tb-tabs><?php foreach ($rows as $i => [$id, $ic, $t, $now, $p]): ?><button type="button" class="lr<?= $i ? '' : ' on' ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>" aria-controls="<?= $id ?>"><span class="gi"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($t) ?></b><small data-am-now="<?= $id ?>"><?= h($now) ?></small></span><span class="sl-pill <?= $p[0] ?>"><?= h($p[1]) ?></span></button><?php endforeach; ?></div></section>
<section class="pn clip am-j" aria-label="Chosen job"><div class="scr"><?php foreach ($rows as $i => [$id, , $t, , $p, $hint, $body]): ?><div class="am-b" id="<?= $id ?>"<?= $i ? ' hidden' : '' ?>><header><h2><?= h($t) ?></h2><small><?= h($hint) ?></small></header><?= $body ?></div><?php endforeach; ?></div><?php if ($can): ?><div class="foot"><button type="submit" class="tbtn pri wide">Save model</button></div><?php endif; ?></section>
<div class="am-r"><section class="pn clip" aria-label="For all jobs"><div class="ph in"><h2>For all of them</h2></div><div class="dv-pd"><?= $sw('am-on', 'enabled', $d['on'], $d['king'] . ' is on', $kingKey ? 'Answers questions in the app' : 'Needs a key for ' . ($d['providers'][$k['provider']]['label'] ?? $k['provider'])) . $sw('am-all', '', $k['audience'] !== 'staff', 'Riders may use him too', 'Office staff always can') . $sw('am-sp', 'suggest_pages', $k['suggest_pages'] === '1', 'Suggest new pages', 'When many people ask the same') ?></div></section>
<section class="pn clip am-s" aria-label="How he sounds"><div class="ph in"><h2>How he sounds</h2></div><div class="scr"><?= $seg('am-voice', 'voice_name', 'Voice', $voices, $presets) . $seg('am-tone', 'voice_tone', 'Tone', $toneIds, $tones) . $sel('voice_lang', 'Language he listens for', $langs) ?><button type="button" class="tbtn wide" id="am-play"><i class="ic i-play" aria-hidden="true"></i><span>Play a sample</span></button></div></section></div>
</form></main>
