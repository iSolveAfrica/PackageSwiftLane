<?php
/** Management: decisions, people, support, and the switches, permissions, logs and settings (phone screen; computers go to Tools). */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
pa_allow(pa_isManager());
pa_webTo([], 'tools.php');
sl_render('AdminControls', ['title' => 'Management', 'board' => ''], pa_controls($user) + pa_management($user));
