<?php
require_once 'loader.php';
$user=new User(); $core=new Core();
require_once 'helpers/sl_view.php';
require_once 'views/sl/data/dev_engineering.php';
sl_dvxGate($user,'metrics');
sl_render('DevTraces',['id'=>'devtrace','title'=>'Request traces','board'=>'DevTraces','theme'=>'dk dvx','styles'=>['assets/swiftlane/dev_theme.css','assets/swiftlane/pages/DevOverview.css']],sl_engTracesData($user,$core));
