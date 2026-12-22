<?php
/** People: the managers' hub for staff, customers and riders (phone screen; computers go to Staff & Roles). */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
pa_allow(pa_isManager());
pa_webTo(['staff', 'staffhub']);
sl_render('AdminPeople', ['title' => 'People', 'board' => ''], pa_people($user));
