<?php
/** T-CParcels for a parcel opened by its own address. Expects $opened ('a' or 'p' and the order id); every link of the list goes to my_parcels.php. */
require_once CDP_ROOT . '/views/sl/data/portal.php';
$me = (int) $_SESSION['userid'];
$_GET = ['filter' => 'all', 'sel' => $opened];
$d = ['filter' => 'all', 'q' => '', 'page' => 1, 'per' => 12, 'rows' => sl_portalShipments($me, 12, 0, '', 'all'), 'count' => sl_portalCount($me, '', 'all')];
include __DIR__ . '/MyParcels.php';
