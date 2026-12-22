<?php
/** Offer home delivery to customers with ready parcels (M-DelivOffers). The phone screen; a computer gets the offers of the delivery requests page. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/sl_device.php';
require_once 'views/sl/data/dispatch_screens.php';
ds_gate(dl_manager($user));
if (!sl_isPhone()) {
    header('Location: ' . ('delivery_dispatch.php?state=offers'));
    exit;
}
sl_render('DeliveryOffers', sl_mxPage(['id' => 'deliverydispatch', 'title' => 'Offer home delivery', 'board' => '', 'plain' => true]), ds_offersData());
