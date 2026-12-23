<?php
/** M-CParcel for an air shipment (courier_view.php, view ShipmentDetail, customer): see _cparcel.php. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
if (!empty($d['missing'])) {
    $slPhone['nav'] = 'customer';
    echo sl_phoneTop('Shipment', '', ['back' => sl_route('MyParcels')]);
    echo '<main class="mx-body">' . sl_mxEmpty('box', 'Shipment not found', 'It may have been removed, or it belongs to another account.', 'Back to my parcels', sl_route('MyParcels')) . '</main>';
    return;
}
include __DIR__ . '/_cparcel_air.php';
include __DIR__ . '/_cparcel.php';
