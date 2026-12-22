<?php
/** Find a setting (M-SetSearch): one box over every setting this person may open. Staff only. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
sl_gate();
if (sl_userIs('client') || sl_userIs('driver')) {
    header('Location: error403.php');
    exit;
}
require_once 'views/sl/data/settings_search.php';
$d = sl_settingsSearchData($user);
if (!$d['rows']) { // nobody who may open no setting at all
    header('Location: error403.php');
    exit;
}
if (!sl_isPhone()) {
    header('Location: ' . ($user->cdp_hasPermission('view_tools') ? sl_route('SettingsHub') : sl_route('Main')));
    exit;
}
sl_render('SetSearch', ['id' => 'general', 'title' => 'Find a setting', 'board' => ''], $d + ['q' => mb_substr(trim((is_string($_GET['q'] ?? null) ? $_GET['q'] : '')), 0, 80)]);
