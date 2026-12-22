<?php
/** Appearance (M-Appearance): light, dark or match the phone, kept on this phone. Every signed-in person. */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/phone_personal.php';
sl_gate();
sl_ppPhoneOnly(sl_route('Main')); // computers have the light and dark switch in the top bar
sl_render('Appearance', ['title' => 'Appearance', 'board' => ''], []);
