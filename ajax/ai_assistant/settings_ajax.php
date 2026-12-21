<?php
// *************************************************************************
// * AI Assistant — settings, knowledge and insights.                      *
// *                                                                       *
// * GET                          everything the settings page shows        *
// * POST action=save             provider, model, keys, options  (SA)      *
// * POST action=test             one short call with the given settings(SA)*
// * POST action=models           the provider's live model list    (SA)    *
// * POST action=knowledge_add    note                              (Admin) *
// * POST action=knowledge_delete id                                (Admin) *
// * POST action=idea_status      id, status                        (Admin) *
// * POST action=idea_delete      id                                (Admin) *
// * POST action=analyse          turn recent questions into page ideas     *
// *                                                                (Admin) *
// * SA = super admin (API keys live here). API keys never leave the        *
// * server: the page only ever receives a masked form.                     *
// *************************************************************************

require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/voice_presets.php');
require_once(__DIR__ . '/../../helpers/ai_assistant_llm.php');
require_login();

header('Content-Type: application/json; charset=utf-8');

$reply = function (array $body, $code = 200) {
    if ($code !== 200) {
        http_response_code($code);
    }
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

$canManage   = cdp_aiCanManage($user);
$canInsights = cdp_aiCanSeeInsights($user);
if (!$canManage && !$canInsights) {
    $reply(['ok' => false, 'error' => 'No permission.'], 403);
}
if (!cdp_aiEnsureTables()) {
    $reply(['ok' => false, 'error' => 'The assistant tables could not be created. The database user needs the CREATE privilege once.']);
}

$uid = (int) ($_SESSION['userid'] ?? 0);

$log = function ($summary, $changes = []) {
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog([
            'module'  => 'settings',
            'verb'    => 'update',
            'action'  => 'settings.ai_assistant',
            'label'   => 'Settings · Mr. GEE',
            'summary' => $summary,
            'changes' => $changes,
        ]);
    }
};

$payload = function () use ($canManage, $canInsights) {
    $out = ['ok' => true, 'can_manage' => $canManage, 'can_insights' => $canInsights];
    if ($canManage) {
        $s = cdp_aiSettings(true);
        $keys = [];
        foreach (array_keys(cdp_aiProviders()) as $p) {
            $keys[$p] = cdp_aiMaskKey($s['key_' . $p] ?? '');
        }
        $out['settings'] = [
            'enabled' => $s['enabled'] === '1', 'provider' => $s['provider'], 'model' => $s['model'],
            'audience' => $s['audience'], 'effort' => $s['effort'], 'max_rounds' => (int) $s['max_rounds'],
            'instructions' => $s['instructions'], 'suggest_pages' => $s['suggest_pages'] === '1', 'keys' => $keys,
        ];
        $out['configured'] = cdp_aiConfigured();
    }
    if ($canInsights) {
        $out['knowledge'] = cdp_aiKnowledge(false);
        $out['ideas'] = cdp_aiIdeas();
        $out['stats'] = cdp_aiQuestionStats(30);
        $la = json_decode((string) cdp_aiSetting('last_analysis', ''), true);
        $out['last_analysis'] = is_array($la) ? $la : null;
    }
    return $out;
};

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    $reply($payload());
}

$action = (string) ($_POST['action'] ?? '');
$needManage = in_array($action, ['save', 'test', 'models', 'el_voices', 'voice_test'], true);
if ($needManage && !$canManage) {
    $reply(['ok' => false, 'error' => 'Only a super admin can change the AI provider and keys.'], 403);
}
if (!$needManage && !$canInsights) {
    $reply(['ok' => false, 'error' => 'No permission.'], 403);
}

$providers = cdp_aiProviders();

// A key typed in the form, or the stored one when the field was left as is.
$postedKey = function ($provider) {
    $k = trim((string) ($_POST['key_' . $provider] ?? ''));
    if ($k === '' || strpos($k, '…') !== false || strpos($k, '•') !== false) {
        return cdp_aiApiKey($provider);
    }
    return $k;
};

