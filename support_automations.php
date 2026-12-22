<?php
/** Support automations (M-SupAuto): the ticket rules of support_rules.php as switches. Support staff read, administrators switch. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
require_once 'helpers/support_king.php';
sl_gate();
if (!cdp_csIsAgent($user)) {
    header('Location: error403.php');
    exit;
}
if (!sl_isPhone()) {
    header('Location: ' . sl_route('CsRules'));
    exit;
}
require_once 'views/sl/data/support_phone.php';
sl_render('SupAuto', ['id' => 'csrules', 'title' => 'Support automations', 'board' => ''], sl_csAutoData($user, $core));
