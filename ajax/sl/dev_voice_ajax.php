<?php
/**
 * Developer console, Voice engines (dev_voice.php): two single settings of the assistant's voice, so a phone does not
 * have to post the whole AI settings form (ajax/ai_assistant/settings_ajax.php action=save resets what is not sent).
 *   op=engine  value auto | elevenlabs | openai | browser   (cdb_ai_settings voice_tts)
 *   op=voice   value one of sl_voicePresets()               (voice_name)
 *   op=tone    value one of sl_voiceTones()                 (voice_tone)
 * Super admins with the console's overview only, the same as the page. Keys are neither read out nor changed here.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
require_permission('view_developer');
require_protected('developer');
$core = new Core();
require_once CDP_ROOT . '/views/sl/data/dev_observe.php';
require_once CDP_ROOT . '/helpers/voice_engine.php';
if (!sl_dvxAllowed($user, 'overview') || !cdp_aiCanManage($user)) {
    sl_json(['success' => false, 'message' => 'Only a super admin can change the voice'], 403);
}
if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
}
$sets = [
    'engine' => ['voice_tts', ['auto' => 'Automatic', 'elevenlabs' => 'ElevenLabs first', 'openai' => 'OpenAI first', 'browser' => 'The phone\'s own voice'], 'auto', 'Engine'],
    'voice' => ['voice_name', array_map(fn($v) => $v['label'], sl_voicePresets()), 'gh_man', 'Default voice'],
    'tone' => ['voice_tone', array_map(fn($v) => $v['label'], sl_voiceTones()), 'warm', 'Default tone'],
];
$op = (is_string($_POST['op'] ?? null) ? $_POST['op'] : '');
$val = is_string($_POST['value'] ?? null) ? $_POST['value'] : '';
if (!isset($sets[$op])) {
    sl_json(['success' => false, 'message' => 'Unknown action'], 400);
}
[$key, $ok, $def, $name] = $sets[$op];
if (!isset($ok[$val])) {
    sl_json(['success' => false, 'message' => 'Choose one from the list'], 422);
}
$was = (string) cdp_aiSetting($key, $def);
if ($was !== $val) {
    if (cdp_aiSettingSet($key, $val, (int) $_SESSION['userid']) === false) {
        sl_json(['success' => false, 'message' => 'It could not be saved. Try again.'], 500);
    }
    $GLOBALS['cdp_activity_logged'] = true;
    cdp_activityLog(['module' => 'settings', 'verb' => 'update', 'action' => 'settings.ai_assistant', 'label' => 'Settings: voice', 'summary' => $name . ' set to ' . $ok[$val], 'changes' => [$key => ['from' => $was, 'to' => $val]]]);
}
sl_json(['success' => true, 'message' => $name . ': ' . $ok[$val], 'reload' => true]);
