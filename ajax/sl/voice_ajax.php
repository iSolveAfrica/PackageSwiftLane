<?php
/**
 * Voice for the AI chats (dataJs/sl/voice.js), for any signed-in person.
 *   POST action=transcribe  audio (file)   → {ok, text}     speech to text, for browsers without their own
 *   POST action=speak       text [voice tone speed] → audio/mpeg   the site's voice for Mr. GEE's answers;
 *        voice / tone / speed are the person's own choice (helpers/voice_presets.php), else the site default
 * Both use the OpenAI key saved on Tools › Mr. GEE (key_openai). Without it the browser does both (voice.js).
 * An answer is voiced sentence by sentence (several short speak requests, so the voice starts at once):
 * limited to 900 requests an hour per session.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/ai_assistant.php';
require_once __DIR__ . '/../../helpers/ai_assistant_llm.php';
require_once __DIR__ . '/../../helpers/voice_presets.php';
require_login();
$fail = function (string $m, int $code = 400) { http_response_code($code); header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => $m]); exit; };
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $fail('POST required', 405);
$_SESSION['slv_hits'] = array_values(array_filter((array) ($_SESSION['slv_hits'] ?? []), fn($t) => $t > time() - 3600));
if (count($_SESSION['slv_hits']) >= 900) $fail('Voice is resting for a moment. Type your question, or try again in a few minutes.', 429);
$_SESSION['slv_hits'][] = time();
session_write_close();
$key = cdp_aiApiKey('openai');
if ($key === '') $fail('No speech provider is set up on this site. Your browser does the speaking and listening instead.', 501);
$base = rtrim(function_exists('cdp_aiBaseUrl') ? cdp_aiBaseUrl('openai') : 'https://api.openai.com/v1', '/');
$action = (string) ($_POST['action'] ?? '');

if ($action === 'transcribe') {
    $f = $_FILES['audio'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $fail('No recording arrived.');
    if ($f['size'] > 24 * 1024 * 1024) $fail('That recording is too long. Keep it under a few minutes.');
    // The file keeps the format the browser recorded (webm on Chrome and Android, mp4 on iPhone): the speech service reads it from the name.
    $mime = strtolower(trim(explode(';', (string) ($f['type'] ?? ''))[0]));
    $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['webm', 'mp4', 'm4a', 'ogg', 'wav', 'mp3'], true)) $ext = 'webm';
    if (!preg_match('~^audio/[a-z0-9.+-]+$~', $mime)) $mime = 'audio/' . ($ext === 'm4a' ? 'mp4' : $ext);
    // Words the listener should expect: the business, its places and its vocabulary.
    $lang = strtolower(substr(preg_replace('/[^A-Za-z]/', '', (string) cdp_aiSetting('voice_lang', 'en-GB')), 0, 2)) ?: 'en';
    $site = is_object($core ?? null) && !empty($core->site_name) ? (string) $core->site_name : 'Swift Lane';
    $hint = 'A person in Ghana is speaking to ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE') . ', the assistant of ' . $site . ', a shipping and courier company. '
        . 'Words that may come up: air shipment, sea shipment, consolidation, pre-alert, pickup, waybill, tracking number, SAS number, locker, invoice, cedis, GHS, kilograms, '
        . 'Accra, Tema, Kumasi, Takoradi, Kotoka, Guangzhou, Yiwu, Dubai, customs, warehouse, rider, delivery.';
    $ch = curl_init($base . '/audio/transcriptions');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key],
        CURLOPT_POSTFIELDS => ['model' => 'gpt-4o-mini-transcribe', 'response_format' => 'json', 'language' => $lang, 'prompt' => $hint,
            'file' => new CURLFile($f['tmp_name'], $mime, 'speech.' . $ext)]]);
    $body = curl_exec($ch); $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $j = json_decode((string) $body, true);
    if ($status !== 200 || !isset($j['text'])) $fail('Could not write down the recording (' . ($j['error']['message'] ?? 'speech service error') . ').', 502);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'text' => trim((string) $j['text'])], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'speak') {
    $text = trim((string) ($_POST['text'] ?? ''));
    if ($text === '') $fail('Nothing to read.');
    $text = mb_substr($text, 0, 4000);
    $presets = sl_voicePresets();
    $preset = (string) ($_POST['voice'] ?? '');
    if (!isset($presets[$preset])) $preset = (string) cdp_aiSetting('voice_name', 'gh_man');
    if (!isset($presets[$preset])) $preset = 'gh_man';
    $tone = (string) ($_POST['tone'] ?? '');
    if (!isset(sl_voiceTones()[$tone])) $tone = (string) cdp_aiSetting('voice_tone', 'warm');
    $speed = (string) ($_POST['speed'] ?? 'normal');
    $r = cdp_aiHttp('POST', $base . '/audio/speech', ['Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json'],
        ['model' => 'gpt-4o-mini-tts', 'voice' => $presets[$preset]['voice'], 'input' => $text, 'response_format' => 'mp3',
         'instructions' => sl_voiceInstructions($preset, $tone, $speed)], 45);
    if ($r['status'] !== 200 || $r['body'] === '') $fail('The voice service did not answer.', 502);
    header('Content-Type: audio/mpeg');
    header('Cache-Control: private, max-age=600');
    echo $r['body'];
    exit;
}
$fail('Unknown action');
