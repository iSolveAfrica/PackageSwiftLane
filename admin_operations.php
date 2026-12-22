<?php
/** Operations: the managers' hub for air, sea, warehouse and delivery (phone screen; computers go to the Control Panels). */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
pa_allow(pa_isManager());
pa_webTo(['panels', 'execdash']);
sl_render('AdminOperations', ['title' => 'Operations', 'board' => ''], pa_operations());
