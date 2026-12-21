<?php
/**
 * Which service speaks and which one listens for Mr. GEE's voice (ajax/sl/voice_ajax.php, views/sl/inc/voice.php).
 *
 * Speaking (text to speech), setting voice_tts:
 *   auto        ElevenLabs when its key is saved (the house voice), else OpenAI, else the browser
 *   openai      OpenAI (voice_tts_model, default gpt-4o-mini-tts: it follows accent and tone instructions)
 *   elevenlabs  ElevenLabs (key_elevenlabs, voice_el_model, voice_el_woman / voice_el_man voice ids)
 *   browser     the browser's own voices (free)
 * Listening (speech to text), setting voice_stt:
 *   auto     the browser's own recognition where it is good; the site writes it down elsewhere (iPhone, Firefox)
 *   always   the site writes down every word (most accurate with accents; a moment slower)
 *   browser  only the browser's recognition
 * and voice_stt_engine (openai | elevenlabs) with voice_stt_model says who writes it down.
 * Both stream raw 24 kHz 16-bit mono audio for speaking, so the answer plays as one seamless recording.
 */
require_once __DIR__ . '/ai_assistant.php';
require_once __DIR__ . '/voice_presets.php';

if (!function_exists('sl_voiceTtsEngine')) {
    /** ElevenLabs' own premade voices: used until the admin picks voices from their ElevenLabs library. */
    define('SL_EL_DEFAULT_WOMAN', '21m00Tcm4TlvDq8ikWAM'); // Rachel
    define('SL_EL_DEFAULT_MAN', 'pNInz6obpgDQGcFmaJgB');   // Adam

    function sl_voiceKey(string $engine): string
    {
        return trim((string) cdp_aiSetting($engine === 'elevenlabs' ? 'key_elevenlabs' : 'key_openai', ''));
    }

    /** ElevenLabs API address (CDP_AI_ELEVENLABS_URL overrides it, as for the chat providers). */
    function sl_voiceElevenBase(): string
    {
        return rtrim(defined('CDP_AI_ELEVENLABS_URL') ? (string) constant('CDP_AI_ELEVENLABS_URL') : 'https://api.elevenlabs.io/v1', '/');
    }

    /** 'openai' | 'elevenlabs' | '' (the browser speaks) */
    function sl_voiceTtsEngine(): string
    {
        $t = (string) cdp_aiSetting('voice_tts', 'auto');
        if ($t === 'browser') return '';
        if ($t === 'openai') return sl_voiceKey('openai') !== '' ? 'openai' : (sl_voiceKey('elevenlabs') !== '' ? 'elevenlabs' : '');
        // auto and elevenlabs: ElevenLabs is the house voice; OpenAI stands in until its key is saved
        return sl_voiceKey('elevenlabs') !== '' ? 'elevenlabs' : (sl_voiceKey('openai') !== '' ? 'openai' : '');
    }

    /** Every speaking service with a key saved (each person may choose between them in Voice & tone). */
    function sl_voiceTtsEngines(): array
    {
        if ((string) cdp_aiSetting('voice_tts', 'auto') === 'browser') return [];
        return array_values(array_filter(['elevenlabs', 'openai'], fn($e) => sl_voiceKey($e) !== ''));
    }

    /** The service for one request: the person's choice when it is available, else the site's. */
    function sl_voiceTtsPick(string $asked): string
    {
        return in_array($asked, sl_voiceTtsEngines(), true) ? $asked : sl_voiceTtsEngine();
    }

    /** 'openai' | 'elevenlabs' | '' (only the browser can listen) */
    function sl_voiceSttEngine(): string
    {
        if ((string) cdp_aiSetting('voice_stt', 'auto') === 'browser') return '';
        $e = (string) cdp_aiSetting('voice_stt_engine', 'openai');
        if ($e === 'elevenlabs' && sl_voiceKey('elevenlabs') !== '') return 'elevenlabs';
        if (sl_voiceKey('openai') !== '') return 'openai';
        return sl_voiceKey('elevenlabs') !== '' ? 'elevenlabs' : '';
    }

    /** For the browser: 'browser' | 'server' (site only where the browser cannot listen well) | 'always' */
    function sl_voiceSttMode(): string
    {
        if (sl_voiceSttEngine() === '') return 'browser';
        return (string) cdp_aiSetting('voice_stt', 'auto') === 'always' ? 'always' : 'server';
    }

    /** Pronunciations: "word = say it like this", one a line → [[word, say], …] */
    function sl_voiceLexicon(): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) cdp_aiSetting('voice_lexicon', '')) as $line) {
            if (!preg_match('/^\s*(.+?)\s*(?:=|→|->)\s*(.+?)\s*$/u', $line, $m)) continue;
            $out[] = [mb_substr($m[1], 0, 60), mb_substr($m[2], 0, 120)];
            if (count($out) >= 200) break;
        }
        return $out;
    }

    /** The ElevenLabs voice id for a preset (Woman / Man, or by gender for the other voices). */
    function sl_voiceElevenId(string $preset): string
    {
        $p = sl_voicePresets()[$preset] ?? sl_voicePresets()['gh_man'];
        $female = $p['gender'] === 'f';
        $id = trim((string) cdp_aiSetting($female ? 'voice_el_woman' : 'voice_el_man', ''));
        if (!preg_match('/^[A-Za-z0-9]{10,40}$/', $id)) $id = $female ? SL_EL_DEFAULT_WOMAN : SL_EL_DEFAULT_MAN;
        return $id;
    }

    /** ElevenLabs voice settings for a tone and speed. */
    function sl_voiceElevenSettings(string $tone, string $speed): array
    {
        $t = ['warm' => [0.5, 0.25], 'professional' => [0.65, 0.1], 'cheerful' => [0.4, 0.45], 'calm' => [0.75, 0.1], 'energetic' => [0.35, 0.5]][$tone] ?? [0.5, 0.25];
        return ['stability' => $t[0], 'similarity_boost' => 0.8, 'style' => $t[1], 'use_speaker_boost' => true,
            'speed' => ['slow' => 0.9, 'fast' => 1.1][$speed] ?? 1.0];
    }

    /**
     * Speaks $text and streams the sound to the browser as it is made: raw 24 kHz 16-bit mono (pcm) or mp3.
     * Sends nothing and returns an error when the service fails before the first sound.
     * $over (the AI centre's Compare voices, before saving): key, model, el_woman, el_man
     * @return string '' when the sound was sent, else the error
     */
    function sl_voiceStreamSpeech(string $engine, string $text, string $preset, string $tone, string $speed, string $format, array $over = []): string
    {
        $key = trim((string) ($over['key'] ?? '')) ?: sl_voiceKey($engine);
        if ($key === '') return 'No speech provider is set up.';
        $pcm = $format === 'pcm';
        if ($engine === 'elevenlabs') {
            $model = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($over['model'] ?? cdp_aiSetting('voice_el_model', 'eleven_flash_v2_5'))) ?: 'eleven_flash_v2_5';
            $vid = sl_voiceElevenId($preset);
            $ov = trim((string) ($over[(sl_voicePresets()[$preset]['gender'] ?? 'm') === 'f' ? 'el_woman' : 'el_man'] ?? ''));
            if (preg_match('/^[A-Za-z0-9]{10,40}$/', $ov)) $vid = $ov;
            $url = sl_voiceElevenBase() . '/text-to-speech/' . rawurlencode($vid) . '/stream?output_format=' . ($pcm ? 'pcm_24000' : 'mp3_44100_128');
            $headers = ['xi-api-key: ' . $key, 'Content-Type: application/json', 'Accept: ' . ($pcm ? 'audio/pcm' : 'audio/mpeg')];
            $body = ['text' => $text, 'model_id' => $model, 'voice_settings' => sl_voiceElevenSettings($tone, $speed)];
            $lang = strtolower(substr((string) cdp_aiSetting('voice_lang', 'en-GB'), 0, 2));
            if (preg_match('/flash_v2_5|turbo_v2_5/', $model) && in_array($lang, ['en', 'fr'], true)) $body['language_code'] = $lang;
        } else {
            $base = rtrim(function_exists('cdp_aiBaseUrl') ? cdp_aiBaseUrl('openai') : 'https://api.openai.com/v1', '/');
            $model = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) ($over['model'] ?? cdp_aiSetting('voice_tts_model', 'gpt-4o-mini-tts'))) ?: 'gpt-4o-mini-tts';
            $presets = sl_voicePresets();
            $url = $base . '/audio/speech';
            $headers = ['Authorization: Bearer ' . $key, 'Content-Type: application/json'];
            $body = ['model' => $model, 'voice' => $presets[$preset]['voice'] ?? 'ash', 'input' => $text, 'response_format' => $pcm ? 'pcm' : 'mp3'];
            if (strpos($model, 'tts-1') === 0) {
                $body['speed'] = ['slow' => 0.9, 'fast' => 1.12][$speed] ?? 1.0; // tts-1 has fewer voices and no instructions
                if (!in_array($body['voice'], ['alloy', 'ash', 'coral', 'echo', 'fable', 'onyx', 'nova', 'sage', 'shimmer'], true)) $body['voice'] = 'alloy';
            } else {
                $body['instructions'] = sl_voiceInstructions($preset, $tone, $speed);
            }
        }
        // Nothing between the service and the browser may hold the sound back.
        @ini_set('zlib.output_compression', '0');
        @ini_set('output_buffering', '0');
        if (function_exists('apache_setenv')) @apache_setenv('no-gzip', '1');
        $status = 0; $started = false; $err = '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 120, CURLOPT_BUFFERSIZE => 8192,
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$status) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) $status = (int) $m[1];
                return strlen($h);
            },
            CURLOPT_WRITEFUNCTION => function ($c, $chunk) use (&$started, &$err, &$status, $pcm) {
                if ($status !== 200) { $err .= $chunk; return strlen($chunk); }
                if (!$started) {
                    $started = true;
                    while (ob_get_level() > 0) @ob_end_clean();
                    header('Content-Type: ' . ($pcm ? 'audio/pcm' : 'audio/mpeg'));
                    if ($pcm) header('X-Sample-Rate: 24000');
                    header('Cache-Control: no-store');
                    header('X-Accel-Buffering: no'); // nginx: pass it on as it comes
                    header('Content-Encoding: identity');
                }
                echo $chunk;
                @flush();
                return connection_aborted() ? 0 : strlen($chunk); // the person stopped listening: stop paying for it
            },
        ]);
        $ok = curl_exec($ch);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($started) return '';
        $j = json_decode($err, true);
        $msg = $j['error']['message'] ?? ($j['detail']['message'] ?? (is_string($j['detail'] ?? null) ? $j['detail'] : ''));
        return 'The voice service did not answer' . ($msg !== '' ? ' (' . mb_substr((string) $msg, 0, 200) . ')' : ($ok === false && $curlErr !== '' ? ' (' . $curlErr . ')' : '')) . '.';
    }

    /**
     * Writes down a recording.
     * @return array{ok:bool, text?:string, error?:string}
     */
    function sl_voiceTranscribe(string $engine, string $file, string $mime, string $ext, string $lang, string $hint): array
    {
        $key = sl_voiceKey($engine);
        if ($key === '') return ['ok' => false, 'error' => 'No speech provider is set up.'];
        if ($engine === 'elevenlabs') {
            $url = sl_voiceElevenBase() . '/speech-to-text';
            $headers = ['xi-api-key: ' . $key];
            $fields = ['model_id' => 'scribe_v1', 'file' => new CURLFile($file, $mime, 'speech.' . $ext), 'tag_audio_events' => 'false'];
            if ($lang !== '') $fields['language_code'] = $lang;
        } else {
            $base = rtrim(function_exists('cdp_aiBaseUrl') ? cdp_aiBaseUrl('openai') : 'https://api.openai.com/v1', '/');
            $model = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) cdp_aiSetting('voice_stt_model', 'gpt-4o-mini-transcribe')) ?: 'gpt-4o-mini-transcribe';
            $url = $base . '/audio/transcriptions';
            $headers = ['Authorization: Bearer ' . $key];
            $fields = ['model' => $model, 'response_format' => 'json', 'prompt' => $hint, 'file' => new CURLFile($file, $mime, 'speech.' . $ext)];
            if ($lang !== '') $fields['language'] = $lang;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => $fields]);
        $body = curl_exec($ch); $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        $j = json_decode((string) $body, true);
        if ($status !== 200 || !isset($j['text'])) {
            $msg = $j['error']['message'] ?? ($j['detail']['message'] ?? 'speech service error');
            return ['ok' => false, 'error' => 'Could not write down the recording (' . (is_string($msg) ? $msg : 'speech service error') . ').'];
        }
        return ['ok' => true, 'text' => trim((string) $j['text'])];
    }
}
