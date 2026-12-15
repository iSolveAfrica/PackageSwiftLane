<?php
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_engineering.php';
sl_dvxGate($user, 'security');
sl_render('DevSecurity', ['id'=>'devsec','title'=>'ISO 27001 security','board'=>'DevSecurity','theme'=>'dk dvx','styles'=>['assets/swiftlane/dev_theme.css','assets/swiftlane/pages/DevOverview.css'],'scripts'=>['dataJs/sl/dev_evidence.js']], sl_engSecurityData($user,$core));
