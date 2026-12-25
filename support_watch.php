<?php
/** Live Watch: every conversation that waits for an answer, and Mr. GEE's steps (helpers/cs_watch.php). Staff rank 2+. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/support_king.php';
sl_gate();
if (!cdp_csIsAgent($user)) {
    header('Location: error403.php');
    exit;
}
require_once 'views/sl/data/support.php';
sl_render('CsWatch', ['id' => 'cswatch', 'title' => 'Live Watch', 'board' => 'CsWatch', 'scripts' => ['dataJs/sl/cs_common.js', 'dataJs/sl/cs_watch.js']], sl_csWatchData($user));
