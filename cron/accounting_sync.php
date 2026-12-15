<?php
/** Run each minute with the application PHP configuration. */
if (PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once dirname(__DIR__).'/loader.php';
require_once CDP_ROOT.'/helpers/accounting_sync.php';
$errors=acc_processQueue((new Conexion())->dbh,100);
foreach($errors as $error) fwrite(STDERR,$error.PHP_EOL);
exit($errors?1:0);
