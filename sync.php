<?php
/** Offline and sync (M-Sync): the connection, what is saved on this phone, and clearing it. Every signed-in person. */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/phone_personal.php';
sl_gate();
if (isset($_GET['check'])) { // "Check now": the server answers and the person is still signed in
    header('Cache-Control: no-store');
    sl_json(['success' => true, 'time' => date('H:i')]);
}
sl_ppPhoneOnly(sl_route('Main'));
sl_render('Sync', ['title' => 'Offline and sync', 'board' => ''], ['rider' => sl_userIs('driver')]);
