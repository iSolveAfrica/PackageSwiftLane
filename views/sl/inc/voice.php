<?php
/**
 * Voice for every AI chat (dataJs/sl/voice.js, assets/swiftlane/voice.css): a microphone, talk mode and a Listen
 * button on Mr. GEE's answers. Chats opt in with data-voice on their form. Signed-in pages only.
 */
if (!empty($GLOBALS['slVoiceDone']) || empty($_SESSION['userid'])) return;
$GLOBALS['slVoiceDone'] = true;
$slvServer = false; $slvLang = 'en-GB';
try {
    require_once CDP_ROOT . '/helpers/ai_assistant.php';
    if (function_exists('cdp_aiSetting')) {
        $slvServer = cdp_aiSetting('voice_tts', 'auto') !== 'browser' && trim((string) cdp_aiSetting('key_openai', '')) !== '';
        $slvLang = preg_replace('/[^A-Za-z-]/', '', (string) cdp_aiSetting('voice_lang', 'en-GB')) ?: 'en-GB';
    }
} catch (Throwable $e) {
    $slvServer = false;
}
$slvRoot = function_exists('sl_pwa_root') ? sl_pwa_root() : '';
$slvCfg = ['url' => $slvRoot . 'ajax/sl/voice_ajax.php', 'stt' => $slvServer ? 'server' : 'browser', 'tts' => $slvServer ? 'server' : 'browser', 'lang' => $slvLang,
    'name' => function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset($slvRoot . 'assets/swiftlane/voice.css')) ?>">
<script>window.SL_VOICE = <?= json_encode($slvCfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;</script>
<script defer src="<?= h(cdp_asset($slvRoot . 'dataJs/sl/voice.js')) ?>"></script>
