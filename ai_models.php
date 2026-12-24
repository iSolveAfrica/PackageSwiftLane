<?php
/** AI models (M-AiModels): which model does what, how Mr. GEE sounds, limits. Same rule as ai_center.php; a super admin saves, administrators read. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
require_once 'helpers/ai_assistant.php';
sl_gate();
if (!cdp_aiCanManage($user) && !cdp_aiCanSeeInsights($user)) {
    header('Location: error403.php');
    exit;
}
if (!sl_isPhone()) {
    header('Location: ai_center.php');
    exit;
}
require_once 'views/sl/data/ai_models.php';
sl_render('AiModels', ['id' => 'aicenter', 'title' => 'Mr. GEE models', 'board' => ''], sl_aiModelsData($user));
