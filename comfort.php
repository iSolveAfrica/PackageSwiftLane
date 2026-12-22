<?php
/** Reading and comfort (M-Accessibility): text size, movement and outdoor contrast, kept on this phone. Every signed-in person. */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/phone_personal.php';
sl_gate();
sl_ppPhoneOnly(sl_route('Main'));
sl_render('Comfort', ['title' => 'Reading and comfort', 'board' => ''], []);
