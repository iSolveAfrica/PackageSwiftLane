<?php
/** Number audit: numbers handed out but never saved, numbers used twice and who used how many (phone screen; computers go to Package Number Audit). ?p=week|month|year */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'views/sl/data/phone_admin.php';
if (!sl_moduleEnabled('audit')) { header('Location: package_forensics.php'); exit; } // module switched off: that page says so
pa_allow(pa_mayNumbers($user));
pa_webTo(['pkgforensics'], 'package_forensics.php');
sl_render('NumberAudit', ['title' => 'Number audit', 'board' => ''], pa_numbers((is_string($_GET['p'] ?? null) ? $_GET['p'] : 'year')));
