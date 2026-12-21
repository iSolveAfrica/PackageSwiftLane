<?php
/**
 * Voice for the AI chats (dataJs/sl/voice.js), for any signed-in person.
 *   POST action=transcribe  audio (file)   → {ok, text}     speech to text
 *   POST action=speak       text [voice tone speed format=pcm|mp3] → the sound, streamed as it is made
 *        pcm: raw 24 kHz 16-bit mono (played without gaps by voice.js); mp3 for older browsers.
 *        voice / tone / speed / engine are the person's own choice (helpers/voice_presets.php), else the site default.
 * Which service speaks and listens (OpenAI or ElevenLabs) is set in the AI centre (helpers/voice_engine.php).
 * Limited to 900 requests an hour per session.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/ai_assistant.php';
require_once __DIR__ . '/../../helpers/ai_assistant_llm.php';
require_once __DIR__ . '/../../helpers/voice_engine.php';
require_login();
$fail = function (string $m, int $code = 400) { http_response_code($code); header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => $m]); exit; };
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $fail('POST required', 405);
$_SESSION['slv_hits'] = array_values(array_filter((array) ($_SESSION['slv_hits'] ?? []), fn($t) => $t > time() - 3600));
if (count($_SESSION['slv_hits']) >= 900) $fail('Voice is resting for a moment. Type your question, or try again in a few minutes.', 429);
$_SESSION['slv_hits'][] = time();
session_write_close();
$action = (string) ($_POST['action'] ?? '');

if ($action === 'transcribe') {
    $engine = sl_voiceSttEngine();
    if ($engine === '') $fail('No speech provider is set up on this site. Your browser does the listening instead.', 501);
    $f = $_FILES['audio'] ?? null;
    if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $fail('No recording arrived.');
    if ($f['size'] > 24 * 1024 * 1024) $fail('That recording is too long. Keep it under a few minutes.');
    // The file keeps the format the browser recorded (webm on Chrome and Android, mp4 on iPhone): the service reads it from the name.
    $mime = strtolower(trim(explode(';', (string) ($f['type'] ?? ''))[0]));
    $ext = strtolower(pathinfo((string) ($f['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['webm', 'mp4', 'm4a', 'ogg', 'wav', 'mp3'], true)) $ext = 'webm';
    if (!preg_match('~^audio/[a-z0-9.+-]+$~', $mime)) $mime = 'audio/' . ($ext === 'm4a' ? 'mp4' : $ext);
    $lang = strtolower(substr(preg_replace('/[^A-Za-z]/', '', (string) cdp_aiSetting('voice_lang', 'en-GB')), 0, 2));
    if (!in_array($lang, ['en', 'fr', 'ha'], true)) $lang = ''; // Twi and others: let the service work it out
    // Words the listener should expect: the business, its places, its vocabulary and the names taught as pronunciations.
    $site = is_object($core ?? null) && !empty($core->site_name) ? (string) $core->site_name : 'Swift Lane';
    $taught = implode(', ', array_map(fn($p) => $p[0], array_slice(sl_voiceLexicon(), 0, 40)));
    $hint = 'A person in Ghana is speaking to ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE') . ', the assistant of ' . $site . ', a shipping and courier company. '
        . 'Words that may come up: air shipment, sea shipment, consolidation, pre-alert, pickup, waybill, tracking number, SAS number, locker, invoice, cedis, GHS, kilograms, '
        . 'Accra, Tema, Kumasi, Takoradi, Kotoka, Guangzhou, Yiwu, Dubai, customs, warehouse, rider, delivery' . ($taught !== '' ? ', ' . $taught : '') . '.';
    $r = sl_voiceTranscribe($engine, $f['tmp_name'], $mime, $ext, $lang, $hint);
    if (!$r['ok']) $fail($r['error'], 502);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'text' => $r['text']], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'speak') {
    $engine = sl_voiceTtsPick((string) ($_POST['engine'] ?? '')); // ElevenLabs or OpenAI, as the person chose in Voice & tone
    if ($engine === '') $fail('No speech provider is set up on this site. Your browser does the speaking instead.', 501);
    $text = trim((string) ($_POST['text'] ?? ''));
    if ($text === '') $fail('Nothing to read.');
    $text = mb_substr($text, 0, 4000);
    $preset = (string) ($_POST['voice'] ?? '');
    if (!isset(sl_voicePresets()[$preset])) $preset = (string) cdp_aiSetting('voice_name', 'gh_man');
    if (!isset(sl_voicePresets()[$preset])) $preset = 'gh_man';
    $tone = (string) ($_POST['tone'] ?? '');
    if (!isset(sl_voiceTones()[$tone])) $tone = (string) cdp_aiSetting('voice_tone', 'warm');
    $speed = (string) ($_POST['speed'] ?? 'normal');
    $format = ($_POST['format'] ?? '') === 'pcm' ? 'pcm' : 'mp3';
    $err = sl_voiceStreamSpeech($engine, $text, $preset, $tone, $speed, $format);
    if ($err !== '') $fail($err, 502);
    exit;
}
$fail('Unknown action');
