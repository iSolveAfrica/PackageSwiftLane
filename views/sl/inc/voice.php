<?php
/**
 * Voice for every AI chat (dataJs/sl/voice.js, assets/swiftlane/voice.css): a microphone, talk mode and a Listen
 * button on Mr. GEE's answers,
 * full-screen voice mode and each person's Voice & tone choice (helpers/voice_presets.php). Chats opt in with data-voice on their form. Signed-in pages only.
 */
if (!empty($GLOBALS['slVoiceDone']) || empty($_SESSION['userid'])) return;
$GLOBALS['slVoiceDone'] = true;
$slvTts = 'browser'; $slvStt = 'browser'; $slvEngine = ''; $slvEngines = []; $slvLex = []; $slvLang = 'en-GB'; $slvPreset = 'gh_man'; $slvTone = 'warm';
try {
    require_once CDP_ROOT . '/helpers/voice_engine.php'; // which service speaks and listens (Mr. GEE centre › Settings & voice)
    $slvEngine = sl_voiceTtsEngine();
    $slvEngines = sl_voiceTtsEngines(); // with both keys saved, each person can switch between them in Voice & tone
    $slvTts = $slvEngine !== '' ? 'server' : 'browser';
    $slvStt = sl_voiceSttMode();
    $slvLex = sl_voiceLexicon();
    $slvLang = preg_replace('/[^A-Za-z-]/', '', (string) cdp_aiSetting('voice_lang', 'en-GB')) ?: 'en-GB';
    $slvPreset = (string) cdp_aiSetting('voice_name', 'gh_man');
    $slvTone = (string) cdp_aiSetting('voice_tone', 'warm');
} catch (Throwable $e) {
    $slvTts = 'browser'; $slvStt = 'browser';
}
require_once CDP_ROOT . '/helpers/voice_presets.php';
if (!isset(sl_voicePresets()[$slvPreset])) $slvPreset = 'gh_man';
if (!isset(sl_voiceTones()[$slvTone])) $slvTone = 'warm';
$slvRoot = function_exists('sl_pwa_root') ? sl_pwa_root() : '';
$slvCfg = ['url' => $slvRoot . 'ajax/sl/voice_ajax.php', 'stt' => $slvStt, 'tts' => $slvTts, 'engine' => $slvEngine, 'engines' => $slvEngines, 'lexicon' => $slvLex, 'lang' => $slvLang,
    'name' => function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE',
    'mark' => cdp_asset($slvRoot . 'assets/swiftlane/brand/swift-mark.png'), // the Swift S in voice mode
    'defaults' => ['voice' => $slvPreset, 'tone' => $slvTone, 'speed' => 'normal'], 'user' => (int) ($_SESSION['userid'] ?? 0)] + sl_voiceClientConfig();
?>
<link rel="stylesheet" href="<?= h(cdp_asset($slvRoot . 'assets/swiftlane/voice.css')) ?>">
<script>window.SL_VOICE = <?= json_encode($slvCfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
<script defer src="<?= h(cdp_asset($slvRoot . 'dataJs/sl/voice.js')) ?>"></script>
