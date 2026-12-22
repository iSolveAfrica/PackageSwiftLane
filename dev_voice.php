<?php
/** Developer console, voice engines: which service speaks for the assistant and the default voice (helpers/voice_engine.php). Keys are never shown. Writes: ajax/sl/dev_voice_ajax.php. Phone screen (DevVoice). Computers go to ai_center.php#settings. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_observe.php';
require_once 'views/sl/data/dev_phone_more.php';
require_once 'helpers/voice_engine.php';
sl_dvxGate($user, 'overview');
// the same test as the AI centre's own settings: super admins only
if (!cdp_aiCanManage($user)) {
    header('Location: error403.php');
    exit;
}
require_once 'helpers/protected_area.php';
require_once 'helpers/sl_device.php';
sl_protectedGuard('developer', 'Voice engines');
if (!sl_isPhone()) {
    header('Location: ai_center.php#settings');
    exit;
}
sl_render('DevVoice', ['id' => 'devvoice', 'title' => 'Voice engines', 'board' => '', 'theme' => 'dk dvx', 'styles' => ['assets/swiftlane/dev_theme.css']], sl_phdVoiceData());
