<?php
/** T-Problems opened from exception.php?id=: the same screen, with every problem in the list. The page has checked who may see it. */
require_once CDP_ROOT . '/views/sl/data/freight.php';
$_GET['filter'] = 'all';
$d = sl_cargoExceptionsData($user, $core);
require __DIR__ . '/CargoExceptions.php';
