<?php
/**
 * AI models on the phone (ai_models.php): which model does which job, who speaks and listens, and the assistant's limits.
 * Keys never leave the server: this array only says whether one is saved.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/ai_assistant.php';
require_once CDP_ROOT . '/helpers/voice_presets.php';
require_once CDP_ROOT . '/helpers/voice_engine.php';

function sl_aiModelsData($user): array
{
    cdp_aiEnsureTables();
    $s = cdp_aiSettings(true);
    $providers = $keep = [];
    foreach (cdp_aiProviders() as $k => $p) $providers[$k] = ['label' => $p['label'], 'models' => $p['models'], 'default' => $p['default'], 'hasKey' => cdp_aiApiKey($k) !== ''];
    foreach ($s as $k => $v) if (strpos((string) $k, 'key_') !== 0 && array_key_exists($k, cdp_aiSettingDefaults())) $keep[$k] = (string) $v;
    $on = $s['enabled'] === '1';
    $name = function (string $p, string $m) use ($providers): string {
        return ($providers[$p]['label'] ?? $p) . ' · ' . preg_replace('/ \(.*\)$/', '', (string) ($providers[$p]['models'][$m] ?? $m));
    };
    $jobs = [];
    foreach (['chat' => ['label' => 'Chat with customers and staff', 'hint' => 'Every typed question, unless a job below has its own model']] + cdp_aiFunctions() as $fn => $f) {
        $r = cdp_aiRoute($fn);
        $jobs[$fn] = ['label' => $f['label'], 'hint' => $f['hint'], 'icon' => ['chat' => 'message', 'voice' => 'phone', 'page' => 'ai', 'tasks' => 'edit'][$fn] ?? 'cpu',
            'provider' => $fn === 'chat' ? (string) $s['provider'] : (string) ($s['route_' . $fn . '_provider'] ?? ''), 'model' => $fn === 'chat' ? (string) $s['model'] : (string) ($s['route_' . $fn . '_model'] ?? ''),
            'now' => ($fn !== 'chat' && !$r['own'] ? 'Same as chat · ' : '') . $name($r['provider'], $r['model']), 'state' => !$on ? 'off' : ($r['key'] === '' ? 'nokey' : 'live')];
    }
    $eng = ['elevenlabs' => 'ElevenLabs', 'openai' => 'OpenAI', '' => 'Each phone’s own voice'];
    $tts = sl_voiceTtsEngine();
    $second = $tts === 'elevenlabs' && sl_voiceKey('openai') !== '' ? ' · falls back to OpenAI' : '';
    return ['canManage' => cdp_aiCanManage($user), 'king' => cdp_kingName(), 'keep' => $keep, 'on' => $on, 'providers' => $providers, 'jobs' => $jobs,
        'tts' => ['engine' => $tts, 'label' => $eng[$tts] . $second], 'stt' => ['engine' => sl_voiceSttEngine(), 'label' => sl_voiceSttEngine() === '' ? 'The phone’s own listening' : $eng[sl_voiceSttEngine()]],
        'ttsKeys' => ['elevenlabs' => sl_voiceKey('elevenlabs') !== '', 'openai' => sl_voiceKey('openai') !== '']];
}