switch ($action) {
    case 'save':
        $before = cdp_aiSettings(true);
        $provider = (string) ($_POST['provider'] ?? 'claude');
        if (!isset($providers[$provider])) {
            $reply(['ok' => false, 'error' => 'Unknown provider.']);
        }
        $model = trim((string) ($_POST['model'] ?? ''));
        if ($model === '' || !preg_match('#^[A-Za-z0-9._:/@-]{2,120}$#', $model)) {
            $reply(['ok' => false, 'error' => 'Enter a valid model name.']);
        }
        $new = [
            'enabled'       => !empty($_POST['enabled']) && $_POST['enabled'] !== '0' ? '1' : '0',
            'provider'      => $provider,
            'model'         => $model,
            'audience'      => ($_POST['audience'] ?? 'all') === 'staff' ? 'staff' : 'all',
            'effort'        => in_array($_POST['effort'] ?? '', ['low', 'medium', 'high', 'xhigh', 'max'], true) ? $_POST['effort'] : 'medium',
            'max_rounds'    => (string) max(2, min(15, (int) ($_POST['max_rounds'] ?? 8))),
            'instructions'  => mb_substr(trim((string) ($_POST['instructions'] ?? '')), 0, 4000),
            'suggest_pages' => !empty($_POST['suggest_pages']) && $_POST['suggest_pages'] !== '0' ? '1' : '0',
            // voice (dataJs/sl/voice.js, ajax/sl/voice_ajax.php)
            'voice_tts'     => ($_POST['voice_tts'] ?? 'auto') === 'browser' ? 'browser' : 'auto',
            'voice_name'    => isset(sl_voicePresets()[$_POST['voice_name'] ?? '']) ? $_POST['voice_name'] : 'gh_man',
            'voice_tone'    => isset(sl_voiceTones()[$_POST['voice_tone'] ?? '']) ? $_POST['voice_tone'] : 'warm',
            'voice_lang'    => preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', (string) ($_POST['voice_lang'] ?? '')) ? $_POST['voice_lang'] : 'en-GB',
        ];
        // Voice engines (helpers/voice_engine.php). Only when the form carries them (older forms keep what is saved).
        if (isset($_POST['voice_stt'])) {
            $pick = fn($k, array $ok, $def) => in_array((string) ($_POST[$k] ?? ''), $ok, true) ? (string) $_POST[$k] : $def;
            $name = fn($k, $def) => preg_match('#^[A-Za-z0-9._-]{2,80}$#', trim((string) ($_POST[$k] ?? ''))) ? trim((string) $_POST[$k]) : $def;
            $new['voice_tts'] = $pick('voice_tts', ['auto', 'openai', 'elevenlabs', 'browser'], 'auto');
            $new['voice_tts_model'] = $name('voice_tts_model', 'gpt-4o-mini-tts');
            $new['voice_stt'] = $pick('voice_stt', ['auto', 'always', 'browser'], 'auto');
            $new['voice_stt_engine'] = $pick('voice_stt_engine', ['openai', 'elevenlabs'], 'openai');
            $new['voice_stt_model'] = $name('voice_stt_model', 'gpt-4o-mini-transcribe');
            $new['voice_el_model'] = $name('voice_el_model', 'eleven_flash_v2_5');
            foreach (['voice_el_woman', 'voice_el_man'] as $vk) {
                $v = trim((string) ($_POST[$vk] ?? ''));
                $new[$vk] = preg_match('/^[A-Za-z0-9]{10,40}$/', $v) ? $v : '';
            }
            $new['voice_effort'] = $pick('voice_effort', ['low', 'medium', 'high'], 'low');
            $new['voice_lexicon'] = mb_substr(trim(str_replace("\r", '', (string) ($_POST['voice_lexicon'] ?? ''))), 0, 6000);
            if (!empty($_POST['clear_key_elevenlabs'])) {
                $new['key_elevenlabs'] = '';
            } else {
                $k = trim((string) ($_POST['key_elevenlabs'] ?? ''));
                if ($k !== '' && strpos($k, '…') === false && strpos($k, '•') === false) $new['key_elevenlabs'] = $k;
            }
        }
        // A model for each job (cdp_aiRoute): empty = the main provider and model.
        foreach (array_keys(cdp_aiFunctions()) as $fn) {
            if (!isset($_POST['route_' . $fn . '_provider'])) continue;
            $rp = (string) $_POST['route_' . $fn . '_provider'];
            $rm = trim((string) ($_POST['route_' . $fn . '_model'] ?? ''));
            if ($rp === '' || !isset($providers[$rp])) { $rp = ''; $rm = ''; }
            elseif ($rm === '') $rm = (string) $providers[$rp]['default'];
            elseif (!preg_match('#^[A-Za-z0-9._:/@-]{2,120}$#', $rm)) $reply(['ok' => false, 'error' => 'Enter a valid model name for ' . cdp_aiFunctions()[$fn]['label'] . '.']);
            $new['route_' . $fn . '_provider'] = $rp;
            $new['route_' . $fn . '_model'] = $rm;
        }
        foreach (array_keys($providers) as $p) {
            if (!empty($_POST['clear_key_' . $p])) {
                $new['key_' . $p] = '';
                continue;
            }
            $k = trim((string) ($_POST['key_' . $p] ?? ''));
            if ($k !== '' && strpos($k, '…') === false && strpos($k, '•') === false) {
                $new['key_' . $p] = $k;
            }
        }
        if ($new['enabled'] === '1' && ($new['key_' . $provider] ?? cdp_aiApiKey($provider)) === '') {
            $reply(['ok' => false, 'error' => 'Add the ' . $providers[$provider]['label'] . ' API key before switching the assistant on.']);
        }
        $changes = [];
        foreach ($new as $k => $v) {
            if ((string) ($before[$k] ?? '') !== (string) $v) {
                cdp_aiSettingSet($k, $v, $uid);
                // Never write a key into the audit trail.
                $changes[$k] = strpos($k, 'key_') === 0 ? ['from' => ($before[$k] ?? '') !== '' ? 'set' : 'empty', 'to' => $v !== '' ? 'set' : 'empty']
                                                       : ['from' => $before[$k] ?? null, 'to' => $v];
            }
        }
        if ($changes) {
            $log('Changed Mr. GEE settings: ' . implode(', ', array_keys($changes)), $changes);
        }
        $reply($payload() + ['saved' => true]);

    case 'test':
        $provider = (string) ($_POST['provider'] ?? cdp_aiSetting('provider'));
        if (!isset($providers[$provider])) {
            $reply(['ok' => false, 'error' => 'Unknown provider.']);
        }
        $model = trim((string) ($_POST['model'] ?? '')) ?: cdp_aiSetting('model');
        $t0 = microtime(true);
        $r = cdp_aiComplete('You are a connection test.', 'Reply with the single word: OK', $provider, $model, $postedKey($provider), 1024);
        $ms = (int) round((microtime(true) - $t0) * 1000);
        $reply($r['ok']
            ? ['ok' => true, 'message' => 'Connected to ' . $providers[$provider]['label'] . ' (' . ($r['model'] ?? $model) . ') in ' . number_format($ms / 1000, 1) . ' s.']
            : ['ok' => false, 'error' => $r['error']]);

    case 'models':
        $provider = (string) ($_POST['provider'] ?? cdp_aiSetting('provider'));
        if (!isset($providers[$provider])) {
            $reply(['ok' => false, 'error' => 'Unknown provider.']);
        }
        $reply(cdp_aiListModels($provider, $postedKey($provider)));

    case 'voice_test': // Compare voices: the same words from ElevenLabs or OpenAI, with the form's choices before saving
        require_once __DIR__ . '/../../helpers/voice_engine.php';
        $engine = ($_POST['engine'] ?? '') === 'elevenlabs' ? 'elevenlabs' : 'openai';
        $k = trim((string) ($_POST['key_' . $engine] ?? ''));
        if ($k === '' || strpos($k, '…') !== false || strpos($k, '•') !== false) $k = sl_voiceKey($engine);
        if ($k === '') $reply(['ok' => false, 'error' => 'Enter the ' . ($engine === 'elevenlabs' ? 'ElevenLabs' : 'OpenAI') . ' API key first.']);
        $text = mb_substr(trim((string) ($_POST['text'] ?? '')), 0, 600) ?: 'Akwaaba! Your parcel from Guangzhou has landed at Kotoka and is ready for pickup in Accra.';
        $preset = isset(sl_voicePresets()[$_POST['voice_name'] ?? '']) ? $_POST['voice_name'] : 'gh_man';
        $tone = isset(sl_voiceTones()[$_POST['voice_tone'] ?? '']) ? $_POST['voice_tone'] : 'warm';
        $over = ['key' => $k, 'model' => (string) ($_POST[$engine === 'elevenlabs' ? 'voice_el_model' : 'voice_tts_model'] ?? ''),
            'el_woman' => (string) ($_POST['voice_el_woman'] ?? ''), 'el_man' => (string) ($_POST['voice_el_man'] ?? '')];
        if ($over['model'] === '') unset($over['model']);
        foreach (sl_voiceLexicon() as $lx) $text = preg_replace('/(?<![\p{L}\p{N}])' . preg_quote($lx[0], '/') . '(?![\p{L}\p{N}])/iu', $lx[1], $text);
        session_write_close();
        $err = sl_voiceStreamSpeech($engine, $text, $preset, $tone, 'normal', 'mp3', $over);
        if ($err !== '') $reply(['ok' => false, 'error' => $err], 502);
        exit;

    case 'el_voices': // the voices in the admin's ElevenLabs account (premade ones and those added from the Voice Library)
        $k = trim((string) ($_POST['key_elevenlabs'] ?? ''));
        if ($k === '' || strpos($k, '…') !== false || strpos($k, '•') !== false) $k = trim((string) cdp_aiSetting('key_elevenlabs', ''));
        if ($k === '') $reply(['ok' => false, 'error' => 'Enter the ElevenLabs API key first.']);
        require_once __DIR__ . '/../../helpers/ai_assistant_llm.php';
        $r = cdp_aiHttp('GET', 'https://api.elevenlabs.io/v1/voices', ['xi-api-key' => $k, 'Accept' => 'application/json'], null, 20);
        $j = json_decode($r['body'], true);
        if ($r['status'] !== 200 || !isset($j['voices'])) $reply(['ok' => false, 'error' => 'ElevenLabs did not answer (' . ($j['detail']['message'] ?? ('HTTP ' . $r['status'])) . ').']);
        $voices = [];
        foreach ($j['voices'] as $v) {
            $l = (array) ($v['labels'] ?? []);
            $voices[] = ['id' => (string) $v['voice_id'], 'name' => (string) $v['name'], 'gender' => (string) ($l['gender'] ?? ''),
                'accent' => (string) ($l['accent'] ?? ''), 'about' => trim(implode(', ', array_filter([(string) ($l['description'] ?? ''), (string) ($l['use_case'] ?? $l['use case'] ?? '')])))];
        }
        usort($voices, fn($a, $b) => [stripos($b['accent'], 'afric') !== false || stripos($b['accent'], 'nigeria') !== false || stripos($b['accent'], 'ghana') !== false, $a['name']]
            <=> [stripos($a['accent'], 'afric') !== false || stripos($a['accent'], 'nigeria') !== false || stripos($a['accent'], 'ghana') !== false, $b['name']]);
        $reply(['ok' => true, 'voices' => $voices]);

    case 'knowledge_add':
        $note = trim((string) ($_POST['note'] ?? ''));
        if ($note === '') {
            $reply(['ok' => false, 'error' => 'Write the fact first.']);
        }
        cdp_aiKnowledgeAdd($note, $uid, 'admin');
        $log('Taught Mr. GEE: ' . mb_substr($note, 0, 200));
        $reply($payload());

    case 'knowledge_delete':
        cdp_aiKnowledgeDelete((int) ($_POST['id'] ?? 0));
        $log('Removed a fact Mr. GEE knew');
        $reply($payload());

    case 'idea_status':
        if (!cdp_aiIdeaSetStatus((int) ($_POST['id'] ?? 0), (string) ($_POST['status'] ?? ''))) {
            $reply(['ok' => false, 'error' => 'Could not change the status.']);
        }
        $reply($payload());

    case 'idea_delete':
        cdp_aiIdeaDelete((int) ($_POST['id'] ?? 0));
        $reply($payload());

    case 'analyse':
        if (!cdp_aiConfigured()) {
            $reply(['ok' => false, 'error' => 'Set up the provider and switch the assistant on first.']);
        }
        session_write_close();
        $r = cdp_aiAnalyseQuestions($uid);
        if (!$r['ok']) {
            $reply($r);
        }
        $reply($payload() + ['added' => $r['added']]);
}

$reply(['ok' => false, 'error' => 'Unknown action.'], 400);
