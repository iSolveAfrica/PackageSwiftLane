<?php
/** Where one of Mr. GEE's answers came from (M-GeeSources): ?id=message id, only this person's own answers. &short=1: the one-line version as JSON. */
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
if (!$customer && !cdp_aiCanUse($user) && !cdp_aiCanManage($user)) {
    header('Location: error403.php');
    exit;
}
require_once 'views/sl/data/gee.php';
$id = (int) ($_GET['id'] ?? 0);
$s = sl_geeSources($id ?: sl_geeLastAnswer($user), $user); // no id: this person's latest answer
if (!empty($_GET['short'])) {
    sl_json($s ? ['success' => true, 'from' => sl_geeFrom($s)] : ['success' => false, 'message' => 'Answer not found'], $s ? 200 : 404);
    exit;
}
if (!sl_isPhone()) {
    header('Location: ' . ($customer ? 'support.php' : 'ai_assistant.php'));
    exit;
}
sl_render('GeeSources', ['id' => $customer ? 'support' : 'csai', 'title' => 'Where this came from', 'board' => ''], ['s' => $s, 'king' => cdp_kingName(), 'customer' => $customer]);
