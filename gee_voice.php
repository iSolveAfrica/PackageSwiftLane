<?php
/** Talk to Mr. GEE (M-GeeVoice): speak or type a question, hear or read the answer. Customers, riders and staff. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
require_once 'helpers/support_king.php';
require_once 'helpers/ai_assistant.php';
sl_gate();
$customer = cdp_csIsCustomer($user);
if (!sl_moduleEnabled($customer ? 'support' : 'ai')) sl_moduleOffPage($customer ? 'support' : 'ai'); // the module its answers come from
if (!$customer && !cdp_aiCanUse($user) && !cdp_aiCanManage($user)) { // the same rule as ai_assistant.php
    header('Location: error403.php');
    exit;
}
if (!sl_isPhone()) {
    header('Location: ' . ($customer ? 'support.php' : 'ai_assistant.php'));
    exit;
}
require_once 'views/sl/data/gee.php';
sl_render('GeeVoice', ['id' => $customer ? 'support' : 'csai', 'title' => 'Talk to ' . cdp_kingName(), 'board' => ''], sl_geeVoiceData($user, $core, $userData));
