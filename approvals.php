<?php
/** Approvals: everything waiting for a decision this person may take (phone screen; computers go to Staff & Branches). ?tab=money|people|done */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
pa_allow(pa_mayApprove($user));
if (!sl_isPhone() && sl_deskPage('staffhub') !== '') { header('Location: ' . strtok(sl_deskPage('staffhub'), '#') . '#approvals'); exit; }
pa_webTo(['hrm']);
sl_render('Approvals', ['title' => 'Approvals', 'board' => ''], pa_approvals($user));
